# Phase 1 — Internal MVP

Tujuan: kelola konten Synbarra Technologies dan InvoiceRapi tanpa posting otomatis terlebih dahulu.

## Checkpoint

| Urutan | Scope | Acceptance |
| --- | --- | --- |
| 1.0A | Branding landing/login/dashboard, permission CMS, tutup registrasi publik, test baseline | Login, logout, role isolation, responsive shell, CMS tetap dapat dipakai |
| 1.0B | Triage dependency dan provisioning aman; organisasi internal, ownership user/brand, role approver/super admin | Advisory kritis ditangani; migration additive dan test scope MySQL |
| 1.1 | Brand CRUD, guideline/logo, akun sosial manual | Dua brand nyata, tidak mencampur guideline, status manual bukan OAuth |
| 1.2 | Content editor, varian publikasi, media library, KPI aktual | Draft dan media tersimpan, filter/pagination, file privat |
| 1.3 | AI generator dan kalender | Provider via server config, output per platform, reschedule/duplicate, error tidak menghilangkan draft |
| 1.4 | Manual publish dan pilot | Salin caption, unduh media, konfirmasi URL/waktu/user, dashboard dan activity aktual |

Skema dan role target: [audit bagian 4 dan 7](phase-0-audit.md). Aset brand asli masing-masing perlu disediakan. Timezone usulan Asia/Jakarta; database UTC. Tidak membuat tabel fitur masa depan sebelum dipakai.

## Testing lokal 1.0A

- Buka `http://127.0.0.1:8001/` dan `/login`; logo asli, tanpa angka marketing dummy, registrasi ditutup.
- Login dengan akun admin lokal yang sudah ada; dashboard dan menu CMS bisa dibuka. Uji collapse sidebar, viewport mobile, logout.
- Login sebagai editor: menu page/post tersedia, setting ditolak (403). Client atau user tanpa permission tidak dapat masuk admin.
- Uji edit page/post dan flash success; perubahan CMS tidak mengubah landing workspace.
- Ganti password akun default melalui profil. Jangan gunakan akun seed untuk deployment. Siapkan email nyata sebelum mewajibkan verifikasi.
- Jalankan `php artisan test` dengan SQLite testing (konfigurasi `phpunit.xml`) dan `npm run build`.

Checkpoint berikutnya hanya setelah feedback lokal. Jangan mengklaim MVP selesai dari shell saja.

## Hasil 1.0A — 20 Desember 2026

- Landing baru, logo PNG hasil optimasi dari aset pengguna, favicon, login, sidebar/topbar dan dashboard light workspace. Halaman editor CMS lama tetap dark agar fungsi existing tidak berubah. Preview halaman lama dipindahkan ke `/admin/cms-preview` dan tersedia lewat Pages & Sections.
- Akses admin menggunakan Gate dan permission Spatie existing, nested binding section scoped ke page, route action yang tidak tersedia dihapus, registrasi publik ditutup. Flash props ditambahkan. Dashboard tidak memberi statistik di luar permission.
- Seeder tidak membuat/reset password akun default. Akun MySQL existing tidak diubah. Untuk pengguna yang sudah login tanpa akses workspace, beranda mengarahkan ke profil.
- PHPUnit: 26 lulus, 74 assertion (SQLite memory). Vite production build sukses ke direktori sementara. HTTP lokal: `/` dan `/login` 200, `/register` 404, `/admin/dashboard` guest 302, dua aset logo 200. 8 migration existing tetap Ran; tidak ada migration baru.
- Belum dilakukan browser visual desktop/mobile dan login langsung menggunakan akun kerja; pengguna menguji lokal. Belum ada perbaikan seluruh dependency advisory, provisioning user aman, email verification enforcement, organization/brand, atau perbaikan lifecycle upload. Tunda deployment; lanjut 1.0B setelah feedback.

### Troubleshooting login lokal

Pesan `These credentials do not match our records.` terjadi sebelum pengecekan role. Pastikan user benar-benar tersimpan pada database aplikasi (`db_synbarra_content_hub`), password di-hash dan role `admin` diberikan melalui `assignRole('admin')`. `DatabaseSeeder` tidak lagi membuat akun default; gunakan provisioning terpisah dan jangan menyimpan password plaintext dalam source code. Jika user dapat login tetapi dashboard 403, periksa role/permission. `email_verified_at` tidak termasuk fillable model User; bila email sudah benar-benar diverifikasi, set secara eksplisit melalui `forceFill()` dan `save()`.

### Refinement UI/UX — tema terang dan gelap

