# Janji
Saya Farah Diba Nur Malinda dengan NIM 2502083 mengerjakan Tugas Praktikum 10 dalam mata kuliah Desain dan Pemrograman Berorientasi Objek untuk keberkahanNya maka saya tidak melakukan kecurangan seperti yang telah dispesifikasikan. Aamiin

---

Aplikasi web ini berbasis **PHP Native (OOP Strict Typing)** yang menerapkan pola arsitektur **Model-View-ViewModel (MVVM)** untuk mengelola operasional Unit Transfusi Darah (UTD PMI), dimulai dari registrasi pendonor, pendataan rumah sakit mitra, inventaris kantong darah, hingga transaksi distribusi darah ke pasien.

---

# Fitur Utama
Aplikasi ini menyediakan beberapa fitur utama, yaitu:

- **Manajemen Data Pendonor (`Pendonor`):** Pengelolaan CRUD data pendonor lengkap dengan pembuatan ID otomatis (`DNR-XXX`), golongan darah beserta rhesus, kontak, serta dukungan tanggal donor opsional bagi calon pendonor baru.
- **Manajemen Rumah Sakit Mitra (`Rumah Sakit`):** Pengelolaan CRUD daftar rumah sakit tujuan distribusi (`RS-XXX`), meliputi nama rumah sakit, kota, dan kontak unit bank darah.
- **Manajemen Inventaris Kantong Darah (`Stok Kantong`):** Pengelolaan CRUD stok kantong darah (`KT-XXX`) yang terhubung dengan data pendonor (`INNER JOIN`), mencakup jenis komponen (`WB`, `PRC`, `TC`, `FFP`), volume, masa kedaluwarsa, status uji lab (`Menunggu`, `Lolos`, `Reaktif`), dan status ketersediaan stok.
- **Manajemen Distribusi & Sinkronisasi Stok (`Distribusi`):** Pencatatan pengiriman darah (`DST-XXX`) ke rumah sakit mitra dengan validasi otomatis (hanya kantong berstatus `Lolos` lab dan `Tersedia` yang dapat dikirim) serta **PDO Transaction** yang otomatis mengubah status stok kantong menjadi `Terkirim` saat dikirim dan memulihkannya ke `Tersedia` saat dihapus.
- **Keamanan & Arsitektur:** Menggunakan **PDO Prepared Statements** untuk mencegah *SQL Injection*, sanitasi output `htmlspecialchars()` untuk mencegah *XSS*, serta pola **Post-Redirect-Get (PRG)** agar pengiriman formulir tidak terduplikasi saat halaman di-*refresh*.

---

# Struktur Direktori Program

```text
program_mvvm/
├── config/                                  # Konfigurasi Koneksi Database (PDO)
│   └── Database.php
├── database/                                # Skema & Data Awal Database MySQL
│   └── db_mvvm.sql
├── models/                                  # Layer Model (Query SQL, Auto-ID & Transaksi)
│   ├── PendonorModel.php
│   ├── RumahSakitModel.php
│   ├── KantongDarahModel.php
│   └── DistribusiModel.php
├── viewModels/                              # Layer ViewModel (Data Binding, Formatting & Render)
│   ├── PendonorViewModel.php
│   ├── RumahSakitViewModel.php
│   ├── KantongDarahViewModel.php
│   └── DistribusiViewModel.php
├── Views/                                   # Layer View (Pure HTML5 & CSS3 Template)
│   ├── layout.html
│   ├── pendonor_list.html
│   ├── pendonor_form.html
│   ├── rs_list.html
│   ├── rs_form.html
│   ├── kantong_list.html
│   ├── kantong_form.html
│   ├── distribusi_list.html
│   └── distribusi_form.html
└── index.php                                # Front Controller / Entry Point & Routing Entitas
```
---

# Struktur Arsitektur MVVM
1. **Model (`models/` & `config/`):**
   - Menangani koneksi langsung ke database MySQL (`db_mvvm`) melalui class **`Database`** berbasis **PDO**.
   - Menyediakan method CRUD terparameterisasi, pembuatan ID otomatis berurutan (`generateId()`), serta blok **`beginTransaction()` / `commit()` / `rollBack()`** pada **`DistribusiModel`** untuk menjaga integritas status stok kantong darah.
2. **View (`Views/`):**
   - Berisi file template HTML murni tanpa logika PHP di dalamnya.
   - Menggunakan token *placeholder* seperti `{{rows}}`, `{{form_title}}`, `{{action_url}}`, dan `{{kantong_options}}` yang siap diisi oleh ViewModel, dibungkus ke dalam kerangka utama `layout.html` melalui token `{{content}}`.
3. **ViewModel (`viewModels/`):**
   - Berperan sebagai jembatan penghubung antara **Model** dan **View** sekaligus mengelola *state* tampilan.
   - Mengambil data dari Model, melakukan sanitasi XSS (`escape()`), memformat lencana status (*badge*), menyusun baris tabel (`<tr>`) serta opsi dropdown (`<option>`), lalu menyuntikkannya ke file template HTML melalui helper `renderView()`.
