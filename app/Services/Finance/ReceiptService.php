<?php

namespace App\Services\Finance;

use App\Models\ChartOfAccount;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiptService
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
    ) {}

    public function create(array $data): Receipt
    {
        return DB::transaction(function () use ($data) {
            $amount = $this->accounting->amount($data['amount']);
            if (bccomp($amount, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'مبلغ السند يجب أن يكون أكبر من صفر.']);
            }

            $depositAccount = ! empty($data['deposit_account_id'])
                ? $this->accounting->resolveAccount($data['deposit_account_id'])
                : $this->accounting->defaultAccount(
                    ($data['payment_method'] ?? 'cash') === 'bank_transfer' || ($data['payment_method'] ?? '') === 'cheque'
                        ? 'bank' : 'cash'
                );

            $receivableAccount = ! empty($data['credit_account_id'])
                ? $this->accounting->resolveAccount($data['credit_account_id'])
                : $this->accounting->defaultAccount('clients_receivable');

            $code = $this->codes->next('REC');

            $receipt = Receipt::create([
                'code' => $code,
                'receipt_date' => $data['receipt_date'] ?? now()->toDateString(),
                'client_id' => $data['client_id'],
                'case_id' => $data['case_id'] ?? null,
                'amount' => $amount,
                'currency_code' => $data['currency_code'] ?? 'USD',
                'payment_method' => $data['payment_method'] ?? 'cash',
                'deposit_account_id' => $depositAccount->id,
                'description' => $data['description'] ?? null,
                'attachment_path' => $data['attachment_path'] ?? null,
                'user_id' => auth()->id(),
            ]);

            $entry = $this->accounting->createDraft([
                'entry_date' => $receipt->receipt_date->toDateString(),
                'type' => 'receipt',
                'description' => 'سند قبض ' . $code . ' — ' . ($data['description'] ?? $receipt->client?->name),
                'reference' => 'RECEIPT-' . $code,
                'case_id' => $receipt->case_id,
                'client_id' => $receipt->client_id,
            ], [
                ['account_id' => $depositAccount->id, 'debit' => $amount, 'credit' => 0, 'description' => 'استلام نقداً/بالتحويل'],
                ['account_id' => $receivableAccount->id, 'debit' => 0, 'credit' => $amount, 'description' => 'تسديد من الموكل', 'client_id' => $receipt->client_id],
            ], true);

            $receipt->update(['journal_entry_id' => $entry->id]);

            if ($receipt->case_id) {
                $case = $receipt->case;
                $paid = bcadd($this->accounting->amount($case->paid_amount), $amount, 2);
                $remaining = bcsub($this->accounting->amount($case->agreed_fee), $paid, 2);
                $case->update([
                    'paid_amount' => $paid,
                    'remaining_amount' => bccomp($remaining, '0.00', 2) < 0 ? '0.00' : $remaining,
                ]);
            }

            if (! empty($data['invoice_id'])) {
                $invoice = Invoice::findOrFail($data['invoice_id']);
                $this->allocateToInvoice($invoice, $amount, $entry->id);
            }

            $this->audit->log('receipt.created', $receipt, null, $receipt->only(['code', 'amount', 'client_id', 'journal_entry_id']));

            return $receipt->load(['client', 'case', 'depositAccount', 'journalEntry']);
        });
    }

    public function allocateToInvoice(Invoice $invoice, string $amount, int $journalEntryId): void
    {
        $paid = bcadd($this->accounting->amount($invoice->paid), $amount, 2);
        $remaining = bcsub($this->accounting->amount($invoice->total), $paid, 2);
        $invoice->update([
            'paid' => $paid,
            'remaining' => bccomp($remaining, '0.00', 2) < 0 ? '0.00' : $remaining,
            'status' => bccomp($remaining, '0.00', 2) <= 0 ? 'paid' : 'partial',
        ]);
    }
}
