<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Lawyer;
use App\Models\LawyerCommission;
use App\Models\LegalCase;
use App\Models\Payroll;
use App\Models\Receipt;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public const REPORTS = [
        'trial_balance' => 'ميزان المراجعة',
        'income_statement' => 'قائمة الدخل',
        'balance_sheet' => 'الميزانية العمومية',
        'general_ledger' => 'دفتر الأستاذ العام',
        'account_statement' => 'كشف الحساب',
        'cash_flow' => 'تقرير التدفقات النقدية',
        'client_balances' => 'تقرير أرصدة الموكلين',
        'receivables' => 'تقرير الديون المستحقة',
        'lawyer_fees' => 'تقرير أتعاب المحامين',
        'expenses_by_case' => 'تقرير المصروفات حسب القضية',
        'receipts_payments' => 'تقرير المقبوضات والمدفوعات',
        'cash_banks' => 'تقرير الصندوق والبنوك',
        'revenue' => 'تقرير الإيرادات',
        'expenses' => 'تقرير المصروفات',
    ];

    public function index(): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('reports.view'), 403);

        return response()->json(['data' => collect(self::REPORTS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()]);
    }

    public function show(Request $request, string $report): JsonResponse|BinaryFileResponse|StreamedResponse|\Illuminate\Http\Response
    {
        abort_unless(auth()->user()->hasPermission('reports.view'), 403);
        abort_unless(array_key_exists($report, self::REPORTS), 404, 'التقرير غير موجود');

        $from = $request->query('from', now()->startOfYear()->toDateString());
        $to = $request->query('to', now()->toDateString());

        $result = $this->build($report, $from, $to, $request);
        $format = $request->query('format');

        if ($format === 'xlsx' || $format === 'csv') {
            abort_unless(auth()->user()->hasPermission('reports.export'), 403);
            $rows = $result['rows'];
            $headings = $result['headings'];

            return Excel::download(new class($rows, $headings) implements FromCollection, WithHeadings
            {
                public function __construct(private readonly array $rows, private readonly array $headings) {}

                public function collection(): Collection
                {
                    return collect($this->rows)->map(fn ($row) => array_values((array) $row));
                }

                public function headings(): array
                {
                    return $this->headings;
                }
            }, $report . '-' . now()->format('Ymd-His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx'));
        }

        if ($format === 'pdf') {
            abort_unless(auth()->user()->hasPermission('reports.print'), 403);
            $title = self::REPORTS[$report];
            $data = $result;

            return \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.generic', compact('title', 'data', 'from', 'to'))
                ->setPaper('a4', 'landscape')
                ->stream($report . '.pdf');
        }

        return response()->json(['data' => [
            'title' => self::REPORTS[$report],
            'from' => $from,
            'to' => $to,
            'headings' => $result['headings'],
            'rows' => $result['rows'],
            'totals' => $result['totals'] ?? [],
        ]]);
    }

    private function build(string $report, string $from, string $to, Request $request): array
    {
        $base = DB::table('journal_entry_lines as l')
            ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
            ->join('chart_of_accounts as a', 'a.id', '=', 'l.account_id')
            ->where('j.status', 'posted')
            ->whereNull('j.deleted_at')
            ->whereDate('j.entry_date', '<=', $to);

        $applyCommon = function ($q) use ($request, $from, $to) {
            return $q->whereDate('j.entry_date', '>=', $from)
                ->when($request->query('case_id'), fn ($s, $v) => $s->where('l.case_id', $v))
                ->when($request->query('client_id'), fn ($s, $v) => $s->where('l.client_id', $v));
        };

        switch ($report) {
            case 'trial_balance':
                $rows = [];
                $totalDebit = 0;
                $totalCredit = 0;
                foreach (ChartOfAccount::where('allows_entries', true)->orderBy('code')->get() as $account) {
                    $opening = (clone $base)->where('l.account_id', $account->id)->whereDate('j.entry_date', '<', $from)
                        ->selectRaw('SUM(l.debit) as d, SUM(l.credit) as c')->first();
                    $period = (clone $base)->where('l.account_id', $account->id)->whereDate('j.entry_date', '>=', $from)
                        ->selectRaw('SUM(l.debit) as d, SUM(l.credit) as c')->first();
                    $openingBalance = (float) $opening->d - (float) $opening->c;
                    $periodDebit = (float) $period->d;
                    $periodCredit = (float) $period->c;
                    $closingBalance = $openingBalance + $periodDebit - $periodCredit;
                    if ($openingBalance == 0 && $periodDebit == 0 && $periodCredit == 0) {
                        continue;
                    }
                    $rows[] = [
                        'code' => $account->code,
                        'account' => $account->name_ar ?: $account->name,
                        'type' => $account->type,
                        'opening' => round($openingBalance, 2),
                        'debit' => round($periodDebit, 2),
                        'credit' => round($periodCredit, 2),
                        'closing' => round($closingBalance, 2),
                    ];
                    $totalDebit += $periodDebit;
                    $totalCredit += $periodCredit;
                }

                return [
                    'headings' => ['رقم الحساب', 'اسم الحساب', 'التصنيف', 'الرصيد الافتتاحي', 'مدين', 'دائن', 'الرصيد الختامي'],
                    'rows' => $rows,
                    'totals' => ['debit' => round($totalDebit, 2), 'credit' => round($totalCredit, 2)],
                ];

            case 'income_statement':
                $lines = (clone $applyCommon(clone $base))
                    ->select('a.type', 'a.code', 'a.name', 'a.name_ar', 'l.account_id')
                    ->selectRaw('SUM(l.debit) as debit, SUM(l.credit) as credit')
                    ->groupBy('a.type', 'a.code', 'a.name', 'a.name_ar', 'l.account_id')
                    ->get();
                $rows = [];
                $revenue = 0;
                $expenses = 0;
                foreach ($lines as $line) {
                    $amount = $line->type === 'revenue'
                        ? (float) $line->credit - (float) $line->debit
                        : (float) $line->debit - (float) $line->credit;
                    if ($line->type !== 'revenue' && $line->type !== 'expense') {
                        continue;
                    }
                    if ($line->type === 'revenue') {
                        $revenue += $amount;
                    } else {
                        $expenses += $amount;
                    }
                    $rows[] = ['section' => $line->type === 'revenue' ? 'الإيرادات' : 'المصروفات', 'code' => $line->code, 'account' => $line->name_ar ?: $line->name, 'amount' => round($amount, 2)];
                }

                return [
                    'headings' => ['البند', 'رقم الحساب', 'اسم الحساب', 'المبلغ'],
                    'rows' => $rows,
                    'totals' => ['revenue' => round($revenue, 2), 'expenses' => round($expenses, 2), 'net_profit' => round($revenue - $expenses, 2)],
                ];

            case 'balance_sheet':
                $balances = (clone $base)
                    ->select('a.type', 'a.code', 'a.name', 'a.name_ar')
                    ->selectRaw('SUM(l.debit) - SUM(l.credit) as natural_balance')
                    ->groupBy('a.type', 'a.code', 'a.name', 'a.name_ar')
                    ->get();
                $rows = [];
                $totals = ['asset' => 0, 'liability' => 0, 'equity' => 0];
                foreach ($balances as $b) {
                    if (! in_array($b->type, ['asset', 'liability', 'equity'], true)) {
                        continue;
                    }
                    $amount = round((float) $b->natural_balance, 2);
                    $totals[$b->type] += $amount;
                    $rows[] = ['section' => $b->type, 'code' => $b->code, 'account' => $b->name_ar ?: $b->name, 'amount' => $amount];
                }
                $currentProfit = 0;
                foreach (['revenue', 'expense'] as $type) {
                    $v = (clone $base)->where('a.type', $type)->selectRaw('SUM(l.credit) - SUM(l.debit) as v')->first();
                    $currentProfit += (float) ($v->v ?? 0);
                }
                $currentProfit = round($currentProfit, 2);
                $totals['equity'] += $currentProfit;
                $rows[] = ['section' => 'equity', 'code' => 'NET', 'account' => 'نتيجة الفترة الحالية', 'amount' => $currentProfit];

                return [
                    'headings' => ['التصنيف', 'رقم الحساب', 'اسم الحساب', 'الرصيد'],
                    'rows' => $rows,
                    'totals' => ['assets' => round($totals['asset'], 2), 'liabilities' => round($totals['liability'], 2), 'equity' => round($totals['equity'], 2)],
                ];

            case 'general_ledger':
            case 'account_statement':
                $q = (clone $applyCommon(clone $base))
                    ->when($request->query('account_id'), fn ($s, $v) => $s->where('l.account_id', $v))
                    ->select('j.entry_date', 'j.code as entry_code', 'j.description', 'a.code as account_code', 'a.name as account_name', 'a.name_ar as account_name_ar', 'l.debit', 'l.credit')
                    ->orderBy('j.entry_date')->orderBy('j.id')->orderBy('l.id')->limit(2000);
                $running = 0;
                $rows = [];
                foreach ($q->get() as $line) {
                    $running += (float) $line->debit - (float) $line->credit;
                    $rows[] = [
                        'date' => $line->entry_date,
                        'entry_code' => $line->entry_code,
                        'account' => ($line->account_name_ar ?: $line->account_name) . ' (' . $line->account_code . ')',
                        'description' => $line->description,
                        'debit' => round((float) $line->debit, 2),
                        'credit' => round((float) $line->credit, 2),
                        'balance' => round($running, 2),
                    ];
                }

                return ['headings' => ['التاريخ', 'رقم القيد', 'الحساب', 'البيان', 'مدين', 'دائن', 'الرصيد'], 'rows' => $rows];

            case 'cash_flow':
                $cashIds = ChartOfAccount::whereIn('code', ['1110', '1120'])->pluck('id');
                $rows = (clone $applyCommon(clone $base))->whereIn('l.account_id', $cashIds)
                    ->select('j.entry_date', 'j.code as entry_code', 'j.type', 'j.description', 'a.name_ar', 'a.name', 'l.debit', 'l.credit')
                    ->orderBy('j.entry_date')->limit(2000)->get()
                    ->map(fn ($r) => [
                        'date' => $r->entry_date,
                        'code' => $r->entry_code,
                        'type' => $r->type,
                        'description' => $r->description,
                        'account' => $r->name_ar ?: $r->name,
                        'inflow' => round((float) $r->debit, 2),
                        'outflow' => round((float) $r->credit, 2),
                    ])->all();

                return ['headings' => ['التاريخ', 'رقم القيد', 'النوع', 'البيان', 'الحساب', 'وارد', 'منصرف'], 'rows' => $rows];

            case 'client_balances':
            case 'receivables':
                $rows = \App\Models\Client::query()
                    ->when($request->query('client_id'), fn ($s, $v) => $s->where('id', $v))
                    ->orderBy('name')->get()
                    ->map(function ($client) use ($base, $from, $to) {
                        $bal = (clone $base)->where('l.client_id', $client->id)
                            ->whereIn('a.code', ['1131', '1132'])
                            ->selectRaw('SUM(l.debit) - SUM(l.credit) as balance')->first();
                        $invoiced = Invoice::where('client_id', $client->id)->whereDate('issue_date', '<=', $to)->sum('total');
                        $received = Receipt::where('client_id', $client->id)->whereDate('receipt_date', '<=', $to)->sum('amount');

                        return [
                            'code' => $client->code,
                            'client' => $client->name,
                            'phone' => $client->primary_phone,
                            'invoiced' => round((float) $invoiced, 2),
                            'received' => round((float) $received, 2),
                            'balance' => round((float) ($bal->balance ?? 0), 2),
                        ];
                    })
                    ->filter(fn ($r) => $report === 'client_balances' || $r['balance'] > 0)
                    ->values()->all();

                return ['headings' => ['رقم الموكل', 'الموكل', 'الهاتف', 'إجمالي الفواتير', 'المقبوضات', 'الرصيد المستحق'], 'rows' => $rows];

            case 'lawyer_fees':
                $rows = Lawyer::orderBy('full_name')->get()->map(function ($lawyer) use ($from, $to) {
                    $commissions = (float) LawyerCommission::where('lawyer_id', $lawyer->id)
                        ->whereBetween('created_at', [$from, $to])->sum('amount');
                    $payrolls = (float) Payroll::where('lawyer_id', $lawyer->id)
                        ->whereBetween('paid_at', [$from, $to])->sum('net_salary');

                    return [
                        'name' => $lawyer->full_name,
                        'salary' => round((float) $lawyer->salary, 2),
                        'commission_rate' => $lawyer->commission_rate,
                        'commissions' => round($commissions, 2),
                        'payrolls' => round($payrolls, 2),
                        'cases' => $lawyer->cases()->count(),
                    ];
                })->all();

                return ['headings' => ['المحامي', 'الراتب', 'النسبة %', 'العمولات', 'الرواتب المصروفة', 'عدد القضايا'], 'rows' => $rows];

            case 'expenses_by_case':
                $rows = LegalCase::query()->with('client', 'lawyer')
                    ->when($request->query('case_id'), fn ($s, $v) => $s->where('id', $v))
                    ->get()->map(fn ($case) => [
                        'code' => $case->code,
                        'title' => $case->title,
                        'client' => $case->client?->name,
                        'lawyer' => $case->lawyer?->full_name,
                        'expenses' => round((float) $case->expenses()->whereBetween('expense_date', [$from, $to])->sum('amount'), 2),
                        'payments' => round((float) $case->payments()->whereBetween('payment_date', [$from, $to])->sum('amount'), 2),
                    ])->filter(fn ($r) => $r['expenses'] > 0 || $r['payments'] > 0)->values()->all();

                return ['headings' => ['رقم القضية', 'القضية', 'الموكل', 'المحامي', 'المصروفات', 'المدفوعات'], 'rows' => $rows];

            case 'receipts_payments':
                $in = Receipt::whereBetween('receipt_date', [$from, $to])->with(['client', 'case'])->get()
                    ->map(fn ($r) => ['date' => $r->receipt_date->toDateString(), 'code' => $r->code, 'type' => 'قبض', 'party' => $r->client?->name, 'case' => $r->case?->code, 'amount' => round((float) $r->amount, 2)]);
                $out = Payment::whereBetween('payment_date', [$from, $to])->with('case')->get()
                    ->map(fn ($p) => ['date' => $p->payment_date->toDateString(), 'code' => $p->code, 'type' => 'صرف', 'party' => $p->beneficiary, 'case' => $p->case?->code, 'amount' => round((float) $p->amount, 2)]);

                return ['headings' => ['التاريخ', 'رقم السند', 'النوع', 'الطرف', 'القضية', 'المبلغ'], 'rows' => $in->concat($out)->sortBy('date')->values()->all()];

            case 'cash_banks':
                $rows = [];
                foreach (ChartOfAccount::where('type', 'asset')->whereIn('code', ['1110', '1120'])->orderBy('code')->get() as $account) {
                    $bal = (clone $base)->where('l.account_id', $account->id)
                        ->selectRaw('SUM(l.debit) - SUM(l.credit) as balance')->first();
                    $rows[] = ['code' => $account->code, 'account' => $account->name_ar ?: $account->name, 'balance' => round((float) ($bal->balance ?? 0), 2)];
                }

                return ['headings' => ['رقم الحساب', 'الصندوق / البنك', 'الرصيد'], 'rows' => $rows];

            case 'revenue':
            case 'expenses':
                $model = $report === 'revenue' ? \App\Models\Revenue::class : Expense::class;
                $dateCol = $report === 'revenue' ? 'revenue_date' : 'expense_date';
                $rows = $model::whereBetween($dateCol, [$from, $to])
                    ->when($request->query('case_id'), fn ($s, $v) => $s->where('case_id', $v))
                    ->when($request->query('lawyer_id'), fn ($s, $v) => $s->where('lawyer_id', $v))
                    ->with('case')
                    ->orderBy($dateCol)->get()
                    ->map(fn ($r) => [
                        'date' => $r->{$dateCol}->toDateString(),
                        'code' => $r->code,
                        'category' => $r->category,
                        'case' => $r->case?->code,
                        'description' => $r->description ?? $r->beneficiary,
                        'amount' => round((float) $r->amount, 2),
                    ])->all();

                return ['headings' => ['التاريخ', 'الرقم', 'التصنيف', 'القضية', 'البيان', 'المبلغ'], 'rows' => $rows];
        }

        return ['headings' => [], 'rows' => []];
    }
}
