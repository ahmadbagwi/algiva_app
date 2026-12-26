# Rencana pengembangan Talent Journey AlGiva

Urutan kerja yang diusulkan untuk M00–M03 dan M06. Lihat [keputusan dan pertanyaan Q1–Q6](PRODUCT_DECISIONS.md) dan [status aktual](DEVELOPMENT_PROGRESS.md). Nomor dependensi menunjukkan hasil tahap yang diperlukan. Task 01–08 selesai. Tahap 09 dibagi menjadi empat bagian.

Untuk setiap tahap, gunakan data sintetis, uji API langsung dan alur Nuxt, lalu catat hasil sesuai [AGENTS.md](AGENTS.md). Uji integritas dan konkurensi di PostgreSQL tes terpisah. Selesaikan pertanyaan yang memengaruhi perilaku sebelum menerapkannya.

## 01 · Autentikasi dan RBAC — M00

**Dependensi** — Task 00, instruksi mulai, Q1.

- [x] Siapkan Sanctum bearer, login tunggal, logout, pencabutan token dan pengelolaan akun internal.
- [x] Terapkan Spatie, Policies dan batas relasi pada query. Hubungkan klien Nuxt untuk browser dan SSR.

**Kriteria penerimaan** — Akun multirole memperoleh akses sesuai izin dan relasi. API menolak akun nonaktif, token tidak sah dan pembuatan akun internal oleh publik.

**Uji** — Login dari dua halaman melalui endpoint sama. Cabut token lalu ulangi permintaan dan harapkan 401. Coba tindakan tanpa izin dan pastikan data tidak berubah. Uji kembali akses lintas anak saat tahap 02.

## 02 · Master data — M00

**Dependensi** — 01 dan Q2.

- [x] Kelola jenjang, kelas, tahun ajaran, semester dan periode asesmen oleh admin/operator.
- [x] Kelola individu, siswa langsung, relasi wali, SDM, guru, penempatan dan penugasan manager. Gunakan kode unik sementara sesuai [catatan Task 02](MASTER_DATA.md). Divisi dan akses wali ke data anak belum termasuk instruksi tahap ini.

**Kriteria penerimaan** — Siswa dapat dibuat tanpa pendaftaran. Satu wali dapat terhubung ke beberapa anak. Data dan periode hanya dapat diubah sesuai izin.

**Uji** — Buat dua anak untuk satu wali, akses anak ketiga tanpa relasi dan pastikan ditolak. Ulangi input identitas sama dan periksa tidak ada duplikat. Coba tanggal akhir sebelum awal.

## 03 · Pendaftaran Siswa Baru — M01 dan M00

**Dependensi** — 01–02, Q2–Q3 dan akses sandbox gateway.

- [x] Siapkan periode, tarif, versi formulir, halaman publik, registrasi, beli ulang dan pembelian tambahan.
- [x] Implementasikan Snap, aktivasi, formulir per unit, berkas privat dan seleksi. CMS umum tetap terpisah.
- [x] Proses notifikasi secara idempoten. Jalankan konversi otomatis saat lulus dengan transaksi dan perlindungan terhadap duplikasi.

- [ ] Selesaikan UAT WSL dengan Midtrans Sandbox, webhook HTTPS dan SMTP sekolah sesuai [panduan](PSB.md).

**Kriteria penerimaan** — Redirect saja tidak mengaktifkan akun. Kelulusan menghasilkan satu relasi ke siswa yang tepat dengan histori dan wali terjaga. Calon tidak lulus tetap tercatat tanpa konversi.

**Uji** — Tolak webhook palsu dan akses berkas wali lain. Kirim ulang webhook sah dan proses kelulusan serentak. Periksa satu pembayaran dan satu siswa. Ulangi dengan siswa yang sudah masuk lewat master serta calon tidak lulus.

## 04 · Assessment Builder — M06

**Dependensi** — 01–02, Q4 dan konfigurasi skala dari Q5. Tidak memerlukan integrasi gateway.

- [ ] Buat editor dan renderer bersama untuk kelompok, indikator, tipe jawaban, kewajiban, skala serta aturan pengolahan.
- [ ] Siapkan sembilan template PD-047. Versikan definisi formulir dan aturan secara terlacak.

**Kriteria penerimaan** — Semua template dapat dirender tanpa halaman khusus per template. Versi tanpa aturan tidak bisa digunakan. Perubahan skala atau butir mempertahankan versi lama.

**Uji** — Render dua TK, enam SD dan ABS. Pastikan kedua instrumen v15 tidak disisipkan. Ubah aturan saja lalu buka versi lama dan bandingkan skala serta indikator.

## 05 · Penugasan asesmen — M00 dan M06

**Dependensi** — 01, 02, 04 dan Q4.

- [x] Hubungkan peserta, penilai, versi formulir dan aturan dengan periode. Dukung satu siswa, pilihan siswa dan satu kelas.
- [x] Sediakan penugasan Manager oleh admin dan periksa relasi, jenjang serta periode di backend.

**Kriteria penerimaan** — Daftar tugas sesuai cakupan penilai. Struktur atasan saja tidak memberi akses Manager. Aturan kelas 6 akan diperbarui pada 09D sesuai PD-073.

