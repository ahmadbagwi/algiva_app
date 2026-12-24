# Progres pengembangan

**Task 01 lulus WSL menurut pemilik. Task 02 siap diuji di WSL.** Lihat [panduan Task 01](README.md#task-01).

## Baseline historis Task 00

Pemeriksaan statis pada branch `work`, basis `c0aba59`. Status berikut merujuk pada berkas Git, bukan kondisi server atau isi database.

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
| 01 Autentikasi dan RBAC | Lulus uji WSL oleh pemilik | Detail Q1 tetap dapat ditinjau |
| 02 Master data | Implementasi dan tes Cloud selesai | Uji WSL, tinjau Q2 dan tujuan merge |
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

## Task 01 · Autentikasi dan RBAC

Basis implementasi `work` setelah Task 00, dengan adaptasi dari `fitur/autentikasi` pada `e009624`. Referensi memakai sesi Laravel dan menonaktifkan bearer. Implementasi ini mengikuti PD-007. Halaman login, dashboard dan formulir pengelolaan berasal dari referensi. Registrasi akun internal tidak dibuka. Tidak ada perubahan alur PSB atau data sekolah.

- Backend memakai Sanctum, Spatie Permission, UserPolicy, pemeriksaan akun aktif dan pembatasan percobaan. API menyediakan login, logout, profil, ganti dan reset kata sandi, akun multirole, status akun, role dan permission. Penghapusan akun permanen ditiadakan. Perubahan administratif dicatat tanpa isi formulir.
- Tiga migrasi menambah token, tabel Spatie dan status aktif. Seeder dapat dijalankan ulang tanpa akun atau kata sandi bawaan. Bootstrap interaktif menolak Superadmin kedua. Laravel Boost dipasang untuk pengembangan sesuai panduan backend.
- Nuxt menyediakan proteksi navigasi, menu sesuai izin, pemulihan akun dan perantara server untuk menyimpan token dalam cookie HttpOnly. Browser tidak perlu membaca bearer token.

### Q1 · Pilihan implementasi sementara

Semua akun aktif dapat mengakses dashboard pribadi, memperbarui nama, mengganti kata sandi dan keluar. Hanya Superadmin aktif dengan `access.manage` dapat mengelola akun, role dan izin. Izin ini dilindungi. Operator, Guru dan Orangtua tidak mendapat izin administratif. Kode izin baru hanya berpengaruh jika diperiksa oleh kebijakan backend fitur terkait. Masa token awal 480 menit dan pemulihan lewat email masih dapat ditinjau pemilik.

| Kebutuhan yang diusulkan | Batas relasi yang perlu dikonfirmasi |
|---|---|
| SDM — mengisi Self dan melihat hasil sendiri | Identitas SDM terkait, periode dan status publikasi |
| Manager — membaca Self dan mengisi Manager | Hanya SDM yang ditugaskan admin, waktu akses Self perlu keputusan |
| Petugas PSB — memeriksa berkas, memverifikasi pembayaran, mencatat seleksi, menetapkan kelulusan | Pisahkan izin per tindakan dan tentukan petugas yang boleh memutuskan kelulusan |

Ketiga kelompok di atas belum dibuat atau diberi hak oleh seeder. Hak lintas anak, kelas, divisi dan penugasan diuji ketika relasinya tersedia.

### Verifikasi

- PHP 8.4, Composer validate, Pint dan PHPUnit lulus. 13 tes dengan 80 assertion pada SQLite dalam memori mencakup bootstrap, multirole, izin dicabut, nonaktif, reaktivasi, token kedaluwarsa, logout, reset sekali pakai dan registrasi tertutup.
- Build Nuxt pada Node 24 dan validasi konfigurasi Compose lulus. Chromium dengan hasil build dan Laravel pada SQLite sementara berhasil mengalihkan tamu, login Superadmin, memuat ulang daftar, membuat Guru, logout dan mengalihkan Guru dari halaman administrasi.
- Belum diuji pada stack WSL/PostgreSQL, layanan email nyata atau VPS. Tes notifikasi menggunakan simulasi. Lanjutkan dengan [uji lokal](README.md#task-01) sebelum rilis.

## Task 02 · Master data

Branch `feature/02-master-data` dari `dev` pada `ef8f72d`. [Struktur data, batas akses dan pengujian WSL](MASTER_DATA.md).

- CRUD identitas sekolah, tahun ajaran, semester, jenjang, tingkat, kelas, individu, siswa, wali, SDM, relasi wali, penugasan guru, penempatan dan manager. Pencarian, filter relasi, paginasi dan arsip penugasan tersedia di Nuxt.
- User dan semua entitas master memakai UUID v7. Migrasi upgrade menjaga ID referensi sesi, token dan dua pivot Spatie. Inisialisasi data dasar dijalankan saat migrasi. Akun opsional dan profil dapat digunakan lintas peran.
- PHPUnit lulus pada SQLite dalam memori dan PostgreSQL 17 terisolasi, masing-masing 18 tes dengan 211 assertion. Pada PostgreSQL, skema disiapkan lewat migrasi biasa dan tes dijalankan dalam transaksi dengan bootstrap lokal yang menandai skema sudah dimigrasikan. Tidak menjalankan reset database persisten.
- Uji instalasi baru dan upgrade dari migrasi asli dev dengan data sintetis. Token yang dibuat sebelum upgrade masih dapat memanggil me. Join pengguna, sesi, token, izin langsung dan role mengembalikan satu akun dengan ID baru. Pint, build Nuxt, validasi Compose dan pemeriksaan diff lulus.
- Chromium dengan hasil build dan PostgreSQL berhasil membuka 14 daftar, membuat individu tanpa akun, membuat profil siswa dan menempatkannya di kelas. Belum ada UAT WSL Task 02. Belum ada merge atau implementasi Task 03.
