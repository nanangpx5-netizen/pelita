# STANDAR OPERASIONAL PROSEDUR (SOP) PELITA

**SOP Operasional dan Teknis Aplikasi PELITA - PST BPS Kabupaten Jember**

| Metadata dokumen | Keterangan |
| :--- | :--- |
| Instansi | Badan Pusat Statistik Kabupaten Jember |
| Unit | Tim Pelayanan Statistik Terpadu (PST) |
| Versi aplikasi | 2.1.0 |
| Versi SOP | 1.1.0 |
| Tanggal berlaku | 23 Desember 2026 |
| Pemilik proses | Ketua Tim PST |
| Status | Draf untuk pengesahan |
| Penandatangan | [LENGKAPI: nama dan gelar Kepala BPS Kabupaten Jember] |
| NIP | [LENGKAPI: NIP pejabat penandatangan] |

**Daftar SOP**

| Kode | Judul |
| :--- | :--- |
| SOP-01 | Pelayanan Tatap Muka, Antrian, Buku Tamu, dan SKM |
| SOP-02 | Piket Harian PST (P1 Utama dan P2 Backup/Online) |
| SOP-03 | Pencatatan Tiket Multi-Kanal, Eskalasi Tim Teknis, dan Pengendalian SLA |
| SOP-04 | Pencatatan Konsultasi dan Pencetakan Laporan Bukti Layanan |
| SOP-05 | Tracking Surat Permintaan Data Masuk dan Balasan Lintas Instansi |
| SOP-06 | Verifikasi Ketua/Koordinator dan Pelaporan MPH Bulanan |
| SOP-07 | Operasional Teknis Admin: Backup, Migrasi, dan Deploy |
| SOP-08 | Operasional Humas: Log Pengaduan, Wadah Jawaban, dan Kalender Konten |
| SOP-09 | Layanan PPID (UU KIP) dan Checklist Halo KIP |
| SOP-10 | Pemantauan Bukti Dukung PEKPPP (58 Item, 6 Aspek) |
| SOP-11 | Operasional POTIK 2 Lokus dan QC Tanggal TTD |

---

## SOP-01 - Pelayanan Tatap Muka, Antrian, Buku Tamu, dan SKM

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-01 |
| Tujuan | Memastikan setiap kunjungan tatap muka tercatat, mendapat nomor antrian, dan dinilai melalui SKM |
| Ruang lingkup | Meja PST, halaman publik PELITA, petugas piket P1 |
| Pelaksana/PIC | Petugas Piket P1 dibantu P2 |
| Batas SLA | Respon awal langsung saat kedatangan; pelayanan sesuai antrian |
| Bukti dukung | Baris buku_tamu, nomor antrian, isian kepuasan, log admin |

**Langkah prosedur**

1. Petugas membuka meja PST dan memastikan komputer, printer, serta jaringan siap.
2. Petugas membuka halaman publik PELITA dan memastikan kartu Buku Tamu, Antrian, dan Survei Kepuasan dapat diakses.
3. Pengunjung dipersilakan mengisi Buku Tamu: tujuan kunjungan, orang yang ditemui, detail keperluan, nama lengkap, instansi, nomor HP/WhatsApp, dan email bila ada.
4. Petugas memastikan field wajib terisi dan nomor HP berformat Indonesia. Bila gagal, semua error form ditampilkan dan petugas membantu perbaikan.
5. Pengunjung mengambil nomor antrian pada halaman antrian sesuai jenis layanan. Nomor berformat KODE-URUT-YYMMDD.
6. Bila kuota harian layanan habis, petugas menawarkan layanan kanal online (Halo PST, WhatsApp, email) atau kunjungan hari kerja berikutnya.
7. Petugas memanggil antrian melalui menu Antrian admin. Status berubah dari menunggu menjadi dipanggil dan waktu panggil tercatat.
8. Setelah layanan selesai, petugas menekan tombol Selesai. Bila antrian batal, petugas menekan Batal dengan alasan.
9. Petugas mengingatkan pengunjung mengisi Survei Kepuasan (Kurang Puas, Puas, atau Sangat Puas).
10. Petugas mencatat kebutuhan substansial sebagai tiket permohonan bila perlu tindak lanjut (lanjut ke SOP-03).
11. Petugas memastikan meja tetap terjaga sampai jam layanan berakhir.

**Pengecualian dan catatan**

