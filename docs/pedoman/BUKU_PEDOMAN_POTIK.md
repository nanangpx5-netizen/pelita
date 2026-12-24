# BUKU PETUNJUK PENGGUNAAN PELITA VERSI POJOK STATISTIK (POTIK)

**BPS Kabupaten Jember - Portal Pojok Statistik Terintegrasi PELITA**

| Metadata | Keterangan |
| :--- | :--- |
| Judul dokumen | Buku Petunjuk Penggunaan PELITA Versi Pojok Statistik (POTIK) |
| Instansi | Badan Pusat Statistik Kabupaten Jember |
| Lokus mitra | Universitas Muhammadiyah Jember (UMJ) dan Institut Teknologi dan Sains Mandala (ITSM) |
| Versi aplikasi | 2.1.0 |
| Versi dokumen | 1.0.0 |
| Tanggal penyusunan | 24 Desember 2026 |
| Status | Draf untuk ditinjau pimpinan |
| Penandatangan | [LENGKAPI: nama dan gelar Kepala BPS Kabupaten Jember] |
| NIP | [LENGKAPI: NIP pejabat penandatangan] |

---

## Kata Pengantar

Puji syukur kami panjatkan kepada Tuhan Yang Maha Esa atas tersusunnya Buku Petunjuk Penggunaan PELITA Versi Pojok Statistik (POTIK). Buku ini menjadi acuan bagi pimpinan, tim BPS Kabupaten Jember, dosen pembina mitra, agen statistik, peserta magang, serta mahasiswa dan pengunjung kampus dalam menggunakan Portal Pojok Statistik yang terintegrasi dengan PELITA.

Seluruh nama halaman, tombol, status, peran, dan rumus yang tertulis dalam buku ini disesuaikan dengan implementasi aplikasi yang berlaku. Kritik dan saran demi penyempurnaan buku ini dapat disampaikan kepada Tim Pojok Statistik BPS Kabupaten Jember.

Jember, 24 Desember 2026

Tim Pojok Statistik BPS Kabupaten Jember

---

## Ringkasan Eksekutif

Pojok Statistik (POTIK) adalah layanan statistik BPS di kampus mitra. Di Kabupaten Jember terdapat dua lokus, yaitu Universitas Muhammadiyah Jember (UMJ) dan Institut Teknologi dan Sains Mandala (ITSM). PELITA menyediakan dua portal yang saling terhubung:

1. Beranda PELITA sebagai pintu masuk utama (gateway) di alamat pelita.bpsjember.my.id.
2. Portal Publik POTIK untuk mahasiswa dan pengunjung kampus, dilengkapi formulir Buku Tamu atau Konsultasi Mahasiswa.
3. Workspace POTIK untuk petugas terotentikasi, berisi ringkasan skor IPotik, checklist 33 butir, log kegiatan dengan PSV dan QC, verifikasi buku tamu, serta pengelolaan MoU.

Akses diatur dengan sistem Peran per Modul (Per-Module RBAC). Satu akun dapat memiliki peran berbeda pada setiap modul, sehingga dosen mitra dan agen statistik hanya melihat lokusnya sendiri, sedangkan pimpinan dapat melihat perbandingan kedua lokus secara read-only.

Pada versi ini, seluruh pengujian otomatis lulus: 330 dari 330 asersi tanpa kegagalan.

---

## Bab I - Pendahuluan

### 1.1 Latar Belakang

Pojok Statistik merupakan bentuk kerja sama BPS dengan perguruan tinggi untuk mendekatkan layanan data kepada mahasiswa, dosen, dan tendik. Kegiatan di kampus meliputi konsultasi data, edukasi statistik, pendampingan riset, dan pembinaan agen statistik.

Sebelum terintegrasi dengan PELITA, pencatatan kunjungan dan bukti kegiatan tersebar pada berkas terpisah. Dengan Dual-Portal POTIK, pencatatan kunjungan mahasiswa, checklist 33 butir IPotik, log kegiatan, dan penilaian kinerja lokus berada dalam satu sistem yang dapat diaudit oleh pimpinan.

### 1.2 Tujuan

Buku petunjuk ini bertujuan:

1. Menjelaskan alur masuk dari Beranda PELITA menuju Portal Publik POTIK dan Workspace POTIK.
2. Menyeragamkan pemahaman peran, hak akses, dan batasan setiap aktor.
3. Menjadi pedoman operasional harian bagi agen statistik, anggota tim, dan PJ POTIK.
4. Membantu pimpinan membaca skor IPotik, zona, dan tren bulanan kedua lokus.

