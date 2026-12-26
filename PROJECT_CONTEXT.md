# Talent Journey Al Giva

**Acuan sekolah • 21 Desember 2026**
Sumber historis yang disebut dalam konteks awal adalah *Talent_Journey_AlGiva_PROJECT_CONTEXT.pdf*, khususnya bagian 26–28. Keputusan ini menggantikan ketentuan lama yang bertentangan, termasuk asesmen mandiri SMP pada proposal 9 Desember. Wireframe dan v15 tetap menjadi acuan visual. Penerapan metodologi lama mengikuti keputusan terbaru. Gunakan keputusan terbaru pengguna untuk lingkungan kerja dan deployment.

Talent Journey menghubungkan data sejak penerimaan siswa dengan perkembangan anak, budaya dan kinerja SDM, dokumen, materi, berita serta masukan orangtua. Satu instalasi melayani satu sekolah. Mulai dengan database kosong tanpa migrasi peserta v15.

- **FINAL** — keputusan PD-001 sampai PD-044 di bawah. Jangan mengubah keputusan tanpa persetujuan.
- **Cakupan** — uraian modul menjelaskan perilaku yang dituju. Status implementasi aktual diperiksa di repo.
- **Terbuka** — contoh teknis, data simulasi dan detail yang belum disepakati tidak menjadi aturan bisnis.

## Pembaruan Task 00

Baca [keputusan produk](PRODUCT_DECISIONS.md) bersama PD-001–044. Arahan terbaru berlaku untuk bagian yang berubah. [Roadmap](DEVELOPMENT_ROADMAP.md) membagi pekerjaan prioritas menjadi sembilan tahap dalam arsitektur yang sama. [Progres](DEVELOPMENT_PROGRESS.md) mencatat bukti implementasi.

Siswa dari master langsung maupun konversi PSB masuk ke master yang sama. Admin/operator mengatur periode semester. Satu Assessment Builder menyediakan sembilan template awal untuk siswa dan SDM. Setiap penugasan menghubungkan peserta, penilai, periode serta versi formulir dan aturan. Draft boleh belum lengkap. Pisahkan jawaban asli dari hasil perhitungan dan pertahankan riwayat saat versi berganti.

CMS di luar kebutuhan PSB, M04, M05, kinerja di luar ABS dan pengembangan lanjutan interpretasi bakat tetap tercatat dalam cakupan lama. Jadwalnya belum ditetapkan dalam sembilan tahap ini.

## Tujuh modul

| Kode | Modul | Tanggung jawab |
|---|---|---|
| M00 | Core System | Akun, akses, master data, penugasan, konfigurasi, notifikasi, audit dan CMS Berita |
| M01 | Penerimaan Siswa Baru (PSB) | Registrasi, pembayaran, berkas, seleksi dan konversi |
| M02 | Asesmen Siswa | Perkembangan SD kelas 1–5 dan laporan kesimpulan kelas 6 sesuai target 09D |
| M03 | Asesmen SDM dan Penilaian Kinerja | Budaya Al Giva (ABS), penilaian umum dan divisi |
| M04 | Pusat Data dan Dokumen | Dokumen publik dan terbatas, portofolio SDM serta materi kelas |
| M05 | Saran dan Masukan | Masukan orangtua per periode dan tindak lanjut |
| M06 | Instrumen dan Laporan | Formulir dinamis, versi, pengolahan, publikasi dan histori |

### M00 · Akun dan informasi

Superadmin mengatur akun, peran, izin dan identitas sekolah. Operator mengelola operasional, data akademik (jenjang, kelas, tahun ajaran, semester), siswa, orangtua, SDM, divisi, struktur atasan dan penugasan. Catat perubahan penting dan kirim notifikasi aktivitas serta penugasan.

Satu pengguna bisa menjadi guru, SDM, atasan dan orangtua sekaligus. Periksa izin tindakan serta hubungan dengan objek dalam setiap permintaan, termasuk daftar, ekspor dan unduhan. Contohnya, seorang atasan hanya menilai SDM yang ditugaskan kepadanya. Semua halaman login memakai endpoint yang sama.

CMS mengelola judul, slug, isi, gambar utama, kategori, penulis, tanggal terbit, status draf/terbit dan visibilitas. Gunakan CMS untuk berita publik, jadwal, syarat dan prosedur PSB serta berita dashboard sesuai audiens.

**Navigasi** — tepat di bawah header tampil empat kotak PSB, Asesmen Orangtua, Asesmen Guru / SDM dan Pusat Data. Tidak ada hero tambahan. Informasi publik memenuhi lebar halaman di bawah menu. Landing asesmen menampilkan informasi dan login langsung. Pertahankan pola visual v15 serta wireframe yang disetujui.

### M01 · Dari calon siswa ke siswa aktif

