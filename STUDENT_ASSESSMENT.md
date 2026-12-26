# Task 05 · Penilaian siswa

Tahap 06 dalam roadmap. Branch `feature/05-student-assessment` berawal dari `feature/04-assessment-builder` di 40ebe39 dan menyertakan aa964a4 dari [penugasan](ASSESSMENT_ASSIGNMENT.md). Periode, kelas, peserta, penilai, versi instrumen, riwayat status dan kedua dashboard memakai implementasi tersebut.

## Uji WSL dengan Docker

Gunakan volume lokal sebelumnya. Cadangkan data lokal dan pastikan koneksi menunjuk ke database pengembangan.

```bash
git fetch origin
git switch feature/05-student-assessment
git pull --ff-only origin feature/05-student-assessment
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose up -d --build
docker compose exec backend php artisan migrate
docker compose exec backend php artisan permission:show
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test
docker compose exec frontend npm run build
```

1. Pakai tugas sintetis yang sudah ada atau ikuti panduan penugasan. Pastikan guru tercatat sebagai SDM pengajar di kelas, tertaut ke akun aktif dengan role Guru dan izin `assessment.tasks`. Pilih versi terbit sesuai tingkat dan tempatkan siswa di kelas. Aktifkan periode dan pastikan jadwal tugas serta periode mencakup waktu sekarang (WIB).
2. Sebagai Guru buka `/dashboard/tasks`. Cari siswa, filter kelas, periode dan status. Klik **Mulai Penilaian**. Pada TK A/B pilih BB, MB, BSH atau BSB. Pada SD 1–6 pilih satu sampai empat bintang. Simpan sebagian melalui **Simpan Draf**. Kembali, muat ulang dan klik **Lanjutkan Penilaian**. Periksa pilihan sebelumnya, hapus satu pilihan dan simpan lagi.
3. Coba finalisasi dengan narasi Sosial Emosional SD kosong. Pastikan ditolak. Isi narasi dan semua butir wajib, pilih **Kirim Final** dan konfirmasi. Periksa **Lihat Hasil** sesudah memuat ulang. Guru lain harus ditolak meski mengetahui UUID tugas.
4. Sebagai Superadmin buka `/dashboard/assignments` dan klik **Lihat Hasil** pada tugas selesai. Periksa identitas, kelas, tingkat, semester, versi, penilai, jawaban dan waktu simpan serta finalisasi. Akses administratif memerlukan role Superadmin atau Operator dengan kedua izin `assessment.assign` dan `assessment.results`. Migrasi hanya memberikan izin hasil kepada Superadmin.
5. Uji draf lain di dua tab. Simpan di tab pertama lalu coba simpan di tab kedua. Revisi lama harus ditolak. Coba pula sesudah tenggat. Draf hanya dapat dibaca dan finalisasi ditolak.

## Aturan dan struktur data

- Urutan, label, subkategori dan atribut wajib mengikuti versi pada tugas. Seeder referensi menandai narasi SD wajib. Bila TK menampilkan 0 dari 0, versi itu tidak memiliki indikator wajib. Untuk mengubahnya, terbitkan versi baru sebelum membuat tugas baru. Untuk mencegah hasil kosong, finalisasi memerlukan minimal satu jawaban. Narasi yang diisi perlu mengandung huruf atau angka.
- `assessment_submissions` mempunyai PK UUID v7, FK unik assignment_id, version_id, assessor_id ke users, revision, timestamps dan finalized_at. Status pada assessment_assignments berubah menjadi in_progress lalu completed. Snapshot tugas mempertahankan konteks kelas dan penilai.
- `assessment_answers` mempunyai PK UUID v7 dan pasangan unik submission_id dan indicator_id. FK gabungan menjaga kesesuaian versi tugas, submission, indikator dan opsi. Kolom option_id dan choice menyimpan pilihan, numeric_value menyimpan nilai instrumen (TK dan SD 1–4), narrative menyimpan teks. Tidak ada agregasi. Data kosong tidak menghasilkan baris.
- GET dan PUT `/api/v1/student-assessments/{id}` menggunakan UUID tugas milik Guru. PUT menerima action draft atau final, revision awal 0 dan answers dengan kunci UUID indikator. Nilai null mengosongkan jawaban, kunci yang dilewatkan mempertahankan jawaban. Transaksi mengunci periode lalu tugas. Revisi usang dan pengiriman ulang setelah final menghasilkan HTTP 409. GET dengan akhiran `/result` hanya menyajikan hasil final bagi pengelola berizin.
