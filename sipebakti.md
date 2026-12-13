# Product Requirements Document (PRD)

**Nama Proyek:** Sistem Informasi Kas & Penggajian Berbasis Web

**Versi Dokumen:** 1.4

**Platform:** Aplikasi Web

**Fokus Utama:** Manajemen Kas Masuk dan Kas Keluar (Khusus Penggajian: Gaji Pokok & Tunjangan)

---

## 1. Ringkasan Eksekutif (Executive Summary)

Aplikasi ini adalah sistem informasi berbasis web yang dirancang khusus untuk mencatat dan mengelola arus kas masuk serta kas keluar yang berfokus secara eksklusif pada transaksi **penggajian** (meliputi gaji pokok dan tunjangan). Dengan ruang lingkup yang terfokus, aplikasi ini memastikan pencatatan dana masuk hingga penyalurannya ke gaji pegawai berjalan akurat, transparan, dan minim kesalahan hitung.

## 2. Tujuan & Sasaran (Goals & Objectives)

* **Pencatatan Kas Terpusat:** Memudahkan pencatatan sumber dana (kas masuk) yang dialokasikan untuk kebutuhan penggajian.
* **Otomatisasi Penggajian:** Menghitung total gaji pegawai berdasarkan komponen **Gaji Pokok** dan **Tunjangan** secara otomatis.
* **Integrasi Kas Keluar Otomatis:** Memastikan setiap transaksi pengeluaran kas hanya berasal dari pembayaran gaji yang telah terkonfirmasi, sehingga saldo kas selalu akurat secara *real-time*.
* **Validasi Nominal (Deteksi Anomali):** Memberikan peringatan dini apabila terdapat kejanggalan pada nominal gaji sebelum dana dicairkan.

## 3. Ruang Lingkup Proyek (Scope)

### Dalam Ruang Lingkup (In-Scope)

* Manajemen data master pegawai dan komponen gaji (Gaji Pokok dan Tunjangan).
* Pencatatan transaksi **Kas Masuk** (pemasukan dana operasional/penggajian).
* Manajemen **Sumber Dana** untuk mengelola data Dana BOS dan nama Donatur.
* Data siswa dan pembayaran SPP dikelola terpisah. Menambah data siswa tidak membuat transaksi Kas Masuk.
* Penambahan sumber Dana BOS atau Donatur membuat transaksi Kas Masuk otomatis berdasarkan tanggal dan nominal pada master sumber dana.
* Pembuatan (*generate*) daftar penggajian bulanan dan kalkulasi otomatis.
* Fitur pengecekan anomali nominal gaji sebelum pembayaran.
* Konfirmasi pembayaran gaji yang otomatis tercatat sebagai transaksi **Kas Keluar**.
* Pembuatan slip gaji dan laporan mutasi kas (Kas Masuk & Kas Keluar).

### Di Luar Ruang Lingkup (Out-of-Scope)

* Pencatatan kas keluar di luar kebutuhan penggajian (seperti pembelian ATK, tagihan listrik/air, pemeliharaan gedung, dll.).
* Sistem absensi/presensi harian pegawai.
* Manajemen inventaris, aset, dan stok barang.
* Perhitungan pajak penghasilan kompleks atau potongan pinjaman/koperasi.

## 4. Peran Pengguna (User Roles)

1. **Admin Keuangan / Bendahara:**
   * Mengelola data pegawai dan besaran gaji pokok serta tunjangan.
   * Mencatat transaksi kas masuk.
   * Melakukan *generate* gaji bulanan, mengecek peringatan anomali, dan mengajukan gaji per pegawai untuk persetujuan.
   * Mencatat pembayaran aktual untuk gaji yang telah disetujui. Bendahara tidak menyetujui atau menolak status penggajian.
   * Mencetak slip gaji dan laporan arus kas.
2. **Kepala Sekolah / Pimpinan / Approver:**
   * Melihat riwayat Kas Masuk/Kas Keluar, Jurnal Umum, Buku Besar, dan laporan keuangan; laporan dapat diunduh dalam PDF/Excel.
   * Menyetujui atau menolak status penggajian untuk setiap pegawai secara terpisah.
   * Akses ke riwayat kas, jurnal, buku besar, dan laporan bersifat baca-saja; tidak dapat menambah, mengubah, atau membatalkan data.
   * Dapat melihat daftar dan detail Data Siswa, Riwayat Pembayaran SPP, Data Guru, dan Sumber Dana. Seluruh akses tersebut hanya-baca; tidak dapat menambah, mengubah, atau menghapus data. Tidak mengakses master data lainnya, pembayaran aktual, slip gaji, atau log aktivitas.