- Bila sistem mati, petugas mencatat manual pada formulir cadangan, lalu memasukkan ke PELITA setelah sistem pulih.
- Data pribadi pengunjung tidak disebarluaskan di luar kebutuhan layanan.

---

## SOP-02 - Piket Harian PST (P1 Utama dan P2 Backup/Online)

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-02 |
| Tujuan | Menjamin meja PST dan kanal online selalu memiliki petugas sesuai jadwal |
| Ruang lingkup | Jadwal piket harian tahun berjalan, termasuk 260 hari kerja 2027 |
| Pelaksana/PIC | P1 (utama), P2 (backup/online), Koordinator PST |
| Batas SLA | Jadwal tersedia paling lambat H-1; pengecekan kanal online pagi dan siang |
| Bukti dukung | piket_jadwal, status verifikasi, catatan tukar piket |

**Langkah prosedur**

1. Koordinator memastikan jadwal bulan berjalan sudah ada pada menu Jadwal Piket. Jadwal 2027 diimpor dari matriks SK Tim PST.
2. P1 dan P2 memeriksa jadwal H-1 melalui widget Petugas Piket Hari Ini atau menu Jadwal Piket.
3. Bila berhalangan, petugas mengajukan tukar piket kepada Koordinator.
4. Koordinator menekan tombol tukar P1/P2 atau mengganti petugas melalui form jadwal, lalu mencatat alasan pada kolom catatan.
5. Pada hari bertugas, P1 menjaga meja tatap muka dan menerima tamu. P2 memantau Halo PST, Silastik, WhatsApp, dan email.
6. P2 mengecek kanal online pagi dan siang, mencatat setiap permintaan sebagai tiket (SOP-03), dan membalas respon awal.
7. Setelah jam layanan, petugas menandai jadwal sebagai selesai.
8. Ketua/Koordinator memverifikasi jadwal yang sudah selesai (status Terverifikasi) melalui halaman Rekap MPH & SLA.
9. Bila jadwal kosong atau petugas tidak hadir, Koordinator menetapkan pengganti dan memperbarui jadwal.
10. Akhir bulan, Koordinator memeriksa rekap piket pada halaman MPH.

**Pengecualian dan catatan**

- Hari Sabtu, Minggu, dan hari libur tidak dijadwalkan piket. Aplikasi menampilkan pesan libur.
- Pegawai dengan status nonaktif (sakit/cuti) tidak muncul pada pilihan pool piket.

---

## SOP-03 - Pencatatan Tiket Multi-Kanal, Eskalasi Tim Teknis, dan Pengendalian SLA

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-03 |
| Tujuan | Mencatat setiap permohonan lintas kanal, menindaklanjuti, dan memantau SLA |
| Ruang lingkup | Kanal Tatap Muka, Halo PST, PST RI, WhatsApp, Email, Surat OPD, Humas-PPID |
| Pelaksana/PIC | Petugas P1/P2, PIC tiket, tim teknis, Koordinator |
| Batas SLA | Respon awal 1 hari kerja; konfirmasi teknis 2 hari kerja |
| Bukti dukung | permohonan_layanan, catatan penyelesaian, bukti tautan, status SKM |

**Langkah prosedur**

1. Petugas membuka menu Log Permohonan dan mengisi form tambah tiket.
2. Petugas memilih kanal, tanggal masuk, jenis layanan, nama pemohon, instansi, kontak, ringkasan kebutuhan, dan bukti tautan bila ada.
3. Petugas menetapkan tim teknis bila substansi memerlukan unit lain (Sosial, Produksi, Distribusi, Nerwilis, IPDS, Umum).
4. Petugas menetapkan PIC dari pool pegawai PST bila sudah jelas penanggung jawabnya.
5. Sistem membuat kode tiket PST-YYMMDD-XXX dan batas SLA. Jika tim teknis diisi saat pembuatan, batas awal menjadi 2 hari kerja; jika tidak, 1 hari kerja.
6. Petugas mengubah status dari Belum menjadi Proses saat mulai menangani.
7. Untuk kebutuhan substansial, PIC menghubungi tim teknis dan mencatat konfirmasi pada catatan penyelesaian atau bukti tautan.
8. Jika menunggu dokumen atau pihak lain, status diubah menjadi Tertunda dengan alasan yang jelas.
9. Setelah jawaban disampaikan, PIC mengubah status menjadi Selesai sehingga tanggal selesai tercatat.
10. Petugas meminta pemohon mengisi SKM lalu menandai status SKM menjadi Sudah.
11. Ketua/Koordinator memeriksa tiket Selesai pada antrian verifikasi dan memberi status Terverifikasi atau Perlu Revisi beserta catatan.
12. Petugas memantau badge SLA: Aman, Mendekati batas, atau Lewat SLA. Tiket berstatus Lewat SLA menjadi prioritas pada dashboard.

