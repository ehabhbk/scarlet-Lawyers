<?php

namespace App\Services\Finance;

use App\Models\LawyerCommission;
use App\Models\Payroll;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
    ) {}

    public function create(array $data): Payroll
    {
        return DB::transaction(function () use ($data) {
            $lawyer = \App\Models\Lawyer::findOrFail($data['lawyer_id']);
            $month = (int) $data['month'];
            $year = (int) $data['year'];

            if (Payroll::where('lawyer_id', $lawyer->id)->where('month', $month)->where('year', $year)->exists()) {
                throw ValidationException::withMessages(['lawyer_id' => 'يوجد كشف راتب مسجل لهذا المحامي عن هذا الشهر.']);
            }

            $basic = $this->accounting->amount($data['basic_salary'] ?? $lawyer->salary);
            $allowances = $this->accounting->amount($data['allowances'] ?? 0);
            $deductions = $this->accounting->amount($data['deductions'] ?? 0);
            $bonuses = $this->accounting->amount($data['bonuses'] ?? 0);

            $unpaidCommissions = LawyerCommission::where('lawyer_id', $lawyer->id)->where('paid', false)->get();
            $commissionTotal = '0.00';
            foreach ($unpaidCommissions as $commission) {
                $commissionTotal = bcadd($commissionTotal, $this->accounting->amount($commission->amount), 2);
            }

            $net = bcsub(
                bcadd(bcadd(bcadd($basic, $allowances, 2), $bonuses, 2), $commissionTotal, 2),
                $deductions,
                2
            );

            $code = $this->codes->next('PAYROLL');
            $payroll = Payroll::create([
                'code' => $code,
                'lawyer_id' => $lawyer->id,
                'month' => $month,
                'year' => $year,
                'basic_salary' => $basic,
                'allowances' => $allowances,
                'deductions' => $deductions,
                'bonuses' => $bonuses,
                'commission_total' => $commissionTotal,
                'net_salary' => $net,
                'paid_at' => $data['paid_at'] ?? now()->toDateString(),
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            $expenseAccount = $this->accounting->defaultAccount('salaries_expense');
            $cashAccount = $this->accounting->defaultAccount(
                ($data['payment_method'] ?? 'bank_transfer') === 'bank_transfer' ? 'bank' : 'cash'
            );

            $entry = $this->accounting->createDraft([
                'entry_date' => $payroll->paid_at?->toDateString() ?? now()->toDateString(),
                'type' => 'payroll',
                'description' => 'راتب ' . $lawyer->full_name . ' — ' . sprintf('%02d/%d', $month, $year),
                'reference' => 'PAYROLL-' . $code,
            ], [
                ['account_id' => $expenseAccount->id, 'debit' => $net, 'credit' => 0, 'description' => 'راتب وعمولات المحامي'],
                ['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $net, 'description' => 'صرف الراتب'],
            ], true);

            $payroll->update(['journal_entry_id' => $entry->id, 'status' => 'paid']);
            $unpaidCommissions->each(fn (LawyerCommission $c) => $c->update(['paid' => true]));

            $this->audit->log('payroll.created', $payroll, null, $payroll->only(['code', 'lawyer_id', 'net_salary']));

            return $payroll->load(['lawyer', 'journalEntry.lines.account']);
        });
    }
}
