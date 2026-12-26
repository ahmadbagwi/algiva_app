# Staging PSB di VPS LEMP

Workflow [staging.yml](.github/workflows/staging.yml) aktif setelah masuk ke dev. Setiap push ke dev memicu deploy. Push berdekatan mengutamakan revisi terbaru. Job mengambil dev lewat SSH GitHub dari VPS, mencocokkan SHA lalu mengekstrak arsip Git bersih. Repo lokal WSL dan konfigurasi Compose lokal tetap terpisah.

## 1. Siapkan VPS sekali

Arahkan DNS A app-dev.sekolahalam-algiva.sch.id ke IP VPS. Gunakan AAAA hanya bila IPv6 berfungsi dan Nginx juga mendengarkan pada IPv6. Buka HTTP/HTTPS dan pastikan SSH dapat dijangkau runner GitHub. Gunakan user deploy khusus dengan akses Docker (setara hak root), Compose v2 modern, Bash, curl, git, tar dan flock. Lindungi branch dev dan batasi GitHub Environment staging ke branch dev karena kode di branch itu berjalan di VPS. Pastikan 3009 dan 8009 kosong di loopback.

Jalankan sebagai user deploy yang SSH key publiknya telah terdaftar di GitHub. Verifikasi fingerprint GitHub sebelum menerima host baru. Jika memungkinkan gunakan deploy key read-only khusus repo.

```bash
umask 077
mkdir -p ~/algiva-staging
cd ~/algiva-staging
git clone --no-checkout git@github.com:ahmadbagwi/algiva_app.git repo
git -C repo show origin/feature/03-psb:deploy/staging.env.example > staging.env
chmod 600 staging.env
nano staging.env
```

Setelah merge, gunakan origin/dev untuk mengambil contoh. Jangan menimpa staging.env yang sudah diisi. Buat APP_KEY dengan `printf 'base64:' && openssl rand -base64 32` dan POSTGRES_PASSWORD dengan `openssl rand -hex 32`. Simpan hasilnya di staging.env dan cadangkan dengan aman. APP_KEY diperlukan untuk dekripsi transaksi dan antrean. Password PostgreSQL digunakan saat inisialisasi pertama. Isi SMTP dan kedua key Midtrans sandbox dari merchant yang sama. Pakai tanda petik tunggal untuk nilai dengan karakter khusus seperti dolar. Jangan kirim file ini ke GitHub.

## 2. Pasang Nginx dan HTTPS sebelum push pertama

Gunakan konfigurasi baru ini jika belum ada virtual host domain tersebut. Jika sudah ada, gabungkan blok location dan header di [contoh Nginx](deploy/nginx.conf) dengan konfigurasi aktif. Sesuaikan sertifikat sesuai instalasi VPS. Contoh untuk Certbot dengan plugin nginx di Debian/Ubuntu.

```bash
cd ~/algiva-staging
git -C repo show origin/feature/03-psb:deploy/nginx.conf > algiva-staging.conf
sudo install -m 644 algiva-staging.conf /etc/nginx/sites-available/algiva-staging
sudo ln -s /etc/nginx/sites-available/algiva-staging /etc/nginx/sites-enabled/algiva-staging
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx --redirect -d app-dev.sekolahalam-algiva.sch.id
```

Sebelum container berjalan, respons 502 dari upstream wajar. Nginx mengarahkan hanya POST webhook langsung ke Laravel. Permintaan lain termasuk /api/login melalui Nuxt. Jangan memasang login tambahan atau challenge pada webhook.

## 3. Akses Actions ke VPS

Di komputer tepercaya buat key khusus dengan `ssh-keygen -t ed25519 -f ~/.ssh/algiva_staging_actions -N ''`. Tambahkan isi file .pub ke ~/.ssh/authorized_keys user deploy di VPS dengan awalan `restrict `. Simpan private key ini hanya di penyimpanan rahasia yang aman. Key untuk VPS mengambil repo GitHub tetap di VPS.

Di GitHub → Settings → Environments → staging, buat **Environment secrets** berikut.

| Secret | Nilai |
| --- | --- |
| STAGING_HOST | IP atau hostname SSH langsung tanpa skema |
| STAGING_USER | Nama user deploy |
| STAGING_PORT | Opsional, default 22 |
| STAGING_SSH_KEY | Isi lengkap private key Actions termasuk baris BEGIN dan END |
| STAGING_KNOWN_HOSTS | Baris OpenSSH dari host key VPS yang diverifikasi |

