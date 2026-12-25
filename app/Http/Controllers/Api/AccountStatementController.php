<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Lawyer;
use App\Models\LawyerCommission;
use App\Models\Payroll;
use App\Models\Receipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountStatementController extends Controller
{
    public function client(Request $request, int $clientId): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('client_accounts.view'), 403);
        $client = Client::findOrFail($clientId);
        $receivableIds = ChartOfAccount::where('type', 'asset')->where('code', 'like', '113%')->pluck('id');

        $lines = DB::table('journal_entry_lines as l')
            ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
            ->where('j.status', 'posted')->whereNull('j.deleted_at')
            ->where('l.client_id', $clientId)
            ->whereIn('l.account_id', $receivableIds)
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('j.entry_date', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('j.entry_date', '<=', $v))
            ->orderBy('j.entry_date')->orderBy('j.id')
            ->select('j.entry_date', 'j.code', 'j.description', 'j.type', 'l.debit', 'l.credit')
            ->get();

        $running = 0;
        $rows = [];
        foreach ($lines as $line) {
            $running += (float) $line->debit - (float) $line->credit;
            $rows[] = [
                'date' => $line->entry_date,
                'document' => $line->code,
                'type' => $line->type,
                'description' => $line->description,
                'debit' => round((float) $line->debit, 2),
                'credit' => round((float) $line->credit, 2),
                'balance' => round($running, 2),
            ];
        }

        return response()->json(['data' => [
            'client' => $client,
            'summary' => [
                'total_invoices' => round((float) Invoice::where('client_id', $clientId)->sum('total'), 2),
                'total_receipts' => round((float) Receipt::where('client_id', $clientId)->sum('amount'), 2),
                'cases_fees' => round((float) $client->cases()->sum('agreed_fee'), 2),
                'expenses_charged' => round((float) Expense::whereHas('case', fn ($q) => $q->where('client_id', $clientId))->sum('amount'), 2),
                'balance_due' => round(max(0, $running), 2),
            ],
            'rows' => $rows,
        ]]);
    }

    public function lawyer(Request $request, int $lawyerId): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('lawyer_accounts.view'), 403);
        $lawyer = Lawyer::findOrFail($lawyerId);
        $commissions = LawyerCommission::where('lawyer_id', $lawyerId)
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->with('case')->latest()->get();
        $payrolls = Payroll::where('lawyer_id', $lawyerId)->with('journalEntry')->latest()->get();
        $sessionFees = \App\Models\CaseSession::where('lawyer_id', $lawyerId)
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('hearing_date', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('hearing_date', '<=', $v))
            ->with('case')->get();

        return response()->json(['data' => [
            'lawyer' => $lawyer,
            'summary' => [
                'basic_salary' => round((float) $lawyer->salary, 2),
                'commission_rate' => $lawyer->commission_rate,
                'total_commissions' => round((float) $commissions->sum('amount'), 2),
                'unpaid_commissions' => round((float) $commissions->where('paid', false)->sum('amount'), 2),
                'total_payrolls' => round((float) $payrolls->sum('net_salary'), 2),
                'session_fees' => round((float) $sessionFees->sum('fee'), 2),
                'cases_count' => $lawyer->cases()->count(),
            ],
            'commissions' => $commissions,
            'payrolls' => $payrolls,
            'session_fees' => $sessionFees->map(fn ($s) => [
                'date' => $s->hearing_date,
                'code' => $s->code,
                'case' => $s->case?->code,
                'fee' => $s->fee,
            ])->values(),
        ]]);
    }
}
