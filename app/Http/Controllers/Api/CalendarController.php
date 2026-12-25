<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appeal;
use App\Models\CaseSession;
use App\Models\Contract;
use App\Models\PowerOfAttorney;
use App\Models\Task;
use App\Services\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __construct(private readonly AccessService $access) {}

    public function index(Request $request): JsonResponse
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->endOfMonth()->toDateString());
        $user = auth()->user();
        $visibleCases = $this->access->scopeCases(\App\Models\LegalCase::query(), $user)->pluck('id');

        $events = [];

        CaseSession::whereIn('case_id', $visibleCases)
            ->whereBetween('hearing_date', [$from, $to])
            ->with(['case.client', 'lawyer'])
            ->get()
            ->each(function (CaseSession $s) use (&$events) {
                $events[] = [
                    'id' => 'hearing-' . $s->id,
                    'type' => 'hearing',
                    'title' => ($s->status === 'postponed' ? 'جلسة مؤجلة: ' : 'جلسة: ') . $s->case?->title,
                    'date' => $s->hearing_date->toDateString(),
                    'time' => $s->hearing_time,
                    'status' => $s->status,
                    'case_id' => $s->case_id,
                    'case_code' => $s->case?->code,
                    'lawyer' => $s->lawyer?->full_name,
                    'location' => $s->court_name ?? $s->location,
                ];
            });

        // Suggested postponed hearings (not auto-confirmed)
        CaseSession::whereIn('case_id', $visibleCases)
            ->where('status', 'postponed')
            ->whereNotNull('next_hearing_date')
            ->whereBetween('next_hearing_date', [$from, $to])
            ->with('case')
            ->get()
            ->each(function (CaseSession $s) use (&$events) {
                $events[] = [
                    'id' => 'suggested-' . $s->id,
                    'type' => 'suggested_hearing',
                    'title' => 'موعد مقترح (بانتظار الاعتماد): ' . $s->case?->title,
                    'date' => $s->next_hearing_date->toDateString(),
                    'time' => $s->next_hearing_time,
                    'status' => 'proposed',
                    'case_id' => $s->case_id,
                    'case_code' => $s->case?->code,
                ];
            });

        Task::where(function ($q) use ($visibleCases, $user) {
            $q->whereIn('case_id', $visibleCases)->orWhere('assigned_to', $user->id);
        })->whereNotNull('due_date')->whereBetween('due_date', [$from, $to])
            ->with('case')
            ->get()
            ->each(function (Task $t) use (&$events) {
                $events[] = [
                    'id' => 'task-' . $t->id,
                    'type' => 'memo_deadline',
                    'title' => 'مهمة / موعد مذكرة: ' . $t->title,
                    'date' => $t->due_date->toDateString(),
                    'status' => $t->status,
                    'case_id' => $t->case_id,
                    'case_code' => $t->case?->code,
                ];
            });

        Appeal::whereIn('case_id', $visibleCases)->whereNotNull('legal_deadline')
            ->whereBetween('legal_deadline', [$from, $to])->with('case')
            ->get()->each(function (Appeal $a) use (&$events) {
                $events[] = [
                    'id' => 'appeal-' . $a->id, 'type' => 'appeal_deadline',
                    'title' => 'آخر موعد استئناف: ' . $a->case?->title,
                    'date' => $a->legal_deadline->toDateString(), 'status' => 'deadline',
                    'case_id' => $a->case_id, 'case_code' => $a->case?->code,
                ];
            });

        PowerOfAttorney::where('status', 'active')->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$from, $to])->get()
            ->each(function (PowerOfAttorney $p) use (&$events) {
                $events[] = ['id' => 'poa-' . $p->id, 'type' => 'poa_expiry', 'title' => 'انتهاء توكيل: ' . $p->code, 'date' => $p->expiry_date->toDateString(), 'status' => 'expiry'];
            });

        Contract::where('status', 'active')->whereNotNull('end_date')
            ->whereBetween('end_date', [$from, $to])->get()
            ->each(function (Contract $c) use (&$events) {
                $events[] = ['id' => 'contract-' . $c->id, 'type' => 'contract_expiry', 'title' => 'انتهاء عقد: ' . $c->code, 'date' => $c->end_date->toDateString(), 'status' => 'expiry'];
            });

        usort($events, fn ($a, $b) => strcmp($a['date'] . ($a['time'] ?? ''), $b['date'] . ($b['time'] ?? '')));

        return response()->json(['data' => $events]);
    }
}
