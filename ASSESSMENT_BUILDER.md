# Task 04 · Assessment Builder

Buka **Dashboard → Assessment Builder** di `/dashboard/assessments`. Dibutuhkan akun aktif, role Superadmin dan izin `assessment.manage`. Migrasi kedua mendaftarkan izin itu untuk Superadmin. Route Laravel memeriksa ketiganya meskipun permintaan dikirim langsung ke API. Pemberian izin tunggal kepada Guru tidak cukup.

## Mengisi draf dari dokumen sekolah

Pada branch feature/04-assessment-builder, jalankan dari root repo setelah backend lokal siap dan migrasi Task 04 selesai.

```bash
git pull --ff-only origin feature/04-assessment-builder
docker compose exec backend php artisan db:seed --class=AssessmentReferenceSeeder
```

Jalankan perintah ini secara eksplisit, termasuk untuk instalasi baru. Seeder dasar menyiapkan kerangka yang belum ada. Seeder referensi memeriksa isi kerangka dan hanya mengisi draf aktif versi 1 revisi 1 yang masih asli. Draf yang telah disimpan, versi terbit, arsip, template nonaktif atau terhapus dilewati. Tidak ada publikasi otomatis. Muat ulang editor setelah impor. Bila template dilewati, tinjau perubahan lokal dan gunakan berkas [referensi](algiva_app_backend/database/seeders/assessments/) untuk melengkapi draf secara manual.

| Kode | Sumber | Butir |
|---|---|---|
| TK-A, TK-B | Laporan Tahap Perkembangan TK A dan TK B Semester 1 | 41 dan 55 pilihan BB–BSB |
| SD-1 hingga SD-6 | tahapan perkembangan SD 2026.docx | 22, 16, 14, 14, 17, 13 termasuk satu narasi per tingkat |
| SDM-ABS | Foto ABS (Budaya Al Giva) | 4 Akhlak, 4 Learning, 4 Giving, 4 Inspiring, 3 Visionary |

Jumlah pada sembilan kerangka asli adalah 211 butir. Redaksi dipertahankan dengan normalisasi spasi. Sensori motor TK terdiri dari 12 subkategori termasuk tiga butir Visual. Formulir SD 5 berlabel kelas Damaskus dipakai untuk tingkat SD 5. Tidak ada nama penanda tangan atau identitas personal yang diimpor.

Foto terpotong setelah butir ketiga Visionary. Belum diketahui apakah ada lanjutan. Skala ABS 1–10 tetap contoh. Hanya narasi sosial emosional SD ditandai wajib. Status wajib butir lain belum disebutkan sumber dan bisa disesuaikan dalam draf sebelum terbit. Kunci awal mengikuti kelompok dan nomor butir. Pertahankan kunci tersebut saat mengurutkan ulang dalam versi berikut.

## Data dan versi

Semua tabel memakai UUID v7 Laravel dan native UUID PostgreSQL. Tidak ada tabel per tingkat.

| Tabel | Relasi dan fungsi |
|---|---|
| assessment_templates | Kode unik tetap, status aktif dan soft delete. Satu template memiliki banyak versi. |
| assessment_versions | FK template_id, nomor unik per template, revision untuk mencegah tab lama menimpa perubahan, status, nama, deskripsi, target, FK grade_id ke grades untuk siswa. Jenjang melalui grades.stage_id. grade_label menyimpan nama saat publikasi. |
| assessment_sections | FK version_id. Key unik per versi. parent menunjuk key kategori dalam versi yang sama. Backend menolak induk hilang dan siklus. |
| assessment_indicators | FK section_id dan version_id. Key unik per versi. Tipe, kewajiban, bobot opsional dan skala numerik lokal. |
| assessment_options | FK indicator_id. Value unik per indikator, label, nilai internal dan urutan. |

Konfigurasi penilai dan pengolahan disimpan bersama di `assessment_versions.rules` (JSONB). Backend membatasi metode ke development dan abs. Siswa memakai guru tanpa agregasi. ABS memakai Self dan Manager di dua semester, masing-masing komponen 25%. Pilihan agregasi indicator, core_value dan overall adalah metadata. Skala angka memakai min, max, step dan precision (0–4). Semua indikator angka ABS mewarisi skala versi yang sama.

