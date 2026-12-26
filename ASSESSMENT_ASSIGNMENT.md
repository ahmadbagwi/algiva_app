# Task 05 · Periode dan penugasan asesmen

## Uji lokal WSL

Task 05 dibuat dari dev di 40ebe39. Gunakan proyek Compose dan volume lokal sebelumnya. Cadangkan data penting sebelum migrasi. Jangan gunakan database operasional untuk pengujian.

```bash
cd ~/web/algiva_app
git fetch origin
git switch feature/05-assessment-assignment
git pull --ff-only origin feature/05-assessment-assignment
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose config -q
docker compose up -d --build
docker compose logs --tail 30 backend frontend
```

Tunggu proses startup backend selesai. Migrasi juga bisa dijalankan eksplisit jika container tidak dibuat ulang.

```bash
docker compose exec backend php artisan migrate
docker compose exec backend php artisan migrate:status
docker compose exec backend php artisan permission:show
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test
docker compose exec frontend npm run build
```

Akses http://localhost:3009/dashboard/assignments dan http://localhost:3009/dashboard/tasks sesuai hak akses. Tabel dan formulir tetap sederhana. Tidak ada tombol pengisian atau finalisasi.

## Persiapan

| Akses | Penerima bawaan migrasi | Batas |
|---|---|---|
| assessment.assign | Superadmin dan Operator | Pengelolaan memerlukan salah satu role ini sekaligus izin tersebut. |
| assessment.tasks | Guru, SDM dan Manager | Hanya penugasan dengan akun penilai dan hubungan individu yang masih cocok. |

Migrasi membuat role SDM dan Manager bila belum ada. Tidak ada pemberian role ke akun secara otomatis. Superadmin dapat mengatur izin di manajemen role. Untuk akun dengan beberapa tanggung jawab, satu izin tugas cukup. Hak lihat tetap dibatasi penugasan eksplisit. Relasi atasan saja tidak memberi akses. Login ulang setelah mengubah hak akses.

1. Pada database lokal kosong gunakan `docker compose exec backend php artisan account:bootstrap` jika belum memiliki Superadmin. Opsional, `docker compose exec backend php artisan db:seed --class=DemoMasterSeeder` menyiapkan tahun ajaran, semester ganjil, kelas SD 1, dua siswa, guru dan manager sintetis. Tambah semester genap pada tahun yang sama untuk uji ABS.
2. Buat akun uji aktif untuk guru dan manager di Manajemen User. Melalui Master Data → Individu, hubungkan akun tersebut masing-masing ke DEMO-1 dan DEMO-2. Guru dapat merangkap SDM. Jangan membuat profil individu kedua. Siswa tidak memerlukan akun.
3. Periksa Master Data → Riwayat kelas, Penugasan guru dan Penugasan manager. Gunakan [panduan builder](ASSESSMENT_BUILDER.md) jika memerlukan draf sumber. Terbitkan versi uji SD 1 dan ABS dalam database uji. Hanya versi terbit dari template aktif yang tersedia. Jangan mengganti versi ABS di tengah siklus yang belum lengkap.

## Skenario verifikasi

1. Buka **Penugasan asesmen → Periode asesmen**. Pilih tahun, semester dan versi SD 1. Masukkan rentang waktu WIB. Uji rentang terbalik, lalu simpan jadwal di luar tanggal semester. Periode tanpa riwayat dapat dihapus. Periode nonaktif tidak menerima tugas baru.
2. Klik **Tugaskan**, pilih kelas, periksa rekomendasi guru lalu centang satu siswa atau gunakan **Pilih semua yang siap**. Konfirmasi pilihan. Jika kelas memiliki beberapa guru yang memenuhi syarat, pilih salah satu. Ulangi penugasan yang sama dan periksa jumlah tugas tetap. Satu duplikat menggagalkan seluruh kelompok.
3. Cari berdasarkan nama peserta atau penilai. Filter menurut tahun, semester, periode, jenis asesmen, template, jenjang, kelas, jenis penilai dan status. Daftar menampilkan 15 baris per halaman. Buka detail, ganti guru kelas, ubah jadwal dalam batas periode atau batalkan tugas dengan catatan. Periksa riwayat. Tugas dibatalkan tetap terlihat dan dapat digantikan dengan penugasan baru.
4. Buat periode ABS dengan nomor semester 1. Pilih SDM, centang Self dan pilih Manager. Ulangi pada semester 2 dengan versi yang sama. Periksa empat baris untuk peserta tersebut. Coba versi berbeda atau nomor semester tidak konsisten. Backend harus menolak.
5. Jika SDM belum memiliki akun, pilih hanya Manager. Jika manager belum siap, Self tetap dapat ditugaskan kepada SDM dengan akses. Hubungkan akun atau perbaiki relasi di Master Data, lalu buat hanya komponen yang masih kurang. Untuk penggantian manager, sesuaikan riwayat manager lebih dulu, kemudian pilih penilai baru pada detail tugas.
6. Login sebagai guru. **Tugas asesmen saya** dapat memuat tugas siswa dan Self bersamaan. Login sebagai manager lalu periksa hanya tugas yang ditunjuk. Akun lain dengan izin tugas menerima 404 saat membuka UUID tugas yang tidak ditujukan kepadanya. Orangtua tanpa izin tidak mendapat akses.
7. Terbitkan versi baru setelah uji satu siklus selesai. Penugasan lama mempertahankan versi asal. Perubahan data kelas atau manager tidak mengalihkan penugasan. Jika akun individu dilepas, akses akun lama berhenti. Pengelola dapat memperbarui akun penilai secara eksplisit sebelum tugas dipakai.

