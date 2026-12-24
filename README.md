# Talent Journey Al Giva

[Task 03 · Panduan PSB, Midtrans Sandbox, SMTP dan uji WSL](PSB.md)

Talent Journey Al Giva menghubungkan penerimaan siswa, perkembangan anak dan evaluasi SDM dalam satu instalasi per sekolah. Tujuh modulnya adalah Core System (termasuk CMS Berita), PSB, Asesmen Siswa, Asesmen SDM dan Penilaian Kinerja, Pusat Data dan Dokumen, Saran dan Masukan, serta Instrumen dan Laporan. Asesmen siswa berakhir di kelas 6 SD. Setelah itu histori tetap tersedia.

**Status proyek** — [Task 01](#task-01) menyediakan autentikasi dan RBAC. Untuk [Task 02 dan upgrade UUID](MASTER_DATA.md), baca langkah backup sebelum menyalakan Compose. Baca [konteks proyek](PROJECT_CONTEXT.md) dan [panduan Codex](AGENTS.md) sebelum mengubah aplikasi. Ikuti keputusan **FINAL** dan konfirmasikan perkara yang masih terbuka.

[Menjalankan di WSL](#lokal) · [Sinkronisasi Git](#git) · [Dev dan production](#vps) · [Pemulihan](#rollback)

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
mkdir -p ~/web
git clone --branch dev https://github.com/ahmadbagwi/algiva_app.git ~/web/algiva_app
```

Jalankan dari root repo. Ekspor ulang UID dan GID di terminal baru bila nilainya berbeda dari default 1000.

```bash
cd ~/web/algiva_app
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

Harapkan HTTP 200, migrasi berstatus Ran dan database `algiva`. Browser memakai alamat localhost. Dari Nuxt di dalam container, alamat Laravel adalah `http://backend:8000`. Compose menyediakan NUXT_PUBLIC_API_BASE dan NUXT_API_BASE. Keduanya sudah dipetakan di [runtimeConfig Nuxt](algiva_app_frontend/nuxt.config.ts) saat klien API dibuat.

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
cd ~/web/algiva_app
git status -sb
git switch dev
git pull --ff-only origin dev
git switch -c feature/NN-nama
# Edit dan uji perubahan
git add -p
# Tambahkan file baru dengan git add diikuti path file yang dipilih
git diff --cached
git commit -m "Jelaskan perubahan dan tujuannya"
git push -u origin feature/NN-nama
```

### Melanjutkan di Codex Web

1. Pilih repo `ahmadbagwi/algiva_app`. Untuk tugas baru gunakan basis `dev`. Untuk melanjutkan pekerjaan lokal pilih cabang yang sudah di-push.
2. Sertakan tujuan, batas perubahan dan kriteria pengujian. Minta Codex membaca AGENTS.md dan PROJECT_CONTEXT.md. Hindari dua sesi mengedit cabang yang sama secara bersamaan.
3. Tinjau diff dan hasil tes. Pastikan hasil Web tersedia di GitHub melalui push atau pull request (PR). Catat nama cabang sumber dan SHA commit terbaru. Cabang sumber PR dapat berbeda dari cabang awal.
4. Untuk menguji sebelum merge, ganti `feature/NN-nama` dengan cabang sumber di origin. Jika cabang lokal belum ada, Git biasanya membuatnya dari remote yang cocok.

```bash
git fetch origin --prune
git switch feature/NN-nama
git pull --ff-only origin feature/NN-nama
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

Tes cepat Laravel menggunakan SQLite sementara. Uji perubahan yang bergantung pada PostgreSQL di database tes terpisah sebelum rilis. Jangan arahkan tes yang mereset skema ke database kerja, dev VPS atau production.

<a id="vps"></a>
## 3. Deploy ke VPS dev dan production

Kedua lingkungan memakai **Docker**, **Nginx Proxy Manager (NPM) di Docker** dan **Cloudflare DNS**. Keputusan ini tercatat di [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md). Dev di VPS digunakan untuk pengujian sebelum promosi ke production. WSL tetap memakai Compose lokal di bagian 1.

**Status kesiapan** — Contoh di bawah adalah panduan penyiapan server. Image rilis Laravel dan Nuxt masih perlu dibuat. Dockerfile lokal menjalankan server pengembangan dan memasang dependensi saat startup. Jangan memublikasikan stack lokal ke internet.

| Contoh | VPS dev | VPS production |
|---|---|---|
| Direktori aplikasi | /srv/algiva/dev | /srv/algiva/prod |
| Domain Nuxt | dev.example.org | app.example.org |
| Domain Laravel | api-dev.example.org | api.example.org |
| Nama proyek Compose | algiva-dev | algiva-prod |
| Data | Sintetis | Data operasional |

Ganti domain contoh dengan domain sekolah. Contoh memakai satu VPS per lingkungan. Bila keduanya berbagi VPS, jalankan satu NPM untuk port 80/443 dan hubungkan NPM ke dua jaringan proxy terpisah. Pertahankan nama proyek, alias, kredensial, APP_KEY, database dan volume terpisah.

### A. Siapkan Nginx Proxy Manager

Pasang Docker Engine dan Compose v2. Batasi SSH ke administrator. Hanya NPM yang memublikasikan port web 80/443. Periksa aturan firewall penyedia VPS dan port yang dipublikasikan Docker.

Di setiap VPS, buat jaringan eksternal sekali dengan `docker network create algiva-edge`. Simpan contoh berikut sebagai `/srv/npm/compose.yaml`. Untuk host bersama, gunakan dua nama jaringan eksternal berbeda dan daftarkan keduanya pada layanan NPM.

```yaml
services:
  proxy:
    image: jc21/nginx-proxy-manager:${NPM_VERSION:?isi versi NPM}
    restart: unless-stopped
    ports:
      - "80:80"
      - "443:443"
      - "127.0.0.1:81:81"
    volumes:
      - data:/data
      - certificates:/etc/letsencrypt
    networks: [edge]
volumes:
  data:
  certificates:
networks:
  edge:
    external: true
    name: algiva-edge
```

Isi `NPM_VERSION` di `/srv/npm/.env` dengan tag stabil yang sudah diperiksa dari [rilis NPM](https://github.com/NginxProxyManager/nginx-proxy-manager/releases). Jalankan di VPS.

```bash
cd /srv/npm
docker compose config -q
docker compose up -d
docker compose ps
```

Dari WSL, buka terowongan SSH dengan `ssh -N -L 8181:127.0.0.1:81 admin@IP_VPS`. Akses http://127.0.0.1:8181 dan amankan akun admin saat instalasi pertama. Jangan buat DNS publik untuk panel admin.

### B. Cloudflare DNS dan TLS

1. Pastikan zona domain aktif di Cloudflare. Buat record A untuk setiap domain pada tabel ke IPv4 VPS terkait. Tambahkan AAAA hanya jika IPv6 berfungsi.
2. Untuk sertifikat origin, di NPM buka **SSL Certificates → Add SSL Certificate → Let's Encrypt**. Pilih domain frontend dan API lingkungan tersebut. Gunakan DNS Challenge dengan penyedia Cloudflare dan token terbatas pada zona terkait dengan izin DNS Edit dan Zone Read. Lindungi token untuk pembaruan otomatis.
3. Jika memakai proxy Cloudflare (awan oranye), gunakan **Full (strict)** setelah sertifikat origin terpasang. Pastikan perubahan tingkat zona sesuai untuk domain lain. Hindari Flexible. Jika memakai DNS only, browser terhubung langsung ke NPM dan memerlukan sertifikat publik yang valid.
4. Batasi akses kedua domain dev, misalnya dengan Cloudflare Access saat mode Proxied dan pembatasan akses langsung ke origin. Untuk DNS only gunakan VPN atau daftar izin IP. Hindari cache respons API, sesi dan data pengguna.

### C. Siapkan stack aplikasi

Bangun dua image dari commit yang sama dan simpan di registry privat. Catat digest keduanya. Image Laravel perlu membawa vendor dari Composer tanpa dependensi dev, driver pdo_pgsql, Artisan dan server **HTTP** produksi pada port 8080 dengan root Laravel public. NPM meneruskan HTTP sehingga socket FastCGI saja tidak cukup. Image Nuxt menjalankan hasil `npm ci && npm run build` dengan `node .output/server/index.mjs` pada 0.0.0.0:3000. Pastikan runtimeConfig Nuxt sudah membaca URL API sebelum menguji integrasi. Jangan salin secret ke image.

Simpan template berikut sebagai `compose.yaml` di direktori aplikasi masing-masing VPS.

```yaml
name: algiva-${TARGET:?dev atau prod}
services:
  postgres:
    image: postgres:17-alpine
    restart: unless-stopped
    env_file: [postgres.env]
    volumes: [db:/var/lib/postgresql/data]
    networks: [private]
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -h 127.0.0.1 -U $$POSTGRES_USER -d $$POSTGRES_DB"]
      interval: 5s
      timeout: 5s
      retries: 20
  backend:
    image: ${BACKEND_IMAGE:?isi image Laravel}
    restart: unless-stopped
    env_file: [backend.env]
    depends_on:
      postgres:
        condition: service_healthy
    volumes: [files:/app/storage/app]
    networks:
      private: {}
      edge:
        aliases: ["algiva-${TARGET}-api"]
  frontend:
    image: ${FRONTEND_IMAGE:?isi image Nuxt}
    restart: unless-stopped
    env_file: [frontend.env]
    networks:
      edge:
        aliases: ["algiva-${TARGET}-web"]
volumes:
  db:
  files:
networks:
  private:
    internal: true
  edge:
    external: true
    name: algiva-edge
```

Siapkan file berikut di samping compose.yaml, di luar Git, dengan izin baca terbatas (chmod 600). Contoh mengasumsikan Laravel terpasang di /app. Pastikan storage dan bootstrap/cache dapat ditulis oleh proses aplikasi.

| File | Isi |
|---|---|
| .env | TARGET=dev atau TARGET=prod, BACKEND_IMAGE dan FRONTEND_IMAGE dengan referensi registry lengkap berformat `image@sha256:digest` |
| postgres.env | POSTGRES_DB, POSTGRES_USER dan POSTGRES_PASSWORD unik untuk inisialisasi. Buat role aplikasi terpisah dengan hak minimum dan hak migrasi pada skema aplikasi. |
| backend.env | APP_ENV=staging untuk VPS dev atau APP_ENV=production untuk prod, APP_DEBUG=false, APP_URL menggunakan HTTPS API, APP_KEY tetap, DB_CONNECTION=pgsql, DB_HOST=postgres, DB_PORT=5432, DB_DATABASE, DB_USERNAME dan DB_PASSWORD milik role aplikasi |
| frontend.env | NODE_ENV=production, HOST=0.0.0.0, PORT=3000, NUXT_PUBLIC_API_BASE dan NUXT_API_BASE mengarah ke URL HTTPS API lingkungan terkait |

Gunakan satu variabel per baris. Buat APP_KEY sekali per instalasi dan cadangkan dengan aman. Atur trusted proxies Laravel sesuai jaringan NPM, CORS untuk origin frontend yang tepat serta cookie aman saat autentikasi tersedia.

### D. Deploy dev dan hubungkan domain

Masuk ke registry dengan akun baca. Dari direktori aplikasi dev jalankan tahap pertama berikut.

```bash
cd /srv/algiva/dev
docker compose config -q
docker compose pull
docker compose up -d --wait postgres
```

Pada instalasi baru, buat role dan izin database sesuai bagian C sebelum migrasi. Untuk database berisi data, lakukan backup terlebih dahulu. Jalankan migrasi sekali per rilis dan hentikan proses bila gagal.

```bash
docker compose run --rm backend php artisan migrate --force &&
docker compose up -d backend frontend
docker compose ps
docker compose logs --tail=80 backend frontend
```

Di NPM buka **Hosts → Proxy Hosts → Add Proxy Host** untuk setiap domain di VPS tersebut. Pilih skema HTTP internal, sertifikat yang cocok di tab SSL dan aktifkan Force SSL. Gunakan alias Docker berikut sebagai Forward Hostname.

| Domain | Forward Hostname | Port |
|---|---|---|
| dev.example.org | algiva-dev-web | 3000 |
| api-dev.example.org | algiva-dev-api | 8080 |
| app.example.org | algiva-prod-web | 3000 |
| api.example.org | algiva-prod-api | 8080 |

Uji dari sesi yang diberi akses. Buka frontend dan endpoint HTTPS `/up` pada domain API. Periksa sertifikat, respons HTTP 200, `docker compose exec backend php artisan migrate:status` dan alur yang berubah. Jika muncul 502, periksa jaringan bersama NPM, alias, port dan log aplikasi. Jika Cloudflare menampilkan 526, periksa validitas sertifikat origin dan kecocokan domain.

### E. Promosi ke production

1. Setelah dev lulus uji, catat SHA Git dan kedua digest image. Simpan referensi rilis production sebelumnya.
2. Masuk ke VPS production dan buka `/srv/algiva/prod`. Periksa TARGET=prod, domain, APP_DEBUG=false, volume dan database tujuan. Ganti hanya referensi image dengan digest yang sudah diuji di dev.
3. Cadangkan data sesuai bagian berikut. Jadwalkan maintenance bila migrasi tidak kompatibel dengan rilis lama.
4. Ulangi perintah bagian D dari direktori production tanpa berpindah ke direktori dev. Gunakan Proxy Hosts production. Verifikasi HTTPS, halaman utama, API, database dan log. Pantau kesalahan 5xx setelah rilis.

<a id="rollback"></a>
### Backup dan rollback

Jalankan dari direktori stack aplikasi yang aktif. Pastikan ruang cukup dan file backup berada di lokasi privat.

```bash
set -e
umask 077
backup="$HOME/$(basename "$PWD")-$(date -u +%Y%m%dT%H%M%SZ).dump"
docker compose exec -T postgres sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc' > "$backup"
docker compose exec -T postgres pg_restore --list < "$backup" >/dev/null
```

Cadangkan juga volume files, konfigurasi, APP_KEY, data NPM dan sertifikat. Simpan salinan terenkripsi di luar VPS. Uji restore berkala ke database terisolasi. Daftar arsip yang terbaca belum membuktikan pemulihan berhasil.

Jika skema kompatibel, pulihkan kedua digest sebelumnya di .env lalu jalankan `docker compose pull backend frontend` dan `docker compose up -d --no-deps backend frontend`. Ulangi pemeriksaan HTTPS. Jika skema tidak kompatibel, hentikan penulisan, periksa hasil migrasi dan uji pemulihan terpisah sebelum mengalihkan trafik. Hindari penghapusan volume dan rollback skema otomatis.

<a id="task-01"></a>
## Task 01 · Pengujian autentikasi dan RBAC di WSL

Gunakan checkout yang berisi Task 01 dan data sintetis. Dari root repo, jalankan Compose dengan nama proyek khusus tes agar volume PostgreSQL terpisah. Pastikan port lokal 3009 dan 8009 tersedia. Startup menjalankan migrasi tambahan secara otomatis. Tunggu backend siap sebelum menjalankan seeder.

```bash
cd ~/web/algiva_app
export COMPOSE_PROJECT_NAME=algiva_auth_test
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose config -q
docker compose up -d --build
docker compose logs --tail=50 backend frontend
curl -fsS http://localhost:8009/up
docker compose exec backend php artisan migrate:status
docker compose exec backend php artisan db:seed
docker compose exec backend php artisan account:bootstrap
```

Masukkan nama, email uji unik dan kata sandi kuat pada prompt tersembunyi. Jangan menaruh kata sandi dalam perintah. Seeder menyiapkan role dan izin saja. Perintah bootstrap hanya untuk Superadmin pertama. Pada database lama, tinjau akun yang ada terlebih dahulu. Migrasi baru memberi status nonaktif secara default. Jika pernah memakai branch referensi, tinjau juga role dan izin lama karena seeder tidak menghapus penugasan.

### Tes otomatis

Gunakan terminal dengan variabel Compose yang sama. Tes Laravel menggunakan database sementara. Jangan arahkan tes ke database kerja.

```bash
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test
docker compose exec frontend npm run build
```

### Uji manual

1. Buka http://localhost:3009/dashboard/users sebagai tamu. Pastikan halaman login muncul. Masuk sebagai Superadmin, lalu buat akun Guru dan tambahkan role Orangtua. Periksa kedua role pada dashboard akun itu di browser terpisah.
2. Buka halaman administrasi sebagai Guru. Harapkan kembali ke dashboard. Periksa API Laravel secara langsung melalui `GET /api/v1/users` dengan header `Accept: application/json`. Tanpa token harus 401. Dengan bearer Guru harus 403. Token didapat dari `POST /api/v1/login` dengan email dan password. Jangan membagikan respons login.
3. Buat izin uji dan role uji, pasangkan lalu lepaskan izin. Periksa daftar permissions pada `GET /api/v1/me`. Pastikan `access.manage` tidak bisa dialihkan. Nonaktifkan Guru, muat ulang dashboard Guru dan coba login. Keduanya harus ditolak. Aktifkan kembali dan pastikan login baru diperlukan.
4. Dari login pilih Lupa kata sandi. Gunakan `FRONTEND_URL=http://localhost:3009` dan mailer lokal di .env backend. Dengan `MAIL_MAILER=log`, buka tautan dari log Laravel lokal secara privat. Pastikan tautan hanya berhasil sekali, token lama ditolak dan kata sandi baru bisa dipakai. Logout lalu buka kembali dashboard. Jangan menyalin log pemulihan ke tiket atau Git.
5. Hentikan stack tes dengan `docker compose down`. Volume tetap disimpan.

Nuxt meneruskan permintaan autentikasi dari `/api` ke `NUXT_API_BASE` melalui server. Laravel memeriksa bearer pada `/api/v1`. Pastikan proxy domain frontend meneruskan `/api` ke Nuxt. Untuk produksi gunakan HTTPS, SMTP privat, FRONTEND_URL sesuai domain, APP_DEBUG=false dan AUTH_TOKEN_MINUTES sesuai kebijakan. Cookie HttpOnly bersifat Secure pada build produksi. Jangan gunakan mailer log untuk akun nyata.
