# Geetapan Na POS

Aplikasi kasir berbasis HTML, CSS, JavaScript, dan PHP untuk autentikasi login/logout. Tidak memerlukan instalasi paket, build, atau database server. Mode login memerlukan PHP; membuka `index.html` secara langsung hanya untuk preview tanpa autentikasi.

## Menjalankan aplikasi

1. Untuk mencoba tanpa server, buka `index.html` dengan browser.
2. Untuk menjalankan aplikasi dengan login, letakkan proyek di document root web server (misalnya `C:\laragon\www`) dan jalankan Apache Laragon.
3. Buka `http://localhost/<folder-proyek>/` atau `http://localhost/<folder-proyek>/login.php`. Halaman utama mengarahkan ke login jika belum masuk, lalu menampilkan dashboard setelah berhasil login.
4. Jangan gunakan `file://`, Live Server, atau `npm start` untuk halaman login; server tersebut tidak menjalankan PHP.

### Konfigurasi login PHP

`login.php` memakai session PHP. Akun awal `admin` menggunakan kata sandi yang diberikan saat setup. Pengaturan profil dapat mengubah nama, username/email, dan kata sandi. Kata sandi disimpan sebagai hash di `auth-config.local.php`, file tersebut dikecualikan dari Git dan akses web. Tombol **Keluar** mengakhiri session dan kembali ke halaman login.

Contoh membuat hash dari terminal Laragon:

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe' -r "echo password_hash('ganti-dengan-kata-sandi-kuat', PASSWORD_DEFAULT);"
```

Untuk instalasi baru tanpa konfigurasi lokal, buat hash seperti di atas lalu atur environment `GEETAPAN_USERNAME` dan `GEETAPAN_PASSWORD_HASH` pada Apache/PHP.

Dashboard masih menggunakan markup HTML statis, tetapi disajikan melalui `index.php` yang memeriksa session. Aturan `.htaccess` mengarahkan akses langsung ke `index.html` kembali ke pemeriksaan session tersebut.

## Penyimpanan data

Menu, stok, pengaturan biaya layanan, dan transaksi tersimpan otomatis di `localStorage` browser yang digunakan. Data tidak tersinkron ke browser atau perangkat lain. Gunakan tombol unduh di kanan atas untuk membuat cadangan JSON secara berkala. Ekspor transaksi CSV/JSON tersedia pada halaman Laporan.

## Alur utama

- **Kasir:** pilih menu dan jumlah, tambahkan catatan item, pilih tipe pesanan serta metode bayar, lalu selesaikan transaksi. Kanal GoFood, GrabFood, dan ShopeeFood otomatis memakai metode `Platform Online`; WhatsApp tetap dapat memakai Tunai, QRIS, E-Wallet, atau Transfer.
- **QRIS:** pilih metode QRIS di panel kasir, lalu unggah gambar QRIS resmi dari bank/PJP Geetapan Na. Gambar tersimpan di browser perangkat ini dan ditampilkan bersama total pesanan.
- **Antrean dapur:** gerakkan status pesanan dari Menunggu sampai Selesai; cetak tiket dapur dari kartu pesanan.
- **Menu & stok:** tambah/edit/hapus menu, atur stok dan ambang stok menipis, atau nonaktifkan ketersediaan. Pilih **Edit Gambar** pada kartu Kasir atau tabel Menu & Stok untuk mengunggah JPG/PNG/WEBP (maks. 5 MB), mengatur zoom/posisi/rotasi, memperbarui detail, lalu menyimpan otomatis ke `localStorage`. Gambar dipotong menjadi JPEG 640×390; tanpa foto, ilustrasi menu tetap digunakan. **Edit Menu & Gambar** membuka editor lengkap untuk pengelolaan katalog.
- **Laporan:** filter rentang tanggal untuk melihat omzet, transaksi, menu terlaris, pembayaran, kanal, dan riwayat.

Data awal dimuat otomatis saat pertama kali aplikasi dibuka. Hindari menghapus data situs/browser sebelum mencadangkan transaksi yang ingin disimpan.