### 1.3 Posisi terhadap PELITA Utama

Tabel 1.1 Peta portal dan alamat akses

| Portal | Alamat relatif | Peruntukan |
| :--- | :--- | :--- |
| Beranda PELITA (gateway) | / (public/index.php) | Pintu masuk wajib menuju Portal POTIK |
| Portal Publik POTIK | /potik/ (potik/index.php) | Profil lokus, roster dosen dan agen, formulir buku tamu |
| Login Workspace POTIK | /potik/login.php | Masuk khusus pengguna POTIK |
| Workspace POTIK | /potik/dashboard/ | Skor, grafik, checklist, kegiatan, verifikasi, MoU |
| Back-Office PELITA | /admin/ | Dashboard internal BPS untuk modul PST dan lainnya |
| Manajemen User | /admin/users/ | Pembuatan akun, peran per modul, promosi magang |

Sumber: potik/index.php, potik/login.php, potik/dashboard/index.php, dan public/index.php.

Alamat produksi portal adalah pelita.bpsjember.my.id. Alamat lokal pada Laragon mengikuti pola yang sama setelah nama domain.

### 1.4 Ruang Lingkup Dua Lokus

Tabel 1.2 Dua lokus Pojok Statistik

| Kode | Lokus | Ruang lingkup layanan |
| :--- | :--- | :--- |
| UMJ | Universitas Muhammadiyah Jember | Konsultasi data, edukasi, dan pendampingan riset di kampus UM Jember |
| ITSM | Institut Teknologi dan Sains Mandala | Konsultasi data, edukasi, dan pendampingan riset di kampus ITS Mandala |

Sumber: PotikManager::LOKUS dan PotikManager::LOKUS_NAMA pada classes/PotikManager.php.

Setiap lokus dinilai dengan 33 butir IPotik yang sama, sehingga dapat dibandingkan secara adil. Data kunjungan dan kegiatan masing-masing lokus terpisah dan hanya dapat dilihat oleh pengguna yang berhak atas lokus tersebut.

### 1.5 Ketentuan Gateway

Pengunjung wajib melewati Beranda PELITA sebelum membuka Portal POTIK. Beranda menandai sesi peramban sebagai telah melewati gateway. Tanda tersebut berlaku selama 6 jam. Bila pengunjung membuka alamat /potik/ secara langsung tanpa melewati beranda, atau masa 6 jam telah habis, sistem mengarahkan kembali ke Beranda PELITA dengan pesan gateway.

---

## Bab II - Pengenalan Peran & Matriks Hak Akses (7 Aktor)

### 2.1 Daftar Aktor

Sistem mengenal tujuh aktor pengguna berdasarkan peran modul potik dan tipe akun.

Tabel 2.1 Tujuh aktor POTIK

| Aktor | Role modul potik | Tipe akun | Lokus | Cara masuk |
| :--- | :--- | :--- | :--- | :--- |
| Kepala Kantor | viewer | internal_bps | Semua lokus | /potik/login.php |
| Ketua Tim PLS | admin_potik | internal_bps | Semua lokus | /potik/login.php |
| PJ Pojok Statistik | admin_potik | internal_bps | Semua lokus | /potik/login.php |
| Anggota Tim Statistik | anggota_potik | internal_bps | Semua lokus | /potik/login.php |
| Dosen Pembina UMJ dan ITSM | dosen_mitra | eksternal_potik | UMJ atau ITSM | /potik/login.php |
| Agen Statistik | agen_statistik | eksternal_potik | UMJ atau ITSM | /potik/login.php |
| Anak Magang BPS | magang_potik | eksternal_potik | UMJ atau ITSM | /potik/login.php |

Sumber: UserManager::POTIK_ROLES pada classes/UserManager.php dan tabel peran modul pada includes/auth.php melalui fungsi can_potik.

Super Admin sistem (peran admin pada modul users, misalnya akun admin_pelita) memiliki seluruh izin, termasuk mengelola semua akun dan melihat kedua lokus.

### 2.2 Penjelasan Setiap Peran

Kepala Kantor (viewer) bersifat read-only. Kepala Kantor dapat melihat skor, grafik perbandingan, checklist, dan kegiatan kedua lokus, tetapi tidak dapat mengubah apa pun, termasuk pada modul internal lain tempat ia juga berperan sebagai viewer.

