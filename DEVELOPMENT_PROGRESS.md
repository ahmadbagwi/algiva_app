# Progres pengembangan

**Task 01–08 lulus WSL menurut pemilik. [Task 09A](CALCULATION_ENGINE.md) siap untuk pengujian lokal. Task 09B–09D menunggu konfirmasi kebutuhan bisnis AlGiva.**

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
| 02 Master data | Lulus WSL dan terintegrasi ke dev | Q2 untuk kecocokan data |
| 03 PSB | Lulus staging menurut pemilik | Webhook sandbox berhasil dengan mode dedicated |
| 04 Assessment Builder | Lulus WSL dan staging | Kelanjutan foto ABS dan skala final |
| 05 Penugasan | Lulus WSL | Selesai |
| 06 Penilaian siswa | Lulus WSL | Selesai |
| 07 ABS | Lulus WSL | Digabung ke dev |
| 08 Riwayat dan rekapitulasi | Lulus WSL | Digabung ke dev |
| 09A Fondasi kalkulasi | Implementasi dan regresi selesai | Uji WSL pemilik |
| 09B Metodologi dan interpretasi | Menunggu konfirmasi | AlGiva |
| 09C Laporan dan publikasi | Menunggu konfirmasi | AlGiva |
| 09D Minat dan bakat siswa | Menunggu konfirmasi | Metodologi AlGiva |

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
| Manager — membaca Self dan mengisi Manager | Hanya SDM yang ditugaskan admin, Self final pada semester yang sama |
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
- Chromium dengan hasil build dan PostgreSQL berhasil membuka 14 daftar, membuat individu tanpa akun, membuat profil siswa dan menempatkannya di kelas. Pemilik mengonfirmasi migrasi, login, pembaruan data dan merge Task 02 ke dev.

## Task 03 · Pendaftaran Siswa Baru

Branch `feature/03-psb` dibuat dari `dev` pada `05ab3c7`. Mencakup dua spesifikasi Task 03 beserta revisi akhir pembelian. Lihat [PSB.md](PSB.md) untuk operasi, batasan dan keputusan sementara.

- Periode, dua draf awal, Form Builder berversi, harga per penawaran, pendaftaran publik dan tiga jalur pembelian dengan layanan tagihan bersama.
- Integrasi Snap, rekonsiliasi server, riwayat, aktivasi, email antrean, hak pengisian per unit, draf/final, dokumen privat, verifikasi, seleksi dan konversi.
- PHPUnit dengan HTTP Midtrans simulasi lulus di SQLite memori dan PostgreSQL 17 terisolasi, masing-masing 27 tes dan 406 assertion termasuk regresi Task 01–02. PostgreSQL menggunakan skema yang dimigrasikan sebelumnya dan transaksi per tes. Pint, validasi Compose dan build Nuxt lulus.
- Chromium dengan PostgreSQL, Snap dan Get Status simulasi serta penerima SMTP lokal menguji pembuatan periode, preview, publikasi, tarif, registrasi dua unit, email, login, dokumen, draf, final, verifikasi dan lulus. Pemeriksaan awal browser mencari label Terkirim. Antarmuka menampilkan Dikirim. Pemeriksaan basis data dan halaman admin memastikan satu formulir dikirim dan satu masih draf.
- Situs dokumentasi Midtrans menolak akses HTTP 403 dari Cloud. Endpoint dan autentikasi HTTP diperiksa terhadap SDK resmi PHP 2.6.2 di luar repo. Konfigurasi merchant, signature dari gateway nyata, pembayaran sandbox, webhook publik dan pengiriman SMTP sekolah menunggu uji lokal.
- Tidak ada merge ke dev atau implementasi Task 04.

### Task 03 — Diagnosis pembayaran lokal

- Menyesuaikan payload Snap, meneruskan kode kegagalan yang aman, menambah psb:midtrans-check dan menyimpan tautan checkout terenkripsi untuk transaksi aktif. Lihat PSB.md.
- SQLite dan PostgreSQL 17 masing-masing lulus 30 tes dengan 458 asersi. Build Nuxt dan Pint lulus. Chromium dengan backend simulasi menampilkan HTTP_401 dan tautan checkout saat skrip Snap diblokir.
- Pengujian dengan kredensial merchant sandbox di WSL masih diperlukan untuk memastikan penyebab gangguan lokal dan metode pembayaran yang tersedia.

### Task 03 — Persiapan staging

