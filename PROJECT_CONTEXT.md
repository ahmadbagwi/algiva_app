# PROJECT CONTEXT — Talent Journey AlGiva / Al-Giva School Management System

**Versi:** 1.0 — 20 Desember 2026 (Asia/Jakarta)  
**Klien:** Sekolah Alam Al-Giva  
**Pengembangan:** Bitcode.id  
**Tujuan dokumen:** sumber pengetahuan utama Codex untuk pengembangan aplikasi, dari analisis hingga pengujian dan deployment.

## 0. Cara menggunakan dokumen

Baca dokumen ini sebelum mengubah kode, skema, izin, atau metode asesmen. Periksa pula `AGENTS.md`, struktur repo aktual, dependency lockfile, referensi instrumen asli dan test yang tersedia.

Status informasi:
- **FINAL**: keputusan pengguna yang harus dipatuhi; jangan ubah tanpa konfirmasi.
- **SCOPE**: cakupan proposal revisi yang disetujui sebagai baseline pada diskusi 10 Desember; detail operasional tetap membutuhkan validasi.
- **DESAIN USULAN**: rekomendasi teknis dalam dokumen ini atau diskusi sebelumnya, bukan keputusan mutlak.
- **TERBUKA**: belum ada jawaban final; jangan mengarang aturan, melakukan publish atau menerapkan asumsi sebagai aturan produksi.
- **HISTORIS**: referensi aplikasi lama atau proposal terdahulu; bukan target arsitektur.

Urutan otoritas: instruksi eksplisit pemilik terbaru > keputusan produk terbaru dan proposal revisi yang disepakati > instrumen asli/referensi v15 (untuk parity perilaku) > panduan lama > desain usulan. Apabila ada konflik, tampilkan konflik dan minta konfirmasi jika keputusan terbaru belum menyelesaikannya. Jangan mengganti aturan bisnis diam-diam agar implementasi lebih mudah.

## 1. Visi dan evolusi produk

Talent Journey awalnya aplikasi asesmen bakat/potensi siswa. Produk berkembang menjadi sistem manajemen sekolah berbasis web all-in-one, dengan asesmen sebagai bagian penting, bukan keseluruhan sistem.

Visi:
- Menyatukan informasi siswa, wali, guru, tenaga non-guru, kelas, tahun ajaran dan semester agar tidak terjadi penginputan berulang.
- Mendukung alur penerimaan siswa sampai menjadi siswa aktif dan memperoleh materi pembelajaran.
- Memantau perkembangan siswa dan evaluasi SDM secara konsisten dari waktu ke waktu.
- Mendukung berbagai bentuk instrumen asesmen dengan versi, skala, penilai, dan metode perhitungan yang berbeda.
- Memusatkan arsip, dokumen, portofolio dan materi pembelajaran dengan pembatasan akses.
- Mempermudah pemilik aplikasi melakukan maintenance sendiri dengan stack Laravel/Nuxt/PostgreSQL.

**FINAL:** satu instalasi untuk satu sekolah (single tenant; tidak ada tenant ID). Identitas sekolah dapat dikonfigurasi Superadmin; apabila ada sekolah lain, buat instalasi terpisah. Mulai dari database kosong, bukan migrasi data peserta v15. Pertahankan metode, wording, UI dan keluaran asesmen v15 yang relevan; aplikasi baru tidak mewarisi ketergantungan platform asal.

## 2. Keputusan dan perubahan arah proyek

| Waktu | Keputusan / konteks | Status |
|---|---|---|
| 17 Nov | Talent Journey siswa, empat role awal, multi-anak per orangtua, asesmen tahunan, versioning, histori | FINAL untuk asesmen siswa |
| 17 Nov | Proposal awal: mengevaluasi React/API; keputusan saat itu Laravel + Inertia + Vue + PostgreSQL | HISTORIS, telah diganti |
| 4 Des | Perluasan menjadi Algiva School Management System: enam modul bisnis di atas Core System | SCOPE |
| 4–9 Des | Backend Laravel dan frontend Nuxt terpisah, komunikasi REST API, PostgreSQL, tanpa Inertia | FINAL |
| 10 Des | Proposal revisi menjadi baseline, penyesuaian scope boleh selama tetap dalam modul; ABS dengan indikator yang sama untuk Self dan Manager; formulir TK/SD dinamis dan deskripsi manual guru | FINAL/SCOPE |
| 11 Des | Simulasi desain engine asesmen dinamis, evaluasi kebutuhan tabel skor khusus per formulir | DESAIN USULAN |
| 20 Des | Inisiasi BE dan FE di WSL dengan Codex, push GitHub, lanjut dengan Codex Web, pull dan test melalui Docker lokal WSL | Rencana kerja pengguna |
| 20 Des | Konfirmasi akhir: BE Laravel, FE Nuxt, API Laravel Sanctum, role memakai Spatie | FINAL |

**Jangan menggunakan Inertia atau starter Inertia sebagai arsitektur final.** Arsip `LARAVEL_POSTGRESQL_RUNBOOK.md` mencatat keputusan November yang telah berubah. Prinsip PostgreSQL, pengujian, privacy dan deployment di sana tetap berguna, tetapi instruksi frontend Vue/Inertia, route web, dan auth same-origin tidak berlaku sebagai desain final. Versi dependency yang dicatat dalam runbook lama tidak menjamin versi repo aktual; cek lockfile.

## 3. Scope modul dan batasan

Core System adalah fondasi bersama, bukan modul bisnis ketujuh yang berjalan independen.

| Kode | Modul | Ruang lingkup baseline |
|---|---|---|
| 00 | Core System | Login/logout/reset, akun dan role, identitas/logo sekolah, tahun ajaran, semester, kelas, dashboard per role, audit, backup |
| 01 | Penerimaan Siswa Baru (PSB) | Form pendaftaran dan unggah dokumen, asesmen seleksi, pencatatan hasil/status penerimaan, tagihan PSB dan verifikasi, aktivasi siswa/wali |
| 02 | Asesmen Siswa (Talent Journey) | Sifat Bakat, Potensi Kekuatan, instrumen perkembangan TK A/B dan SD 1–6, pengelolaan instrumen, pengisian, hasil, rekomendasi, histori, perbandingan dan laporan |
| 03 | Absensi dan Asesmen SDM | Master SDM (guru/non-guru), jabatan/bidang/status, absensi harian/izin/sakit/rekap, ABS, asesmen berdasarkan divisi/bidang, periode, penugasan, histori |
| 04 | Penilaian Kinerja Guru | Indikator, bobot, periode, penilaian pihak berwenang, referensi absensi dan asesmen SDM, hasil/kategori/histori/catatan |
| 05 | Pusat Data dan Dokumen | Upload/download/preview format didukung, folder/kategori/tag/metadata, pencarian, izin akses, portofolio/karya/arsip/gambar/video |
| 06 | Pembelajaran | Master kelas, mata pelajaran, guru pengampu; pengelompokan/publikasi materi dari pusat dokumen; siswa mengakses materi, gambar, video, tautan |

### 3.1 Batasan scope