## Struktur dan perilaku

Semua PK adalah UUID v7 Laravel. PostgreSQL memakai kolom UUID native dan FK yang menolak penghapusan referensi terpakai.

| Tabel | Isi dan relasi |
|---|---|
| assessment_periods | Nama, FK academic_years, semesters dan assessment_versions, slot ABS 1 atau 2, waktu mulai dan selesai serta flag aktif. Versi menentukan template. |
| assessment_assignments | FK periode, tahun, semester, template dan versi. Untuk siswa ada student_id, classroom_id, grade_id dan stage_id. Untuk SDM ada employee_id. Penilai memakai rater_id ke employees dan rater_user_id ke users. creator_id dan created_at mencatat pembuat dan waktu. Nama peserta, nama penilai dan snapshot JSONB menyimpan konteks awal. |
| assessment_assignment_histories | FK tugas dan akun pelaksana, aksi, waktu, alasan dan keadaan sebelum serta sesudah dalam JSONB. Aksi meliputi created, reassign, schedule, period_schedule dan cancel. |

- Jadwal dikirim dengan offset, disimpan sebagai waktu UTC dan ditampilkan dalam WIB. Nomor semester ABS dipilih eksplisit karena nama semester master tidak baku. Slot dan semester harus berpasangan konsisten dalam tahun yang sama.
- Kelayakan siswa atau manager memakai irisan tanggal riwayat dengan semester akademik. Guru harus terdaftar untuk kelas tersebut. Periode pelaksanaan boleh berbeda dari tanggal akademik. Saat dua riwayat manager beririsan dengan semester yang sama, pengelola memilih penanggung jawab.
- Penugasan berjalan dalam transaksi dengan penguncian baris. Indeks unik parsial melindungi kombinasi siswa–template–semester dan SDM–semester–jenis penilai selama tugas tidak dibatalkan. Kunci peserta SDM menjaga konsistensi satu versi dan skala bagi peserta dalam satu tahun. Versi arsip tetap terbaca dan tidak bisa dipakai membuat tugas baru.
- Status scheduled dan assigned untuk tugas yang belum dipakai ditentukan saat membaca dan memfilter berdasarkan waktu mulai. Tidak perlu cron. Lewat tenggat tidak menandai tugas selesai. In progress dan completed dicadangkan. Perubahan jadwal, penilai dan pembatalan hanya untuk tugas yang belum dipakai. Jadwal baru pada periode mengganti jadwal semua tugas yang belum dipakai, termasuk jadwal khusus setelah konfirmasi di UI. Nama periode aktif ditampilkan bersama konteks akademik historis. Setelah ada riwayat, versi dan identitas akademik periode terkunci.
- API Laravel memakai awalan `/api/v1/assignments`. GET dan POST pada awalan untuk daftar dan penugasan massal. GET dan PUT /{assignment} untuk detail serta aksi. /periods menangani daftar dan pembuatan, /periods/{period} pembaruan dan penghapusan, /periods/{period}/candidates daftar peserta serta penilai. GET /mine dan /mine/{assignment} hanya untuk pemilik tugas. Nuxt memakai proxy sesi yang sama dengan Task 01.
- Task berikutnya dapat menghubungkan submission ke UUID penugasan dan jawaban ke indikator versi tetap. Hasil agregasi terpisah. Task 05 belum membuat tabel submission, jawaban, nilai atau hasil.