## 5. Kebutuhan Fungsional (Functional Requirements)

* Data Siswa menyimpan jenjang pendidikan **SDLB**, **SMPLB**, atau **SMALB**. Pilihan kelas menyesuaikan jenjang: **SDLB 1-6** dan **SMPLB/SMALB 1-3**; kombinasi jenjang dan kelas divalidasi saat penyimpanan. Jika periode siswa tidak diisi, sistem menetapkan periode mulai pada 1 Januari tahun berjalan dan periode selesai pada 31 Desember tahun berikutnya.
* Admin Keuangan dapat menetapkan nominal SPP bulanan untuk jenjang **SDLB**, **SMPLB**, dan **SMALB** pada halaman Pembayaran SPP. Saat jenjang dipilih pada form siswa baru, nominal yang berlaku otomatis ditampilkan dan disimpan pada data siswa.
* Admin Keuangan dapat mengimpor Data Siswa dan Data Guru/Pegawai dari file Excel `.xlsx` atau `.xls` melalui template yang disediakan di halaman masing-masing. Impor memvalidasi setiap baris dan membatalkan seluruh file jika ada data tidak valid atau NIS siswa duplikat; NIP Guru/Pegawai dibuat otomatis.

### 5.1. Modul Master Data Pegawai & Komponen Gaji
* Menyimpan informasi dasar pegawai (ID/NIP, Nama Lengkap, Jabatan, Status Aktif, Nomor Rekening).
* Jabatan dipilih dari kategori **Guru**, **Guru SDLB**, **Guru SMPLB**, **Guru SMALB**, **Bendahara**, **Kepala Sekolah**, **Guru Shadow**, atau **Staf**. NIP dibuat otomatis berurutan per kategori dengan prefix masing-masing: **GR**, **GSD**, **GSMP**, **GSMA**, **BDH**, **KPL**, **GSH**, dan **STF**.
* NIP tidak dapat diedit manual. Jika kategori jabatan berubah, sistem membuat NIP berikutnya dengan prefix kategori baru; data jabatan lama seperti “Staf Tata Usaha” dinormalisasi menjadi “Staf”.
* Nama Bank dipilih melalui dropdown yang berisi BCA, BRI, BNI, Bank Mandiri, BTN, BSI, CIMB Niaga, dan Bank Danamon; pilihan bank boleh dikosongkan.
* Mengatur nominal **Gaji Pokok** dan **Tunjangan** untuk masing-masing pegawai.
* Komponen tunjangan untuk masing-masing pegawai dipisahkan menjadi **Transportasi**, **BPJS**, dan **Tunjangan Lainnya**.
* Halaman **Penggajian** menggabungkan daftar/edit komponen gaji, tombol tambah komponen, generate gaji, dan riwayat yang diringkas per pegawai; detail riwayat menampilkan rincian gaji setiap periode.
* Penggajian mengambil snapshot gaji pokok dan seluruh rincian tunjangan langsung dari data pegawai/guru.

### 5.2. Modul Kas Masuk
* **Input Kas Masuk:** Admin dapat mencatat setiap pemasukan dana dengan mengisi tanggal transaksi, sumber dana, nominal pemasukan, dan keterangan.
* **Pembayaran SPP:** Admin Keuangan dapat mengatur nominal bulanan untuk jenjang **SDLB**, **SMPLB**, dan **SMALB**. Halaman menampilkan daftar siswa dengan tombol **Detail** dan, untuk Bendahara, tombol **Bayar** di sampingnya. Tombol Bayar membuka form pembayaran dengan siswa terpilih dan pilihan bulan tagihan jika siswa memenuhi syarat; jika tidak, tombol ditampilkan nonaktif. Halaman Detail menyediakan filter tahun, termasuk tahun sebelumnya, dan menampilkan tagihan/pembayaran beserta status lunas atau tunggakan untuk tahun yang dipilih. Setiap bulan berstatus tunggakan menyediakan tombol Bayar yang membuka form dengan siswa dan periode tagihan tersebut terpilih; tunggakan dalam periode sekolah tetap dapat dibayar setelah periode tersebut berakhir selama siswa masih aktif.
* **Pencegahan Duplikasi:** Pembayaran SPP aktif hanya dapat dicatat satu kali per siswa dalam satu bulan. Kas Masuk non-SPP ditolak jika sumber, tanggal, nominal, dan keterangannya sama dengan transaksi aktif yang sudah tercatat. Pemberitahuan ditampilkan ketika transaksi ditolak.
* **Riwayat Kas Masuk:** Menampilkan daftar seluruh dana yang masuk beserta total akumulasinya.
* Setiap transaksi kas masuk otomatis menjurnal debit ke akun **Kas** dan kredit ke akun pendapatan yang sesuai sumbernya (**Pendapatan SPP**, **Pendapatan Dana BOS**, atau **Pendapatan Donatur**) dari daftar COA.

