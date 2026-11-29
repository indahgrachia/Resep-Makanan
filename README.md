# 🍲 Resep Masakan — "Dapur Hangat"

Website berbagi resep masakan Indonesia: cari resep berdasarkan judul **atau bahan**, atur porsi otomatis,
masak dengan **Mode Memasak** (satu langkah per layar + timer), simpan favorit, dan beri rating & ulasan.

Dibangun dengan pola **MVC** di Laravel 13 sebagai tugas mata kuliah Pemrograman Web Lanjut.

---

## Daftar isi

1. [Fitur](#fitur)
2. [Tech stack](#tech-stack)
3. [Menjalankan di komputer lokal](#menjalankan-di-komputer-lokal)
4. [Akun demo](#akun-demo)
5. [Perintah yang sering dipakai](#perintah-yang-sering-dipakai)
6. [Struktur MVC](#struktur-mvc)
7. [Testing](#testing)
8. [Checklist sebelum deploy](#checklist-sebelum-deploy)
9. [Langkah deploy ke server](#langkah-deploy-ke-server)
10. [Catatan & keterbatasan yang diketahui](#catatan--keterbatasan-yang-diketahui)

---

## Fitur

| Peran | Fitur |
|---|---|
| **Tamu** | Beranda (pencarian besar, chip kategori, resep populer & terbaru) · daftar resep dengan filter kategori & waktu masak, urutan terbaru/rating, pagination · **live search** (judul atau nama bahan) · detail resep · **pengatur porsi** · **Mode Memasak** layar penuh dengan timer |
| **User** (login) | CRUD resep milik sendiri dengan **form bertahap** (Info → Bahan → Langkah → Pratinjau) · upload foto dengan pratinjau · rating bintang 1–5 + ulasan (1 ulasan per resep) · **favorit tanpa reload** & halaman "Favorit Saya" |
| **Admin** | CRUD kategori · moderasi: hapus resep atau ulasan yang melanggar aturan |

Autentikasi (login, register, lupa password, verifikasi email) memakai starter kit resmi Laravel (Livewire + Fortify).

## Tech stack

- **Laravel 13** + **PHP 8.4** (minimal 8.3)
- **Livewire 4** + **Flux UI** (starter kit resmi) · **Alpine.js** (bawaan Livewire)
- **Blade** + Blade Components · **Tailwind CSS v4** · **Vite**
- **MySQL / MariaDB**
- **Pest 4** (testing) · **Laravel Pint** (format kode) · **Larastan/PHPStan level 7** (cek tipe)

## Menjalankan di komputer lokal

### Prasyarat

| Tool | Versi | Cek |
|---|---|---|
| PHP | 8.3+ dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | 20+ | `node -v` |
| MySQL / MariaDB | MySQL 8 / MariaDB 10.4+ | XAMPP, Laragon, dsb. |

### Langkah instalasi

```bash
# 1. Pasang dependency
composer install
npm install

# 2. Siapkan konfigurasi
cp .env.example .env          # Windows PowerShell: copy .env.example .env
php artisan key:generate

# 3. Buat database kosong bernama "resep_masakan" di MySQL, lalu sesuaikan DB_* di .env
php artisan migrate --seed    # buat tabel + isi data contoh (30 resep dengan foto)

# 4. Hubungkan folder foto ke public/
php artisan storage:link

# 5. Jalankan (server Laravel di port 8002 + Vite + queue sekaligus)
composer run dev
```

Buka **http://localhost:8002**.

> Port **8002** dipakai agar tidak bentrok dengan proyek Laravel lain (`SERVER_PORT=8002` di `.env`).
> Cookie sesi memakai nama `resepmasakan_session` untuk alasan yang sama.

## Akun demo

Dibuat oleh `php artisan db:seed`. **Semua password: `password`.** Jangan dipakai di server production.

| Peran | Email | Username |
|---|---|---|
| Admin | `admin@resepmasakan.test` | `admin` |
| User | `user@resepmasakan.test` | `sari` |
| User acak | 5 akun buatan Faker | — |

Email verifikasi (saat register akun baru) tidak benar-benar dikirim di lokal: isinya ditulis ke
`storage/logs/laravel.log` karena `MAIL_MAILER=log`.

## Perintah yang sering dipakai

| Perintah | Fungsi |
|---|---|
| `composer run dev` | Jalankan server + Vite + queue |
| `php artisan serve --port=8002` | Jalankan server Laravel saja |
| `npm run build` | Build CSS/JS untuk production |
| `php artisan migrate:fresh --seed` | ⚠️ **Hapus semua data**, buat ulang tabel & data contoh |
| `php artisan test --compact` | Jalankan semua test |
| `composer test` | Pint + PHPStan + semua test (wajib hijau sebelum deploy) |
| `vendor/bin/pint` | Rapikan format kode (PSR-12) |
| `php artisan route:list --except-vendor` | Lihat semua route |

## Struktur MVC

```
app/
├── Actions/                 Logika kompleks yang bisa dipakai ulang
│   ├── Recipes/SaveRecipeAction.php     simpan resep + bahan + langkah + foto (DB::transaction)
│   ├── Recipes/DeleteRecipeAction.php   hapus resep + fotonya
│   └── Categories/DeleteCategoryAction.php
├── Enums/                   Role (admin, user) & Difficulty (mudah, sedang, sulit)
├── Http/
│   ├── Controllers/         Tipis: terima request → panggil Model/Action → view/redirect/JSON
│   └── Requests/            Semua validasi (StoreRecipeRequest, UpdateRecipeRequest, StoreReviewRequest, ...)
├── Livewire/RecipeSearch.php   Live search
├── Models/                  Relasi, query scope (search, filter, sort), accessor
│   └── Concerns/HasUniqueSlug.php      slug otomatis & unik
└── Policies/                RecipePolicy, ReviewPolicy

resources/views/
├── layouts/app.blade.php    Layout utama (header, menu mobile, footer, toast, mode gelap)
├── components/              recipe-card, star-rating, favorite-button, toast
├── recipes/                 index, show, create, edit, cook (Mode Memasak), partials/form
├── favorites/  admin/  livewire/
resources/js/app.js          Komponen Alpine: toast, favorit, form bertahap, pengatur porsi, Mode Memasak
resources/css/app.css        Tema "Dapur Hangat" (Tailwind v4 @theme)
```

**Aturan yang ditegakkan otomatis oleh `tests/Unit/ArchitectureTest.php`:** controller tidak memakai `DB` facade,
semua validasi lewat Form Request, model turunan Eloquent, Enum untuk role & difficulty, Action punya
method `handle()`, dan tidak ada `dd()` / `dump()` yang tertinggal.

**URL** memakai bahasa Indonesia dan slug: `/resep`, `/resep/buat`, `/resep/{slug}`, `/resep/{slug}/ubah`,
`/resep/{slug}/masak`, `/favorit`, `/dapur-saya`, `/admin/kategori`, `/admin/moderasi`.

## Testing

```bash
php artisan test --compact                  # 218 test
php artisan test tests/Feature/Reviews      # satu folder
php artisan test --filter="ulasan"          # berdasarkan nama test
```

Test memakai **SQLite in-memory** (lihat `phpunit.xml`), jadi tidak menyentuh database MySQL.

| Folder / file | Isi |
|---|---|
| `Feature/Recipes/` | CRUD resep, otorisasi (user lain tidak bisa edit), daftar & filter, Mode Memasak |
| `Feature/Reviews/` | Ulasan & rating, **1 ulasan per user per resep**, rate limit |
| `Feature/Favorites/` | **Toggle favorit** (JSON), halaman Favorit Saya |
| `Feature/Search/` | **Pencarian** judul/bahan & live search Livewire |
| `Feature/Admin/` | CRUD kategori & moderasi |
| `Feature/PerformanceTest.php` | Jumlah query tetap walau data bertambah (tanpa N+1) |
| `Feature/MassAssignmentTest.php` | `role`, `user_id`, `slug` tidak bisa disusupkan lewat form |
| `Unit/` | Fungsi format, Enum, `$fillable`, test arsitektur |

## Checklist sebelum deploy

### 1. Kualitas kode
- [ ] `composer test` hijau (Pint, PHPStan, semua test)
- [ ] `composer audit` dan `npm audit --omit=dev` tanpa celah keamanan
- [ ] Tidak ada `dd()`/`dump()` tertinggal (dijaga `ArchitectureTest`)
- [ ] Kode tersimpan di git; file `.env` **tidak** ikut ter-commit (sudah ada di `.gitignore`)

### 2. Konfigurasi `.env` production
- [ ] `APP_ENV=production` dan **`APP_DEBUG=false`** (jika `true`, pesan error membocorkan isi kode & password database)
- [ ] `APP_KEY` dibuat baru di server (`php artisan key:generate`), jangan menyalin dari laptop
- [ ] `APP_URL` memakai domain asli dengan **https://**
- [ ] `SESSION_SECURE_COOKIE=true` (cookie hanya dikirim lewat HTTPS) dan `SESSION_ENCRYPT=true`
- [ ] `LOG_LEVEL=error` dan `LOG_STACK=daily` (log tidak membengkak)
- [ ] Hapus `SERVER_PORT=8002` (hanya untuk lokal)
- [ ] Database: user khusus aplikasi dengan password kuat, **bukan** `root` tanpa password

Contoh potongan `.env` production:

```env
APP_NAME=ResepMasakan
APP_ENV=production
APP_DEBUG=false
APP_URL=https://resepmasakan.contoh.id
APP_LOCALE=id

LOG_STACK=daily
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=resep_masakan
DB_USERNAME=resepmasakan_app
DB_PASSWORD=ganti-dengan-password-kuat

SESSION_DRIVER=database
SESSION_COOKIE=resepmasakan_session
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true

MAIL_MAILER=smtp
MAIL_HOST=smtp.penyedia-email.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="noreply@resepmasakan.contoh.id"
MAIL_FROM_NAME="${APP_NAME}"
```

### 3. Data & akun
- [ ] **Jangan** menjalankan `php artisan db:seed` biasa di production: seeder membuat akun demo dengan password `password`
- [ ] Isi kategori saja: `php artisan db:seed --class=CategorySeeder --force`
- [ ] Buat akun admin asli dengan password kuat (lihat [langkah deploy](#langkah-deploy-ke-server))
- [ ] Jadwalkan **backup** rutin untuk database **dan** folder `storage/app/public` (foto resep)

### 4. Email
- [ ] Isi `MAIL_*` dengan SMTP sungguhan. Tanpa ini, email verifikasi & lupa password tidak pernah sampai,
      dan user baru tidak bisa menulis resep (route butuh email terverifikasi)
- [ ] Uji: daftar akun baru → email verifikasi masuk → klik link → bisa menulis resep

### 5. Upload foto
- [ ] `php artisan storage:link` dijalankan di server
- [ ] Di `php.ini` server: `upload_max_filesize` **lebih besar** dari 2 MB (mis. `4M`) dan `post_max_size` ≥ `8M`.
      Jika sama persis 2 MB, foto sedikit di atas 2 MB ditolak PHP sebelum validasi Laravel sempat menampilkan pesan yang jelas
- [ ] Folder `storage/` dan `bootstrap/cache/` bisa ditulis oleh web server

### 6. Server
- [ ] *Document root* web server diarahkan ke folder **`public/`**, bukan folder proyek. Jika salah, file `.env` bisa diunduh siapa saja
- [ ] HTTPS aktif (sertifikat SSL, mis. Let's Encrypt)
- [ ] PHP 8.3+ dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `ctype`, `xml`, `tokenizer`
- [ ] Bila memakai antrean (`QUEUE_CONNECTION=database`) untuk fitur berikutnya, jalankan `php artisan queue:work` sebagai service.
      Saat ini belum ada fitur yang memakai antrean

### 7. Keamanan (sudah ada di kode)
- [x] Policy: hanya pemilik yang bisa mengedit resep; admin hanya bisa menghapus
- [x] Gate `admin` + middleware `can:admin` untuk panel admin
- [x] `$fillable` di semua model; `role`, `user_id`, `slug` tidak bisa diisi dari form
- [x] Semua output memakai `{{ }}`; teks di dalam JavaScript memakai `@js()`
- [x] `@csrf` di semua form; token CSRF di header untuk request `fetch()`
- [x] Rate limit: login 5/menit, ulasan 5/menit, favorit 30/menit
- [x] Password kuat diwajibkan otomatis di production (`Password::defaults()` di `AppServiceProvider`)
- [x] `migrate:fresh` dan perintah perusak lain diblokir di production (`DB::prohibitDestructiveCommands`)

### 8. Setelah deploy (uji cepat)
- [ ] Beranda, daftar resep, detail resep, live search berjalan
- [ ] Register → verifikasi email → tulis resep dengan foto → foto tampil
- [ ] Favorit, ulasan, dan Mode Memasak berjalan
- [ ] Login admin → panel admin terbuka; user biasa mendapat 403 di `/admin`
- [ ] Buka URL yang tidak ada → halaman 404 (bukan pesan error berisi kode)

## Langkah deploy ke server

```bash
# Ambil kode terbaru
git pull

# Dependency production (tanpa paket testing)
composer install --no-dev --optimize-autoloader
npm ci
npm run build

# Database & file
php artisan migrate --force
php artisan storage:link
php artisan db:seed --class=CategorySeeder --force   # hanya saat pertama kali

# Cache konfigurasi, route, view, event (wajib di production)
php artisan optimize
```

Membuat akun admin pertama: jalankan `php artisan tinker`, lalu ketik dua baris ini satu per satu
(ganti data contohnya, lalu ketik `exit` untuk keluar):

```php
$u = App\Models\User::create(['name' => 'Nama Admin', 'username' => 'admin', 'email' => 'admin@domain-asli.id', 'password' => 'PasswordYangKuat#2026']);
$u->forceFill(['role' => App\Enums\Role::Admin, 'email_verified_at' => now()])->save();
```

> `role` sengaja tidak ada di `$fillable`, karena itu dipakai `forceFill()`. Ini mencegah orang menjadikan
> dirinya admin lewat form register.

Setiap kali `.env` diubah di server, jalankan: `php artisan optimize:clear && php artisan optimize`.

## Catatan & keterbatasan yang diketahui

- **Foto resep contoh** berasal dari Wikimedia Commons (CC BY, CC BY-SA, CC0, domain publik). Nama fotografer dan
  lisensinya tampil di bawah foto pada halaman resep, dan daftarnya ada di [CREDITS.md](CREDITS.md).
  Foto *Telur Dadar Padang* masih omelet generik; sebaiknya diganti dengan foto sendiri.
- **Bahasa:** seluruh antarmuka berbahasa Indonesia. Teks bawaan starter kit, email verifikasi/reset password,
  halaman error, dan pesan validasi diterjemahkan di `lang/id.json` dan `lang/id/*.php`. Teks yang belum
  diterjemahkan otomatis tampil dalam bahasa Inggris (`APP_FALLBACK_LOCALE=en`).
- **2FA dan passkey** dari starter kit masih aktif (`config/fortify.php`). Passkey hanya berfungsi di HTTPS
  dengan domain asli. Bila tidak dipakai, matikan dengan menghapus `Features::twoFactorAuthentication(...)`
  dan `Features::passkeys(...)` dari `config/fortify.php`.
- **Laporan coverage** butuh ekstensi PCOV atau Xdebug, yang belum terpasang di lingkungan pengembangan.
- **Pest 4** dipakai (bukan Pest 5) karena PHP lokal versi 8.4.0, sedangkan Pest 5 butuh PHP 8.4.1+.
  Setelah PHP diperbarui, bisa naik ke Pest 5 dengan `composer require pestphp/pest:^5.3 pestphp/pest-plugin-laravel:^5.0 --dev -W`.
- **Menghapus kategori menghapus semua resepnya** (foreign key `cascadeOnDelete`). Panel admin menampilkan
  peringatan jumlah resep yang ikut terhapus sebelum konfirmasi.
- Interaksi di browser (timer, swipe, layar penuh, animasi) diuji lewat test server & manual, belum dengan
  browser test otomatis (mis. Pest Browser / Dusk).
