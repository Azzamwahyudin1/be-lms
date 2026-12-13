# Fixture Upload Fase 3

File di folder ini dipakai oleh request multipart di koleksi Bruno `bruno/LMS-API` (folder `08-materi` dan `10-pengumpulan-penilaian`).

| File | Kegunaan | MIME |
|---|---|---|
| `materi-v1.pdf` | upload materi PDF pertama | `application/pdf` |
| `materi-v2-revisi.pdf` | ganti file materi PDF saat update | `application/pdf` |
| `jawaban-tugas-v1.pdf` | submit jawaban pertama | `application/pdf` |
| `jawaban-tugas-v2.pdf` | re-submit jawaban sebelum dinilai | `application/pdf` |
| `file-tidak-valid.txt` | negative test MIME (harus 422) | `text/plain` |

Catatan:

- Semua PDF sengaja dibuat kecil agar aman di-commit.
- Untuk menguji batas 10 MB, buat file sementara dengan perintah di `TESTING-FASE-3.md`, lalu hapus setelah selesai.
- Jangan commit file uji berukuran lebih dari 10 MB.
