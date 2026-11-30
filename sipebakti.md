# Product Requirements Document (PRD)

**Nama Proyek:** Sistem Informasi Kas & Penggajian Berbasis Web

**Versi Dokumen:** 1.5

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
* Penambahan sumber Dana BOS atau Donatur membuat transaksi Kas Masuk otomatis berdasarkan tanggal dan nominal pada master sumber dana.
* Data siswa dan pembayaran SPP dikelola pada menu terpisah. Menambah atau mengubah biodata siswa tidak membuat transaksi; pembayaran dicatat melalui form Pembayaran SPP.
* Data siswa mencatat jenjang pendidikan: **TK**, **SD**, **SMP**, atau **SMA**.
* Pilihan kelas mengikuti jenjang: **TK A/B**, **SD 1-6**, **SMP 1-3**, atau **SMA 1-3**; nilai kelas tidak dapat dipasangkan dengan jenjang yang salah.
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
      * Dapat memilih beberapa atau semua baris berstatus Draft pada rincian periode dan mengajukannya sekaligus; proses gagal seluruhnya jika ada status yang sudah berubah.
   * Mencatat pembayaran aktual untuk gaji yang telah disetujui. Bendahara tidak menyetujui atau menolak status penggajian.
   * Mencetak slip gaji dan laporan arus kas.
2. **Kepala Sekolah / Pimpinan / Approver:**
   * Melihat riwayat Kas Masuk/Kas Keluar, Jurnal Umum, Buku Besar, dan laporan keuangan; laporan dapat diunduh dalam PDF/Excel.
   * Menyetujui penggajian per pegawai atau secara bulk untuk beberapa pengajuan terpilih. Penolakan dilakukan per pegawai agar alasannya spesifik.
   * Akses ke riwayat kas, jurnal, buku besar, dan laporan bersifat baca-saja; tidak dapat menambah, mengubah, atau membatalkan data.
   * Dapat melihat daftar dan detail Data Siswa, riwayat transaksi Pembayaran SPP, Data Guru, dan Sumber Dana. Seluruh akses tersebut hanya-baca; tidak dapat menambah, mengubah, atau menghapus data. Tidak mengakses master data lainnya, pembayaran aktual gaji, slip gaji, atau log aktivitas.

## 5. Kebutuhan Fungsional (Functional Requirements)

### 5.1. Modul Master Data Siswa, Pegawai & Komponen Gaji
* Data siswa menyimpan jenjang pendidikan yang dipilih dari **TK**, **SD**, **SMP**, atau **SMA**, serta kelas yang pilihannya disesuaikan dengan jenjang tersebut.
* Menyimpan informasi dasar pegawai (ID/NIP, Nama Lengkap, Jabatan, Status Aktif, Nomor Rekening).
* Jabatan dipilih dari kategori **Guru**, **Staf**, atau **Kepala Sekolah**. NIP dibuat otomatis berurutan per kategori: **GR-001** untuk Guru, **STF-001** untuk Staf, dan **KPL-001** untuk Kepala Sekolah.
* NIP tidak dapat diedit manual. Jika kategori jabatan berubah, sistem membuat NIP berikutnya dengan prefix kategori baru; data jabatan lama seperti “Staf Tata Usaha” dinormalisasi menjadi “Staf”.
* Nama Bank dipilih melalui dropdown yang berisi BCA, BRI, BNI, Bank Mandiri, BTN, BSI, CIMB Niaga, dan Bank Danamon; pilihan bank boleh dikosongkan.
* Mengatur nominal **Gaji Pokok** dan **Tunjangan** untuk masing-masing pegawai.
* Komponen tunjangan untuk masing-masing pegawai dipisahkan menjadi **Transportasi**, **BPJS**, dan **Tunjangan Lainnya**.
* Penggajian mengambil snapshot gaji pokok dan seluruh rincian tunjangan langsung dari data pegawai/guru.