### 5.2.1. Modul Master Sumber Dana
* Admin dapat menambah, mengubah, melihat, dan menonaktifkan sumber Dana BOS dan Donatur.
* Sumber Dana menyimpan jenis, nama, tanggal, nominal, keterangan, dan status aktif.
* Menambah sumber Dana BOS atau Donatur otomatis membuat satu transaksi Kas Masuk sesuai nominal dan tanggal.
* Nama Dana BOS atau nama Donatur tetap dapat dipilih pada form Kas Masuk Dana BOS/Donatur untuk pencatatan tambahan.

### 5.3. Modul Penggajian & Kas Keluar
* **Generate Gaji Bulanan:** Sistem menghitung total gaji setiap pegawai aktif pada periode bulan/tahun yang dipilih dengan rumus:
  $$\text{Total Gaji} = \text{Gaji Pokok} + \text{Tunjangan}$$
* Setiap pegawai memiliki satu baris penggajian mandiri dalam periode tersebut. Bulan/tahun hanya menjadi penanda periode, bukan satu transaksi gabungan.
* Pengajuan, status persetujuan, pembayaran, transaksi Kas Keluar, dan slip dicatat secara terpisah untuk masing-masing pegawai.
* **Deteksi Anomali Gaji:** Sistem membandingkan draf gaji bulan berjalan dengan riwayat bulan sebelumnya. Jika terdapat perubahan nominal yang tidak wajar, sistem menampilkan tanda peringatan (*warning*) untuk diperiksa kembali.
* **Validasi Saldo Kas:** Sebelum pembayaran gaji seorang pegawai dikonfirmasi, sistem mengecek apakah saldo kas saat itu mencukupi untuk nominal gaji pegawai tersebut.
* **Konfirmasi Pembayaran (Otomatis Kas Keluar):** Konfirmasi pembayaran mengubah status pegawai tersebut menjadi *Dibayarkan* dan membuat satu transaksi **Kas Keluar** sebesar gajinya. Pegawai lain dalam periode yang sama tidak ikut dibayar atau berubah status. Halaman Pembayaran Gaji menyediakan filter Cash/Transfer berdasarkan metode pada data pegawai. Bukti transfer diunggah pada baris pegawai terkait, sehingga transfer dicatat satu pegawai per proses; pembayaran Cash dapat dilakukan massal.
* Kas Keluar baru hanya dapat dicatat melalui alur persetujuan dan pembayaran **Biaya Penggajian**. Pembelian perlengkapan, renovasi, dan pemeliharaan aset tidak lagi dapat dibuat. Transaksi historis dan jurnalnya tetap tersimpan serta dapat dilihat pada riwayat dan laporan.
* Pembayaran gaji dibatasi satu kali per pegawai dalam periode penggajian.
* Riwayat Penggajian dapat difilter berdasarkan tahun dan status pembayaran, sehingga gaji belum dibayar dari periode tahun sebelumnya dapat ditemukan. Daftar utama menampilkan satu ringkasan per pegawai, sedangkan detail pegawai menampilkan riwayat seluruh periodenya.
* **Perbaikan Penggajian Ditolak:** Bendahara dapat memperbaiki gaji pokok dan rincian tunjangan pada baris yang ditolak. Sistem menghitung ulang total gaji dan total periode, menghapus metadata penolakan sebelumnya, lalu mengirim baris tersebut kembali ke antrean persetujuan Kepala Sekolah.
* Jurnal pembayaran gaji otomatis menggunakan akun **Beban Penggajian** sebagai debit dan akun **Kas** sebagai kredit, keduanya diambil dari COA.
* Form jurnal manual mengambil akun aktif dari COA dan mengelompokkannya menurut jenis akun, termasuk Pendapatan dan Beban.
* Jurnal Umum memakai format laporan dengan nama **SIPEBAKTI**, periode filter, dan nomor halaman. Kolomnya adalah **Tgl**, **Perkiraan**, **Ref.**, **Debet**, dan **Kredit**; entri diurutkan kronologis, akun kredit ditampilkan menjorok, dan jumlah debit/kredit ditampilkan di bagian bawah halaman. Tombol **Unduh PDF** mengunduh semua jurnal yang sesuai filter tanggal.
* Buku Besar menampilkan nama sekolah, nama akun, kode akun, dan periode. Tabel memuat tanggal, keterangan akun lawan, nomor referensi jurnal, debit/kredit transaksi, serta saldo terpisah pada sisi debit atau kredit.
* **Slip Gaji:** Slip PDF dibuat dan tersedia pada baris pegawai setelah pembayaran individualnya berstatus Dibayarkan. Sebelum pembayaran, rincian penggajian menampilkan petunjuk dan tautan ke halaman Pembayaran Gaji.
* Isi slip gaji mencakup nomor slip unik, nama pegawai/guru, periode penggajian, gaji pokok, tunjangan transportasi, tunjangan BPJS, tunjangan lainnya, total penghasilan, tanggal pembayaran, dan status pembayaran.