**Pengecualian dan catatan**

- Sabtu dan Minggu tidak dihitung dalam SLA.
- Tiket yang perlu revisi dikembalikan ke Proses setelah perbaikan.

---

## SOP-04 - Pencatatan Konsultasi dan Pencetakan Laporan Bukti Layanan

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-04 |
| Tujuan | Mendokumentasikan konsultasi statistik beserta bukti dan mencetak laporan resmi |
| Ruang lingkup | Kanal Tatap Muka, Halo PST, WhatsApp, Telekonsultasi, Email |
| Pelaksana/PIC | Petugas konsultasi, PIC PST |
| Batas SLA | Laporan siap dicetak pada hari yang sama |
| Bukti dukung | konsultasi_catatan, lampiran foto/PDF, laporan cetak |

**Langkah prosedur**

1. Petugas membuka menu Catatan Konsultasi.
2. Petugas mengisi tanggal, waktu, kanal, nama konsumen, instansi, kontak, topik diskusi, uraian layanan, tindak lanjut, dan tujuan pelayanan.
3. Petugas memilih petugas PST pada daftar atau mengisi nama petugas secara manual.
4. Bila konsultasi berasal dari tiket, petugas menautkan tiket permohonan terkait.
5. Petugas mengunggah lampiran bukti (JPG, JPEG, PNG, atau PDF, maksimal 5 MB). Sistem memvalidasi ekstensi, tipe MIME sebenarnya, dan ukuran.
6. Petugas menyimpan catatan. Kode catatan KNS-YYMMDD-XXX dibuat otomatis.
7. Petugas menekan tombol Cetak Laporan untuk membuka halaman cetak.
8. Petugas memeriksa kop, identitas, uraian, tindak lanjut, tujuan, nama petugas, dan lampiran.
9. Petugas mencetak atau menyimpan sebagai PDF melalui dialog cetak peramban.
10. Lampiran asli disimpan pada arsip digital sesuai kebijakan kearsipan unit.

**Pengecualian dan catatan**

- Jika lampiran salah unggah, perbarui catatan dengan lampiran baru. Berkas lama dihapus otomatis saat catatan diperbarui atau dihapus.
- Dokumen rahasia konsumen tidak boleh diunggah tanpa persetujuan.

---

## SOP-05 - Tracking Surat Permintaan Data Masuk dan Balasan Lintas Instansi

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-05 |
| Tujuan | Memastikan setiap surat permintaan data tercatat, diproses, dan dibalas tepat waktu |
| Ruang lingkup | Surat dari OPD, Bank Indonesia, Disnaker, dan instansi lain |
| Pelaksana/PIC | Petugas PST, PIC surat, tim teknis |
| Batas SLA | 5 hari kerja sejak tanggal diterima (dapat disesuaikan) |
| Bukti dukung | surat_permintaan_data, arsip PDF masuk dan balasan, nomor surat balasan |

**Langkah prosedur**

1. Petugas menerima surat masuk dan memeriksa kelengkapan nomor, pengirim, perihal, dan indikator yang diminta.
2. Petugas membuka menu Surat Permintaan Data dan mengisi nomor surat masuk, tanggal surat, tanggal diterima, instansi pengirim, perihal, dan daftar indikator.
3. Petugas menetapkan tim teknis dan PIC.
4. Petugas memeriksa batas SLA otomatis (5 hari kerja) atau menyesuaikannya bila ada ketentuan khusus.
5. Petugas mengunggah arsip surat masuk dalam format PDF.
6. Petugas menautkan tiket permohonan bila permintaan yang sama sudah tercatat di Log Permohonan.
7. PIC berkoordinasi dengan tim teknis untuk menyiapkan data.
8. Setelah draft balasan siap, petugas mengisi nomor surat balasan, tanggal balasan, dan mengunggah arsip balasan PDF.
9. Petugas mengubah status menjadi Dibalas, lalu menjadi Selesai setelah surat terkirim.
10. Badge SLA dipantau. Surat berstatus Lewat SLA ditindaklanjuti oleh Ketua/Koordinator.
11. Akhir bulan, rekap surat muncul pada halaman MPH.

**Pengecualian dan catatan**