1. Registrasi publik akun internal dilarang. Orang tua mendaftar lewat PSB dengan pilihan formulir dan jumlah. Isi data calon siswa setelah pembayaran. Periode dan penawaran mengatur waktu, tingkat, versi serta tarif.
2. Backend memeriksa keaslian notifikasi pembayaran dan memprosesnya secara idempoten. Aktivasi akun mengikuti konfirmasi pembayaran. Redirect browser saja tidak membuktikan pelunasan.
3. Orangtua melengkapi profil dan berkas. Sekolah melakukan seleksi.
4. Jika lulus, konversi otomatis ke master siswa tanpa duplikasi, termasuk bila siswa sudah diinput langsung. Pertahankan histori dan relasi wali. Jika tidak lulus, simpan pendaftaran dan hasil tanpa konversi.

[Implementasi Task 03](PSB.md) memisahkan pembelian awal, beli ulang bagi akun pending melalui konfirmasi email dan pembelian tambahan bagi akun aktif. Setiap unit yang lunas memiliki pendaftaran mandiri. Keputusan transaksi mengikuti verifikasi server Midtrans Snap. Akun disabled tidak diaktifkan otomatis. Pembelian tambahan tidak menutup hak sebelumnya. Pengembalian dana diurus manual di sekolah.

Form Builder PSB memversikan field dan ketentuan berkas. Dalam lingkup Task 03, M04 hanya berupa penyimpanan privat dan metadata unggahan PSB. Akses dilakukan dari detail formulir sesuai hak. Integrasi penuh M04 dan CMS berita dijadwalkan terpisah.

Satu portal orangtua mendukung beberapa anak. Fitur yang tersedia mengikuti status masing-masing anak, penugasan dan periode.

### M02 · Perkembangan siswa

Operator menugaskan guru untuk satu siswa, beberapa siswa terpilih atau seluruh kelas. Wali terhubung melalui PSB atau master data. Pilih instrumen berdasarkan jenjang, kelas, penilai dan periode. Simpan hasil menurut siswa, versi, penilai, tahun ajaran dan semester. Jangan menghitung rata-rata atau ranking siswa. Setelah pengisian, lakukan peninjauan, pengolahan dan rekap semester.

- **Referensi prototipe, tidak otomatis digunakan pada formulir baru.** **Sifat Bakat** memakai 102 pernyataan, 34 tema dan tujuh sifat dominan. **Potensi Kekuatan** memakai 40 aktivitas di tujuh area dengan Enjoy dan Easy. Jika penggunaannya disetujui, pertahankan pemetaan, tampilan dan perilaku asli v15 yang terverifikasi. Jangan menebak aturan kesimpulan profil atau menyamakan instrumen guru dengan orangtua.
- **TK A/B** mencakup bahasa, logika berpikir, kemandirian dan sosialisasi, serta sensori motor dengan subkategori. BB berarti Belum Berkembang, MB Mulai Berkembang, BSH Berkembang Sesuai Harapan, BSB Berkembang Sangat Baik.
- **Template SD 1–6 yang tersedia** mencakup literasi, numerasi, motorik dan sosial emosional. Bintang 1–4 berarti Belum Berkembang, Mulai Berkembang, Cukup Berkembang dan Berkembang. Bagian D sosial emosional berupa narasi wajib guru tanpa skor otomatis. Indikator berbeda menurut jenjang.
- **Target 09D** menggunakan riwayat asesmen setiap semester SD kelas 1–5. Kelas 6 menerima laporan kesimpulan minat dan bakat tanpa asesmen perkembangan baru. Metode pemetaan, perhitungan dan interpretasi menunggu konfirmasi AlGiva. Operasi kelas 6 tetap seperti sebelumnya hingga 09D. Admin dapat menonaktifkan template tanpa menghapus data.
- **Setelah kelas 6** pertahankan akses histori sesuai izin. Jika melanjutkan ke SMP Al Giva, sistem memberi notifikasi kepada operator/guru untuk aktivasi akun manual. Siswa dapat mengakses materi dan data yang diizinkan. Tolak asesmen baru termasuk melalui API.

### M03 · Budaya dan kinerja SDM

Guru dan non-guru menggunakan instrumen umum atau per divisi. ABS mengelompokkan indikator perilaku menurut budaya dan nilai Akhlak, Learning, Giving, Inspiring dan Visionary. Lengkapi indikator dari sumber sekolah karena contoh terpotong. Absensi di luar cakupan.

SDM mengisi Self dan atasan yang ditugaskan mengisi Manager dengan jawaban terpisah. Admin menugaskan Manager yang dapat melihat Self. Referensikan indikator dan versi yang sama, pisahkan jawaban dan identitas penilai. Tampilkan rekap kedua penilai per semester dan hasil tahunan sesuai rumus yang disetujui. Pada 09A rata-ratakan empat komponen final per indikator, masing-masing berbobot 25%. Jika ada nilai kosong, tampilkan Penilaian Belum Lengkap tanpa skor sementara. Agregasi Core Value dan keseluruhan menunggu persetujuan di 09B.