**Uji** — Tugaskan kelas dan periksa siswa di kelas lain tidak ikut. Ganti ID tugas ke milik penilai lain. Tolak pembuatan tugas SMP dan pengisian di luar periode melalui API.

## 06 · Penilaian siswa — M02 dan M06

Implementasi mengikuti [Task 05 Student Assessment](STUDENT_ASSESSMENT.md) setelah penugasan tahap 05. Hasil final hanya dapat dibaca.
**Dependensi** — 04–05 dan Q4.

- [x] Terapkan kategori TK, bintang SD dan narasi sesuai PD-049 pada formulir semester.
- [x] Simpan dan lanjutkan draft. Validasi butir wajib saat finalisasi di backend.

**Kriteria penerimaan** — Draft parsial dapat dibuka kembali. Final SD memerlukan teks Sosial Emosional. Hasil menyimpan konteks penilai dan versi tanpa rata-rata atau ranking.

**Uji** — Cocokkan BB sampai BSB dengan 1–4. Terima bintang 1 dan 4, tolak 0 dan 5. Simpan narasi kosong sebagai draft, tolak final, isi narasi lalu finalkan. Buka semester berikutnya dan periksa jawaban lama.

## 07 · Penilaian SDM ABS — M03 dan M06

**Dependensi** — 04–05, Q4–Q5. Gunakan kembali alur draft dan final yang tersedia.

- [x] Sediakan Self dan Manager untuk dua semester pada indikator yang sama, dengan jawaban terpisah.
- [x] Validasi rentang versi aktif, batasi tampilan Self menurut penugasan dan tandai hasil parsial.

**Kriteria penerimaan** — Keempat komponen dapat ditelusuri ke penilai masing-masing. Manager yang ditugaskan dapat membaca Self final pada semester yang sama tanpa mengubahnya. Tampilkan Penilaian Belum Lengkap sampai keempat komponen final.

**Uji** — Simpan draft Self, lanjutkan dan finalkan. Uji kedua batas rentang serta nilai di luarnya. Bandingkan akses dua Manager berbeda. Isi tiga komponen dan periksa label serta keutuhan Self.

## 08 · Riwayat dan rekapitulasi — M02, M03 dan M06

**Dependensi** — 06–07 dan Q6 untuk akses hasil.

- [x] Sajikan riwayat per peserta, periode, penilai dan versi, rekap pelaksanaan dan empat komponen ABS.
- [x] Bandingkan hasil siswa hanya pada indikator yang sebanding.
- [ ] Rekap divisi menunggu definisi unit dan cakupan izin.
- [x] Batasi riwayat internal berdasarkan izin dan penugasan.
- [ ] Publikasi dan unduhan untuk wali menunggu kebijakan terpisah.

**Kriteria penerimaan** — Riwayat tetap dapat dibaca setelah pergantian versi atau kelulusan kelas 6 sesuai izin. Rekap tidak mencampur periode atau membuka data unit lain.

**Uji** — Bandingkan hasil lama sebelum dan sesudah perubahan template. Tolak pengunjung serta wali terkait maupun tidak terkait selama publikasi belum tersedia. Cocokkan jumlah komponen ABS dengan sumber.

## 09A · Calculation Engine Foundation — M06

**Dependensi** — Task 06–08 dan PD-051, PD-071, PD-072.

- [x] Pisahkan kalkulasi dari penyimpanan dan finalisasi jawaban.
- [x] Hitung skor indikator ABS hanya dari empat komponen final yang konsisten.
- [x] Versikan aturan dan simpan hasil terpisah. Tampilkan skor dalam detail dan riwayat ABS sesuai akses.

**Kriteria penerimaan dan uji** — Nilai 1, 2, 3, 4 menghasilkan 2,5. Hilangkan satu nilai atau gunakan draf dan periksa indikator tidak mendapat skor. Hitung ulang untuk memastikan hasil tidak ganda dan jawaban tidak berubah. Uji pemisahan akun serta regresi TK dan SD. Lihat [panduan 09A](CALCULATION_ENGINE.md).

## 09B · Calculation Methodology & Result Interpretation

**Menunggu konfirmasi kebutuhan bisnis AlGiva.** Bergantung pada 09A dan contoh resmi. Konfirmasikan agregasi kategori, keseluruhan, bobot, presisi, penanganan data parsial dan interpretasi. Uji terhadap contoh sekolah termasuk kelompok berbeda ukuran setelah metodenya disahkan.

## 09C · Report Generation & Publication

**Menunggu konfirmasi kebutuhan bisnis AlGiva.** Bergantung pada hasil yang disetujui, contoh laporan semester dan tahunan, penerima, pengesahan, ekspor serta kebijakan publikasi. Uji izin lintas divisi dan wali, termasuk pembedaan finalisasi dan publikasi. Pertahankan kategori, bintang dan narasi siswa.

## 09D · Student Talent & Interest Analysis

**Menunggu konfirmasi kebutuhan bisnis AlGiva.** Arah PD-073 sudah diputuskan. Gunakan asesmen semester kelas 1–5 untuk laporan kesimpulan minat dan bakat pada kelas 6 tanpa asesmen perkembangan baru. Konfirmasikan pemetaan, perhitungan dan interpretasi. Uji data lintas versi, semester yang hilang, pembatasan penugasan baru serta keterbacaan histori kelas 6. Jangan hapus template atau jawaban lama.
