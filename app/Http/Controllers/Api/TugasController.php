<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tugas\StoreTugasRequest;
use App\Http\Requests\Tugas\UpdateTugasRequest;
use App\Models\Kelas;
use App\Models\Tugas;
use App\Support\ApiFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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
            'data' => $tugasList->map(fn (Tugas $tugas) => ApiFormatter::tugas($tugas, $user))->values(),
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
            'data' => ApiFormatter::tugas($tugas, $request->user()),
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
            'data' => ApiFormatter::tugas($tugas, $user),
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
            'data' => ApiFormatter::tugas($tugas, $request->user()),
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
}
