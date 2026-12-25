<?php

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    public const DEFAULT_ACCOUNTS = [
        'cash' => '1110',
        'bank' => '1120',
        'clients_receivable' => '1131',
        'lawyer_receivable' => '1132',
        'case_fees_revenue' => '4110',
        'hearing_fees_revenue' => '4120',
        'consultation_revenue' => '4130',
        'contract_revenue' => '4140',
        'other_revenue' => '4190',
        'court_expense' => '5210',
        'salaries_expense' => '5110',
        'general_expense' => '5290',
        'tax_payable' => '2110',
        'capital' => '3100',
        'retained_earnings' => '3200',
    ];

    public function __construct(
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
    ) {}

    public function accountByCode(string $code): ChartOfAccount
    {
        $account = ChartOfAccount::where('code', $code)->first();
        if (! $account) {
            throw ValidationException::withMessages(['account' => "الحساب {$code} غير موجود في دليل الحسابات."]);
        }

        return $account;
    }

    /**
     * Accept either a chart-of-accounts code (e.g. "1110") or a numeric primary key.
     */
    public function resolveAccount(mixed $idOrCode): ChartOfAccount
    {
        $value = trim((string) $idOrCode);
        $account = ChartOfAccount::where('code', $value)->first();
        if ($account) {
            return $account;
        }
        if (ctype_digit($value)) {
            $account = ChartOfAccount::find((int) $value);
            if ($account) {
                return $account;
            }
        }

        throw ValidationException::withMessages(['account' => "الحساب {$value} غير موجود في دليل الحسابات."]);
    }

    public function defaultAccount(string $purpose): ChartOfAccount
    {
        $settingKey = 'accounting.default_account.' . $purpose;
        $configured = \App\Models\Setting::where('key', $settingKey)->value('value');
        $code = $configured ?: (self::DEFAULT_ACCOUNTS[$purpose] ?? self::DEFAULT_ACCOUNTS['general_expense']);

        return $this->accountByCode($code);
    }

    public function assertPeriodOpen(string $date): void
    {
        $closed = AccountingPeriod::where('is_closed', true)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();

        if ($closed) {
            throw ValidationException::withMessages(['entry_date' => 'الفترة المحاسبية لهذا التاريخ مقفلة ولا يمكن الترحيل عليها.']);
        }

        $closedYear = \App\Models\FiscalYear::where('is_closed', true)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();

        if ($closedYear) {
            throw ValidationException::withMessages(['entry_date' => 'السنة المالية مقفلة ولا يمكن الترحيل عليها.']);
        }
    }

    /**
     * Create a draft journal entry with validated balanced lines.
     *
     * @param  array<string,mixed>  $data
     * @param  array<int,array<string,mixed>>  $lines
     */
    public function createDraft(array $data, array $lines, bool $autoPost = false): JournalEntry
    {
        if (count($lines) < 2) {
            throw ValidationException::withMessages(['lines' => 'يجب أن يحتوي القيد على سطرين على الأقل (مدين ودائن).']);
        }

        [$normalized, $totalDebit, $totalCredit] = $this->normalizeLines($lines, $data);

        $type = $data['type'] ?? 'general';
        $reference = $data['reference'] ?? null;

        if ($reference && JournalEntry::where('type', $type)->where('reference', $reference)->exists()) {
            throw ValidationException::withMessages(['reference' => 'تم ترحيل هذه العملية مسبقاً ولا يمكن تكرارها.']);
        }

        $entryDate = $data['entry_date'] ?? now()->toDateString();
        if ($autoPost) {
            $this->assertPeriodOpen($entryDate);
        }

        return DB::transaction(function () use ($data, $normalized, $totalDebit, $totalCredit, $type, $reference, $entryDate, $autoPost) {
            $entry = JournalEntry::create([
                'code' => $this->codes->next('JE'),
                'entry_date' => $entryDate,
                'type' => $type,
                'description' => $data['description'],
                'reference' => $reference,
                'case_id' => $data['case_id'] ?? null,
                'client_id' => $data['client_id'] ?? null,
                'status' => 'draft',
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'created_by' => auth()->id(),
            ]);

            foreach ($normalized as $line) {
                $entry->lines()->create($line);
            }

            if ($autoPost) {
                $this->post($entry);
            }

            $this->audit->log($autoPost ? 'journal.posted' : 'journal.created', $entry, null, $entry->only(['code', 'type', 'description', 'total_debit', 'status']));

            return $entry->load('lines.account');
        });
    }

    /**
     * @param  array<int,array<string,mixed>>  $lines
     * @return array{0: array<int,array<string,mixed>>, 1: string, 2: string}
     */
    public function normalizeLines(array $lines, array $data = []): array
    {
        if (count($lines) < 2) {
            throw ValidationException::withMessages(['lines' => 'يجب أن يحتوي القيد على سطرين على الأقل (مدين ودائن).']);
        }

        $normalized = [];
        $totalDebit = '0.00';
        $totalCredit = '0.00';

        foreach ($lines as $line) {
            $account = $this->resolveAccount($line['account_id'] ?? '');

            if (! $account->active || ! $account->allows_entries || $account->is_group) {
                throw ValidationException::withMessages(['lines' => "الحساب {$account->code} لا يقبل القيود المباشرة."]);
            }

            $debit = $this->amount($line['debit'] ?? 0);
            $credit = $this->amount($line['credit'] ?? 0);

            if (bccomp($debit, '0.00', 2) < 0 || bccomp($credit, '0.00', 2) < 0) {
                throw ValidationException::withMessages(['lines' => 'لا يمكن إدخال مبالغ سالبة في القيد.']);
            }
            if (bccomp($debit, '0.00', 2) === 0 && bccomp($credit, '0.00', 2) === 0) {
                throw ValidationException::withMessages(['lines' => 'يجب أن يحتوي كل سطر على مبلغ مدين أو دائن.']);
            }
            if (bccomp($debit, '0.00', 2) > 0 && bccomp($credit, '0.00', 2) > 0) {
                throw ValidationException::withMessages(['lines' => 'لا يمكن أن يكون السطر الواحد مديناً ودائناً في الوقت ذاته.']);
            }

            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);
            $normalized[] = [
                'account_id' => $account->id,
                'debit' => $debit,
                'credit' => $credit,
                'description' => $line['description'] ?? null,
                'case_id' => $line['case_id'] ?? ($data['case_id'] ?? null),
                'client_id' => $line['client_id'] ?? ($data['client_id'] ?? null),
            ];
        }

        if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
            throw ValidationException::withMessages([
                'lines' => "القيد غير متوازن: مجموع المدين {$totalDebit} لا يساوي مجموع الدائن {$totalCredit}.",
            ]);
        }

        return [$normalized, $totalDebit, $totalCredit];
    }

    public function post(JournalEntry $entry): JournalEntry
    {
        if ($entry->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'لا يمكن ترحيل قيد تم ترحيله أو عكسه مسبقاً.']);
        }

        $this->assertPeriodOpen($entry->entry_date->toDateString());
        $this->assertBalanced($entry);

        $entry->update([
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => auth()->id(),
        ]);

        $this->audit->log('journal.posted', $entry, ['status' => 'draft'], ['status' => 'posted']);

        return $entry->load('lines.account');
    }

    public function assertBalanced(JournalEntry $entry): void
    {
        $debit = '0.00';
        $credit = '0.00';
        foreach ($entry->lines as $line) {
            $debit = bcadd($debit, $this->amount($line->debit), 2);
            $credit = bcadd($credit, $this->amount($line->credit), 2);
        }

        if ($entry->lines->count() < 2 || bccomp($debit, $credit, 2) !== 0) {
            throw ValidationException::withMessages(['lines' => 'لا يمكن ترحيل قيد غير متوازن.']);
        }
    }

    /**
     * Reverse a posted entry by creating a compensating balanced entry.
     */
    public function reverse(JournalEntry $entry, ?string $reason = null): JournalEntry
    {
        if ($entry->status !== 'posted') {
            throw ValidationException::withMessages(['status' => 'يمكن عكس القيود المرحلة فقط.']);
        }

        return DB::transaction(function () use ($entry, $reason) {
            $lines = $entry->lines->map(fn (JournalEntryLine $line) => [
                'account_id' => $line->account_id,
                'debit' => $line->credit,
                'credit' => $line->debit,
                'description' => $line->description,
                'case_id' => $line->case_id,
                'client_id' => $line->client_id,
            ])->all();

            $reversal = $this->createDraft([
                'entry_date' => now()->toDateString(),
                'type' => 'reversal',
                'description' => 'عكس القيد ' . $entry->code . ($reason ? ' — ' . $reason : ''),
                'reference' => 'REV-' . $entry->code,
                'case_id' => $entry->case_id,
                'client_id' => $entry->client_id,
            ], $lines, true);

            $entry->update(['status' => 'reversed', 'reversed_by_id' => $reversal->id]);
            $this->audit->log('journal.reversed', $entry, ['status' => 'posted'], ['status' => 'reversed', 'reversal_id' => $reversal->id]);

            return $reversal->load('lines.account');
        });
    }

    public function amount(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