- Tidak ada multi-tenant, SSO eksternal atau aplikasi mobile native dalam baseline. PWA dan penggunaan API oleh mobile merupakan opsi pengembangan masa depan.
- PSB: pembayaran hanya untuk penerimaan siswa baru; verifikasi manual atau Xendit opsional, belum memilih integrasi. Tidak mencakup SPP rutin, akuntansi atau pengeluaran sekolah.
- Asesmen siswa: bukan pengembangan metodologi psikometri baru; jangan menambah diagnosis atau klaim klinis pada hasil.
- SDM: bukan payroll, rekrutmen, fingerprint, GPS atau face recognition.
- Kinerja guru: tidak mencakup keputusan otomatis kenaikan jabatan, tunjangan atau payroll.
- Dokumen: tidak mencakup OCR, AI, tanda tangan digital, editing online atau pemrosesan video.
- Pembelajaran: distribusi materi, bukan LMS penuh (tanpa tugas, ujian online, rapor umum, konferensi video, penjadwalan pelajaran). Laporan perkembangan TK/SD adalah keluaran instrumen asesmen yang dikonfirmasi, bukan ekspansi LMS/rapor umum.
- Data historis produksi tidak dimigrasikan. Fitur baru di luar modul harus disepakati terpisah.

### 3.2 Integrasi konseptual

```mermaid
flowchart TD
    C["00 Core: akun, permission, akademik"] --> P["01 PSB"]
    C --> T["02 Asesmen siswa"]
    C --> H["03 SDM, absensi, asesmen"]
    C --> K["04 Kinerja guru"]
    C --> D["05 Pusat dokumen"]
    C --> L["06 Pembelajaran"]
    P -->|Siswa diterima dan diaktifkan| T
    P -->|Siswa dan kelas| L
    H -->|Data SDM, absensi, hasil asesmen| K
    D -->|File dan materi berizin| L
```

## 4. Aktor dan hak akses

Role yang dikonfirmasi pada Talent Journey siswa: **Superadmin, Operator, Guru, Orangtua**. Untuk scope sekolah yang diperluas terdapat aktor tambahan: siswa, SDM non-guru, atasan/Manager, manajemen/kepala sekolah, calon siswa/wali pendaftar. Aktor bisnis tidak selalu = role Spatie tersendiri. Nama role tambahan, aktor penanggung jawab per modul, penugasan dan matriks izin final masih TERBUKA.

### 4.1 Matriks akses asesmen siswa

| Aksi | Superadmin | Operator | Guru | Orangtua |
|---|---|---|---|---|
| Membuat akun | Ya | Tidak membuat record langsung | Tidak | Tidak |
| Mengundang akun | Ya | Ya, sesuai policy | Tidak | Tidak |
| Menonaktifkan akun | Ya | Ya, batas akun target perlu diputuskan | Tidak | Tidak |
| Menetapkan role/permission | Ya | Tidak diasumsikan | Tidak | Tidak |
| Identitas/pengaturan sekolah | Kelola | Baca sesuai kebutuhan | Tidak mengubah | Tidak mengubah |
| Master peserta, kelas, periode, relasi | Kelola | Kelola operasional | Lihat scope penugasan | Lihat anak sendiri |
| Pertanyaan, skala, aturan skor, publish versi | Ya | Tidak | Tidak | Tidak |
| Sifat Bakat | Bila perlu, izin rinci terbuka | Jika ditugaskan (proposal awal; belum final) | Bantuan kepada orangtua sesuai scoping | Isi untuk anak terhubung |
| Potensi Kekuatan | Bila perlu, izin rinci terbuka | Jika ditugaskan (proposal awal; belum final) | Isi untuk siswa ditugaskan | Tidak mengisi |
| TK/SD | Administrasi | Operasional sesuai izin | Isi bagi kelas/siswa tugas | Visibilitas hasil sesuai kebijakan |
| Melihat hasil Talent Journey | Semua | Sekolah, sesuai izin | Siswa/kelas yang ditugaskan | Anak terhubung |
| Ekspor | Seluruh scope izin | Scope izin | Hak ekspor belum final | Unduh laporan anak sesuai kebijakan |
| Hapus data siswa | Ya, prosedur dan audit | Tidak diasumsikan | Tidak | Ajukan permintaan |

**FINAL:** Superadmin membuat akun; Operator/Superadmin melakukan undangan; Operator dapat menonaktifkan akun. Jangan menafsirkan izin mengundang sebagai izin membuat akun sewenang-wenang. Tidak ada registrasi akun aplikasi publik. Form publik PSB bila disetujui hanya membuat data calon pendaftar, bukan memberikan akun/role otomatis. Jangan meningkatkan hak akses calon pendaftar tanpa aturan aktivasi yang disetujui.

Relasi: satu orangtua dapat mempunyai beberapa anak; guru hanya berwenang atas kelas atau siswa yang ditugaskan. Siswa merupakan subjek data, akun siswa diperlukan untuk akses pembelajaran sesuai kebijakan yang akan ditetapkan. Untuk SDM, Self berarti orang yang dinilai, Manager berarti atasan yang berwenang dan ditugaskan; tidak boleh bergantung hanya pada role global.

### 4.2 RBAC dan ownership

- **FINAL:** Laravel Sanctum untuk autentikasi API, Spatie Laravel Permission untuk role/permission.
- Route API dilindungi middleware auth Sanctum, permission/role jika relevan, Laravel Policy/Gate dan scoped Eloquent query.
- Spatie menjawab kemampuan melakukan tindakan; policy/assignment menjawab objek mana yang boleh diakses. Terapkan keduanya untuk detail, pencarian, list, export, update, delete, download dan submission. FE menu/route guard hanya UX, bukan keamanan utama.
- Desain usulan: permission berbasis aksi/domain seperti `students.view`, `assessments.submit`, `instruments.publish`, `reports.export`, `documents.download`. Daftar final ditetapkan setelah matriks disetujui. Gunakan guard Spatie konsisten dengan autentikasi User; uji resolusi permission pada request `auth:sanctum`.
- Login email/password mandiri, logout/reset, akun nonaktif tidak bisa login maupun terus menggunakan sesi/token (revokasi), bootstrap Superadmin melalui mekanisme internal terkendali. Tidak ada signin-with-chatgpt atau shared password form.
- Jangan membuat default password produksi, mengirim password ke log, mengandalkan ID dari FE, atau memberi izin berdasarkan input client.

## 5. Proses bisnis

### 5.1 Core dan PSB
1. Superadmin bootstrap akun internal dan konfigurasi identitas sekolah, periode akademik serta master kelas.
2. Superadmin membuat akun; Operator/Superadmin mengundang dan melakukan aktivasi sesuai mekanisme yang disepakati.
3. Pendaftar mengisi formulir calon siswa dan menyertakan dokumen.
4. Petugas yang ditugaskan melaksanakan asesmen/seleksi dan mencatat hasil; status penerimaan diputus oleh pihak berwenang.
5. Tagihan PSB dibuat dan diverifikasi secara manual atau melalui integrasi opsional setelah diputuskan.
6. Jika persyaratan penerimaan terpenuhi, data calon siswa diteruskan ke master siswa aktif, relasi wali, kelas dan tahun ajaran tanpa penginputan duplikat.
7. Siswa aktif menjadi subjek asesmen dan akses pembelajaran. Urutan pembayaran vs keputusan penerimaan, tahap/status dan penanggung jawab masih perlu persetujuan sekolah.

