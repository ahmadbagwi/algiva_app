# Progres pengembangan

**Task 00 selesai. Tahap 01 menunggu instruksi pemilik.** Pemeriksaan statis pada branch `work`, basis `c0aba59`. Status berikut merujuk pada berkas Git, bukan kondisi server atau isi database.

## Hasil inventarisasi

| Area | Bukti dan batas implementasi |
|---|---|
| Operasi | README root, dua Dockerfile, docker-compose.yml dan start-backend.sh menyiapkan lingkungan pengembangan PHP 8.4, Node 24 dan PostgreSQL 17. Image produksi masih berupa rencana. |
| Backend | composer.lock memuat Laravel 13.48.0. Ada Tinker, model User dengan hashing, factory, seeder contoh dan controller dasar. bootstrap/app.php mendaftarkan web, console dan /up serta galat JSON untuk api/*. routes/web.php menampilkan welcome. Belum ada routes/api.php, Sanctum, Spatie Permission, Policies bisnis atau endpoint login. |
| Penyimpanan | Tiga migrasi bawaan mencakup users, password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches dan failed_jobs. Belum ada skema sekolah, PSB, instrumen, penugasan, jawaban atau hasil. |
| Konfigurasi | .env.example dan fallback config/database.php memakai SQLite. Compose menetapkan pgsql untuk aplikasi. phpunit.xml memakai SQLite dalam memori. Vite dan Tailwind bawaan Laravel tidak menggantikan frontend Nuxt. |
| Frontend | package.json dan package-lock.json menyediakan Nuxt 4, Vue 3, Vue Router dan @nuxt/icon. app/app.vue masih NuxtWelcome. nuxt.config.ts belum memetakan dua variabel API Compose ke runtimeConfig. Belum ada klien API atau layar bisnis. |
| Pengujian | Dua ExampleTest Laravel menguji nilai true dan HTTP 200 halaman awal. Belum ada tes bisnis atau skrip tes frontend. |
| Panduan | README subproyek masih bawaan framework. AGENTS.md backend meminta bootstrap Boost sebelum perubahan aplikasi. Boost belum tercantum di Composer. PDF, instrumen v15 dan wireframe yang disebut konteks tidak ditemukan dalam berkas terlacak. |

## Pelacakan tahap

Gunakan [checklist dan kriteria penerimaan](DEVELOPMENT_ROADMAP.md). Perbarui setiap baris dengan status, referensi perubahan, tes yang dijalankan, hasil dan kendala. Nomor Q mengacu ke [pertanyaan terbuka](PRODUCT_DECISIONS.md).

| Tahap | Status | Hal yang perlu disiapkan |
|---|---|---|
| 01 Autentikasi dan RBAC | Belum dimulai | Instruksi mulai dan Q1 |
| 02 Master data | Belum dimulai | Q2 |
| 03 PSB | Belum dimulai | Q2–Q3 dan sandbox |
| 04 Assessment Builder | Belum dimulai | Q4–Q5 dan sumber template |
| 05 Penugasan | Belum dimulai | Q4 |
| 06 Penilaian siswa | Belum dimulai | Q4 |
| 07 ABS | Belum dimulai | Q4–Q5 |
| 08 Riwayat dan rekapitulasi | Belum dimulai | Q6 |
| 09 Kalkulasi dan pelaporan | Belum dimulai | Q5–Q6 dan contoh manual |

## Verifikasi Task 00

- [x] Inventarisasi struktur, panduan, dependensi, konfigurasi, migrasi, kode dan tes contoh.
- [x] Selaraskan konteks, keputusan dan rencana sembilan tahap tanpa mengubah arsitektur.
- [x] Periksa tautan lokal, cakupan tahap, ID keputusan dan batas perubahan Markdown.

PHP 8.4 dan Composer 2 tersedia melalui lingkungan Cloud. Tidak menjalankan startup Compose karena memasang dependensi dan menjalankan migrasi. Build, tes aplikasi, status migrasi aktual dan konektivitas layanan belum diverifikasi dalam tugas dokumentasi ini.
