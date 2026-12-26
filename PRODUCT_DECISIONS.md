# Keputusan produk Talent Journey AlGiva

[Daftar PD-001–044](PROJECT_CONTEXT.md) tetap berlaku sepanjang selaras dengan arahan Task 00 berikut. Nomor di bawah melanjutkan daftar tersebut. Tahap kerja dan contoh pengujian tidak menetapkan aturan bisnis tambahan.

## Keputusan final Task 00

| ID | Aturan | Tahap |
|---|---|---|
| PD-045 | Single tenant. Tidak ada registrasi publik untuk akun internal. Pendaftaran orangtua melalui PSB mengikuti M01. | 01, 03 |
| PD-046 | Master menerima siswa langsung tanpa PSB. Kelulusan otomatis mengonversi calon menjadi siswa tanpa duplikasi dan menjaga riwayat serta relasi wali. | 02–03 |
| PD-047 | Satu Assessment Builder dinamis untuk TK A, TK B, SD kelas 1, 2, 3, 4, 5, 6 dan SDM ABS. Versikan formulir dan aturan pengolahan. | 04–09 |
| PD-048 | Admin/operator mengatur periode penilaian siswa tiap semester. Asesmen mendukung draft belum lengkap dan finalisasi. | 02, 05–07 |
| PD-049 | TK memakai BB=1, MB=2, BSH=3, BSB=4. Bintang SD bernilai internal 1–4 sesuai jumlah bintang. Dukung narasi. Perkembangan Sosial Emosional SD wajib berupa teks saat finalisasi. Tidak ada rata-rata atau ranking siswa. | 04, 06, 08–09 |
| PD-050 | Admin menugaskan Manager. Manager dapat melihat Self setelah finalisasi untuk SDM, semester dan versi yang sama pada tugasnya. Indikator sama, identitas dan jawaban penilai terpisah. Admin dapat mengatur rentang nilai ABS. | 04–05, 07 |
| PD-051 | Semester 1 Self, Semester 1 Manager, Semester 2 Self dan Semester 2 Manager masing-masing menyumbang 25% hasil tahunan ABS. Pada 09A hanya rata-rata per indikator yang disetujui. Agregasi Core Value dan keseluruhan menunggu konfirmasi. | 07–09 |
| PD-052 | Pisahkan jawaban asli dari hasil kalkulasi. Gunakan **Penilaian Belum Lengkap** tanpa skor sementara bila nilai ABS belum lengkap. Status draft/final jawaban, kelengkapan hasil dan hak publikasi adalah hal berbeda. | 06–09 |
| PD-053 | Sifat Bakat dan Potensi Kekuatan dari v15 tidak otomatis masuk ke template baru. Laporan dan metodologi interpretasi bakat dapat disempurnakan kemudian. | 04, 09 |

Untuk empat nilai final yang lengkap, skor tahunan setiap indikator ABS adalah
`0,25 × S1 Self + 0,25 × S1 Manager + 0,25 × S2 Self + 0,25 × S2 Manager`.
Bobot ini menggantikan catatan lama bahwa bobot belum ditentukan. Setiap komponen merupakan nilai asli indikator yang sama.

## Keputusan final Task 03 dan revisi pembelian tambahan

| ID | Aturan |
|---|---|
| PD-054 | Satu periode memuat penawaran per versi formulir, tingkat dan harga. Satu order dapat memuat banyak jenis dan jumlah, dengan satu tagihan dan snapshot harga. |
| PD-055 | Registrasi publik PSB memberi role Orangtua. Akun pending_payment memerlukan verifikasi email dan pembayaran sukses. Akun disabled tidak dipulihkan webhook. |
| PD-056 | Beli ulang akun pending setelah gagal atau expired memerlukan konfirmasi email, tanpa membuat akun atau profil baru. Pertahankan tagihan lama. Jangan terbitkan tagihan ulang bila pembayaran sukses atau transaksi aktif masih ada. |
| PD-057 | Pembelian tambahan memakai akun aktif. Tagihan baru tidak mengubah akses dan hak sebelumnya. Setiap unit yang dibayar menghasilkan satu formulir, tepat sekali. |
| PD-058 | Midtrans Snap sandbox secara default. Backend memeriksa signature dan Get Status. Bedakan masa transaksi, tautan, pembukaan pendaftaran dan tenggat submit. |
| PD-059 | Draf parsial diperbolehkan. Pengiriman final memvalidasi versi dan berkas, kemudian mengunci isian. Simpan dokumen privat untuk kebutuhan PSB saja. |
| PD-060 | Lulus menghubungkan atau membuat siswa dan relasi wali sekali, tanpa akun siswa dan tanpa penempatan kelas otomatis. Tidak lulus tidak mengonversi. |
| PD-061 | Refund manual di sekolah. Perubahan eksternal dicatat untuk pemeriksaan tanpa menghapus hak, arsip atau pembayaran. |