### 5.2 Asesmen siswa
1. Superadmin mempersiapkan instrumen versi yang sudah dipublikasikan dan periode sesuai jenis.
2. Operator menyiapkan peserta/penugasan; guru/orangtua masuk akun sendiri dan memilih anak/siswa sesuai cakupan.
3. Orangtua mengisi Sifat Bakat; Guru mengisi Potensi Kekuatan serta penilaian perkembangan TK/SD sesuai tugas. Jika orangtua kesulitan teknologi, guru boleh membantu Sifat Bakat atas nama orangtua; catat identitas guru penginput dan orangtua yang dibantu.
4. Backend memvalidasi izin, periode, versi, kelengkapan, rentang skor dan keunikan attempt; hitung menggunakan metode terikat versi.
5. Jika Sifat Bakat seri di batas tujuh, tampilkan konfirmasi pilihan sebelum hasil/rekomendasi difinalkan.
6. Simpan jawaban dan snapshot hasil; laporan, visualisasi, rekap serta histori bisa dibaca sesuai izin.
7. Pada periode berikutnya, buat attempt baru untuk jenis yang sama dan bandingkan bila instrumennya kompatibel.

**FINAL untuk Sifat Bakat dan Potensi Kekuatan:** maksimal satu attempt per anak/jenis/periode; operasional satu kali per tahun. Banyak attempt hanya lintas periode atau jenis. Jangan memasukkan `version_id` dalam unique key yang memungkinkan attempt ganda tahun yang sama. Untuk TK/SD, template menyebut semester/tahun ajaran; konfigurasi frekuensi dan batas attempt per instrumen perlu dikonfirmasi, tidak otomatis mengikuti asesmen bakat tahunan. Mekanisme koreksi/reopen/cancel belum final.

### 5.3 SDM dan kinerja
1. Daftarkan tenaga guru/non-guru, jabatan, divisi/bidang, status dan relasi atasan.
2. Catat kehadiran harian, izin/sakit dan rekap.
3. Atur periode, instrumen SDM serta penugasan reviewer.
4. ABS: SDM mengisi Self, atasan mengisi Manager atas indikator yang sama, masing-masing semester. Asesmen divisi dapat mempunyai indikator berbeda menurut bidang.
5. Sistem menyimpan jawaban, identitas penilai, hasil dan histori; skor akhir hanya dihitung jika aturan final sudah disepakati.
6. Modul kinerja guru menggabungkan input penilai dan referensi data absensi/asesmen SDM sesuai rumus serta kewenangan yang dikonfirmasi; tidak membuat keputusan kepegawaian otomatis.

### 5.4 Dokumen dan pembelajaran
1. Pihak berwenang mengunggah dokumen, menentukan klasifikasi dan hak akses.
2. Dokumen/portofolio dapat dicari, dilihat/diunduh dalam batas izin.
3. Guru pengampu mengelompokkan materi menurut kelas/mata pelajaran dan mempublikasikannya dengan referensi file pusat dokumen.
4. Siswa yang berhak mengakses materi; pemilik/otoritas dapat mencabut akses. Hindari duplikasi file antar modul.

## 6. Metodologi asesmen dan instrumen

### 6.1 Katalog

| Instrumen | Subjek | Penilai | Struktur / skala |
|---|---|---|---|
| Sifat Bakat | Siswa | Orangtua (dapat dibantu guru) | 102 butir, 34 tema, 1–5, top 7, tie |
| Potensi Kekuatan | Siswa | Guru | 40 aktivitas, 7 area, Enjoy/Easy 1–5, belum diamati |
| Perkembangan TK A | Siswa TK A | Guru kelas | Kategori/indikator, BSB/BSH/MB/BB, narasi manual |
| Perkembangan TK B | Siswa TK B | Guru kelas | Kategori/indikator tersendiri, BSB/BSH/MB/BB, narasi manual |
| Perkembangan SD 1–6 | Siswa sesuai tingkat | Guru/fasilitator | Enam instrumen tingkat, indikator berbeda, 1–4 bintang, narasi manual |
| ABS (Budaya Al Giva) | SDM | Self dan Manager | Core value, budaya, indikator sama untuk dua penilai, dua semester dan skor akhir |
| Asesmen divisi/bidang | SDM sesuai bidang | Penilai ditugaskan | Dinamis; indikator, skala, bobot dan rumus belum lengkap |
| Seleksi PSB | Calon siswa | Petugas seleksi | Form dan scoring belum ditentukan |
| Kinerja Guru | Guru | Pihak berwenang | Indikator/bobot/kategori, referensi absensi dan asesmen SDM; rumus belum ditentukan |

### 6.2 Sifat Bakat (baseline v15, FINAL)

- 102 pernyataan, 34 tema, tepat tiga butir per tema, skor integer 1 sampai 5 per butir.
- Skor tema = jumlah tiga skor butir; rentang 3 sampai 15. Gunakan pemetaan butir asli v15, bukan pengelompokan berdasarkan nomor yang ditebak.
- Urutkan skor tema dan tampilkan tujuh sifat dominan. Jika seri di cutoff peringkat ketujuh, tema di atas cutoff tetap otomatis terpilih; kandidat seri dikonfirmasi untuk mengisi slot tersisa. Jumlah akhir tujuh tema unik.
- Contoh sintetis: 5 tema memiliki skor di atas 12 dan 4 tema seri dengan skor 12; pilih 2 dari 4 kandidat, bukan menambah menjadi 9 tema. Seri yang tidak melintasi cutoff tidak membutuhkan penambahan slot.
- Rekomendasi tergantung tujuh pilihan terkonfirmasi. Simpan kandidat tie, keputusan dan aturan versi yang digunakan.
- Wording, urutan, mapping, aturan validasi, narasi dan output persis mengacu v15; urutan deterministik saat nilai sama dan detail UI harus divalidasi dengan source/fixture asli.
- Jangan mengganti skala, menggunakan rerata baru, skor persentase atau melakukan random pemilihan saat tie.

### 6.3 Potensi Kekuatan (baseline v15, FINAL)

- 40 aktivitas, 7 area; setiap aktivitas teramati dinilai Enjoy (menikmati) dan Easy (kemudahan) masing-masing integer 1–5.
- Aktivitas belum diamati bukan nol dan dikeluarkan dari penyebut rerata. Bedakan belum diamati, belum diisi dan skor sah.
- Secara konseptual untuk tiap area, rerata Enjoy = jumlah skor Enjoy aktivitas teramati / jumlah aktivitas teramati; analog untuk Easy. Ikuti aturan persis source v15 untuk agregasi, kategori, rekomendasi, urutan pembulatan dan penyajian. Hasil dibulatkan dua desimal sesuai v15.
- Contoh sintetis: dua aktivitas Enjoy 5 dan 3 serta satu belum diamati => rerata 4,00, bukan 2,67. Area tanpa observasi tidak boleh berubah menjadi skor 0; representasi dan validasi area kosong perlu dipastikan dari v15.
- Jangan menyimpulkan output gabungan Enjoy/Easy, kuadran atau ranking tambahan tanpa verifikasi source asli.

### 6.4 Perkembangan TK A/TK B

