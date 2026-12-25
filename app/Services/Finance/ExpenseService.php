<?php

namespace App\Services\Finance;

use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    public const CATEGORY_ACCOUNTS = [
        'رواتب' => '5110',
        'مصروفات المحاكم' => '5210',
        'رسوم المحاكم' => '5210',
        'الانتقالات' => '5220',
        'الطباعة والتصوير' => '5230',
        'الضيافة' => '5240',
        'الإيجار' => '5310',
        'الكهرباء والمياه' => '5320',
        'الإنترنت' => '5330',
    ];

    public function __construct(
        private readonly AccountingService $accounting,
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
    ) {}

    public function create(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            $amount = $this->accounting->amount($data['amount']);
            if (bccomp($amount, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'المبلغ يجب أن يكون أكبر من صفر.']);
            }

            $category = $data['category'] ?? 'مصروفات إدارية';
            $account = ! empty($data['account_id'])
                ? $this->accounting->resolveAccount($data['account_id'])
                : $this->accounting->accountByCode(self::CATEGORY_ACCOUNTS[$category] ?? '5290');

            $method = $data['payment_method'] ?? 'cash';
            $cashAccount = $this->accounting->defaultAccount(in_array($method, ['bank_transfer', 'cheque'], true) ? 'bank' : 'cash');

            $code = $this->codes->next('EXP');

            $expense = Expense::create([
                'code' => $code,
                'expense_date' => $data['expense_date'] ?? now()->toDateString(),
                'category' => $category,
                'case_id' => $data['case_id'] ?? null,
                'session_id' => $data['session_id'] ?? null,
                'lawyer_id' => $data['lawyer_id'] ?? null,
                'beneficiary' => $data['beneficiary'] ?? null,
                'amount' => $amount,
                'payment_method' => $method,
                'account_id' => $account->id,
                'description' => $data['description'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $entry = $this->accounting->createDraft([
                'entry_date' => $expense->expense_date->toDateString(),
                'type' => 'expense',
                'description' => 'مصروف ' . $code . ' — ' . $category,
                'reference' => 'EXPENSE-' . $code,
                'case_id' => $expense->case_id,
            ], [
                ['account_id' => $account->id, 'debit' => $amount, 'credit' => 0, 'description' => $data['description'] ?? $category],
                ['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $amount, 'description' => 'سداد المصروف'],
            ], true);

            $expense->update(['journal_entry_id' => $entry->id]);

            $this->audit->log('expense.created', $expense, null, $expense->only(['code', 'category', 'amount', 'case_id']));

            return $expense->load('journalEntry.lines.account');
        });
    }
}