### 5.4. Modul Dashboard & Pelaporan
* Sidebar menampilkan menu sesuai peran dan memisahkan navigasi ke bagian **Master Data**, **Penerimaan**, **Pengeluaran**, dan **Laporan**.
* Bagian Pengeluaran hanya menyediakan Penggajian, Biaya Penggajian, dan Riwayat Kas Keluar; tidak menyediakan transaksi pembelian perlengkapan, renovasi, atau pemeliharaan aset.
* Pada sidebar Bendahara, menu pengelolaan pegawai ditampilkan dengan label **Data Guru**.
* Dashboard Bendahara menampilkan area **Master Data** dan **Transaksi**, termasuk akses kelola data, gaji, pembayaran aktual, kas, jurnal, dan laporan.
* Dashboard Kepala Sekolah menggunakan susunan yang sama dengan dashboard Bendahara untuk ringkasan transaksi, grafik arus kas, dan penggajian terbaru. Pada bagian Master Data, Kepala Sekolah hanya melihat kartu jumlah Siswa Aktif dan Guru/Pegawai Aktif; kartu Komponen Gaji dan Sumber Dana serta tautan pengelolaan tidak ditampilkan.
* Sidebar menampilkan satu menu **Pembayaran SPP** yang membuka daftar siswa dengan filter siswa dan jenjang. Bendahara dapat membuka form pembayaran melalui tombol Bayar pada baris siswa; Kepala Sekolah hanya dapat melihat detail dan riwayat.
* Halaman riwayat Kas Masuk/Keluar, Jurnal Umum, Buku Besar, dan Laporan Keuangan menggunakan tampilan yang sama untuk Bendahara dan Kepala Sekolah. Perbedaan aksesnya adalah Kepala Sekolah hanya dapat melihat atau mengekspor laporan; ia tidak dapat membuat, mengubah, atau menghapus data keuangan.
* Semua halaman keuangan yang tersedia untuk Kepala Sekolah hanya-baca. Aksi yang dapat mengubah data hanya persetujuan/penolakan status penggajian per pegawai.
* **Ringkasan Saldo Real-Time:** Menampilkan informasi total Kas Masuk, total seluruh Kas Keluar, dan Saldo Akhir saat ini:
  $$\text{Saldo Akhir} = \sum \text{Kas Masuk aktif} - \sum \text{Kas Keluar}$$
* **Laporan Buku Kas:** Laporan mutasi kas masuk dan kas keluar berdasarkan filter periode (bulanan/tahunan) yang dapat diekspor ke format PDF atau Excel.
* Halaman Laporan Keuangan dan PDF memakai kepala laporan **SLB MINI BAKTI**, periode, ringkasan kas, dan tabel akun yang dikelompokkan menurut jenis: Aset, Liabilitas, Aset Neto, Pendapatan, dan Beban. Nilai debit, kredit, saldo, dan ringkasan periode tetap memakai perhitungan yang sama; CSV tetap mengekspor transaksi.