Dokumen sekolah TA 2026/2027 Semester I memuat struktur berbeda sesuai tingkat usia, dengan empat kategori:
- Bahasa
- Logika Berpikir
- Kemandirian dan Sosialisasi
- Perkembangan sensori motor (subkelompok seperti Visual, Tactile, Auditory, Olfactory, Gustatory, Vestibular, Proprioceptive, Body Awareness, Bilateral Coordination, Visual-Motor Coordination, Spatial Awareness, Motor Planning)

Pilihan pencapaian:
- BSB = Berkembang Sangat Baik
- BSH = Berkembang Sesuai harapan
- MB = Mulai Berkembang
- BB = Belum Berkembang

TK A dan TK B tidak memiliki daftar indikator identik. Dukung nesting kategori/subkategori, urutan indikator, pilihan kategori, narasi/deskripsi manual guru, keluaran laporan per tingkat. Referensi laporan memuat identitas siswa, kelas, tahun ajaran, semester dan bagian pengesahan guru/kepala TK. Angka internal (mis. 4/3/2/1) dan agregasi kategori tidak final; jangan membuat angka/ranking seolah disyaratkan. Copy materi asli dari template terotorisasi, jangan menebak indikator.

### 6.5 Perkembangan SD 1–6

Dokumen tahapan perkembangan TA 2026/2027 memiliki instrumen berbeda tiap tingkat SD 1 sampai SD 6, kategori:
- Perkembangan Literasi
- Perkembangan Numerasi
- Perkembangan Motorik
- Perkembangan Sosial Emosional

Legenda pencapaian sumber:
- 1 bintang: Belum Berkembang
- 2 bintang: Mulai berkembang
- 3 bintang: Cukup Berkembang
- 4 bintang: Berkembang

Indikator literasi/numerasi/motorik berubah per kelas. Bagian sosial emosional pada dokumen terlihat tanpa butir tetap; dukung deskripsi manual guru, jangan mengarang daftar indikator atau formula. Laporan memuat identitas/kelas/TA, pencapaian per indikator dan bagian pemeriksaan kepala sekolah serta fasilitator. Peran reviewer, aturan tanda tangan/pengesahan digital, periode, bobot dan skor total perlu konfirmasi. Jangan menyamakan arti label bintang SD dengan kategori TK tanpa pemetaan yang disepakati.

### 6.6 ABS — Budaya Al Giva

Referensi foto menunjukkan kolom Core Value, Budaya, Indikator Perilaku, Skor Semester 1 (Self, Manager), Skor Semester 2 (Self, Manager), Skor Akhir. Core value yang terlihat:
- Akhlak: kebaikan terhadap sesama, makhluk hidup, lingkungan; contoh indikator 5S/adab, kejujuran/amanah, integritas, mengakui kesalahan.
- Learning: ingin tahu, mencoba, terus belajar; keterbukaan terhadap masukan, kompetensi, penerapan pembelajaran, refleksi.
- Giving: berbagi dan memberi manfaat; kualitas kerja, pelayanan, kerja sama, inisiatif.
- Inspiring: memberi contoh baik; sikap positif, disiplin/etos kerja, motivasi, keteladanan nilai.
- Visionary: membuat sesuatu yang berarti; tujuan kerja terkait visi sekolah, prioritas, kepentingan sekolah.

Foto terpotong di bagian bawah Visionary; tidak boleh dianggap daftar nilai/indikator final lengkap. **FINAL:** indikator Self dan Manager sama; Self oleh SDM yang dinilai, Manager oleh atasan. Satu indikator versi yang sama direferensikan oleh dua submission reviewer per semester, jangan menduplikasi definisi instrumennya. Hasil harus dapat menampilkan matriks dua semester dan skor akhir. Skala, bobot self/manager, agregasi semester, metode skor akhir, pembulatan, syarat kelengkapan dan hak melihat hasil belum ditetapkan. Simulasi 40:60 dari diskusi terdahulu adalah contoh, bukan rumus bisnis. Jangan aktifkan kalkulasi final ABS sebelum konfirmasi.

### 6.7 Instrumen dinamis dan scoring

**DESAIN USULAN:** gunakan engine bersama untuk konsep yang memang seragam (versi, pertanyaan, kategori, skala, penilai, assignment, jawaban, hasil). Variasi metode skor ditangani strategi backend yang eksplisit, bukan satu rumus universal atau tabel skor baru per formulir.

| Kemampuan | Kebutuhan |
|---|---|
| Definisi | jenis asesmen, target siswa/SDM/calon, tingkat/divisi, judul/instruksi, urutan |
| Struktur | section dan kategori bertingkat, butir/indikator, opsi/skala, narasi manual, metadata |
| Input | integer/rating, pilihan kategori, teks deskriptif, pasangan Enjoy/Easy, belum diamati |
| Reviewer | orangtua/guru, Self/Manager, evaluator atau petugas sesuai assignment |
| Versioning | draft, preview, publish, retire; tarik hasil lama dengan versi asal |
| Scoring | strategi Sifat Bakat, Potensi Kekuatan, kategori perkembangan, ABS dan metode lain ketika disetujui |
| Output | hasil per tema/area/indikator, narasi, top 7/tie, rekap, histori, laporan per template |

Strategi scoring berupa service/class server-side dengan identifier dan config tervalidasi (mis. JSONB), bukan formula bebas yang dieksekusi melalui eval/SQL/JS. UI assessment builder usulan mendukung CRUD draft, kategori dan indikator, pengurutan, skala/bobot, preview, publish, validasi. Superadmin saja yang dapat mengubah instrumen/skor. Pisahkan label opsi dan nilai internal. Validasi kompatibilitas tipe jawaban/konfigurasi sebelum publish. Tidak ada kalkulasi palsu bagi instrumen yang formula belum final.

## 7. Versioning, attempt, histori dan perbandingan

**FINAL:** perubahan materi instrumen atau scoring membuat versi baru. Versi published yang pernah dipakai tidak ditimpa. Rekomendasi konten juga perlu terikat versi. Pertahankan jawaban asli, hasil dan snapshot rekomendasi sehingga histori tidak berubah walaupun formula atau wording baru diterbitkan.

Rancangan:
- Draft dapat diubah; publish setelah validasi; retired tidak bisa dipilih untuk attempt baru, tetapi tersedia untuk histori.
- Attempt mengikat assessment type, version, subjek, periode, aktor, penugasan serta waktu. Saat draft/submit/tie, gunakan versi yang terikat, bukan versi terbaru.
- Sifat Bakat/Potensi Kekuatan: unique constraint database (student_id, assessment_type_id, period_id); tipe/period tidak boleh diubah untuk menghindari keunikan.
- ABS: pisahkan instance evaluasi SDM+jenis+periode dari penugasan reviewer dan submission per slot reviewer. Satu unit evaluasi dapat memiliki beberapa penilai yang sah; aturan unik per slot reviewer dan semester. Jangan memakai unique siswa untuk semua bentuk evaluasi.
- Submit idempotent, transaksi atomik, unique constraint, cegah race dari klik ganda atau dua perangkat. Hasil resmi disimpan setelah validasi/konfirmasi yang diperlukan.
- **TERBUKA:** draft autosave, reopen, koreksi, pembatalan, audit revisi, penggantian penilai, siapa menyetujui, dan status transition. Hindari menghapus attempt demi membolehkan submit ulang sebelum aturan koreksi disetujui.

