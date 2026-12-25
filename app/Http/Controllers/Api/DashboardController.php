<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appeal;
use App\Models\CaseSession;
use App\Models\ChartOfAccount;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Document;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Judgment;
use App\Models\JournalEntry;
use App\Models\Lawyer;
use App\Models\LegalCase;
use App\Models\Notification;
use App\Models\PowerOfAttorney;
use App\Models\Receipt;
use App\Models\Revenue;
use App\Models\Task;
use App\Services\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(private readonly AccessService $access) {}

    public function index(): JsonResponse
    {
        $user = auth()->user();
        $casesQuery = $this->access->scopeCases(LegalCase::query(), $user);
        $hearingsQuery = CaseSession::query();
        if (! $user->canViewAllCases()) {
            $hearingsQuery->whereIn('case_id', $casesQuery->pluck('id'));
        }

        $today = now()->toDateString();
        $weekEnd = now()->addDays(7)->toDateString();

        $revenueAccountIds = ChartOfAccount::where('type', 'revenue')->pluck('id');
        $expenseAccountIds = ChartOfAccount::where('type', 'expense')->pluck('id');
        $receivableAccountIds = ChartOfAccount::where('type', 'asset')->where('code', 'like', '113%')->pluck('id');

        $postedLines = DB::table('journal_entry_lines as l')
            ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
            ->where('j.status', 'posted')
            ->whereNull('j.deleted_at');

        $totalRevenue = (float) (clone $postedLines)->whereIn('l.account_id', $revenueAccountIds)->sum('l.credit')
            - (float) (clone $postedLines)->whereIn('l.account_id', $revenueAccountIds)->sum('l.debit');
        $totalExpenses = (float) (clone $postedLines)->whereIn('l.account_id', $expenseAccountIds)->sum('l.debit')
            - (float) (clone $postedLines)->whereIn('l.account_id', $expenseAccountIds)->sum('l.credit');
        $receivable = (float) (clone $postedLines)->whereIn('l.account_id', $receivableAccountIds)->sum('l.debit')
            - (float) (clone $postedLines)->whereIn('l.account_id', $receivableAccountIds)->sum('l.credit');

        $monthly = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $start = $month->copy()->startOfMonth()->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();
            $rev = (float) (clone $postedLines)->whereIn('l.account_id', $revenueAccountIds)
                ->whereBetween('j.entry_date', [$start, $end])->sum('l.credit')
                - (float) (clone $postedLines)->whereIn('l.account_id', $revenueAccountIds)
                ->whereBetween('j.entry_date', [$start, $end])->sum('l.debit');
            $exp = (float) (clone $postedLines)->whereIn('l.account_id', $expenseAccountIds)
                ->whereBetween('j.entry_date', [$start, $end])->sum('l.debit')
                - (float) (clone $postedLines)->whereIn('l.account_id', $expenseAccountIds)
                ->whereBetween('j.entry_date', [$start, $end])->sum('l.credit');
            $monthly[] = ['month' => $month->format('Y-m'), 'label' => $month->format('M Y'), 'revenue' => round($rev, 2), 'expenses' => round($exp, 2)];
        }

        $stats = [
            'total_cases' => (clone $casesQuery)->count(),
            'active_cases' => (clone $casesQuery)->whereNotIn('status', ['closed', 'archived', 'struck_out', 'judged'])->count(),
            'completed_cases' => (clone $casesQuery)->whereIn('status', ['closed', 'judged'])->count(),
            'new_cases' => (clone $casesQuery)->where('status', 'new')->count(),
            'clients_count' => Client::count(),
            'lawyers_count' => Lawyer::where('employment_status', 'active')->count(),
            'hearings_today' => (clone $hearingsQuery)->whereDate('hearing_date', $today)->count(),
            'hearings_week' => (clone $hearingsQuery)->whereBetween('hearing_date', [$today, $weekEnd])->count(),
            'judgments_count' => Judgment::count(),
            'active_appeals' => Appeal::whereNull('result')->count(),
            'total_revenue' => round($totalRevenue, 2),
            'total_expenses' => round($totalExpenses, 2),
            'net_profit' => round($totalRevenue - $totalExpenses, 2),
            'outstanding_fees' => round(max(0, $receivable), 2),
            'collected_amount' => round((float) Receipt::sum('amount'), 2),
            'pending_tasks' => Task::whereIn('status', ['new', 'in_progress', 'overdue'])->count(),
            'documents_count' => Document::count(),
        ];

        $casesByStatus = (clone $casesQuery)->select('status', DB::raw('count(*) as count'))->groupBy('status')->pluck('count', 'status');
        $casesByType = (clone $casesQuery)->select('type', DB::raw('count(*) as count'))->whereNotNull('type')->groupBy('type')->pluck('count', 'type');
        $casesByCourt = (clone $casesQuery)->select('court_name', DB::raw('count(*) as count'))->whereNotNull('court_name')->groupBy('court_name')->orderByDesc('count')->limit(8)->pluck('count', 'court_name');

        $lawyerPerformance = Lawyer::with('user')
            ->get()
            ->map(function (Lawyer $lawyer) use ($casesQuery, $postedLines, $revenueAccountIds) {
                $caseIds = (clone $casesQuery)->where(function ($q) use ($lawyer) {
                    $q->where('lawyer_id', $lawyer->id)
                        ->orWhereHas('caseLawyers', fn ($sub) => $sub->where('lawyer_id', $lawyer->id));
                })->pluck('id');

                $collected = (float) (clone $postedLines)->whereIn('l.case_id', $caseIds)
                    ->whereIn('l.account_id', $revenueAccountIds)->sum('l.credit');

                return [
                    'id' => $lawyer->id,
                    'name' => $lawyer->full_name,
                    'cases_count' => $caseIds->count(),
                    'revenue' => round($collected, 2),
                ];
            })
            ->sortByDesc('cases_count')
            ->values();

        $alerts = [];
        if (Notification::where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'))->whereNull('read_at')->count()) {
            $alerts[] = ['type' => 'notifications', 'message' => 'لديك إشعارات غير مقروءة', 'count' => Notification::where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'))->whereNull('read_at')->count()];
        }
        $expiringPoa = PowerOfAttorney::where('status', 'active')->whereDate('expiry_date', '<=', now()->addDays(15))->count();
        if ($expiringPoa) {
            $alerts[] = ['type' => 'poa', 'message' => 'توكيلات قاربت على الانتهاء', 'count' => $expiringPoa];
        }
        $expiringContracts = Contract::where('status', 'active')->whereDate('end_date', '<=', now()->addDays(15))->count();
        if ($expiringContracts) {
            $alerts[] = ['type' => 'contracts', 'message' => 'عقود قاربت على الانتهاء', 'count' => $expiringContracts];
        }
        $overdueInvoices = Invoice::whereIn('status', ['issued', 'partial'])->whereDate('due_date', '<', $today)->count();
        if ($overdueInvoices) {
            $alerts[] = ['type' => 'invoices', 'message' => 'فواتير متأخرة السداد', 'count' => $overdueInvoices];
        }

        return response()->json(['data' => [
            'stats' => $stats,
            'charts' => [
                'monthly_finance' => $monthly,
                'cases_by_status' => $casesByStatus,
                'cases_by_type' => $casesByType,
                'cases_by_court' => $casesByCourt,
                'lawyer_performance' => $lawyerPerformance,
            ],
            'recent_cases' => (clone $casesQuery)->with(['client', 'lawyer', 'court'])->latest('id')->limit(6)->get(),
            'upcoming_hearings' => (clone $hearingsQuery)->with(['case.client', 'lawyer', 'court'])
                ->where('status', 'upcoming')->whereDate('hearing_date', '>=', $today)
                ->orderBy('hearing_date')->orderBy('hearing_time')->limit(8)->get(),
            'recent_transactions' => JournalEntry::where('status', 'posted')->with('lines.account')->latest('entry_date')->limit(6)->get(),
            'alerts' => $alerts,
            'pending_tasks' => Task::with(['case', 'assignee'])->whereIn('status', ['new', 'in_progress', 'overdue'])
                ->orderBy('due_date')->limit(8)->get(),
        ]]);
    }
}