- Bila indikator tidak tersedia, PIC mencatat alasan pada kolom catatan.
- Surat yang membutuhkan perpanjangan waktu disetujui Ketua/Koordinator dan dicatat.

---

## SOP-06 - Verifikasi Ketua/Koordinator dan Pelaporan MPH Bulanan

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-06 |
| Tujuan | Menjamin mutu bukti layanan dan menyusun rekap MPH bulanan |
| Ruang lingkup | Tiket permohonan, jadwal piket, rekap kinerja anggota, ekspor CSV |
| Pelaksana/PIC | Ketua Tim PST dan Koordinator |
| Batas SLA | Verifikasi maksimal 2 hari kerja setelah tiket/piket selesai; rekap paling lambat tanggal 5 bulan berikutnya |
| Bukti dukung | Status Terverifikasi/Perlu Revisi, berkas mph-pst-YYYY-MM.csv |

**Langkah prosedur**

1. Ketua/Koordinator membuka menu Rekap MPH & SLA.
2. Pilih bulan dan tahun laporan.
3. Periksa KPI: Total Piket, Total Permohonan, Persentase Tepat SLA, Total Konsultasi, Total Surat OPD, dan Menunggu Verifikasi.
4. Periksa tabel rekap per anggota. Nilai yang ganjil (misalnya lewat SLA tinggi) dicatat untuk ditindaklanjuti.
5. Buka antrian verifikasi tiket. Periksa kelengkapan uraian, lampiran, dan status SKM.
6. Tekan Verifikasi bila lengkap, atau Perlu Revisi dengan catatan bila belum.
7. Buka antrian verifikasi jadwal piket. Tekan Verifikasi bila jadwal benar dijalankan.
8. Setelah antrian bersih, tekan Ekspor CSV.
9. Buka berkas mph-pst-YYYY-MM.csv dengan Excel. Sistem sudah menambahkan BOM UTF-8 dan menetralkan sel yang berpotensi menjadi formula.
10. Laporkan hasil rekap kepada Kepala BPS atau rapat tim sesuai jadwal.
11. Arsipkan CSV dan catatan verifikasi pada folder arsip unit.

**Pengecualian dan catatan**

- Data yang sudah diekspor tetap dapat diubah; ekspor ulang setelah koreksi.
- Verifikasi tidak boleh dilakukan oleh pemilik tiket yang sama bila memungkinkan.

---

## SOP-07 - Operasional Teknis Admin: Backup, Migrasi, dan Deploy

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-07 |
| Tujuan | Menjaga keandalan aplikasi dan memastikan perubahan dirilis dengan aman |
| Ruang lingkup | Lingkungan lokal Laragon, repositori GitHub, dan cPanel produksi |
| Pelaksana/PIC | Administrator sistem |
| Batas SLA | Backup sebelum setiap perubahan skema; deploy di luar jam layanan |
| Bukti dukung | Berkas backup, log migrasi, hasil uji, commit Git, laporan rsync |

**Langkah prosedur**

1. Di lingkungan lokal, jalankan php -l pada berkas yang diubah.
2. Jalankan php tests/run.php dan pastikan seluruh asersi PASS tanpa FAIL.
3. Jalankan php scripts/migrate_pst.php dua kali untuk memastikan migrasi idempotent.
4. Bila ada perubahan jadwal, jalankan php scripts/import_jadwal_piket_2027.php (idempotent).
5. Commit dan push perubahan ke repositori GitHub setelah verifikasi lulus.
6. Backup basis data produksi sebelum deploy: php scripts/backup_db.php dari docroot aktif cPanel.
7. Di cPanel, tarik kode terbaru: git -C /home/bpsjembe/repositories/pelita pull --ff-only.
8. Sinkronkan ke docroot aktif dengan rsync, dengan pengecualian .git, .env, .well-known, uploads, storage, logs, dan error_log. Selalu uji dengan --dry-run terlebih dahulu.
9. Jalankan php scripts/migrate_pst.php di docroot aktif cPanel.
10. Pastikan direktori uploads/konsultasi dan uploads/surat dapat ditulis (permission 755 atau sesuai kebijakan hosting).
11. Uji halaman login admin, dashboard, Log Permohonan, Konsultasi, Surat, dan MPH.
12. Catat tanggal deploy, perubahan, dan hasil uji pada log pemeliharaan.

**Pengecualian dan catatan**