- Pengguna mengonfirmasi Snap tampil di WSL setelah koreksi Server Key.
- [Panduan staging](STAGING.md) mencakup Actions pada push dev, Nginx VPS, HTTPS, PostgreSQL, worker SMTP dan uji webhook sandbox. Belum merge ke dev.
- actionlint, bash -n dan validasi Compose dengan data dummy lulus. Konfigurasi kosong ditolak. Simulasi skrip menerima 422 untuk webhook kosong dan menolak 404. Build Docker Cloud berhenti saat ekstraksi layer Node karena ruang disk habis. Build lengkap, SSH runner, deploy VPS dan webhook asli belum terverifikasi.

### Task 03 — UAT staging dan respons webhook

Pengguna mengonfirmasi bootstrap Superadmin, registrasi, pembelian, simulasi pembayaran, pengisian dan kelulusan. Transkrip Midtrans menampilkan kegagalan pengiriman, penyebab belum terkonfirmasi. Webhook valid kini membalas HTTP 200 JSON setelah pemrosesan dan mencatat Order ID. Pint dan 30 tes SQLite lulus (458 asersi), termasuk pending 201, settlement berulang dan penolakan signature salah. Pengiriman ulang di sandbox perlu diverifikasi.

### Task 03 — Kontak Snap dan diagnosis 403

POST Veritrans mencapai backend staging dengan respons 403. Respons 200 sebelumnya hanya berlaku setelah validasi berhasil. Payload baru memuat kontak pembeli, log membedakan kegagalan signature dan konfigurasi, mode server tetap default. Mode kunci terpisah bersifat opsional dan belum terkonfirmasi untuk merchant ini. Pint dan 32 tes SQLite (484 asersi) lulus. Perlu pengujian transaksi baru dan pencocokan log staging.

### Task 04 — Dynamic Assessment Builder

- Branch feature/04-assessment-builder dari dev 3e3b903. Task 03 dinyatakan lulus oleh pemilik. Staging menerima notifikasi Midtrans HTTP 200 dalam mode dedicated.
- Editor, pratinjau lokal, versi terkunci, kategori bertingkat, opsi, aturan numerik, konfigurasi penilai dan izin assessment.manage. [Struktur dan panduan WSL](ASSESSMENT_BUILDER.md).
- Sembilan draf dibuat dari konteks proyek dan arahan Task 04. Dokumen resmi detail TK, SD dan ABS belum tersedia. Tidak mengarang butir resmi. Rentang ABS awal 1–10 hanya contoh.
- SQLite memori dan PostgreSQL 17 terisolasi masing-masing lulus 39 tes dengan 532 asersi. Migrasi PostgreSQL, Pint dan build Nuxt berhasil. Chromium menguji pratinjau, publikasi dan penyalinan TK A, SD 1 dan ABS, serta pembuatan template SDM, validasi angka dan penghapusan draf. Pengujian lokal WSL pemilik masih menunggu.
- Tidak ada perubahan deployment atau modul operasional penilaian. Task 05 selesai pada milestone berikutnya.

### Task 04 — Seeder referensi sekolah

- AssessmentReferenceSeeder mengisi draf awal dengan 96 pilihan TK, 90 bintang SD, 6 narasi wajib SD dan 19 angka ABS. Sumber tiga DOCX dan satu foto pemilik. [Panduan impor](ASSESSMENT_BUILDER.md).
- Foto berakhir pada indikator ketiga Visionary. Konfirmasi kelanjutan, skala ABS dan kewajiban butir selain narasi SD sebelum publikasi.
- SQLite dan PostgreSQL 17 masing-masing lulus 41 tes dengan 556 asersi. Pada PostgreSQL uji, urutan 211 butir cocok dengan berkas referensi. Pengulangan dan perlindungan perubahan lokal teruji. Tanpa migrasi baru.

### Task 05 — Penugasan asesmen

- Branch feature/05-assessment-assignment dari dev 40ebe39. Tiga tabel baru dengan UUID v7. Periode pelaksanaan, pilihan individual dan massal, penilaian siswa dan komponen ABS sebagai tugas, filter, riwayat dan daftar pribadi. [Panduan WSL dan relasi](ASSESSMENT_ASSIGNMENT.md).
- Izin assessment.assign untuk Superadmin/Operator dan assessment.tasks untuk Guru, SDM dan Manager. Tidak ada pemberian role ke akun atau pembuatan akun otomatis.
- SQLite memori dan PostgreSQL 17 terpisah masing-masing lulus 50 tes dengan 644 asersi. Data simulasi browser sempat mengganggu hitungan pada regresi pertama. Pengulangan memakai database uji terpisah. Build Nuxt berhasil.
- Chromium memverifikasi periode, tugas kelas massal, pasangan Self/Manager, detail riwayat dan isolasi dua akun. Selisih tujuh jam pada PostgreSQL Asia/Jakarta diperbaiki dengan penyimpanan UTC. Batas 17.00 WIB terbaca kembali 17.00 WIB.
- Belum ada pengisian, finalisasi, kalkulasi maupun laporan. Task 06 selesai pada milestone berikutnya.

