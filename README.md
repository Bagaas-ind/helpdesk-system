# HelpDesk — IT Support Management System

**🇮🇩 Bahasa Indonesia** (di bawah) · **🇬🇧 English** → [jump to English](#-english)

Aplikasi tiket dukungan IT untuk organisasi kecil–menengah. Laravel 13 · PHP 8.3+ · MySQL · Blade · Bootstrap 5 (sudah disertakan lokal, tanpa CDN, tanpa Node/npm).

Dokumen terkait: [`AUDIT_REPORT.md`](AUDIT_REPORT.md) (audit kode awal & perbaikan) · [`BUILD_STATUS.md`](BUILD_STATUS.md) (status verifikasi yang jujur).

---

## 🇮🇩 Bahasa Indonesia

### 1. Ringkasan
Tiga peran: **Admin**, **Teknisi**, **Karyawan**. Karyawan mendaftar sendiri (selalu menjadi Karyawan), memverifikasi email dengan OTP, membuat tiket, berkomunikasi dengan teknisi, mengonfirmasi penyelesaian atau meminta pembukaan kembali. Admin menugaskan teknisi, mengelola pengguna/kategori/pengaturan, melihat laporan dan log audit. Teknisi hanya melihat tiket yang ditugaskan kepadanya. Teknisi dibuat **hanya lewat undangan** admin. Antarmuka tersedia dalam **Bahasa Indonesia dan Inggris**.

### 2. Fitur
| Area | Fitur |
|---|---|
| Autentikasi | Registrasi karyawan, OTP email (hash, kedaluwarsa 10 mnt, maks 5 percobaan, cooldown kirim ulang), login + throttling, logout aman, lupa/reset password, Google OAuth (opsional), undangan teknisi (token sekali pakai, kedaluwarsa 72 jam) |
| Tiket | Buat tiket + lampiran, penugasan, komentar, **catatan internal** (tak terlihat karyawan), riwayat status, catatan penyelesaian wajib, konfirmasi penutupan, pembukaan kembali (alasan wajib), prioritas, pencarian, filter, urutan, paginasi |
| Admin | Dashboard, manajemen pengguna (aktif/nonaktif, peran), undangan teknisi, kategori, laporan + ekspor CSV, log audit, pengaturan sistem |
| Lainnya | Notifikasi in-app + email, profil & ganti password, pilihan bahasa (tersimpan di akun), halaman error dwibahasa |

### 3. Alur Tiket
```
OPEN → IN_PROGRESS → RESOLVED → CLOSED
                          ↓          ↓
                       REOPENED ← ───┘
                          ↓
                     IN_PROGRESS
```
Hanya transisi di atas yang sah (`App\Enums\TicketStatus`). Semua perubahan lewat `TicketWorkflowService` (transaksi + row lock + riwayat + audit). Status **tidak dapat** diubah lewat `update()`/mass assignment — model melempar `LogicException`.

### 4. Arsitektur
Monolit modular: `Controllers` tipis → `Form Requests` (validasi) → `Policies` (otorisasi) → `Services` (logika domain) → `Models`. `Events/Listeners` mengirim `Notifications`; `Jobs\PruneStaleRecords` (terjadwal harian) membersihkan data kedaluwarsa.

```
app/Enums            UserRole, TicketStatus, TicketPriority
app/Services         TicketWorkflowService, OtpService, AttachmentService, InvitationService,
                     AuditLogger, TicketReferenceGenerator, TicketSearch, ReportService
app/Policies         TicketPolicy
app/Http/Middleware  EnsureRole, EnsureUserIsActive, SetLocale, SecurityHeaders
lang/{id,en}         Seluruh teks antarmuka, validasi, email
tests/               154 tes (Feature + Unit)
```

### 5. Struktur Database
`users` · `ticket_categories` · `tickets` (+soft delete) · `ticket_comments` · `ticket_status_histories` · `ticket_activities` · `ticket_attachments` · `ticket_sequences` · `otp_verifications` · `technician_invitations` · `audit_logs` · `settings` · `notifications` · `password_reset_tokens` · `sessions` · `jobs` · `failed_jobs`.
Foreign key di semua relasi, `UNIQUE` pada `tickets.reference`, `users.email`, `users.google_id`, `ticket_categories.name/slug`; indeks pada status, prioritas, penerima tugas, dan tanggal. Akun **tidak pernah dihapus** (hanya dinonaktifkan) agar riwayat tiket utuh.

### 6. Instalasi (semua OS)
Prasyarat: **PHP ≥ 8.3** (ekstensi `mbstring, xml, curl, pdo_mysql, fileinfo, intl, bcmath, zip`), **Composer 2**, **MySQL 8 / MariaDB 10.4+**.

```bash
unzip HelpDesk-System-Phase1-Release.zip && cd HelpDesk-System
composer install   # no composer.lock is shipped: this resolves and creates it - commit it afterwards
cp .env.example .env            # Windows: copy .env.example .env
php artisan key:generate
# buat database kosong "helpdesk" (utf8mb4), lalu isi DB_* di .env
php artisan migrate --seed
php artisan serve               # http://127.0.0.1:8000
```
`migrate --seed` membuat 6 kategori, pengaturan bawaan, dan **satu admin** (`HELPDESK_ADMIN_EMAIL`). Jika `HELPDESK_ADMIN_PASSWORD` kosong, password acak dibuat dan **ditampilkan sekali** di terminal. Admin tambahan: `php artisan helpdesk:create-admin email@perusahaan.id`.

#### XAMPP (Windows)
1. Instal XAMPP dengan PHP 8.3+, aktifkan `extension=intl`, `zip`, `fileinfo`, `mbstring`, `pdo_mysql` di `php.ini`.
2. Instal [Composer](https://getcomposer.org). Letakkan proyek di `C:\xampp\htdocs\HelpDesk-System`.
3. Start **Apache** dan **MySQL**; buat database `helpdesk` via phpMyAdmin (collation `utf8mb4_unicode_ci`).
4. Jalankan perintah instalasi di atas (Command Prompt di folder proyek). Gunakan `php artisan serve`, **atau** arahkan `DocumentRoot` virtual host ke folder `public/` — jangan pernah mengekspos folder induknya.

#### Laragon (Windows)
Taruh proyek di `C:\laragon\www\HelpDesk-System`, **Menu → Apache/Nginx → Auto virtual hosts**, buka `http://helpdesk-system.test`. Buat database `helpdesk` (HeidiSQL), lalu jalankan `composer install`, `copy .env.example .env`, `php artisan key:generate`, `php artisan migrate --seed`. Laragon memakai `public/` otomatis.

### 7. Konfigurasi `.env`
| Variabel | Keterangan |
|---|---|
| `DB_*` | Koneksi MySQL |
| `MAIL_*` | Default `MAIL_MAILER=log`: email (termasuk **kode OTP**) ditulis ke `storage/logs/laravel.log` untuk pengembangan |
| `QUEUE_CONNECTION` | `sync` (langsung kirim) atau `database` |
| `GOOGLE_*` | Tombol Google tersembunyi bila `GOOGLE_CLIENT_ID` kosong |
| `HELPDESK_ADMIN_*` | Admin awal untuk seeder |
| `HELPDESK_OTP_*`, `HELPDESK_UPLOAD_MAX_KB`, `HELPDESK_INVITATION_TTL_HOURS` | Batas keamanan |
| `TRUSTED_PROXIES` | Isi bila di belakang reverse proxy/load balancer |

**SMTP** (contoh Gmail/layanan lain): `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.example.com`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION=tls`, `MAIL_FROM_ADDRESS`. Kode OTP dan reset password dikirim **sinkron**; notifikasi tiket mengikuti `QUEUE_CONNECTION`.

**Google OAuth**: Google Cloud Console → *APIs & Services → Credentials → OAuth client ID (Web)*; *Authorized redirect URI* = `GOOGLE_REDIRECT_URI` (mis. `http://127.0.0.1:8000/auth/google/callback`). Isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET`. Hanya email Google yang **terverifikasi** diterima; akun baru selalu Karyawan.

**Queue**: set `QUEUE_CONNECTION=database`, jalankan `php artisan queue:work` (di produksi gunakan Supervisor/Task Scheduler). **Scheduler** (pembersihan harian): cron `* * * * * php /path/artisan schedule:run`.

### 8. Akun Demo
Hanya untuk lingkungan **lokal**. Dengan `APP_ENV=local` dan `APP_DEBUG=true`, `php artisan migrate:fresh --seed` juga membuat data demo; atau jalankan `php artisan db:seed --class=DemoSeeder` (menolak berjalan di `production`).

| Peran | Email | Password |
|---|---|---|
| Admin | `admin.demo@helpdesk.test` | `Password123!` |
| Teknisi | `tech.demo@helpdesk.test`, `tech2.demo@helpdesk.test` | `Password123!` |
| Karyawan | `employee.demo@helpdesk.test`, `employee2.demo@helpdesk.test` | `Password123!` |

**Hapus/jangan jalankan seeder demo di produksi.**

### 9. Pengujian
```bash
php artisan test           # atau: vendor/bin/phpunit
```
Default memakai SQLite in-memory (ekstensi `pdo_sqlite`). Untuk MySQL: `DB_CONNECTION=mysql DB_DATABASE=helpdesk_test php artisan test`. Cakupan: registrasi, OTP (kedaluwarsa, batas percobaan, hash), login & throttling, reset password, Google OAuth (mock), undangan, otorisasi per peran (IDOR/BOLA), mass assignment, alur tiket lengkap & transisi tidak sah, catatan penyelesaian, penutupan, pembukaan kembali, referensi unik, lampiran (tipe/konten/ukuran/otorisasi/path traversal), audit log (tanpa rahasia), laporan & CSV injection, lokalisasi (kesamaan kunci ID/EN).

### 10. Pertimbangan Keamanan
- Otorisasi **server-side** di setiap aksi (Policy + `EnsureRole` + re-check di service); akun nonaktif langsung dikeluarkan.
- Role/`is_active`/`email_verified_at`/`google_id`/status/prioritas/penerima tugas **tidak bisa** di-mass-assign; input hanya dari Form Request.
- Password: bcrypt, kebijakan min. 10 karakter huruf besar/kecil + angka; login dibatasi 5 percobaan/menit per email+IP; sesi diregenerasi saat login; reset password tidak membocorkan email terdaftar; "ganti password" mengeluarkan perangkat lain.
- OTP & token undangan disimpan sebagai **hash**; sekali pakai; kedaluwarsa.
- Lampiran: allowlist ekstensi, **tipe MIME dideteksi dari isi file**, batas ukuran/jumlah, nama acak, disimpan di disk **privat** (`storage/app/private`), diunduh hanya via rute terotorisasi (`attachment` + `nosniff`).
- Header keamanan (CSP tanpa inline script, X-Frame-Options, nosniff, Referrer-Policy); CSRF di semua form; output Blade ter-escape; ekspor CSV kebal formula injection.
- Audit log tidak pernah menyimpan password/OTP/token (di-redaksi otomatis).

### 11. Panduan Deploy (produksi)
1. `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`, HTTPS wajib, set `TRUSTED_PROXIES` bila perlu.
2. `composer install --no-dev --optimize-autoloader`
3. `php artisan migrate --force && php artisan db:seed --force` (jangan seeder demo) — catat password admin yang dihasilkan.
4. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. Document root = `public/`. Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis web server.
6. Pasang SMTP sungguhan, cron scheduler, dan (opsional) queue worker. Cadangkan database **dan** `storage/app/private`.

### 12. Keterbatasan yang Diketahui
Lihat [`BUILD_STATUS.md`](BUILD_STATUS.md) untuk daftar lengkap dan jujur. Ringkas: tampilan belum diuji visual di berbagai browser; Google OAuth & SMTP nyata hanya diuji dengan mock/log; tidak ada 2FA, SLA/auto-close, pemindaian virus lampiran, ganti email, atau edit/hapus komentar.

---

## 🇬🇧 English

### 1. Overview
Three roles: **Admin**, **Technician**, **Employee**. Employees self-register (always as Employee), verify their email via OTP, file tickets, talk to technicians, confirm resolution or request reopening. Admins assign technicians, manage users/categories/settings, view reports and audit logs. Technicians see only tickets assigned to them and are created **only through admin invitations**. The UI is fully bilingual (**Bahasa Indonesia / English**).

### 2. Features
Auth (registration, hashed expiring OTP with attempt limit & resend cooldown, throttled login, password reset, optional Google OAuth, single-use technician invitations) · Tickets (attachments, assignment, comments, **internal notes**, status history, mandatory resolution notes, owner confirmation, reopening with reason, priority, search/filter/sort/pagination) · Admin (dashboard, users, invitations, categories, reports + CSV export, audit log, settings) · In-app + email notifications · Profile & password change · Language switch persisted per account.

### 3. Ticket workflow
`OPEN → IN_PROGRESS → RESOLVED → CLOSED`, and `RESOLVED|CLOSED → REOPENED → IN_PROGRESS`. Enforced in `TicketStatus` + `TicketWorkflowService` (transaction, row lock, history, audit). Status cannot be changed through ordinary model updates — the model throws.

### 4. Architecture & database
Modular monolith: thin Controllers → Form Requests → Policies → Services → Models; Events/Listeners → Notifications; a scheduled Job prunes stale records. Tables: `users, ticket_categories, tickets, ticket_comments, ticket_status_histories, ticket_activities, ticket_attachments, ticket_sequences, otp_verifications, technician_invitations, audit_logs, settings, notifications, password_reset_tokens, sessions, jobs, failed_jobs` with foreign keys, unique constraints and indexes. Accounts are deactivated, never deleted.

### 5. Installation
Requirements: **PHP ≥ 8.3** (`mbstring, xml, curl, pdo_mysql, fileinfo, intl, bcmath, zip`), **Composer 2**, **MySQL 8 / MariaDB 10.4+**.
```bash
unzip HelpDesk-System-Phase1-Release.zip && cd HelpDesk-System
composer install
cp .env.example .env && php artisan key:generate
# create an empty utf8mb4 database "helpdesk" and set DB_* in .env
php artisan migrate --seed
php artisan serve        # http://127.0.0.1:8000
```
The seeder creates 6 categories, default settings and **one admin** (`HELPDESK_ADMIN_EMAIL`); if `HELPDESK_ADMIN_PASSWORD` is empty a random password is generated and printed **once**. More admins: `php artisan helpdesk:create-admin you@company.com`.

**XAMPP**: enable `intl, zip, fileinfo, mbstring, pdo_mysql` in `php.ini`, put the project in `htdocs`, start Apache + MySQL, create the DB in phpMyAdmin, run the commands above, and either use `php artisan serve` or point a virtual host's `DocumentRoot` to `public/`. **Laragon**: place the project in `www`, enable auto virtual hosts, create the DB, run the commands above.

### 6. Configuration
- **Mail**: default `MAIL_MAILER=log` writes emails (including **OTP codes**) to `storage/logs/laravel.log` for development. For SMTP set `MAIL_MAILER=smtp` + host/port/username/password/encryption/from address.
- **Google OAuth**: create a Web OAuth client in Google Cloud Console, add `GOOGLE_REDIRECT_URI` as an authorized redirect URI, set `GOOGLE_CLIENT_ID/SECRET`. The button is hidden when unset. Only verified Google emails are accepted; new accounts are always Employees.
- **Queue**: `QUEUE_CONNECTION=database` + `php artisan queue:work` (use Supervisor in production). OTP/reset emails are always sent synchronously. **Scheduler**: cron `* * * * * php artisan schedule:run`.

### 7. Demo accounts (local only)
`php artisan db:seed --class=DemoSeeder` (refuses to run in production; also runs automatically with `migrate --seed` when `APP_ENV=local` and `APP_DEBUG=true`). Password for all: `Password123!` — `admin.demo@`, `tech.demo@`, `tech2.demo@`, `employee.demo@`, `employee2.demo@` `helpdesk.test`.

### 8. Testing
`php artisan test` (SQLite in-memory by default; `DB_CONNECTION=mysql DB_DATABASE=helpdesk_test php artisan test` for MySQL). 154 tests covering authentication, OTP, throttling, reset, OAuth (mocked), invitations, role/IDOR authorization, mass assignment, the complete workflow and invalid transitions, attachments (type/content/size/authorization/path traversal), audit redaction, reports/CSV injection and ID/EN dictionary parity.

### 9. Security considerations
Server-side authorization everywhere; protected attributes are never mass-assignable; bcrypt + password policy + login throttling + session regeneration; hashed single-use OTP/invitation tokens; uploads validated by real content type, stored privately with random names and served only via authorized download routes; CSP/nosniff/frame headers; CSRF; escaped output; CSV formula-injection protection; secrets redacted from audit logs.

### 10. Production deployment
`APP_ENV=production`, `APP_DEBUG=false`, HTTPS, `SESSION_SECURE_COOKIE=true`; `composer install --no-dev -o`; `php artisan migrate --force --seed`; `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`; document root = `public/`; real SMTP; cron scheduler; back up the database **and** `storage/app/private`. Never run the demo seeder in production.

### 11. Known limitations
See [`BUILD_STATUS.md`](BUILD_STATUS.md). In short: not visually tested across browsers; real Google OAuth and real SMTP delivery were only exercised via mocks/log mailer; no 2FA, SLA/auto-close, antivirus scanning, email change or comment edit/delete.

## License
MIT.