- Jangan pernah meng-commit berkas .env, uploads, logs, storage, atau kredensial.
- Saat menjalankan OpenCode di cPanel, arahkan TMPDIR ke $HOME/.opencode-tmp karena /tmp bersifat noexec.
- Jika deploy gagal, hentikan langkah berikutnya dan pulihkan dari backup terakhir.

---

## SOP-08 - Operasional Humas: Log Pengaduan, Wadah Jawaban, dan Kalender Konten

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-08 |
| Tujuan | Menjamin setiap pesan publik terjawab tepat waktu, terdokumentasi, dan konten terencana |
| Ruang lingkup | DM/komentar medsos, email resmi, PPID, SP4N-LAPOR!, FAQ, kalender konten |
| Pelaksana/PIC | Admin media sosial, PIC Humas, petugas PST |
| Batas SLA | 2 jam kerja (medsos); 1 hari kerja (Email Resmi, PPID, SP4N-LAPOR!) |
| Bukti dukung | humas_pengaduan, jawaban final, humas_faq, humas_kalender_konten |

**Langkah prosedur**

1. Admin membuka menu Humas (Log & FAQ) dan memantau antrean pada tab Log & Antrean.
2. Setiap pesan dicatat: waktu masuk, kanal, akun pengirim, kategori, ringkasan, tujuan penerusan, PIC, dan tautan bukti.
3. Sistem menetapkan SLA sesuai kanal. Badge SLA diperiksa; pesan berstatus Lewat SLA diprioritaskan.
4. Pegawai berkompeten menyusun jawaban final. Admin menyimpan lalu menyalin jawaban ke kanal asal.
5. Bila permintaan memerlukan tiket PST, admin menekan Teruskan ke PST. Sistem membuat tiket kanal Humas-PPID dan mengaitkannya tanpa duplikasi.
6. Bila jawaban baku tersedia, admin membuka tab Wadah Jawaban (FAQ), mencari kata kunci, dan menyalin teks.
7. FAQ baru atau revisi disimpan dengan kategori, kata kunci, draf jawaban, penyetuju, dan status.
8. Admin membuka Kalender Konten untuk merencanakan konten bulanan: tanggal, judul, sumber tim, format, kanal, PIC utama/backup, status, dan tautan tayang.
9. Progres bulanan dipantau terhadap target 20 slot. Konten berstatus Terbit dihitung sebagai realisasi.
10. Data pengirim dijaga kerahasiaannya. Tangkapan layar yang diarsipkan harus menyamarkan data pribadi.

---

## SOP-09 - Layanan PPID (UU KIP) dan Checklist Halo KIP

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-09 |
| Tujuan | Memberikan layanan informasi publik sesuai UU 14/2008 dan memelihara bukti Halo KIP |
| Ruang lingkup | Permohonan informasi publik, keberatan, checklist 75 item, simulasi SAQ |
| Pelaksana/PIC | PPID, Ketua/Koordinator PST, PIC Halo KIP |
| Batas SLA | Registrasi +3 hari kerja; jawaban +10 hari kerja; perpanjangan +7 hari kerja (maks 17) |
| Bukti dukung | ppid_permohonan, kip_checklist, status portal PPID |

**Langkah prosedur**

1. Petugas menerima permohonan dari Portal PPID, email, tatap muka, surat dinas, terusan Humas, atau SP4N-LAPOR!.
2. Permohonan dicatat: tanggal masuk, kanal, identitas pemohon, rincian informasi, klasifikasi, unsur pelaksana, dan PIC.
3. Sistem menghitung batas registrasi +3 hari kerja dan batas jawaban +10 hari kerja. Registrasi dilakukan maksimal 3 hari kerja.
4. Klasifikasi informasi ditetapkan (DIP, DIK, atau Belum Ditentukan). Informasi DIK hanya dibuka kepada yang berwenang dan tidak pernah dipublikasikan.
5. Perkembangan status dicatat: Diterima, Registrasi, Diproses, Dijawab, Ditolak Sebagian/Seluruhnya, Keberatan, atau Selesai.
6. Bila jawaban belum dapat diselesaikan, Ketua/Koordinator mencatat alasan dan menekan Perpanjang +7 HK. Perpanjangan hanya sekali.
7. Keberatan pemohon dicatat dan ditindaklanjuti Atasan PPID. Sengketa ke Komisi Informasi mengikuti tenggat masing-masing.
8. PIC Halo KIP membuka Checklist Halo KIP dan memperbarui status 75 item, bobot, prioritas audit, status Drive, status portal PPID, tautan bukti, dan catatan.
9. Kartu Simulasi Skor SAQ dipantau terhadap target 80,00. Prioritas P0 dikerjakan lebih dahulu.
10. Ketua/Koordinator memeriksa hasil simulasi dan menetapkan prioritas perbaikan.