### 5.2. Modul Kas Masuk
* **Input Kas Masuk:** Admin dapat mencatat setiap pemasukan dana dengan mengisi tanggal transaksi, sumber dana, nominal pemasukan, dan keterangan.
* **Riwayat Kas Masuk:** Menampilkan daftar seluruh dana yang masuk beserta total akumulasinya.
* **Pembayaran SPP:** Form transaksi terpisah menyediakan pilihan siswa, jenjang siswa (otomatis dari data induk), tanggal pembayaran, dan nominal yang dimasukkan untuk transaksi tersebut. Transaksi menyimpan snapshot jenjang pada saat pembayaran. Riwayat transaksi SPP dapat difilter berdasarkan jenjang, siswa, dan tanggal. Setiap pembayaran tetap membentuk Kas Masuk dan jurnal Pendapatan SPP; membuat atau mengubah data siswa tidak membuat transaksi.
* Setiap transaksi kas masuk otomatis menjurnal debit ke akun **Kas** dan kredit ke akun pendapatan yang sesuai sumbernya (**Pendapatan SPP**, **Pendapatan Dana BOS**, atau **Pendapatan Donatur**) dari daftar COA.
* Riwayat dan detail Kas Masuk menampilkan kode serta nama akun pendapatan yang digunakan pada sisi kredit jurnal transaksi.

### 5.2.1. Modul Master Sumber Dana
* Admin dapat menambah, mengubah, melihat, dan menonaktifkan sumber Dana BOS dan Donatur.
* Sumber Dana menyimpan jenis, nama, tanggal, nominal, keterangan, dan status aktif.
* Menambah sumber Dana BOS atau Donatur otomatis membuat satu transaksi Kas Masuk sesuai nominal dan tanggal. Data siswa tidak membuat transaksi SPP otomatis.
* Nama Dana BOS atau nama Donatur tetap dapat dipilih pada form Kas Masuk Dana BOS/Donatur untuk pencatatan tambahan.

### 5.3. Modul Penggajian & Kas Keluar
* **Generate Gaji Bulanan:** Sistem menghitung total gaji setiap pegawai aktif pada periode bulan/tahun yang dipilih dengan rumus:
  $$\text{Total Gaji} = \text{Gaji Pokok} + \text{Tunjangan}$$
