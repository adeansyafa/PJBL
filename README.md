# Orders Express — versi Supabase PostgreSQL

Versi migrasi database project PHP Native MVC (Composer PSR-4), sebelumnya MySQL.
Halaman, CSS, JavaScript, route, role (Admin, Kurir, Seller), perhitungan tarif, COD,
tracking, status pengiriman, serta sistem autentikasi PHP dipertahankan.
Versi ini untuk menguji database cloud dari PHP lokal terlebih dahulu, **belum deployment Vercel**.

## 1. Persiapan

- PHP 8.1 atau lebih baru; ekstensi PDO, pdo_pgsql, fileinfo.
- Composer.
- Akun dan project baru di Supabase.
- Laragon masih boleh digunakan untuk PHP/Apache, tetapi layanan MySQL tidak diperlukan.
- Hubungkan laptop ke internet untuk mengakses database Supabase.

Cadangkan database MySQL dan folder project lama. File SQL sumber asli ada di
`legacy_mysql/`. Jangan jalankan file tersebut pada Supabase.
Paket ini mengonversi skema dan data demo **dari kedua skrip SQL sumber**; bukan
menyalin transaksi tambahan yang mungkin sudah tersimpan di server MySQL lokal.

## 2. Buat database

1. Buka https://supabase.com/dashboard dan login.
2. Pilih New project; nama boleh `orders-express`.
3. Buat database password yang kuat; simpan sendiri, jangan bagikan.
4. Tunggu project aktif. Buka SQL Editor > New query.
5. Salin seluruh isi `supabase_setup.sql` lalu Run **satu kali**.
   Skrip ini sudah menggabungkan schema utama, migrasi Seller/COD, dan data demo.
   Tidak ada DROP TABLE; skrip sengaja gagal bila tabel yang sama sudah ada.
   Gunakan project baru atau lakukan migrasi terencana bila database sudah berisi data.
6. Buka Table Editor. Pada database baru sebelum pengujian, hasil yang diharapkan:

| Tabel | Jumlah baris demo |
| --- | ---: |
| users | 5 |
| zones | 3 |
| rates | 6 |
| shipments | 9 |
| tracking_logs | 26 |
| delivery_proofs | 1 |
| activity_logs | 5 |
| drop_points | 6 |
| address_book | 6 |

RLS aktif pada sembilan tabel, dan grant API untuk role anon/authenticated dicabut.
Website mengakses PostgreSQL dari server PHP menggunakan PDO, bukan langsung dari
browser dengan publishable/anon key. Sistem login lama membaca public.users dan
memverifikasi hash; akun demo tidak muncul di Supabase Authentication > Users.
Untuk demo, koneksi owner postgres dapat melewati RLS; sebelum produksi pertimbangkan
role database khusus server dengan hak minimal, dan jangan bagikan kredensial.

## 3. Aktifkan driver di Laragon/Windows

Buka Laragon > Menu > PHP > Extensions dan aktifkan pdo_pgsql bila tersedia.
Alternatif: buka php.ini aktif (lihat `php --ini`) dan hilangkan tanda titik koma
pada baris `extension=pdo_pgsql` (sesuai versi/distribusi PHP). Pastikan DLL
libpq dan pdo_pgsql tersedia dalam distribusi PHP. Restart Laragon/terminal.

```powershell
php -v
php --ini
php -m | findstr /I "pdo_pgsql"
composer install
```

Jika output tidak memuat pdo_pgsql, periksa php.ini untuk CLI saat memakai terminal
dan php.ini Apache saat memakai Laragon. Jangan gunakan --ignore-platform-reqs.

## 4. Konfigurasi koneksi

Pada dashboard Supabase klik **Connect**, pilih **Session pooler** (port 5432).
Salin hostname, username, port, database dan database password dari panel tersebut.
Contoh URI (hanya pola, tidak menggunakan host nyata):

```text
postgresql://postgres.PROJECT_REF:PASSWORD@POOLER_HOST:5432/postgres
```

Gunakan host tanpa awalan https atau postgresql. Username pooler harus lengkap,
termasuk suffix project ref. Password adalah database password, bukan API key.

Dari root project (PowerShell/terminal Windows):

```powershell
Copy-Item config/database.local.example.php config/database.local.php
```

Buka `config/database.local.php` dan ganti placeholder dengan nilai milikmu.
Jika password berisi apostrof atau backslash pada string PHP satu kutip,
escape dengan backslash, atau gunakan environment variable DB_PASS.
File ini sudah dikecualikan dari Git. Jangan menyalin password ke chat, screenshot,
JS frontend, repository atau file public.

| Key file lokal | Environment variable | Isi |
| --- | --- | --- |
| host | DB_HOST | host Session pooler |
| port | DB_PORT | 5432 |
| dbname | DB_NAME | postgres (atau sesuai Connect) |
| username | DB_USER | postgres.PROJECT_REF (sesuai Connect) |
| password | DB_PASS | database password |
| sslmode | DB_SSLMODE | require (koneksi TLS) |
| sslrootcert | DB_SSLROOTCERT | kosong untuk demo; path CA untuk verify-full |
| emulate_prepares | DB_EMULATE_PREPARES | 0 untuk Session pooler |

Environment variables (jika tersedia) lebih diprioritaskan dibanding file lokal.
Gunakan SSL verify-full dan CA yang tepat sebelum produksi jika didukung.

