# FlipPlay REST API (Laravel 12 - Modul 5)

Pengembangan lanjutan **FlipPlay REST API** dari Modul 4 ke Modul 5 menggunakan **Laravel 12**, **JWT Authentication** (`php-open-source-saver/jwt-auth`), **Role-Based Access Control (RBAC)** (`user` & `creator`), **Creator Studio**, dan **File Upload** pada disk `public`.

## Fitur Utama
- **Autentikasi JWT**: Register, Login, Profile (`/api/auth/me`), dan Logout dengan token blacklist agar token yang sudah logout tidak dapat digunakan kembali.
- **Middleware & Proteksi Route**: Pemisahan public route dan protected route (`auth.jwt`), respons `401 Unauthorized` untuk akses tanpa token / token tidak valid / token logout.
- **Otorisasi Berbasis Role (RBAC)**: Middleware `role:creator` untuk membatasi akses Creator Studio agar tidak bisa diakses oleh role `user` (`403 Forbidden`).
- **Creator Studio & File Upload**: CRUD konten berbasis model `Media` dengan upload thumbnail (`jpg`, `jpeg`, `png`, `webp`, maks `2 MB`) ke `storage/app/public/thumbnails`, mengembalikan URL publik, serta menghapus file lama otomatis saat thumbnail diganti atau konten dihapus.
- **Kompatibilitas Modul 4**: Fitur pencarian media dan manajemen koleksi pribadi pengguna (`belongsToMany`) tetap dipertahankan.

## Cara Menjalankan Project
1. Masuk ke folder project:
   ```bash
   cd flipplay-api
   ```
2. Install dependensi:
   ```bash
   composer install
   ```
3. Pastikan database MySQL (`flipplay_db`) aktif sesuai `.env`, lalu jalankan migrasi tambahan dan seeder (tanpa `migrate:fresh`):
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
4. Buat symbolic link storage publik (jika belum ada):
   ```bash
   php artisan storage:link
   ```
5. Jalankan server lokal:
   ```bash
   php artisan serve
   ```
   Base URL API: `http://127.0.0.1:8000/api`

## Akun Demo (Seeder)
| Role | Nama | Email | Password |
| --- | --- | --- | --- |
| `creator` | FlipPlay Creator | `creator@flipplay.test` | `password` |
| `user` | Dhea | `dhea@flipplay.test` | `password` |
| `user` | Budi | `budi@flipplay.test` | `password` |
| `user` | Siti | `siti@flipplay.test` | `password` |

## Daftar Endpoint API

### 1. Authentication
| Method | Endpoint | Akses | Deskripsi |
| --- | --- | --- | --- |
| `POST` | `/api/auth/register` | Public | Registrasi akun baru (role default `user`, return JWT token) |
| `POST` | `/api/auth/login` | Public | Login & menghasilkan JWT token |
| `GET` | `/api/auth/me` | Protected (`auth.jwt`) | Menampilkan profil user yang sedang login |
| `POST` | `/api/auth/logout` | Protected (`auth.jwt`) | Logout & menonaktifkan token (blacklist) |

### 2. Public Media
| Method | Endpoint | Akses | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/api/media` | Public | Menampilkan daftar media (`?title=...` & `?type=anime\|drama`) |
| `GET` | `/api/media/{media}` | Public | Menampilkan detail media beserta daftar kolektor dan URL thumbnail |

### 3. User Collection (Modul 4 - Protected)
| Method | Endpoint | Akses | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/api/users` | Protected (`auth.jwt`) | Menampilkan daftar pengguna dan koleksinya |
| `POST` | `/api/users` | Protected (`auth.jwt`) | Menambahkan pengguna baru |
| `GET` | `/api/users/{user}` | Protected (`auth.jwt`) | Menampilkan detail pengguna dan koleksinya |
| `GET` | `/api/users/{user}/collection` | Protected (`auth.jwt`) | Menampilkan koleksi media milik pengguna |
| `POST` | `/api/users/{user}/collection` | Protected (`auth.jwt`) | Menambahkan media ke koleksi pengguna (`409` jika duplikat) |
| `DELETE` | `/api/users/{user}/collection/{media}` | Protected (`auth.jwt`) | Menghapus media dari koleksi pengguna |

### 4. Creator Studio & Kompatibilitas Write Media (Protected + RBAC `creator`)
| Method | Endpoint | Akses | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/api/creator/media` | Creator (`auth.jwt`, `role:creator`) | Menampilkan daftar konten di Creator Studio |
| `POST` | `/api/creator/media` | Creator (`auth.jwt`, `role:creator`) | Membuat konten baru + upload thumbnail (`form-data`) |
| `GET` | `/api/creator/media/{media}` | Creator (`auth.jwt`, `role:creator`) | Menampilkan detail konten di Creator Studio |
| `PUT/PATCH` | `/api/creator/media/{media}` | Creator (`auth.jwt`, `role:creator`) | Memperbarui konten (gunakan `POST` + `_method=PATCH` untuk ganti thumbnail) |
| `DELETE` | `/api/creator/media/{media}` | Creator (`auth.jwt`, `role:creator`) | Menghapus konten beserta file thumbnail-nya |
| `POST` | `/api/media` | Creator (`auth.jwt`, `role:creator`) | Kompatibilitas Modul 4 Create Media |
| `PUT/PATCH` | `/api/media/{media}` | Creator (`auth.jwt`, `role:creator`) | Kompatibilitas Modul 4 Update Media |
| `DELETE` | `/api/media/{media}` | Creator (`auth.jwt`, `role:creator`) | Kompatibilitas Modul 4 Delete Media |

## Pengujian
- **Otomatis (PHPUnit)**:
  ```bash
  php artisan test
  ```
- **Manual (Postman)**:
  1. Import `FlipPlay_API.postman_collection.json` dan `FlipPlay_API.postman_environment.json` ke Postman.
  2. Pilih environment **FlipPlay API - Modul 5 Local** di pojok kanan atas Postman.
  3. Jalankan request secara berurutan pada folder **Authentication**, **Public Media**, **User Collection**, dan **Creator Studio**.
