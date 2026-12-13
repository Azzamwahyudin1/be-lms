# Panduan Testing Manual API Fase 3 (Materi, Tugas, Pengumpulan, Penilaian)

Panduan ini dibuat berdasarkan kode yang ada di repo ini dan sudah diverifikasi otomatis dengan Bruno CLI: **36 request, 63 assertion, semuanya PASS**. Kamu bisa mengulanginya sendiri lewat aplikasi Bruno.

---

## 1. Prasyarat Sebelum Mulai

### 1.1 Nyalakan aplikasi

Dari root project:

```powershell
php artisan serve
```

Atau jalankan Laragon dan pastikan PostgreSQL aktif. Alamat default:

```text
http://127.0.0.1:8000/api/v1
```

Kalau memakai port lain, ubah variable `base_url` di environment Bruno.

### 1.2 Cek storage dan batas upload

```powershell
php artisan storage:link
php artisan route:clear
php artisan route:list --path=api/v1
```

Kondisi yang sudah dicek di mesin ini:

| Item | Nilai |
|---|---|
| `public/storage` | sudah ada (junction ke `storage/app/public`) |
| `upload_max_filesize` | `12M` |
| `post_max_size` | `12M` |
| Batas validasi aplikasi | `max:10240` (10 MB) |

### 1.3 Akun uji yang dipakai

| Role | Email | Password | Token Bruno |
|---|---|---|---|
| Admin | `lolease941@gmail.com` | `lmstugas21@` | `admin_token` |
| Pengajar | `budipengajard@gmail.com` | `budi1234` | `pengajar_token` |
| Murid | `dimasmurid@gmail.com` | `Password456` | `murid_token` |

Catatan: password murid di environment Bruno sudah diset `Password456`. Kalau kamu mengganti password murid, update juga `murid_password` di `bruno/LMS-API/environments/local.bru`.

### 1.4 Buka koleksi Bruno

1. Buka Bruno.
2. Klik **Open Collection**.
3. Pilih folder `C:\laragon\www\lms-backend\bruno\LMS-API`.
4. Pastikan environment **local** aktif (sudah menjadi default).
5. Cek `base_url` di environment tersebut.

Folder Fase 3 yang dipakai:

```text
07-fase3-persiapan
08-materi
09-tugas
10-pengumpulan-penilaian
```

Folder `00-persiapan` sampai `06-forgot-reset` tidak diubah.

### 1.5 File dummy upload

Semua file ada di:

```text
testing-assets/fase-3/
├── materi-v1.pdf
├── materi-v2-revisi.pdf
├── jawaban-tugas-v1.pdf
├── jawaban-tugas-v2.pdf
└── file-tidak-valid.txt
```

Request multipart di koleksi Bruno sudah menunjuk ke path absolut file tersebut. Kalau project dipindah, pilih ulang file lewat tombol file di tab **Body → Multipart Form**.

---

## 2. Urutan Testing Langkah demi Langkah

Jalankan berurutan. Token dan ID disimpan otomatis oleh script `post-response`, jadi jangan melompati langkah.

Singkatan:
- **Pengajar** = header `Authorization: Bearer {{pengajar_token}}`
- **Murid** = header `Authorization: Bearer {{murid_token}}`
- Semua URL memakai prefix `{{base_url}}` = `http://127.0.0.1:8000/api/v1`

### A. Persiapan Fase 3 — folder `07-fase3-persiapan`

| No | Skenario | Role | Method & URL | Body | Expected | Yang harus dicek |
|---:|---|---|---|---|---|---|
| 1 | Login pengajar | publik | `POST /auth/login` | JSON: `email`, `password` | `200` | `data.access_token` ada; variable `pengajar_token` terisi |
| 2 | Login murid | publik | `POST /auth/login` | JSON: `email`, `password` | `200` | `data.access_token` ada; variable `murid_token` terisi |
| 3 | Buat kelas khusus Fase 3 | Pengajar | `POST /kelas` | JSON: `nama_kelas`, `deskripsi` | `201` | `data.id_kelas` dan `data.kode_kelas` ada; variable `kelas_fase3_id` dan `kelas_fase3_kode` terisi |
| 4 | Murid gabung kelas | Murid | `POST /pendaftaran-kelas/gabung` | JSON: `kode_kelas: {{kelas_fase3_kode}}` | `201` | `data.status_belajar` = `belum_dimulai` |

### B. Materi — folder `08-materi`

