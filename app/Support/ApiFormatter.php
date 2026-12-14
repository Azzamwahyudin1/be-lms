<?php

namespace App\Support;

use App\Enums\JenisKonten;
use App\Models\Materi;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Pemusatan format response API agar bentuk data konsisten
 * di semua endpoint (list, detail, dashboard, dll).
 */
class ApiFormatter
{
    public static function isExternalUrl(?string $path): bool
    {
        return is_string($path)
            && (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'));
    }

    public static function materi(Materi $materi): array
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

    public static function tugas(Tugas $tugas, ?User $user = null): array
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

        if ($tugas->relationLoaded('kelas') && $tugas->kelas) {
            $data['kelas'] = [
                'id_kelas' => $tugas->kelas->id_kelas,
                'nama_kelas' => $tugas->kelas->nama_kelas,
                'kode_kelas' => $tugas->kelas->kode_kelas,
            ];
        }

        if ($user?->isMurid() && $tugas->relationLoaded('pengumpulan')) {
            $submission = $tugas->pengumpulan->first();
            $data['pengumpulan_saya'] = $submission ? self::pengumpulan($submission) : null;
        }

        return $data;
    }

    public static function pengumpulan(PengumpulanTugas $item, bool $includeMurid = false): array
    {
        $fileUrl = null;

        if ($item->tautan_file) {
            $fileUrl = self::isExternalUrl($item->tautan_file)
                ? $item->tautan_file
                : Storage::disk('public')->url($item->tautan_file);
        }

        $data = [
            'id_pengumpulan' => $item->id_pengumpulan,
            'id_tugas' => $item->id_tugas,
            'id_murid' => $item->id_murid,
            'tautan_file' => $item->tautan_file,
            'file_url' => $fileUrl,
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

        if ($item->relationLoaded('tugas') && $item->tugas) {
            $data['tugas'] = [
                'id_tugas' => $item->tugas->id_tugas,
                'id_kelas' => $item->tugas->id_kelas,
                'judul_tugas' => $item->tugas->judul_tugas,
                'nilai_maksimal' => (float) $item->tugas->nilai_maksimal,
                'tenggat_waktu' => $item->tugas->tenggat_waktu?->toISOString(),
            ];

            if ($item->tugas->relationLoaded('kelas') && $item->tugas->kelas) {
                $data['tugas']['kelas'] = [
                    'id_kelas' => $item->tugas->kelas->id_kelas,
                    'nama_kelas' => $item->tugas->kelas->nama_kelas,
                ];
            }
        }

        return $data;
    }
}