Perbandingan lintas tahun: jumlah pertanyaan dan pengaturan skala skor harus sama sebagai syarat yang disepakati. Sebelum menandai “sebanding langsung”, periksa juga wording, urutan, mapping, bobot, formula, tie dan interpretasi. Tampilkan periode dan versi; jika tidak kompatibel, tampilkan histori terpisah/peringatan, jangan menghitung delta semu. Instrumen TK/SD berubah tingkat; label perkembangan per tingkat, jangan otomatis menyamakan skor SD 1 dengan SD 2. Kriteria formal compatibility dan indikator UI berbeda versi masih terbuka.

## 8. Struktur data PostgreSQL (rancangan, bukan migration final)

Gunakan Eloquent, migration Laravel, foreign key dan database constraint. Nama berikut adalah desain konseptual yang dapat disesuaikan dengan konvensi repo; belum merupakan skema database aktual. Hindari tenant ID. Normalisasi relasi bisnis, gunakan JSONB untuk konfigurasi versi dan snapshot yang berubah per strategi. Jangan gunakan JSONB untuk menggantikan FK atau izin data.

| Entitas/tabel usulan | Fungsi / field inti |
|---|---|
| users | identitas akun, email unik, password hash, active/status, timestamps |
| roles, permissions, model_has_roles, model_has_permissions, role_has_permissions | skema package Spatie, sesuai migration resmi package |
| personal_access_tokens | Sanctum bila mode token digunakan |
| school_settings | nama, logo, email/alamat sekolah, konfigurasi single tenant |
| academic_years, semesters | label, rentang tanggal, status |
| grade_levels, classes, student_enrollments | jenjang/tingkat, kelas, keanggotaan siswa per tahun |
| students, guardians, guardian_student | profil, status siswa, wali dan relasi M:N |
| staff, staff_divisions, staff_positions, staff_reporting_lines | SDM, bidang, jabatan, relasi atasan; hubungan akun bila ada |
| teacher_assignments | guru ke kelas/siswa (dan periode) |
| admissions, admission_documents, admission_evaluations, admission_invoices, admission_payments | proses PSB dan jejak aktivasi siswa |
| assessment_types | kode stabil, nama, domain/target, eligibility, metode |
| assessment_versions | assessment_type_id, nomor versi unik, status, strategy_key, config JSONB, published_at |
| assessment_sections | version_id, parent_id, kode, label, urutan |
| assessment_items | version_id, section_id, kode stabil, wording, answer_type, urutan, mapping kategori |
| assessment_scales, assessment_scale_options | skala/label/nilai, versi dan opsi |
| assessment_periods | scope tipe/domain, tahun akademik, semester opsional, jendela pengisian |
| assessment_attempts / evaluations | instance asesmen subjek+jenis+versi+periode, status, submitted_at |
| assessment_assignments | relasi instance ke penilai, reviewer_kind (self/manager/guardian/teacher sesuai tipe), aktor bantu, periode/slot |
| assessment_answers | assignment/submission_id, item_id versi, nilai terstruktur, teks, flag belum diamati; unik per penilai dan indikator |
| assessment_results | snapshot hasil (JSONB), versi/strategy, input hash opsional, finalized_at, tie/pilihan konfirmasi jika relevan |
| recommendation_templates | konten rekomendasi terikat versi dan key tema/area |
| attendance_records | staff_id, tanggal, status, keterangan, pencatat, bukti opsional |
| performance_evaluations | periode dan guru, referensi hasil SDM/absensi, input indikator, snapshot; dapat memakai engine setelah desain disetujui |
| folders, documents, document_tags, document_access_grants | hierarki, metadata, storage key, klasifikasi serta akses |
| subjects, teaching_assignments, learning_materials, material_documents | mapel, pengampu, kelas, publikasi materi dan tautan dokumen |
| account_invitations, audit_logs | undangan terbatas, expiry/revocation, audit aksi penting tanpa payload sensitif |

Detail desain yang harus dikaji sebelum migration:
- Subjek siswa, staff, calon siswa: gunakan FK yang eksplisit dan constraint exactly-one/target match, atau desain relasi subjek lain yang menjamin integritas. Jangan membiarkan polymorphic ID tanpa mekanisme integritas hanya karena fleksibel.
- Unique version (type_id, version_number), unique item code per version; answer wajib terkait item dari versi attempt yang benar.
- Satu relasi wali dapat mengakses beberapa siswa dan riwayat enrollment per tahun. Guru tidak bisa memilih siswa arbitrer. Simpan konteks kelas/tingkat saat penilaian agar histori tetap tepat.
- Satu orang dapat memiliki beberapa peran bisnis; akun tidak harus identik dengan profil siswa/wali/staff. Lokasi field nama/email/HP/alamat dan apakah semua wajib perlu dikonfirmasi. Hindari koleksi data berlebihan.
- Untuk input dinamis, kolom jawaban eksplisit ditambah JSONB terstruktur bila diperlukan; gunakan server validation dan check constraint yang cocok, termasuk rentang, null/absent vs nol. Jangan menyimpan jawaban hanya dalam snapshot hasil.
- Bila hasil per tema/indikator perlu query massal, pertimbangkan tabel detail hasil, materialized view atau indeks JSONB setelah kebutuhan nyata; tidak perlu satu tabel skor per formulir sebagai default. Gunakan indeks pada scope list/report dan FK, uji query plan.
- Retensi, soft/hard delete, cascade/restrict, recovery dan audit ditentukan sebelum migrasi produksi. Jangan mengizinkan cascade yang menghapus histori tanpa persetujuan.

```mermaid
erDiagram
    USERS ||--o{ TEACHER_ASSIGNMENTS : has
    STUDENTS ||--o{ STUDENT_ENROLLMENTS : has
    CLASSES ||--o{ STUDENT_ENROLLMENTS : contains
    CLASSES ||--o{ TEACHER_ASSIGNMENTS : scoped
    GUARDIANS ||--o{ GUARDIAN_STUDENT : links
    STUDENTS ||--o{ GUARDIAN_STUDENT : links
    ASSESSMENT_TYPES ||--o{ ASSESSMENT_VERSIONS : versioned
    ASSESSMENT_VERSIONS ||--o{ ASSESSMENT_SECTIONS : organizes
    ASSESSMENT_SECTIONS ||--o{ ASSESSMENT_ITEMS : contains
    ASSESSMENT_VERSIONS ||--o{ ASSESSMENT_ATTEMPTS : pinned
    ASSESSMENT_PERIODS ||--o{ ASSESSMENT_ATTEMPTS : schedules
    ASSESSMENT_ATTEMPTS ||--o{ ASSESSMENT_ASSIGNMENTS : reviewers
    USERS ||--o{ ASSESSMENT_ASSIGNMENTS : assigned
    ASSESSMENT_ASSIGNMENTS ||--o{ ASSESSMENT_ANSWERS : records
    ASSESSMENT_ITEMS ||--o{ ASSESSMENT_ANSWERS : scored
    ASSESSMENT_ATTEMPTS ||--o{ ASSESSMENT_RESULTS : snapshots
```
Relasi subjek ke attempt, staf/atasan, audit, dokumen dan PSB disederhanakan pada diagram.

## 9. Arsitektur teknis final

