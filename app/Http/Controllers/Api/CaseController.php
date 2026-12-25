<?php

namespace App\Http\Controllers\Api;

use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaseController extends ResourceController
{
    protected string $resource = 'cases';

    public function full(Request $request, int $id): JsonResponse
    {
        $this->authorizeAction('view');
        $case = \App\Models\LegalCase::with([
            'client', 'lawyer.user', 'secretary', 'court', 'judge',
            'caseLawyers.lawyer', 'parties', 'sessions.court', 'sessions.lawyer',
            'sessions.sessionExpenses', 'documents.uploader',
            'caseDocuments.document', 'judgments', 'appeals', 'tasks',
            'invoices.items', 'receipts', 'payments', 'expenses', 'revenues',
            'journalEntries.lines.account', 'powersOfAttorney',
        ])->findOrFail($id);

        abort_unless($this->access->canViewCase(auth()->user(), $case), 403);

        $activities = AuditLog::where('model_type', \App\Models\LegalCase::class)
            ->where('model_id', $case->id)
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();

        return response()->json(['data' => [
            'case' => $case,
            'activities' => $activities,
            'summary' => [
                'agreed_fee' => $case->agreed_fee,
                'paid_amount' => $case->paid_amount,
                'remaining_amount' => $case->remaining_amount,
                'sessions_count' => $case->sessions()->count(),
                'upcoming_sessions' => $case->sessions()->where('status', 'upcoming')->count(),
                'documents_count' => $case->documents()->count(),
                'judgments_count' => $case->judgments()->count(),
                'invoiced' => (float) $case->invoices()->sum('total'),
                'expenses' => (float) $case->expenses()->sum('amount'),
            ],
        ]]);
    }
}
