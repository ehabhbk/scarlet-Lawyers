<?php

namespace App\Services\Finance;

use App\Models\ChartOfAccount;
use App\Models\Invoice;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
        private readonly ReceiptService $receipts,
    ) {}

    /**
     * @param  array<string,mixed>  $data
     * @param  array<int,array<string,mixed>>  $items
     */
    public function create(array $data, array $items = []): Invoice
    {
        if (empty($items) && ! empty($data['items'])) {
            $items = $data['items'];
        }

        return DB::transaction(function () use ($data, $items) {
            if (empty($items)) {
                $items = [[
                    'description' => $data['description'] ?? 'أتعاب مهنية',
                    'service_type' => $data['type'] ?? 'أتعاب القضايا',
                    'quantity' => 1,
                    'unit_price' => $data['total'] ?? 0,
                    'discount' => $data['discount'] ?? 0,
                    'tax' => $data['tax'] ?? 0,
                ]];
            }

            $subtotal = '0.00';
            $discount = '0.00';
            $tax = '0.00';

            foreach ($items as &$item) {
                $lineTotal = bcmul($this->accounting->amount($item['quantity'] ?? 1), $this->accounting->amount($item['unit_price']), 2);
                $lineDiscount = $this->accounting->amount($item['discount'] ?? 0);
                $lineTax = $this->accounting->amount($item['tax'] ?? 0);
                $item['total'] = bcadd(bcsub($lineTotal, $lineDiscount, 2), $lineTax, 2);
                $subtotal = bcadd($subtotal, $lineTotal, 2);
                $discount = bcadd($discount, $lineDiscount, 2);
                $tax = bcadd($tax, $lineTax, 2);
            }
            unset($item);

            $total = bcadd(bcsub($subtotal, $discount, 2), $tax, 2);
            if (bccomp($total, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['items' => 'إجمالي الفاتورة يجب أن يكون أكبر من صفر.']);
            }

            $receivable = $this->accounting->defaultAccount('clients_receivable');
            $revenueAccount = $this->accounting->defaultAccount('case_fees_revenue');
            $taxAccount = $this->accounting->defaultAccount('tax_payable');

            $lines = [
                ['account_id' => $receivable->id, 'debit' => $total, 'credit' => 0, 'client_id' => $data['client_id'], 'description' => 'استحقاق فاتورة'],
            ];
            $netRevenue = bcsub($subtotal, $discount, 2);
            $lines[] = ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => $netRevenue, 'description' => 'أتعاب القضايا'];
            if (bccomp($tax, '0.00', 2) > 0) {
                $lines[] = ['account_id' => $taxAccount->id, 'debit' => 0, 'credit' => $tax, 'description' => 'ضريبة مستحقة'];
            }

            $code = $this->codes->next('INV');
            $invoice = Invoice::create([
                'code' => $code,
                'client_id' => $data['client_id'],
                'case_id' => $data['case_id'] ?? null,
                'type' => $data['type'] ?? 'أتعاب القضايا',
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? null,
                'status' => 'issued',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'paid' => '0.00',
                'remaining' => $total,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($items as $item) {
                $invoice->items()->create([
                    'service_type' => $item['service_type'] ?? $invoice->type,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'] ?? 1,
                    'unit_price' => $item['unit_price'],
                    'discount' => $item['discount'] ?? 0,
                    'tax' => $item['tax'] ?? 0,
                    'total' => $item['total'],
                ]);
            }

            $entry = $this->accounting->createDraft([
                'entry_date' => $invoice->issue_date->toDateString(),
                'type' => 'invoice',
                'description' => 'فاتورة ' . $code . ' — ' . $invoice->client?->name,
                'reference' => 'INVOICE-' . $code,
                'case_id' => $invoice->case_id,
                'client_id' => $invoice->client_id,
            ], $lines, true);

            $invoice->update(['journal_entry_id' => $entry->id]);
            $this->audit->log('invoice.created', $invoice, null, $invoice->only(['code', 'client_id', 'total', 'journal_entry_id']));

            return $invoice->load(['client', 'case', 'items', 'journalEntry.lines.account']);
        });
    }

    public function recordPayment(Invoice $invoice, array $data): \App\Models\Receipt
    {
        $amount = $this->accounting->amount($data['amount'] ?? $invoice->remaining);
        if (bccomp($amount, '0.00', 2) <= 0 || bccomp($amount, $this->accounting->amount($invoice->remaining), 2) > 0) {
            throw ValidationException::withMessages(['amount' => 'مبلغ السداد غير صالح (يتجاوز المتبقي أو يساوي صفراً).']);
        }

        return $this->receipts->create([
            'receipt_date' => $data['receipt_date'] ?? now()->toDateString(),
            'client_id' => $invoice->client_id,
            'case_id' => $invoice->case_id,
            'amount' => $amount,
            'payment_method' => $data['payment_method'] ?? 'cash',
            'deposit_account_id' => $data['deposit_account_id'] ?? null,
            'description' => 'سداد فاتورة ' . $invoice->code,
            'invoice_id' => $invoice->id,
        ]);
    }
}
