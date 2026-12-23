# BUKU PEDOMAN PENGGUNAAN PELITA

**PELITA - Pelayanan & Lihat Tamu**
Sistem Operasional Pelayanan Statistik Terpadu (PST) BPS Kabupaten Jember

| Metadata | Keterangan |
| :--- | :--- |
| Judul dokumen | Buku Pedoman Penggunaan PELITA |
| Instansi | Badan Pusat Statistik Kabupaten Jember |
| Unit pengelola | Tim Pelayanan Statistik Terpadu (PST) |
| Versi aplikasi | 2.1.0 |
| Versi dokumen | 1.1.0 |
| Periode acuan | Tahun 2026-2027 |
| Tanggal penyusunan | 23 Desember 2026 |
| Status | Draf untuk verifikasi Ketua/Koordinator PST |
| Penandatangan | [LENGKAPI: nama dan gelar Kepala BPS Kabupaten Jember] |
| NIP | [LENGKAPI: NIP pejabat penandatangan] |

---

## Kata Pengantar

Puji syukur kami panjatkan kepada Tuhan Yang Maha Esa atas tersusunnya Buku Pedoman Penggunaan PELITA. PELITA (Pelayanan & Lihat Tamu) adalah aplikasi web milik BPS Kabupaten Jember yang memadukan pencatatan kunjungan, antrian, survei kepuasan, penjadwalan piket, serta pengelolaan permohonan layanan PST dalam satu tempat.

Buku pedoman ini disusun agar setiap pengguna, baik pengunjung, petugas piket, anggota tim teknis, Ketua/Koordinator PST, maupun administrator, dapat menggunakan aplikasi secara konsisten. Seluruh nama menu, tautan, tabel, status, dan angka SLA dalam dokumen ini mengacu pada kode sumber aplikasi yang berlaku pada saat penyusunan.

Kritik dan saran untuk penyempurnaan dokumen ini dapat disampaikan kepada Tim PST BPS Kabupaten Jember.

Jember, 23 Desember 2026

Tim PST BPS Kabupaten Jember

---

## Ringkasan Eksekutif

PELITA adalah front-office digital kantor BPS Kabupaten Jember sekaligus back-office operasional Tim PST. Aplikasi mencakup tiga kelompok kemampuan:

1. Layanan pengunjung: buku tamu, antrian layanan, dan Survei Kepuasan Masyarakat (SKM).
2. Operasional PST: jadwal piket harian P1 (utama) dan P2 (backup/online), log permohonan multi-kanal, catatan konsultasi beserta lampiran, serta tracking surat permintaan data OPD.
3. Monitoring dan pelaporan: dashboard SLA, verifikasi Ketua/Koordinator, rekap MPH bulanan, dan ekspor CSV.
4. Kepatuhan dan evaluasi: log serta wadah jawaban Humas, PPID dengan SLA UU KIP, checklist Halo KIP dengan simulasi SAQ, PEKPPP 58 item, dan POTIK dua lokus dengan kalkulator IPotik.

Aplikasi tidak menduplikasi layanan nasional dan provinsi. Portal PST BPS RI (pst.bps.go.id) dan HaloPST BPS Jawa Timur (halopst.web.bps.go.id) tetap menjadi kanal resmi untuk SSO, Silastik, Data Mikro, Pencarian Data, Chat AI AIDA, dan telekonsultasi. PELITA menautkan keduanya sebagai Quick Links dan berfokus pada operasional layanan di Jember.

Pada versi ini, seluruh pengujian otomatis lulus: 252 dari 252 asersi tanpa kegagalan.

---

## Bab I - Pendahuluan

### 1.1 Latar Belakang

Pelayanan Statistik Terpadu (PST) di kantor BPS Kabupaten Jember melayani permintaan data, konsultasi statistik, publikasi, perpustakaan, serta permohonan dari organisasi perangkat daerah (OPD). Sebelum PELITA, pencatatan masih terpisah pada berkas Excel dan Word, sehingga rekap SLA, pembagian piket, dan bukti konsultasi sulit ditelusuri.

PELITA menyatukan pencatatan tersebut dalam satu basis data dengan dukungan dua mesin basis data, yaitu MySQL dan SQLite. Dengan demikian, data kunjungan, tiket permohonan, jadwal piket, dan bukti konsultasi dapat direkap secara konsisten.

### 1.2 Maksud dan Tujuan

Maksud penyusunan pedoman ini adalah menyediakan acuan penggunaan PELITA bagi seluruh peran di Tim PST. Tujuannya:

1. Menjelaskan struktur menu dan alur kerja aplikasi.
2. Menyeragamkan istilah, status, dan perhitungan SLA.
3. Menjadi rujukan pelatihan petugas piket dan administrator.
4. Mendukung audit bukti layanan dan pelaporan MPH bulanan.

### 1.3 Ruang Lingkup Pengguna