Ketua Tim PLS dan PJ Pojok Statistik sama-sama berperan sebagai admin_potik di modul potik. Keduanya memiliki kewenangan penuh atas kedua lokus: mengelola MoU/PKS, menetapkan QC, mengubah status checklist sampai Lengkap, menghapus kegiatan, memverifikasi kunjungan, dan mengelola akun POTIK. Perbedaan keduanya berada pada kewenangan di modul lain sesuai surat keputusan, bukan pada modul potik.

Anggota Tim Statistik (anggota_potik) menginput dan mengedit checklist dan kegiatan, memperbarui status PSV, menetapkan status Lengkap, dan memverifikasi kunjungan pada kedua lokus. Anggota tidak dapat mengubah MoU/PKS, menetapkan QC, menghapus kegiatan, atau mengelola akun.

Dosen Pembina (dosen_mitra) terikat pada satu lokus. Dosen dapat melihat skor, MoU, dan checklist lokusnya, mencatat kegiatan pembinaan pada lokusnya, dan melihat buku tamu. Dosen tidak dapat membuka lokus lain, mengubah butir checklist, menetapkan Lengkap, mengubah PSV, QC, MoU, atau menghapus kegiatan.

Agen Statistik (agen_statistik) terikat pada satu lokus. Agen dapat mengedit checklist lokusnya termasuk menetapkan Lengkap, mencatat dan mengedit kegiatan, serta memperbarui PSV. Agen tidak dapat mengubah MoU/PKS, menetapkan QC, menghapus kegiatan, mengelola akun, atau memverifikasi kunjungan melalui tombol verifikasi. Nama agen tetap dapat dipilih sebagai petugas yang melayani pada saat verifikasi dilakukan oleh anggota tim atau PJ.

Anak Magang BPS (magang_potik) terikat pada satu lokus. Magang dapat melihat skor dan checklist serta menginput draf kegiatan dengan status PSV Belum Entri dan QC Belum QC. Magang tidak dapat menetapkan status Lengkap, mengubah MoU, menetapkan PSV selain Belum Entri, menetapkan QC, menghapus kegiatan, atau mengelola akun.

### 2.3 Matriks Izin per Aksi

Tabel 2.2 Matriks izin aktor terhadap aksi pada modul POTIK

| Aksi | Kepala Kantor | Ketua & PJ POTIK | Anggota Tim | Dosen Mitra | Agen Statistik | Anak Magang |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| Lihat Skor dan Grafik | Boleh, semua lokus | Boleh | Boleh | Hanya lokusnya | Hanya lokusnya | Hanya lokusnya |
| Edit MoU/PKS | Tidak | Boleh | Tidak | Tidak | Tidak | Tidak |
| Ubah Checklist (bukan Lengkap) | Tidak | Boleh | Boleh | Tidak | Boleh, lokusnya | Tidak |
| Ubah Checklist ke Lengkap | Tidak | Boleh | Boleh | Tidak | Boleh, lokusnya | Tidak |
| Input/Edit Kegiatan | Tidak | Boleh | Boleh | Boleh, lokusnya | Boleh, lokusnya | Boleh sebagai draf |
| Update PSV | Tidak | Boleh | Boleh | Tidak | Boleh, lokusnya | Tidak |
| QC TTD Laporan | Tidak | Boleh | Tidak | Tidak | Tidak | Tidak |
| Hapus Kegiatan | Tidak | Boleh | Tidak | Tidak | Tidak | Tidak |
| Verifikasi Kunjungan | Tidak | Boleh | Boleh | Tidak | Tidak | Tidak |
| Kelola Akun POTIK | Tidak | Boleh | Tidak | Tidak | Tidak | Tidak |

Sumber: fungsi can_potik pada includes/auth.php, diterapkan pada potik/dashboard/index.php.

Catatan pelaksanaannya:

1. Izin diperiksa di sisi server sebelum setiap mutasi. Menyembunyikan tombol pada tampilan bukan satu-satunya pengaman.
2. Pengguna terikat lokus dipaksa hanya membuka lokusnya. Menyunting alamat lokus lain pada URL tidak membuka akses.
3. Peran viewer pada suatu modul berarti read-only pada modul tersebut, meskipun akun yang sama dapat berperan lain pada modul berbeda.

### 2.4 Istilah Status

Tabel 2.3 Status pada modul POTIK

