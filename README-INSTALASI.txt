HELPDESK ENTERPRISE - PATCH AUDIT TAHAP 1
========================================

Patch ini dibuat dari ZIP HelpDesk-System(1).zip yang diunggah.
Patch memperbaiki halaman trial yang tertimpa kode controller, menghilangkan
password trial statis, menambahkan verifikasi OTP saat pendaftaran trial,
menambahkan throttling dan membatasi route trial untuk guest, serta membuat
migration tenant_id tidak mencoba menambahkan kolom yang sudah ada.

SEBELUM MENERAPKAN
------------------
1. Backup folder project dan database MySQL/MariaDB terlebih dahulu.
2. Jangan jalankan migrate:fresh, db:wipe, atau menghapus database.
3. Salin isi folder patch ini ke root project dengan mempertahankan struktur folder.
4. File migration yang sama sudah ada di project; patch ini mengganti file itu.
5. Jalankan di terminal pada root project:

   php artisan optimize:clear
   php artisan route:list --path=trial

6. Pastikan PHP XAMPP mengaktifkan ekstensi: dom, mbstring, xml, pdo_mysql,
   openssl, fileinfo, tokenizer, ctype, json, dan bcmath.
7. Pastikan konfigurasi email/SMTP production sudah benar. Pendaftaran trial
   sekarang mengirim OTP verifikasi email sebelum user dapat mengakses dashboard.

PENTING
-------
Patch ini BUKAN deklarasi bahwa aplikasi sudah production-ready. Audit menemukan
risiko tenant isolation pada ticket, policy, kategori, invitation, settings,
reporting, dan query admin. Risiko tersebut harus diperbaiki dan diuji sebelum
membuka aplikasi untuk beberapa perusahaan. PHPUnit pada lingkungan audit tidak
bisa dijalankan karena ekstensi DOM, mbstring, dan xmlwriter tidak tersedia.

Migration add_tenant_id_to_users_table dibuat idempotent dan down() sengaja tidak
menghapus tenant_id karena kolom tersebut dapat sudah digunakan oleh data lama.