| No | Skenario | Role | Method & URL | Body | Expected | Yang harus dicek |
|---:|---|---|---|---|---|---|
| 5 | Create materi TEKS | Pengajar | `POST /kelas/{{kelas_fase3_id}}/materi` | JSON: `judul_materi`, `jenis_konten: TEKS`, `isi_teks`, `nomor_urutan` | `201` | `data.jenis_konten` = `TEKS`; `materi_teks_id` terisi |
| 6 | Create materi TAUTAN | Pengajar | `POST /kelas/{{kelas_fase3_id}}/materi` | JSON: `judul_materi`, `jenis_konten: TAUTAN`, `tautan_file: https://...`, `nomor_urutan` | `201` | `data.jenis_konten` = `TAUTAN`; `data.file_url` = URL tautan; `materi_tautan_id` terisi |
| 7 | Create materi PDF | Pengajar | `POST /kelas/{{kelas_fase3_id}}/materi` | Multipart: `judul_materi`, `jenis_konten: PDF`, `nomor_urutan`, `file: materi-v1.pdf` | `201` | `data.jenis_konten` = `PDF`; `data.file_url` tidak null; `materi_pdf_id` terisi |
| 8 | Negative MIME salah | Pengajar | `POST /kelas/{{kelas_fase3_id}}/materi` | Multipart: `jenis_konten: PDF`, `file: file-tidak-valid.txt` | `422` | `errors.file` berisi pesan file harus PDF |
| 9 | Negative murid buat materi | Murid | `POST /kelas/{{kelas_fase3_id}}/materi` | JSON valid | `403` | Tidak ada data materi baru |
| 10 | List materi sebagai murid | Murid | `GET /kelas/{{kelas_fase3_id}}/materi` | - | `200` | `data` berisi 3 materi (TEKS, TAUTAN, PDF) |
| 11 | Detail materi sebagai murid | Murid | `GET /materi/{{materi_teks_id}}` | - | `200` | `data.id_materi` sama dengan variable |
| 12 | Update materi TEKS | Pengajar | `PUT /materi/{{materi_teks_id}}` | JSON: `judul_materi`, `isi_teks` | `200` | `data.judul_materi` berubah |
| 13 | Update ganti file PDF | Pengajar | `POST /materi/{{materi_pdf_id}}` | Multipart: `judul_materi`, `jenis_konten: PDF`, `file: materi-v2-revisi.pdf` | `200` | Judul berubah; `data.file_url` tetap ada dan menunjuk file baru |
| 14 | Delete materi TAUTAN | Pengajar | `DELETE /materi/{{materi_tautan_id}}` | - | `200` | `data` = null |
| 15 | Cek materi terhapus | Pengajar | `GET /materi/{{materi_tautan_id}}` | - | `404` | Materi sudah tidak ditemukan |

Catatan penting: request update PDF memakai **POST multipart**, bukan PUT. Ini karena PHP hanya mem-parsing file upload pada request POST. Route `PUT|PATCH|POST /materi/{materi}` memang mendukung ketiganya.

### C. Tugas — folder `09-tugas`

| No | Skenario | Role | Method & URL | Body | Expected | Yang harus dicek |
|---:|---|---|---|---|---|---|
| 16 | Create tugas tenggat masa depan | Pengajar | `POST /kelas/{{kelas_fase3_id}}/tugas` | JSON: `judul_tugas`, `instruksi`, `tenggat_waktu: 2099-12-31 23:59:59`, `nilai_maksimal: 100` | `201` | `data.nilai_maksimal` = 100; `tugas_id` terisi |
| 17 | Create tugas tenggat masa lalu | Pengajar | `POST /kelas/{{kelas_fase3_id}}/tugas` | JSON: `tenggat_waktu: 2020-01-01 00:00:00` | `201` | `tugas_terlambat_id` terisi |
| 18 | Create tugas untuk dihapus | Pengajar | `POST /kelas/{{kelas_fase3_id}}/tugas` | JSON valid | `201` | `tugas_hapus_id` terisi |
| 19 | Negative murid buat tugas | Murid | `POST /kelas/{{kelas_fase3_id}}/tugas` | JSON valid | `403` | Tidak ada tugas baru |
| 20 | List tugas sebagai murid | Murid | `GET /kelas/{{kelas_fase3_id}}/tugas` | - | `200` | `data` berisi minimal 3 tugas |
| 21 | Detail tugas sebagai murid | Murid | `GET /tugas/{{tugas_id}}` | - | `200` | `data.id_tugas` sesuai; `data.pengumpulan_saya` = null |
| 22 | Update tugas | Pengajar | `PUT /tugas/{{tugas_id}}` | JSON: `judul_tugas`, `instruksi`, `nilai_maksimal: 100` | `200` | `data.judul_tugas` berubah |
| 23 | Soft delete tugas | Pengajar | `DELETE /tugas/{{tugas_hapus_id}}` | - | `200` | `data` = null |
| 24 | Cek tugas terhapus | Pengajar | `GET /tugas/{{tugas_hapus_id}}` | - | `404` | Tugas sudah tidak ditemukan |