| Kelompok | Nilai status |
| :--- | :--- |
| MoU/PKS | Belum, Draft, Aktif, Kedaluwarsa |
| Bukti checklist | Belum, Sebagian, Lengkap |
| Kegiatan PSV | Belum Entri, Sudah Entri, Perlu Perbaikan |
| Kegiatan QC | Belum QC, Lolos QC, Perlu Perbaikan |
| Kunjungan | Menunggu Verifikasi, Terverifikasi |
| Status pengunjung | Mahasiswa, Dosen, Tendik, Umum |
| Jenis layanan kunjungan | Konsultasi Data, Edukasi, Pendampingan Riset, Lainnya |
| Jenis kegiatan | Kunjungan, Edukasi, Konsultasi, Pembinaan Agen, Rapat, Lainnya |

Sumber: konstanta pada classes/PotikManager.php.

---

## Bab III - Panduan Portal Publik Pojok Statistik (Mahasiswa & Pengunjung Kampus)

### 3.1 Alur Masuk melalui Gateway

1. Buka Beranda PELITA terlebih dahulu.
2. Pada beranda, klik kartu Portal Pojok Statistik dengan teks Masuk Portal POTIK.
3. Sistem membuka Portal Publik POTIK pada alamat /potik/.

Membuka /potik/ secara langsung tanpa melewati beranda akan mengembalikan pengunjung ke Beranda PELITA. Ketentuan ini hanya berlaku selama 6 jam sejak terakhir membuka beranda pada sesi peramban yang sama. Setelah 6 jam, buka kembali Beranda PELITA lalu masuk ke portal.

### 3.2 Membaca Informasi Lokus

Portal publik menampilkan dua kartu lokus: UM Jember dan ITS Mandala. Setiap kartu memuat:

1. Status MoU/PKS (misalnya Aktif atau Draft).
2. Nomor MoU/PKS dan masa berlaku sampai, bila sudah diisi petugas.
3. PIC lokus.
4. Jadwal layanan: Senin sampai Jumat mengikuti kalender kampus.
5. Catatan lokus bila ada.
6. Ringkasan kegiatan tahun berjalan, kunjungan terverifikasi, dan total kunjungan.
7. Daftar Dosen Pembina dan Agen Statistik aktif pada lokus tersebut beserta instansinya.

Data pribadi yang ditampilkan pada portal publik terbatas pada nama dan instansi dosen dan agen. Nomor telepon dan alamat surel pengguna tidak ditampilkan.

### 3.3 Mengisi Buku Tamu / Konsultasi Mahasiswa

Formulir Buku Tamu / Konsultasi Mahasiswa berada pada bagian bawah Portal Publik POTIK.

1. Pilih Lokus (UM Jember atau ITS Mandala). Pilihan ini wajib.
2. Isi Nama Pengunjung. Pilihan ini wajib.
3. Pilih Status: Mahasiswa, Dosen, Tendik, atau Umum. Pilihan ini wajib.
4. Isi Prodi / Instansi bila ada, misalnya Teknik Informatika.
5. Isi No. HP bila bersedia dihubungi kembali. Kolom ini opsional.
6. Pilih Jenis Layanan: Konsultasi Data, Edukasi, Pendampingan Riset, atau Lainnya. Pilihan ini wajib.
7. Isi Topik / Keperluan secara jelas, misalnya kebutuhan data untuk skripsi. Kolom ini wajib.
8. Pada pilihan Agen yang Melayani, pilih nama agen statistik lokus tersebut bila kunjungan dilayani agen tertentu. Pilihan ini opsional. Pilihan Belum ditentukan / Dilayani di tempat berarti pengunjung dilayani petugas tanpa menunjuk agen tertentu. Daftar agen berubah mengikuti lokus yang dipilih.
9. Klik Kirim Kunjungan.

Setelah terkirim, kunjungan berstatus Menunggu Verifikasi. Petugas memverifikasi catatan tersebut pada Workspace POTIK sehingga kunjungan terhitung sebagai kunjungan terverifikasi. Agen yang dipilih harus benar-benar terdaftar pada lokus yang dipilih; sistem menolak pilihan agen dari lokus lain.

### 3.4 Setelah Mengirim Formulir

1. Pesan terima kasih tampil dan kunjungan tercatat.
2. Pengunjung tidak perlu membuat akun untuk mengisi formulir.
3. Pengunjung yang memerlukan tindak lanjut akan dihubungi sesuai kontak yang diisi, bila kontak diberikan.
4. Untuk konsultasi lanjutan di luar jadwal lokus, pengunjung dapat menghubungi meja PST BPS Kabupaten Jember melalui Beranda PELITA.

---

## Bab IV - Panduan Workspace POTIK per Peran

