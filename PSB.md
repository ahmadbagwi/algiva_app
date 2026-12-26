# Task 03 · Panduan PSB

Gunakan data sintetis. Halaman publik berada di `/psb`, pengelolaan dan formulir orang tua di `/dashboard/psb`. PSB memerlukan Laravel, Nuxt server, PostgreSQL dan worker antrean. Tidak ada dependensi baru di Composer atau npm.

## Menyiapkan WSL dan Docker

Pastikan direktori kerja bersih dan port 3009 serta 8009 tersedia. Contoh ini menggunakan nama proyek Compose tersendiri agar data uji terpisah dari volume lama. Berkas .env tetap berada di checkout yang sama. Cadangkan database sebelum mencoba upgrade pada salinan data Task 02. Startup menjalankan migrasi otomatis.

```bash
cd ~/web/algiva_app
git status -sb
git fetch origin
git switch feature/03-psb
git pull --ff-only origin feature/03-psb
export COMPOSE_PROJECT_NAME=algiva_psb_test
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
test -f algiva_app_backend/.env || cp algiva_app_backend/.env.example algiva_app_backend/.env
```

Edit `algiva_app_backend/.env` secara lokal. Ambil Client Key dan Server Key dari **merchant sandbox yang sama**. Jangan menyalin isi kredensial, tautan email atau token ke Git, log dan tiket. Contoh berikut menyisakan nilai privat kosong.

```dotenv
APP_DEBUG=false
FRONTEND_URL=http://localhost:3009
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_SIGNATURE_SECRET_KEY=
PSB_LINK_MINUTES=1440
PSB_SNAP_MINUTES=60
QUEUE_CONNECTION=database
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="Al Giva"
```

Gunakan host SMTP yang dapat dijangkau dari container dan alamat pengirim terverifikasi. Sesuaikan port dan skema dengan penyedia SMTP. Di container, localhost mengarah ke container itu sendiri. Gunakan kotak penampung email uji ketika menguji data sintetis. Mailer log sengaja tidak digunakan untuk notifikasi PSB agar tautan privat tidak masuk log. Pastikan APP_KEY stabil untuk token dan job terenkripsi. FRONTEND_URL harus dapat dibuka penerima email.

```bash
docker compose config -q
docker compose up -d --build
docker compose logs --tail=50 backend frontend
curl -fsS http://localhost:8009/up
docker compose exec backend php artisan migrate:status
docker compose exec backend php artisan permission:show
```

Jika menggunakan volume uji baru, buat akun pertama dan isi tahun ajaran melalui Master Data atau gunakan data sintetis berikut. Lewati bootstrap bila Superadmin sudah ada. Jangan menjalankan demo seeder pada data operasional.

```bash
docker compose exec backend php artisan account:bootstrap
docker compose exec backend php artisan db:seed --class=DemoMasterSeeder
```

Jalankan worker di terminal terpisah dari direktori yang sama. Pertahankan nama proyek di setiap terminal. Setelah konfigurasi berubah, bersihkan cache konfigurasi, restart layanan yang terdampak dan jalankan ulang worker.

```bash
export COMPOSE_PROJECT_NAME=algiva_psb_test
docker compose exec backend php artisan queue:work --tries=3 --backoff=60
```

### Midtrans Snap dan webhook

