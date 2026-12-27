# Starter Website Company Profile (Vibe Coding Edition)

Starter template **Website Company Profile + Blog + Admin Panel** berbasis **Native PHP 8.x + SQLite**.
Dirancang khusus untuk pemilik bisnis & peserta workshop non-teknis: **tanpa Composer, tanpa npm, tanpa proses build**, langsung jalan di laptop maupun di shared hosting cPanel!

---

## Fitur Utama
- **Halaman Publik Lengkap:** Beranda, Daftar Artikel (`/artikel`), Detail Artikel (`/artikel/slug`), Halaman Kontak (`/kontak`).
- **Admin Panel ala WordPress (`/admin`):**
  - Dashboard ringkasan artikel & pesan masuk.
  - Manajemen Artikel dengan layout 2 kolom + **Kotak SEO ala Yoast** (preview Google & hitung karakter) + upload Featured Image.
  - Manajemen Kategori (tambah, edit nama/slug, hapus).
  - Inbox Form Kontak (tandai sudah dibaca / belum dibaca, hapus pesan).
  - Pengaturan Identitas Situs, Logo, Favicon, Default OG Image, **Header / Body / Footer Scripts** (untuk GTM, GA4, Meta Pixel), dan Ganti Password Admin.
- **Database SQLite Otomatis:** Saat pertama kali dibuka, file `storage/database.sqlite` langsung dibuat & diisi contoh artikel + kategori secara otomatis.
- **SEO Otomatis:** Meta title, meta description, Open Graph, `rel="canonical"` bersih (bebas parameter UTM), JSON-LD `Organization` (beranda) & `Article` (detail artikel), serta `/sitemap.xml` dan `/robots.txt` dinamis.
- **Siap Google Tag Manager (GA4-Standard `dataLayer`):**
  - `page_context` otomatis di setiap halaman (`page_type`, `page_title`, ditambah `article_category`, `article_slug`, `article_title` di halaman artikel).
  - `generate_lead` (`form_name: "contact_form"`) otomatis saat form kontak berhasil dikirim.
  - `cta_click` otomatis saat tombol dengan atribut `data-cta` diklik, ditambah `whatsapp_click` khusus tombol WhatsApp.
- **Aman untuk Vibe Coding:** Sudah ada file `CLAUDE.md` dan `AGENTS.md` yang mengunci folder `core/`, `admin/`, dan `storage/` agar AI hanya mengubah tampilan di `frontend/` dan `assets/`.

---

## 1. Cara Menjalankan di Laptop (Lokal)

Pastikan PHP 8.x sudah terpasang di laptop Anda, lalu buka Terminal di dalam folder project ini dan jalankan:

```bash
php -S localhost:8000 router.php
```

*(Bisa juga `php -S localhost:8000`, namun menambahkan `router.php` membuat `/sitemap.xml` dan `/robots.txt` ikut jalan di server lokal.)*

Lalu buka di browser:
- **Website Publik:** `http://localhost:8000`
- **Admin Panel:** `http://localhost:8000/admin`

### Login Admin Default
- **Username:** `admin`
- **Password:** `admin123`

> **Penting:** Segera ganti password di menu **Pengaturan → Ganti Password Admin** setelah website online di hosting (minimal 8 karakter). Selama masih memakai `admin123`, peringatan akan terus muncul di Admin Panel.
>
> Setelah 5 kali login gagal dalam 15 menit, login dari alamat IP tersebut dikunci sementara. Cukup tunggu sesuai menit yang tertulis di layar.

---

## 2. Struktur Folder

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

## 3. Cara Push ke GitHub & Jadikan Template Repository (Untuk Instruktur)

1. Buat repository baru (kosong) di GitHub, misalnya `starter-compro-vibe-coding`.
2. Di dalam folder `starter-compro`, jalankan:
   ```bash
   git init
   git add .
   git commit -m "Initial starter company profile"
   git branch -M main
   git remote add origin https://github.com/USERNAME_ANDA/starter-compro-vibe-coding.git
   git push -u origin main
   ```
   *(File `storage/*.sqlite` sudah otomatis diabaikan oleh `.gitignore`, jadi database lokal tidak akan ikut ter-push.)*
3. Di halaman repository GitHub, buka tab **Settings** → centang **Template repository**.
4. Peserta cukup klik tombol hijau **Use this template → Create a new repository** untuk punya salinan sendiri!

---

## 4. Cara Deploy ke cPanel Shared Hosting (Lewat Git Version Control)

1. Login ke **cPanel** hosting Anda.
2. Pastikan versi PHP hosting minimal **PHP 8.0 / 8.1 / 8.2 / 8.3** dan ekstensi **pdo_sqlite**, **dom**, **fileinfo**, dan **mbstring** aktif (di menu *Select PHP Version*).
3. Buka menu **Git™ Version Control** → klik **Create**.
4. Masukkan URL repository GitHub Anda, dan arahkan *Repository Path* ke folder domain (misalnya `public_html` atau folder subdomain Anda).
5. Klik **Create**. Setelah selesai, klik **Manage → Pull or Deploy → Update from Remote**.
6. Buka domain Anda di browser — database SQLite akan otomatis dibuat dan website langsung aktif!
7. Setiap kali selesai vibe coding di laptop, cukup `git add . && git commit -m "Update tampilan" && git push`, lalu klik **Update from Remote** di cPanel.

---

## 5. Daftar Event `dataLayer` untuk Praktik Google Tag Manager

| Event | Kapan Muncul | Parameter Bawaan |
|---|---|---|
| `page_context` | Saat halaman dimuat | `page_type` (`home`, `article_list`, `article_detail`, `contact`), `page_title`, (+ `article_category`, `article_slug`, `article_title` di detail artikel) |
| `whatsapp_click` | Saat tombol dengan `data-cta="whatsapp"` diklik | `cta_label`, `cta_location`, `link_url` |
| `cta_click` | Saat tombol apa pun dengan `data-cta="..."` diklik, termasuk WhatsApp (`cta_type: "whatsapp"`) | `cta_type`, `cta_label`, `cta_location`, `link_url` |
| `generate_lead` | Saat Form Kontak berhasil terkirim | `form_name: "contact_form"` |

Untuk memasang Google Tag Manager, cukup login ke `/admin` → **Pengaturan** → tempel kode GTM `<head>` di **Header Scripts** dan kode GTM `<noscript>` di **Body Scripts**, lalu klik **Simpan Pengaturan**.