### 4.1 Masuk ke Workspace

1. Buka halaman login Workspace POTIK pada alamat /potik/login.php.
2. Isi Username dan Password, lalu klik MASUK WORKSPACE.
3. Sistem memeriksa akun dan peran modul potik. Akun tanpa akses potik tidak dapat masuk dan diarahkan keluar dengan pesan tidak memiliki akses.
4. Setelah berhasil, pengguna diarahkan ke /potik/dashboard/.

Navigasi workspace berada pada panel kiri dan berisi: Ringkasan & Grafik, Checklist 33 Butir, Log Kegiatan & PSV/QC, Buku Tamu Mahasiswa, Status MoU, serta Manajemen User POTIK bila pengguna berhak mengelola akun. Bagian atas halaman menampilkan nama pengguna, label peran, dan lokusnya.

Pengguna yang hanya memiliki modul potik diarahkan kembali ke portal POTIK apabila mencoba membuka halaman internal lain. Pengguna yang juga memiliki modul internal diarahkan ke beranda admin.

### 4.2 Ringkasan & Grafik Perbandingan UMJ vs ITSM

Bagian Ringkasan & Grafik menampilkan, untuk setiap lokus yang boleh dilihat pengguna:

1. Skor IPotik total pada skala 0-4,00 beserta zona.
2. Persentase kesiapan bukti.
3. Jumlah kunjungan terverifikasi dibandingkan total kunjungan.
4. Jumlah kegiatan tahun berjalan.
5. Persentase kepatuhan PSV dan persentase lolos QC.

Rumus skor IPotik adalah sebagai berikut.

1. Rasio bukti per butir: Belum bernilai 0,00; Sebagian bernilai 0,50; Lengkap bernilai 1,00.
2. Skor total adalah jumlah dari kontribusi maksimum setiap butir dikalikan rasio bukti butir tersebut. Total kontribusi maksimum adalah 4,00, sehingga skor total langsung berada pada skala 0,00 sampai 4,00.
3. Skor per aspek menormalisasi kontribusi aspek terhadap kontribusi maksimum aspeknya, lalu dikalikan 4.

Zona penilaian:

Tabel 4.1 Zona skor IPotik

| Skor total | Zona |
| :--- | :--- |
| 2,67 sampai 4,00 | Hijau |
| 1,34 sampai 2,66 | Kuning |
| 0,00 sampai 1,33 | Merah |

Sumber: PotikManager::getSkorIpotik pada classes/PotikManager.php.

Grafik berikut memuat:

1. Skor 5 Dimensi per Lokus, membandingkan UMJ dan ITSM pada dimensi Kelembagaan, Aksesibilitas, Kualitas SDM, Efektivitas Kegiatan, dan Kolaborasi. Skor dimensi adalah skor ternormalisasi 0,00 sampai 4,00 untuk butir-butir pada dimensi tersebut.
2. Tren Kunjungan & Kegiatan per Bulan pada tahun yang dipilih. Tinggi bar menunjukkan gabungan kunjungan dan kegiatan pada bulan itu. Arahkan kursor pada bar untuk melihat rincian jumlah kunjungan dan kegiatan. Pengguna terikat lokus hanya melihat lokusnya sendiri.

Pemilihan tahun dilakukan pada filter tahun di bagian atas workspace (rentang 2024 sampai 2030).

### 4.3 Checklist 33 Butir IPotik

Bagian Checklist 33 Butir menampilkan butir lokus aktif beserta dimensi, aspek, dan status bukti.

Cara memperbarui butir:

1. Pilih lokus pada bagian atas halaman bila pengguna lintas lokus.
2. Gunakan filter dimensi, status, atau kata kunci untuk mempersempit daftar.
3. Pada baris butir, pilih status bukti: Belum, Sebagian, atau Lengkap.
4. Isi tautan bukti, target tanggal, dan catatan bila ada.
5. Klik Simpan. Sistem mencatat siapa yang terakhir memperbarui butir.

Perbedaan hak:

1. Magang POTIK dan dosen mitra tidak memperoleh form pembaruan. Mereka melihat status sebagai read-only.
2. Agen statistik hanya dapat memperbarui butir lokusnya, termasuk menaikkan status menjadi Lengkap.
3. Anggota tim dan Admin POTIK dapat memperbarui butir kedua lokus.
4. Pilihan Lengkap dinonaktifkan pada tampilan bagi yang tidak berhak, dan server tetap menolak penyimpanan bila dipaksakan.
5. Setiap butir berasal dari daftar 33 butir yang sama untuk kedua lokus, sehingga status dapat dibandingkan antar-lokus.