1. Gunakan [Midtrans Sandbox](https://dashboard.sandbox.midtrans.com/) dan [dokumentasi resmi](https://docs.midtrans.com/). Atur Payment Notification URL ke `https://<host-api-uji>/api/v1/psb/webhook`. Gunakan HTTPS dan sertifikat valid. Untuk WSL, gunakan reverse proxy atau tunnel yang membatasi akses ke POST path webhook Laravel di port 8009. Jangan membuka seluruh stack lokal. URL localhost tidak bisa dihubungi Midtrans.
2. Endpoint webhook berada di Laravel. Jangan mengarahkannya ke perantara Nuxt, route login, atau URL kembali browser. Jika menggunakan aturan firewall, izinkan notifikasi gateway dan jangan letakkan challenge interaktif di depan endpoint ini.
3. Laravel membuat transaksi dengan Basic Auth Server Key melalui `https://app.sandbox.midtrans.com/snap/v1/transactions`. Browser memuat `https://app.sandbox.midtrans.com/snap/snap.js` dengan Client Key. Server memeriksa `https://api.sandbox.midtrans.com/v2/{order_id}/status`. Sesuaikan CSP dan izin keluar jaringan di lingkungan uji.
4. Snap klasik menggunakan SHA-512 dari gabungan order_id, status_code, gross_amount dan Server Key untuk signature_key. Mode default MIDTRANS_SIGNING_MODE=server memakai Server Key. Mode dedicated hanya untuk merchant yang telah mengonfirmasi penggunaan kunci khusus dengan rumus SHA-512 yang sama. Mode ini memerlukan MIDTRANS_SIGNATURE_SECRET_KEY dan tidak mencoba Server Key sebagai cadangan. Get Status merupakan acuan untuk nominal IDR, order, status, dan fraud. Respons capture atau settlement membutuhkan status_code 200 dan fraud accept bila tersedia. Callback browser hanya meminta pemeriksaan ulang.
5. Periksa riwayat di Tagihan. Jika notifikasi terlambat gunakan Rekonsiliasi status. Status 404 dari Get Status belum membuktikan kedaluwarsa. Transaksi demikian tetap menunggu konfirmasi gateway. Jika berlarut-larut, periksa dashboard merchant. Jangan menerbitkan formulir dari redirect atau mengubah database secara manual.

## Pengujian lokal

1. Masuk di http://localhost:3009 sebagai Superadmin. Buka Pendaftaran siswa → Pengaturan PSB. Buat periode aktif yang mencakup waktu uji. Atur jam sesuai WIB. Batas pengiriman dapat diperpanjang tanpa mengubah versi.
2. Pratinjau draf PSB TK dan PSB SD. Tambahkan field pilihan, atur unggahan wajib, ubah urutan lalu terbitkan. Di Formulir dan tarif, pasangkan tiap versi dengan periode, tingkat dan tarif berbeda. Uji penolakan perubahan tiga kunci inti. Draf tidak tampil di katalog sebelum ada penawaran aktif atas versi terbit.
3. Buka http://localhost:3009/psb di jendela privat. Daftar dengan email uji, dua TK dan satu SD. Bandingkan subtotal dan total dengan email. Login harus ditolak sebelum pembayaran. Ubah harga dan terbitkan versi lain. Tagihan lama harus tetap memakai data semula.
4. Buka tautan dari email dan masukkan kata sandi pendaftaran untuk verifikasi pertama. Jalankan Snap sandbox dan selesaikan pembayaran uji. Periksa webhook, email konfirmasi, aktivasi dan tiga formulir independen. Ulangi pengiriman notifikasi dari dashboard merchant jika tersedia. Jumlah formulir tidak bertambah.
5. Dengan akun pending lain, uji pembayaran gagal atau expired yang telah dikonfirmasi gateway. Pilih Beli Ulang Formulir Expired, ubah jenis dan jumlah, lalu konfirmasi tautan email. Sebelum konfirmasi tidak ada tagihan baru. Mengulang konfirmasi tidak membuat tagihan ganda. Periksa histori lama dan tagihan pengganti.
6. Pada akun aktif, pilih Beli formulir tambahan. Coba satu lalu dua unit. Periksa pembelian lama tetap dapat diisi selama tagihan baru pending. Nonaktifkan akun uji lain sebelum notifikasi sukses dan pastikan login tetap ditolak. Untuk akun pending gunakan opsi nonaktifkan di Manajemen User.
7. Simpan draf parsial, unggah, ganti, unduh dan hapus berkas. Coba file dengan MIME salah, terlalu besar atau melebihi jumlah. Gunakan akun kedua untuk membuktikan penolakan akses. Setelah final, perubahan harus ditolak. Uji tenggat lewat dan perpanjangan.
8. Di Calon siswa cari nama, filter status, periksa dokumen, verifikasi dan beri catatan. Putuskan lulus dan tidak lulus pada calon berbeda. Cocokkan master siswa, wali dan riwayat. Penempatan dilakukan dari Riwayat Kelas Task 02. Untuk data lama verifikasi identitas, lalu berikan kode siswa yang cocok.
9. Uji izin Operator dengan penugasan terpisah melalui Manajemen Role. Jangan memberikan akses administratif ke akun orang tua. Tidak ada refund otomatis. Bila ada perubahan eksternal, periksa penanda pemeriksaan di Tagihan.

```bash
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test
docker compose exec frontend npm run build
docker compose exec backend php artisan queue:failed
docker compose down
```

Tes menggunakan HTTP dan notifikasi simulasi. Jangan arahkan PHPUnit ke database persisten. Jangan hapus volume. Worker perlu tetap aktif saat menguji email.

## Skema dan aturan teknis

Semua tabel PSB memakai UUID v7, FK native PostgreSQL dan pembatasan penghapusan induk. Jam tersimpan dalam UTC dan ditampilkan di Asia/Jakarta.

| Entitas | Isi dan hubungan |
|---|---|
| users, people, guardians | active dan awaiting_payment menghasilkan active, pending_payment atau disabled. Nomor HP di users. Satu tautan orang tua ke individu dan profil wali Task 02. |
| psb_periods | Tahun ajaran, jendela buka dan tutup pembelian, batas submit dan status aktif |
| psb_templates, psb_versions | Definisi draf dan snapshot JSON terurut berisi field, pilihan, validasi, status dan aturan dokumen. Nomor versi unik per template. |
| psb_offers | Kombinasi periode, versi dan tingkat unik. Tarif rupiah per unit dan status aktif. |
| psb_purchases, psb_items | Pemilik dan wali asal, periode, kunci idempotensi unik per akun, status order. Satu baris per penawaran dengan nama, versi, harga, jumlah dan subtotal saat checkout. |
| psb_invoices, psb_attempts | Satu tagihan per order. Tiap percobaan memakai UUID sebagai order_id gateway, token terenkripsi, waktu berlaku dan status tersendiri. |
| psb_entries | Kombinasi item dan slot unik, pemilik, versi, jawaban JSON, waktu simpan dan kirim, verifikasi, catatan, seleksi dan student_id nullable |
| psb_documents | Sumber, pendaftaran, field pada versi, pengunggah, nama asli, path privat acak, MIME, ukuran dan waktu. PrivateFiles menangani storage tanpa menu M04. |
| psb_events | Riwayat perubahan tagihan, percobaan, aktivasi, formulir dan seleksi berikut pelaku bila tersedia |
| students, guardianships | Tambahan birth_date dan address nullable. Konversi atomik menjaga siswa manual dan relasi wali. Tidak ada pembuatan akun siswa. |

Checkout bersama menghitung jumlah dari penawaran aktif. Kunci awal tetap per pengguna, kunci beli ulang diturunkan dari order sebelumnya dan pembelian tambahan membawa UUID permintaan. Konfirmasi beli ulang memeriksa ulang periode dan tarif. Tautan terenkripsi mengikat tujuan, email, pengguna, tagihan atau keranjang, dan waktu kedaluwarsa. Tautan lewat fragmen URL lalu dikirim di body POST. Tautan lama tidak dapat memulai pembayaran atas order yang sudah diganti.

Status order open, replaced, fulfilled terpisah dari unpaid, pending, paid, failed, expired, cancelled. Waktu transaksi, masa tautan, tutup pendaftaran dan batas kirim diperlakukan terpisah. Transaksi pending dipakai kembali. Settlement berulang tidak menerbitkan pendaftaran kedua. Sukses terlambat pada percobaan lama, refund eksternal atau status tak dikenal ditandai untuk pemeriksaan. Tidak ada Refund API.

### Otorisasi dan batas penerapan

- Izin awal hanya diberikan ke Superadmin. psb.configure mengatur periode, template dan tarif. psb.review memberi akses administrasi tagihan, verifikasi dan rekonsiliasi. psb.decide dan psb.documents masing-masing memerlukan psb.review untuk seleksi dan membaca dokumen admin. Operator menerima izin setelah penugasan oleh pengelola. Orangtua hanya menggunakan jalur kepemilikan.
- Field inti wajib aktif berupa full_name (text), birth_date (date) dan address (textarea). Prefill tersedia untuk guardian_name, guardian_phone dan guardian_email. Saat lulus, sistem mencari potensi kecocokan dari nama dan tanggal lahir atau tanggal lahir kosong. Kandidat yang meragukan menghentikan konversi sampai kode master dikonfirmasi. Nama sama dan tanggal lahir sama untuk dua orang berbeda masih memerlukan penanganan sekolah. Jangan menggabungkan berdasarkan nama saja.
- Batas teknis awal adalah 30 penawaran per order, 50 unit per penawaran, total maksimum Rp999.999.999, 150 field per versi, maksimum 10 berkas per field dan 10 MiB per berkas. Format JPEG, PNG dan PDF, gambar tanpa PDF. Selaraskan batas PHP dan reverse proxy. Storage menggunakan disk local privat. Siapkan backup volume, retensi dan pemeriksaan malware sesuai kebijakan sekolah sebelum produksi.
- Tarif resmi, daftar dokumen, izin operator per petugas, penanganan salah identitas, koreksi setelah final dan pengesahan keputusan seleksi memerlukan peninjauan pemilik. Tidak ada tes seleksi otomatis, laporan khusus, modul asesmen maupun perluasan M04.

### Diagnosis Snap di WSL

Di algiva_app_backend/.env gunakan MIDTRANS_IS_PRODUCTION=false untuk sandbox dan isi MIDTRANS_SERVER_KEY serta MIDTRANS_CLIENT_KEY dari merchant sandbox yang sama. Setelah perubahan, jalankan dari root proyek dengan nama proyek Compose yang sama dan PostgreSQL yang sudah berjalan.

```sh
docker compose up -d --build --no-deps --force-recreate backend frontend
docker compose exec backend php artisan psb:midtrans-check
```

Tunggu startup backend selesai agar konfigurasi dimuat ulang dan migrasi kolom redirect_url diterapkan. Pemeriksaan lokal hanya memeriksa keberadaan dan awalan key. Jangan membagikan key, token atau tautan transaksi.

Buka tagihan dan pilih Bayar sekarang. Webhook tidak diperlukan untuk menampilkan metode pembayaran. Jika Snap gagal dimuat, gunakan tautan resmi yang dikembalikan Midtrans untuk transaksi yang sama. Sesi lama mungkin belum memiliki tautan. Gunakan Periksa status untuk verifikasi melalui server.

- SERVER_KEY atau ENVIRONMENT menunjukkan masalah konfigurasi Laravel.
- HTTP_401 atau HTTP_403 memerlukan pemeriksaan key, mode dan akses merchant. HTTP_400 menunjukkan data transaksi ditolak.
- DNS, TLS, TIMEOUT atau NETWORK menunjukkan masalah koneksi keluar dari backend. Periksa DNS, waktu sistem, sertifikat CA dan akses HTTPS Docker.