Untuk serverless nanti, Transaction pooler port 6543 umumnya lebih sesuai; jika
memakainya isi host dan username yang benar dari Connect, DB_PORT=6543,
DB_EMULATE_PREPARES=1. Supavisor transaction mode tidak mendukung native prepared
statements; mode emulasi tetap memakai parameter binding dari PDO. Tidak perlu
mengubah role/login menjadi Supabase Auth untuk migrasi ini.

## 5. Uji dari laptop

Jalankan CLI (tidak perlu MySQL):

```powershell
php tests/check_database.php
php -S 127.0.0.1:8000 -t public dev-router.php
```

Buka http://127.0.0.1:8000. Jika menggunakan Apache Laragon, set DocumentRoot
ke folder `public/`, aktifkan mod_rewrite dan AllowOverride sesuai kebutuhan.
Jangan jadikan root repository sebagai document root publik.

check_database.php menguji koneksi, hitungan tabel, pencarian, baca dashboard,
model dan beberapa INSERT RETURNING. INSERT uji di-rollback sehingga tidak
menambah baris permanen (sequence mungkin maju dan itu normal). Script tidak
membuktikan seluruh endpoint HTTP; lanjutkan pengujian UI.

### Akun uji fiktif dari project awal

| Role | Email | Password demo |
| --- | --- | --- |
| Admin | admin@ordersexpress.test | Admin123! |
| Kurir 1 | kurir1@ordersexpress.test | Kurir123! |
| Kurir 2 | kurir2@ordersexpress.test | Kurir123! |
| Seller 1 | seller1@ordersexpress.test | Seller123! |
| Seller 2 | seller2@ordersexpress.test | Seller123! |

Akun demo bersifat publik/diketahui. Gunakan hanya pada pengujian lokal,
ganti password hash setiap akun atau buat akun baru sebelum website dibuka untuk publik.
Jangan menggunakan password database yang sama.

### Pengujian UI dan database

| Aksi | Hasil yang diharapkan |
| --- | --- |
| Cek resi OE-20261130-A7F9 | Status Sedang Diantar dan timeline |
| Cek ongkir | Tarif dari rates, sesuai zona dan berat |
| Drop point dan filter | Hasil dari drop_points |
| Login setiap role | Dashboard sesuai role, role lain diblokir |
| Admin tambah paket | shipments, tracking_logs, activity_logs bertambah |
| Admin tambah zona dan tarif | zones dan rates bertambah, ID otomatis baru |
| Admin menugaskan kurir | shipments.kurir_id berubah |
| Kurir update status | Status sesuai state machine; tracking baru |
| Kurir upload foto bukti | File lokal public/uploads/proofs dan delivery_proofs |
| Seller tambah paket COD/non-COD | seller_id, is_cod dan cod_nominal sesuai |
| Seller tambah/hapus alamat | address_book terisolasi per user |
| Arsip paket Terkirim/Retur | deleted_at terisi, bukan menghapus record |
| Matikan MySQL dan refresh website | Website tetap dapat mengakses Supabase |
| Refresh Table Editor | Data baru benar-benar tersimpan pada Supabase |

## 6. Perubahan kode

- `composer.json`: ext-pdo_mysql menjadi ext-pdo_pgsql.
- `config/database.php`, `app/Core/Database.php`: konfigurasi PDO pgsql,
  error koneksi tanpa password, TLS, opsi pooler.
- `config/database.local.example.php` dan `.gitignore`: konfigurasi lokal aman.
- `app/Models/`: 8 INSERT menggunakan RETURNING id dan fetchColumn();
  pencarian LIKE menjadi ILIKE; fungsi tanggal memakai PostgreSQL dan zona WIB.
- `supabase_setup.sql`: 9 tabel, identity, foreign key, unique constraint,
  index, trigger updated_at, RLS dan seed. Kolom indikator 0/1 memakai SMALLINT
  + CHECK agar kode PHP dan UI tetap kompatibel. ID dan FK memakai BIGINT.
- `dev-router.php`: router untuk PHP built-in server pengembangan.
- `tests/check_database.php`: pengecekan koneksi/data/model.
- Dua hint error halaman publik diperbarui agar mengarah ke Supabase.
- File CSS, JS, route, controller, logika autentikasi, dan file gambar demo asli
  tetap dipertahankan.

## 7. Setelah berhasil: Vercel

Migrasi database saja **belum membuat keseluruhan aplikasi siap deploy ke Vercel**.
PHP di Vercel membutuhkan runtime tambahan yang mendukung pdo_pgsql. Perlu
konfigurasi routing/Composer dan penyimpanan session serta upload foto persisten.
Foto saat ini masih tersimpan di disk lokal; Supabase Storage bisa ditambahkan
pada tahap berikutnya. Jangan deploy semua file root secara publik.
Jangan commit database.local.php. Atur DB_* di environment deployment.

## Referensi resmi

- https://supabase.com/docs/guides/database/connecting-to-postgres
- https://supabase.com/docs/guides/database/postgres/row-level-security

## Batas verifikasi versi ini

Struktur file dan perubahan dialek SQL diperiksa secara statis; simulasi seed
dengan SQLite yang disesuaikan memeriksa jumlah baris dan relasi, bukan eksekusi
PostgreSQL yang sesungguhnya. Lingkungan pengerjaan tidak memiliki PHP/PostgreSQL;
belum ada koneksi ke project Supabase pengguna atau uji HTTP aktual. Lakukan
check_database.php dan uji UI setelah konfigurasi.
