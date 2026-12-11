<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = User::query()->orderByDesc('created_at');

        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        if ($request->filled('status_akun')) {
            $query->where('status_akun', $request->query('status_akun'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('nomor_induk', 'ilike', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengguna berhasil diambil.',
            'data' => collect($paginator->items())->map(fn (User $user) => $this->formatUser($user))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 200);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $role = Role::from($validated['role']);

        $user = User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => Str::lower($validated['email']),
            'password_hash' => $validated['password'],
            'role' => $role,
            'nomor_induk' => $role === Role::MURID ? ($validated['nomor_induk'] ?? null) : null,
            'bidang_keahlian' => $role === Role::PENGAJAR ? ($validated['bidang_keahlian'] ?? null) : null,
            'status_akun' => isset($validated['status_akun'])
                ? StatusAkun::from($validated['status_akun'])
                : StatusAkun::AKTIF,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Akun pengguna berhasil dibuat.',
            'data' => $this->formatUser($user),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail pengguna berhasil diambil.',
            'data' => $this->formatUser($user),
        ], 200);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();

        if ($request->user()->id === $user->id) {
            if (isset($validated['status_akun']) && $validated['status_akun'] === StatusAkun::TIDAK_AKTIF->value) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                    'data' => null,
                ], 422);
            }

            if (isset($validated['role']) && $validated['role'] !== Role::ADMIN->value) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak dapat mengubah role akun Anda sendiri.',
                    'data' => null,
                ], 422);
            }
        }

        $payload = [];

        if (isset($validated['nama_lengkap'])) {
            $payload['nama_lengkap'] = $validated['nama_lengkap'];
        }

        if (isset($validated['email'])) {
            $payload['email'] = Str::lower($validated['email']);
        }

        if (! empty($validated['password'])) {
            $payload['password_hash'] = $validated['password'];
        }

        if (isset($validated['role'])) {
            $payload['role'] = Role::from($validated['role']);
        }

        if (array_key_exists('nomor_induk', $validated)) {
            $payload['nomor_induk'] = $validated['nomor_induk'];
        }

        if (array_key_exists('bidang_keahlian', $validated)) {
            $payload['bidang_keahlian'] = $validated['bidang_keahlian'];
        }

        if (isset($validated['status_akun'])) {
            $payload['status_akun'] = StatusAkun::from($validated['status_akun']);
        }

        $user->update($payload);

        if ($user->fresh()->status_akun === StatusAkun::TIDAK_AKTIF) {
            $user->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Data pengguna berhasil diperbarui.',
            'data' => $this->formatUser($user->fresh()),
        ], 200);
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat mengubah status akun Anda sendiri.',
                'data' => null,
            ], 422);
        }

        $status = StatusAkun::from($request->validated('status_akun'));

        $user->update([
            'status_akun' => $status,
        ]);

        if ($status === StatusAkun::TIDAK_AKTIF) {
            $user->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Status akun pengguna berhasil diperbarui menjadi '.$status->value.'.',
            'data' => $this->formatUser($user->fresh()),
        ], 200);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri.',
                'data' => null,
            ], 422);
        }

        try {
            $user->tokens()->delete();
            $user->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                return response()->json([
                    'success' => false,
                    'message' => 'Pengguna tidak dapat dihapus karena masih memiliki data kelas, pendaftaran, atau tugas terkait. Nonaktifkan status akun sebagai gantinya.',
                    'data' => null,
                ], 422);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Akun pengguna berhasil dihapus permanen.',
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