**FINAL:** backend dan frontend aplikasi benar-benar terpisah secara arsitektur. Backend Laravel REST API + Laravel Sanctum + Spatie Laravel Permission, frontend Nuxt.js/Vue, PostgreSQL, target VPS. Tidak menggunakan Inertia. Repository dan deployment independen merupakan arah diskusi 9 Desember; 20 Desember pengguna mengevaluasi monorepo GitHub untuk alur Codex, sehingga organisasi repo fisik belum dianggap final. Monorepo tetap dapat memisahkan aplikasi, build dan deployment.

```mermaid
flowchart LR
  U["Browser / pengguna"] --> F["Frontend Nuxt.js"]
  F -->|REST JSON HTTPS| B["Laravel API"]
  B --> A["Sanctum auth / Spatie RBAC / Policies"]
  A --> S["Controllers / Form Requests / Domain Services"]
  S --> D[("PostgreSQL")]
  S --> X["Private file storage lokal / S3-compatible"]
  S -. opsional .-> M["Email / Xendit PSB"]
```

### 9.1 Backend
- Modular monolith: modul bisnis terpisah secara tanggung jawab dalam satu aplikasi Laravel, bukan microservices. Eloquent, migration, Form Requests, resources, policies, layanan domain, strategi scoring dan transaksi.
- Sanctum autentikasi REST API; diskusi sebelumnya menyebut token. **TERBUKA:** detail penggunaan Sanctum personal access token vs SPA cookie/session, domain origin, penyimpanan credential FE, TTL/revocation dan CSRF/CORS. Tentukan sebelum mengimplementasikan login; keduanya bukan dua sistem auth yang harus dibangun bersamaan.
- Spatie Laravel Permission merupakan paket role/permission yang dipilih. Jangan membuat duplikat sistem RBAC kustom. Cek versi Laravel/PHP dan kompatibilitas package aktual sebelum install.
- Desain API konsisten: prefix versi (usulan `/api/v1`), HTTP status, error validation, pagination/filter/sort, resource serialization minimal. Jangan percaya role, user ID, skor final atau scope dari client.
- Contoh grouping (usulan, belum kontrak API): `auth/*`, `users/*`, `students/*`, `classes/*`, `admissions/*`, `assessment-types/*`, `assessment-versions/*`, `attempts/*`, `results/*`, `staff/*`, `attendance/*`, `performance/*`, `documents/*`, `learning-materials/*`.
- Business rule dan perhitungan sekali di backend; frontend preview tidak boleh menjadi authority.

### 9.2 Frontend
- Nuxt.js dengan Vue, berkomunikasi melalui REST API. Pisahkan halaman, komponen, composables API/auth, form renderer, state dan error handling; sesuaikan struktur Nuxt versi yang terpasang. TypeScript disarankan jika repo mendukung.
- Dashboard/menu per role, loading/empty/error/unauthenticated/forbidden state, responsive mobile dan desktop, aksesibilitas form serta laporan print/PDF bila ditetapkan. Jangan menyimpan data sensitif di cache browser/service worker tanpa desain disetujui.
- Pertahankan parity tampilan, alur, wording, rekomendasi dan laporan Talent Journey v15; review source HTML/JS/CSS asli termasuk stylesheet `public/style.css`, bukan konversi React membabi buta. Tailwind boleh digunakan jika cocok; verifikasi dengan screenshot desktop/mobile dan print. Pertahankan state validasi, progress, tie dan detail rekomendasi.
- PWA merupakan opsi masa depan, bukan syarat go-live baseline.

### 9.3 Database/infra dan environment
- PostgreSQL target; separate DB development/test/staging/prod, akses minimum, constraint, transaksi dan backup. Jangan migrasi SQL SQLite/D1 v15.
- Docker untuk local WSL sesuai alur kerja pengguna; buat/cek Compose yang benar untuk Laravel, Nuxt, PostgreSQL; redis/queue/worker/scheduler hanya jika ada fungsi yang benar-benar memerlukan. Jangan mengadopsi Compose v15.
- VPS target: Nginx/reverse proxy + TLS, deploy backend dan frontend terpisah, PostgreSQL private; storage lokal atau S3-compatible. Domain dan detail runtime/containers, secrets, mail transport, storage quota, deployment pipeline belum final.
- Gunakan .env privat per environment, .env.example tanpa rahasia, lockfile, dependency install reproducible, debug off produksi, health checks, rotasi kredensial, backup dan restore test.
- Jangan menjalankan migration terhadap DB yang belum diverifikasi, migrate:fresh/db:wipe terhadap data persisten, atau mempublikasikan service dev/database. Backup terverifikasi sebelum migration prod; rencana rollback/forward-fix harus menjaga snapshot hasil lama.

## 10. Privasi, keamanan dan retensi

Data anak, keluarga, asesmen dan data SDM adalah sensitif. Rancang perlindungan sepanjang alur (input, API, DB, file, laporan, ekspor, backup). Tidak ada data peserta lama untuk diimpor.

- Least privilege, denial by default, password hashing, login throttling, HTTPS, expiry/revocation, validasi server, mass-assignment protection, kontrol upload (ukuran/type/path), signed URL atau download terotorisasi dan audit. Terapkan CSRF bila menggunakan cookie/session; konfigurasi CORS origin spesifik untuk API.
- Jangan expose storage private melalui direct URL publik; cek izin setiap permintaan file. Hindari IDOR pada anak/kelas/SDM/kehadiran/dokumen/material, termasuk list, export dan filter.
- Log audit aksi penting seperti perubahan role/assignment, publication versi, submission/correction, ekspor, penghapusan, perubahan konfigurasi; jangan log password, token, jawaban lengkap atau data anak.
- Gunakan fixture sintetis pada test/UAT, bukan data siswa nyata di GitHub/Codex Cloud, screenshot, issue atau CI.
- **FINAL untuk siswa:** data disimpan sepanjang masih menjadi siswa; Superadmin dapat menghapus data bila tidak diperlukan atau atas permintaan orangtua. Prosedur otorisasi penghapusan, retensi pasca-keluar, audit minimum, consent/notice, retensi SDM/calon, dan expiry backup masih TERBUKA.
- Backup PostgreSQL/file secara terencana, terenkripsi/akses terbatas, simpan salinan terpisah dan lakukan restore test; tidak menjanjikan penghapusan total sebelum expiry window backup.

## 11. Kondisi awal / legacy v15

Aplikasi lama: React/TypeScript/Vinext/Vite, Cloudflare Worker dan D1/SQLite melalui Drizzle. Sebagian tampilan berupa HTML string/JavaScript dan CSS biasa. Admin Panitia bergantung pada login ChatGPT Sites, dua dashboard rekap (/panitia dan /panitia/potensi-kekuatan), detail jawaban, pagination, refresh, CSV, shared workshop password. Asesmen dan rekomendasi tertanam kode/aset; tabel lama submissions dan strength_submissions; belum ada sistem akun/role/versioning/histori lengkap.

Legacy hanya sumber parity UI/perilaku dan data instrumen. Bukan sistem production target, bukan skema baru. Dokumen README/runbook November merujuk arsip v15 dan starter Laravel/Inertia; jangan menjalankan SQL atau perintah Worker/D1 lama. Source code v15 lengkap, mapping indikator dan expected fixture belum tersedia dalam sesi penyusunan ini. Codex wajib menemukan arsip asli sebelum porting scoring atau mengklaim parity; jika absen, minta pemilik menyediakannya. Status implementasi repo Laravel/Nuxt belum diverifikasi langsung; proposal bukan bukti fitur sudah selesai.

