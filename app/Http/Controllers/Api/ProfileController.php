<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'preferred_locale' => ['nullable', 'in:ar,en'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'private');
        }
        unset($data['avatar']);
        $old = $user->only(array_keys($data));
        $user->update($data);
        $this->audit->log('profile.updated', $user, $old, $data);

        return response()->json(['message' => 'تم تحديث الملف الشخصي.', 'data' => $user->fresh(['roles', 'lawyer'])]);
    }

    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);
        }

        $request->user()->update(['password' => Hash::make($data['password'])]);
        $this->audit->log('profile.password_changed', $request->user());

        return response()->json(['message' => 'تم تغيير كلمة المرور بنجاح.']);
    }
}
