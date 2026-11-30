<div align="center">

# HelpDesk

### SaaS IT Helpdesk & Ticketing System

Kelola permintaan bantuan IT, tim teknisi, dan proses penyelesaian tiket dalam satu workspace.

**Development progress: 50% · Belum siap untuk production**

</div>

---

## Tentang HelpDesk

HelpDesk adalah aplikasi manajemen layanan IT berbasis web yang sedang dikembangkan menjadi platform SaaS multi-perusahaan. Setiap perusahaan akan memiliki workspace sendiri untuk mengelola pengguna, tiket, kategori, aktivitas, dan laporan.

Aplikasi menyediakan pilihan bahasa **Bahasa Indonesia** dan **English** melalui fitur pengaturan bahasa. Dokumentasi repository ini menggunakan satu penjelasan berbahasa Indonesia tanpa mengulang isi yang sama dalam bagian terpisah.

## Fitur

- **Workspace perusahaan** — pengelolaan data berdasarkan tenant.
- **Manajemen pengguna** — peran Admin, Teknisi, dan Karyawan.
- **Ticketing** — pembuatan tiket, kategori, prioritas, lampiran, komentar, dan catatan internal.
- **Alur kerja tiket** — penugasan teknisi, pembaruan status, penyelesaian, dan pembukaan kembali tiket.
- **Dashboard dan laporan** — ringkasan tiket, aktivitas, laporan, dan ekspor CSV.
- **Notifikasi** — pemberitahuan terkait aktivitas tiket.
- **Pengaturan akun dan workspace** — profil, preferensi bahasa, dan informasi perusahaan.
- **Kontrol akses** — validasi, policy, dan pembatasan akses berdasarkan peran serta workspace.

## Alur tiket

```text
OPEN → ASSIGNED → IN_PROGRESS → RESOLVED → CLOSED
                         ↑
                      REOPENED
```

Perubahan status mengikuti aturan workflow aplikasi dan hak akses pengguna.

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Backend | Laravel 13, PHP 8.3+ |
| Frontend | Blade, Bootstrap 5, Bootstrap Icons |
| Database | MySQL / MariaDB |
| Testing | PHPUnit, Laravel Test |

## Menjalankan secara lokal

**Persyaratan:** PHP 8.3+, Composer 2, MySQL atau MariaDB, serta ekstensi PHP yang dibutuhkan Laravel dan driver database.

1. Clone repository:

   ```bash
   git clone https://github.com/Bagaas-ind/helpdesk-system.git
   cd helpdesk-system
   ```

2. Instal dependency:

   ```bash
   composer install
   ```

3. Buat file konfigurasi environment:

   **Windows CMD**
   ```bat
   copy .env.example .env
   ```

   **Linux / macOS**
   ```bash
   cp .env.example .env
   ```

4. Buat database kosong dan sesuaikan konfigurasi `DB_*` pada file `.env`.

5. Buat application key dan jalankan migrasi:

   ```bash
   php artisan key:generate
   php artisan migrate
   ```

6. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

Buka alamat lokal yang ditampilkan oleh Laravel. Pastikan konfigurasi email, database, dan environment sudah sesuai sebelum menguji fitur yang membutuhkannya.

## Status pengembangan

Proyek saat ini berada pada estimasi **50% menuju tahap deployment**. Angka tersebut merupakan perkiraan progres pengembangan, bukan hasil pengujian kesiapan produksi.

Pekerjaan yang masih perlu dituntaskan:

- Pengujian menyeluruh isolasi data antar-workspace.
- Validasi seluruh alur tiket, undangan, onboarding, dan otorisasi.
- Pengujian migrasi database serta seluruh test suite.
- Audit tampilan desktop, tablet, dan mobile.
- Konfigurasi production untuk HTTPS, email, queue, backup, logging, dan monitoring.
- Pengujian end-to-end pada staging sebelum deployment.

**Status: Development — Not Production Ready.** Jangan gunakan untuk operasional produksi sebelum seluruh pemeriksaan tersebut selesai.

## Pengujian

Setelah dependency dan database dikonfigurasi, jalankan:

```bash
php artisan test
```

Hasil test belum dinyatakan lulus untuk seluruh fitur pada branch pengembangan ini.

## Lisensi

MIT.
