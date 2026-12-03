# Laporan Praktikum Pengembangan REST API dengan Laravel

- **Nama:** Faturrachman Wiguna
- **NIM:** 36255830178
- **Kelas / Mata Kuliah:** TRPL 2E / Interoperabilitas
- **Repository GitHub (Publik):** https://github.com/faturrachman-w/uas_api

---

## 1. Tujuan Praktikum

Membangun RESTful API Manajemen Tugas (*Task Management API*) menggunakan **Laravel** dan database **MySQL** yang menerapkan:
1. **Authentikasi** berbasis token menggunakan **Laravel Sanctum**.
2. **Otorisasi** berbasis kepemilikan data menggunakan **Policy** (`TaskPolicy`).
3. **CRUD** lengkap pada resource `Task`.
4. **Validation** terstruktur menggunakan **Form Request**.
5. **Unit Testing** dan **Integration / Feature Testing** menggunakan **PHPUnit**.

---

## 2. Teknologi & Konfigurasi

- **Framework:** Laravel (PHP >= 8.2)
- **Database:** MySQL (development) & SQLite in-memory (testing)
- **Autentikasi:** Laravel Sanctum (`HasApiTokens`)
- **API Client:** HTTPie

---

## 3. Implementasi Fitur

### A. Authentikasi (`AuthController`)
Menggunakan **Laravel Sanctum** untuk menerbitkan *Bearer Token*.

| Method | Endpoint | Akses | Deskripsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Publik | Registrasi user baru dan mengembalikan token (`201`) |
| `POST` | `/api/login` | Publik | Verifikasi email & password (`Hash::check`), kembalikan token (`200`/`401`) |
| `POST` | `/api/logout` | `auth:sanctum` | Menghapus token yang sedang digunakan (`200`) |
| `GET` | `/api/me` | `auth:sanctum` | Menampilkan data user yang sedang login (`200`) |

### B. CRUD (`TaskController`)
Seluruh endpoint berada di dalam middleware `auth:sanctum`:

| Method | Endpoint | Fungsi | Status Sukses |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/tasks` | Menampilkan daftar tugas milik user | `200 OK` |
| `POST` | `/api/tasks` | Menambahkan tugas baru | `201 Created` |
| `GET` | `/api/tasks/{task}` | Melihat detail tugas | `200 OK` |
| `PUT/PATCH` | `/api/tasks/{task}` | Memperbarui tugas | `200 OK` |
| `DELETE` | `/api/tasks/{task}` | Menghapus tugas | `200 OK` |

### C. Validation (`FormRequest`)
Validasi dipisahkan ke `app/Http/Requests/`:
- `RegisterRequest`: `name` wajib, `email` valid & unik di tabel `users`, `password` minimal 8 karakter & `confirmed`.
- `LoginRequest`: `email` & `password` wajib diisi.
- `StoreTaskRequest`: `title` wajib (maks. 255 karakter), `status` hanya boleh `pending`, `in_progress`, atau `completed`, dan `due_date` berformat tanggal valid.
- `UpdateTaskRequest`: menggunakan aturan `sometimes` untuk mendukung update parsial.

### D. Otorisasi (`TaskPolicy`)
Diatur pada `app/Policies/TaskPolicy.php` untuk method `view`, `update`, dan `delete` dengan kondisi `$user->id === $task->user_id`. Pemanggilan `Gate::authorize()` di `TaskController` otomatis mengembalikan **403 Forbidden** apabila user mencoba mengakses tugas milik user lain.

---

## 4. Pengujian (Testing)

### A. Pengujian Otomatis (PHPUnit)

Pengujian otomatis dijalankan dengan perintah:

```bash
php artisan test
```

1. **Unit Testing (`tests/Unit/TaskStatisticsServiceTest.php`):**
   - Menguji `TaskStatisticsService::calculateSummary()` untuk daftar kosong maupun daftar berisi berbagai status.
   - Menguji `TaskStatisticsService::isOverdue()` untuk mendeteksi tugas yang melewati tenggat waktu.
2. **Integration / Feature Testing (`tests/Feature/`):**
   - `AuthTest.php`: menguji registrasi (`201`), validasi gagal (`422`), login & logout (`200`), serta penolakan rute terproteksi tanpa token (`401`).
   - `TaskApiTest.php`: menguji pembuatan tugas (`201`), validasi input (`422`), CRUD data milik sendiri (`200`), dan penolakan akses tugas milik user lain (`403`).

**Bukti Hasil `php artisan test`:**



### B. Pengujian Manual Endpoint API dengan HTTPie

Pengujian endpoint secara langsung dilakukan menggunakan **HTTPie** ke server lokal (`http://127.0.0.1:8000`) dengan header `Accept: application/json` (dan `Authorization: Bearer <TOKEN>` untuk endpoint terproteksi).