### D. Pengumpulan & Penilaian — folder `10-pengumpulan-penilaian`

| No | Skenario | Role | Method & URL | Body | Expected | Yang harus dicek |
|---:|---|---|---|---|---|---|
| 25 | Cek pengumpulan kosong | Murid | `GET /tugas/{{tugas_id}}/pengumpulan-saya` | - | `200` | `data` = null |
| 26 | Negative format file salah | Murid | `POST /tugas/{{tugas_id}}/kumpulkan` | Multipart: `file: file-tidak-valid.txt` | `422` | `errors.file` ada |
| 27 | Submit tepat waktu | Murid | `POST /tugas/{{tugas_id}}/kumpulkan` | Multipart: `file: jawaban-tugas-v1.pdf` | `201` | `data.is_terlambat` = `false`; `pengumpulan_id` terisi |
| 28 | Re-submit sebelum dinilai | Murid | `POST /tugas/{{tugas_id}}/kumpulkan` | Multipart: `file: jawaban-tugas-v2.pdf` | `200` | File pengumpulan berubah, nilai masih null |
| 29 | Submit lewat tenggat | Murid | `POST /tugas/{{tugas_terlambat_id}}/kumpulkan` | Multipart: `file: jawaban-tugas-v1.pdf` | `201` | `data.is_terlambat` = `true` |
| 30 | List pengumpulan oleh pengajar | Pengajar | `GET /tugas/{{tugas_id}}/pengumpulan` | - | `200` | `meta.total` minimal 1; ada data murid |
| 31 | Negative list oleh murid | Murid | `GET /tugas/{{tugas_id}}/pengumpulan` | - | `403` | Murid tidak boleh melihat semua pengumpulan |
| 32 | Negative nilai melebihi maksimal | Pengajar | `PATCH /pengumpulan-tugas/{{pengumpulan_id}}/nilai` | JSON: `nilai: 101` | `422` | `errors.nilai` ada |
| 33 | Negative murid beri nilai | Murid | `PATCH /pengumpulan-tugas/{{pengumpulan_id}}/nilai` | JSON: `nilai: 80` | `403` | Nilai tidak berubah |
| 34 | Beri nilai valid | Pengajar | `PATCH /pengumpulan-tugas/{{pengumpulan_id}}/nilai` | JSON: `nilai: 85` | `200` | `data.nilai` = 85; `data.status_penilaian` = `sudah_dinilai` |
| 35 | Negative re-submit setelah dinilai | Murid | `POST /tugas/{{tugas_id}}/kumpulkan` | Multipart: `file: jawaban-tugas-v2.pdf` | `422` | Pesan tugas sudah dinilai |
| 36 | Murid cek nilai akhir | Murid | `GET /tugas/{{tugas_id}}/pengumpulan-saya` | - | `200` | `data.nilai` = 85 |

---

## 3. Skenario Khusus Batas 10 MB

Jangan menyimpan file 11 MB ke repo. Buat sementara dari PowerShell:

```powershell
fsutil file createnew "C:\laragon\www\lms-backend\testing-assets\fase-3\file-11mb.pdf" 11534336
```

`11534336` byte = 11 MB.

Cara menguji:

1. Jalankan semua langkah 1–36 terlebih dahulu (atau minimal sampai folder `08-materi`).
2. Buka request **`08-materi/03-create-materi-pdf`**.
3. Di tab **Body → Multipart Form**, ganti field `file` menjadi `testing-assets/fase-3/file-11mb.pdf`.
4. Klik Send.

Hasil yang diharapkan:

- `422 Unprocessable Content` dengan pesan `Ukuran file materi maksimal 10 MB.` (karena `upload_max_filesize` dan `post_max_size` di mesin ini 12 MB), atau
- `413 Payload Too Large` kalau nanti konfigurasi PHP diturunkan di bawah 11 MB.