### 4.4 Log Kegiatan, PSV, & QC TTD Laporan

Bagian Log Kegiatan & PSV/QC memuat formulir pencatatan dan tabel kegiatan lokus aktif.

Cara mencatat kegiatan:

1. Pilih Lokus. Pengguna terikat lokus tidak dapat mengganti lokus.
2. Isi Tanggal Kegiatan dan Judul Kegiatan. Keduanya wajib.
3. Pilih Jenis: Kunjungan, Edukasi, Konsultasi, Pembinaan Agen, Rapat, atau Lainnya.
4. Isi jumlah peserta dan PIC bila ada.
5. Pilih Status PSV dan Status QC sesuai kewenangan.
6. Isi Tanggal TTD Laporan bila laporan sudah ditandatangani.
7. Isi Tautan Bukti dan Catatan bila ada.
8. Klik Simpan Kegiatan.

Aturan validasi tanggal tanda tangan (TTD) bersifat wajib: tanggal TTD laporan tidak boleh mendahului tanggal kegiatan. Bila tanggal TTD lebih awal dari tanggal kegiatan, sistem menolak penyimpanan dengan pesan Tanggal TTD laporan tidak boleh mendahului tanggal kegiatan. Tanggal TTD yang sama dengan tanggal kegiatan diperbolehkan.

Pembatasan per peran pada formulir:

1. Pengguna yang tidak berhak mengubah PSV melihat pilihan PSV dalam keadaan read-only. Perubahan PSV yang dipaksakan ditolak server.
2. Pengguna yang tidak berhak mengubah QC melihat pilihan QC dalam keadaan read-only, kecuali Admin POTIK. Kegiatan baru yang dibuat bukan Admin POTIK dipaksa berstatus QC Belum QC.
3. Tombol Ubah hanya tampil bagi yang berhak mengedit kegiatan pada lokus bersangkutan.
4. Tombol Hapus hanya tampil bagi Admin POTIK dan server tetap memeriksa izin sebelum menghapus.

### 4.5 Verifikasi Buku Tamu Mahasiswa

Bagian Buku Tamu Mahasiswa menampilkan catatan kunjungan dari portal publik untuk lokus aktif.

1. Periksa nama pengunjung, status, prodi/instansi, jenis layanan, dan topik.
2. Pilih agen yang melayani bila perlu diarahkan.
3. Klik Verifikasi. Status berubah dari Menunggu Verifikasi menjadi Terverifikasi dan nama verifier tercatat.

Tombol verifikasi hanya tampil bagi Admin POTIK dan Anggota Tim Statistik. Pengguna lain melihat status menunggu tanpa tombol. Verifikasi oleh pengguna terikat lokus lain ditolak server.

### 4.6 Pengelolaan Status MoU/PKS

Bagian Status MoU menampilkan status, nomor, masa berlaku, dan PIC setiap lokus yang boleh dilihat pengguna.

Hanya Admin POTIK yang dapat mengubahnya:

1. Pilih status MoU: Belum, Draft, Aktif, atau Kedaluwarsa.
2. Isi nomor MoU/PKS, berlaku sampai, PIC, dan catatan bila ada.
3. Klik Simpan MoU.

Peran lain hanya melihat ringkasan MoU. Status yang sama tampil pada kartu lokus di Portal Publik POTIK.

---

## Bab V - Manajemen Akun & Promosi Magang ke Agen Statistik

### 5.1 Siapa yang Berhak Mengelola Akun

Halaman Manajemen User pada alamat /admin/users/ dapat dibuka oleh Super Admin dan oleh Admin POTIK. Admin POTIK hanya dapat mengelola akun yang **hanya** memiliki peran modul potik. Admin POTIK tidak dapat mengubah akun internal, akun multi-modul, atau Super Admin. Super Admin mengelola seluruh akun dan seluruh modul.

### 5.2 Membuat Akun Baru

1. Buka menu Manajemen User POTIK dari workspace, atau alamat /admin/users/.
2. Isi Username, Nama, dan Password. Password minimal 5 karakter.
3. Isi Email, Tipe Akun, dan Instansi bila ada.
4. Atur peran per modul. Untuk Super Admin, setiap modul internal (PST, Humas, PPID, PEKPPP, MPH, Sync, Users) dapat diisi admin, anggota, viewer, atau tanpa akses. Untuk Admin POTIK, hanya peran modul potik yang dapat diatur.
5. Khusus modul potik, pilih peran dan lokus. Lokus wajib diisi untuk dosen_mitra, agen_statistik, dan magang_potik. Lokus kosong berarti lintas lokus.
6. Klik Buat Akun.