| Peran | Kebutuhan utama | Hak akses utama |
| :--- | :--- | :--- |
| Pengunjung / konsumen | Mengisi buku tamu, mengambil antrian, mengisi SKM, melihat petugas piket | Halaman publik |
| Petugas Piket P1 (utama) | Menjaga meja tatap muka, mencatat tiket, konsultasi, surat | Admin PST |
| Petugas Piket P2 (backup/online) | Memantau Halo PST, Silastik, WhatsApp, email | Admin PST |
| Tim teknis (Sosial, Produksi, Distribusi, Nerwilis, IPDS, Umum) | Menerima eskalasi dan memberi konfirmasi substansi | Admin PST |
| Ketua/Koordinator PST | Memverifikasi tiket dan jadwal, memantau SLA/MPH | Admin PST + verifikasi |
| Administrator | Mengelola pengguna, data master, migrasi, backup, sinkronisasi | Admin penuh |

### 1.4 Dasar Pelaksanaan

1. Struktur Organisasi dan Tata Kerja BPS Kabupaten Jember.
2. SK Tim PST BPS Kabupaten Jember Tahun 2027 beserta matriks piketnya.
3. Kebutuhan layanan PST: respon awal maksimal 1 hari kerja dan konfirmasi teknis maksimal 2 hari kerja.
4. Dokumentasi teknis aplikasi PELITA: TECHNICAL_SPEC.md dan docs/MODUL_PST.md.

### 1.5 Posisi PELITA dalam Ekosistem Layanan

| Kanal | Pengelola | Fungsi |
| :--- | :--- | :--- |
| pst.bps.go.id | BPS RI | SSO, Silastik, Data Mikro, layanan statistik nasional |
| halopst.web.bps.go.id (mfd 3500/3509) | BPS Provinsi Jawa Timur | Pencarian Data, Chat AI AIDA, Telekonsultasi |
| pelita.bpsjember.my.id | BPS Kabupaten Jember | Front-office kantor, piket, log permohonan, konsultasi, surat OPD, MPH |

PELITA tidak menggantikan kanal nasional dan provinsi. PELITA adalah sistem operasional kantor yang menautkan kanal tersebut melalui Quick Links pada halaman utama.

---

## Bab II - Konsep, Definisi, dan Kamus Status

### 2.1 Istilah Dasar

| Istilah | Definisi |
| :--- | :--- |
| PST | Pelayanan Statistik Terpadu, unit layanan statistik di kantor BPS |
| Front-office | Layanan langsung kepada pengunjung: buku tamu, antrian, SKM, informasi piket |
| Back-office | Pengelolaan internal: tiket, konsultasi, surat, verifikasi, rekap |
| P1 | Petugas Utama piket, bertugas di meja tatap muka PST |
| P2 | Petugas Backup/Online, menangani Halo PST, Silastik, WhatsApp, dan email |
| PIC | Person in Charge, pegawai PST yang bertanggung jawab atas tiket atau surat |
| SKM | Survei Kepuasan Masyarakat atas layanan yang diterima |
| SLA | Service Level Agreement, batas waktu layanan |
| MPH | Matriks Peran Hasil, rekap kinerja bulanan per anggota tim |
| Hari kerja | Senin sampai Jumat; Sabtu dan Minggu tidak dihitung |
| Humas | Unit komunikasi publik yang menangani DM, email, PPID, dan SP4N-LAPOR! |
| PPID | Pejabat Pengelola Informasi dan Dokumentasi sesuai UU KIP |
| DIP / DIK | Daftar Informasi Publik / Informasi Dikecualikan |
| SAQ | Self Assessment Questionnaire penilaian Keterbukaan Informasi Publik |
| PEKPPP | Pemantauan dan Evaluasi Kinerja Penyelenggaraan Pelayanan Publik |
| POTIK | Pojok Statistik, layanan statistik di kampus mitra |
| IPotik | Indeks Pojok Statistik dengan skala 0-4 |

### 2.2 Peran dalam SK Tim PST

Tabel 2.1 Peran SK pegawai PST

| Peran SK | Makna operasional |
| :--- | :--- |
| Penanggung Jawab | Pimpinan tertinggi, tidak dijadwalkan piket |
| Ketua Tim PST | Ketua operasional, verifikator utama |
| Koordinator | Pengatur jadwal, verifikator, penghubung lintas unit |
| Anggota Tim Inti | Layanan langsung, online, penyiapan data, mutu, atau PPID |
| Anggota / Petugas Piket | Mengikuti jadwal P1/P2 harian |
| Dikecualikan | Tidak dijadwalkan piket (Kasubbag Umum, Bendahara, di luar pool, sakit) |

Sumber: classes/PiketPst.php (konstanta PERAN_SK) dan matriks piket 2027.

### 2.3 Kanal Layanan pada Log Permohonan

Tabel 2.2 Kanal layanan permohonan

