# Al Giva · Talent Journey

Al Giva berkembang dari asesmen bakat siswa menjadi sistem manajemen sekolah untuk satu sekolah per instalasi. Tujuannya menghubungkan data siswa, wali, kelas dan SDM dengan proses penerimaan, pembelajaran, asesmen dan pemantauan perkembangan. Riwayat hasil asesmen harus tetap dapat ditelusuri ketika instrumen berubah.

**Status proyek** — Repo masih berisi fondasi Laravel dan Nuxt. Modul bisnis serta integrasi autentikasi belum lengkap. Laravel Sanctum dan Spatie Laravel Permission sudah dipilih untuk autentikasi dan otorisasi. Baca [konteks proyek](PROJECT_CONTEXT.md) dan [panduan Codex](AGENTS.md) sebelum mengubah aplikasi. Ikuti keputusan **FINAL** dan konfirmasikan perkara yang masih terbuka.

[Menjalankan di WSL](#lokal) · [Sinkronisasi Git](#git) · [Staging dan production](#vps) · [Pemulihan](#rollback)

| Komponen | Lokasi | Akses lokal |
|---|---|---|
| Nuxt 4, Vue 3, Node 24 | [algiva_app_frontend](algiva_app_frontend/) | http://localhost:3009 |
| Laravel 13, PHP 8.4, REST API | [algiva_app_backend](algiva_app_backend/) | http://localhost:8009/up |
| PostgreSQL 17 | [docker-compose.yml](docker-compose.yml) | `postgres:5432` di jaringan Compose |

<a id="lokal"></a>
## 1. Menjalankan di WSL

Siapkan WSL2, Git, akses GitHub, Docker Engine dengan Compose v2 atau Docker Desktop dengan integrasi distro WSL aktif. Jalankan perintah di terminal Linux. Simpan repo di direktori home WSL agar pemantauan perubahan file berjalan baik.

### Pertama kali

Lewati clone bila direktori proyek sudah ada.

```bash
git clone --branch dev https://github.com/ahmadbagwi/algiva_app.git ~/algiva_app
```

Jalankan dari root repo. Ekspor ulang UID dan GID di terminal baru bila nilainya berbeda dari default 1000.

```bash
cd ~/algiva_app
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose config -q
docker compose up -d --build
docker compose ps
docker compose logs -f backend frontend
```

Tekan Ctrl+C untuk keluar dari tampilan log. Container tetap berjalan. Startup pertama memerlukan internet. [Skrip backend](start-backend.sh) memasang dependensi Composer, menyalin `.env.example` jika `.env` belum ada, mengisi APP_KEY kosong dan menjalankan migrasi setelah PostgreSQL siap. Frontend menjalankan `npm ci` pada setiap start sehingga isi node_modules lokal diganti.

### Memeriksa hasil

```bash
curl -fsS http://localhost:8009/up
curl -fsS -o /dev/null -w '%{http_code}\\n' http://localhost:3009/
docker compose exec backend php artisan migrate:status
docker compose exec postgres psql -U algiva -d algiva -c 'SELECT current_database()'
```

Harapkan HTTP 200, migrasi berstatus Ran dan database `algiva`. Browser memakai alamat localhost. Dari Nuxt di dalam container, alamat Laravel adalah `http://backend:8000`. Compose menyediakan NUXT_PUBLIC_API_BASE dan NUXT_API_BASE. Keduanya masih perlu dipetakan di [runtimeConfig Nuxt](algiva_app_frontend/nuxt.config.ts) saat klien API dibuat.

| Kebutuhan | Perintah atau tindakan |
|---|---|
| Hentikan layanan dan pertahankan data | `docker compose down` |
| Lihat kegagalan startup | `docker compose logs --tail=100 postgres backend frontend` |
| Port terpakai | Periksa `docker ps` dan `ss -ltn` untuk port 3009 dan 8009 |
| Gagal menulis vendor atau node_modules | Periksa kepemilikan folder, ekspor UID/GID lalu jalankan `docker compose up -d --force-recreate` |
| Autentikasi PostgreSQL gagal | Gunakan kembali POSTGRES_PASSWORD saat volume pertama dibuat. Mengganti variabel tidak mengubah sandi pada volume lama. |

Volume `postgres_data` menyimpan database. **Hindari `docker compose down -v` karena menghapus volume beserta data.** Kredensial bawaan hanya untuk lokal. Gunakan data sintetis. Jangan commit file .env, token, backup atau data sekolah.

<a id="git"></a>
## 2. Coding di lokal dan Codex Web

GitHub menjadi titik sinkronisasi. File yang belum di-commit dan commit yang belum di-push hanya tersedia di workspace asal. Contoh berikut memakai cabang integrasi saat ini, `dev`, dan satu cabang per tugas. Strategi cabang jangka panjang masih terbuka.

### Memulai dari WSL atau Codex Local

Periksa `git status` dahulu. Simpan pekerjaan lokal pada cabangnya sebelum berpindah. Buka Codex Local dari root repo agar panduan proyek terbaca.

```bash
cd ~/algiva_app
git status -sb
git switch dev
git pull --ff-only origin dev
git switch -c fitur/contoh
# Edit dan uji perubahan
git add -p
# Tambahkan file baru dengan git add diikuti path file yang dipilih
git diff --cached
git commit -m "Jelaskan perubahan dan tujuannya"
git push -u origin fitur/contoh
```

### Melanjutkan di Codex Web

1. Pilih repo `ahmadbagwi/algiva_app`. Untuk tugas baru gunakan basis `dev`. Untuk melanjutkan pekerjaan lokal pilih cabang yang sudah di-push.
2. Sertakan tujuan, batas perubahan dan kriteria pengujian. Minta Codex membaca AGENTS.md dan PROJECT_CONTEXT.md. Hindari dua sesi mengedit cabang yang sama secara bersamaan.
3. Tinjau diff dan hasil tes. Pastikan hasil Web tersedia di GitHub melalui push atau pull request (PR). Catat nama cabang sumber dan SHA commit terbaru. Cabang sumber PR dapat berbeda dari cabang awal.
4. Untuk menguji sebelum merge, ganti `fitur/contoh` dengan cabang sumber di origin. Jika cabang lokal belum ada, Git biasanya membuatnya dari remote yang cocok.

```bash
git fetch origin --prune
git switch fitur/contoh
git pull --ff-only origin fitur/contoh
git log -1 --oneline
```

Jika pull ditolak karena riwayat bercabang, periksa `git log --oneline --graph --all -15` dan selesaikan perbedaan melalui review. Hindari force push. Setelah PR digabung ke dev, jalankan alur harian berikut.

### Setelah pull dan sebelum menyerahkan pekerjaan

```bash
git switch dev
git pull --ff-only origin dev
docker compose up -d --build --force-recreate backend frontend
```

Opsi recreate menjalankan kembali instalasi dependensi dan migrasi meski hanya source yang berubah. Untuk menguji cabang fitur, tetap di cabang tersebut dan jalankan hanya perintah Compose. Tunggu startup selesai, ulangi pemeriksaan lokal lalu jalankan tes yang relevan.

```bash
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: backend php artisan test
docker compose exec frontend npm run build
```

Tes cepat Laravel menggunakan SQLite sementara. Uji perubahan yang bergantung pada PostgreSQL di database tes terpisah sebelum rilis. Jangan arahkan tes yang mereset skema ke database kerja, staging atau production.

<a id="vps"></a>
## 3. Deploy ke VPS staging dan production

**Contoh deployment manual.** Pilihan runtime, domain, CI/CD dan kebijakan rilis masih terbuka di [register keputusan O17](PROJECT_CONTEXT.md). Contoh ini memakai Linux, Nginx, PHP-FPM dan systemd. Repo belum menyediakan konfigurasi VPS siap pakai. Compose lokal menjalankan server pengembangan dan memasang source secara langsung. Jangan memakainya sebagai server publik.

| Pengaturan contoh | Staging | Production |
|---|---|---|
| Root rilis | /srv/algiva/staging | /srv/algiva/production |
| Frontend | staging.example.org | app.example.org |
| Laravel | api-staging.example.org | api.example.org |
| Node lokal | 127.0.0.1:3101 | 127.0.0.1:3102 |
| Database privat | algiva_staging | algiva_production |
| Data | Sintetis, akses terbatas | Data operasional |

### Persiapan sekali per lingkungan

1. Siapkan DNS dan sertifikat TLS untuk kedua domain. Izinkan HTTPS, HTTP untuk redirect atau validasi sertifikat, dan SSH terbatas. Tutup port PostgreSQL, PHP-FPM dan Node dari internet. Batasi staging melalui VPN atau kontrol akses setara.
2. Pasang Git, Nginx, PHP 8.4 CLI dan FPM dengan pdo_pgsql, mbstring, XML, curl dan ekstensi yang diminta Composer, Composer 2, Node 24 dengan npm serta PostgreSQL 17 dan alat backup. Gunakan akun deploy non-root dengan akses baca repo. Pisahkan akun layanan, pool FPM, database, kredensial dan storage antarlingkungan.
3. Buat database dan role khusus tiap lingkungan. Berikan hak migrasi hanya pada database tujuan. Siapkan direktori `releases` dan `shared` di bawah masing-masing root. Simpan konfigurasi dan file persisten di luar checkout. Izinkan PHP menulis ke storage dan bootstrap/cache. Batasi pembacaan secret ke akun yang memerlukannya.
4. Siapkan `shared/backend.env` dari [template Laravel](algiva_app_backend/.env.example). Sesuaikan contoh staging berikut. Untuk production gunakan APP_ENV=production, URL, database dan secret production. Jangan gunakan nilai contoh sebagai sandi.

```dotenv
APP_ENV=staging
APP_DEBUG=false
APP_KEY=
APP_URL=https://api-staging.example.org
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=algiva_staging
DB_USERNAME=algiva_staging
DB_PASSWORD="GANTI_DARI_SECRET_STORE"
SESSION_SECURE_COOKIE=true
```

Contoh mengasumsikan PostgreSQL berada di VPS yang sama. Hapus DB_URL yang bertentangan. Untuk Laravel staging dan production, sesuaikan juga mail, cache, sesi, antrean dan penyimpanan dengan layanan yang tersedia. Jangan masukkan secret ke variabel NUXT_PUBLIC_*.

### Menyiapkan kandidat rilis di staging

Pilih SHA lengkap yang sudah direview di GitHub. Gunakan terminal Bash akun deploy. Variabel di bawah dipakai sampai tahap aktivasi. Hentikan proses bila ada perintah gagal.

```bash
set -e
ROOT=/srv/algiva/staging
read -rp 'SHA Git lengkap yang akan dirilis: ' SHA
[[ "$SHA" =~ ^[0-9a-f]{40}$ ]]
REL="$ROOT/releases/$SHA"
test ! -e "$REL"
git clone --no-checkout https://github.com/ahmadbagwi/algiva_app.git "$REL"
git -C "$REL" checkout --detach "$SHA"
test "$(git -C "$REL" rev-parse HEAD)" = "$SHA"

cd "$REL/algiva_app_backend"
test -s "$ROOT/shared/backend.env"
ln -s "$ROOT/shared/backend.env" .env
mkdir -p "$ROOT/shared/storage"
cp -an storage/. "$ROOT/shared/storage/"
mv storage storage.dist
ln -s "$ROOT/shared/storage" storage
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
if grep -qx 'APP_KEY=' .env; then
  php artisan key:generate --force
fi
php artisan config:cache

cd "$REL/algiva_app_frontend"
npm ci
npm run build
test -f .output/server/index.mjs
```

Buat APP_KEY sekali saat instalasi baru. Jika kunci instalasi lama hilang, pulihkan dari cadangan sebelum menjalankan prosedur. Pertahankan kunci saat rilis berikutnya. Bila memakai aset Vite Laravel, siapkan build aset backend secara terpisah sesuai kebutuhan halaman.

### Menghubungkan layanan

Buat unit systemd per lingkungan. Contoh `/etc/systemd/system/algiva-staging.service` berikut mengasumsikan akun layanan dan lokasi Node sudah diverifikasi dengan `command -v node`.

```ini
[Unit]
Description=Al Giva Nuxt staging
After=network.target

[Service]
User=algiva-staging
WorkingDirectory=/srv/algiva/staging/current/algiva_app_frontend
Environment=NODE_ENV=production
Environment=HOST=127.0.0.1
Environment=PORT=3101
Environment=NUXT_PUBLIC_API_BASE=https://api-staging.example.org
Environment=NUXT_API_BASE=https://api-staging.example.org
ExecStart=/usr/bin/node .output/server/index.mjs
Restart=on-failure

[Install]
WantedBy=multi-user.target
```

Untuk production buat unit `algiva-production.service` dengan akun, direktori, port dan URL production. Jalankan `sudo systemctl daemon-reload` setelah mengubah unit. Aktifkan saat boot dengan `sudo systemctl enable algiva-staging.service` atau unit production yang sesuai.

Di Nginx buat dua virtual host HTTPS per lingkungan. Contoh berikut adalah bagian dalam blok server masing-masing. Tambahkan server_name dan sertifikat sesuai domain. Sesuaikan socket dengan pool FPM yang dibuat.

```nginx
# Frontend staging
location / {
    proxy_pass http://127.0.0.1:3101;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}
```

```nginx
# API staging
root /srv/algiva/staging/current/algiva_app_backend/public;
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
    fastcgi_param HTTPS on;
    fastcgi_pass unix:/run/php/algiva-staging.sock;
}
location ~ \\.php$ { return 404; }
location ~ /\\. { deny all; }
```

### Aktivasi dan verifikasi staging

Sebelum migrasi, pastikan database tujuan benar. Cadangkan database dan storage yang sudah berisi data. Gunakan migrasi yang kompatibel dengan kode lama selama pergantian rilis. Jadwalkan maintenance bila ada perubahan yang tidak kompatibel.

```bash
ENV_NAME=staging
test "$ROOT" = "/srv/algiva/$ENV_NAME"
test "$REL" = "$ROOT/releases/$SHA"
cd "$REL/algiva_app_backend"
sudo nginx -t
php artisan migrate --force
php artisan migrate:status
readlink -f "$ROOT/current" || true
ln -s "$REL" "$ROOT/current.next"
mv -Tf "$ROOT/current.next" "$ROOT/current"
sudo systemctl reload php8.4-fpm
sudo systemctl restart "algiva-$ENV_NAME.service"
sudo systemctl reload nginx
sudo systemctl status "algiva-$ENV_NAME.service" --no-pager
curl -fsS https://api-staging.example.org/up
curl -fsS -o /dev/null -w '%{http_code}\\n' https://staging.example.org/
```

Catat lokasi rilis sebelumnya sebelum mengganti current. Uji halaman di browser, koneksi database dan alur yang berubah. Setelah autentikasi tersedia, periksa CORS, cookie, CSRF dan penolakan akses lintas peran. Periksa log Laravel, Nginx dan `journalctl -u algiva-staging.service`. Jika aplikasi memakai worker, restart worker setelah aktivasi dan pastikan scheduler hanya berjalan sekali per lingkungan.

### Promosi ke production

1. Setelah staging lulus pengujian dan diterima, catat SHA, hasil pengujian dan rencana pemulihan. Gunakan **SHA yang sama** walaupun dev sudah berubah.
2. Ulangi persiapan kandidat dengan `ROOT=/srv/algiva/production` dan konfigurasi production. Pastikan APP_DEBUG=false, APP_KEY tetap, layanan dan database terisolasi. Periksa domain publik serta TLS.
3. Sebelum aktivasi, buat backup dengan akun yang memiliki akses baca dan autentikasi PostgreSQL aman, misalnya melalui .pgpass. Contoh untuk database lokal VPS berikut memakai direktori backup privat yang sudah disiapkan.

```bash
umask 077
BACKUP="/srv/backups/algiva-production-$(date -u +%Y%m%dT%H%M%SZ).dump"
pg_dump -h 127.0.0.1 -U algiva_production -Fc -f "$BACKUP" algiva_production
pg_restore --list "$BACKUP" >/dev/null
```

4. Simpan salinan terenkripsi di luar VPS beserta backup storage dan kunci yang dilindungi. Pemeriksaan daftar arsip saja belum membuktikan restore berhasil. Uji pemulihan ke database terisolasi.
5. Jalankan tahap aktivasi dengan **mengganti** baris ENV_NAME menjadi `ENV_NAME=production` dan kedua URL curl menjadi domain production. Pastikan ROOT dan REL menunjuk production. Pantau HTTP 5xx, log, koneksi database dan fungsi utama sesudah rilis.

<a id="rollback"></a>
### Jika rilis gagal

- Jika build gagal, pertahankan current. Jika migrasi gagal, hentikan aktivasi dan periksa perubahan skema yang sudah diterapkan.
- Jika skema masih kompatibel, tetapkan REL ke direktori rilis sebelumnya yang sudah diverifikasi. Ulangi langkah mulai dari pembuatan current.next, pergantian symlink, reload FPM, restart Node dan pemeriksaan HTTP. Lewati migrasi.
- Jika skema tidak kompatibel, hentikan penulisan dan worker. Tinjau opsi perbaikan maju atau pemulihan backup ke database terpisah. Verifikasi konsistensi storage dan dampak terhadap transaksi sejak backup sebelum mengalihkan trafik. Jangan menjalankan rollback migrasi atau menimpa database aktif secara otomatis.
