# Bruno Collection - LMS Backend API

Koleksi ini berisi 70 request terorganisir untuk menguji semua endpoint API secara berurutan (34 request Fase 1–2 + 36 request Fase 3).

## Cara membuka

Bruno memakai koleksi berbasis folder, jadi tidak perlu file ZIP:

1. Buka aplikasi Bruno.
2. Klik **Open Collection** (bukan Import).
3. Pilih folder `bruno/LMS-API`.
4. Pastikan `php artisan serve` sedang berjalan.

## Sebelum mulai

Environment `local` sudah otomatis aktif (`defaultEnvironment` di `bruno.json`). Buka environment tersebut lewat dropdown **Environment** di kanan atas (atau file `environments/local.bru`), lalu isi:

| Variable | Keterangan |
|---|---|
| `base_url` | default `http://127.0.0.1:8000/api/v1`, ubah kalau port berbeda |
| `admin_email` / `admin_password` | sudah terisi dari `AdminSeeder` |
| `pengajar_email` / `pengajar_password` | akun pengajar yang sudah kamu daftarkan |
| `murid_email` / `murid_password` | akun murid (`dimasmurid@gmail.com` / `Password456`) |
| `reset_token` | isi manual dari `storage/logs/laravel.log` saat tes reset password |
| `kelas_fase3_id` / `kelas_fase3_kode` | diisi otomatis oleh folder `07-fase3-persiapan` |
| `materi_teks_id` / `materi_tautan_id` / `materi_pdf_id` | diisi otomatis oleh folder `08-materi` |
| `tugas_id` / `tugas_terlambat_id` / `tugas_hapus_id` | diisi otomatis oleh folder `09-tugas` |
| `pengumpulan_id` / `pengumpulan_terlambat_id` | diisi otomatis oleh folder `10-pengumpulan-penilaian` |

Token dan ID (`admin_token`, `pengajar_token`, `murid_token`, `id_kelas`, `kode_kelas`, dll.) diisi otomatis oleh post-response script setiap request dijalankan.

## Urutan menjalankan

Jalankan folder sesuai urutan:

1. `00-persiapan` - login admin, pengajar, murid
2. `01-admin-user` - CRUD user oleh admin
3. `02-kelas-pengajar` - buat/ubah kelas, regenerate kode
4. `03-pendaftaran-murid` - gabung, status belajar, keluar
5. `04-aksi-pengajar` - members, remove member, hapus kelas
6. `05-auth-profil` - me, update profile, logout
7. `06-forgot-reset` - forgot & reset password (opsional)
8. `07-fase3-persiapan` - login ulang, buat kelas Fase 3, murid gabung
9. `08-materi` - CRUD materi TEKS/TAUTAN/PDF dan negative case
10. `09-tugas` - CRUD tugas, tenggat masa depan/masa lalu, soft delete
11. `10-pengumpulan-penilaian` - submit, re-submit, terlambat, list, nilai, negative case

Panduan lengkap Fase 3 beserta tabel skenario dan expected response ada di `TESTING-FASE-3.md` pada root project.

Bisa juga pakai **Run Collection** agar semua request dieksekusi otomatis sesuai `seq`.

## Catatan

- Header `Accept: application/json` dan `Content-Type: application/json` sudah diset per request.
- Request upload memakai mode `multipartForm` dan file dari `testing-assets/fase-3/`. Kalau folder project dipindah, pilih ulang file di tab **Body**.
- Token dikirim sebagai `Authorization: Bearer {{token}}`.
- `MAIL_MAILER=log`, jadi link reset password masuk ke `storage/logs/laravel.log` (cari `reset-password?token=`).
- Setelah reset password berhasil, password murid berubah menjadi `Password456` dan semua tokennya dicabut. Update variable `murid_password` kalau ingin mengulang tes.
- Folder `06-forgot-reset` request kedua menerima status 200 atau 422 (422 jika `reset_token` belum diisi).
- File `Untitled 1.bru` dan `Untitled 2.bru` di root koleksi adalah request lama; abaikan (atau hapus manual jika tidak dipakai) dan jalankan folder `07`–`10` secara berurutan untuk Fase 3.
