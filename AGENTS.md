# Al Giva

Baca [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md) sebelum mengimplementasikan fitur. Ikuti hanya keputusan FINAL. Konfirmasikan hal yang belum disepakati sebelum menerapkannya.

Baca juga [keputusan produk](PRODUCT_DECISIONS.md), [rencana sembilan tahap](DEVELOPMENT_ROADMAP.md) dan [progres](DEVELOPMENT_PROGRESS.md). Sembilan tahap mengatur urutan kerja. Gunakan tujuh modul M00–M06 dan keputusan PD-001 sampai PD-044 di dokumen konteks. Target 09D memakai asesmen semester SD kelas 1–5 untuk laporan kelas 6 tanpa asesmen baru. Sampai implementasi 09D, pertahankan operasi dan histori kelas 6. Pada 09A hanya skor per indikator ABS lengkap yang boleh dihitung. Jangan tambahkan absensi atau modul kinerja terpisah. Gunakan mesin asesmen bersama dan pertahankan histori. Konfirmasikan rumus yang belum disepakati.

Gunakan satu endpoint login dengan Sanctum bearer token. Periksa izin Spatie, Laravel Policies dan relasi data di backend. Bedakan publikasi internal hasil dari dokumen publik tanpa login.

Gunakan bahasa Indonesia untuk komunikasi dan teks antarmuka baru. Lihat progres untuk status implementasi. Gunakan keputusan terbaru pengguna jika ada perubahan.

## Batas pekerjaan

- Laporkan perbedaan antara dokumentasi dan repo sebelum mengubahnya. Perubahan arsitektur memerlukan persetujuan pemilik. Terapkan pembaruan Task 00 sesuai keputusan produk. Jangan menetapkan sendiri jawaban atas pertanyaan terbuka.
- Jangan membuka registrasi publik akun internal. Jaga konversi PSB agar tidak menggandakan siswa dari jalur mana pun.
- Gunakan satu Assessment Builder. Simpan versi formulir dan aturan, pisahkan jawaban asli dari kalkulasi. Jangan merata-ratakan atau memeringkat siswa maupun memasukkan instrumen lama secara otomatis.
- Kerjakan tahap yang diminta saja. Catat bukti uji dan kendala di progres. Setelah Task 03, tunggu pengujian lokal dan persetujuan sebelum merge dan melanjutkan tahap berikutnya.

## Pedoman pengembangan

- Backend berada di `algiva_app_backend/` (Laravel 13, PHP 8.4 di Docker). Baca juga AGENTS.md di sana sebelum mengubah aplikasi.
- Frontend berada di `algiva_app_frontend/` (Nuxt 4, Vue 3, TypeScript, Node 24). Gunakan npm dan pertahankan lockfile.
- Saat merancang asesmen, bedakan peserta siswa dan SDM, penilai, periode, instrumen, hasil dan tindak lanjut. Bagikan komponen jika aturan keduanya sama. Pertahankan riwayat hasil ketika instrumen berubah.
- Periksa izin pada backend untuk setiap akses hasil termasuk ekspor. Uji penolakan akses lintas peserta dan unit. Pakai data sintetis dalam tes. Jangan commit .env, kunci, database lokal atau data pribadi.
- Saat mengubah API, selaraskan validasi Laravel, tipe frontend dan penanganan kesalahan. Compose menyediakan NUXT_PUBLIC_API_BASE untuk browser dan NUXT_API_BASE untuk SSR. Pertahankan public.apiBase dan apiBase di runtimeConfig. Untuk autentikasi, gunakan rute server Nuxt yang meneruskan bearer token ke Laravel melalui apiBase. Jangan mengekspos token ke JavaScript browser.
- Gunakan migrasi yang menjaga data. Jangan menjalankan migrate:fresh atau menghapus database tanpa persetujuan.

## Standar UUID dan identitas

- Semua entitas bisnis termasuk users, master, PSB dan asesmen memakai UUID v7. Gunakan HasUuids Laravel 13, uuid('id')->primary(), foreignUuid dengan target eksplisit serta tipe native uuid PostgreSQL. Gunakan string pada TypeScript dan validasi UUID untuk route dan input. Otorisasi dan relasi tetap diperiksa backend.
- PK internal Sanctum dan Spatie dapat mengikuti paket. Kolom yang merujuk users termasuk tokenable_id dan model_id memakai UUID. Periksa [catatan migrasi](MASTER_DATA.md) sebelum menjalankan startup pada database lama.
- Master individu berdiri sendiri. Tautkan akun opsional melalui people.user_id yang unik. Jangan otomatis membuat akun, memberi role, atau menghapus riwayat saat akun nonaktif.

## Alur GitHub, Codex dan WSL

Buat branch feature/NN-nama dari dev terbaru untuk tiap tahap. Uji lokal sebelum merge. Pemilik mengintegrasikan Task 02 ke dev. Jangan merge Task 03 langsung ke dev. Baca [PSB.md](PSB.md) sebelum mengubah siklus akun, pembayaran atau dokumen. Jangan menaruh kredensial dan tautan pembayaran di Git atau log.

Gunakan GitHub untuk sinkronisasi Codex Web dan lokal. Periksa branch dan git status sebelum mengedit. Pertahankan perubahan pengguna. Setelah perubahan tersedia di GitHub, dari branch yang sama di WSL jalankan

```sh
cd ~/web/algiva_app
git pull --ff-only
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose config -q
docker compose up -d --build
docker compose logs -f
```

Untuk clone awal yang belum punya remote, lewati git pull. Docker Compose v2 memakai UID/GID 1000 secara default. Folder sumber di-mount langsung. Setiap start memasang dependensi dari lockfile (npm ci mengganti node_modules frontend), membuat .env backend bila belum ada, mengisi APP_KEY kosong dan menjalankan migrasi PostgreSQL setelah layanan postgres siap. Gunakan .env khusus pengembangan lokal. Hentikan dengan docker compose down.

PostgreSQL 17 hanya tersedia di jaringan Compose pada postgres:5432. Volume postgres_data tetap tersimpan setelah docker compose down. Kredensial bawaan hanya untuk pengembangan lokal. Untuk mengganti sandi awal, ekspor POSTGRES_PASSWORD sebelum membuat volume. Mengubah variabel setelah inisialisasi tidak mengubah sandi di database.

## Verifikasi

- Periksa http://localhost:8009/up untuk Laravel dan http://localhost:3009 untuk Nuxt. Di dalam container gunakan backend:8000 untuk Laravel.
- Setelah perubahan backend jalankan `docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: backend php artisan test`. Untuk frontend jalankan `docker compose exec frontend npm run build`.
- Laporkan pengujian yang dijalankan, kegagalan dan langkah yang belum terverifikasi. Perbarui panduan ini saat ada keputusan proyek baru.

## Assessment Builder

Baca [panduan Task 04](ASSESSMENT_BUILDER.md). Pertahankan tampilan tabel dan formulir sederhana selama pengembangan. Gunakan definisi bersama dan versi terbit yang terkunci. Jangan mengisi indikator resmi tanpa sumber sekolah. Baca [penugasan Task 05](ASSESSMENT_ASSIGNMENT.md). Pertahankan konteks versi dan identitas penilai historis, periksa kepemilikan tugas pada backend. Tunggu uji WSL dan persetujuan sebelum Task 06. Push dev memicu staging, gunakan branch fitur.