- Login split layout desktop, form tunggal mobile, logo asli, tombol lihat/sembunyikan password. Panel admin menggunakan sidebar/topbar, card, tabel, form dan modal dengan warna konsisten; profil juga mengikuti tema.
- Token semantik `canvas`, `surface`, `subtle`, `line`, `ink`, `muted`, `accent`, `accent-soft`, `violet-ink`, `success`, `danger` didefinisikan di CSS dan Tailwind. Light menggunakan canvas `#F4F7F7`; dark `#141D2A`, surface `#1E2937`. Teal dan violet tetap aksen Synbarra. Banner dekoratif memakai gradient tetap; preview CMS legacy tidak diubah menjadi halaman admin.
- Toggle Terang/Gelap tersedia di login, topbar admin dan profil. Preferensi pertama mengikuti OS; pilihan eksplisit tersimpan di `localStorage` dengan key `synbarra-theme`, diterapkan sebelum render melalui Blade. Tidak memerlukan akun atau perubahan database; preferensi per browser/per origin.
- Validasi: 26 test PHPUnit lulus (74 assertions), production build berhasil. Chrome headless menguji login kedua tema, background computed style, persist setelah reload, password visibility, dan viewport 390px tanpa overflow horizontal. Dashboard/CMS belum diuji visual menggunakan sesi akun kerja.
- Checklist lokal: ubah tema dari login, login dan cek tema tetap; buka dashboard, Pages & Sections, Posts & Categories, Web Settings, profil serta modal pada kedua tema. Uji collapse sidebar dan mobile. Logout, refresh, pastikan pilihan tetap. Berikan feedback sebelum 1.0B.

## Checkpoint 1.1 — Marketing workspace & layout

- Sidebar dikelompokkan Workspace (Dashboard, Brands, Social Accounts), Website & CMS, Pengaturan. Menu mendatang dan schema: [admin-menu-database.md](admin-menu-database.md). Form editor artikel memakai full width dan grid isi/pengaturan pada desktop, stack mobile. Settings, page editor dan profil juga dirapikan. Reuse DataTable, Modal, InputLabel, TextInput dan `hub-field`.
- Migration `2026_12_21_000001_create_marketing_workspace` menambah organizations, brands, social_accounts dan ownership users. Backup MySQL sebelum migration dibuat di `/tmp/synbarra-db-before-marketing-9xUMcF` (akses file privat; jangan commit). Migration lokal berhasil, 9 Ran. Existing 1 user dan 2 artikel tetap ada. Seed 2 brand dan 1 akun Instagram manual. Tidak ada token atau login sosial yang disimpan.
- CRUD brands termasuk guideline dan upload logo privat, CRUD akun sosial enam platform dan filter brand. Validasi, permission admin, scope organization, FK restrict dan unique index. Dashboard menampilkan jumlah brand/akun aktual. [Panduan API](social-media-api-integration.md) untuk Phase 2.
- Test: 27 lulus, 104 assertions; build sukses. Uji visual lokal: tambah/edit brand, upload logo, tambah/edit/nonaktif/hapus akun, cek filter dan larangan hapus brand berisi akun; uji editor artikel full width, light/dark, mobile. Belum diuji visual dengan sesi admin kerja. Dependency hardening dan provisioning lanjutan tetap pending; belum siap deployment publik.

## Checkpoint 1.2 — Content Studio & Media Library

CRUD konten editorial, varian platform, Media Library privat dan dashboard count telah diterapkan. Schema additive, scope organization/brand, permission admin/editor, pagination dan validasi upload. Lihat [detail implementasi dan checklist](phase-1-2-content-studio.md). Migration MySQL sudah diterapkan; tidak ada seed konten contoh.

## Checkpoint 1.3 — AI Generator, Content Calendar & DB Credentials

- **Integrations (`Settings -> Integrations`)**: Penyimpanan credential terenkripsi per organisasi (`provider_credentials`) untuk Meta, Instagram, Threads, Google/YouTube, LinkedIn, TikTok, Google Gemini, dan OpenAI. Panduan lengkap ada di [api-credentials-setup.md](api-credentials-setup.md).
- **AI Content Generator (`/admin/ai-generator`)**: Membaca API key Gemini/OpenAI dari database terenkripsi (dengan fallback ke `config/services.php` / `.env`), menyuntikkan guideline brand, menghasilkan output terstruktur per platform, dan menyimpan sebagai draft tanpa menghilangkan input jika terjadi error API.
- **Content Calendar & Duplicate (`/admin/calendar` & `contents.duplicate`)**: Menambahkan `social_account_id`, `scheduled_at`, dan `publish_status` pada `content_publications` (migration `2026_12_21_000004`). Mendukung tampilan Bulan/List, penjadwalan varian belum terjadwal, reschedule, dan duplikasi konten.
- Validasi: 31 test PHPUnit lulus (264 assertions) dan Vite build sukses. Siap uji lokal sebelum lanjut Checkpoint 1.4 (Manual publish & pilot).