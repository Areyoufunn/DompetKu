# 💰 DompetKu — Aplikasi Pencatatan Keuangan Pribadi

Aplikasi web pencatatan keuangan pribadi dengan fitur **Smart Allocation** yang otomatis mendistribusikan tabungan ke target belanja.

![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green)

## ✨ Fitur Utama

- **Autentikasi** — Login & register dengan bcrypt password hashing
- **3 Tipe Transaksi** — Pemasukan, Pengeluaran, Tabungan
- **Smart Allocation** — Tabungan otomatis terdistribusi ke target belanja berdasarkan persentase
- **Target Belanja** — Buat target pembelian barang dengan progress tracking
- **Dashboard** — Saldo kumulatif, statistik per-bulan, grafik pengeluaran (Chart.js)
- **Export CSV** — Download riwayat transaksi dalam format CSV
- **Responsive** — Mobile-first design dengan desktop grid layout

## 📸 Screenshot

| Login | Dashboard |
|:---:|:---:|
| Halaman login/register | Dashboard dengan saldo & statistik |

## 🛡️ Keamanan

- **Prepared Statements** — Semua query SQL menggunakan parameterized queries
- **XSS Prevention** — Output HTML di-escape sebelum rendering
- **CSRF Protection** — Token-based validation pada setiap mutation
- **Input Validation** — Validasi tipe data, format, dan panjang di server-side
- **Password Hashing** — bcrypt via `password_hash()`

## 🚀 Instalasi

### Prasyarat
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Web server (Apache/Nginx) atau Laragon/XAMPP

### Langkah

1. **Clone repository**
   ```bash
   git clone https://github.com/username/aplikasi_pencatatan_keuangan.git
   ```

2. **Pindahkan ke folder web server**
   ```bash
   # Laragon
   cp -r aplikasi_pencatatan_keuangan C:/laragon/www/

   # XAMPP
   cp -r aplikasi_pencatatan_keuangan C:/xampp/htdocs/
   ```

3. **Buat database**
   ```bash
   mysql -u root -p -e "CREATE DATABASE db_keuangan"
   mysql -u root -p db_keuangan < database.sql
   ```

4. **Konfigurasi koneksi** — Edit `koneksi.php` sesuai environment:
   ```php
   $host = "localhost";
   $user = "root";
   $pass = "";        // Sesuaikan password MySQL
   $db   = "db_keuangan";
   ```

5. **Akses aplikasi**
   ```
   http://localhost/aplikasi_pencatatan_keuangan/
   ```

## 📁 Struktur Proyek

```
aplikasi_pencatatan_keuangan/
├── index.php        → Frontend SPA (HTML + JavaScript)
├── api.php          → Backend REST API (Auth + CRUD)
├── koneksi.php      → Konfigurasi koneksi database
├── database.sql     → SQL schema (3 tabel)
├── style.css        → Stylesheet (mobile-first responsive)
├── lucide.js        → Icon library (bundled)
├── .gitignore
├── LICENSE
└── README.md
```

## 🗄️ Database Schema

| Tabel | Deskripsi |
|---|---|
| `users` | Data user (username, password hash) |
| `transactions` | Transaksi keuangan (income/expense/saving) |
| `goals` | Target belanja dengan persentase alokasi |

## 📡 API Endpoints

| Endpoint | Method | Auth | Deskripsi |
|---|---|---|---|
| `?action=login` | POST | ❌ | Login |
| `?action=register` | POST | ❌ | Register |
| `?action=logout` | GET | ❌ | Logout |
| `?action=check_session` | GET | ❌ | Cek status login |
| `?month=&year=` | GET | ✅ | Transaksi per bulan |
| `?action=balance` | GET | ✅ | Saldo kumulatif |
| `?action=goals` | GET | ✅ | Daftar target aktif |
| `?action=chart_data` | GET | ✅ | Data grafik pengeluaran |
| `?action=export` | GET | ✅ | Export CSV |
| *(default)* | POST | ✅ | Tambah/edit transaksi |
| `?action=add_goal` | POST | ✅ | Tambah target |
| `?action=delete_goal&id=` | DELETE | ✅ | Hapus target |
| `?id=` | DELETE | ✅ | Hapus transaksi |

## 🛠️ Tech Stack

- **Backend**: PHP 8 (MySQLi Prepared Statements)
- **Database**: MySQL / MariaDB
- **Frontend**: Vanilla JavaScript (SPA)
- **Styling**: CSS3 (Mobile-first, Responsive Grid)
- **Icons**: [Lucide Icons](https://lucide.dev/)
- **Charts**: [Chart.js](https://www.chartjs.org/)

## 📄 Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE).
