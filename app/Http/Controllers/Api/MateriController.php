<?php

namespace App\Http\Controllers\Api;

use App\Enums\JenisKonten;
use App\Enums\StatusBelajar;
use App\Http\Controllers\Controller;
use App\Http\Requests\Materi\StoreMateriRequest;
use App\Http\Requests\Materi\UpdateMateriRequest;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\PendaftaranKelas;
use App\Models\ProgresMateri;
use App\Support\ApiFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class MateriController extends Controller
{
    public function index(Request $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('viewAny', [Materi::class, $kelas]);

        $query = $kelas->materi();

        if ($request->filled('jenis_konten')) {
            $query->where('jenis_konten', $request->query('jenis_konten'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where('judul_materi', 'ilike', "%{$search}%");
        }

        $materiList = $query->get();

        $user = $request->user();
        $selesaiIds = [];
        $progres = null;

        if ($user->isMurid()) {
            $materiIds = $materiList->pluck('id_materi');

            $selesaiIds = ProgresMateri::where('id_murid', $user->id)
                ->whereIn('id_materi', $materiIds)
                ->pluck('id_materi')
                ->all();

            $totalMateri = $kelas->materi()->count();
            $totalSelesai = ProgresMateri::where('id_murid', $user->id)
                ->whereIn('id_materi', $kelas->materi()->pluck('id_materi'))
                ->count();

            $progres = [
                'total_materi' => $totalMateri,
                'materi_selesai' => $totalSelesai,
                'persentase' => $totalMateri > 0 ? (int) round($totalSelesai / $totalMateri * 100) : 0,
            ];
        }

        $data = $materiList->map(function (Materi $materi) use ($user, $selesaiIds) {
            $row = ApiFormatter::materi($materi);

            if ($user->isMurid()) {
                $row['selesai'] = in_array($materi->id_materi, $selesaiIds, true);
            }

            return $row;
        })->values();

        $response = [
            'success' => true,
            'message' => 'Daftar materi kelas berhasil diambil.',
            'data' => $data,
        ];

        if ($progres !== null) {
            $response['meta'] = ['progres' => $progres];
        }

        return response()->json($response, 200);
    }

    /**
     * Tandai / batalkan tanda selesai materi untuk murid.
     */
    public function setSelesai(Request $request, Materi $materi): JsonResponse
    {
        $materi->loadMissing('kelas');
        Gate::authorize('view', $materi);

        $validated = $request->validate([
            'selesai' => ['required', 'boolean'],
        ]);

        $user = $request->user();
        $kelas = $materi->kelas;

        if ($validated['selesai']) {
            ProgresMateri::updateOrCreate(
                ['id_materi' => $materi->id_materi, 'id_murid' => $user->id],
                ['selesai_pada' => now()]
            );
        } else {
            ProgresMateri::where('id_materi', $materi->id_materi)
                ->where('id_murid', $user->id)
                ->delete();
        }

        $materiIds = $kelas->materi()->pluck('id_materi');
        $totalMateri = $materiIds->count();
        $totalSelesai = ProgresMateri::where('id_murid', $user->id)
            ->whereIn('id_materi', $materiIds)
            ->count();

        $status = StatusBelajar::BELUM_DIMULAI;
        if ($totalSelesai > 0) {
            $status = $totalSelesai >= $totalMateri
                ? StatusBelajar::SELESAI
                : StatusBelajar::BERLANGSUNG;
        }

        PendaftaranKelas::where('id_murid', $user->id)
            ->where('id_kelas', $kelas->id_kelas)
            ->update(['status_belajar' => $status]);

        return response()->json([
            'success' => true,
            'message' => $validated['selesai']
                ? 'Materi ditandai selesai.'
                : 'Tanda selesai materi dibatalkan.',
            'data' => [
                'id_materi' => $materi->id_materi,
                'id_kelas' => $kelas->id_kelas,
                'selesai' => (bool) $validated['selesai'],
                'status_belajar' => $status->value,
                'progres' => [
                    'total_materi' => $totalMateri,
                    'materi_selesai' => $totalSelesai,
                    'persentase' => $totalMateri > 0 ? (int) round($totalSelesai / $totalMateri * 100) : 0,
                ],
            ],
        ], 200);
    }

    public function store(StoreMateriRequest $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('create', [Materi::class, $kelas]);

        $validated = $request->validated();
        $jenisKonten = JenisKonten::from($validated['jenis_konten']);

        $tautanFile = null;
        $isiTeks = null;

        if ($jenisKonten === JenisKonten::PDF && $request->hasFile('file')) {
            $tautanFile = $request->file('file')->store("materi/kelas_{$kelas->id_kelas}", 'public');
        } elseif ($jenisKonten === JenisKonten::TAUTAN) {
            $tautanFile = $validated['tautan_file'];
        } elseif ($jenisKonten === JenisKonten::TEKS) {
            $isiTeks = $validated['isi_teks'];
        }

        $nomorUrutan = $validated['nomor_urutan']
            ?? ((int) $kelas->materi()->max('nomor_urutan') + 1);

        $materi = Materi::create([
            'id_kelas' => $kelas->id_kelas,
            'judul_materi' => $validated['judul_materi'],
            'jenis_konten' => $jenisKonten,
            'tautan_file' => $tautanFile,
            'isi_teks' => $isiTeks,
            'nomor_urutan' => $nomorUrutan,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil ditambahkan.',
            'data' => ApiFormatter::materi($materi),
        ], 201);
    }

    public function show(Request $request, Materi $materi): JsonResponse
    {
        $materi->loadMissing('kelas');
        Gate::authorize('view', $materi);

        $data = ApiFormatter::materi($materi);

        if ($request->user()->isMurid()) {
            $data['selesai'] = ProgresMateri::where('id_materi', $materi->id_materi)
                ->where('id_murid', $request->user()->id)
                ->exists();
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail materi berhasil diambil.',
            'data' => $data,
        ], 200);
    }

    public function update(UpdateMateriRequest $request, Materi $materi): JsonResponse
    {
        $materi->loadMissing('kelas');
        Gate::authorize('update', $materi);

        $validated = $request->validated();
        $targetJenis = isset($validated['jenis_konten'])
            ? JenisKonten::from($validated['jenis_konten'])
            : $materi->jenis_konten;

        $tautanFile = $materi->tautan_file;
        $isiTeks = $materi->isi_teks;

        if ($targetJenis === JenisKonten::PDF) {
            if ($request->hasFile('file')) {
                if ($materi->jenis_konten === JenisKonten::PDF && $materi->tautan_file) {
                    Storage::disk('public')->delete($materi->tautan_file);
                }
                $tautanFile = $request->file('file')->store("materi/kelas_{$materi->id_kelas}", 'public');
            }
            $isiTeks = null;
        } elseif ($targetJenis === JenisKonten::TAUTAN) {
            if ($materi->jenis_konten === JenisKonten::PDF && $materi->tautan_file) {
                Storage::disk('public')->delete($materi->tautan_file);
            }
            $tautanFile = $validated['tautan_file'] ?? $tautanFile;
            $isiTeks = null;
        } elseif ($targetJenis === JenisKonten::TEKS) {
            if ($materi->jenis_konten === JenisKonten::PDF && $materi->tautan_file) {
                Storage::disk('public')->delete($materi->tautan_file);
            }
            $tautanFile = null;
            $isiTeks = $validated['isi_teks'] ?? $isiTeks;
        }

        $materi->update([
            'judul_materi' => $validated['judul_materi'] ?? $materi->judul_materi,
            'jenis_konten' => $targetJenis,
            'tautan_file' => $tautanFile,
            'isi_teks' => $isiTeks,
            'nomor_urutan' => $validated['nomor_urutan'] ?? $materi->nomor_urutan,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil diperbarui.',
            'data' => ApiFormatter::materi($materi->fresh()),
        ], 200);
    }

    public function destroy(Materi $materi): JsonResponse
    {
        $materi->loadMissing('kelas');
        Gate::authorize('delete', $materi);

        if ($materi->jenis_konten === JenisKonten::PDF && $materi->tautan_file) {
            Storage::disk('public')->delete($materi->tautan_file);
        }

        $materi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil dihapus.',
            'data' => null,
        ], 200);
    }
}