### M04 · Akses berkas

| Berkas | Pengelolaan dan akses |
|---|---|
| Publik | Pengelola berwenang memublikasikan untuk pengunjung tanpa login |
| PSB | Orangtua mengunggah saat pendaftaran. Setelah itu hanya lihat/unduh sesuai izin |
| Portofolio SDM | Pemilik mengelola pendidikan, sertifikat, keahlian dan bukti. Akses atasan memerlukan izin Superadmin |
| Materi | Guru mengunggah dan menghubungkan materi ke kelas. Akses siswa dibatasi pada kelas terkait |
| Internal | Periksa permission dan relasi untuk setiap operasi |

Validasi ukuran, ekstensi dan MIME di server. Tampilkan batas pada frontend. Hindari URL publik langsung untuk berkas sensitif. Jelaskan pengelolaan dan retensi data di halaman Kebijakan Privasi.

### M05 · Masukan orangtua

Operator membuka periode. Orangtua mengirim dari dashboard. Backend memvalidasi periode aktif dan batas pengiriman, termasuk saat formulir lama masih terbuka. Pengelola berwenang meninjau, mencatat status diterima/ditinjau dan menyimpan histori evaluasi. Tanggal simulasi tidak menjadi jadwal tetap.

### M06 · Instrumen dan laporan

Satu mesin asesmen dinamis melayani M02 dan M03. Pengelola berwenang mengatur target, penilai, periode, kelompok, subkelompok, indikator, tipe jawaban, skala, bobot, rumus dan interpretasi. Gunakan renderer bersama tanpa tabel atau halaman khusus per formulir. Dukung kategori, bintang, angka dan narasi yang dapat dikecualikan dari skor.

Instrumen hanya dapat dipakai setelah aturan pengolahan tersedia. Perubahan membuat versi baru. Pertahankan versi lama, jawaban, hasil dan rekomendasi historis. Bandingkan hanya instrumen yang sebanding menurut aturan yang disetujui. Laporan mencakup histori siswa, kesimpulan bakat dan minat, rekap semester, kelas, divisi, SDM serta hasil tahunan.

**Izin mengisi terpisah dari izin melihat hasil.** Matriks publikasi hasil siswa berikut berbeda dari akses dokumen publik M04.

| Pengguna | Private | Public internal |
|---|---|---|
| Pengelola berwenang | Ya | Ya |
| Orangtua terkait atau guru yang ditugaskan | Tidak | Ya |
| Pengguna tanpa relasi atau pengunjung internet | Tidak | Tidak |

## Keputusan FINAL · PDF bagian 26

| ID | Keputusan sekolah |
|---|---|
| PD-001 | Aplikasi single tenant. |
| PD-002 | Backend Laravel. |
| PD-003 | Frontend Nuxt.js. |
| PD-004 | Database PostgreSQL. |
| PD-005 | Tidak menggunakan Inertia.js. |
| PD-006 | FE dan BE berkomunikasi melalui REST API. |
| PD-007 | Authentication Laravel Sanctum dengan token. |
| PD-008 | Role dan permission Spatie Laravel Permission. |
| PD-009 | Satu akun dapat memiliki beberapa role. |
| PD-010 | Hak akses mempertimbangkan permission dan relasi data. |
| PD-011 | Semua halaman login menggunakan endpoint autentikasi sama. |
| PD-012 | Calon siswa lulus dikonversi menjadi master siswa. |
| PD-013 | PSB menggunakan payment gateway. |
| PD-014 | Satu orangtua dapat memiliki beberapa anak. |
| PD-015 | Guru ditugaskan per siswa atau per kelas. |
| PD-016 | Instrumen orangtua dan guru dapat berbeda. |
| PD-017 | Diperbarui oleh PD-073. Pada 09D asesmen perkembangan berakhir di kelas 5 SD. |
| PD-018 | Pada 09D gunakan histori kelas 1–5 untuk laporan kesimpulan di kelas 6. |
| PD-019 | Aktivasi akun SMP manual operator/guru berdasarkan notifikasi. |
| PD-020 | Asesmen SDM dan kinerja guru satu modul. |
| PD-021 | Self dan Manager memakai indikator sama, jawaban terpisah. |
| PD-022 | Instrumen SDM umum atau per divisi. |
| PD-023 | Formulir asesmen dinamis. |
| PD-024 | Setiap instrumen wajib memiliki aturan pengolahan hasil. |
| PD-025 | Instrumen mendukung versioning. |
| PD-026 | Histori tidak boleh berubah akibat pembaruan instrumen. |
| PD-027 | TK menggunakan BB, MB, BSH, BSB. |
| PD-028 | SD menggunakan rating 1-4 bintang. |
| PD-029 | Sosial emosional SD berupa narasi manual. |
| PD-030 | Hasil mendukung Private dan Public internal. |
| PD-031 | Pusat Data mendukung dokumen publik tanpa login. |
| PD-032 | SDM mengelola portofolio pribadi. |
| PD-033 | Izin atasan terhadap portofolio diatur Superadmin. |
| PD-034 | Guru unggah materi dan hubungkan ke kelas. |
| PD-035 | Orangtua tidak direct upload ke Pusat Data di luar PSB. |
| PD-036 | Periode masukan diatur operator. |
| PD-037 | Validasi periode dan batas pengiriman di backend. |
| PD-038 | CMS Berita fasilitas standar Core System. |
| PD-039 | Informasi PSB dikelola melalui CMS. |
| PD-040 | Absensi di luar scope. |
| PD-041 | Desain mengacu v15 dan wireframe disetujui. |
| PD-042 | Penyesuaian tidak keluar dari modul proposal disetujui. |
| PD-043 | Business logic utama di backend. |
| PD-044 | Development dan deployment menggunakan Docker. |