| Kanal | Penjelasan |
| :--- | :--- |
| Tatap Muka | Kunjungan langsung ke meja PST |
| Halo PST | Permintaan melalui Halo PST |
| PST RI | Permintaan melalui kanal PST RI / Silastik |
| WhatsApp | Pesan WhatsApp PST |
| Email | Surel resmi bps3509@bps.go.id |
| Surat OPD | Surat resmi dari OPD atau instansi |
| Humas-PPID | Permintaan melalui Humas/PPID |

Sumber: classes/PermohonanLayanan.php (konstanta KANAL).

Catatan: kanal konsultasi pada modul catatan konsultasi berbeda, yaitu Tatap Muka, Halo PST, WhatsApp, Telekonsultasi, dan Email.

### 2.4 Jenis Layanan dan Tim Teknis

Tabel 2.3 Jenis layanan dan tim teknis

| Kelompok | Nilai |
| :--- | :--- |
| Jenis layanan | Konsultasi, Permintaan Data, Publikasi, Rekomendasi, Lainnya |
| Tim teknis | PST, Sosial, Produksi, Distribusi, Nerwilis, IPDS, Umum |
| Status SKM | Belum, Sudah |

Sumber: classes/PermohonanLayanan.php.

### 2.5 Kamus Status

Tabel 2.4 Status pada modul PST

| Modul | Status | Arti |
| :--- | :--- | :--- |
| Permohonan | Belum | Tiket baru dicatat |
| Permohonan | Proses | Sedang ditangani petugas atau tim teknis |
| Permohonan | Selesai | Sudah dituntaskan, tanggal selesai terisi |
| Permohonan | Tertunda | Menunggu informasi atau pihak lain |
| Verifikasi tiket | Belum | Belum diperiksa Ketua/Koordinator |
| Verifikasi tiket | Terverifikasi | Diterima sebagai bukti sah |
| Verifikasi tiket | Perlu Revisi | Dikembalikan untuk perbaikan |
| Piket | terjadwal | Jadwal sudah ditetapkan |
| Piket | selesai | Petugas menjalankan piket |
| Piket | libur | Tidak ada layanan pada tanggal tersebut |
| Verifikasi piket | Belum, Terverifikasi | Status verifikasi jadwal |
| Surat OPD | Masuk | Surat diterima dan dicatat |
| Surat OPD | Diproses | Sedang dihimpun datanya |
| Surat OPD | Dibalas | Nomor dan tanggal balasan dicatat |
| Surat OPD | Selesai | Proses ditutup |

Sumber: classes/PermohonanLayanan.php, classes/PiketPst.php, classes/SuratPermintaanData.php.

### 2.6 Aturan Perhitungan SLA

1. Respon awal permohonan: 1 hari kerja setelah tanggal masuk.
2. Eskalasi ke tim teknis: 2 hari kerja setelah tanggal masuk.
3. Surat permintaan data OPD: 5 hari kerja setelah tanggal diterima (dapat diubah manual).
4. Sabtu dan Minggu dilewati.

Contoh: permohonan masuk Jumat pukul 09.00. Batas respon awal adalah Senin pukul 09.00 karena Sabtu dan Minggu bukan hari kerja.

Indikator SLA pada aplikasi:

| Indikator | Makna |
| :--- | :--- |
| Aman | Sisa waktu lebih dari 1 hari |
| Mendekati batas | Sisa waktu 1 hari atau kurang |
| Lewat SLA | Batas waktu sudah terlewati |
| Selesai tepat waktu | Dituntaskan sebelum batas |
| Selesai melewati SLA | Dituntaskan setelah batas |

### 2.7 Kanal dan Status Humas

Tabel 2.5 Kanal, status, dan SLA Humas

| Kelompok | Nilai |
| :--- | :--- |
| Kanal masuk | Instagram DM, Komentar IG, Facebook, TikTok, YouTube, Email Resmi, PPID, SP4N-LAPOR! |
| Kategori | Permintaan Data, Korespondensi, Informasi Publik, Pengaduan, Konsultasi, Lainnya |
| Diteruskan ke | PST / Tim PLS, PPID, SP4N-LAPOR!, Kasubbag Umum / Pimpinan, Tim Teknis |
| Status | Menunggu, Proses, Dijawab, Diteruskan, Selesai |
| SLA | 2 jam kerja untuk DM/komentar media sosial; 1 hari kerja untuk Email Resmi, PPID, SP4N-LAPOR! |
| Status FAQ | Aktif, Nonaktif |

Sumber: classes/HumasPengaduan.php dan classes/HumasFaq.php.

### 2.8 PPID dan Halo KIP

Tabel 2.6 Status dan SLA PPID

| Kelompok | Nilai |
| :--- | :--- |
| Kanal permohonan | Portal PPID, Email Resmi, Tatap Muka, Surat Dinas, Terusan Humas, SP4N-LAPOR! |
| Klasifikasi | DIP, DIK, Belum Ditentukan |
| Unsur pelaksana | PPID, PIKS, IDD, Administrasi Keuangan |
| Status permohonan | Diterima, Registrasi, Diproses, Perpanjangan, Dijawab, Ditolak Sebagian/Seluruhnya, Keberatan, Selesai |
| SLA registrasi | +3 hari kerja |
| SLA jawaban | +10 hari kerja |
| Perpanjangan | +7 hari kerja, sekali saja, total maksimal 17 hari kerja |
| Status bukti Halo KIP | Kosong, Sebagian, Lengkap, Perlu Pemutakhiran |
| Prioritas audit | OK, P0, P1, P2 |

