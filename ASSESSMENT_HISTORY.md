# Task 08 · Riwayat dan rekap asesmen

## Pengujian WSL

Gunakan volume pengembangan Task 07 dengan peserta sintetis. Tidak ada perubahan database, dependency, atau seeder. Perintah berikut memakai nama remote WSL `algiva_app`. Periksa dengan `git remote -v`.

```bash
cd ~/web/algiva_app
git fetch algiva_app
git switch feature/08-assessment-history
git pull --ff-only algiva_app feature/08-assessment-history
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose up -d --build
docker compose exec backend php artisan optimize:clear
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test
docker compose exec frontend npm run build
```

Jika belum ada riwayat, gunakan [penugasan](ASSESSMENT_ASSIGNMENT.md), [penilaian siswa](STUDENT_ASSESSMENT.md) dan [ABS](STAFF_ASSESSMENT.md) untuk membuat data uji. Buka **Riwayat asesmen** di `/dashboard/history`.

1. Sebagai Superadmin, pilih **Siswa**. Uji filter tahun, semester, periode, template, versi, jenjang, tingkat, kelas, nama, penilai dan status. Klik **Terapkan**. Cocokkan ringkasan dengan tugas. Contoh satu tugas final, satu draf dan satu pembatalan menghasilkan tiga penugasan, dua aktif dan progres 50%. Filter pembatalan saja menghasilkan tanda pisah.
2. Klik nama peserta untuk semua periode peserta yang sama berdasarkan UUID. Periksa nama kelas sebelum dan sesudah perpindahan. **Detail** menampilkan kategori dan jawaban final TK atau bintang, label dan narasi SD. Draf ditandai belum resmi. Nilainya tidak ditampilkan di riwayat.
3. Pilih **Pilih untuk dibandingkan** pada satu penilaian final lalu **Bandingkan** di periode lain siswa yang sama. Untuk dua semester dengan versi sama, periksa jawaban per indikator. Ulangi dengan versi berbeda. Setiap indikator akan muncul terpisah dengan keterangan tidak sebanding. Tidak ada pemetaan berdasarkan posisi atau nama.
4. Pilih **SDM ABS** dan **Rekap tahunan**. Filter daftar membatasi tugas yang ditemukan. Detail membuka seluruh tahun peserta tersebut dalam cakupan izin. Uji tahun parsial dan lengkap. Pastikan nilai nol yang sah tampil sebagai 0 dan nilai kosong sebagai tanda pisah. Penilaian Belum Lengkap berlaku untuk tampilan administratif jika salah satu komponen belum final.
5. Ulangi sebagai Guru, SDM dan Manager. Periksa opsi filter, daftar dan URL detail milik akun lain. Untuk Manager, pastikan Self semester yang sama baru terlihat setelah final. Akun yang hanya memiliki role Orangtua tidak mendapat menu atau akses API, termasuk ketika tautan wali dan siswa valid.
6. Uji halaman berikutnya dengan lebih dari 20 tugas atau 8 kelompok periode. Progres menggunakan seluruh baris yang sesuai filter.

## Hak akses

- Superadmin dan Operator dengan kedua izin `assessment.assign` dan `assessment.results` dapat membaca rekap administratif. Tidak ada perubahan pemberian izin.
- Akses penilai membutuhkan `assessment.tasks`, UUID akun pada tugas dan tautan akun ke individu penilai yang masih cocok. Untuk siswa diperlukan role Guru. Untuk ABS berlaku role SDM, Manager atau Guru sesuai penugasan Task 07.
- Riwayat penilai hanya menghitung tugas sendiri. Pada detail ABS, Manager yang ditugaskan juga dapat membaca Self final peserta dengan semester, tahun dan versi sama. Kolom di luar cakupan tidak mengungkap status atau jawaban.
- Relasi wali melalui guardianships dipisahkan dari izin publikasi. Pemeriksaan publikasi keluarga selalu tertutup sampai kebijakan disepakati. Tidak ada endpoint keluarga.

## Data dan API

GET `/api/v1/history/{target}` menerima target student atau staff. Akhiran `/options` menyediakan filter, `/{id}` membuka detail berdasarkan UUID tugas dan `/{id}/{other}` membandingkan dua tugas siswa. Server menerapkan cakupan izin sebelum filter, hitungan, pagination dan pembacaan jawaban. Parameter page dan group_page mengatur dua daftar secara independen.

- Peserta dihitung unik dalam hasil filter termasuk peserta yang hanya memiliki tugas dibatalkan. Jumlah aktif meliputi seluruh tugas selain pembatalan. Progres adalah persentase tugas final dari jumlah aktif dengan satu angka desimal. Lewat tenggat merupakan bagian tugas belum selesai yang melewati ends_at. Status terjadwal dan ditugaskan termasuk belum dimulai.
- Rekap dikelompokkan menurut periode dan versi instrumen. Riwayat memakai snapshot penugasan untuk nama, kelas, tingkat, tahun, semester dan template. Kode peserta dan nama jenjang mengikuti master yang tersedia. Detail membaca versi terkunci, submission dan jawaban asli melalui eager loading. Tidak dibuat salinan atau tabel rekap.
- UUID indikator pada versi yang sama menjadi dasar perbandingan langsung. Belum ada pemetaan kesetaraan semantik antarversi. Versi berbeda tetap dapat ditinjau berdampingan tanpa menyimpulkan arah perkembangan.
- Indeks FK, status dan indeks penilai pada assignment serta indeks unik submission dan jawaban sudah tersedia. Tidak ada indeks baru. Pencarian sebagian nama belum diuji beban skala besar.
