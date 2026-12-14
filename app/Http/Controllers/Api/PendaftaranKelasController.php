<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusBelajar;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kelas\GabungKelasRequest;
use App\Http\Requests\Kelas\UpdateStatusBelajarRequest;
use App\Models\Kelas;
use App\Models\PendaftaranKelas;
use App\Models\ProgresMateri;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PendaftaranKelasController extends Controller
{
    public function gabung(GabungKelasRequest $request): JsonResponse
    {
        $user = $request->user();
        $kodeKelas = Str::upper(trim($request->validated('kode_kelas')));

        $kelas = Kelas::with('pengajar:id,nama_lengkap,email,bidang_keahlian')
            ->where('kode_kelas', $kodeKelas)
            ->first();

        if (! $kelas) {
            return response()->json([
                'success' => false,
                'message' => 'Kode kelas tidak ditemukan atau kelas sudah ditutup.',
                'data' => null,
            ], 404);
        }

        $sudahTerdaftar = PendaftaranKelas::where('id_murid', $user->id)
            ->where('id_kelas', $kelas->id_kelas)
            ->exists();

        if ($sudahTerdaftar) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah terdaftar di kelas ini.',
                'data' => null,
            ], 422);
        }

        $pendaftaran = PendaftaranKelas::create([
            'id_murid' => $user->id,
            'id_kelas' => $kelas->id_kelas,
            'tanggal_gabung' => now(),
            'status_belajar' => StatusBelajar::BELUM_DIMULAI,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil bergabung ke kelas '.$kelas->nama_kelas.'.',
            'data' => [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'tanggal_gabung' => $pendaftaran->tanggal_gabung->toISOString(),
                'status_belajar' => $pendaftaran->status_belajar->value,
                'kelas' => [
                    'id_kelas' => $kelas->id_kelas,
                    'kode_kelas' => $kelas->kode_kelas,
                    'nama_kelas' => $kelas->nama_kelas,
                    'deskripsi' => $kelas->deskripsi,
                    'pengajar' => $kelas->pengajar ? [
                        'id' => $kelas->pengajar->id,
                        'nama_lengkap' => $kelas->pengajar->nama_lengkap,
                        'bidang_keahlian' => $kelas->pengajar->bidang_keahlian,
                    ] : null,
                ],
            ],
        ], 201);
    }

    public function kelasSaya(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = PendaftaranKelas::query()
            ->where('id_murid', $user->id)
            ->whereHas('kelas') // otomatis mengabaikan kelas yang sudah di-soft delete
            ->with([
                'kelas' => fn ($q) => $q->with('pengajar:id,nama_lengkap,email,bidang_keahlian')
                    ->withCount(['materi as jumlah_materi', 'tugas as jumlah_tugas']),
            ])
            ->orderByDesc('tanggal_gabung');

        if ($request->filled('status_belajar')) {
            $query->where('status_belajar', $request->query('status_belajar'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->whereHas('kelas', function ($q) use ($search) {
                $q->where('nama_kelas', 'ilike', "%{$search}%")
                    ->orWhere('kode_kelas', 'ilike', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar kelas yang diikuti berhasil diambil.',
            'data' => collect($paginator->items())->map(function (PendaftaranKelas $item) use ($user) {
                $kelas = $item->kelas;

                return [
                    'id_pendaftaran' => $item->id_pendaftaran,
                    'tanggal_gabung' => $item->tanggal_gabung?->toISOString(),
                    'status_belajar' => $item->status_belajar->value,
                    'progres' => $kelas ? $this->hitungProgres($user->id, $kelas) : null,
                    'kelas' => $kelas ? [
                        'id_kelas' => $kelas->id_kelas,
                        'kode_kelas' => $kelas->kode_kelas,
                        'nama_kelas' => $kelas->nama_kelas,
                        'deskripsi' => $kelas->deskripsi,
                        'jumlah_materi' => $kelas->jumlah_materi ?? 0,
                        'jumlah_tugas' => $kelas->jumlah_tugas ?? 0,
                        'pengajar' => $kelas->pengajar ? [
                            'id' => $kelas->pengajar->id,
                            'nama_lengkap' => $kelas->pengajar->nama_lengkap,
                            'bidang_keahlian' => $kelas->pengajar->bidang_keahlian,
                        ] : null,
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

    public function updateStatusBelajar(UpdateStatusBelajarRequest $request, Kelas $kelas): JsonResponse
    {
        $user = $request->user();

        $pendaftaran = PendaftaranKelas::where('id_murid', $user->id)
            ->where('id_kelas', $kelas->id_kelas)
            ->first();

        if (! $pendaftaran) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum terdaftar pada kelas ini.',
                'data' => null,
            ], 404);
        }

        $pendaftaran->update([
            'status_belajar' => $request->validated('status_belajar'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status belajar berhasil diperbarui.',
            'data' => [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'id_kelas' => $kelas->id_kelas,
                'status_belajar' => $pendaftaran->fresh()->status_belajar->value,
            ],
        ], 200);
    }

    public function keluar(Request $request, Kelas $kelas): JsonResponse
    {
        $user = $request->user();

        $pendaftaran = PendaftaranKelas::where('id_murid', $user->id)
            ->where('id_kelas', $kelas->id_kelas)
            ->first();

        if (! $pendaftaran) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak terdaftar di kelas ini.',
                'data' => null,
            ], 404);
        }

        try {
            $pendaftaran->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat keluar dari kelas karena Anda sudah mengumpulkan tugas di kelas ini.',
                    'data' => null,
                ], 422);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Anda berhasil keluar dari kelas.',
            'data' => null,
        ], 200);
    }

    private function hitungProgres(int $idMurid, Kelas $kelas): array
    {
        $materiIds = $kelas->materi()->pluck('id_materi');
        $total = $materiIds->count();
        $selesai = ProgresMateri::where('id_murid', $idMurid)
            ->whereIn('id_materi', $materiIds)
            ->count();

        return [
            'total_materi' => $total,
            'materi_selesai' => $selesai,
            'persentase' => $total > 0 ? (int) round($selesai / $total * 100) : 0,
        ];
    }
}