Sumber: classes/PpidPermohonan.php dan classes/KipChecklist.php. Rincian keberatan mengikuti ringkasan workbook PPID 2027: keberatan diajukan pemohon maksimal 30 hari kerja, jawaban Atasan PPID maksimal 30 hari kerja, dan sengketa ke Komisi Informasi maksimal 14 hari kerja.

### 2.9 PEKPPP

Tabel 2.7 Enam aspek PEKPPP

| Aspek | Nama | Jumlah item |
| :--- | :--- | :--- |
| 1 | Kebijakan Pelayanan | 10 |
| 2 | Profesionalisme SDM | 10 |
| 3 | Sarana dan Prasarana | 10 |
| 4 | Sistem Informasi Pelayanan Publik (SIPP/SIPPN) | 10 |
| 5 | Konsultasi dan Pengaduan | 11 |
| 6 | Inovasi Pelayanan Publik | 7 |
| | Total | 58 |

Status kelengkapan: Belum Ada, Draf, Lengkap & Terverifikasi.

Sumber: classes/PekpppChecklist.php dan sql/2026-12-23_add_pekppp_p5.sql.

### 2.10 POTIK

Tabel 2.8 Dua lokus dan skala IPotik

| Kelompok | Nilai |
| :--- | :--- |
| Lokus | UMJ (UM Jember), ITSM (ITS Mandala) |
| Butir | 33 butir per lokus, total 66 baris |
| Dimensi | Kelembagaan, Aksesibilitas, Kualitas SDM, Efektivitas Kegiatan, Kolaborasi |
| Aspek | 10 aspek penilaian |
| Status bukti | Belum (0,00), Sebagian (0,50), Lengkap (1,00) |
| Skor IPotik | Skala 0,00-4,00 |
| Zona | Hijau >= 2,67; Kuning 1,34-2,66; Merah < 1,34 |
| Status MoU/PKS | Belum, Draft, Aktif, Kedaluwarsa |
| Status PSV | Belum Entri, Sudah Entri, Perlu Perbaikan |
| Status QC | Belum QC, Lolos QC, Perlu Perbaikan |

Sumber: classes/PotikManager.php dan sql/2026-12-23_add_potik_p6.sql.

---

## Bab III - Panduan Front-Office (Pengunjung)

### 3.1 Akses Halaman Utama

Buka alamat aplikasi PELITA di peramban. Halaman utama menampilkan fitur layanan dalam kartu: Isi Buku Tamu, Survei Kepuasan, Halo PST, dan Survei Kebutuhan Data. Statistik kunjungan hari ini dan persentase kepuasan ditampilkan pada bagian atas. QR code pada halaman pembuka dapat dipindai untuk akses daring.

### 3.2 Mengisi Buku Tamu

1. Klik kartu Isi Buku Tamu.
2. Pilih Tujuan Kunjungan (Perpustakaan Tercetak, Perpustakaan Digital, Penjualan Publikasi, Konsultasi Statistik, Data Mikro, Rekomendasi Kegiatan Statistik, atau Lainnya).
3. Isi orang yang ditemui dan detail keperluan bila ada.
4. Isi Nama Lengkap, Instansi/Perusahaan, Nomor Telepon/WhatsApp, dan email (opsional).
5. Klik Dapatkan Nomor Antrian.

Data yang wajib diisi adalah Nama Lengkap, Instansi, Nomor Telepon/WhatsApp, dan Tujuan Kunjungan. Nomor HP harus berformat Indonesia, misalnya 08xxxxxxxxxx atau 628xxxxxxxxxx. Email bila diisi harus valid.

### 3.3 Mengambil Antrian Layanan

1. Buka halaman antrian publik.
2. Pilih jenis layanan (Pelayanan Umum, Data Mikro, Penjualan Publikasi, Perpustakaan, atau Konsultasi Statistik).
3. Isi nama dan nomor HP bila diminta.
4. Catat nomor antrian yang muncul, formatnya KODE-URUT-YYMMDD, misalnya UMU-001-261223.
5. Tunggu panggilan petugas dan simpan nomor sampai layanan selesai.

Setiap layanan memiliki batas harian antrian. Bila batas tercapai, ambil antrian ditolak dan pengunjung diminta datang pada hari kerja berikutnya.

### 3.4 Mengisi Survei Kepuasan (SKM)

1. Klik kartu Survei Kepuasan.
2. Pilih penilaian: Kurang Puas, Puas, atau Sangat Puas.
3. Isi email bila ingin verifikasi (opsional).
4. Klik Kirim Penilaian.

