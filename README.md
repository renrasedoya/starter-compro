# Starter Website Company Profile (Vibe Coding Edition)

Template **Website Company Profile + Blog + Admin Panel** berbasis **Native PHP 8.x + SQLite**.
Dirancang untuk pemilik bisnis & peserta workshop non-teknis: **tanpa Composer, tanpa npm, tanpa proses build**. Langsung jalan di laptop maupun di shared hosting cPanel.

**Urutan untuk peserta:** [1. Buat salinan](#1-buat-salinan-milik-anda-sendiri) → [2. Jalankan di laptop](#2-jalankan-di-laptop) → [3. Isi data bisnis](#3-isi-data-bisnis-anda) → [4. Ubah tampilan dengan AI](#4-ubah-tampilan-dengan-ai) → [5. Online-kan](#5-online-kan-ke-cpanel) → [6. Cek sebelum dibagikan](#6-cek-sebelum-membagikan-link)

---

## 1. Buat Salinan Milik Anda Sendiri

1. Di halaman GitHub template ini, klik tombol hijau **Use this template → Create a new repository**.
2. Beri nama, misalnya `website-bisnis-saya`, lalu klik **Create repository**.
3. Di repository **milik Anda sendiri**, klik **Code**, salin alamatnya, lalu jalankan di Terminal:
   ```bash
   git clone https://github.com/USERNAME_ANDA/website-bisnis-saya.git
   ```

Belum punya Git? Klik **Code → Download ZIP**, lalu ekstrak. Bisa juga memakai aplikasi GitHub Desktop.

---

## 2. Jalankan di Laptop

### Cek apakah PHP sudah terpasang
Buka Terminal (Mac) atau PowerShell / Command Prompt (Windows), lalu ketik:

```bash
php -v
```

Jika muncul `PHP 8.x`, Anda siap. Jika muncul "command not found" atau "not recognized":
- **Mac:** pasang [Homebrew](https://brew.sh), lalu jalankan `brew install php`.
- **Windows:** pasang [Laragon](https://laragon.org) atau [XAMPP](https://www.apachefriends.org), lalu buka Terminal lewat aplikasi tersebut.

Website ini membutuhkan ekstensi PHP `pdo_sqlite`, `mbstring`, `fileinfo`, dan `dom`. Cek daftarnya dengan `php -m`. Jika ada yang belum muncul, buka file `php.ini` (lokasinya terlihat dengan `php --ini`), lalu hapus tanda `;` di depan baris seperti `extension=pdo_sqlite`.

### Buka Terminal di dalam folder project
- **Mac:** ketik `cd ` (dengan spasi), seret folder project ke jendela Terminal, lalu tekan Enter.
- **Windows:** tetap di Terminal milik Laragon atau XAMPP tadi. Ketik `cd /d ` (dengan spasi), seret folder project ke jendela itu, lalu tekan Enter.
- **Cursor / VS Code / Antigravity:** buka folder project, lalu pilih menu **Terminal → New Terminal**.

### Nyalakan website

```bash
php -S localhost:8000 router.php
```

- **Website:** http://localhost:8000
- **Admin Panel:** http://localhost:8000/admin (username `admin`, password `admin123`)

Biarkan Terminal tetap terbuka selama website dipakai. Untuk mematikannya, tekan **Ctrl+C**. Jika muncul pesan "Address already in use", ganti angka `8000` menjadi `8001`.

---

## 3. Isi Data Bisnis Anda

Login ke Admin Panel, lalu buka menu **Pengaturan**:
- **Umum:** nama perusahaan, tagline, deskripsi, WhatsApp, email, alamat, Logo, **Favicon** (ikon kecil di tab browser), dan **Default OG Image** (gambar yang muncul saat link dibagikan di WhatsApp atau media sosial, ukuran 1200×630).
- **Header & Footer Scripts:** kode Google Tag Manager, Google Analytics, atau Meta Pixel.

Setelah itu, buka menu **Pengguna** dan ganti password `admin123` dengan password Anda sendiri, minimal 8 karakter.

Setelah 5 kali salah password dalam 15 menit, login dikunci sementara. Tunggu sesuai waktu yang tertulis di layar.

---

## 4. Ubah Tampilan dengan AI

Buka folder project di Claude Code, Cursor, atau Antigravity, lalu ikuti contoh di [PROMPT-PESERTA.md](PROMPT-PESERTA.md). File `CLAUDE.md` dan `AGENTS.md` sudah mengarahkan AI agar tidak merusak Admin Panel, form kontak, SEO, dan pelacakan.

---

## 5. Online-kan ke cPanel

Di menu **Select PHP Version**, pilih PHP 8.0 atau lebih baru dan aktifkan ekstensi `pdo_sqlite`, `mbstring`, `fileinfo`, dan `dom`. Setelah itu, pilih salah satu cara berikut.

### Cara A: Upload ZIP (paling mudah)
1. Di repository GitHub Anda, klik **Code → Download ZIP**.
2. Di cPanel, buka **File Manager**. Klik **Settings** di kanan atas, centang **Show Hidden Files (dotfiles)**, lalu simpan. Langkah ini penting agar file `.htaccess` terlihat dan ikut terpindah.
3. Masuk ke `public_html`, klik **Upload**, pilih file ZIP tadi, lalu klik **Extract**.
4. Hasil ekstrak berada di dalam satu folder, misalnya `website-bisnis-saya-main`. Buka folder itu, pilih **semua** isinya termasuk `.htaccess`, lalu **Move** ke `public_html`.
5. Hapus file ZIP dan folder bekas ekstrak yang sudah kosong.
6. Buka domain Anda. Database dibuat otomatis saat pertama kali dibuka. Jika muncul error, cek lagi versi PHP, karena pilihan itu bisa ikut tertimpa saat `.htaccess` dipindah.
7. **Langsung** buka `/admin`, login, dan ganti password di menu **Pengguna**. Selama masih `admin123`, siapa pun bisa masuk.

Saat memperbarui website nanti, **hapus dulu folder `storage/` dan `uploads/` dari hasil ekstrak yang baru**, baru pindahkan sisanya untuk menimpa file lama. Folder `storage/` dan `uploads/` yang sudah ada di hosting jangan disentuh, karena di situlah database dan gambar Anda tersimpan.

### Cara B: Git Version Control
Cocok jika Anda sering memperbarui website. Folder tujuannya harus **kosong**, sedangkan `public_html` biasanya sudah berisi file bawaan hosting. Karena itu, pakai folder baru untuk subdomain atau domain tambahan.

1. Buka **Git Version Control → Create**.
2. Masukkan alamat repository GitHub Anda, lalu isi **Repository Path** dengan folder kosong tersebut.
3. Klik **Create**, buka domain Anda, lalu **langsung** ganti password `admin123` di `/admin`.
4. Setiap ada perubahan, push dari laptop, lalu klik **Manage → Pull or Deploy → Update from Remote**.

### Catatan
- **Nyalakan HTTPS:** di cPanel, buka menu **Domains**, lalu aktifkan **Force HTTPS Redirect**.
- **Satu domain atau subdomain untuk satu bisnis.** Jangan memasang website beberapa klien sebagai subfolder di domain yang sama, karena script di satu website bisa menjangkau Admin Panel website lainnya.
- **Muncul 403 atau 406 saat menyimpan kode GTM?** Itu biasanya ModSecurity, pengaman dari hosting yang salah menduga. Minta penyedia hosting mengecualikannya, atau matikan sebentar di menu **ModSecurity**, simpan kodenya, lalu nyalakan lagi.
- **Isi Admin Panel di laptop tidak ikut online**, karena database dan gambar sengaja tidak disimpan di GitHub. Isi ulang di website online. Atau, matikan server lokal dengan Ctrl+C, lalu upload `storage/database.sqlite` dan isi folder `uploads/` lewat File Manager.
- **Hosting dengan Nginx tidak membaca `.htaccess`**, sehingga URL dan perlindungan file database tidak otomatis bekerja. Pakai hosting Apache atau LiteSpeed (umumnya hosting cPanel), atau minta penyedia hosting menerapkan aturan yang sama.

---

## 6. Cek Sebelum Membagikan Link

- [ ] Password `admin123` sudah diganti **di website yang online**, bukan hanya di laptop.
- [ ] Alamat `domain-anda.com/storage/database.sqlite` **ditolak** (muncul 403 atau 404). Jika malah terunduh, segera hubungi penyedia hosting.
- [ ] Nama, WhatsApp, email, dan alamat contoh sudah diganti di **Pengaturan**.
- [ ] Tulisan yang diawali **"Contoh"** dan nama layanan contoh di beranda sudah diganti dengan isi bisnis Anda.
- [ ] Artikel contoh sudah diganti atau dihapus.
- [ ] Testimoni, jika ada, berasal dari klien asli.
- [ ] Tombol WhatsApp dan form kontak sudah dicoba dari HP.

---

## Fitur Utama
- **Halaman publik:** Beranda, daftar artikel (`/artikel`), detail artikel (`/artikel/slug`), dan kontak (`/kontak`).
- **Admin Panel ala WordPress (`/admin`):** Dashboard, Inbox dari form kontak, Artikel dengan editor Visual/HTML, kotak SEO, dan preview Google, Kategori, Pengguna untuk ganti password, dan Pengaturan. Nyaman dipakai dari HP.
- **SEO otomatis:** meta title & description, Open Graph dengan Default OG Image, Favicon, canonical, JSON-LD `Organization` & `Article`, `/sitemap.xml`, dan `/robots.txt`.
- **Siap Google Tag Manager:** event `dataLayer` bawaan, lihat tabel di bawah.
- **Database SQLite otomatis:** dibuat dan diisi contoh saat website pertama kali dibuka.

## Daftar Event `dataLayer` untuk Praktik Google Tag Manager

| Event | Kapan Muncul | Parameter Bawaan |
|---|---|---|
| `page_context` | Saat halaman dimuat | `page_type` (`home`, `article_list`, `article_detail`, `contact`, `not_found`), `page_title`, (+ `article_category`, `article_slug`, `article_title` di detail artikel) |
| `whatsapp_click` | Saat tombol dengan `data-cta="whatsapp"` diklik | `cta_type`, `cta_label`, `cta_location`, `link_url` |
| `cta_click` | Saat tombol apa pun dengan `data-cta="..."` diklik, termasuk WhatsApp (`cta_type: "whatsapp"`) | `cta_type`, `cta_label`, `cta_location`, `link_url` |
| `generate_lead` | Saat Form Kontak berhasil terkirim | `form_name: "contact_form"` |

Cara memasang: login ke `/admin` → **Pengaturan → Header & Footer Scripts**, tempel kode GTM `<head>` di **Header Scripts** dan kode GTM `<noscript>` di **Body Scripts**, lalu klik **Simpan Perubahan**.

## Struktur Folder

```text
starter-compro/
├── frontend/          ← AREA AMAN: Halaman publik (ubah bebas saat vibe coding)
├── assets/            ← AREA AMAN: CSS, JS ringan, & gambar statis frontend
├── admin/             ← TERKUNCI: Admin Panel ala WordPress
├── core/              ← TERKUNCI: Mesin PHP, SQLite, auth, CSRF, SEO, dataLayer
├── storage/           ← TERKUNCI: Lokasi database.sqlite (otomatis dibuat, dilindungi .htaccess)
├── uploads/           ← Tempat gambar hasil upload dari Admin Panel
├── index.php          ← Router utama halaman publik
├── router.php         ← Router khusus server lokal (php -S)
├── .htaccess          ← Aturan URL bersih & keamanan untuk Apache / cPanel
├── CLAUDE.md          ← Aturan pengaman AI (Claude Code)
├── AGENTS.md          ← Aturan pengaman AI (Cursor / Antigravity / lainnya)
└── PROMPT-PESERTA.md  ← Contoh prompt copy-paste untuk peserta
```

---

## Catatan untuk Instruktur

Agar peserta bisa memakai tombol **Use this template**:
1. Buka repository template di GitHub, lalu masuk ke tab **Settings**.
2. Di bagian **General**, centang **Template repository**.
3. Bagikan link repository ke peserta dan minta mereka mulai dari langkah 1.

Database (`storage/*.sqlite*`), `.env`, dan isi `uploads/` sudah diabaikan oleh `.gitignore`, jadi data lokal Anda tidak ikut ter-push.