### 5.5. Integrasi Antarmodul
* Alur integrasi penggajian mencakup pencatatan Kas Masuk, generate gaji per pegawai, pengajuan, penolakan dan perbaikan, persetujuan, pembayaran, pembentukan Kas Keluar dan jurnal, pembaruan laporan serta buku besar, dan penerbitan slip PDF.
* Nilai transaksi harus konsisten pada modul sumber dan turunannya: jurnal debit/kredit seimbang, buku besar memuat transaksi terkait, laporan dan dashboard menghitung saldo dari kas aktif, serta pembayaran satu pegawai tidak mengubah status pegawai lain.
* Kas masuk Dana BOS, Donatur, dan pembayaran SPP, serta Kas Keluar dari pembayaran gaji, otomatis membuat jurnal. Buku Besar menampilkan baris dari jurnal yang telah diposting pada akun yang dipilih.
* Data awal Dana BOS dan Donatur pada `DataAwalSeeder` juga dibuat sebagai transaksi Kas Masuk dan jurnal satu kali; menjalankan seeder kembali tidak menggandakan transaksi tersebut.
* Alur lintas modul divalidasi melalui tes fitur end-to-end yang menggunakan route aplikasi dan memeriksa perubahan status, nominal, jurnal, laporan, dan slip.

## 6. Kebutuhan Non-Fungsional (Non-Functional Requirements)

* **Integritas Data Transaksi:** Proses konfirmasi pembayaran gaji dan pencatatan ke kas keluar harus dieksekusi dalam satu transaksi basis data (*atomic transaction*) agar tidak terjadi selisih antara data gaji yang dibayar dan saldo kas.
* **Keamanan Akses:** Sistem dilengkapi halaman *login* dan pembatasan hak akses sesuai peran pengguna. Password akun, termasuk akun yang dibuat melalui seeder, wajib disimpan sebagai hash bcrypt menggunakan mekanisme hashing Laravel dan tidak boleh disimpan sebagai teks biasa. Kepala Sekolah hanya dapat membuka persetujuan penggajian dan halaman laporan/riwayat keuangan dalam mode baca-saja; Bendahara tidak dapat menyetujui atau menolak penggajian.
* Form login menyediakan tombol ikon mata untuk menampilkan atau menyembunyikan kata sandi sebelum dikirim.
* **Audit Trail:** Aktivitas penting tetap dicatat di backend, tanpa menyediakan halaman atau menu Log Aktivitas.
* **Antarmuka Responsif:** Tampilan menyesuaikan berbagai lebar layar komputer, laptop, tablet, dan ponsel; kartu, form, header, serta konten dapat mengalir ulang tanpa mengunci aplikasi pada satu ukuran layar. Tabel tetap dapat digulir horizontal pada layar sempit.
* Logo SIPEBAKTI ditampilkan secara responsif dengan lebar maksimum 150px pada halaman login dan sebagai identitas sidebar dashboard.

## 7. Alur Kerja Utama (Core User Flow)

1. **Pencatatan Dana:** Admin mencatat dana masuk pada menu **Kas Masuk**, sehingga saldo kas bertambah.
2. **Persiapan Gaji:** Pada akhir bulan, Admin membuka menu **Penggajian** dan memilih periode bulan berjalan.
3. **Kalkulasi & Validasi:** Sistem membuat baris penggajian per pegawai aktif, menghitung `Gaji Pokok + Tunjangan`, dan menjalankan pengecekan anomali.
4. **Pengajuan & Persetujuan:** Bendahara mengajukan setiap baris pegawai; Kepala Sekolah menyetujui atau menolak status baris tersebut secara individual.
5. **Perbaikan Pengajuan Ditolak:** Jika baris ditolak, Bendahara melihat alasan penolakan, memperbaiki rincian nominal, lalu menyimpan untuk mengajukannya kembali ke Kepala Sekolah.
6. **Pembayaran & Pencatatan Kas Keluar:** Setelah pembayaran aktual dilakukan, Bendahara mencatat pembayaran pegawai yang telah disetujui. Setiap pembayaran membuat transaksi **Kas Keluar** individual dan mengurangi saldo kas sesuai nominal pegawai. Tindakan Bendahara ini bukan persetujuan status penggajian.
7. **Pelaporan:** Bendahara mencetak slip gaji individual; Kepala Sekolah melihat dan mengunduh laporan keuangan.

## 7. Deployment dan Migrasi Database

* Deploy kode aplikasi bersama seluruh file migration yang menjadi bagian dari rilis yang sama.
* Sebelum memperbarui database hosting, buat cadangan database lalu jalankan `php artisan migrate --force`.
* Periksa `php artisan migrate:status` dan pastikan migration yang dibutuhkan berstatus **Ran**. Error tabel atau kolom tidak ditemukan biasanya menandakan kode dan skema database belum berasal dari rilis yang sama.