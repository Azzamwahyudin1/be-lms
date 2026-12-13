<?php

namespace App\Http\Controllers\Api;

use App\Enums\JenisKonten;
use App\Http\Controllers\Controller;
use App\Http\Requests\Materi\StoreMateriRequest;
use App\Http\Requests\Materi\UpdateMateriRequest;
use App\Models\Kelas;
use App\Models\Materi;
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

        return response()->json([
            'success' => true,
            'message' => 'Daftar materi kelas berhasil diambil.',
            'data' => $materiList->map(fn (Materi $materi) => $this->formatMateri($materi))->values(),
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
            'data' => $this->formatMateri($materi),
        ], 201);
    }

    public function show(Materi $materi): JsonResponse
    {
        $materi->loadMissing('kelas');
        Gate::authorize('view', $materi);

        return response()->json([
            'success' => true,
            'message' => 'Detail materi berhasil diambil.',
            'data' => $this->formatMateri($materi),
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
            'data' => $this->formatMateri($materi->fresh()),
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

    private function formatMateri(Materi $materi): array
    {
        $fileUrl = null;
        if ($materi->jenis_konten === JenisKonten::PDF && $materi->tautan_file) {
            $fileUrl = Storage::disk('public')->url($materi->tautan_file);
        } elseif ($materi->jenis_konten === JenisKonten::TAUTAN) {
            $fileUrl = $materi->tautan_file;
        }

        return [
            'id_materi' => $materi->id_materi,
            'id_kelas' => $materi->id_kelas,
            'judul_materi' => $materi->judul_materi,
            'jenis_konten' => $materi->jenis_konten->value,
            'tautan_file' => $materi->tautan_file,
            'file_url' => $fileUrl,
            'isi_teks' => $materi->isi_teks,
            'nomor_urutan' => $materi->nomor_urutan,
            'created_at' => $materi->created_at?->toISOString(),
            'updated_at' => $materi->updated_at?->toISOString(),
        ];
    }
}
