# HelpDesk IT — Native PHP

## Fitur
- Login, register, forgot/reset password
- Role-based access: User, IT Staff, Admin
- Dashboard dan ringkasan tiket
- My Tickets / All Tickets, detail tiket, create ticket
- IT Staff/Admin dapat mengubah status, prioritas, dan assignment
- Admin dapat mengelola role pengguna dan kategori
- Profil dan upload foto profil
- Password hashing, prepared statements, CSRF token, session regeneration, dan pembatasan percobaan login

## Menjalankan di XAMPP
1. Extract folder `secprog_helpdesk` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`.
4. Import file `database.sql`.
5. Pastikan `config/config.php` menggunakan konfigurasi MySQL lokal XAMPP (default root tanpa password).
6. Buka `http://localhost/secprog_helpdesk/`.

## Akun demo
Semua akun demo menggunakan password `password`:
- Admin: `admin@helpdesk.local`
- IT Staff: `staff@helpdesk.local`
- User: `user@helpdesk.local`

Akun demo dibuat otomatis saat aplikasi pertama kali dibuka setelah database tersedia. Ganti password demo sebelum deployment.

## Catatan
- Reset password berjalan dalam mode demo: tautan reset ditampilkan setelah permintaan agar alur dapat diuji tanpa konfigurasi SMTP. Untuk production, kirim token melalui email dan jangan tampilkan token di halaman.
- Proteksi brute-force sederhana membatasi 5 percobaan per email dalam 15 menit. Untuk production, tambahkan rate limit berbasis IP, logging, HTTPS, dan kebijakan lockout yang lebih matang.
- Folder `uploads/profiles` harus writable oleh web server.
- Aplikasi ini merupakan starter project untuk demo akademik, belum melalui security audit production.
