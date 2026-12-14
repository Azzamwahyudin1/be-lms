<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\PengumpulanTugas;
use App\Models\PendaftaranKelas;
use App\Models\ProgresMateri;
use App\Models\Tugas;
use App\Support\ApiFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function murid(Request $request): JsonResponse
    {
        $user = $request->user();

        $kelasIds = PendaftaranKelas::where('id_murid', $user->id)->pluck('id_kelas');

        $tugas = Tugas::query()
            ->whereIn('id_kelas', $kelasIds)
            ->with([
                'kelas:id_kelas,nama_kelas,kode_kelas',
                'pengumpulan' => fn ($q) => $q->where('id_murid', $user->id),
            ])
            ->withCount('pengumpulan as jumlah_pengumpulan')
            ->orderBy('tenggat_waktu')
            ->get();

        $sudahDikumpulkan = $tugas->filter(fn (Tugas $item) => $item->pengumpulan->isNotEmpty())->count();

        $tenggatTerdekat = $tugas
            ->filter(fn (Tugas $item) => $item->pengumpulan->isEmpty())
            ->take(5)
            ->map(fn (Tugas $item) => [
                'id_tugas' => $item->id_tugas,
                'id_kelas' => $item->id_kelas,
                'judul_tugas' => $item->judul_tugas,
                'nama_kelas' => $item->kelas?->nama_kelas,
                'tenggat_waktu' => $item->tenggat_waktu?->toISOString(),
                'is_lewat_tenggat' => $item->tenggat_waktu ? now()->greaterThan($item->tenggat_waktu) : false,
            ])
            ->values();

        $nilaiTerbaru = PengumpulanTugas::query()
            ->where('id_murid', $user->id)
            ->whereNotNull('nilai')
            ->with([
                'tugas:id_tugas,judul_tugas,id_kelas,nilai_maksimal,tenggat_waktu',
                'tugas.kelas:id_kelas,nama_kelas',
            ])
            ->orderByDesc('updated_at')
            ->take(5)
            ->get()
            ->map(fn (PengumpulanTugas $item) => ApiFormatter::pengumpulan($item))
            ->values();

        $materiIds = Materi::whereIn('id_kelas', $kelasIds)->pluck('id_materi');
        $totalMateri = $materiIds->count();

        $selesaiIds = ProgresMateri::where('id_murid', $user->id)
            ->whereIn('id_materi', $materiIds)
            ->pluck('id_materi');

        $selesai = $selesaiIds->count();

        $lanjutMateri = Materi::query()
            ->whereIn('id_kelas', $kelasIds)
            ->whereNotIn('id_materi', $selesaiIds)
            ->with('kelas:id_kelas,nama_kelas')
            ->orderBy('id_kelas')
            ->orderBy('nomor_urutan')
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan dashboard murid berhasil diambil.',
            'data' => [
                'ringkasan' => [
                    'total_kelas' => $kelasIds->count(),
                    'total_tugas' => $tugas->count(),
                    'tugas_sudah_dikumpulkan' => $sudahDikumpulkan,
                    'tugas_belum_dikumpulkan' => $tugas->count() - $sudahDikumpulkan,
                ],
                'progres_materi' => [
                    'total_materi' => $totalMateri,
                    'materi_selesai' => $selesai,
                    'persentase' => $totalMateri > 0 ? (int) round($selesai / $totalMateri * 100) : 0,
                ],
                'lanjut_materi' => $lanjutMateri ? [
                    'id_materi' => $lanjutMateri->id_materi,
                    'id_kelas' => $lanjutMateri->id_kelas,
                    'judul_materi' => $lanjutMateri->judul_materi,
                    'nama_kelas' => $lanjutMateri->kelas?->nama_kelas,
                    'jenis_konten' => $lanjutMateri->jenis_konten->value,
                ] : null,
                'tenggat_terdekat' => $tenggatTerdekat,
                'nilai_terbaru' => $nilaiTerbaru,
            ],
        ], 200);
    }

    public function pengajar(Request $request): JsonResponse
    {
        $user = $request->user();

        $kelasQuery = Kelas::query();
        if (! $user->isAdmin()) {
            $kelasQuery->where('id_pengajar', $user->id);
        }
        $kelasIds = $kelasQuery->pluck('id_kelas');

        $muridPerKelas = PendaftaranKelas::query()
            ->whereIn('id_kelas', $kelasIds)
            ->selectRaw('id_kelas, count(*) as jumlah')
            ->groupBy('id_kelas')
            ->pluck('jumlah', 'id_kelas');

        $totalMurid = PendaftaranKelas::whereIn('id_kelas', $kelasIds)->distinct()->count('id_murid');

        $tugas = Tugas::query()
            ->whereIn('id_kelas', $kelasIds)
            ->withCount('pengumpulan as jumlah_pengumpulan')
            ->get(['id_tugas', 'id_kelas']);

        $perluDinilai = PengumpulanTugas::query()
            ->whereHas('tugas', fn ($q) => $q->whereIn('id_kelas', $kelasIds))
            ->whereNull('nilai')
            ->count();

        $belumMengumpulkan = $tugas->sum(
            fn (Tugas $item) => max(0, (int) ($muridPerKelas[$item->id_kelas] ?? 0) - $item->jumlah_pengumpulan)
        );

        $daftarPerluDinilai = PengumpulanTugas::query()
            ->whereHas('tugas', fn ($q) => $q->whereIn('id_kelas', $kelasIds))
            ->whereNull('nilai')
            ->with([
                'murid:id,nama_lengkap,email,nomor_induk',
                'tugas:id_tugas,judul_tugas,id_kelas,nilai_maksimal,tenggat_waktu',
                'tugas.kelas:id_kelas,nama_kelas',
            ])
            ->orderByDesc('waktu_kumpul')
            ->take(10)
            ->get()
            ->map(fn (PengumpulanTugas $item) => ApiFormatter::pengumpulan($item, includeMurid: true))
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan dashboard pengajar berhasil diambil.',
            'data' => [
                'ringkasan' => [
                    'total_kelas' => $kelasIds->count(),
                    'total_murid' => $totalMurid,
                    'perlu_dinilai' => $perluDinilai,
                    'belum_mengumpulkan' => $belumMengumpulkan,
                ],
                'perlu_dinilai' => $daftarPerluDinilai,
            ],
        ], 200);
    }
}