Di konsol tepercaya VPS jalankan perintah berikut dengan HOST sama persis seperti STAGING_HOST. Untuk port khusus gunakan bentuk [HOST]:PORT di kolom pertama.

```bash
awk '{print "HOST", $1, $2}' /etc/ssh/ssh_host_ed25519_key.pub
```

## 4. Deploy dan verifikasi

Merge feature/03-psb ke dev setelah konfigurasi siap. Pantau Actions → Deploy staging. Build berlangsung di VPS. Volume database dan dokumen tetap digunakan antarversi. Cadangkan kedua volume dan staging.env sebelum migrasi. Workflow menjalankan migrate --force tanpa reset, memperbarui service dan memeriksa HTTPS /psb serta respons validasi 422 untuk webhook kosong. Pemeriksaan yang gagal setelah container diganti tidak otomatis membatalkan deployment.

```bash
cd ~/algiva-staging
export REVISION="$(basename "$(readlink -f current)")"
stage() { docker compose --env-file "$HOME/algiva-staging/staging.env" -f "$HOME/algiva-staging/current/deploy/compose.yml" "$@"; }
stage ps
stage exec backend php artisan psb:midtrans-check
stage exec backend php artisan account:bootstrap
```

Jalankan bootstrap hanya sekali bila belum ada Superadmin. Definisikan ulang REVISION setiap selesai deploy. Bila gagal, lihat log Actions dan `stage logs --tail 60 backend worker frontend` secara privat. Untuk mencoba ulang gunakan Re-run jobs pada commit dev terbaru. Untuk mundur, periksa kompatibilitas skema dan push revert kode yang sudah ditinjau ke dev. Jangan menghapus volume. Pantau ruang disk untuk direktori releases, image lama dan cache build.

## 5. Uji notifikasi asli

Di Midtrans Sandbox atur Payment Notification URL ke

```text
https://app-dev.sekolahalam-algiva.sch.id/api/v1/psb/webhook
```

Ikuti [PSB.md](PSB.md) untuk menyiapkan periode, penawaran dan registrasi sintetis. Gunakan email uji yang dapat menerima SMTP. Pilih metode pembayaran sandbox, tutup halaman aplikasi sebelum simulasi pembayaran virtual account agar pengecekan status dari browser tidak mengaburkan hasil. Selesaikan lewat simulator Midtrans. Pastikan riwayat notifikasi di Midtrans dan access log Nginx menunjukkan POST dengan HTTP 200. Cek tagihan lunas, aktivasi akun, email dan jumlah formulir. Kirim ulang notifikasi yang sama dan pastikan tidak ada duplikasi. Periksa `stage exec backend php artisan queue:failed` jika email belum tiba. Jangan membagikan log mentah, token, key atau identitas pendaftar.

Untuk diagnosis, cocokkan waktu dan Order ID di Midtrans dengan log backend `stage logs --since 15m backend | grep -F psb.webhook.processed` dan status POST di access log Nginx. Entri aplikasi menandakan webhook selesai diproses, termasuk notifikasi pending atau duplikat. Status lunas juga bisa berasal dari pemeriksaan status Snap. Bila tidak ada POST di origin, periksa URL tujuan, log virtual host yang aktif dan Cloudflare Security Events. Jangan bagikan payload atau signature.

### Kontak pembeli dan diagnosis 403

Transaksi Snap baru menyertakan nama akun pembeli (hingga 50 karakter), email dan nomor telepon bila tersedia. Sesi lama tidak diperbarui. Jangan mengirim alamat siswa sebagai alamat tagihan.

Cek log backend untuk psb.webhook.signature_mismatch dan cocokkan Order ID dengan Midtrans. Periksa merchant, lingkungan sandbox dan pengaturan tanda tangan notifikasi di dashboard. Pertahankan MIDTRANS_SIGNING_MODE=server untuk Snap klasik. Hanya jika merchant mengonfirmasi rumus SHA-512 yang sama dengan kunci penandatanganan terpisah, isi MIDTRANS_SIGNATURE_SECRET_KEY dan pilih MIDTRANS_SIGNING_MODE=dedicated dalam staging.env lalu deploy ulang. Jangan gunakan Client Key atau secret SNAP BI. Mode khusus belum diverifikasi dengan merchant nyata. Jangan membagikan kredensial atau request body.
