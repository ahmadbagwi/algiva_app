# Task 02 · Master data dan UUID

**Sebelum startup Docker**, pilih volume uji yang terpisah atau cadangkan database Task 01. Startup menjalankan migrasi secara otomatis. Konversi BIGINT menjadi UUID bersifat satu arah. Kembali ke kode lama saja tidak mengembalikan skema.

## Pengujian WSL dengan data contoh

Jalankan dari clone yang bersih. Gunakan nama proyek Compose baru untuk mendapatkan volume PostgreSQL uji terpisah. Pastikan port 3009 dan 8009 bebas. Bind mount kode dan .env backend tetap menggunakan direktori lokal yang sama. Gunakan checkout terpisah bila stack lain masih berjalan.

```bash
cd ~/web/algiva_app
git status -sb
git fetch origin
git switch feature/02-master-data
git pull --ff-only origin feature/02-master-data
export COMPOSE_PROJECT_NAME=algiva_master_test
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose config -q
docker compose up -d --build
docker compose logs --tail=50 backend frontend
```

Tunggu backend siap. Jalankan di terminal yang sama.

```bash
curl -fsS http://localhost:8009/up
docker compose exec backend php artisan migrate:status
docker compose exec backend php artisan account:bootstrap
docker compose exec backend php artisan db:seed --class=DemoMasterSeeder
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test
docker compose exec frontend npm run build
```

Bootstrap hanya untuk instalasi tanpa Superadmin. Migrasi menginisialisasi empat role dasar, izin administrasi, izin master dan jenjang TK serta SD dengan TK A, TK B dan SD 1–6. Hindari menjalankan ulang MasterSeeder setelah mengubah permission karena seeder memberikan kembali izin awal. DemoMasterSeeder khusus local/testing, tidak membuat akun dan menggunakan kode DEMO. Gunakan hanya pada volume uji. Hentikan dengan `docker compose down` tanpa menghapus volume.

### Uji manual di http://localhost:3009

1. Masuk sebagai Superadmin. Periksa menu Akun dan Master data. Simpan identitas sekolah. Pembuatan identitas kedua harus ditolak.
2. Buat tahun ajaran, semester dan dua kelas pada tingkat yang sama. Uji akhir sebelum awal, semester di luar tahun dan nama kelas duplikat pada tingkat dan tahun yang sama.
3. Buat Individu tanpa akun. Pilih individu tersebut di Siswa dan masukkan kode siswa. Pastikan jumlah akun tidak bertambah. Pilih siswa dan kelas di Riwayat kelas. Akhiri penempatan pertama lalu buat penempatan kedua mulai hari berikutnya. Filter dengan siswa untuk memeriksa kedua catatan. Coba tanggal yang bertumpang tindih dan penghapusan kelas lama, keduanya harus ditolak.
4. Pilih individu yang sama sebagai wali dan SDM. Hubungkan ke dua siswa melalui Relasi wali dan tambahkan wali kedua pada salah satu siswa. Tandai SDM sebagai guru, tugaskan ke dua kelas, lalu pilih SDM lain sebagai manager. Uji penolakan guru non-SDM pengajar dan manager diri sendiri.
5. Dari Manajemen User, gunakan akun yang sudah ada atau buat akun bila belum tersedia. Tetapkan role Guru dan Orangtua sesuai kebutuhan. Edit Individu dan pilih satu akun. Coba tautkan akun itu ke individu lain, lalu nonaktifkan akun. Pastikan penautan ganda ditolak dan data individu serta riwayat tetap ada.
6. Uji Operator dan akun Guru tanpa hak master. Operator dapat mengelola periode dan profil tanpa menghubungkan akun. Guru tidak melihat menu master dan permintaan langsung ke API ditolak. Cabut master.manage dari Operator pada volume uji, muat ulang dan periksa penolakan. Pulihkan izin setelah pengujian.
7. Coba pencarian dan filter, arsipkan penugasan uji, periksa Lihat arsip dan buat ulang pasangan aktif. Pastikan login, logout dan pengelolaan akun Task 01 tetap bekerja.

## Upgrade database Task 01

Lakukan pada salinan database terlebih dahulu. Sebelum berpindah branch, gunakan konfigurasi Compose lama, pastikan volume dan database benar, hentikan penulisan aplikasi, lalu simpan backup di lokasi privat di luar Git.

```bash
docker compose ps
umask 077
backup="$HOME/algiva-before-uuid-$(date +%Y%m%d-%H%M%S).dump"
docker compose exec -T postgres pg_dump -U algiva -d algiva -Fc > "$backup" &&
docker compose exec -T postgres pg_restore --list < "$backup" >/dev/null
```