* Setiap pegawai memiliki satu baris penggajian mandiri dalam periode tersebut. Bulan/tahun hanya menjadi penanda periode, bukan satu transaksi gabungan.
* Pengajuan, status persetujuan, pembayaran, transaksi Kas Keluar, dan slip dicatat secara terpisah untuk masing-masing pegawai.
* **Deteksi Anomali Gaji:** Sistem membandingkan draf gaji bulan berjalan dengan periode sebelumnya untuk pegawai yang sama. Setiap selisih nominal sekecil apa pun (ambang 0%, dibandingkan hingga ketelitian dua angka desimal) ditandai sebagai anomali dan nilai selisihnya ditampilkan.
* **Validasi Saldo Kas:** Sebelum pembayaran gaji seorang pegawai dikonfirmasi, sistem mengecek apakah saldo kas saat itu mencukupi untuk nominal gaji pegawai tersebut.
* **Konfirmasi Pembayaran (Otomatis Kas Keluar):** Konfirmasi pembayaran mengubah status pegawai tersebut menjadi *Dibayarkan* dan membuat satu transaksi **Kas Keluar** sebesar gajinya. Pegawai lain dalam periode yang sama tidak ikut dibayar atau berubah status.
* **Perbaikan Penggajian Ditolak:** Bendahara dapat memperbaiki gaji pokok dan rincian tunjangan pada baris yang ditolak. Sistem menghitung ulang total gaji dan total periode, menghapus metadata penolakan sebelumnya, lalu mengirim baris tersebut kembali ke antrean persetujuan Kepala Sekolah.
* **Aksi Bulk Penggajian:** Bendahara dapat memilih beberapa atau semua baris Draft dalam satu periode untuk diajukan sekaligus; Kepala Sekolah dapat memilih beberapa atau semua pengajuan pada halaman antrean untuk disetujui sekaligus. Penolakan tetap individual dan semua item harus masih pada status yang sesuai agar batch diproses secara atomik.
* Jurnal pembayaran gaji otomatis menggunakan akun **Beban Penggajian** sebagai debit dan akun **Kas** sebagai kredit, keduanya diambil dari COA.
* Riwayat dan detail Kas Keluar menampilkan kode serta nama akun beban yang digunakan pada jurnal transaksi.
* Form jurnal manual mengambil akun aktif dari COA dan mengelompokkannya menurut jenis akun, termasuk Pendapatan dan Beban.
* Tabel Jurnal Umum memakai kolom **Tanggal**, **Keterangan**, **Ref** (kode akun), **Debet**, dan **Kredit**. Setiap baris menampilkan akun, uraian, serta jumlah pada sisi debit atau kredit, dengan total seimbang per jurnal.
* Pada Jurnal Umum, Buku Besar, dan Laporan Keuangan (termasuk laporan PDF), nominal nol ditampilkan sebagai tanda pisah (**-**) alih-alih **Rp 0**.
* **Slip Gaji:** Slip PDF dibuat dan tersedia pada baris pegawai setelah pembayaran individualnya berstatus Dibayarkan. Sebelum pembayaran, rincian penggajian menampilkan petunjuk dan tautan ke halaman Pembayaran Gaji.
* Isi slip gaji mencakup nomor slip unik, nama pegawai/guru, periode penggajian, gaji pokok, tunjangan transportasi, tunjangan BPJS, tunjangan lainnya, total penghasilan, tanggal pembayaran, dan status pembayaran.

### 5.4. Modul Dashboard & Pelaporan
* Dashboard dan sidebar menampilkan menu sesuai peran.
* Pada sidebar Bendahara, menu pengelolaan pegawai ditampilkan dengan label **Data Guru**.
* Dashboard Bendahara menampilkan area **Master Data** dan **Transaksi**, termasuk akses kelola data, pembayaran SPP, gaji, pembayaran aktual, kas, jurnal, dan laporan.
* Dashboard Kepala Sekolah menggunakan susunan yang sama dengan dashboard Bendahara untuk ringkasan transaksi, grafik arus kas, dan penggajian terbaru. Pada bagian Master Data, Kepala Sekolah hanya melihat kartu jumlah Siswa Aktif dan Guru/Pegawai Aktif; kartu Komponen Gaji dan Sumber Dana serta tautan pengelolaan tidak ditampilkan.
* Sidebar Kepala Sekolah menyediakan menu Data Siswa, Riwayat Pembayaran SPP, Data Guru, dan Sumber Dana. Data Siswa menyimpan jenjang pendidikan, bukan nominal SPP; nilai dan jenjang pembayaran hanya tercatat pada transaksi SPP dan riwayat tersebut bersifat baca-saja bagi Kepala Sekolah.
* Halaman riwayat Kas Masuk/Keluar, Jurnal Umum, Buku Besar, dan Laporan Keuangan menggunakan tampilan yang sama untuk Bendahara dan Kepala Sekolah. Perbedaan aksesnya adalah Kepala Sekolah hanya dapat melihat atau mengekspor laporan; ia tidak dapat membuat, mengubah, atau menghapus data keuangan.
* Semua halaman keuangan yang tersedia untuk Kepala Sekolah hanya-baca. Aksi yang dapat mengubah data hanya persetujuan/penolakan status penggajian per pegawai.
* **Ringkasan Saldo Real-Time:** Menampilkan informasi total Kas Masuk, total Kas Keluar (Penggajian), dan Saldo Akhir saat ini:
  $$\text{Saldo Akhir} = \sum \text{Kas Masuk} - \sum \text{Kas Keluar (Penggajian)}$$