Hasil SKM dipakai untuk indeks kepuasan pada dashboard admin.

### 3.5 Melihat Petugas Piket Hari Ini

Bagian Petugas Piket Hari Ini menampilkan P1 Utama dan P2 Backup/Online. Bila hari libur atau jadwal belum diatur, aplikasi menampilkan pesan yang sesuai. Informasi ini membantu pengunjung mengetahui petugas yang bertugas.

### 3.6 Tautan Layanan Resmi

Dua tautan disediakan:

1. Portal PST BPS RI (pst.bps.go.id) untuk Silastik dan layanan statistik nasional.
2. HaloPST Jember (halopst.web.bps.go.id/?mfd=3509) untuk Pencarian Data, Chat AI AIDA, dan telekonsultasi.

Pengunjung diarahkan ke kanal tersebut untuk kebutuhan yang bersifat nasional atau provinsi.

---

## Bab IV - Panduan Back-Office (Petugas & Koordinator)

### 4.1 Login Administrator

1. Buka halaman masuk admin (/admin/login.php).
2. Masukkan username dan password.
3. Klik Masuk.

Sesi admin dilindungi token CSRF. Bila lupa password, administrator dapat menjalankannya ulang melalui perintah di Bab V. Setelah beberapa waktu tidak aktif, sesi dapat berakhir dan pengguna diminta masuk kembali.

### 4.2 Dashboard Monitoring PST dan SLA

Halaman utama admin menampilkan:

1. Kartu statistik kunjungan: hari ini, bulan ini, total data, total survei.
2. Antrian hari ini.
3. Statistik kepuasan dan top layanan.
4. Panel Monitoring PST dan SLA Hari Ini:
   - Petugas piket hari ini (P1/P2).
   - Tiket Aktif, Mendekati SLA, Lewat SLA, dan Menunggu Verifikasi.
   - Tabel Prioritas Tindak Lanjut SLA, maksimal 8 baris, dengan tautan ke modul terkait.

Angka Mendekati SLA dan Lewat SLA menggabungkan tiket permohonan dan surat permintaan data.

### 4.3 Jadwal dan Tukar Piket

Menu Jadwal Piket menyediakan:

1. Filter bulan.
2. Ringkasan pegawai aktif, pool piket, dan jadwal bulan ini.
3. Widget piket hari ini.
4. Form tambah atau ubah jadwal (tanggal, P1, P2, status, catatan).
5. Tombol tukar P1/P2 dan hapus jadwal.
6. Pengelolaan pool pegawai: tambah, ubah, nonaktifkan, atau hapus.

Jadwal hari kerja tahun 2027 telah diimpor dari matriks SK Tim PST sebanyak 260 hari kerja dengan P1 dan P2.

### 4.4 Log Permohonan Multi-Kanal

Menu Log Permohonan digunakan untuk:

1. Menambah tiket permohonan (kanal, tanggal masuk, jenis layanan, pemohon, instansi, kontak, ringkasan, tim teknis, PIC, bukti).
2. Melihat daftar tiket dengan filter kanal, status, tim teknis, jenis layanan, PIC, rentang tanggal, dan kata kunci.
3. Mengubah status (Belum, Proses, Selesai, Tertunda), menetapkan PIC dan tim teknis, serta status SKM.
4. Melihat badge SLA dan kode tiket otomatis berformat PST-YYMMDD-XXX.

Kode tiket dibuat otomatis per tanggal masuk. Bila tiket ditautkan ke tim teknis, batas SLA awal menjadi 2 hari kerja.

### 4.5 Catatan Konsultasi dan Cetak Laporan

Menu Catatan Konsultasi digunakan untuk mencatat bukti konsultasi:

1. Tambah atau ubah catatan dengan tanggal, waktu, kanal, nama konsumen, instansi, kontak, topik, uraian layanan, tindak lanjut, dan tujuan pelayanan.
2. Pilih petugas PST atau isi nama petugas secara manual.
3. Tautkan ke tiket permohonan bila ada.
4. Unggah lampiran bukti berupa JPG, JPEG, PNG, atau PDF dengan ukuran maksimal 5 MB.
5. Klik Cetak Laporan untuk membuka laporan siap cetak atau simpan sebagai PDF.

Laporan cetak memuat kop BPS Kabupaten Jember, identitas layanan, uraian layanan, tindak lanjut, tujuan pelayanan, tanda tangan petugas, dan lampiran gambar bila tersedia.

### 4.6 Surat Permintaan Data OPD

Menu Surat Permintaan Data mencatat surat masuk dari OPD atau instansi:

1. Nomor surat masuk dan instansi pengirim wajib diisi.
2. Isi tanggal surat, tanggal diterima, perihal, daftar indikator, tim teknis, PIC, dan batas SLA.
3. Unggah arsip surat PDF.
4. Saat balasan siap, isi nomor surat balasan, tanggal balasan, dan arsip balasan, lalu ubah status menjadi Dibalas.
5. Tandai Selesai setelah proses ditutup.