Verifikasi pemulihan backup ke database terisolasi. Untuk upgrade, gunakan branch fitur dan nama proyek Compose yang memang menunjuk ke salinan uji. Jangan gunakan DemoMasterSeeder pada data operasional. Setelah startup periksa migrate:status, akun, role, permission dan token. Jangan menjalankan bootstrap jika Superadmin sudah ada. Jika migrasi gagal, hentikan rollout dan tinjau referensi yang bermasalah. Untuk kembali ke versi lama, gunakan backup terverifikasi di lingkungan terpisah bersama versi kode lama.

### Audit kunci

- Instalasi baru menggunakan `uuid('id')->primary()` dan `foreignUuid` atau `uuidMorphs`. Laravel 13 HasUuids menghasilkan UUID v7. PostgreSQL memakai uuid native, Nuxt menerima string. Aturan berlaku juga pada entitas PSB dan asesmen yang akan datang.
- Pada database PostgreSQL lama, migrasi 000001 mengunci lima tabel selama transaksi, membuat pemetaan sementara BIGINT ke UUID v7 dan mengonversi users.id, sessions.user_id, personal_access_tokens.tokenable_id, model_has_roles.model_id dan model_has_permissions.model_id. Jika ada referensi tanpa pengguna atau tipe polimorfik asing, transaksi dibatalkan. Pemetaan sementara berakhir saat commit. ID numerik dalam log lama tidak ditulis ulang.
- ID internal role, permission, token, job dan pivot role_has_permissions tetap mengikuti paket. Reset password memakai email, cache dan sesi mempertahankan PK bawaan. UUID tidak memberi akses. API tetap memeriksa Sanctum, akun aktif dan policy. SQLite hanya dipakai untuk tes instalasi baru.

## Struktur dan relasi

Semua tabel berikut memiliki PK UUID v7 dan timestamps. FK diindeks dan memakai RESTRICT saat menghapus induk.

| Tabel | Kolom dan hubungan utama |
|---|---|
| schools | name, address, phone, singleton unik. API hanya menerima satu sekolah. |
| academic_years | name unik, starts_on dan ends_on |
| semesters | year_id ke academic_years, name unik per tahun, tanggal dalam tahun terkait |
| stages | name unik |
| grades | stage_id ke stages, name unik per jenjang |
| classrooms | year_id, grade_id, name unik per kombinasi tahun dan tingkat |
| people | code unik, name, user_id unik dan nullable ke users |
| students | person_id unik ke people dan code siswa unik |
| guardians | person_id unik ke people |
| employees | person_id unik ke people, code SDM unik, is_teacher |
| guardianships | pasangan student_id dan guardian_id unik, relationship. Relasi banyak ke banyak. |
| teachings | teacher_id ke employees dan classroom_id ke classrooms, pasangan aktif unik |
| placements | student_id, classroom_id, starts_on, ends_on. Satu awal aktif per siswa dan tanggal. |
| supervisions | employee_id dan manager_id ke employees, starts_on dan ends_on. Satu awal aktif per SDM dan tanggal. |

Penugasan guru, penempatan dan manager menggunakan deleted_at dan indeks unik parsial. Arsip dapat dibaca kembali. Untuk perpindahan, tutup periode lalu buat baris baru. Relasi lama tetap tersedia. Profil tidak bisa dialihkan ke individu lain. Penautan akun tidak menciptakan akun, mengubah role atau memberikan akses siswa otomatis.

## API dan keputusan sementara

Laravel menyediakan GET daftar dan detail, POST, PUT dan DELETE di `/api/v1/master/{resource}/{uuid?}`. Nama resource sesuai tabel dengan tanda hubung menggantikan garis bawah. Daftar memakai page (15 data), q, parameter FK relevan, is_teacher untuk SDM dan archived=1 untuk penugasan. Nuxt menggunakan perantara server Task 01. Sumber daya dan field dibatasi Catalog. MasterRules memvalidasi relasi dan MasterPolicy memeriksa akses.

- Izin awal master.manage diberikan ke Superadmin dan Operator. Identitas sekolah khusus Superadmin. Penautan akun memerlukan hak administrasi Task 01. Guru dan Orangtua tanpa role pengelola tidak memperoleh akses CRUD.
- Q2 masih terbuka. Kode unik internal yang dimasukkan pengelola menjadi pembeda sementara. Kesamaan nama tidak memicu penggabungan. Kunci pencocokan PSB dan proses kasus ambigu belum diputuskan.
- Tanggal awal dan akhir inklusif. Penempatan tanpa akhir memakai akhir tahun ajaran. Satu siswa tidak ditempatkan pada dua kelas bersamaan, satu SDM tidak memiliki dua manager bersamaan. Ini batas operasional sementara. Kebijakan tumpang tindih antarsemester dan antartahun belum ditetapkan.
- Lingkup mengikuti instruksi Task 02 terbaru. Divisi, akses wali ke data anak, konversi PSB, asesmen dan laporan belum dikerjakan.