Karena request `08/03` ditulis untuk skenario sukses `201`, assertion `Status 201` akan tampil gagal saat file 11 MB dipakai. Abaikan assertion itu; yang sedang diuji adalah response `422` (bukan `500`). Setelah selesai, kembalikan field `file` ke `materi-v1.pdf`.

Catatan: `fsutil` membuat file berisi byte nol, bukan PDF valid. Karena itu bisa muncul error MIME `file harus berformat PDF` sebelum error ukuran. Yang penting status tetap `422` (bukan `500`). Kalau ingin memastikan pesan batas ukuran, buat file PDF valid berukuran 11 MB:

```powershell
$p="C:\laragon\www\lms-backend\testing-assets\fase-3\file-11mb-valid.pdf"; $fs=[IO.File]::Create($p); $w=[IO.StreamWriter]::new($fs); $w.Write("%PDF-1.4`n"); $w.Flush(); $fs.SetLength(11534336); $fs.Close()
```

Setelah selesai, hapus file dummy:

```powershell
Remove-Item "C:\laragon\www\lms-backend\testing-assets\fase-3\file-11mb*.pdf" -Force
```

Kalau muncul `413`, naikkan di `php.ini`:

```ini
upload_max_filesize = 12M
post_max_size = 12M
```

lalu restart `php artisan serve`/Laragon.

---

## 4. Tips Troubleshooting Cepat

| Status | Kemungkinan penyebab | Solusi |
|---|---|---|
| `401` | Token kosong, kedaluwarsa, atau akun nonaktif | Jalankan ulang request login di folder `07-fase3-persiapan`; cek `status_akun` akun |
| `403` | Token role salah, bukan pengampu kelas, atau murid belum join | Pastikan memakai token yang diminta; jalankan langkah 4; cek `kelas_fase3_id` milik pengajar yang login |
| `404` | ID materi/tugas/kelas sudah dihapus, variable masih ID lama, atau kelas sudah soft delete | Jalankan ulang folder `07` lalu `08`/`09`; jangan melompati langkah; cek variable di environment |
| `422` | Validasi gagal: field wajib kosong, MIME salah, ukuran >10 MB, nilai > maksimal, atau re-submit setelah dinilai | Baca `errors` di response; untuk PDF pilih file dari `testing-assets/fase-3`; cek `nilai_maksimal` tugas = 100 |
| `413` | File melebihi `post_max_size` PHP | Naikkan `upload_max_filesize`/`post_max_size`, restart server |
| `500` | Error tak terduga (storage, DB, atau variable tidak ter-resolve) | Cek `storage/logs/laravel.log`; pastikan `php artisan storage:link`; pastikan request multipart benar-benar mengirim file |
| `file_url` 404 saat dibuka | `public/storage` belum ada, `APP_URL` salah, atau file sudah dihapus | Jalankan `php artisan storage:link`; pastikan `APP_URL=http://localhost:8000`; buka URL sesuai port server |
| `file_url` menunjuk port berbeda | `APP_URL` tidak sesuai port `php artisan serve` | Ubah `APP_URL` di `.env`, lalu `php artisan config:clear` |

### Kalau upload PDF gagal padahal file benar

Di Bruno, buka tab **Body**, pastikan mode **Multipart Form**, dan field `file` bertipe **File** (bukan Text). Request yang sudah disiapkan memakai `@file(...)`; kalau path tidak ditemukan, klik ikon file dan pilih manual dari `testing-assets/fase-3`.

### Kalau ingin mengulang testing

Folder `07` selalu membuat kelas baru, jadi aman dijalankan ulang. Data kelas lama akan tetap ada (soft delete jika kamu menghapusnya). Setelah mengulang `07`, jalankan lagi `08`, `09`, dan `10` berurutan supaya semua ID ter-update.

---

## 5. Ringkasan Audit Kode Fase 3

- `php artisan route:list --path=api/v1` menampilkan **39 route** tanpa `ReflectionException` atau bentrok.
- Route model binding `{kelas}`, `{materi}`, `{tugas}`, `{pengumpulan}` cocok dengan primary key masing-masing model.
- Policy `MateriPolicy` dan `TugasPolicy` terdeteksi otomatis dan sudah diuji lewat skenario `200`/`403`.
- `public/storage` sudah terhubung; batas PHP 12 MB > batas aplikasi 10 MB.
- Perbaikan minimal yang dilakukan: response `PUT /tugas/{tugas}` sekarang menghitung ulang `jumlah_pengumpulan` setelah update (sebelumnya bisa menampilkan 0).
- Pengujian otomatis: `36 requests`, `63 assertions`, **PASS**.
