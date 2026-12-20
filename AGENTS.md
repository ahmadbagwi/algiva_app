# Al Giva

Baca [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md) sebelum mengimplementasikan fitur. Ikuti hanya keputusan FINAL. Konfirmasikan hal yang belum disepakati sebelum menerapkannya.

Al Giva berkembang dari asesmen siswa menjadi sistem manajemen asesmen siswa dan SDM. Gunakan bahasa Indonesia untuk komunikasi dan teks antarmuka baru. Repo masih berupa fondasi aplikasi. Gunakan keputusan terbaru pengguna jika ada perubahan.

## Pedoman pengembangan

- Backend berada di `algiva_app_backend/` (Laravel 13, PHP 8.4 di Docker). Baca juga AGENTS.md di sana sebelum mengubah aplikasi.
- Frontend berada di `algiva_app_frontend/` (Nuxt 4, Vue 3, TypeScript, Node 24). Gunakan npm dan pertahankan lockfile.
- Saat merancang asesmen, bedakan peserta siswa dan SDM, penilai, periode, instrumen, hasil dan tindak lanjut. Bagikan komponen jika aturan keduanya sama. Pertahankan riwayat hasil ketika instrumen berubah.
- Periksa izin pada backend untuk setiap akses hasil termasuk ekspor. Uji penolakan akses lintas peserta dan unit. Pakai data sintetis dalam tes. Jangan commit .env, kunci, database lokal atau data pribadi.
- Saat mengubah API, selaraskan validasi Laravel, tipe frontend dan penanganan kesalahan. Compose menyediakan NUXT_PUBLIC_API_BASE untuk browser dan NUXT_API_BASE untuk SSR. Deklarasikan public.apiBase dan apiBase di runtimeConfig Nuxt saat menambahkan klien API.
- Gunakan migrasi yang menjaga data. Jangan menjalankan migrate:fresh atau menghapus database tanpa persetujuan.

## Alur GitHub, Codex dan WSL

Gunakan GitHub untuk sinkronisasi Codex Web dan lokal. Periksa branch dan git status sebelum mengedit. Pertahankan perubahan pengguna. Setelah perubahan tersedia di GitHub, dari branch yang sama di WSL jalankan

```sh
cd ~/algiva_app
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

## Autentikasi web

Batasi migrasi baru tahap ini pada akun, autentikasi, role dan izin. Kode izin modul boleh dicatat di permissions tanpa membuat tabel bisnis modul tersebut.

Keputusan O02 untuk Nuxt menggunakan cookie sesi Sanctum dan CSRF. Semua akun aktif dapat masuk. Hanya Superadmin mengelola user, role dinamis, kapabilitas dan penugasannya. Pertahankan middleware sesi aktif untuk endpoint terproteksi baru. Gunakan formulir popup untuk tambah dan edit, lalu tutup dan muat ulang tabel setelah sukses.