Gunakan kode indikator yang sama untuk konsep yang sama saat membuat versi baru. Gunakan kode baru jika makna berubah. Identitas lintas versi adalah pasangan template dan kode indikator. UUID baris detail draf dapat berubah saat disimpan. Versi terbit tidak dapat diedit atau dihapus melalui API. Perubahan status arsip dan aktivasi template tidak mengubah isi versi.

Editor menyimpan satu definisi utuh dalam transaksi. Versi dapat memiliki satu draf terbuka per template. Menyalin versi terbit atau arsip membuat baris detail baru. Menerbitkan penggantinya mengarsipkan versi terbit sebelumnya. Menghapus draf tunggal menyembunyikan template dan mempertahankan kode. Jika sudah ada riwayat, hanya draf yang dibuang. Untuk menghentikan penggunaan template, pilih Nonaktifkan.

API Laravel di `/api/v1/assessments` menerima GET daftar dan POST template baru. GET /{version} membaca versi lengkap. POST /{version}/{action} menerima revision untuk save, publish, copy, archive, discard atau toggle. Konflik revisi menghasilkan 409. Nuxt meneruskan permintaan melalui rute server dan cookie sesi yang ada.

Pada Task 05, penugasan perlu merujuk UUID versi terbit secara eksplisit serta menjaga satu versi dan skala dalam satu siklus tahunan ABS. Identitas penilai, jenis penilai, periode dan indikator versi tersebut kelak menyertai jawaban asli. Hasil perhitungan disimpan terpisah. Task 04 tidak membuat penugasan, jawaban, perhitungan maupun laporan.

## Uji lokal WSL

Gunakan direktori dan nama proyek Compose lokal yang sama. Cadangkan data lokal penting sebelum migrasi. Jangan menjalankan tes pada database persisten.

```bash
cd ~/web/algiva_app
git fetch origin
git switch feature/04-assessment-builder
git pull --ff-only origin feature/04-assessment-builder
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose config -q
docker compose up -d --build
docker compose logs --tail 30 backend frontend
```

Tunggu startup menjalankan migrasi dan menyiapkan Nuxt. Jika container sudah berjalan dan tidak menjalankan startup lagi, jalankan migrasi secara eksplisit.

```bash
docker compose exec backend php artisan migrate
docker compose exec backend php artisan migrate:status
docker compose exec backend php artisan db:seed --class=AssessmentReferenceSeeder
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test
docker compose exec frontend npm run build
```

Bila master tingkat awal sudah berganti nama, periksa pemetaan pada AssessmentSeeder. Seeder melewati tingkat yang tidak ditemukan tanpa menambah master baru.

1. Login Superadmin melalui http://localhost:3009. Periksa sembilan template dan buka versi draf. Gunakan data sintetis untuk simulasi.
2. Pada TK A, buka kategori melalui judulnya. Tambah kategori anak, pilih induk, tambahkan indikator dengan kode unik. Ubah urutan lalu periksa empat pilihan perkembangan di pratinjau.
3. Pada SD 1, tambah indikator bintang. Pastikan narasi wajib bertipe textarea dengan kode sosial_emosional. Nonaktifkan, simpan, lalu coba terbitkan. Publikasi harus ditolak. Aktifkan kembali.
4. Pada ABS, tambahkan indikator angka. Coba skala 10–100, interval 0,5 dan presisi 1. Periksa batas melalui tombol Periksa isian simulasi. Pratinjau tidak mengirim jawaban.
5. Buat template uji, simpan lalu terbitkan. Buat versi baru, ubah skala atau hapus indikator, lalu simpan. Buka kembali versi lama dan periksa nilainya. Terbitkan versi baru dan pastikan versi sebelumnya tetap terbaca sebagai arsip.
6. Nonaktifkan template, periksa riwayat, lalu coba login Guru atau Orangtua. Menu harus tersembunyi dan URL langsung kembali ke dashboard.
