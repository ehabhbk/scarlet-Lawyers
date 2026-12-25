<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            LoginAttempt::create([
                'email' => $credentials['email'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'successful' => false,
                'reason' => 'invalid_credentials',
            ]);
            $this->audit->log('auth.login_failed', null, null, ['email' => $credentials['email']]);

            throw ValidationException::withMessages(['email' => 'بيانات الدخول غير صحيحة.']);
        }

        if ($user->status !== 'active') {
            LoginAttempt::create([
                'email' => $credentials['email'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'successful' => false,
                'reason' => 'account_' . $user->status,
            ]);

            throw ValidationException::withMessages(['email' => 'هذا الحساب غير نشط. يرجى مراجعة مدير النظام.']);
        }

        $user->update(['last_login_at' => now()]);
        LoginAttempt::create([
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'successful' => true,
        ]);
        $this->audit->log('auth.login', $user);

        $token = $user->createToken('scarlet-web', ['*'], now()->addDays(7))->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'data' => [
                'token' => $token,
                'user' => $this->userPayload($user),
                'permissions' => $user->allPermissionNames(),
                'roles' => $user->roles->pluck('slug')->all(),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles', 'lawyer']);

        return response()->json([
            'data' => [
                'user' => $this->userPayload($user),
                'permissions' => $user->allPermissionNames(),
                'roles' => $user->roles->pluck('slug')->all(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->audit->log('auth.logout', $request->user());
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'تم تسجيل الخروج بنجاح.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        $payload = ['message' => 'تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني.'];
        if (config('app.debug')) {
            $token = DB::table('password_reset_tokens')->where('email', $request->email)->value('token');
            $payload['reset_url'] = url('/reset-password?token=' . $token . '&email=' . urlencode($request->email));
        }

        return response()->json($payload);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                $this->audit->log('auth.password_reset', $user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => 'تم تحديث كلمة المرور بنجاح. يمكنك تسجيل الدخول الآن.']);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_path' => $user->avatar_path,
            'status' => $user->status,
            'lawyer_id' => $user->lawyerId(),
            'preferred_locale' => $user->preferred_locale,
            'last_login_at' => $user->last_login_at,
            'roles' => $user->roles->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'slug' => $r->slug, 'label_ar' => $r->label_ar]),
        ];
    }
}