## Arsitektur dan operasi

- Laravel sebagai monolit modular menangani autentikasi, izin, pembayaran, periode, validasi, scoring dan akses data. Nuxt/Vue terpisah menangani antarmuka dan mengonsumsi REST JSON. Gunakan PostgreSQL untuk aplikasi. Hindari Inertia, Blade sebagai frontend utama, Cloudflare Workers, SQLite/D1 sebagai database aplikasi dan autentikasi ChatGPT.
- Laravel Sanctum menerima `Authorization: Bearer <access_token>`. Gunakan hashing Laravel, penyimpanan token aman, kedaluwarsa dan pencabutan. Spatie Laravel Permission dilengkapi Laravel Policies, middleware dan pembatasan query menurut relasi. Validasi status akun, objek dan periode di backend.
- Batasi CORS, terapkan rate limit yang relevan dan gunakan status HTTP, pagination serta format error konsisten. Jaga integritas dengan transaksi, foreign key, constraint unik dan audit. Jangan simpan kredensial di Git.
- Lokasi WSL `~/web/algiva_app/`. Repo saat ini memuat `algiva_app_backend/` dan `algiva_app_frontend/`. Ikuti [AGENTS.md](AGENTS.md) dan [README.md](README.md) untuk sinkronisasi GitHub, pengujian Docker lokal dan deployment setelah persetujuan. VPS dev dan production menggunakan Docker, Nginx Proxy Manager dalam container, DNS Cloudflare dan HTTPS. Pisahkan database, file dan secret antarlingkungan. Uji pemulihan backup.

## Detail terbuka dan rancangan

- Gateway PSB menggunakan Midtrans Snap. Tarif, isi formulir resmi, syarat dan keputusan operasional Q2–Q3 masih perlu penetapan sekolah.
- Batas numerik skala ABS yang dapat diatur admin, detail agregasi dan pembulatan, indikator lengkap divisi, rumus kesimpulan bakat/minat, format laporan dan pengesahan perlu konfirmasi atau verifikasi sumber asli.
- Batas penyimpanan mengikuti konfigurasi server. Mekanisme penyimpanan dan kebijakan retensi belum final.
- Versi framework serta susunan repo yang berjalan merupakan kondisi implementasi saat ini. Struktur folder, ERD, migrasi, nama tabel, contoh konfigurasi dan kontrak endpoint seperti `/api/v1/` di PDF masih rancangan.
- Estimasi 12 minggu bersifat indikatif. Prioritaskan Core System dan mesin asesmen sebagai fondasi. Jadwal aktual mengikuti kesiapan instrumen, akses gateway dan UAT.

## Kriteria selesai

Tunjukkan integrasi frontend dan backend serta hasil uji yang relevan dengan perubahan. Gunakan data sintetis.

1. Uji satu akun dengan beberapa peran serta penolakan akses lintas anak, kelas dan divisi, termasuk manipulasi ID.
2. Uji PSB sampai konversi, cabang tidak lulus dan pengiriman ulang webhook tanpa pembayaran atau konversi ganda.
3. Uji instrumen baru tanpa kode khusus, kategori TK, bintang dan narasi SD, pemisahan Self/Manager, scoring sesuai aturan serta histori setelah perubahan versi.
4. Uji kedua status publikasi, rekap setelah kelas 6, aktivasi SMP manual dan penolakan asesmen baru.
5. Uji unggah dan unduh sesuai izin, periode masukan, batas pengiriman serta visibilitas CMS.
6. Verifikasi kesesuaian visual, UAT sekolah, HTTPS dan pemulihan database serta file sebelum rilis terkait.
