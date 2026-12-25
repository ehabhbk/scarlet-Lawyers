<?php

namespace App\Http\Controllers\Api;

use App\Models\CaseSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class HearingController extends ResourceController
{
    protected string $resource = 'hearings';

    public function result(Request $request, int $id): JsonResponse
    {
        $this->authorizeAction('update');
        $session = CaseSession::findOrFail($id);
        abort_unless($this->access->canViewCase(auth()->user(), $session->case), 403);

        $data = $request->validate([
            'outcome' => ['nullable', 'string'],
            'summary' => ['nullable', 'string'],
            'parties_statements' => ['nullable', 'string'],
            'lawyer_requests' => ['nullable', 'string'],
            'court_decision' => ['nullable', 'string'],
            'attendance_status' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:upcoming,held,postponed,cancelled,absent_lawyer,absent_client'],
            'postponed' => ['nullable', 'boolean'],
            'postpone_reason' => ['nullable', 'string'],
            'next_hearing_date' => ['nullable', 'date'],
            'next_hearing_time' => ['nullable', 'date_format:H:i'],
            'fee' => ['nullable', 'numeric', 'min:0'],
            'session_expenses' => ['nullable', 'array'],
            'session_expenses.*.description' => ['required_with:session_expenses', 'string'],
            'session_expenses.*.amount' => ['required_with:session_expenses', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        return response()->json([
            'message' => 'تم تسجيل نتيجة الجلسة.',
            'data' => $this->hearingService->recordResult($session, $data),
        ]);
    }

    public function postpone(Request $request, int $id): JsonResponse
    {
        $this->authorizeAction('update');
        $session = CaseSession::findOrFail($id);
        abort_unless($this->access->canViewCase(auth()->user(), $session->case), 403);

        $data = $request->validate([
            'postpone_reason' => ['required', 'string'],
            'next_hearing_date' => ['nullable', 'date'],
            'next_hearing_time' => ['nullable', 'date_format:H:i'],
        ]);

        return response()->json([
            'message' => 'تم تأجيل الجلسة وتسجيل الموعد المقترح (بانتظار الاعتماد).',
            'data' => $this->hearingService->postpone(
                $session,
                $data['postpone_reason'],
                $data['next_hearing_date'] ?? null,
                $data['next_hearing_time'] ?? null
            ),
        ]);
    }

    public function print(int $id): \Illuminate\Http\Response
    {
        $this->authorizeAction('print');
        $session = CaseSession::with(['case.client', 'case.lawyer', 'court', 'lawyer', 'sessionExpenses'])->findOrFail($id);
        abort_unless($this->access->canViewCase(auth()->user(), $session->case), 403);

        return response()->view('reports.hearing', compact('session'));
    }
}
