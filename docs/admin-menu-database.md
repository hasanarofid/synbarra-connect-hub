# Admin navigation & database roadmap

Implementasi bertahap; menu aktif harus memiliki halaman dan aksi yang berfungsi, bukan link placeholder. Semua form memakai token tema `canvas/surface/line/ink/muted/accent` dan `hub-field`; main workspace full width, grid adaptif, tabel scroll lokal, modal untuk form pendek, editor penuh untuk form panjang. Tidak menambah chart dummy.

| Grup / menu | Operasi | Data utama | Checkpoint |
| --- | --- | --- | --- |
| Workspace / Dashboard | Read agregat & shortcut | brands, social_accounts; publication/analytics kemudian | 1.1 |
| Workspace / Brands | Create, list/search, edit guideline/logo, delete jika tidak memiliki akun | brands | 1.1 |
| Workspace / Social Accounts | CRUD, filter brand, aktif/nonaktif, URL profil | social_accounts | 1.1 |
| Content Studio / All Content | CRUD ide/draft, preview, varian platform, archive, duplicate | contents, content_publications | 1.2 |
| Content Studio / Media Library | Upload/list/search/edit tags/delete bila tidak dipakai | media_assets, content_media | 1.2 |
| Content Studio / AI Generator | Generate/rewrite, save draft; bukan CRUD provider token | contents, AI service backend | 1.3 |
| Content Studio / Calendar | List/month/week/day, schedule/reschedule/duplicate | content_publications | 1.3–1.4 |
| Publishing / Manual publishing | Konfirmasi URL/waktu/user, riwayat | content_publications, activities | 1.4 |
| Publishing / Approvals | Submit, review, approve/reject, revision | content_approvals | 2 |
| Publishing / Queue & Logs | Read, cancel bila aman, retry/reconcile; log tidak diedit bebas | publishing_attempts, jobs, failed_jobs | 2 |
| Marketing / Analytics | Read/filter/export data provider | analytics_snapshots | 3 |
| Marketing / Campaigns | CRUD/arsip campaign | campaigns | 3 |
| Website & CMS / Pages & Sections | CRUD existing dan edit section | pages, sections | Existing |
| Website & CMS / Posts & Categories | CRUD existing; SEO keyword/metadata/export kemudian | posts, categories, seo_keywords | Existing / 3 |
| Marketing / Leads | CRUD, pipeline dan follow-up | leads | 3 |
| Pengaturan / Web Settings | Read/update CMS legacy | settings | Existing |
| Pengaturan / Users | Provision, edit role, deactivate; bukan self-registration | users, roles, permissions | 1.0B lanjutan |
| Pengaturan / Integrations | Connect/reconnect/disconnect; bukan edit token plaintext | social_accounts OAuth fields | 2 |

## Schema diterapkan pada checkpoint 1.1

`organizations` (id, name, slug unique, timezone, timestamps), `users.organization_id` nullable FK; `brands` (organization_id FK, name, slug, description, website, logo_path, colors JSON, tone_of_voice, target_audience, content_pillars JSON, default_hashtags JSON, default_cta), `social_accounts` (brand_id FK, platform, account_name, handle, profile_url, is_active). Unique `(organization_id, slug)` dan `(brand_id, platform, handle)`. FK restrict mencegah orphan dan menghapus brand berisi akun. Logo privat, akses melalui controller scoped; file lama baru dihapus setelah update DB berhasil.

Organization migration backfill user existing ke Synbarra karena instalasi ini single organization. User baru wajib assignment eksplisit untuk marketing. Permission `manage brands` dan `manage social accounts` hanya admin saat ini; semua query marketing scoped ke organization_id user. CMS legacy masih global internal, bukan tenant-safe. Jangan buka SaaS sampai seluruh resource termasuk CMS, role dan job scoped. Handle manual belum membuktikan ownership platform; external ID, scopes, expiry dan encrypted tokens baru ditambah saat OAuth nyata.

Seed idempotent `MarketingWorkspaceSeeder` memasukkan Synbarra Technologies, InvoiceRapi dan Instagram @synbarra.tech dari brief. Logo/tone/pillars/warna/CTA yang belum disetujui tidak direkayasa. Jangan menjalankan seed ini otomatis setelah user menghapus atau mengganti slug brand; seed untuk bootstrap saja.

## Schema tahap berikutnya

- `contents`: brand_id, owner_id, title, objective, pillar, language, editorial status, hook, caption, hashtags JSON, cta, image_prompt, video_script; index brand/status/date.
- `content_publications`: content_id, social_account_id, variant caption/CTA/hashtags, status, scheduled_at/published_at UTC, mode manual/API, URL, confirmed_by; index status/scheduled_at; unique account/external ID setelah integrasi.
- `media_assets` private disk/path/mime/size/metadata/tags; `content_media` pivot unique content/asset. FK restrict penggunaan aset.
- `content_approvals`, `publishing_attempts`, `activities`: approval revision, operation ID, idempotency key, outcome/response sanitized, actor and timestamps.
- `campaigns`, `analytics_snapshots`, `seo_keywords`, `leads`: detail dan index pada [audit](phase-0-audit.md). Metrics nullable jika API tidak menyediakan; tidak menjumlahkan cumulative snapshot.

Migration additive per checkpoint, test SQLite dan MySQL untuk constraint/index. Jangan membuat tabel fase mendatang sebelum modul digunakan. Dependency advisory, provisioning dan hardening tersisa tetap penghalang deployment publik.