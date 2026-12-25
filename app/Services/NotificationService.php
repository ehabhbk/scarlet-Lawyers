<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function __construct(private readonly AuditService $audit) {}

    public function create(
        ?int $userId,
        string $type,
        string $title,
        ?string $body = null,
        array $data = [],
        string $channel = 'in_app',
        ?\Carbon\CarbonInterface $scheduledFor = null
    ): Notification {
        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
            'channel' => $channel,
            'scheduled_for' => $scheduledFor,
            'sent_at' => $scheduledFor ? null : now(),
        ]);
    }

    public function notifyRole(string $roleSlug, string $type, string $title, ?string $body = null, array $data = []): void
    {
        $users = User::whereHas('roles', fn ($q) => $q->where('slug', $roleSlug))->get();
        foreach ($users as $user) {
            $this->create($user->id, $type, $title, $body, $data);
            $this->sendEmail($user, $title, $body);
        }
    }

    public function notifyCaseAssignment(?int $userId, string $title, string $body, array $data = []): void
    {
        if (! $userId) {
            return;
        }
        $this->create($userId, 'case_assignment', $title, $body, $data);
        $user = User::find($userId);
        if ($user) {
            $this->sendEmail($user, $title, $body);
        }
    }

    public function sendEmail(User $user, string $title, ?string $body): void
    {
        try {
            Mail::raw(($body ?? '') . "\n\nSCARLET", function ($message) use ($user, $title) {
                $message->to($user->email)->subject('SCARLET — ' . $title);
            });
        } catch (\Throwable) {
            // Mail driver failures must not break business transactions.
        }
    }

    /**
     * Scheduled job entry point: upcoming hearings, expiring POAs/contracts, due invoices.
     */
    public function dispatchReminders(): int
    {
        $count = 0;
        $leadDays = (int) (\App\Models\Setting::where('key', 'notifications.hearing_lead_days')->value('value') ?: 2);

        $hearings = \App\Models\CaseSession::where('status', 'upcoming')
            ->whereDate('hearing_date', '>=', now()->toDateString())
            ->whereDate('hearing_date', '<=', now()->addDays($leadDays)->toDateString())
            ->with('case.lawyer.user')
            ->get();

        foreach ($hearings as $hearing) {
            $userId = $hearing->lawyer?->user_id;
            $exists = Notification::where('user_id', $userId)
                ->where('type', 'hearing_reminder')
                ->where('data->hearing_id', $hearing->id)
                ->whereDate('created_at', today())
                ->exists();
            if ($exists) {
                continue;
            }
            $this->create(
                $userId,
                'hearing_reminder',
                'جلسة قريبة: ' . ($hearing->case?->title ?? $hearing->code),
                "{$hearing->hearing_date} {$hearing->hearing_time} — {$hearing->court_name}",
                ['hearing_id' => $hearing->id, 'case_id' => $hearing->case_id]
            );
            $count++;
        }

        foreach (\App\Models\PowerOfAttorney::where('status', 'active')->whereDate('expiry_date', '<=', now()->addDays(15))->get() as $poa) {
            $this->notifyRole('office-manager', 'poa_expiring', 'توكيل قارب على الانتهاء: ' . $poa->code, "تاريخ الانتهاء {$poa->expiry_date}", ['poa_id' => $poa->id]);
            $count++;
        }

        foreach (\App\Models\Contract::where('status', 'active')->whereDate('end_date', '<=', now()->addDays(15))->get() as $contract) {
            $this->notifyRole('office-manager', 'contract_expiring', 'عقد قارب على الانتهاء: ' . $contract->code, "تاريخ الانتهاء {$contract->end_date}", ['contract_id' => $contract->id]);
            $count++;
        }

        foreach (\App\Models\Invoice::whereIn('status', ['issued', 'partial'])->whereDate('due_date', '<', now()->toDateString())->get() as $invoice) {
            $this->notifyRole('accountant', 'invoice_overdue', 'فاتورة متأخرة: ' . $invoice->code, "المتبقي {$invoice->remaining}", ['invoice_id' => $invoice->id]);
            $count++;
        }

        return $count;
    }
}