Batas SLA bawaan adalah 5 hari kerja sejak tanggal diterima dan dapat disesuaikan manual.

### 4.7 Rekap MPH dan Ekspor CSV

Menu Rekap MPH & SLA menampilkan:

1. Filter bulan dan tahun (2026-2027).
2. KPI: Total Piket, Total Permohonan, Persentase Tepat SLA, Total Konsultasi, Total Surat OPD, dan Menunggu Verifikasi.
3. Tabel rekap per anggota Tim PST: P1, P2, total piket, piket selesai, terverifikasi, tiket PIC, tiket selesai, tiket lewat SLA, konsultasi, dan surat OPD.
4. Antrian verifikasi Ketua/Koordinator untuk tiket dan jadwal piket dengan tombol Verifikasi atau Perlu Revisi.
5. Tombol Ekspor CSV yang menghasilkan berkas mph-pst-YYYY-MM.csv dengan BOM UTF-8 dan sel berbahaya dinetralkan agar aman dibuka di Excel.

### 4.8 Monitoring Sinkronisasi

Menu Sync Monitor menampilkan jumlah data yang menunggu sinkronisasi, waktu sinkronisasi terakhir, status koneksi ke basis data remote, dan log terbaru. Perintah sinkronisasi dijalankan dari skrip sync_data.php pada Bab V.

### 4.9 Humas: Log Pengaduan, Wadah Jawaban, dan Kalender Konten

1. Buka menu Humas (Log & FAQ).
2. Pada tab Log & Antrean, catat pengaduan baru: waktu masuk, kanal, akun pengirim, kategori, ringkasan pesan, tujuan penerusan, PIC, dan tautan bukti.
3. Sistem menetapkan SLA 2 jam kerja untuk DM/komentar media sosial atau 1 hari kerja untuk Email Resmi, PPID, dan SP4N-LAPOR!. Batas dihitung dalam jam kerja Senin-Jumat 08.00-16.00.
4. Badge SLA menunjukkan Aman, Mendekati batas, atau Lewat SLA.
5. Isi jawaban final pada panel Kelola, lalu tekan Simpan. Gunakan tombol Salin untuk menyalin jawaban ke kanal asal.
6. Bila permintaan perlu ditangani PST, tekan Teruskan ke PST. Sistem membuat tiket permohonan kanal Humas-PPID dan mengaitkannya. Aksi ini tidak membuat tiket ganda bila ditekan ulang.
7. Pada tab Wadah Jawaban (FAQ), cari jawaban baku, tekan Salin Teks, atau tambah/ubah FAQ beserta kategori dan tautan pendukung.
8. Buka Kalender Konten untuk merencanakan konten bulanan (target 20 slot), mencatat PIC utama/backup, status, dan tautan tayang.

### 4.10 PPID (UU KIP) dan Checklist Halo KIP

1. Buka menu PPID (UU KIP).
2. Tambah permohonan: tanggal masuk, kanal, nama dan identitas pemohon, rincian informasi, klasifikasi, unsur pelaksana, PIC, dan tautan ke pengaduan Humas bila ada.
3. Sistem menghitung batas registrasi +3 hari kerja, batas jawaban +10 hari kerja, dan batas akhir.
4. Ubah status melalui panel Kelola. Untuk perpanjangan, isi alasan lalu tekan Perpanjang +7 HK. Perpanjangan hanya sekali dan total maksimal 17 hari kerja.
5. Klasifikasi DIK menandakan informasi dikecualikan dan hanya boleh diakses di area admin.
6. Buka menu Checklist Halo KIP untuk 75 item bukti dukung.
7. Perbarui status, baseline, PIC, tautan bukti, prioritas audit, status Drive, status portal PPID, dan bobot bila perlu.
8. Kartu Simulasi Skor SAQ menghitung estimasi skor dari butir Lengkap dan Sudah Tayang, jarak ke target 80,00, serta daftar prioritas P0.

### 4.11 PEKPPP (58 Item)

1. Buka menu PEKPPP (58 Item).
2. Periksa kartu 6 aspek dan skor kesiapan F-01/F-02.
3. Gunakan filter aspek, status, atau kata kunci untuk menemukan item.
4. Pada baris item, ubah status kelengkapan (Belum Ada, Draf, Lengkap & Terverifikasi), isi tautan bukti, target selesai, PIC, dan catatan verifikator.
5. Tekan Simpan. Persentase kesiapan dihitung dari item Lengkap & Terverifikasi.

### 4.12 POTIK (2 Lokus)

