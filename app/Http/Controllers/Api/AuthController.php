<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $role = Role::from($validated['role']);

        $user = User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => Str::lower($validated['email']),
            'password_hash' => $validated['password'], // otomatis di-hash oleh cast 'hashed' di Model User
            'role' => $role,
            'nomor_induk' => $role === Role::MURID ? ($validated['nomor_induk'] ?? null) : null,
            'bidang_keahlian' => $role === Role::PENGAJAR ? ($validated['bidang_keahlian'] ?? null) : null,
            'status_akun' => StatusAkun::AKTIF,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi akun berhasil.',
            'data' => [
                'user' => $this->formatUser($user),
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in_minutes' => config('sanctum.expiration', 30),
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = Str::lower($validated['email']);
        $throttleKey = Str::transliterate($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak percobaan login gagal. Akun dikunci sementara selama 15 menit.',
                'data' => [
                    'retry_after_seconds' => $seconds,
                ],
            ], 429);
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($validated['password'], $user->password_hash)) {
            RateLimiter::hit($throttleKey, 900); // kunci 15 menit (900 detik)

            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
                'data' => null,
            ], 401);
        }

        if (! $user->isAktif()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.',
                'data' => null,
            ], 403);
        }

        RateLimiter::clear($throttleKey);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => $this->formatUser($user),
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in_minutes' => config('sanctum.expiration', 30),
            ],
        ], 200);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        // Status result tidak dibedakan agar keberadaan email tidak bocor.
        Password::sendResetLink(['email' => Str::lower($validated['email'])]);

        return response()->json([
            'success' => true,
            'message' => 'Jika email terdaftar, tautan reset password telah dikirim.',
            'data' => null,
        ], 200);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            [
                'email' => Str::lower($validated['email']),
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password) {
                $user->forceFill(['password_hash' => $password])->save();
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'success' => false,
                'message' => __($status),
                'data' => null,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil direset. Silakan login dengan password baru.',
            'data' => null,
        ], 200);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Data profil berhasil diambil.',
            'data' => $this->formatUser($request->user()),
        ], 200);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $payload = [];

        if (isset($validated['nama_lengkap'])) {
            $payload['nama_lengkap'] = $validated['nama_lengkap'];
        }

        if (isset($validated['email'])) {
            $payload['email'] = Str::lower($validated['email']);
        }

        if ($user->isMurid() && array_key_exists('nomor_induk', $validated)) {
            $payload['nomor_induk'] = $validated['nomor_induk'];
        }

        if ($user->isPengajar() && array_key_exists('bidang_keahlian', $validated)) {
            $payload['bidang_keahlian'] = $validated['bidang_keahlian'];
        }

        if (! empty($validated['password'])) {
            $payload['password_hash'] = $validated['password'];
        }

        $user->update($payload);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->formatUser($user->fresh()),
        ], 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
            'data' => null,
        ], 200);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'role' => $user->role->value,
            'nomor_induk' => $user->nomor_induk,
            'bidang_keahlian' => $user->bidang_keahlian,
            'status_akun' => $user->status_akun->value,
            'created_at' => $user->created_at?->toISOString(),
            'updated_at' => $user->updated_at?->toISOString(),
        ];
    }
}