* **Laporan Buku Kas:** Laporan mutasi kas masuk dan kas keluar berdasarkan filter periode (bulanan/tahunan) yang dapat diekspor ke format PDF atau Excel.

### 5.5. Integrasi Antarmodul
* Alur integrasi penggajian mencakup pencatatan Kas Masuk, generate gaji per pegawai, pengajuan, penolakan dan perbaikan, persetujuan, pembayaran, pembentukan Kas Keluar dan jurnal, pembaruan laporan serta buku besar, dan penerbitan slip PDF.
* Nilai transaksi harus konsisten pada modul sumber dan turunannya: jurnal debit/kredit seimbang, buku besar memuat transaksi terkait, laporan dan dashboard menghitung saldo dari kas aktif, serta pembayaran satu pegawai tidak mengubah status pegawai lain.
* Alur lintas modul divalidasi melalui tes fitur end-to-end yang menggunakan route aplikasi dan memeriksa perubahan status, nominal, jurnal, laporan, dan slip.

## 6. Kebutuhan Non-Fungsional (Non-Functional Requirements)

* **Integritas Data Transaksi:** Proses konfirmasi pembayaran gaji dan pencatatan ke kas keluar harus dieksekusi dalam satu transaksi basis data (*atomic transaction*) agar tidak terjadi selisih antara data gaji yang dibayar dan saldo kas.
* **Keamanan Akses:** Sistem dilengkapi halaman *login* dan pembatasan hak akses sesuai peran pengguna. Password akun, termasuk akun yang dibuat melalui seeder, wajib disimpan sebagai hash bcrypt menggunakan mekanisme hashing Laravel dan tidak boleh disimpan sebagai teks biasa. Kepala Sekolah hanya dapat membuka persetujuan penggajian dan halaman laporan/riwayat keuangan dalam mode baca-saja; Bendahara tidak dapat menyetujui atau menolak penggajian.
* **Log Aktivitas (Audit Trail):** Mencatat waktu dan pengguna yang melakukan penambahan kas masuk, perubahan komponen gaji, serta konfirmasi pembayaran.
* **Antarmuka Responsif:** Tampilan menyesuaikan berbagai lebar layar komputer, laptop, tablet, dan ponsel; kartu, form, header, serta konten dapat mengalir ulang tanpa mengunci aplikasi pada satu ukuran layar. Tabel tetap dapat digulir horizontal pada layar sempit.

## 7. Alur Kerja Utama (Core User Flow)

1. **Pencatatan Dana:** Admin mencatat dana masuk pada menu **Kas Masuk**, sehingga saldo kas bertambah.
2. **Persiapan Gaji:** Pada akhir bulan, Admin membuka menu **Penggajian** dan memilih periode bulan berjalan.
3. **Kalkulasi & Validasi:** Sistem membuat baris penggajian per pegawai aktif, menghitung `Gaji Pokok + Tunjangan`, dan menjalankan pengecekan anomali.
4. **Pengajuan & Persetujuan:** Bendahara mengajukan setiap baris pegawai; Kepala Sekolah menyetujui atau menolak status baris tersebut secara individual.
5. **Perbaikan Pengajuan Ditolak:** Jika baris ditolak, Bendahara melihat alasan penolakan, memperbaiki rincian nominal, lalu menyimpan untuk mengajukannya kembali ke Kepala Sekolah.
6. **Pembayaran & Pencatatan Kas Keluar:** Setelah pembayaran aktual dilakukan, Bendahara mencatat pembayaran pegawai yang telah disetujui. Setiap pembayaran membuat transaksi **Kas Keluar** individual dan mengurangi saldo kas sesuai nominal pegawai. Tindakan Bendahara ini bukan persetujuan status penggajian.
7. **Pelaporan:** Bendahara mencetak slip gaji individual; Kepala Sekolah melihat dan mengunduh laporan keuangan.