# Panduan Deployment Produksi — SINERGO (Modul Sidang Tugas Akhir RPL)

Dokumen ini menjelaskan konfigurasi container Docker, penyimpanan berkas unggahan, serta pembaruan SSO OIDC untuk deployment produksi.

---

## 1. Prasyarat Infrastruktur

- **Docker Engine** & **Docker Compose v2** (`docker compose`).
- **Database PostgreSQL Supabase** (Session Pooler port `5432`, wajib `DB_SSLMODE=require`).
- **Reverse Proxy TLS/HTTPS** (Nginx / Caddy / Cloudflare Tunnel / Traefik) yang meneruskan trafik HTTPS ke port container `8080` dan mengirim header `X-Forwarded-Proto: https`, `X-Forwarded-Host`, serta `X-Forwarded-For`.
- **Akses Admin SSO Sacibiru** (`https://verval-two.vercel.app`) untuk mendaftarkan callback URL domain produksi.

---

## 2. Konfigurasi `.env` Produksi

Salin [`.env.example`](.env.example) menjadi `.env` di server target (jangan pernah meng-commit `.env` ke Git), lalu sesuaikan variabel berikut:

```ini
APP_NAME="SINERGO - Modul Sidang"
APP_ENV=production
APP_KEY=base64:<hasil-php-artisan-key-generate>
APP_DEBUG=false
APP_URL=https://sidang-rpl.example.upi.edu
APP_PORT=8080
TRUSTED_PROXIES=*

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=<pooler-host>.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.<project-ref>
DB_PASSWORD=<password-supabase>
DB_SSLMODE=require

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
# Catatan Render Free: tetap gunakan SESSION_DRIVER=file (cookie tidak disarankan karena batas 4096 byte untuk token SSO).

FILESYSTEM_DISK=local
UPLOADS_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=file
RUN_MIGRATIONS=false

SSO_URL=https://verval-two.vercel.app
SSO_CLIENT_ID=sinergo-modul-sidang
SSO_CLIENT_SECRET=<client-secret-jika-confidential-client>
SSO_REDIRECT_URI=https://sidang-rpl.example.upi.edu/auth/callback
SSO_POST_LOGOUT_URI=https://sidang-rpl.example.upi.edu/
SSO_JWKS_CACHE_TTL=300
```

> **Catatan keamanan:** Jika reverse proxy memiliki IP statis khusus, ganti `TRUSTED_PROXIES=*` dengan IP/CIDR proxy tersebut (mis. `172.18.0.1` atau `10.0.0.0/8`).

---

## 3. Build & Menjalankan Container Docker

1. **Build image & jalankan service:**
   ```bash
   docker compose build --no-cache
   docker compose up -d
   ```
2. **Verifikasi healthcheck & log:**
   ```bash
   docker compose ps
   docker compose logs -f app
   curl -fsS http://127.0.0.1:8080/up
   ```
   Respons `200 OK` dari `/up` menandakan PHP-FPM dan Nginx sehat.
3. **Jalankan migrasi / seeder secara manual bila diperlukan:**
   ```bash
   docker compose exec app php artisan migrate --force
   docker compose exec app php artisan db:seed --class=SsoAcademicSeeder --force
   ```

---

## 4. Penyimpanan Berkas Unggahan & Backup

Secara default, seluruh berkas PDF/JPG mahasiswa (`resumes/`, `sempro/`, `kelayakan/`, `sidang-akhir/`, `yudisium/`) disimpan terisolasi di disk `local` (`storage/app/private`) dan dipasang sebagai Docker named volume `sinergo_storage_private`.

- **Backup volume berkas unggahan:**
  ```bash
  docker run --rm \
    -v sinergo_storage_private:/source:ro \
    -v "$(pwd)/backups:/backup" \
    alpine tar -czf "/backup/sinergo-uploads-$(date +%F).tar.gz" -C /source .
  ```
- **Opsi migrasi ke Supabase Storage (S3-Compatible) pada platform stateless (Cloud Run / Railway / PaaS tanpa volume):**
  1. Buat bucket privat di Dashboard Supabase Storage dan generate S3 Access Key pada menu *Project Settings → Storage*.
  2. Isi variabel `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, dan set `AWS_USE_PATH_STYLE_ENDPOINT=true`.
  3. Ubah referensi disk pada repository/controller unggah & unduh ke `config('filesystems.uploads_disk', 'local')` lalu set `UPLOADS_DISK=s3` di `.env`.

---

## 5. Pembaruan Konfigurasi di Admin SSO Sacibiru (`verval-two.vercel.app`)

Sebelum pengguna mencoba login di domain produksi, perbarui client OIDC `sinergo-modul-sidang` pada portal Admin SSO Sacibiru:

1. **Redirect URIs (Callback):**
   - Tambahkan `https://sidang-rpl.example.upi.edu/auth/callback` (pertahankan `http://127.0.0.1:8000/auth/callback` bila lingkungan lokal masih digunakan).
2. **Post Logout Redirect URIs:**
   - Tambahkan `https://sidang-rpl.example.upi.edu/`.
3. **Grant Type & PKCE:**
   - Pastikan `authorization_code` dan metode PKCE `S256` tetap aktif, serta role `Mahasiswa`, `Dosen`, dan `Kaprodi` tetap dipetakan dalam klaim token.

---

## 6. Smoke Test Pasca-Deploy

1. Buka `https://sidang-rpl.example.upi.edu` di jendela Incognito → pastikan langsung ter-redirect ke `verval-two.vercel.app/api/sso/authorize`.
2. Verifikasi header keamanan respons (termasuk `Strict-Transport-Security`, `X-Frame-Options: DENY`, `Content-Security-Policy` dengan `form-action 'self' https://verval-two.vercel.app`).
3. Uji login + logout untuk masing-masing 1 akun `Mahasiswa`, `Dosen`, dan `Kaprodi`.
4. Uji unggah 1 berkas resume/dokumen lalu muat ulang container (`docker compose restart app`) dan pastikan berkas tetap dapat diunduh dari volume persisten.