1. Buka menu POTIK (2 Lokus).
2. Kartu lokus menampilkan skor IPotik, zona (Hijau/Kuning/Merah), persentase kesiapan, jumlah bukti Lengkap/Sebagian/Belum, dan status MoU/PKS. Gunakan Kelola MoU/PKS untuk memperbarui nomor dan masa berlaku.
3. Pada tab Checklist IPotik, pilih lokus, lalu filter dimensi atau status. Ubah status bukti (Belum, Sebagian, Lengkap), tautan, target tanggal, dan catatan.
4. Pada tab Log Kegiatan & QC, catat kegiatan: lokus, tanggal, jenis, judul, peserta, PIC, status PSV, tanggal TTD laporan, status QC, dan bukti.
5. Tanggal TTD laporan wajib sama atau setelah tanggal kegiatan. Sistem menolak bila tanggal TTD mendahului tanggal kegiatan.
6. Skor IPotik dihitung otomatis: total (kontribusi maksimum x rasio bukti) pada skala 0-4, per aspek ternormalisasi, dan zona mengikuti ambang 2,67 dan 1,34.

---

## Bab V - Pemeliharaan dan Troubleshooting

### 5.1 Perintah Utama

Jalankan dari direktori proyek di lingkungan lokal:

| Kebutuhan | Perintah |
| :--- | :--- |
| Migrasi tabel PST (P0-P6) | php scripts/migrate_pst.php |
| Import jadwal piket 2027 | php scripts/import_jadwal_piket_2027.php |
| Import checklist Halo KIP | php scripts/import_kip_checklist_2027.php |
| Import checklist PEKPPP | php scripts/import_pekppp_2027.php |
| Import 33 butir IPotik (2 lokus) | php scripts/import_potik_2027.php |
| Inisialisasi SQLite | php scripts/init_sqlite.php |
| Backup basis data | php scripts/backup_db.php |
| Restore basis data | php scripts/restore_db.php |
| Sinkronisasi data remote | php scripts/sync_data.php |
| Reset password admin | php scripts/reset-admin-password.php admin_pelita "PasswordBaru" |
| Uji otomatis | php tests/run.php |

Sumber: direktori scripts/ dan tests/run.php.

### 5.2 Migrasi yang Aman Diulang

Skrip migrasi memeriksa keberadaan tabel dan kolom sebelum membuatnya. Jalankan berapa kali pun, tidak akan terjadi duplikasi. Bila muncul pesan Duplicate column name pada instalasi lama, periksa versi skrip migrasi yang dipakai.

### 5.3 Backup dan Restore

1. Jalankan backup sebelum migrasi atau perubahan besar: php scripts/backup_db.php.
2. Hasil backup tersimpan pada direktori backup sesuai konfigurasi skrip.
3. Restore hanya setelah backup diverifikasi: php scripts/restore_db.php.

### 5.4 Masalah Umum

| Gejala | Penyebab umum | Solusi |
| :--- | :--- | :--- |
| Koneksi database gagal | MySQL/SQLite tidak aktif atau konfigurasi salah | Nyalakan layanan basis data, periksa .env dan config/database.php |
| Tabel tidak ditemukan | Migrasi belum dijalankan | Jalankan php scripts/migrate_pst.php |
| Upload lampiran ditolak | Ekstensi, MIME, atau ukuran tidak sesuai | Gunakan JPG/JPEG/PNG/PDF maksimal 5 MB |
| Halaman admin kosong | Sesi berakhir | Login ulang di /admin/login.php |
| OpenCode gagal di cPanel | Direktori /tmp bersifat noexec | Setel TMPDIR ke $HOME/.opencode-tmp sebelum menjalankan opencode |
| Jadwal piket kosong | Import belum dijalankan | Jalankan php scripts/import_jadwal_piket_2027.php |

### 5.5 Mode SQLite untuk Pengujian Terisolasi

Pada lingkungan non-localhost, aplikasi dapat diarahkan ke SQLite melalui variabel DB_TYPE=sqlite dan DB_SQLITE_PATH. Skema lengkap tersedia pada sql/sqlite_schema.sql dan dapat diinisialisasi dengan php scripts/init_sqlite.php.

### 5.6 Verifikasi Sebelum Menyimpulkan Perubahan

1. php -l pada seluruh berkas PHP yang diubah.
2. php scripts/migrate_pst.php dua kali untuk menguji idempotensi.
3. php tests/run.php sampai 100 persen PASS.
4. Smoke test halaman admin yang berubah.

---

## Bab VI - Penutup

### Kesimpulan

PELITA menyatukan layanan front-office dan operasional PST Jember dalam satu aplikasi yang mendukung MySQL dan SQLite. Dengan struktur data yang jelas, SLA yang terukur, verifikasi berjenjang, dan pelaporan MPH, aplikasi ini membantu Tim PST menjaga kualitas layanan serta menyediakan bukti dukung yang dapat ditelusuri. Pedoman ini perlu ditinjau setiap kali ada perubahan SK Tim PST, jadwal piket, atau menu aplikasi.

Jember, 23 Desember 2026

| Mengetahui, | Menyusun, |
| :--- | :--- |
| Kepala BPS Kabupaten Jember | Ketua Tim PST |
| [LENGKAPI: nama dan gelar] | [LENGKAPI: nama dan gelar] |
| NIP. [LENGKAPI] | NIP. [LENGKAPI] |

---

## Lampiran A - Peta Halaman dan URL

