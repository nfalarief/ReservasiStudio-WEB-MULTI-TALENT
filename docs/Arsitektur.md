# Arsitektur dan ERD

Setiap studio memiliki satu baris tenants dalam database dan skema bersama. ERD berikut menampilkan tabel domain dan kolom utama. Tabel sesi, cache, antrean dan metadata migrasi mengikuti Laravel.

```mermaid
erDiagram
    TENANTS ||--o{ USERS : mempekerjakan
    TENANTS ||--o{ ROOMS : memiliki
    TENANTS ||--o{ FACILITIES : menyediakan
    TENANTS ||--o{ BOOKINGS : menerima
    ROOMS ||--o{ BOOKINGS : digunakan
    USERS o|--o{ BOOKINGS : memesan
    USERS ||--o{ NOTIFICATIONS : menerima
    TENANTS {
        bigint id PK
        string name
        string address
        string city
        text description
        string instructions
        boolean verified
        int opens
        int closes
    }
    USERS {
        bigint id PK
        bigint tenant_id FK "nullable"
        string email UK
        string name
        string password
        string role
        boolean active
    }
    ROOMS {
        bigint id PK
        bigint tenant_id FK
        string name
        int capacity
        int price
        timestamp deleted_at
    }
    FACILITIES {
        bigint id PK
        bigint tenant_id FK
        string name
        string kind
    }
    BOOKINGS {
        bigint id PK
        bigint tenant_id FK
        bigint room_id FK
        bigint user_id FK "nullable"
        string guest
        date day
        int start
        int end
        int total
        string status
        string payment
        string proof
        int rating
        text review
    }
    NOTIFICATIONS {
        uuid id PK
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
    }
```

## Batas akses

- Pengguna admin dan pelanggan tidak terikat ke satu tenant. Identitas login bersifat global dengan email unik. Pemilik dan staf mendapatkan tenant_id dari pendaftaran studio atau relasi tim pemilik. Formulir publik tidak menerima penetapan role atau tenant_id.
- Middleware auth dan ActiveAccount memeriksa sesi, status aktif, peran dan keanggotaan studio. Model Business menerapkan global scope terhadap Tenant, Room, Facility dan Booking. Pengguna operator hanya melihat studio sendiri. Pelanggan hanya bisa membaca reservasi dengan user_id miliknya. Tamu tidak memperoleh baris reservasi melalui kueri biasa.
- Akun staf dikelola melalui relasi team milik tenant aktif, dibatasi lagi dengan role staff. Aksi platform disediakan khusus untuk admin. BookingPolicy mengatur akses ke bukti, pengelolaan operator dan kepemilikan pelanggan. File tidak tersedia melalui direktori public.
- Dua kebutuhan publik memakai kueri terbatas. Kalender mengambil jam mulai dan selesai berdasarkan pasangan tenant dan ruangan. Daftar ulasan hanya mengambil nilai dan teks dari studio terverifikasi. Keduanya harus mencakup sesi pelanggan lainnya tanpa mengungkap nama, bukti atau nominal.
- Foreign key gabungan bookings(tenant_id, room_id) mengacu ke rooms(tenant_id, id). Soft delete ruangan mempertahankan riwayat. Satu reservasi menyimpan satu status pembayaran terkini dan maksimal satu ulasan. Notifikasi menggunakan relasi polimorfik Laravel ke akun penerima.

## Konsistensi transaksi

Semua penulisan jadwal baru melalui App/Services/Reservation.php. Transaksi mengunci baris ruangan dengan SELECT FOR UPDATE sebelum memeriksa konflik, termasuk saat belum ada reservasi. Kunci baca tenant menjaga konsistensi verifikasi dan jam buka. Kueri konflik memakai pembacaan terkunci dan indeks room_id, day, start, end.

Dua interval bertabrakan jika awal lama lebih kecil dari akhir baru dan akhir lama lebih besar dari awal baru. Sesi 10–12 dan 12–13 boleh berdampingan. Hanya status Batal yang melepaskan slot. Harga dihitung dari tarif ruangan yang dikunci. Perubahan status mengunci baris reservasi, memeriksa policy dan memvalidasi status sebelumnya.

## Struktur kode

- routes/web.php mendefinisikan rute dan pembatasan peran.
- app/Http/Requests/StudioRequest.php memvalidasi masukan aksi.
- app/Http/Controllers/StudioController.php menangani permintaan, kueri halaman, autentikasi dan laporan.
- app/Services/Reservation.php menangani aturan reservasi dan notifikasi.
- resources/views berisi katalog, kalender, formulir akun, dashboard, pengaturan dan laporan.
- database/migrations, factories dan seeders mendefinisikan skema serta data demonstrasi.
