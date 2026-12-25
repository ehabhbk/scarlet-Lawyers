<?php

namespace App\Services;

use App\Models\CaseSession;
use App\Models\LegalCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HearingService
{
    public function __construct(
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function create(array $data): CaseSession
    {
        $case = LegalCase::findOrFail($data['case_id']);

        $session = CaseSession::create(array_merge($data, [
            'code' => $this->codes->next('Hearing'),
            'status' => $data['status'] ?? 'upcoming',
            'court_name' => $data['court_name'] ?? $case->court_name,
            'judge_name' => $data['judge_name'] ?? $case->judge_name,
            'lawyer_id' => $data['lawyer_id'] ?? $case->lawyer_id,
            'created_by' => auth()->id(),
        ]));

        $this->audit->log('hearing.created', $session, null, $session->only(['code', 'case_id', 'hearing_date', 'status']));
        $this->notifications->notifyCaseAssignment(
            $session->lawyer_id ? \App\Models\Lawyer::find($session->lawyer_id)?->user_id : null,
            'جلسة جديدة: ' . $case->title,
            'موعد الجلسة ' . $session->hearing_date . ' ' . ($session->hearing_time ?? '') . ' — ' . ($session->court_name ?? ''),
            ['hearing_id' => $session->id, 'case_id' => $case->id]
        );

        return $session->load(['case', 'court', 'lawyer']);
    }

    public function recordResult(CaseSession $session, array $data): CaseSession
    {
        return DB::transaction(function () use ($session, $data) {
            $old = $session->only(['status', 'postponed', 'next_hearing_date', 'outcome']);

            $session->fill($data);
            if (! empty($data['postponed']) && ! empty($data['next_hearing_date'])) {
                // Suggested next date is stored as a proposal, never auto-confirmed as a new session.
                $session->status = 'postponed';
            } elseif (empty($data['status'])) {
                $session->status = 'held';
            }
            $session->updated_by = auth()->id();
            $session->save();

            if (! empty($data['session_expenses']) && is_array($data['session_expenses'])) {
                foreach ($data['session_expenses'] as $expense) {
                    if (! empty($expense['description']) && ! empty($expense['amount'])) {
                        $session->sessionExpenses()->create([
                            'description' => $expense['description'],
                            'amount' => $expense['amount'],
                            'date' => $expense['date'] ?? now()->toDateString(),
                            'created_by' => auth()->id(),
                        ]);
                    }
                }
                $session->expenses = (float) $session->sessionExpenses()->sum('amount');
                $session->save();
            }

            $this->audit->log('hearing.result_recorded', $session, $old, $session->only(['status', 'postponed', 'next_hearing_date', 'outcome', 'court_decision']));

            return $session->load(['case', 'sessionExpenses']);
        });
    }

    public function postpone(CaseSession $session, string $reason, ?string $suggestedDate = null, ?string $suggestedTime = null): CaseSession
    {
        $session->update([
            'status' => 'postponed',
            'postponed' => true,
            'postpone_reason' => $reason,
            'next_hearing_date' => $suggestedDate,
            'next_hearing_time' => $suggestedTime,
            'updated_by' => auth()->id(),
        ]);

        $this->audit->log('hearing.postponed', $session, ['status' => 'upcoming'], $session->only(['status', 'postpone_reason', 'next_hearing_date']));

        return $session;
    }

    public function delete(CaseSession $session): void
    {
        if ($session->payments()->exists()) {
            throw ValidationException::withMessages(['hearing' => 'لا يمكن حذف جلسة مرتبطة بمدفوعات.']);
        }
        $this->audit->log('hearing.deleted', $session, $session->toArray(), null);
        $session->delete();
    }
}