## Keputusan Task 04

| ID | Keputusan |
|---|---|
| PD-062 | Satu builder untuk TK, SD dan ABS, terpisah dari formulir PSB. Semua kategori, indikator, opsi, aturan dan penilai mengikuti versi instrumen. |
| PD-063 | Draf dapat diubah. Publikasi mengunci isi. Revisi melalui salinan baru dengan kode indikator stabil. Arsip dan penonaktifan menjaga riwayat. |
| PD-064 | Periode terpisah dari versi. Satu siklus tahunan ABS menggunakan versi dan skala yang konsisten. Skala contoh tidak menetapkan batas final. |
| PD-065 | Pratinjau tidak menyimpan jawaban. Pertahankan tabel dan formulir sederhana selama pengembangan. Penyempurnaan visual dilakukan pada tahap akhir. |

## Keputusan Task 05

| ID | Keputusan |
|---|---|
| PD-066 | Jadwal asesmen terhubung ke tahun ajaran dan semester master. Waktu pelaksanaan boleh berbeda dari batas akademik. |
| PD-067 | Penugasan siswa mengacu pada kelas, penempatan, guru penilai dan versi terbit sesuai tingkat. Satu siswa tidak mendapat tugas ganda untuk template dan semester yang sama. |
| PD-068 | Self dan Manager adalah tugas terpisah per semester dengan versi ABS yang konsisten dalam tahun ajaran. Penugasan tidak membuat akun. Self membutuhkan akun peserta terhubung. |
| PD-069 | Penilai melihat tugas eksplisit miliknya. Perubahan master tidak memindahkan tugas historis. Ganti penilai atau batalkan hanya sebelum digunakan, dengan riwayat perubahan. |
| PD-070 | Tugas tidak selesai hanya karena tenggat berlalu. Simpan draf mengubah status menjadi In Progress dan finalisasi mengubahnya menjadi Completed. |

## Keputusan Task 09A dan arah Task 09D

| ID | Keputusan |
|---|---|
| PD-071 | Gunakan empat jawaban final untuk indikator, SDM, tahun ajaran, versi instrumen dan skala yang sama. Nol yang sah tetap nilai. Draf dan jawaban kosong tidak menghasilkan skor indikator. |
| PD-072 | Pisahkan hasil dari jawaban. Simpan versi aturan dan instrumen, waktu hitung dan referensi sumber. Kalkulasi ulang tidak menimpa histori. |
| PD-073 | Menggantikan batas lama PD-017 dan PD-018. Analisis minat dan bakat SD memakai riwayat setiap semester kelas 1–5. Kelas 6 menghasilkan laporan kesimpulan tanpa asesmen perkembangan baru. Perubahan operasional ditunda hingga 09D. Pertahankan template dan seluruh histori kelas 6. Admin dapat menonaktifkan template sekarang. |

## Perlu konfirmasi pemilik sebelum menerapkan bagian terkait

| ID | Tahap | Pertanyaan terbuka |
|---|---|---|
| Q1 | 01 | Apa matriks izin per tindakan, cara penyediaan akun pertama, masa berlaku token dan mekanisme pemulihan akun? |
| Q2 | 02–03 | Identitas apa yang menentukan kecocokan siswa lintas jalur? Siapa yang menyelesaikan kecocokan ambigu? Apa aturan perpindahan kelas dan periode tumpang tindih? |
| Q3 | 03 | Berapa biaya setiap penawaran, berkas wajib, tahapan seleksi dan siapa yang menetapkan atau membatalkan kelulusan? |
| Q4 | 04–06 | Di mana sumber resmi indikator sembilan template, kewajiban tiap butir dan variasi per penilai? Bagaimana menangani pergantian penilai, penutupan periode dan koreksi setelah final? |
| Q5 | 04, 07, 09 | Berapa batas awal dan langkah skala ABS? Bagaimana agregasi Core Value dan keseluruhan, perlakuan kelompok berbeda ukuran, pembulatan dan interpretasi? Bagaimana pemetaan riwayat minat dan bakat untuk 09D? |
| Q6 | 08–09 | Siapa penerima rekap ABS, apa format ekspor, pengesahan, retensi, dan metode membandingkan versi? Apakah instrumen lama akan dipakai dan dengan interpretasi apa? |

Jangan menganggap nilai kosong sebagai nol atau membagi ulang bobot tanpa keputusan. Catat jawaban pemilik beserta dampaknya pada versi dan pengujian di dokumen ini.
