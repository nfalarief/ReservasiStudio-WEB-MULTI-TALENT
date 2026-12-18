# StudioSync
Pelanggan membandingkan studio terverifikasi dan memesan ruangan. Pemilik mengatur inventaris dan keuangan, staf menjalankan sesi dan admin mengawasi platform.

1. Tetapkan batas akses dan skema. Periksa relasi dan indeks.
2. Siapkan Laravel, MySQL, sesi dan peran. Uji migrasi dan login.
3. Batasi kueri bisnis berdasarkan tenant pengguna. Uji akses silang.
4. Kunci ruangan saat menulis jadwal dan reservasi. Uji benturan dan harga.
5. Hubungkan katalog, pembayaran, operasional, ulasan, notifikasi dan laporan dengan Blade. Uji alur dan build produksi.
6. Siapkan data demo, verifikasi server dan tulis panduan.

```mermaid
erDiagram
 TENANTS ||--o{ USERS : mempekerjakan
 TENANTS ||--o{ ROOMS : memiliki
 TENANTS ||--o{ FACILITIES : menyediakan
 TENANTS ||--o{ BOOKINGS : menerima
 ROOMS ||--o{ BOOKINGS : dijadwalkan
 USERS o|--o{ BOOKINGS : memesan
 USERS ||--o{ NOTIFICATIONS : menerima
```
Pembayaran dan ulasan masing-masing satu per reservasi sehingga disimpan di bookings. Jadwal tutup khusus memakai blok waktu di tabel yang sama.
