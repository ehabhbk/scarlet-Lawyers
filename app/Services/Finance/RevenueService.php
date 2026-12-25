<?php

namespace App\Services\Finance;

use App\Models\ChartOfAccount;
use App\Models\LawyerCommission;
use App\Models\Revenue;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RevenueService
{
    public const CATEGORY_ACCOUNTS = [
        'أتعاب فتح القضايا' => '4110',
        'أتعاب الترافع' => '4120',
        'أتعاب الجلسات' => '4120',
        'أتعاب الاستشارات' => '4130',
        'أتعاب إعداد العقود' => '4140',
        'أتعاب التحصيل' => '4110',
        'إيرادات أخرى' => '4190',
    ];

    public function __construct(
        private readonly AccountingService $accounting,
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
    ) {}

    public function create(array $data): Revenue
    {
        return DB::transaction(function () use ($data) {
            $amount = $this->accounting->amount($data['amount']);
            if (bccomp($amount, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'المبلغ يجب أن يكون أكبر من صفر.']);
            }

            $category = $data['category'] ?? 'أتعاب القضايا';
            $revenueAccount = ! empty($data['account_id'])
                ? $this->accounting->resolveAccount($data['account_id'])
                : $this->accounting->accountByCode(self::CATEGORY_ACCOUNTS[$category] ?? '4110');

            $debitAccount = ! empty($data['client_id'])
                ? $this->accounting->defaultAccount('clients_receivable')
                : $this->accounting->defaultAccount('cash');

            $code = $this->codes->next('REV');

            $revenue = Revenue::create([
                'code' => $code,
                'revenue_date' => $data['revenue_date'] ?? now()->toDateString(),
                'category' => $category,
                'case_id' => $data['case_id'] ?? null,
                'client_id' => $data['client_id'] ?? null,
                'lawyer_id' => $data['lawyer_id'] ?? null,
                'amount' => $amount,
                'description' => $data['description'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $entry = $this->accounting->createDraft([
                'entry_date' => $revenue->revenue_date->toDateString(),
                'type' => 'revenue',
                'description' => 'إيراد ' . $code . ' — ' . $category,
                'reference' => 'REVENUE-' . $code,
                'case_id' => $revenue->case_id,
                'client_id' => $revenue->client_id,
            ], [
                ['account_id' => $debitAccount->id, 'debit' => $amount, 'credit' => 0, 'client_id' => $revenue->client_id, 'description' => 'استحقاق الإيراد'],
                ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => $amount, 'description' => $data['description'] ?? $category],
            ], true);

            $revenue->update(['journal_entry_id' => $entry->id]);

            if (! empty($data['lawyer_id']) && ($data['create_commission'] ?? false)) {
                $lawyer = \App\Models\Lawyer::find($data['lawyer_id']);
                if ($lawyer && $lawyer->commission_rate > 0) {
                    $commissionAmount = bcmul($amount, $this->accounting->amount($lawyer->commission_rate / 100), 2);
                    LawyerCommission::create([
                        'lawyer_id' => $lawyer->id,
                        'case_id' => $revenue->case_id,
                        'revenue_id' => $revenue->id,
                        'base_amount' => $amount,
                        'rate' => $lawyer->commission_rate,
                        'amount' => $commissionAmount,
                        'calculation_basis' => 'نسبة المحامي من الإيراد المستحق',
                        'description' => 'عمولة على ' . $code,
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            $this->audit->log('revenue.created', $revenue, null, $revenue->only(['code', 'category', 'amount', 'case_id']));

            return $revenue->load(['case', 'client', 'journalEntry.lines.account']);
        });
    }
}
