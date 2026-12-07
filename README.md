<div align="center">

# SINERGO — Modul Sidang Tugas Akhir

**Sistem Informasi Pengelolaan Sidang Tugas Akhir & Yudisium**  
Program Studi Rekayasa Perangkat Lunak S1 · Universitas Pendidikan Indonesia (Kampus di Cibiru)

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![React](https://img.shields.io/badge/React-19-61DAFB?style=for-the-badge&logo=react&logoColor=black)](https://react.dev)
[![TypeScript](https://img.shields.io/badge/TypeScript-7.x-3178C6?style=for-the-badge&logo=typescript&logoColor=white)](https://www.typescriptlang.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)](https://www.postgresql.org)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=for-the-badge&logo=docker&logoColor=white)](./Dockerfile)

</div>

---

**SINERGO — Modul Sidang Tugas Akhir** adalah aplikasi web untuk mendukung pengelolaan administrasi dan pelaksanaan tugas akhir mahasiswa pada Program Studi Rekayasa Perangkat Lunak (S1) UPI Kampus di Cibiru, terintegrasi dengan layanan Single Sign-On (SSO) program studi.

---

## Ruang Lingkup Portal

| Portal | Deskripsi Singkat |
| :--- | :--- |
| **Mahasiswa** | Pemantauan jadwal sidang terbuka, pencatatan bimbingan, serta pendaftaran dan pelacakan status tahapan tugas akhir hingga yudisium. |
| **Dosen** | Pengelolaan bimbingan mahasiswa serta penelaahan dan penilaian ujian tugas akhir sesuai penugasan. |
| **Kaprodi** | Verifikasi pendaftaran, pengelolaan penjadwalan & penugasan dosen, serta pengesahan akhir yudisium. |

---

## Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP 8.4+, Laravel `^13.17`, Inertia.js (`inertiajs/inertia-laravel ^3.8`) |
| **Frontend** | React `^19.3`, TypeScript `^7.0`, `@inertiajs/react ^3.11`, Tailwind CSS `^4.0`, Vite `^8.0`, Lucide React |
| **Autentikasi** | OpenID Connect (OIDC) dengan `firebase/php-jwt ^7.2` |
| **Database** | PostgreSQL |
| **Dokumen** | `phpoffice/phpword ^1.1` |
| **Containerization** | Docker (`php:8.4-fpm-alpine` + `nginx`) |

---

## Instalasi & Pengembangan Lokal

### Prasyarat
- **PHP `>= 8.4`** beserta ekstensi `pdo_pgsql`, `pgsql`, `zip`, `intl`, `openssl`, `mbstring`
- **Composer 2**
- **Node.js `>= 20`** dan `npm`
- Instance **PostgreSQL** dan kredensial SSO yang aktif

### Langkah Setup
1. **Clone repository dan masuk ke direktori proyek:**
   ```bash
   git clone https://github.com/Sistem-Informasi-RPL-UPI/Sinergo-Modul-Sidang.git
   cd Sinergo-Modul-Sidang
   ```
2. **Instal dependensi backend dan frontend:**
   ```bash
   composer install
   npm install
   ```
3. **Siapkan konfigurasi environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database (`DB_*`) dan autentikasi (`SSO_*`) pada berkas `.env`.
4. **Jalankan migrasi basis data:**
   ```bash
   php artisan migrate
   ```
5. **Jalankan server pengembangan:**
   ```bash
   composer run dev
   ```
   Atau jalankan build aset statis tanpa dev server Vite:
   ```bash
   npm run build
   php artisan serve
   ```

---

## Pengujian

```bash
npx tsc --noEmit
npm run build
./vendor/bin/phpunit --testdox
```

---

## Lisensi

Proyek ini dikembangkan untuk lingkungan internal Program Studi Rekayasa Perangkat Lunak S1, Universitas Pendidikan Indonesia (Kampus di Cibiru) dan dilisensikan di bawah [MIT License](https://opensource.org/licenses/MIT).