| No | Skenario Uji | Method & Endpoint | Body / Header | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- | :--- |
| 1 | Registrasi user baru | `POST /api/register` | `name`, `email`, `password`, `password_confirmation` | `201 Created` + token |
| 2 | Login user | `POST /api/login` | `email`, `password` | `200 OK` + Bearer token |
| 3 | Akses `/api/me` tanpa token | `GET /api/me` | Tanpa header `Authorization` | `401 Unauthorized` |
| 4 | Akses `/api/me` dengan token | `GET /api/me` | `Authorization: Bearer <TOKEN>` | `200 OK` + data user |
| 5 | Buat task baru (CRUD - Create) | `POST /api/tasks` | `title`, `description`, `status`, `due_date` + Bearer token | `201 Created` + data task |
| 6 | Uji Validation gagal | `POST /api/tasks` | `title: ""`, `status: "salah"` + Bearer token | `422 Unprocessable Entity` |
| 7 | Lihat daftar task (CRUD - Read) | `GET /api/tasks` | `Authorization: Bearer <TOKEN>` | `200 OK` + daftar task milik user |
| 8 | Update task (CRUD - Update) | `PUT /api/tasks/1` | `title`, `status: "completed"` + Bearer token | `200 OK` + data terbarui |
| 9 | Uji Otorisasi (akses task user lain) | `GET /api/tasks/1` | `Authorization: Bearer <TOKEN_USER_LAIN>` | `403 Forbidden` |
| 10 | Hapus task (CRUD - Delete) | `DELETE /api/tasks/1` | `Authorization: Bearer <TOKEN>` | `200 OK` |
| 11 | Logout | `POST /api/logout` | `Authorization: Bearer <TOKEN>` | `200 OK` (token dicabut) |

#### Dokumentasi Screenshot Pengujian HTTPie

1. **Register (`POST /api/register` — `201 Created`)**  
   ![alt text](<Screenshot 2026-12-03 095403.png>)

2. **Login (`POST /api/login` — `200 OK`)**  
   ![alt text](<Screenshot 2026-12-03 100010.png>)

3. **Cek Profil (`GET /api/me` — `200 OK` / `401 Unauthorized`)**  
   ![alt text](<Screenshot 2026-12-03 095634.png>)

4. **Create Task (`POST /api/tasks` — `201 Created`)**  
   ![alt text](<Screenshot 2026-12-03 100139.png>)

5. **Validation Error (`POST /api/tasks` — `422 Unprocessable Entity`)**  
   ![alt text](<Screenshot 2026-12-03 100203.png>)
   

6. **Read / List Tasks (`GET /api/tasks` — `200 OK`)**  
   ![alt text](<Screenshot 2026-12-03 100236.png>)

7. **Update Task (`PUT /api/tasks/{id}` — `200 OK`)**  
   ![alt text](<Screenshot 2026-12-03 100312.png>)

8. **Otorisasi / Akses Task User Lain (`GET /api/tasks/{id}` — `403 Forbidden`)**  
   ![alt text](<Screenshot 2026-12-03 100603.png>)
   

9. **Delete Task (`DELETE /api/tasks/{id}` — `200 OK`)**  
   ![alt text](<Screenshot 2026-12-03 100735.png>)

10. **Logout (`POST /api/logout` — `200 OK`)**  
    ![alt text](<Screenshot 2026-12-03 100800.png>)

---

## 5. Cara Menjalankan Project

```bash
git clone https://github.com/faturrachman-w/uas_api.git
cd uas_api
composer install
cp .env.example .env
php artisan key:generate
# Sesuaikan konfigurasi DB_* MySQL di .env
php artisan migrate
php artisan test
php artisan serve
```

---

## 6. Kesimpulan

Seluruh praktikum REST API menggunakan Laravel—mulai dari **Authentikasi**, **Otorisasi**, **CRUD**, **Validation**, **Unit Testing**, hingga **Integration Testing** serta pengujian manual menggunakan **HTTPie**—telah diimplementasikan.