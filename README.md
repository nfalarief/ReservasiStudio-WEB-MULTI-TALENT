# StudioSync

Aplikasi reservasi studio musik untuk praktikum multi-tenant. Server pengembangan menggunakan [127.0.0.1 port 8000](http://127.0.0.1:8000). Antarmuka Blade menggunakan Tailwind CSS, Alpine.js, Lucide, dan Plus Jakarta Sans yang dibundel Vite. Laravel 13 menangani sesi, otorisasi, notifikasi database, transaksi MySQL dan laporan Dompdf.

- [Analisis kebutuhan dan rencana implementasi](docs/Rencana.md)
- [ERD dan isolasi data](docs/Arsitektur.md)
- [Masuk](http://127.0.0.1:8000/masuk) · [Daftar](http://127.0.0.1:8000/daftar)

## Menjalankan instalasi yang sudah disiapkan

Dari folder proyek, pastikan MySQL berjalan. Jika server Laravel sudah aktif, langsung buka tautan di atas. Jika server berhenti, jalankan perintah berikut.

```sh
php artisan serve --host=127.0.0.1 --port=8000
```

Tidak perlu mengulang seeder pada database yang sudah berisi akun demo. Setelah mengubah CSS, JavaScript atau kelas Tailwind di Blade, jalankan `npm run build` atau gunakan `npm run dev` di terminal kedua.

## Instalasi baru di macOS Apple Silicon

Diuji dengan PHP 8.4, Composer 2, MySQL 9.4, Node 24 dan npm. Gunakan PHP 8.3 atau lebih baru yang kompatibel dengan composer.lock. Pastikan ekstensi pdo_mysql, mbstring, dom, fileinfo dan pdo_sqlite tersedia. Bila Homebrew sudah terpasang di /opt/homebrew, instal komponen yang belum ada.

```sh
eval "$(/opt/homebrew/bin/brew shellenv)"
brew install php@8.4 composer mysql node@24
export PATH="/opt/homebrew/opt/php@8.4/bin:/opt/homebrew/opt/node@24/bin:$PATH"
brew services start mysql
php -v
composer -V
node -v
mysql -u root -p -e "CREATE DATABASE studiosync CHARACTER SET utf8mb4; CREATE DATABASE studiosync_test CHARACTER SET utf8mb4;"
```

Gunakan kredensial MySQL lokal. Tekan Enter jika akun pengembangan belum memiliki kata sandi. Di direktori proyek baru jalankan perintah berikut.

```sh
composer install
cp -n .env.example .env
php artisan key:generate
npm ci
npm run build
```

Atur DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3306, DB_DATABASE=studiosync, DB_USERNAME dan DB_PASSWORD di .env. Jangan bagikan .env. Gunakan APP_ENV=local untuk seeder demo. Jangan membuat ulang APP_KEY pada instalasi aktif.

```sh
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Bukti pembayaran berada di penyimpanan privat. Tidak perlu membuat tautan publik storage. Untuk unggahan 3 MB, sesuaikan upload_max_filesize dan post_max_size PHP bila nilainya lebih kecil.

## Akun demo

Kata sandi semua akun adalah `password`. Gunakan hanya untuk demonstrasi lokal.

| Peran | Studio | Email |
|---|---|---|
| Super Admin | Platform | admin@studiosync.test |
| Pemilik | Ruang Nada, Jakarta | owner1@studiosync.test |
| Staf | Ruang Nada | staff1@studiosync.test |
| Pemilik | Orbit Sound, Bandung | owner2@studiosync.test |
| Staf | Orbit Sound | staff2@studiosync.test |
| Pemilik | Laras Lab, Yogyakarta | owner3@studiosync.test |
| Staf | Laras Lab | staff3@studiosync.test |
| Pelanggan | Lintas studio | customer@studiosync.test |

## Alur demonstrasi

1. Daftar dengan opsi pemilik studio. Lengkapi profil, petunjuk pembayaran, jam buka, fasilitas, alat, ruangan dan tarif. Admin memverifikasi lewat Dashboard → Kelola studio. Admin dapat menangguhkan publikasi dan menonaktifkan akun pengguna.
2. Masuk sebagai pelanggan. Cari studio berdasarkan kota, harga atau fasilitas. Pilih tanggal, jam mulai dan durasi pada kalender. Tarif dikalikan jumlah jam di server. Reservasi berstatus Menunggu langsung menahan slot.
3. Buka Reservasi dan unggah gambar JPG atau PNG maksimal 3 MB. Untuk demo gunakan gambar uji tanpa data sensitif. Status menjadi Ditinjau. Pemilik atau staf dapat menolak bukti agar pelanggan mengunggah ulang, atau mengonfirmasi pembayaran sehingga status menjadi Lunas dan Dikonfirmasi.
4. Staf melakukan check-in pada tanggal sesi, lalu check-out. Pelanggan bisa memberi satu ulasan dan nilai 1–5 setelah sesi selesai. Periksa Notifikasi untuk riwayat perubahan.
5. Pelanggan boleh membatalkan selama Menunggu. Operator dapat membatalkan sesi terkonfirmasi dan mencatat pengembalian dana setelah dana dikembalikan secara manual. Pembayaran dan pengembalian tidak terhubung ke bank.
6. Untuk pelanggan langsung, staf memilih Atur jadwal dan mengisi nama. Pembayaran offline bisa langsung dikonfirmasi. Pemilik juga bisa menutup slot tanpa biaya dan membukanya kembali dari Reservasi.
7. Buka Pendapatan sebagai pemilik. Filter tanggal sesi dan unduh PDF. Hanya pembayaran Lunas yang dijumlahkan. Mengubah tarif tidak mengubah nominal reservasi lama.

Semua waktu menggunakan WIB, interval satu jam penuh, jadwal harian yang sama dan sesi selesai maksimal pukul 24.00. Perubahan jam operasional berlaku untuk pemesanan baru. Reservasi menunggu tidak kedaluwarsa otomatis. Fasilitas berlaku untuk seluruh studio.

## Pengujian

```sh
vendor/bin/phpunit
npm run build
```

PHPUnit standar menggunakan SQLite dalam memori. Untuk pembuktian locking, gunakan server MySQL lokal yang memiliki database terpisah bernama studiosync_test. **Seluruh isi database uji dibangun ulang oleh RefreshDatabase.** Jangan gunakan database uji untuk data penting. Kosongkan DB_URL dan bersihkan cache konfigurasi sebelum pengujian.

```sh
php artisan config:clear
sh tests/mysql.sh
```

Skrip menjalankan suite pada MySQL, mengisi data uji, lalu menjalankan dua proses PHP dengan koneksi terpisah melalui tests/concurrency.php. Keduanya menunggu sinyal sebelum memesan slot identik. Hasil yang diharapkan adalah satu sukses, satu konflik validasi dan tepat satu baris tersimpan. Suite juga mencakup registrasi, verifikasi, pembatasan peran, isolasi tenant, inventaris, benturan parsial, slot bersebelahan, pembayaran, pengembalian, ulasan dan PDF.