---

## SOP-10 - Pemantauan Bukti Dukung PEKPPP (58 Item, 6 Aspek)

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-10 |
| Tujuan | Memastikan 58 bukti dukung PEKPPP lengkap dan terverifikasi |
| Ruang lingkup | 6 aspek: Kebijakan Pelayanan s.d. Inovasi Pelayanan Publik |
| Pelaksana/PIC | 6 PIC aspek, Sekretaris Tim PEKPPP, Ketua/Koordinator |
| Batas SLA | Triwulanan; pembaruan sebelum monev |
| Bukti dukung | pekppp_checklist, Formulir F-01/F-02/F-03 |

**Langkah prosedur**

1. Buka menu PEKPPP (58 Item).
2. Periksa skor kesiapan dan kartu 6 aspek.
3. Filter aspek atau status untuk menemukan item yang belum lengkap.
4. PIC menyiapkan dokumen sesuai format (PDF, foto, tautan, atau rekap) dan mengunggahnya ke arsip digital.
5. Pada baris item, ubah status (Belum Ada, Draf, Lengkap & Terverifikasi), isi tautan bukti, target selesai, PIC, dan catatan verifikator.
6. Sekretaris merekap capaian per aspek (F-02) dan menyusun F-01.
7. Koordinator memverifikasi item berstatus Lengkap & Terverifikasi.
8. Rencana tindak lanjut dituliskan pada F-03 dan disampaikan kepada Penanggung Jawab.
9. Skor kesiapan dipantau sampai target kinerja terpenuhi.

---

## SOP-11 - Operasional POTIK 2 Lokus dan QC Tanggal TTD

| Blok metadata | Isi |
| :--- | :--- |
| Kode SOP | SOP-11 |
| Tujuan | Mengelola bukti 33 butir IPotik di 2 lokus serta QC laporan kegiatan |
| Ruang lingkup | UM Jember (UMJ) dan ITS Mandala (ITSM), log kegiatan, PSV, QC |
| Pelaksana/PIC | Koordinator POTIK, PIC lokus, admin PSV |
| Batas SLA | Pembaruan bukti triwulanan; entri PSV pada hari kegiatan |
| Bukti dukung | potik_checklist, potik_kegiatan, arsip 01_Legal s.d. 07_Evaluasi |

**Langkah prosedur**

1. Buka menu POTIK (2 Lokus) dan periksa kartu skor IPotik kedua lokus beserta zona dan status MoU/PKS.
2. Pilih lokus pada tab Checklist IPotik.
3. Untuk setiap butir, perbarui status bukti (Belum, Sebagian, Lengkap), tautan bukti, target tanggal, dan catatan.
4. Skor IPotik dihitung otomatis. Angka per aspek dan total menunjukkan area dengan bukti terlemah.
5. Pada tab Log Kegiatan & QC, catat kegiatan: lokus, tanggal, jenis, judul, peserta, PIC, status PSV, tanggal TTD laporan, status QC, dan tautan bukti.
6. Isi tanggal TTD laporan hanya setelah laporan ditandatangani. Tanggal TTD tidak boleh mendahului tanggal kegiatan; sistem akan menolak.
7. Entri PSV dilakukan pada hari kegiatan. Status QC diperbarui setelah pemeriksaan laporan.
8. Bila ditemukan TTD yang mendahului kegiatan, perbaiki tanggal atau laporan dan catat alasannya.
9. Bukti diarsipkan pada folder 01_Legal sampai 07_Evaluasi sesuai butir.
10. Hasil skor dan temuan dilaporkan setiap triwulan kepada Ketua Tim POTIK.

---

## Penutup

Seluruh SOP ini ditinjau setiap awal tahun atau saat terjadi perubahan SK Tim PST, struktur menu aplikasi, atau kebijakan SLA. Ketidaksesuaian antara SOP dan aplikasi dilaporkan kepada administrator untuk diperbaiki.

Jember, 23 Desember 2026

| Mengetahui, | Menyusun, |
| :--- | :--- |
| Kepala BPS Kabupaten Jember | Ketua Tim PST |
| [LENGKAPI: nama dan gelar] | [LENGKAPI: nama dan gelar] |
| NIP. [LENGKAPI] | NIP. [LENGKAPI] |