## 12. Roadmap pengembangan

Proposal revisi 9 Desember menjadi baseline: estimasi awal **8 minggu** sejak ruang lingkup, materi asesmen dan akses pendukung disepakati. Bulan 1: Core, PSB, Asesmen Siswa, Absensi dan Asesmen SDM. Bulan 2: Kinerja Guru, Dokumen, Pembelajaran, UAT/deployment/pelatihan. Urutan berikut merupakan rancangan pekerjaan untuk Codex, bukan klaim tanggal/kemajuan atau tambahan scope.

| Fase | Prioritas | Deliverable / kriteria selesai |
|---|---|---|
| 0 — audit & konfirmasi | P0 | Repo/stack aktual, file referensi, mapping legacy, matriks scope, keputusan auth/storage/period; baseline fixture v15; dokumentasi keputusan |
| 1 — fondasi | P0 | Laravel API, Nuxt, PostgreSQL, Docker dev, health checks, struktur modul, login Sanctum, Spatie + policies, bootstrap admin, disable public account register |
| 2 — core/master | P0/P1 | Akun/undangan, siswa/wali/kelas/semester/TA, SDM/divisi/atasan, penugasan guru, audit dasar, uji akses lintas objek |
| 3 — PSB | P1 | Form/dokumen, seleksi, status, pembayaran PSB manual/opsional, aktivasi ke master siswa; persyaratan disepakati |
| 4 — engine & asesmen siswa | P0 | Versioned instrument, answer/attempt/result, parity Sifat Bakat + Potensi Kekuatan, tie, rekomendasi, TK/SD dinamis sesuai template, laporan/rekap/CSV/histori |
| 5 — absensi & asesmen SDM | P1 | Attendance, ABS self/manager per semester, asesmen divisi; validasi penilai; scoring final hanya jika rumus disetujui |
| 6 — kinerja guru | P1 | Indikator, referensi absensi/asesmen, hasil dan histori sesuai rumus hasil konfirmasi |
| 7 — pusat dokumen | P1 | File private, folder/metadata/search, ACL, portofolio dan preview |
| 8 — pembelajaran | P1 | Kelas/mapel/pengampu, publikasi, akses materi berizin melalui dokumen |
| 9 — QA/UAT & rilis | P0 | Regression skor, role/scope, security, PostgreSQL migration/constraints, parity tampilan, backup/restore, UAT, deployment, panduan admin dan pelatihan |

Fase dapat paralel setelah dependency terpenuhi. P0 = wajib operasional/kontrol utama; P1 = kelengkapan scope; P2 = penyempurnaan opsional (misalnya pengayaan konfigurasi rekomendasi). Jangan menunda pengujian izin dan scoring sampai akhir.

Proposal November hanya mencakup Talent Journey (Rp7.050.000, estimasi 2 minggu di ringkasan tetapi juga 9–11 minggu dalam heading/catatan timeline; kontradiksi dokumen lama). Proposal revisi Desember mencakup 6 modul + Core, VPS/tahun, total tertulis Rp21.500.000 (termasuk VPS Rp2.000.000; biaya pihak ketiga dikecualikan). Angka dan jadwal adalah konteks proposal, bukan instruksi billing, komitmen kontrak baru, atau dasar untuk otomatis membatasi implementasi. Kesepakatan termin, warranty, maintenance merujuk kesepakatan terpisah.

## 13. Workflow pengembangan Codex / GitHub

- Mulai di local WSL, inisiasi aplikasi BE/FE dan Docker lokal dengan Codex, push ke GitHub, lanjut pekerjaan source dengan Codex Web, tarik branch yang telah direview ke WSL untuk integration test/build.
- Lokasi kerja yang disebut pengguna: `~/web/algiva_app/` dengan backend, frontend serta Dockerfile/Compose dan instruksi agent di root; periksa folder persis sebelum menjalankan command. Standardisasi nama `AGENTS.md` (case-sensitive di Linux).
- Opsi organisasi repo: jika menggunakan monorepo, root berisi `backend/` dan `frontend/` (atau nama aktualnya), Compose, `AGENTS.md` dan dokumen konteks, dengan build/deploy independen. Jika repo terpisah, masing-masing memiliki `AGENTS.md` dan salinan/referensi dokumen konteks yang terkendali. Keputusan repo fisik belum final; jangan memindahkan file tanpa konfirmasi. Jangan menyamakan monorepo dengan Inertia/monolith frontend-backend.
- Rekomendasi workflow: branch fitur kecil, commit dengan deskripsi, PR/review, test, merge sesuai aturan repo; jangan push secret atau data riil.
- Letakkan dokumen ini di root repo/workspace yang dibaca Codex, atau `docs/PROJECT_CONTEXT.md` dengan tautan yang sesuai; tambahkan ke AGENTS.md:
  ```md
  ## Project knowledge
  Before implementing any feature, read PROJECT_CONTEXT.md.
  Follow FINAL decisions, verify actual code and source instruments,
  and request clarification before implementing OPEN business rules.
  ```
- Update dokumen/decision log ketika pemilik menyetujui perubahan. Jangan menandai fitur selesai hanya karena kode berubah; sertakan bukti tes.

## 14. Testing dan definition of done

| Kelompok | Skenario penting |
|---|---|
| Auth/RBAC | login/logout/reset, undangan valid/expired, nonaktif + revoke, bootstrap admin, tidak ada public account register, guard Spatie/Sanctum konsisten |
| Scope data | parent dua anak tetapi tidak anak lain; teacher kelas sendiri tetapi bukan kelas lain; manager hanya SDM ditugaskan; izin list/detail/export/download/ubah objek; manipulasi ID ditolak |
| Sifat Bakat | semua 102 butir, skor batas 1/5, 34 tema 3–15, tie di cutoff, pilihan tepat tujuh, rekomendasi sesuai konfirmasi, invalid/missing answer |
| Potensi Kekuatan | 40 aktivitas/7 area, Enjoy/Easy batas, belum diamati dikecualikan, area kosong, pembulatan 2 desimal, parity fixture |
| Versioning | draft/publish/retire, tidak overwrite versi digunakan, histori snapshot tidak berubah, perubahan konten/skor buat versi baru |
| Attempt | duplikat anak/jenis/periode, concurrency, retry idempotent, versi berbeda tidak bypass unique, period closing, koreksi sesuai keputusan |
| TK/SD | eligibility sesuai tingkat, nested kategori, opsi BSB/BSH/MB/BB atau bintang 1–4, narasi manual, laporan dan periode sesuai template |
| ABS/SDM | self vs manager, assignment dan semester, indikator sama, mencegah submission reviewer duplikat, skor akhir hanya setelah policy sah |
| PSB/attendance/performance | status transition yang disetujui, validasi duplikat siswa, payment manual/webhook jika dipakai, status hadir dan rekap, rumus kinerja tervalidasi |
| Dokumen/pembelajaran | upload valid/rusak/terlarang, izin preview/download, kelas dan mapel, publikasi dan cabut akses |
| Infra | build Laravel/Nuxt, tes Postgres migration+constraint, backup restore non-prod, health check, TLS, debug off, no secrets |

