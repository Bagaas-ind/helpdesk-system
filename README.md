# HelpDesk — SaaS Ticketing System

HelpDesk adalah aplikasi helpdesk dan manajemen tiket IT berbasis Laravel. Proyek ini sedang dikembangkan menuju platform SaaS multi-perusahaan: setiap perusahaan memiliki workspace, anggota, kategori, tiket, laporan, dan pengaturan sendiri.

**Status proyek: pengembangan — sekitar 50% menuju tahap deploy. Belum siap produksi.** Persentase ini merupakan estimasi progres proyek, bukan hasil sertifikasi atau pengujian deploy.

Antarmuka aplikasi mendukung **Bahasa Indonesia dan English** melalui pengaturan bahasa. Dokumentasi ini sengaja menggunakan satu bahasa agar informasi tidak berulang.

## Teknologi

- Laravel 13 · PHP 8.3+
- MySQL / MariaDB
- Blade · Bootstrap 5 · Bootstrap Icons
- PHPUnit / Laravel testing

## Fitur utama

- Workspace perusahaan dan pengelolaan anggota berbasis peran.
- Peran Admin, Teknisi, dan Karyawan.
- Pembuatan tiket, prioritas, kategori, lampiran, komentar, dan catatan internal.
- Penugasan teknisi serta riwayat aktivitas dan perubahan status.
- Dashboard, laporan, ekspor CSV, notifikasi, profil, dan pengaturan workspace.
- Autentikasi, validasi server-side, policy otorisasi, dan audit log.
- Antarmuka dwibahasa (Bahasa Indonesia / English).

## Alur tiket

```text
OPEN → ASSIGNED → IN_PROGRESS → RESOLVED → CLOSED
                         ↑          │
                         └─ REOPENED ←
```

Tiket yang dibuka kembali dapat ditangani lagi melalui alur kerja teknisi. Perubahan status seharusnya dilakukan melalui layanan workflow aplikasi, bukan dengan mengubah kolom status secara langsung.

## Arsitektur singkat

Aplikasi menggunakan pola monolit modular: Controller, Form Request, Policy, Service, Model, Event/Listener, dan Notification. Batas workspace diterapkan pada data tiket dan fitur terkait. Implementasi multi-tenant masih harus melewati pengujian integrasi menyeluruh sebelum dianggap aman untuk produksi.

## Persyaratan lokal

- PHP 8.3 atau lebih baru beserta ekstensi yang dibutuhkan Laravel dan driver database.
- Composer 2.
- MySQL 8+ atau MariaDB yang kompatibel.
- Ekstensi PHP untuk database yang dipilih (misalnya `pdo_mysql`).

## Menjalankan aplikasi secara lokal

1. Clone repository dan masuk ke direktori proyek.
2. Instal dependensi: `composer install`.
3. Salin konfigurasi: `copy .env.example .env` (Windows CMD) atau `cp .env.example .env` (Linux/macOS).
4. Buat database kosong, lalu sesuaikan variabel `DB_*` di file `.env`.
5. Buat application key: `php artisan key:generate`.
6. Jalankan migrasi: `php artisan migrate`.
7. Jalankan server lokal: `php artisan serve`.

Jangan menjalankan seeder demo atau menggunakan kredensial pengembangan pada lingkungan produksi. Periksa konfigurasi dan seeder yang tersedia di repository sebelum menggunakannya.

## Pengujian dan verifikasi

Jalankan test suite dengan `php artisan test` setelah dependensi dan konfigurasi database siap. Hasil pengujian untuk branch pengembangan ini belum diklaim lulus; migrasi, isolasi tenant, otorisasi lintas workspace, workflow tiket, notifikasi, dan ekspor laporan wajib diuji pada lingkungan yang sesuai.

## Status menuju deploy

Pekerjaan yang masih perlu diselesaikan sebelum deploy:

- Menuntaskan dan menguji isolasi data antar-workspace pada seluruh endpoint, query, laporan, notifikasi, lampiran, dan ekspor.
- Memvalidasi migrasi dari database lama serta skenario onboarding dan undangan anggota.
- Menjalankan seluruh test suite dan memperbaiki regresi.
- Audit UI responsif untuk desktop dan mobile, konsistensi komponen, aksesibilitas, serta state kosong/error.
- Menyiapkan konfigurasi produksi: HTTPS, secret, SMTP, queue, scheduler, backup, logging, dan monitoring.
- Melakukan uji staging end-to-end sebelum membuka layanan untuk pengguna.

**Jangan deploy ke produksi dulu.** Pull request fondasi SaaS masih dalam tahap review dan belum dinyatakan siap merge.

## Kontribusi

Perubahan sebaiknya disertai test yang relevan. Jangan menghapus pembatasan otorisasi atau tenant hanya untuk membuat alur terlihat berhasil.

## Lisensi

MIT.