Satu akun dapat memiliki peran berbeda pada setiap modul, misalnya admin pada modul PST dan anggota pada modul Humas. Akun eksternal POTIK umumnya hanya memiliki modul potik.

### 5.3 Mengubah Akun dan Menonaktifkan

1. Klik Ubah pada baris akun.
2. Perbarui nama, email, tipe akun, instansi, lokus, status akun, dan peran per modul.
3. Kosongkan password bila password tidak diubah. Mengisi password berarti menggantinya.
4. Klik Simpan Perubahan.

Penonaktifan cepat tersedia melalui tombol Nonaktifkan atau Aktifkan pada daftar akun. Pengguna tidak dapat menonaktifkan akunnya sendiri. Akun nonaktif tidak dapat masuk.

### 5.4 Mereset Password

1. Pada baris akun, buka menu Reset Password.
2. Isi password baru (minimal 5 karakter) dan klik Reset.
3. Sampaikan password baru kepada pengguna secara aman dan minta pengguna menggantinya pada kesempatan pertama.

### 5.5 Mengangkat Magang Menjadi Agen Statistik

1. Pada daftar akun, temukan akun berstatus Magang POTIK.
2. Klik Angkat Magang → Agen.
3. Sistem mengubah peran potik menjadi agen_statistik pada lokus yang sama dan mencatat lokus pada akun pengguna.
4. Setelah promosi, pengguna memperoleh izin agen: memperbarui butir lokusnya sampai Lengkap, mencatat kegiatan, dan memperbarui PSV.
5. Nama agen yang telah dipromosikan otomatis muncul pada daftar Agen Statistik di Portal Publik POTIK sesuai lokusnya, dan dapat dipilih pada formulir kunjungan.

Tombol angkat hanya tampil untuk akun magang_potik yang masih aktif sebagai magang. Promosi yang diulang ditolak.

---

## Bab VI - Tanya Jawab Singkat (FAQ) & Troubleshooting Pengguna

### 6.1 Kenapa Saya Terpental ke Beranda PELITA Saat Membuka /potik/

Portal Publik POTIK wajib dimasuki melalui Beranda PELITA. Bila alamat /potik/ dibuka langsung, atau tanda gateway pada sesi telah lewat 6 jam, sistem mengarahkan kembali ke beranda. Solusinya: buka Beranda PELITA, lalu klik kartu Portal Pojok Statistik (Masuk Portal POTIK).

### 6.2 Kenapa Pengguna Dosen/Agen/Magang Tidak Bisa Membuka /admin/

Akun eksternal POTIK hanya memiliki modul potik. Halaman internal memeriksa peran modul yang diminta. Bila pengguna hanya memiliki modul potik, sistem mengembalikan pengguna ke Workspace POTIK, bukan ke beranda admin. Ini merupakan isolasi yang disengaja. Akun tersebut tetap dapat masuk melalui /potik/login.php.

### 6.3 Lupa Password

Jangan menebak berulang kali. Hubungi PJ POTIK, Ketua Tim PLS, atau Super Admin untuk direset melalui Manajemen User. Hanya Super Admin, atau Admin POTIK untuk akun POTIK, yang dapat mereset password.

### 6.4 Kenapa Tombol atau Pilihan Lengkap Tidak Muncul

Tiga kemungkinan:

1. Peran pengguna tidak memiliki izin tersebut (misalnya magang, dosen mitra, atau viewer).
2. Pengguna terikat lokus lain, sedangkan butir berada pada lokus berbeda.
3. Status diminta diubah menjadi Lengkap oleh peran yang tidak berhak menetapkan Lengkap.

Periksa peran dan lokus akun pada halaman Manajemen User. Bila peran sudah benar, hubungi PJ POTIK.

### 6.5 Kenapa Tombol Hapus Kegiatan Tidak Muncul

Penghapusan kegiatan hanya untuk Admin POTIK (termasuk Super Admin). Anggota tim, agen, magang, dan dosen tidak memperoleh tombol hapus. Kegiatan yang keliru dibetulkan melalui Ubah oleh yang berhak, atau dihapus oleh PJ POTIK setelah pemeriksaan.

### 6.6 Kenapa Kegiatan Ditolak Saat Disimpan