Tes unit scoring + fixture sintetis v15, feature/API tests Laravel, UI/E2E Nuxt (mis. Playwright jika sesuai repo), regression screenshot desktop/mobile/print, dan UAT dengan sekolah. SQLite in-memory dapat dipakai untuk tes tertentu apabila scaffold menetapkannya, tetapi tidak membuktikan constraint PostgreSQL, JSONB, race/transaction, migration ataupun query production. Jalankan integration tests PostgreSQL.

Definition of done per fitur:
- Acceptance criteria terhubung ke scope dan keputusan final.
- Backend validation, auth/permission/ownership, failure states dan persistence benar.
- Migration additive/aman, tidak ada perubahan data di luar scope, hasil historis tetap.
- Tes relevan lulus dan dicatat; responsif serta parity jika diperlukan.
- Dokumentasi API/operasi/decision log diperbarui; tidak ada credential atau data pribadi di repo.
- Perubahan yang memerlukan persetujuan business rule ditahan atau di-flag, bukan diimplementasikan berdasarkan tebakan.

## 15. Register keputusan terbuka (backlog konfirmasi)

| ID | Topik | Pertanyaan yang harus diselesaikan |
|---|---|---|
| O01 | Repo | Monorepo atau repository fisik terpisah, nama folder dan branch strategy |
| O02 | Auth API | Sanctum token vs SPA cookie, origin/domain, penyimpanan credential, expiry/revoke, undangan/reset dan mail |
| O03 | Role tambahan | Siswa, SDM, Manager, kepala sekolah/manajemen, petugas PSB: role Spatie atau relasi/assignment? Matriks permission dan akses hasil lintas modul |
| O04 | Master profil | Field wajib nama/email/HP/alamat untuk akun/wali/siswa/staff, enrollment, status siswa dan relasi atasan |
| O05 | Periode | Kalender tahun ajaran/semester, jendela asesmen, TK/SD per semester atau lain, aturan tutup periode |
| O06 | Attempt koreksi | Reopen/edit/cancel, approval, snapshot revisi, peran Operator/Superadmin dan penanganan penilai berganti |
| O07 | v15 parity | Source dan dataset instrumen lengkap, item mapping, tie detail, aturan area kosong/pembulatan, rekomendasi serta template laporan |
| O08 | Perkembangan TK/SD | Definisi indikator final, label kategori, posisi narasi manual, agregasi (jika ada), frekuensi, approval/pengesahan |
| O09 | ABS/SDM | Daftar core value/indikator lengkap, skala, bobot, formula semester/akhir, penugasan dan siapa dapat lihat hasil; instrumen divisi |
| O10 | Kinerja guru | Indikator, bobot, kategori, formula dari absensi/asesmen/input, evaluator/approver dan proses koreksi |
| O11 | PSB | Tahap/status, seleksi, form/dokumen, persyaratan aktivasi, tagihan, refund jika relevan, verifikasi manual vs Xendit |
| O12 | Absensi | Metode pencatatan, status, jam/jadwal, koreksi dan persetujuan izin/sakit |
| O13 | Dokumen | Kapasitas, jenis/ukuran file, preview, folder/ACL, storage lokal/S3, backup bersama database |
| O14 | Pembelajaran | Relasi siswa/login, guru pengampu, akses materi per kelas/mapel dan kebijakan publikasi |
| O15 | Histori | Kriteria formal keterbandingan versi, label UI, format laporan/ekspor |
| O16 | Retensi/privasi | Consent/notice, penghapusan, retensi pasca keluar, siapa approve, backup expiry, minimum audit |
| O17 | Deployment | Domain/TLS, runtime VPS, Docker prod, DB/storage, secret, email, CI/CD, backup/rollback/restore, target performa |
| O18 | UAT | PIC, instrumen sintetis, acceptance tiap modul, jadwal aktual/persetujuan rilis |

## 16. Sumber dan catatan provenance

Sumber dibaca pada 20 Desember 2026:
1. `PRODUCT_DECISIONS.md` (17 Nov): keputusan produk awal, aturan empat role, attempt tahunan, scoring baseline, versioning dan retensi. Bagian Inertia sudah superseded.
2. `LARAVEL_POSTGRESQL_RUNBOOK.md`: runbook November untuk starter Inertia; hanya prinsip umum PostgreSQL/QA/privacy/deployment yang dipertahankan. Bukan arsitektur autentikasi atau frontend terbaru.
3. `README.md`: peta dokumen dan arsip v15 pada repo lama.
4. `Proposal_Talent_Journey_Algiva_2.xlsx`, sheet Proposal, baris 9–79: fitur legacy, matriks role, ruang lingkup awal. Proposal November tidak menggantikan revisi Desember.
5. `IMG-20261123-WA0008.jpg`: foto sebagian tabel ABS; hanya bukti bagian yang terlihat, bukan formula/indikator lengkap.
6. [Proposal_AlGiva_Bitcode_Revisi(2).docx](https://chatgpt.com/library?file_id=libfile_5fdae982337481918f67e4e5494665ec&account_id=personal), 9 Des, hal. 2–9: perluasan scope, arsitektur BE/FE terpisah, integrasi, batasan, RAB dan estimasi 8 minggu.
7. [Laporan Tahap Perkembangan TK A Semester 1.docx](https://chatgpt.com/library?file_id=libfile_93bad84ad51881919af362727ed54d17&account_id=personal) dan [Laporan Tahap Perkembangan TK B Semester 1.docx](https://chatgpt.com/library?file_id=libfile_5ed2e17d9b70819194a3f9d3b180f5e4&account_id=personal): kategori, indikator, skala dan format laporan TK.
8. [tahapan perkembangan SD 2026(2).docx](https://chatgpt.com/library?file_id=libfile_4e1d6e4b84e08191b84ce0e95cd4d0fc&account_id=personal): SD 1–6, indikator per tingkat, legenda, format laporan.
9. Diskusi proyek 4, 9, 10, 11 dan 20 Desember: perluasan scope, konfirmasi stack, kebutuhan ABS/SD/TK, simulasi engine dan rencana workflow Codex WSL/GitHub.
10. Konfirmasi langsung pemilik 20 Desember: BE Laravel dan FE Nuxt terpisah melalui API, Laravel Sanctum dan Spatie.

Dokumen ini bukan pengganti materi butir asli, repo aktual, kontrak API, schema migration final, atau matriks permission final. File instrumen lengkap/arsip source v15 perlu tersedia juga untuk Codex saat implementasi. Tabel skema, contoh endpoint, strategi service, urutan fase rinci dan beberapa kontrol teknis adalah desain usulan untuk direview; tidak mengubah keputusan produk. Jika ada keputusan baru, catat tanggal, alasan, ruang lingkup dan dampaknya, lalu perbarui dokumen ini.

## Pembaruan modul autentikasi

O02 untuk aplikasi web diputuskan menggunakan cookie sesi Sanctum dan CSRF. Seluruh akun aktif dapat login. Pengelolaan user, role, kapabilitas dan penugasannya khusus Superadmin. Role dinamis. Setiap penugasan modul tetap memerlukan pemeriksaan izin di endpoint modul dan pembatasan objek sesuai konteks. Matriks izin awal modul bisnis belum ditetapkan.
