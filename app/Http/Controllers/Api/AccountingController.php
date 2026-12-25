<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccountingPeriod;
use App\Models\JournalEntry;
use App\Models\Setting;
use App\Services\AccountingService;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AccountingController extends Controller
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly AuditService $audit,
    ) {}

    public function post(int $id): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('accounting.post'), 403);
        $entry = JournalEntry::findOrFail($id);

        return response()->json([
            'message' => 'تم ترحيل القيد بنجاح.',
            'data' => $this->accounting->post($entry),
        ]);
    }

    public function reverse(Request $request, int $id): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('accounting.post'), 403);
        $entry = JournalEntry::findOrFail($id);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        return response()->json([
            'message' => 'تم عكس القيد بقيد عكسي متوازن.',
            'data' => $this->accounting->reverse($entry, $data['reason'] ?? null),
        ]);
    }

    public function closePeriod(Request $request, int $id): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('accounting_settings.manage'), 403);
        $period = AccountingPeriod::findOrFail($id);
        if ($period->is_closed) {
            throw ValidationException::withMessages(['period' => 'الفترة مقفلة مسبقاً.']);
        }
        $period->update([
            'is_closed' => true,
            'closed_by' => auth()->id(),
            'closed_at' => now(),
        ]);
        $this->audit->log('accounting.period_closed', $period, ['is_closed' => false], ['is_closed' => true]);

        return response()->json(['message' => 'تم إقفال الفترة المحاسبية.', 'data' => $period]);
    }

    public function settings(Request $request): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('settings.update'), 403);
        $data = $request->validate(['settings' => ['required', 'array'], 'settings.*.key' => ['required', 'string'], 'settings.*.value' => ['nullable', 'string']]);

        foreach ($data['settings'] as $item) {
            Setting::updateOrCreate(
                ['key' => $item['key']],
                ['value' => $item['value'], 'group' => $item['group'] ?? 'general', 'type' => $item['type'] ?? 'string']
            );
        }
        $this->audit->log('settings.updated', null, null, $data['settings']);

        return response()->json(['message' => 'تم حفظ الإعدادات.', 'data' => Setting::orderBy('group')->get()]);
    }
}
