<?php

namespace App\Services\Finance;

use App\Models\ChartOfAccount;
use App\Models\Payment;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
    ) {}

    public function create(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            $amount = $this->accounting->amount($data['amount']);
            if (bccomp($amount, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'مبلغ السند يجب أن يكون أكبر من صفر.']);
            }

            $expenseAccount = ! empty($data['expense_account_id'])
                ? $this->accounting->resolveAccount($data['expense_account_id'])
                : $this->accounting->defaultAccount('general_expense');

            $method = $data['payment_method'] ?? 'cash';
            $cashAccount = ! empty($data['payment_account_id'])
                ? $this->accounting->resolveAccount($data['payment_account_id'])
                : $this->accounting->defaultAccount(in_array($method, ['bank_transfer', 'cheque'], true) ? 'bank' : 'cash');

            $code = $this->codes->next('PAY');

            $payment = Payment::create([
                'code' => $code,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'beneficiary' => $data['beneficiary'],
                'expense_type' => $data['expense_type'] ?? null,
                'case_id' => $data['case_id'] ?? null,
                'session_id' => $data['session_id'] ?? null,
                'lawyer_id' => $data['lawyer_id'] ?? null,
                'amount' => $amount,
                'currency_code' => $data['currency_code'] ?? 'USD',
                'payment_method' => $method,
                'expense_account_id' => $expenseAccount->id,
                'description' => $data['description'] ?? null,
                'attachment_path' => $data['attachment_path'] ?? null,
                'user_id' => auth()->id(),
            ]);

            $entry = $this->accounting->createDraft([
                'entry_date' => $payment->payment_date->toDateString(),
                'type' => 'payment',
                'description' => 'سند صرف ' . $code . ' — ' . $data['beneficiary'],
                'reference' => 'PAYMENT-' . $code,
                'case_id' => $payment->case_id,
            ], [
                ['account_id' => $expenseAccount->id, 'debit' => $amount, 'credit' => 0, 'description' => $data['description'] ?? $data['beneficiary']],
                ['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $amount, 'description' => 'صرف من الصندوق/البنك'],
            ], true);

            $payment->update(['journal_entry_id' => $entry->id]);

            $this->audit->log('payment.created', $payment, null, $payment->only(['code', 'amount', 'beneficiary', 'journal_entry_id']));

            return $payment->load(['case', 'session', 'expenseAccount', 'journalEntry']);
        });
    }
}