Tabel A.1 Halaman publik dan admin

| Modul | URL relatif | Fungsi |
| :--- | :--- | :--- |
| Beranda publik | / | Kartu layanan, statistik, piket hari ini, Quick Links |
| Buku tamu | /public/buku-tamu.php | Pemrosesan formulir buku tamu |
| Kepuasan | /public/kepuasan.php | Pemrosesan SKM |
| Antrian | /public/antrian.php | Form ambil nomor antrian |
| Login admin | /admin/login.php | Autentikasi administrator |
| Dashboard | /admin/ | Statistik, monitoring PST/SLA |
| Buku Tamu admin | /admin/buku-tamu/ | Daftar dan ekspor data tamu |
| Kepuasan admin | /admin/kepuasan/ | Daftar dan ekspor SKM |
| Antrian admin | /admin/antrian/ | Panggil, selesaikan, batalkan antrian |
| Jadwal Piket | /admin/piket/ | Pool pegawai dan jadwal P1/P2 |
| Log Permohonan | /admin/permohonan/ | Tiket multi-kanal, SLA, SKM |
| Catatan Konsultasi | /admin/konsultasi/ | Catatan konsultasi dan lampiran |
| Cetak Konsultasi | /admin/konsultasi/cetak.php?id=ID | Laporan siap cetak |
| Surat Permintaan Data | /admin/surat/ | Tracking surat OPD dan balasan |
| Rekap MPH & SLA | /admin/mph/ | Rekap bulanan, lintas unit, dan verifikasi |
| Ekspor MPH | /admin/mph/export.php?tahun=YYYY&bulan=M | Unduh CSV |
| Humas (Log & FAQ) | /admin/humas/ | Log pengaduan, wadah jawaban, FAQ |
| Kalender Konten | /admin/humas/kalender.php | Kalender konten bulanan |
| PPID (UU KIP) | /admin/ppid/ | Tracker permohonan informasi publik |
| Checklist Halo KIP | /admin/ppid/checklist.php | 75 item bukti dukung + simulasi SAQ |
| PEKPPP | /admin/pekppp/ | Checklist 58 item, 6 aspek |
| POTIK | /admin/potik/ | 2 lokus, 33 butir IPotik, log kegiatan |
| Sync Monitor | /admin/sync/ | Status sinkronisasi |

Sumber: struktur direktori public/ dan admin/ serta navigasi admin/includes/header.php.

## Lampiran B - Skema Tabel PST

Tabel B.1 Tabel basis data PST

| Tabel | Isi | Status |
| :--- | :--- | :--- |
| pegawai_pst | Pool pegawai, peran SK, nomor pool, status aktif | P0 |
| piket_jadwal | Jadwal P1/P2 per tanggal dan verifikasi | P0/P2 |
| permohonan_layanan | Tiket multi-kanal, SLA, PIC, SKM, verifikasi | P0/P2 |
| konsultasi_catatan | Catatan konsultasi dan lampiran | P1 |
| surat_permintaan_data | Surat OPD, indikator, balasan, arsip | P1 |
| humas_faq | Bank jawaban baku (FAQ) | P3 |
| humas_pengaduan | Log pengaduan/DM/email/PPID/SP4N-LAPOR! | P3 |
| humas_kalender_konten | Kalender konten bulanan (20 slot) | P3 |
| ppid_permohonan | Permohonan informasi publik (UU KIP) | P4 |
| kip_checklist | 75 item bukti dukung Halo KIP + bobot SAQ | P4/P5 |
| pekppp_checklist | 58 item bukti dukung PEKPPP (6 aspek) | P5 |
| potik_lokus | 2 lokus POTIK + status MoU | P6 |
| potik_checklist | 33 butir IPotik x 2 lokus | P6 |
| potik_kegiatan | Log kegiatan, PSV, QC tanggal TTD | P6 |

Sumber: sql/2026-12-23_add_*.sql dan sql/sqlite_schema.sql.

## Lampiran C - Daftar Skrip Operasional

| Skrip | Kegunaan |
| :--- | :--- |
| scripts/migrate_pst.php | Migrasi tabel/kolom PST P0-P6 dan seed roster |
| scripts/import_jadwal_piket_2027.php | Import 260 hari kerja piket 2027 dari Excel |
| scripts/import_kip_checklist_2027.php | Import 75 item Halo KIP |
| scripts/import_pekppp_2027.php | Import 58 item PEKPPP |
| scripts/import_potik_2027.php | Import 33 butir IPotik untuk 2 lokus |
| scripts/init_sqlite.php | Inisialisasi basis data SQLite |
| scripts/backup_db.php | Backup basis data |
| scripts/restore_db.php | Restore basis data |
| scripts/sync_data.php | Sinkronisasi data ke basis data remote |
| scripts/reset-admin-password.php | Reset password administrator |
| tests/run.php | Uji otomatis aplikasi (252 asersi PASS) |

Sumber: direktori scripts/ dan tests/run.php.
