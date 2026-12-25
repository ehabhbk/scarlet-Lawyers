<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationCenterController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $q = Notification::where(fn ($s) => $s->where('user_id', auth()->id())->orWhereNull('user_id'))
            ->when($request->boolean('unread'), fn ($s) => $s->whereNull('read_at'))
            ->latest()->paginate(min(100, (int) $request->query('per_page', 20)));

        return response()->json(['data' => $q]);
    }

    public function unreadCount(): JsonResponse
    {
        return response()->json(['data' => [
            'count' => Notification::where(fn ($s) => $s->where('user_id', auth()->id())->orWhereNull('user_id'))
                ->whereNull('read_at')->count(),
        ]]);
    }

    public function markRead(int $id): JsonResponse
    {
        $notification = Notification::where(fn ($s) => $s->where('user_id', auth()->id())->orWhereNull('user_id'))
            ->findOrFail($id);
        $notification->update(['read_at' => now()]);

        return response()->json(['message' => 'تم تحديد الإشعار كمقروء.']);
    }

    public function markAllRead(): JsonResponse
    {
        Notification::where(fn ($s) => $s->where('user_id', auth()->id())->orWhereNull('user_id'))
            ->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'تم تحديد جميع الإشعارات كمقروءة.']);
    }

    public function dispatchReminders(): JsonResponse
    {
        abort_unless(auth()->user()->isSuperAdmin() || auth()->user()->hasRole('office-manager'), 403);

        return response()->json(['message' => 'تم تشغيل فحص التنبيهات.', 'data' => ['created' => $this->notifications->dispatchReminders()]]);
    }
}
