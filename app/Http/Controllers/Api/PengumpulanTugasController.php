<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tugas\GradePengumpulanRequest;
use App\Http\Requests\Tugas\SubmitTugasRequest;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PengumpulanTugasController extends Controller
{
    public function submit(SubmitTugasRequest $request, Tugas $tugas): JsonResponse
    {
        $tugas->loadMissing('kelas');
        Gate::authorize('submit', $tugas);

        $user = $request->user();

        $existing = PengumpulanTugas::where('id_tugas', $tugas->id_tugas)
            ->where('id_murid', $user->id)
            ->first();

        if ($existing && $existing->nilai !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas sudah dinilai oleh pengajar sehingga file pengumpulan tidak dapat diubah.',
                'data' => null,
            ], 422);
        }

        $path = $request->file('file')->store("pengumpulan/tugas_{$tugas->id_tugas}", 'public');

        if ($existing && $existing->tautan_file) {
            Storage::disk('public')->delete($existing->tautan_file);
        }

        $waktuKumpul = now();
        $isTerlambat = $tugas->tenggat_waktu ? $waktuKumpul->greaterThan($tugas->tenggat_waktu) : false;
        $isUpdate = (bool) $existing;

        $pengumpulan = PengumpulanTugas::updateOrCreate(
            [
                'id_tugas' => $tugas->id_tugas,
                'id_murid' => $user->id,
            ],
            [
                'tautan_file' => $path,
                'waktu_kumpul' => $waktuKumpul,
                'is_terlambat' => $isTerlambat,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => $isUpdate
                ? 'File pengumpulan tugas berhasil diperbarui.'
                : 'Tugas berhasil dikumpulkan.',
            'data' => $this->formatPengumpulan($pengumpulan),
        ], $isUpdate ? 200 : 201);
    }

    public function mySubmission(Request $request, Tugas $tugas): JsonResponse
    {
        $tugas->loadMissing('kelas');
        Gate::authorize('submit', $tugas);

        $pengumpulan = PengumpulanTugas::where('id_tugas', $tugas->id_tugas)
            ->where('id_murid', $request->user()->id)
            ->first();

        return response()->json([
            'success' => true,
            'message' => $pengumpulan
                ? 'Data pengumpulan tugas Anda berhasil diambil.'
                : 'Anda belum mengumpulkan tugas ini.',
            'data' => $pengumpulan ? $this->formatPengumpulan($pengumpulan) : null,
        ], 200);
    }

    public function indexByTugas(Request $request, Tugas $tugas): JsonResponse
    {
        $tugas->loadMissing('kelas');
        Gate::authorize('viewSubmissions', $tugas);

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = PengumpulanTugas::query()
            ->where('id_tugas', $tugas->id_tugas)
            ->with(['murid:id,nama_lengkap,email,nomor_induk'])
            ->orderByDesc('waktu_kumpul');

        if ($request->filled('is_terlambat')) {
            $isTerlambat = filter_var($request->query('is_terlambat'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isTerlambat !== null) {
                $query->where('is_terlambat', $isTerlambat);
            }
        }

        if ($request->query('status_nilai') === 'sudah_dinilai') {
            $query->whereNotNull('nilai');
        } elseif ($request->query('status_nilai') === 'belum_dinilai') {
            $query->whereNull('nilai');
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
            'message' => 'Daftar pengumpulan tugas berhasil diambil.',
            'data' => collect($paginator->items())
                ->map(fn (PengumpulanTugas $item) => $this->formatPengumpulan($item, includeMurid: true))
                ->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 200);
    }

    public function grade(GradePengumpulanRequest $request, PengumpulanTugas $pengumpulan): JsonResponse
    {
        $pengumpulan->loadMissing(['tugas.kelas', 'murid:id,nama_lengkap,email,nomor_induk']);
        Gate::authorize('grade', $pengumpulan->tugas);

        $pengumpulan->update([
            'nilai' => $request->validated('nilai'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Nilai tugas berhasil disimpan.',
            'data' => $this->formatPengumpulan($pengumpulan->fresh(['murid:id,nama_lengkap,email,nomor_induk']), includeMurid: true),
        ], 200);
    }

    private function formatPengumpulan(PengumpulanTugas $item, bool $includeMurid = false): array
    {
        $data = [
            'id_pengumpulan' => $item->id_pengumpulan,
            'id_tugas' => $item->id_tugas,
            'id_murid' => $item->id_murid,
            'tautan_file' => $item->tautan_file,
            'file_url' => $item->tautan_file ? Storage::disk('public')->url($item->tautan_file) : null,
            'waktu_kumpul' => $item->waktu_kumpul?->toISOString(),
            'is_terlambat' => $item->is_terlambat,
            'nilai' => $item->nilai !== null ? (float) $item->nilai : null,
            'status_penilaian' => $item->nilai !== null ? 'sudah_dinilai' : 'belum_dinilai',
            'created_at' => $item->created_at?->toISOString(),
            'updated_at' => $item->updated_at?->toISOString(),
        ];

        if ($includeMurid && $item->relationLoaded('murid') && $item->murid) {
            $data['murid'] = [
                'id' => $item->murid->id,
                'nama_lengkap' => $item->murid->nama_lengkap,
                'email' => $item->murid->email,
                'nomor_induk' => $item->murid->nomor_induk,
            ];
        }

        return $data;
    }
}
