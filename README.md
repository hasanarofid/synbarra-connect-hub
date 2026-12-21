# Laravel Vue CMS Boilerplate

> **Synbarra Content Hub:** [Dokumentasi pengembangan per fase](docs/README.md) · [Audit repository](docs/phase-0-audit.md). Framework aktual Laravel 13; instruksi template di bawah merupakan referensi awal. Saat database sudah terisi, jangan jalankan `migrate:fresh --seed` karena menghapus data. Kredensial seed default tidak boleh dipakai untuk deployment.

CMS Boilerplate modular berkinerja tinggi yang dibangun menggunakan **Laravel 11**, **Vue 3 (Inertia.js)**, **Tailwind CSS**, dan **Spatie Permission**. Didesain khusus sebagai dasar proyek siap pakai (ready-to-deploy) untuk mempercepat pembuatan website perusahaan, portofolio, landing page, atau portal berita.

---

## 👨‍💻 Owner & Creator
Template CMS Boilerplate ini dimiliki dan dikembangkan oleh:
- **Username**: [@hasanarofid.site](https://hasanarofid.site)
- **Website Resmi**: [https://hasanarofid.site](https://hasanarofid.site)

---

## ⚡ Fitur Utama
- **Role & Permission Management**: Integrasi Spatie Permission (Default Role: admin, editor, client).
- **Dynamic Content & Sections**: Konten visual halaman (Hero, Features, Testimonials) dikontrol melalui skema JSON fleksibel secara langsung di UI.
- **Global Settings**: Konfigurasi nama situs, no WA, link Play Store, dan upload Logo dinamis yang dilengkapi auto-cache.
- **Post & Category Management**: Tulis artikel lengkap dengan generator slug otomatis, cover image upload, dan status publikasi (draft/published).
- **Premium UI Theme**: Panel admin bergaya gelap modern (dark mode native) menggunakan Tailwind CSS dan `@lucide/vue` icons.
- **Vite & Vue 3 Component**: Komponen reusable premium seperti `DataTable`, visual editor, dan `AdminLayout`.

---

## 🚀 Panduan Memulai Lokal

### 1. Migrasi database (tanpa reset)
```bash
php artisan migrate
php artisan db:seed --class=RoleAndPermissionSeeder
php artisan db:seed --class=MarketingWorkspaceSeeder
```

Seeder marketing hanya untuk bootstrap dua brand internal dan satu akun Instagram manual. Jangan jalankan rutin setelah brand dihapus atau slug diubah. Lihat [schema dan menu](docs/admin-menu-database.md) serta [persiapan API media sosial](docs/social-media-api-integration.md). Untuk instalasi baru setelah migration, assign `organization_id` saat provisioning user agar mendapat akses marketing.

Phase 1.2: [Content Studio & Media Library](docs/phase-1-2-content-studio.md). Jalankan migration dan seeder permission untuk mengaktifkan menu baru; cek batas upload PHP pada panduan tersebut.

### 2. Hubungkan Storage Link
```bash
php artisan storage:link
```

### 3. Kompilasi & Jalankan Dev Server
```bash
# Terminal 1: Compile Asset Frontend
npm run dev

# Terminal 2: Serve Backend Laravel
php artisan serve
```

### Akses internal

Registrasi publik dinonaktifkan. Akun yang sudah ada tetap berlaku; ubah password bawaan melalui profil. Seeder tidak membuat atau mereset akun lagi. Untuk database baru, provision akun admin melalui terminal lokal setelah menjalankan seeder role. Gunakan akun email yang dikuasai tim dan password acak kuat; atur password melalui reset setelah mail dikonfigurasi. Lihat [checkpoint Phase 1](docs/phase-1-internal-mvp.md) untuk pengujian lokal dan risiko sebelum deployment.
