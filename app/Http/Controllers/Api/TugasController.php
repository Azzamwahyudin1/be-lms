<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tugas\StoreTugasRequest;
use App\Http\Requests\Tugas\UpdateTugasRequest;
use App\Models\Kelas;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TugasController extends Controller
{
    public function index(Request $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('viewAny', [Tugas::class, $kelas]);

        $user = $request->user();

        $query = $kelas->tugas()
            ->withCount('pengumpulan as jumlah_pengumpulan')
            ->orderBy('tenggat_waktu');

        if ($user->isMurid()) {
            $query->with(['pengumpulan' => fn ($q) => $q->where('id_murid', $user->id)]);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where('judul_tugas', 'ilike', "%{$search}%");
        }

        $tugasList = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar tugas kelas berhasil diambil.',
            'data' => $tugasList->map(fn (Tugas $tugas) => $this->formatTugas($tugas, $user))->values(),
        ], 200);
    }

    public function store(StoreTugasRequest $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('create', [Tugas::class, $kelas]);

        $validated = $request->validated();

        $tugas = Tugas::create([
            'id_kelas' => $kelas->id_kelas,
            'judul_tugas' => $validated['judul_tugas'],
            'instruksi' => $validated['instruksi'],
            'tenggat_waktu' => $validated['tenggat_waktu'],
            'nilai_maksimal' => $validated['nilai_maksimal'] ?? 100.00,
        ]);

        $tugas->loadCount('pengumpulan as jumlah_pengumpulan');

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil dibuat.',
            'data' => $this->formatTugas($tugas, $request->user()),
        ], 201);
    }

    public function show(Request $request, Tugas $tugas): JsonResponse
    {
        $tugas->loadMissing('kelas');
        Gate::authorize('view', $tugas);

        $user = $request->user();
        $tugas->loadCount('pengumpulan as jumlah_pengumpulan');

        if ($user->isMurid()) {
            $tugas->load(['pengumpulan' => fn ($q) => $q->where('id_murid', $user->id)]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail tugas berhasil diambil.',
            'data' => $this->formatTugas($tugas, $user),
        ], 200);
    }

    public function update(UpdateTugasRequest $request, Tugas $tugas): JsonResponse
    {
        $tugas->loadMissing('kelas');
        Gate::authorize('update', $tugas);

        $tugas->update($request->validated());

        $tugas = $tugas->fresh();
        $tugas->loadCount('pengumpulan as jumlah_pengumpulan');

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil diperbarui.',
            'data' => $this->formatTugas($tugas, $request->user()),
        ], 200);
    }

    public function destroy(Tugas $tugas): JsonResponse
    {
        $tugas->loadMissing('kelas');
        Gate::authorize('delete', $tugas);

        // Soft delete agar riwayat pengumpulan & nilai tetap terjaga
        $tugas->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil dihapus.',
            'data' => null,
        ], 200);
    }

    private function formatTugas(Tugas $tugas, User $user): array
    {
        $data = [
            'id_tugas' => $tugas->id_tugas,
            'id_kelas' => $tugas->id_kelas,
            'judul_tugas' => $tugas->judul_tugas,
            'instruksi' => $tugas->instruksi,
            'tenggat_waktu' => $tugas->tenggat_waktu?->toISOString(),
            'is_lewat_tenggat' => $tugas->tenggat_waktu ? now()->greaterThan($tugas->tenggat_waktu) : false,
            'nilai_maksimal' => (float) $tugas->nilai_maksimal,
            'jumlah_pengumpulan' => $tugas->jumlah_pengumpulan ?? 0,
            'created_at' => $tugas->created_at?->toISOString(),
            'updated_at' => $tugas->updated_at?->toISOString(),
        ];

        if ($user->isMurid() && $tugas->relationLoaded('pengumpulan')) {
            $sub = $tugas->pengumpulan->first();
            $data['pengumpulan_saya'] = $sub ? [
                'id_pengumpulan' => $sub->id_pengumpulan,
                'tautan_file' => $sub->tautan_file,
                'file_url' => $sub->tautan_file ? Storage::disk('public')->url($sub->tautan_file) : null,
                'waktu_kumpul' => $sub->waktu_kumpul?->toISOString(),
                'is_terlambat' => $sub->is_terlambat,
                'nilai' => $sub->nilai !== null ? (float) $sub->nilai : null,
            ] : null;
        }

        return $data;
    }
}