Penyebab tersering adalah tanggal TTD laporan mendahului tanggal kegiatan. Samakan atau majukan tanggal TTD setelah tanggal kegiatan, lalu simpan kembali. Penyebab lain adalah judul kosong, jenis kegiatan tidak dipilih, atau pengguna mencoba mengubah PSV/QC tanpa hak.

### 6.7 Kenapa Nama Agen Tidak Muncul pada Pilihan Formulir Kunjungan

Daftar agen pada formulir hanya memuat agen_statistik aktif pada lokus yang dipilih. Periksa status akun agen dan lokusnya pada Manajemen User. Bila agen baru saja dipromosikan dari magang, nama akan muncul setelah halaman dimuat ulang.

### 6.8 Kenapa Saya Hanya Melihat Satu Lokus

Akun dosen mitra, agen statistik, dan magang POTIK terikat satu lokus. Pemilih lokus disembunyikan dan alamat lokus lain diabaikan sistem. Bila seharusnya pengguna melihat kedua lokus, mintalah PJ POTIK memeriksa peran modul potiknya (anggota_potik, admin_potik, atau viewer lintas lokus).

### 6.9 Skor IPotik Berada pada Zona Merah

Zona Merah berarti skor total di bawah 1,34. Penyebab umumnya adalah banyak butir masih Belum atau Sebagian. Prioritaskan butir berbobot kontribusi besar, lengkapi bukti pada folder arsip yang sesuai, lalu naikkan status butir oleh yang berhak. Periksa grafik 5 dimensi untuk melihat dimensi terendah.

### 6.10 Sesi Berakhir Saat Menyimpan

Pesan Sesi telah berakhir muncul bila token form tidak lagi cocok, misalnya halaman terlalu lama terbuka. Muat ulang halaman, periksa kembali isian, lalu simpan lagi. Jangan mengirim ulang form lama yang sama.

---

## Lampiran A - Peta Halaman POTIK

Tabel A.1 Halaman portal dan workspace POTIK

| Halaman | Alamat relatif | Fungsi |
| :--- | :--- | :--- |
| Beranda PELITA | / | Gateway masuk Portal POTIK |
| Portal Publik POTIK | /potik/ | Profil lokus, roster, formulir buku tamu |
| Login POTIK | /potik/login.php | Masuk Workspace POTIK |
| Workspace POTIK | /potik/dashboard/ | Ringkasan, checklist, kegiatan, kunjungan, MoU |
| Logout POTIK | /potik/logout.php | Keluar dari workspace |
| Manajemen User | /admin/users/ | Akun, peran per modul, promosi magang |

Sumber: direktori potik/, admin/users/, dan public/index.php.

## Lampiran B - Rumus Skor IPotik

Tabel B.1 Rumus skor IPotik

| Komponen | Rumus |
| :--- | :--- |
| Rasio bukti | Belum 0,00; Sebagian 0,50; Lengkap 1,00 |
| Skor total | Jumlah dari (kontribusi maksimum butir x rasio bukti) |
| Skor per aspek | (kontribusi aspek / kontribusi maksimum aspek) x 4 |
| Persentase kesiapan | Skor total / 4,00 x 100 |
| Zona Hijau | Skor total >= 2,67 |
| Zona Kuning | Skor total 1,34 sampai 2,66 |
| Zona Merah | Skor total < 1,34 |

Sumber: PotikManager::getSkorIpotik pada classes/PotikManager.php.

## Lampiran C - Dasar Hukum dan Acuan Operasional

1. Undang-Undang Nomor 14 Tahun 2008 tentang Keterbukaan Informasi Publik.
2. Peraturan Komisi Informasi Nomor 1 Tahun 2021.
3. Panduan Monev Pojok Statistik: 5 dimensi, 10 aspek, 33 butir, bobot aspek total 100 persen, skala IPotik 0 sampai 4.
4. Surat Keputusan Tim PST dan Tim POTIK BPS Kabupaten Jember Tahun 2027 beserta matriks piketnya.
5. Panduan operasional internal: docs/PANDUAN_RBAC_PORTAL_POTIK.md dan docs/MODUL_POTIK.md.

---

Jember, 24 Desember 2026

| Mengetahui, | Menyusun, |
| :--- | :--- |
| Kepala BPS Kabupaten Jember | Ketua Tim PLS / PJ Pojok Statistik |
| [LENGKAPI: nama dan gelar] | [LENGKAPI: nama dan gelar] |
| NIP. [LENGKAPI] | NIP. [LENGKAPI] |
