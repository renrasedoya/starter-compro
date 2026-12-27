# Panduan AI untuk Starter Website Company Profile (Vibe Coding)

Project ini adalah **starter template Company Profile berbasis Native PHP + SQLite** tanpa build step (`npm`/`composer`), dibuat khusus untuk pemilik bisnis dan peserta pemula. Tugas kamu sebagai AI adalah membantu peserta mengubah tampilan dan isi website dengan aman, cepat, dan rapi tanpa merusak backend, SEO, atau pelacakan GTM.

---

## 1. Area Aman (BOLEH Diubah Bebas)
Saat peserta meminta perubahan tampilan, warna, font, layout, copywriting, atau section baru di halaman publik, **kerjakan HANYA di folder berikut**:
- `frontend/` (seluruh halaman publik: `home.php`, `articles.php`, `article-detail.php`, `contact.php`, `404.php`, dan `frontend/partials/`)
- `assets/css/` (styling, variabel warna `:root`, tipografi, layout responsif)
- `assets/js/` (interaksi ringan frontend seperti menu mobile atau animasi sederhana)
- `assets/images/` (gambar statis tambahan untuk frontend)

---

## 2. Area Terkunci (JANGAN Diubah Kecuali Diminta Secara Eksplisit)
**Dilarang keras** mengubah, memindahkan, atau menghapus file di area berikut saat peserta hanya meminta ubah desain/isi frontend:
- `core/` (koneksi PDO SQLite, inisialisasi & seed DB, auth, CSRF, upload gambar, helper SEO/JSON-LD/canonical/dataLayer, script hooks, contact handler, sitemap/robots)
- `admin/` (halaman login, dashboard, manajemen artikel + kotak SEO ala Yoast, kategori, inbox form kontak, pengguna/ganti password, pengaturan situs/script)
- `storage/` (database `database.sqlite` dan proteksi `.htaccess`)
- `uploads/` (folder file upload admin & `.htaccess`)
- `index.php`, `router.php`, `.htaccess` (routing URL bersih, sitemap.xml, robots.txt)

Jika permintaan peserta terpaksa menyentuh `core/` atau `admin/`, **konfirmasi dulu dengan bahasa awam yang singkat** sebelum mengubahnya.

**Fitur yang sengaja tidak ada.** Jangan menambahkan atau menawarkan fitur berikut:
- Lupa password / reset password lewat email
- Tombol backup atau restore database
- Tambah user, multi-user, atau pengaturan role (menu **Pengguna** memang hanya untuk melihat info akun dan ganti password)

---

## 3. Elemen Wajib yang TIDAK BOLEH Dihapus Saat Vibe Coding Frontend
Saat merombak tampilan di `frontend/`, **wajib pertahankan** semua hook, atribut pelacakan, dan alur form berikut agar Admin Panel, SEO, dan Google Tag Manager tetap bekerja 100%:

1. **Hook Header, Body, dan Footer (dari Settings Admin + SEO + dataLayer):**
   - Di dalam `<head>`: tetap panggil `<?php render_head_hooks($seo); ?>` (menampilkan `<title>`, meta description, `rel="canonical"`, Open Graph, JSON-LD `Organization`/`Article`, core `window.dataLayer`, dan Header Scripts dari Admin Settings).
   - Di dalam `<head>`: tetap pertahankan **Favicon**, yaitu blok `<link rel="icon">` yang membaca `$settings['site_favicon']` di `frontend/partials/header.php`.
   - **Default OG Image** (gambar saat link dibagikan) sudah otomatis lewat `render_head_hooks($seo)`. Jangan menulis tag `og:image` manual di frontend.
   - Tepat setelah `<body>`: tetap panggil `<?php render_body_hooks(); ?>` (untuk Body Scripts seperti GTM `<noscript>`).
   - Tepat sebelum `</body>`: tetap panggil `<?php render_footer_hooks(); ?>` (untuk pelacakan klik `data-cta` dan Footer Scripts dari Admin Settings).
2. **Atribut Pelacakan Klik CTA & WhatsApp (`data-cta`):**
   - Setiap tombol/link WhatsApp boleh diubah teks dan gayanya, tetapi **wajib pertahankan** atribut:
     `data-cta="whatsapp" data-cta-label="..." data-cta-location="..."`
   - Semua tombol CTA lain juga wajib punya `data-cta="..." data-cta-label="..." data-cta-location="..."`, termasuk tombol baru yang kamu tambahkan.
3. **Form Kontak (`frontend/partials/contact-form.php`):**
   - Boleh ubah tampilan/layout form, tetapi **jangan ubah**:
     - `method="POST"` dan `action="<?= e(url_path('/kontak')) ?>"`
     - `<?= csrf_field() ?>`
     - `<input type="hidden" name="form_action" value="contact_submit">`
     - `<input type="hidden" name="redirect_to" value="...">`
     - Honeypot `name="website_url"`
     - Nama field input: `name="name"`, `name="contact"`, `name="message"`
4. **Data Dinamis dari Admin Panel:**
   - Tetap tampilkan Logo, Nama Perusahaan, Nomor WhatsApp, Email, dan Alamat dari variabel `$settings` (jangan hardcode mati jika settings tersedia).
   - Tetap tampilkan daftar **Artikel** dan **Kategori** dinamis dari database SQLite.
5. **Menu Mobile (`assets/js/main.js`):**
   - Tetap muat `assets/js/main.js` di `frontend/partials/footer.php`, serta pertahankan atribut `data-nav-toggle` pada tombol menu dan `data-nav-menu` pada daftar menu. Tanpa itu, menu di HP tidak bisa dibuka.
   - File ini juga menampilkan hasil kirim form di layar HP dan mencegah pesan terkirim dua kali, jadi jangan hapus kedua bagian itu.

---

## 4. Aturan Keamanan Wajib
Berlaku untuk semua kode PHP yang kamu tulis atau ubah:
- **Escaping:** semua data dinamis yang ditampilkan di HTML wajib lewat `e()`. Isi artikel wajib lewat `render_article_content()`.
- **Database:** query yang memakai input wajib memakai prepared statement (`db()->prepare(...)` lalu `execute([...])`). Jangan menyambung input langsung ke teks SQL.
- **Form:** setiap form `POST` wajib memuat `<?= csrf_field() ?>` dan diperiksa dengan `verify_csrf()`.
- **Git:** jangan pernah commit `storage/*.sqlite*`, `.env`, atau isi `uploads/`. Jangan menghapus aturannya dari `.gitignore`.

---

## 5. Gaya Desain & Komunikasi
- Gunakan **bahasa Indonesia yang sederhana dan ramah pemula** saat menjelaskan perubahan (hindari jargon teknis; fokus ke apa yang berubah di layar).
- Utamakan tampilan **modern, bersih, responsif di HP**, kontras teks mudah dibaca, dan tidak membutuhkan proses kompilasi (`npm`/`composer`).
- Jangan pasang framework/library berat yang memperlambat halaman atau membutuhkan build tool.
