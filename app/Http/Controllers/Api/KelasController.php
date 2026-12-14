<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kelas\StoreKelasRequest;
use App\Http\Requests\Kelas\UpdateKelasRequest;
use App\Models\Kelas;
use App\Models\PendaftaranKelas;
use App\Models\ProgresMateri;
use App\Models\User;
use App\Support\ApiFormatter;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class KelasController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Kelas::class);

        $user = $request->user();
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = Kelas::query()
            ->with(['pengajar:id,nama_lengkap,email,bidang_keahlian'])
            ->withCount([
                'pendaftaran as jumlah_murid',
                'materi as jumlah_materi',
                'tugas as jumlah_tugas',
            ])
            ->orderByDesc('created_at');

        if ($user->isPengajar()) {
            $query->where('id_pengajar', $user->id);
        } elseif ($user->isMurid()) {
            $query->whereHas('pendaftaran', fn ($q) => $q->where('id_murid', $user->id))
                ->with(['pendaftaran' => fn ($q) => $q->where('id_murid', $user->id)]);
        } elseif ($user->isAdmin() && $request->filled('id_pengajar')) {
            $query->where('id_pengajar', (int) $request->query('id_pengajar'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelas', 'ilike', "%{$search}%")
                    ->orWhere('kode_kelas', 'ilike', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar kelas berhasil diambil.',
            'data' => collect($paginator->items())
                ->map(fn (Kelas $kelas) => $this->formatKelas($kelas, $user))
                ->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 200);
    }

    /**
     * Katalog kelas untuk murid: seluruh kelas aktif + penanda sudah terdaftar.
     */
    public function katalog(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = Kelas::query()
            ->with('pengajar:id,nama_lengkap,email,bidang_keahlian')
            ->withCount([
                'pendaftaran as jumlah_murid',
                'materi as jumlah_materi',
                'tugas as jumlah_tugas',
            ])
            ->withExists(['pendaftaran as sudah_terdaftar' => fn ($q) => $q->where('id_murid', $user->id)])
            ->orderByDesc('created_at');

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelas', 'ilike', "%{$search}%")
                    ->orWhere('kode_kelas', 'ilike', "%{$search}%")
                    ->orWhereHas('pengajar', fn ($p) => $p->where('nama_lengkap', 'ilike', "%{$search}%"));
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Katalog kelas berhasil diambil.',
            'data' => collect($paginator->items())
                ->map(fn (Kelas $kelas) => $this->formatKatalogKelas($kelas))
                ->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 200);
    }

    public function store(StoreKelasRequest $request): JsonResponse
    {
        Gate::authorize('create', Kelas::class);

        $user = $request->user();
        $validated = $request->validated();

        $idPengajar = $user->isAdmin()
            ? (int) $validated['id_pengajar']
            : $user->id;

        $kelas = Kelas::create([
            'id_pengajar' => $idPengajar,
            'kode_kelas' => $this->generateUniqueKodeKelas(),
            'nama_kelas' => $validated['nama_kelas'],
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        $kelas->load('pengajar:id,nama_lengkap,email,bidang_keahlian')
            ->loadCount([
                'pendaftaran as jumlah_murid',
                'materi as jumlah_materi',
                'tugas as jumlah_tugas',
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Kelas berhasil dibuat.',
            'data' => $this->formatKelas($kelas, $user),
        ], 201);
    }

    public function show(Request $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('view', $kelas);

        $user = $request->user();

        $kelas->load([
            'pengajar:id,nama_lengkap,email,bidang_keahlian',
            'materi',
            'tugas' => function ($q) use ($user) {
                $q->withCount('pengumpulan as jumlah_pengumpulan');

                if ($user->isMurid()) {
                    $q->with(['pengumpulan' => fn ($sub) => $sub->where('id_murid', $user->id)]);
                }
            },
        ])->loadCount([
            'pendaftaran as jumlah_murid',
            'materi as jumlah_materi',
            'tugas as jumlah_tugas',
        ]);

        if ($user->isMurid()) {
            $kelas->load(['pendaftaran' => fn ($q) => $q->where('id_murid', $user->id)]);
        }

        $data = $this->formatKelas($kelas, $user, includeDetails: true);

        if ($user->isMurid() && isset($data['materi'])) {
            $selesaiIds = ProgresMateri::where('id_murid', $user->id)
                ->whereIn('id_materi', $kelas->materi->pluck('id_materi'))
                ->pluck('id_materi')
                ->all();

            $data['materi'] = collect($data['materi'])
                ->map(fn (array $materi) => [
                    ...$materi,
                    'selesai' => in_array($materi['id_materi'], $selesaiIds, true),
                ])
                ->values();
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail kelas berhasil diambil.',
            'data' => $data,
        ], 200);
    }

    public function update(UpdateKelasRequest $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('update', $kelas);

        $kelas->update($request->validated());

        $kelas->load('pengajar:id,nama_lengkap,email,bidang_keahlian')
            ->loadCount([
                'pendaftaran as jumlah_murid',
                'materi as jumlah_materi',
                'tugas as jumlah_tugas',
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Data kelas berhasil diperbarui.',
            'data' => $this->formatKelas($kelas, $request->user()),
        ], 200);
    }

    public function regenerateKode(Request $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('update', $kelas);

        $kelas->update([
            'kode_kelas' => $this->generateUniqueKodeKelas(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kode kelas baru berhasil dibuat.',
            'data' => [
                'id_kelas' => $kelas->id_kelas,
                'kode_kelas' => $kelas->kode_kelas,
            ],
        ], 200);
    }

    public function destroy(Kelas $kelas): JsonResponse
    {
        Gate::authorize('delete', $kelas);

        // Soft delete sesuai rancangan database agar riwayat nilai/tugas tetap aman
        $kelas->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kelas berhasil dihapus.',
            'data' => null,
        ], 200);
    }

    public function members(Request $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('viewMembers', $kelas);

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = PendaftaranKelas::query()
            ->where('id_kelas', $kelas->id_kelas)
            ->with(['murid:id,nama_lengkap,email,nomor_induk,status_akun'])
            ->orderByDesc('tanggal_gabung');

        if ($request->filled('status_belajar')) {
            $query->where('status_belajar', $request->query('status_belajar'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->whereHas('murid', function ($q) use ($search) {
                $q->where('nama_lengkap', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('nomor_induk', 'ilike', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar murid di kelas berhasil diambil.',
            'data' => collect($paginator->items())->map(function (PendaftaranKelas $item) {
                return [
                    'id_pendaftaran' => $item->id_pendaftaran,
                    'tanggal_gabung' => $item->tanggal_gabung?->toISOString(),
                    'status_belajar' => $item->status_belajar->value,
                    'murid' => $item->murid ? [
                        'id' => $item->murid->id,
                        'nama_lengkap' => $item->murid->nama_lengkap,
                        'email' => $item->murid->email,
                        'nomor_induk' => $item->murid->nomor_induk,
                        'status_akun' => $item->murid->status_akun->value,
                    ] : null,
                ];
            })->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 200);
    }

    public function removeMember(Kelas $kelas, int $idMurid): JsonResponse
    {
        Gate::authorize('removeMember', $kelas);

        $pendaftaran = PendaftaranKelas::where('id_kelas', $kelas->id_kelas)
            ->where('id_murid', $idMurid)
            ->first();

        if (! $pendaftaran) {
            return response()->json([
                'success' => false,
                'message' => 'Murid tidak terdaftar di kelas ini.',
                'data' => null,
            ], 404);
        }

        try {
            $pendaftaran->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                return response()->json([
                    'success' => false,
                    'message' => 'Murid tidak dapat dikeluarkan karena sudah memiliki riwayat pengumpulan tugas di kelas ini.',
                    'data' => null,
                ], 422);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Murid berhasil dikeluarkan dari kelas.',
            'data' => null,
        ], 200);
    }

    private function generateUniqueKodeKelas(): string
    {
        do {
            $kode = Str::upper(Str::random(8));
        } while (Kelas::withTrashed()->where('kode_kelas', $kode)->exists());

        return $kode;
    }

    private function formatKelas(Kelas $kelas, User $user, bool $includeDetails = false): array
    {
        $data = [
            'id_kelas' => $kelas->id_kelas,
            'kode_kelas' => $kelas->kode_kelas,
            'nama_kelas' => $kelas->nama_kelas,
            'deskripsi' => $kelas->deskripsi,
            'pengajar' => $kelas->pengajar ? [
                'id' => $kelas->pengajar->id,
                'nama_lengkap' => $kelas->pengajar->nama_lengkap,
                'email' => $kelas->pengajar->email,
                'bidang_keahlian' => $kelas->pengajar->bidang_keahlian,
            ] : null,
            'jumlah_murid' => $kelas->jumlah_murid ?? 0,
            'jumlah_materi' => $kelas->jumlah_materi ?? 0,
            'jumlah_tugas' => $kelas->jumlah_tugas ?? 0,
            'created_at' => $kelas->created_at?->toISOString(),
            'updated_at' => $kelas->updated_at?->toISOString(),
        ];

        if ($user->isMurid() && $kelas->relationLoaded('pendaftaran')) {
            $pendaftaran = $kelas->pendaftaran->first();
            $data['pendaftaran_saya'] = $pendaftaran ? [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'tanggal_gabung' => $pendaftaran->tanggal_gabung?->toISOString(),
                'status_belajar' => $pendaftaran->status_belajar->value,
            ] : null;
        }

        if ($includeDetails) {
            $data['materi'] = $kelas->materi
                ->map(fn ($materi) => ApiFormatter::materi($materi))
                ->values();
            $data['tugas'] = $kelas->tugas
                ->map(fn ($tugas) => ApiFormatter::tugas($tugas, $user))
                ->values();
        }

        return $data;
    }

    private function formatKatalogKelas(Kelas $kelas): array
    {
        return [
            'id_kelas' => $kelas->id_kelas,
            'kode_kelas' => $kelas->kode_kelas,
            'nama_kelas' => $kelas->nama_kelas,
            'deskripsi' => $kelas->deskripsi,
            'pengajar' => $kelas->pengajar ? [
                'id' => $kelas->pengajar->id,
                'nama_lengkap' => $kelas->pengajar->nama_lengkap,
                'email' => $kelas->pengajar->email,
                'bidang_keahlian' => $kelas->pengajar->bidang_keahlian,
            ] : null,
            'jumlah_murid' => $kelas->jumlah_murid ?? 0,
            'jumlah_materi' => $kelas->jumlah_materi ?? 0,
            'jumlah_tugas' => $kelas->jumlah_tugas ?? 0,
            'sudah_terdaftar' => (bool) $kelas->sudah_terdaftar,
            'created_at' => $kelas->created_at?->toISOString(),
            'updated_at' => $kelas->updated_at?->toISOString(),
        ];
    }
}