4. **Front Controller / Router (`index.php`):**
   - Satu-satunya pintu masuk aplikasi yang membaca parameter URL `?entity=` (`pendonor`, `rs`, `kantong`, `distribusi`) dan `?action=` (`list`, `create`, `save`, `edit`, `update`, `delete`) untuk mengarahkan eksekusi ke ViewModel yang sesuai.

---

# Relasi Database

<img width="782" height="397" alt="db_mvvm" src="https://github.com/user-attachments/assets/687acd95-27bc-4131-85f7-13eba51d8950" />

1. **`pendonor` dan `kantong_darah` (1 : N):** Satu pendonor dapat mendonorkan darah berkali-kali sehingga menghasilkan banyak nomor kantong darah, sedangkan setiap kantong darah berasal dari tepat satu pendonor.
2. **`kantong_darah` dan `distribusi_darah` (1 : N):** Satu kantong darah yang lolos uji lab dan berstatus tersedia dapat dicatat dalam transaksi distribusi ke rumah sakit.
3. **`rumah_sakit` dan `distribusi_darah` (1 : N):** Satu rumah sakit mitra dapat menerima banyak pengiriman kantong darah untuk pasien yang berbeda.

---

# Alur Program

### 1. Saat Membuka Halaman (Menampilkan Data)
1. Pengguna mengakses aplikasi melalui browser dan memilih menu navigasi (**Pendonor**, **Rumah Sakit**, **Stok Kantong**, atau **Distribusi**).
2. `index.php` membaca parameter `entity` dan `action=list`, lalu meneruskannya ke **ViewModel** terkait.
3. **ViewModel** meminta data dari **Model** (menggunakan `INNER JOIN` untuk menampilkan nama pendonor pada stok kantong serta detail kantong dan rumah sakit pada distribusi), menyusun baris HTML, dan merendernya ke dalam `layout.html`.

### 2. Saat Menambah Data Baru
1. Pengguna menekan tombol **+ Tambah / + Input / + Kirim** (`?action=create`).
2. **ViewModel** meminta ID otomatis berikutnya dari **Model** (`generateId()`) serta daftar opsi relasi (seperti daftar pendonor atau kantong darah yang berstatus `Lolos` dan `Tersedia`), lalu menampilkan formulir.
3. Pengguna mengisi formulir dan menekan tombol simpan.
4. Data dikirim melalui metode `POST` (`?action=save`) ke `index.php`, disimpan oleh **Model** menggunakan *Prepared Statement* (dan mengubah status kantong menjadi `Terkirim` khusus pada transaksi distribusi), lalu dialihkan kembali ke halaman daftar utama.

### 3. Saat Mengubah Data (Edit)
- **Tahap Memuat Data Lama (`?action=edit&id=...`):**
  1. **ViewModel** mengambil satu baris data berdasarkan Primary Key dari **Model**.
  2. Nilai awal (*prefill*) diisikan secara otomatis ke seluruh kolom input dan opsi `<select>` pada formulir.
- **Tahap Menyimpan Perubahan (`?action=update`):**
  1. Setelah pengguna memperbarui data dan menekan tombol simpan, **ViewModel** memanggil method `update()` pada **Model**.
  2. **Model** mengeksekusi query `UPDATE` berdasarkan Primary Key, lalu pengguna diarahkan kembali ke halaman daftar utama.

### 4. Saat Menghapus Data
1. Pengguna menekan tombol **Hapus** pada salah satu baris data (`?action=delete&id=...`).
2. Browser menampilkan dialog konfirmasi penghapusan untuk mencegah kesalahan klik.
3. Setelah dikonfirmasi, **ViewModel** memanggil method `delete()` pada **Model** (khusus penghapusan distribusi, sistem sekaligus mengembalikan status kantong darah terkait menjadi `Tersedia` dalam satu transaksi PDO) dan memperbarui tampilan daftar.

---

# Dokumentasi
1. **Pendonor**
   
   <img width="800" height="450" alt="Pendonor" src="https://github.com/user-attachments/assets/bd79b535-1737-4699-9642-45d1e3b84355" />

3. **Rumah Sakit**
   
   <img width="800" height="450" alt="Rumah_sakit" src="https://github.com/user-attachments/assets/11a124a6-80cc-4e1f-8798-b6f3cd2abbcf" />

5. **Kantong Darah**
   
   <img width="800" height="450" alt="Kantong_darah" src="https://github.com/user-attachments/assets/fb6cf83a-2e5b-4559-87d8-c708dc05304d" />

7. **Distribusi Darah**
   
   <img width="800" height="450" alt="Distribusi_darah" src="https://github.com/user-attachments/assets/43131aa1-e4a7-45c5-9b5d-46d64146f947" />
