# Task 09A · Fondasi kalkulasi ABS

## Uji di WSL

Gunakan volume lokal pengembangan Task 08 dan data sintetis. Contoh ini memakai remote WSL `algiva_app`. Pastikan koneksi database mengarah ke lingkungan lokal dan cadangkan data penting sebelum migrasi.

```bash
cd ~/web/algiva_app
git fetch algiva_app
git switch feature/09a-calculation-engine
git pull --ff-only algiva_app feature/09a-calculation-engine
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose up -d --build
docker compose exec backend php artisan migrate
docker compose exec backend php artisan optimize:clear
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test
docker compose exec frontend npm run build
```

1. Gunakan [empat penugasan ABS](STAFF_ASSESSMENT.md) pada tahun dan versi sama. Pilih satu indikator numerik untuk uji. Gunakan skala uji yang mengizinkan nilai contoh.
2. Isi semester 1 Self dan Manager dengan 1 dan 2. Isi semester 2 Self dan Manager dengan 3 dan 4. Sisakan komponen terakhir dalam draf. Sebagai Superadmin buka **Riwayat asesmen → SDM ABS → Rekap tahunan**. Nilai draf tersembunyi dan skor indikator bertanda **Penilaian Belum Lengkap**.
3. Finalkan komponen terakhir lalu buka kembali rekap. Periksa empat nilai asli dan skor 2,5. Buka juga **Penugasan asesmen → Monitoring ABS → Final · Lihat hasil**. Indikator opsional yang kosong pada salah satu formulir tetap belum lengkap walau empat tugas sudah selesai.
4. Periksa akun SDM yang hanya melihat Self. Skor gabungan tidak tersedia. Pada riwayat TK dan SD tidak ada kolom skor.
5. Untuk memproses data lama sekaligus, jalankan perintah berikut dua kali tanpa mengubah sumber. Proses kedua seharusnya melaporkan nol siklus baru. Untuk membatasi proses tambahkan opsi `--year=UUID_TAHUN_AJARAN` dengan UUID sebenarnya.

```bash
docker compose exec backend php artisan assessment:calculate-abs
```

## Aturan yang aktif

`abs-indicator-v1` menghitung (Self 1 + Manager 1 + Self 2 + Manager 2) / 4 per UUID indikator numerik aktif. Keempat bobot masing-masing 25%. Versi instrumen harus terbit atau sudah diarsipkan. Setiap komponen harus berasal dari submission final pada tugas selesai untuk peserta dan tahun yang sama. Self dan Manager satu semester harus merujuk semester yang sama. Dua semester harus berbeda.

Assessment Builder sudah menyimpan metode, komponen, bobot, skala dan daftar cakupan di `assessment_versions.rules`. Kalkulator memakai versi pada tugas dan memeriksa batas bawah, batas atas, langkah serta presisi skala tersebut. Daftar means lama memuat indicator, core_value dan overall. Daftar itu tidak mengaktifkan perhitungan tambahan. Hanya indikator yang memiliki empat nilai sah yang mendapatkan skor. Tidak ada substitusi nol, pengubahan bobot atau pembulatan tampilan. Nilai nol yang sah tetap disertakan.

## Implementasi dan histori

- `App/Assessment/Calculation` terpisah dari finalisasi. Pembacaan rekap dan detail ABS menggunakan API riwayat yang sama. Sesudah pembatasan akses, server menghitung dan menyimpan hasil jika empat komponen tersedia. Membuka halaman bisa menambah baris hasil turunan. Menyimpan jawaban tidak menjalankan kalkulator.
- `assessment_calculations` menyimpan UUID v7, FK SDM, tahun dan versi instrumen, rule_version, snapshot aturan, UUID dan revisi submission sumber, waktu kalkulasi dan skor desimal berbentuk string menurut UUID indikator. Satu baris memuat semua skor indikator yang dapat dihitung pada siklus itu. Tidak ada baris jika tidak ada satu pun skor yang sah.
- Kunci unik mencakup SDM, tahun, versi instrumen, versi aturan dan sidik masukan. Pengulangan dengan sumber sama memakai hasil serta waktu semula. Perubahan algoritme mewajibkan versi aturan baru. Hasil lama tetap tersimpan. Endpoint menampilkan versi aturan aktif dan tidak menyediakan editor histori.
- Enum Mean membatasi operasi pada rata-rata aritmetika dan berbobot. Operasi memakai Brick Math dari dependency Laravel yang sudah terpasang. Presisi dan mode pembulatan tersedia untuk pemakaian teknis. Dalam 09A pembagian desimal eksak memakai rata-rata aritmetika. CalculationScope menyiapkan nama cakupan kategori dan keseluruhan tanpa metode agregasi operasional. Tidak ada formula bebas.
- Metodologi tambahan, laporan dan analisis kelas 6 mengikuti [roadmap](DEVELOPMENT_ROADMAP.md). Tidak ada perubahan penugasan siswa atau penghapusan template.
