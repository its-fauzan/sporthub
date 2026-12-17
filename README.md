# SportHub

Sistem informasi reservasi lapangan olahraga untuk Big Project Pemrograman Framework. Laravel 13, MySQL, Blade, Tailwind CSS, JavaScript, REST API, dan Midtrans Snap Sandbox.

## Fitur

- Pelanggan: registrasi, login, reset password, profil, katalog, jadwal interaktif, checkout, penyewaan peralatan, pembayaran dan bukti reservasi.
- Admin: CRUD kategori, fasilitas, lapangan, peralatan dan blokir jadwal; reservasi online/offline, pembayaran manual, refund penuh yang dicatat setelah pengembalian, kalender, pelanggan, laporan.
- API ketersediaan jadwal dan webhook Midtrans.
- Database transaction dengan row locking untuk mencegah konflik jadwal dan alokasi stok.
- Pemeriksaan transaksi pending melalui Laravel Scheduler.

## Instalasi lokal

1. Clone repository dan checkout branch implementasi.
2. Jalankan composer install dan npm ci.
3. Salin .env.example ke .env (Windows: Copy-Item .env.example .env).
4. Buat database MySQL bernama sporthub; sesuaikan DB_USERNAME dan DB_PASSWORD.
5. Isi SPORTHUB_ADMIN_PASSWORD dengan password lokal unik, minimal 12 karakter, sebelum seeding.
6. Jalankan php artisan key:generate, php artisan migrate --seed, php artisan storage:link, npm run build.
7. Jalankan php artisan serve. Buka http://127.0.0.1:8000.
8. Login admin dengan admin@sporthub.test dan password yang ditentukan di .env. Registrasi pelanggan melalui website.

Untuk pengembangan aset jalankan npm run dev pada terminal terpisah. Jangan jalankan migrate:fresh pada database yang berisi data penting. Seeding admin hanya berlaku di lingkungan local/testing, dan tidak mengganti password akun yang sudah ada.

## Midtrans Sandbox

Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY pada .env, dengan MIDTRANS_IS_PRODUCTION=false. Daftarkan URL HTTPS publik /api/midtrans/webhook pada dashboard Sandbox (gunakan tunnel HTTPS untuk server lokal). Jalankan php artisan schedule:work. Gunakan simulator https://simulator.sandbox.midtrans.com/ untuk BCA/BNI VA. Status pembayaran diverifikasi oleh server, bukan callback browser. Pembatalan dan expiry yang belum pasti tidak melepaskan slot. Jika permintaan token gagal dan hasil gateway tidak diketahui, admin perlu memeriksa dashboard Midtrans.

Integrasi memakai HTTP Client Laravel secara langsung, sehingga tidak perlu menginstal SDK tambahan. Refund dilakukan di luar aplikasi dan dicatat manual. Penerimaan bersih bukan laba usaha dan tidak mengurangi biaya gateway.

## Pengujian

- php artisan optimize:clear
- php artisan test
- npm run build
- php artisan route:list

PHPUnit memakai SQLite in-memory. Pengujian HTTP Midtrans memakai fake response; pembayaran Sandbox asli dan penguncian transaksi paralel MySQL harus diuji terpisah. Jangan gunakan kredensial produksi dalam testing.

## Status dan batasan

Implementasi ini merupakan branch pengembangan. Belum dinyatakan lulus pengujian runtime. Frontend saat ini Blade, Tailwind dan JavaScript; Vue.js belum terpasang. Tidak ada QR code, marketplace multi-merchant, refund otomatis, atau ekspor laporan. File .env tidak boleh diunggah. Gunakan APP_DEBUG=false dan password kuat jika membuka tunnel publik.

Kontribusi anggota kelompok dicatat melalui commit masing-masing sesuai pekerjaan sebenarnya.
