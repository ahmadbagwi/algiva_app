# Task 07 · Penilaian SDM ABS

## Menjalankan di WSL

Gunakan proyek Compose dan volume pengembangan yang sudah diuji pada Task 06. Contoh memakai nama remote WSL `algiva_app`. Cek dengan `git remote -v`.

```bash
cd ~/web/algiva_app
git fetch algiva_app
git switch feature/07-staff-assessment
git pull --ff-only algiva_app feature/07-staff-assessment
export LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)"
docker compose up -d --build
docker compose exec backend php artisan migrate:status
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= backend php artisan test
docker compose exec frontend npm run build
```

Tidak ada migrasi, dependensi atau seeder baru. Gunakan data sintetis. Jika belum ada data, ikuti [persiapan penugasan](ASSESSMENT_ASSIGNMENT.md) untuk master, akun dan template.

## Skenario uji

1. Siapkan dua semester dalam satu tahun ajaran, dua SDM dengan akun aktif terhubung, dan relasi manager yang mencakup kedua semester. Gunakan role SDM dan Manager dengan izin `assessment.tasks`. Sediakan akun Manager kedua untuk uji penolakan.
2. Di `/dashboard/assessments`, tinjau draf SDM ABS. Referensi lama berisi 19 indikator yang terbaca dari foto dan semua bersifat opsional. Periksa kelengkapan Visionary. Centang **Wajib** pada indikator yang diwajibkan sekolah. Untuk uji gunakan minimal dua indikator wajib. Atur minimum, maksimum, langkah dan presisi, lalu terbitkan. Contoh uji memakai 0 hingga 4,5 dengan langkah 0,5 dan presisi 1. Jika perlu mengubah versi terbit, buat versi baru sebelum penugasan tahun uji.
3. Buka `/dashboard/assignments` sebagai Superadmin. Buat periode aktif ABS semester 1 dan 2 memakai versi yang sama. Pastikan waktu sekarang masuk jadwal pengujian WIB. Pada **Buat penugasan**, pilih periode, satu atau beberapa SDM, centang Self dan pilih manager. Ulangi untuk semester berikutnya. Ulangi penugasan yang sama untuk memastikan duplikasi ditolak.
4. Sebagai SDM buka `/dashboard/tasks` dan pilih **Mulai Penilaian**. Isi satu nilai, simpan draf, muat ulang dan lanjutkan. Uji angka di luar rentang, langkah salah dan finalisasi saat indikator wajib kosong. Nilai nol sah bila sesuai skala. Kosong tetap kosong.
5. Sebagai Manager buka tugas semester yang sama. Pastikan draf Self tersembunyi. Simpan draf Manager. Finalkan Self menggunakan akun SDM, lalu buka ulang tugas Manager. Periksa nilai Self per indikator dan draf Manager sebelumnya. Tugas semester lain tidak menampilkan Self semester pertama. Manager lain tidak dapat membuka tugas menggunakan UUID tersebut.
6. Finalkan Manager. Periksa bahwa kedua hasil terkunci dan berbeda. Di **Monitoring ABS** pada halaman penugasan, pilih tahun dan buka hasil final masing-masing. Periksa label **Penilaian Belum Lengkap** setelah dua dan tiga finalisasi. Sesudah empat tugas final, status menjadi **Lengkap**.

## Akses dan penyimpanan

- Penugasan memakai `assessment.assign`. Monitoring dan detail administratif membutuhkan Superadmin atau Operator dengan `assessment.assign` serta `assessment.results`. Secara bawaan hanya Superadmin memiliki izin hasil. Admin melihat status draf dan membaca nilai setelah finalisasi.
- Akun SDM, Guru atau Manager dengan izin tugas hanya membuka tugas yang cocok dengan akun penilai dan tautan individu saat ini. Self mewajibkan penilai sama dengan peserta. Untuk Manager, admin memilih atasan dari relasi master yang berlaku pada semester itu. Penugasan eksplisit menentukan akses. Manager dapat mengisi sebelum Self selesai.
- GET dan PUT `/api/v1/staff-assessments/{id}` menggunakan UUID penugasan. Format penyimpanan mengikuti [submission siswa](STUDENT_ASSESSMENT.md). Backend menyaring referensi Self berdasarkan peserta, tahun, semester, versi dan finalisasi. Nilai referensi tidak menjadi jawaban Manager.
- GET `/api/v1/staff-assessments/monitor?year_id=UUID` menampilkan 20 SDM per halaman termasuk yang belum ditugaskan. Tugas batal tidak dihitung. GET `/api/v1/staff-assessments/{id}/result` memberi detail final.
- `assessment_assignments` menyimpan employee_id, year_id, semester_id, kind, rater_id, rater_user_id dan version_id. Indeks unik parsial menjaga satu tugas aktif per peserta, semester dan jenis penilai. Transaksi penugasan mengunci SDM agar versi tahunan tetap sama. Nomor semester berasal dari snapshot periode.
- `assessment_submissions` menyimpan satu submission per tugas dengan revisi, akun penilai dan waktu final. `assessment_answers` menyimpan nilai asli numeric_value per submission dan indikator. Validasi mengikuti rules.scale versi. Finalisasi mengikuti penanda wajib dan aturan bersama minimal satu jawaban. Keempat bobot 25% tersimpan di versi. Kalkulasi menyusul pada Task 09.