### Task 06 — Penilaian siswa (branch historis Task 05)

- Branch `feature/05-student-assessment` menyertakan builder 40ebe39 dan penugasan aa964a4. [Panduan WSL dan tabel](STUDENT_ASSESSMENT.md).
- Dashboard Guru, filter, formulir dinamis delapan tingkat, draf dengan revisi, validasi periode dan indikator wajib, finalisasi terkunci serta hasil baca saja. Izin assessment.results diberikan ke Superadmin. Belum ada koreksi final, publikasi, kalkulasi atau pengisian ABS.
- SQLite memori dan PostgreSQL 17 terisolasi masing-masing lulus 55 tes dengan 757 assertion. Build Nuxt berhasil. Chromium dengan data sintetis SD 1 berhasil menyimpan dan melanjutkan draf, finalisasi dan membaca hasil sebagai Guru dan Superadmin. Pengujian WSL pemilik selesai.
- Revisi layout asesmen membatasi tinggi fieldset hanya dalam dialog. Build Nuxt lulus. Uji CSS terisolasi di Chromium pada lebar 390 dan 1366 piksel memastikan konten panjang mengembang sementara dialog tetap dibatasi.

### Task 07 — Penilaian SDM ABS

- Branch feature/07-staff-assessment dari dev bf1d09a. [Panduan pengujian WSL dan struktur data](STAFF_ASSESSMENT.md).
- Penugasan dan formulir bersama mendukung Self dan Manager. Nilai Self final tersedia bagi manager yang ditugaskan pada semester dan versi yang sama. Monitoring tahunan menampilkan empat status dan detail final. Tidak ada perubahan skema atau kalkulasi agregat.
- SQLite memori dan PostgreSQL 17 terisolasi masing-masing lulus 57 tes dengan 823 asersi, termasuk siklus empat komponen, skala desimal dan isolasi akses. Build Nuxt lulus. Chromium dengan data sintetis memverifikasi penugasan sepasang tugas, 19 indikator, draf, pembukaan ulang, finalisasi kedua penilai, referensi Self dan monitoring parsial dengan detail final.
- Lulus uji WSL pemilik dan digabung ke dev. Periksa skala, kelengkapan Visionary dan indikator wajib sebelum penggunaan.

### Task 08 — Riwayat dan rekapitulasi asesmen

- Branch feature/08-assessment-history dari dev d56c81c. [Panduan WSL, cakupan akses dan definisi progres](ASSESSMENT_HISTORY.md).
- Dashboard siswa dan SDM, ringkasan per periode dan versi, pencarian serta pagination server, riwayat per peserta, perbandingan dua periode siswa dan tabel tahunan ABS. Akses wali tetap tertutup. Tanpa migrasi atau penyalinan data.
- SQLite memori dan PostgreSQL 17 terisolasi masing-masing lulus 58 tes dan 886 asersi. Build Nuxt lulus. Chromium dengan data sintetis memverifikasi perbandingan dua periode SD, narasi, pencarian dan rekap ABS parsial untuk Superadmin, SDM dan Manager.
- Lulus WSL dan digabung ke dev. Belum ada pemetaan kesetaraan lintas versi atau publikasi keluarga.

### Task 09A — Calculation Engine Foundation

- Branch feature/09a-calculation-engine dari dev 8195cf7. [Audit, struktur hasil dan panduan WSL](CALCULATION_ENGINE.md).
- Skor ABS per indikator lengkap, aturan berversi, penyimpanan terpisah dan perintah hitung ulang. Tampilan detail serta riwayat mengikuti cakupan Task 08. Tidak ada perubahan operasional TK, SD atau kelas 6.
- SQLite memori dan PostgreSQL 17 terisolasi masing-masing lulus 60 tes dan 941 asersi. Tes dokumen PSB sempat menerima 404 saat kedua rangkaian berjalan paralel dengan penyimpanan uji bersama. Seluruh regresi PostgreSQL lulus saat dijalankan terpisah. Pint dan build Nuxt lulus.
- Chromium dengan data sintetis memperlihatkan 3, 5, 4, 6 menghasilkan 4,5 di riwayat dan detail. Indikator kosong tidak mendapat skor. Akun Self tidak melihat skor gabungan. Perintah kedua tidak membuat hasil tambahan.
- Task 09B, 09C dan 09D belum diimplementasikan.
