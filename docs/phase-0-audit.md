# Synbarra Content Hub — Phase 0

Audit 20 Desember 2026. Status: usulan, menunggu persetujuan Phase 1. Tidak ada perubahan kode aplikasi, dependensi, konfigurasi atau migration.

## 1. Baseline repository dan runtime

- Repository lokal sudah merupakan clone `hasanarofid/tempalte-hasanarofid`. HEAD `4f3cb0e955adb21bfa7e5c06612aeb3a17866ea5` sama dengan remote HEAD; tidak perlu clone ulang. Perubahan sebelumnya pada `package-lock.json` hanya nama proyek.
- Laravel 13.13.0 (README dan landing page masih menyebut Laravel 11), PHP 8.3.31, Composer 2.8.3, Inertia Laravel 2.0.24, Spatie Permission 8.0.0, Breeze 2.4, Sanctum 4, Ziggy 2.
- Vue 3.5.35, Inertia Vue 2.3.24, Vite 8.0.16, Node 22.21.1, npm 10.9.4, Tailwind CSS 3.4.19, Plus Jakarta Sans, `@lucide/vue` 1.17.0. Pinia, `lucide-vue-next` dan plugin Tailwind Vite 4 juga terpasang; bukan alasan mengganti stack. Audit penggunaan sebelum merapikan dependensi.
- MySQL `db_synbarra_content_hub` di localhost terhubung; 8 migration sudah selesai. Database memuat 3 user, 3 role, 2 post contoh, 1 page, 5 setting. Database-backed session, queue, cache. Storage default local; upload CMS menggunakan disk public. Belum ada `public/storage` link pada saat audit. Mail menggunakan log.
- Laravel `http://127.0.0.1:8001/` dan Vite port 5173 merespons HTTP 200. `public/hot` digunakan untuk HMR. Tidak menjalankan ulang server.

### Struktur existing

Semua path relatif di bawah ini mengacu ke `/home/hasanarofid/Documents/synbarra/synbarra-content-hub`.

| Lokasi | Fungsi |
| --- | --- |
| `routes/web.php`, `routes/auth.php` | Home, dashboard redirect, 40 route aplikasi, CMS resource, profil, login/logout/reset/registrasi/verifikasi |
| `bootstrap/app.php`, `app/Http/Middleware` | Web middleware, Inertia shared props, endpoint health `/up` |
| `app/Http/Controllers/Admin` | Dashboard, halaman/section, post/category, setting |
| `app/Http/Controllers/Auth`, `app/Http/Requests` | Auth Breeze dan validasi login/profil; controller CMS masih memakai inline validation |
| `app/Models` | User (HasRoles), Setting (key-value/cache), Page, Section, Post, Category |
| `database/migrations`, `database/seeders` | Skema Laravel + Spatie + CMS, seed akun dan konten contoh |
| `resources/js/Pages` | Vue page sesuai `Inertia::render()`, tidak ada Vue Router terpisah |
| `resources/js/Layouts` | AdminLayout (sidebar collapsible/mobile, topbar, profile, flash), AuthenticatedLayout, GuestLayout |
| `resources/js/Components` | DataTable (search lokal, slot cell, badge, edit/delete, empty state), Modal, Dropdown, NavLink, input, label, error, button, ApplicationLogo |
| `resources/css/app.css`, `tailwind.config.js`, `resources/views/app.blade.php` | Tailwind 3 via PostCSS, font Jakarta, Inertia/Vite root |
| `config/services.php`, `routes/console.php` | Config mail/Slack dan command contoh; belum ada AI, adapter sosial, scheduler marketing |
| `tests` | PHPUnit feature auth/profile dan example unit/homepage; belum ada test CMS/marketing |

Alur existing: request web/session/CSRF, route, controller, Eloquent/MySQL, Inertia props, Vue page/layout/component. Pertahankan modular monolith; tidak perlu REST API terpisah untuk UI, microservices, Redis atau frontend baru. Sanctum terpasang tetapi belum ada route API marketing.

### Fitur existing yang dipertahankan

- Auth session, hashing password, throttle login, reset/change password, profile, logout. Verifikasi email tersedia secara struktur, belum enforced dengan benar.
- Dashboard count user/page/post/setting dari DB dan lima post terbaru (bukan statistik marketing).
- Pengelolaan metadata page, editor JSON section hero/features/testimonials. Home membaca setting, page aktif dan post published. Route publik detail page/post belum ada.
- CRUD post/category, cover image, slug, draft/published, featured; dapat dimanfaatkan kelak untuk SEO editor, bukan sebagai tabel social content.
- Global setting nama/deskripsi/logo/WA/Play Store, helper cache. Pertahankan sebagai setting CMS legacy; jangan pakai setting global untuk brand guideline atau token.
- Layout dark premium, responsive sidebar, table, modal dan komponen Breeze. Search global di topbar dan indikator server masih presentasional; flash UI ada tetapi middleware tidak mengirim flash.

## 2. Gap analysis

| Modul | Existing / gap | Target |
| --- | --- | --- |
| A Dashboard | Count CMS aktual; tidak ada brand, jadwal, metrics atau lead | Phase 1 metrik operasional, jadwal, recent activity; Phase 3 performa, grafik, top content |
| B Brand | Setting hanya global | Phase 1 CRUD, logo, guideline, audience, pillars, tone, CTA, hashtag, arsip |
| C Social accounts | Belum ada | Phase 1 registrasi akun/manual status; Phase 2 OAuth, scope, expiry, refresh, reconnect/disconnect |
| D AI | Belum ada | Phase 1 generator caption/varian, title/hook/CTA/hashtags/image prompt/script/waktu saran, rewrite/shorten/expand/tone/alternatives, save draft. Provider backend configurable |
| E Media | Upload cover/logo saja | Phase 1 library privat PNG/JPG/WEBP/MP4/PDF, preview, searchable tags, metadata, brand, relasi/riwayat penggunaan; campaign filter setelah campaign tersedia |
| F Content | Artikel draft/published, tanpa brand/owner/workflow | Phase 1 social content dan editor per platform, status, owner, media, jadwal dan manual publish; Phase 2 approval penuh |
| G Calendar | Belum ada | Phase 1 list/month, lalu week/day, reschedule/duplicate, drag/drop dengan alternatif keyboard/form, filter |
| H Publisher | Tabel queue Laravel tersedia, tidak ada worker bisnis | Phase 1 workflow manual; Phase 2 queue, polling/confirmation, retry, logs, idempotency |
| I Analytics | Belum ada | Phase 3 metrics aktual, laporan brand/platform/campaign/periode/content |
| J SEO | Post/category/slug dan meta description page | Phase 3 keyword/search intent, artikel, heading, meta title/description, internal link, CTA, export; integrasi website setelah kontrak API disepakati |
| K Leads | Belum ada | Phase 3 lead pipeline, UTM/content attribution, campaign, nilai potensi, follow-up |
| Akses | Spatie role admin/editor/client, belum ditegakkan | Phase 1 super admin/admin/editor/approver; Phase 4 role tenant sesuai kebutuhan |

Dashboard tidak menampilkan angka marketing contoh. Hitungan lokal kosong = 0; metric tanpa data API = `—` / “Belum terhubung”, dengan sumber dan waktu sync. Jadwal tidak berarti published. Konten manual terbit diberi sumber konfirmasi user, bukan API.

## 3. Risiko existing & baseline test

| Prioritas | Temuan dan tindakan |
| --- | --- |
| P0 | Semua route `/admin` hanya `auth`; `RegisteredUserController` mengizinkan registrasi publik tanpa role. Tutup self-registration internal, provision user dengan aman, middleware `can` + policies untuk setiap operasi, uji 403 user tanpa akses. Jangan gunakan sidebar sebagai security boundary. |
| P0 | Ketiga user seed masih memakai password default (dikonfirmasi melalui hash check). Rotasi password, revoke session, hentikan seeder yang mereset password. `APP_DEBUG=true` dan root MySQL hanya untuk lokal; gunakan DB user least privilege, HTTPS, debug off saat staging/produksi. Rotasi password DB yang telah dibagikan. |
| P0 | `composer audit --locked`: 114 advisory pada 14 package termasuk 1 critical Laravel; npm audit production melaporkan 5 high. Composer sendiri memperingatkan versi outdated. Triage advisory dan update terarah dengan regression test sebelum deployment; jangan force-upgrade/downgrade framework atau menjalankan audit fix massal. |
| P1 | `User` tidak implements `MustVerifyEmail`; `/admin` juga tidak memakai `verified`. Aktifkan enforcement bila mail nyata sudah dikonfigurasi. |
| P1 | `PageController::updateSection` tidak memastikan section milik page. Scope binding dan authorize parent/child. `Route::resource` mengekspos method tidak tersedia (`pages.create/show`, `posts.show`); batasi route pada action yang ada. |
| P1 | Post/category delete cascade dapat menghapus artikel; upload update menghapus file lama sebelum DB berhasil; slug dinormalisasi setelah validasi uniqueness. Normalisasi sebelum validasi, transaksi/cleanup aman, restrict/archive jika masih digunakan. |
| P1 | Flash tidak di-share, Home membaca `Setting::image_url` yang belum didefinisikan, link storage belum ada, beberapa class Tailwind tidak standar (mis. `text-slate-450`). Benahi tanpa menduplikasi komponen. Jangan taruh media draft di public disk. |
| P2 | Landing “My Premium CMS” punya angka dummy pendapatan dan status cloud, link Play Store contoh. Hapus dari tampilan Content Hub, pertahankan CMS legacy di area terpisah. Global search/status server tidak boleh memberi kesan fitur berfungsi sebelum tersedia. |

Validasi aktual:
- `composer check-platform-reqs`: lulus.
- `php artisan migrate:status`: 8 Ran, tidak ada pending.
- `npm run build -- --outDir <direktori sementara>`: lulus, tidak mengganti asset server aktif.
- `php artisan test --compact --do-not-cache-result` dengan DB SQLite `:memory:`, session/cache array dan queue sync: 24 lulus, 1 gagal (61 assertion). `Tests\Feature\ExampleTest` tidak menggunakan `RefreshDatabase`, padahal HomeController membaca tabel settings. Perbaiki test setup, bukan mock query produksi. Belum ada bukti test CRUD admin atau browser end-to-end.

## 4. Arsitektur target dan struktur data usulan

Controller tipis + Form Request + Policy, Eloquent untuk query, `app/Services` ketika workflow memerlukan logika lintas model. Service AI terpisah dari publishing/analytics; Laravel HTTP client untuk API provider. Jobs + scheduler Laravel untuk async. Gunakan interface hanya saat ada lebih dari satu implementasi nyata. Jangan membuat file/service placeholder.

Satu organisasi internal, dua brand. Tambahkan organization boundary sejak awal: `organizations`, FK `users.organization_id` (backfill user internal yang sah), `brands.organization_id`. Semua resource baru harus scoped ke organisasi yang diambil dari session user, bukan parameter bebas. Scope FK anak melalui brand dan validasi hubungan lintas resource; query/route binding, background jobs, file download, export harus memakai scope yang sama. Saat SaaS terbukti diperlukan, pindahkan membership ke pivot dan role Spatie teams melalui migration baru (teams saat ini false). CMS legacy tetap terpisah/internal sampai diberi ownership tenant; tidak boleh diekspos ke tenant lain.

### Phase 1 — tabel inti

| Tabel | Kolom inti (selain id/timestamps) |
| --- | --- |
| `organizations` | name, slug unique, timezone (usulan Asia/Jakarta, konfirmasi) |
| `brands` | organization_id FK, name, slug, description, logo_path, website, colors JSON, tone_of_voice, target_audience, content_pillars JSON, default_hashtags JSON, default_cta, archived_at |
| `social_accounts` | brand_id FK, platform, account_name, handle, profile_url, external_account_id nullable, connection_status (manual/disconnected/connected/expired/error), last_checked_at; token OAuth baru pada Phase 2 |
| `contents` | brand_id FK, owner_id FK, title, topic, product, objective, pillar, language, tone, status editorial, hook, caption, hashtags JSON, cta, image_prompt, video_script, recommended_at nullable |
| `content_publications` | content_id FK, social_account_id FK, platform, variant_caption, variant_hashtags JSON, variant_cta, scheduled_at, published_at, status, mode manual/api, published_url, confirmed_by, external_post_id nullable |
| `media_assets` | brand_id FK, uploaded_by FK, disk, path, original_name, mime_type, size_bytes, dimensions/duration nullable, tags JSON, archived_at |
| `content_media` | content_id FK, media_asset_id FK, sort_order, unique pair; media harus milik brand yang sama. Variant media override jika kebutuhan nyata muncul. |
| `activities` | organization_id FK, brand_id nullable, actor_id nullable, action, subject_type/id, metadata JSON yang sudah disanitasi |

Brand seed hanya fakta yang diberikan: Synbarra Technologies (software house/custom dev, website `synbarra.com`, Instagram `@synbarra.tech`, target UMKM/corporate/startup/business owner) dan InvoiceRapi (`invoicerapi.synbarra.com`, invoice digital/DP/termin/piutang, target WO/EO/kontraktor/agency/freelancer/konsultan/vendor/UMKM). Website resmi menegaskan positioning tersebut. Guideline/tone/pillars/CTA yang belum ditetapkan merupakan usulan yang harus bisa diedit. Jangan gunakan logo Content Hub sebagai logo kedua brand; gunakan aset masing-masing ketika tersedia. Tidak seed akun OAuth “connected”.

### Phase 2 dan 3 — tambah saat dikerjakan

| Tabel / perluasan | Kolom inti |
| --- | --- |
| OAuth pada `social_accounts` (2) | encrypted access_token/refresh_token, expires_at, granted_scopes JSON, last_error, external_account_id |
| `content_approvals` (2) | content_id, reviewer_id, revision, decision, notes, reviewed_at; perubahan isi setelah approval membatalkan approval |
| `publishing_attempts` (2) | publication_id, attempt_number, idempotency_key (key stabil di publication, unique attempt per nomor), provider_operation_id, request_id, status, HTTP status, error_code, sanitized_response, started/finished_at |
| `campaigns` (3) | brand_id, name, objective, starts/ends_at, status; nullable campaign_id pada content/media/lead |
| `analytics_snapshots` (3) | publication_id, metric_date, fetched_at, impressions/reach/likes/comments/shares/saves/video_views/clicks nullable, provider/metric definitions, source payload terbatas; unique publication/date sesuai grain API |
| `seo_keywords` (3) | brand_id, keyword, search_intent, notes |
| `posts` existing (3) | Perluas secara additive: brand_id (backfill legacy), keyword_id, owner_id, meta_title/description, search_intent, internal_links JSON, CTA, destination, status/published_at/url. Pertahankan category/slug/content; review unique slug per brand sebelum perubahan. |
| `leads` (3) | brand_id, campaign_id nullable, publication_id nullable, name, company, email, whatsapp, source, landing_page, utm_source/medium/campaign/content, status, potential_value decimal, currency, notes, owner_id |

Index minimum: unique `(organization_id, slug)` brand; unique `(brand_id, platform, external_account_id)` bila ID provider tersedia, cegah koneksi akun yang sama lintas brand tanpa keputusan eksplisit; `(brand_id, status, created_at)` content; `(status, scheduled_at)` publications; unique `(social_account_id, external_post_id)`; `(organization_id, created_at)` activity; `(brand_id, status, created_at)` lead. FK restrict/archive untuk data bersejarah, cascade hanya pivot/anak aman. Semua waktu simpan UTC. Status editorial: Idea, Draft, Review, Approved, Archived; status per publication: Draft, Scheduled, Publishing, Published, Failed. UI menampilkan status gabungan sesuai target, tidak menganggap satu akun sukses = semua sukses. Approval formal Phase 2; Phase 1 manual konfirmasi oleh user berizin. Ambiguous publish tetap Publishing (needs reconciliation flag), bukan retry otomatis.

## 5. API feasibility — dokumentasi resmi diperiksa saat audit

Belum ada credential/provider developer app, tipe akun, permission nyata atau quota project yang diverifikasi. Semua integrasi perlu proof-of-concept dengan akun yang diizinkan dan HTTPS callback. Jangan menyimpan token di Inertia props atau log. OAuth state sekali pakai, PKCE jika tersedia, scope minimum, token terenkripsi, refresh/revoke, webhook signature dan event deduplication.

| Platform | Syarat dan batas | Rencana |
| --- | --- | --- |
| Instagram | Professional business/creator; Instagram Login `instagram_business_basic`, `instagram_business_content_publish` atau Facebook Login dengan scope `instagram_basic`, `instagram_content_publish`, `pages_read_engagement` dan Page terkait. Standard/Advanced Access menurut kepemilikan. Media container, URL publik, single image/video/reels/carousel, poll status. | Mulai single JPEG, kemudian video/carousel. Query `content_publishing_limit` untuk quota aktual (referensi endpoint memberi contoh/config 50 per 24 jam; jangan hardcode). |
| Facebook Page | Page access token, user dengan task Page yang tepat, `pages_manage_posts`, `pages_read_engagement`; scope engagement/video sesuai endpoint. Feed text/link, foto/video lewat endpoint media. Native scheduling feed 10 menit–30 hari. | Pakai scheduler sendiri untuk konsistensi, publish saat due. Rate limit Meta mengikuti token/BUC, pantau `X-App-Usage`, `X-Business-Use-Case-Usage`. |
| Threads | Akun Threads, `threads_basic`, `threads_content_publish`; tanpa Advanced Access hanya tester. Text 500 karakter, JPEG/PNG max 8 MB, MOV/MP4 max 1 GB dan 5 menit menurut spesifikasi; container dan publish. | Mulai text/image. Exact publishing quota belum terkonfirmasi dari referensi yang tersedia; cek ulang sebelum implementasi, tangani throttling. |
| LinkedIn Company | Community Management API Developer tier melalui review, upgrade Standard sesuai kebutuhan. `w_organization_social`, `r_organization_social` untuk retrieval, role Page yang sesuai. REST Posts API dengan header `Linkedin-Version` dan `X-Restli-Protocol-Version: 2.0.0`; image/video/document perlu upload asset URN terlebih dahulu. Organic multi-image didukung, carousel sponsored berbeda. | Mulai text/image. Quota harian app/member berbeda per endpoint, tersedia di Developer Portal, reset UTC; tangani 429. |
| TikTok | Direct Post `video.publish`, app audit, explicit consent, creator_info, privacy pilihan user, MP4 sesuai durasi akun/domain media verified; unaudited private-only, 5 user/24h, cap creator sekitar 15 post/hari. Guidelines secara eksplisit melarang tool internal untuk akun sendiri/tim. | **Manual-only untuk internal MVP dan Phase 2.** Evaluasi Direct Post SaaS jika use case memenuhi syarat. Draft upload juga perlu izin dan review compliance; jangan diasumsikan lolos. |
| YouTube | Google Cloud project + Data API v3, OAuth `youtube.upload`, media upload/resumable, channel user, privacy/metadata. Dokumentasi quota terbaru menyebut 100 `videos.insert` per hari dengan bucket tersendiri, 100 search dan 10.000 unit untuk endpoint lain; audit untuk quota tambahan. Panduan quota audit terbaru menyebut public/unlisted dalam quota default tidak memerlukan audit, tetap verifikasi project/consent/policies. | Upload MP4, simpan video ID, konfirmasi processing/privacy/published status. Bukan text/image Community post. |

Sumber resmi (cek kembali versi, media limits, token lifecycle dan scope saat implementasi setiap platform):

- [Instagram publishing](https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/content-publishing/), [publishing limit](https://developers.facebook.com/docs/instagram-platform/instagram-graph-api/reference/ig-user/content_publishing_limit/), [Facebook Pages](https://developers.facebook.com/docs/pages-api/posts/), [Meta rate limit](https://developers.facebook.com/docs/graph-api/overview/rate-limiting/), [Threads](https://developers.facebook.com/docs/threads/posts/).
- [LinkedIn product/access review](https://developer.linkedin.com/product-catalog/marketing/community-management-api), [Posts API](https://learn.microsoft.com/en-us/linkedin/marketing/community-management/shares/posts-api), [rate limit](https://learn.microsoft.com/en-us/linkedin/shared/api-guide/concepts/rate-limits).
- [TikTok Direct Post](https://developers.tiktok.com/doc/content-posting-api-get-started), [Content Sharing Guidelines](https://developers.tiktok.com/doc/content-sharing-guidelines).
- [YouTube upload](https://developers.google.com/youtube/v3/docs/videos/insert), [quota](https://developers.google.com/youtube/v3/determine_quota_cost), [compliance](https://developers.google.com/youtube/v3/guides/quota_and_compliance_audits).

Publishing: scheduler claim publication due secara atomik, dispatch setelah commit, DB unique key + worker lock, simpan provider container/operation ID sebelum publish lanjutan. Retry terbatas exponential backoff + jitter untuk error yang pasti aman, hormati `Retry-After`; auth/permanent error minta reconnect/fix. Timeout setelah request dikirim wajib reconcile dahulu; tidak menjanjikan exactly-once jika provider tidak menyediakan idempotency. Simpan external ID dan bukti sukses. Manual fallback: copy caption, download asset, buka platform resmi, catat URL/tanggal/user konfirmasi. Tidak ada browser automation.

AI: pilih satu provider setelah biaya/akses diketahui; config `services.php` + env server, schema output terstruktur, validasi panjang/format per platform, per-brand context, edit/approval manusia. Waktu publikasi adalah rekomendasi tanpa klaim optimal jika belum ada analytics. Jangan kirim data lead/credential ke model. Analytics: metric yang tidak disediakan tetap null, tidak menjumlah snapshot cumulative lintas hari, definisi engagement rate dan denominator ditampilkan; atribusi lead melalui UTM dan form website, bukan klaim otomatis.

## 6. UI/UX Synbarra — proposal Phase 1

Logo sumber: `/home/hasanarofid/Downloads/SYNBARRA Content Hub Logo.png` (PNG RGBA, 2172 × 724). Wordmark navy gelap, icon gradient teal-biru-purple. Gunakan wordmark asli pada surface terang (login/landing); icon dengan label putih pada sidebar gelap, varian icon/favicon dari aset asli tanpa distorsi. Jangan gunakan gambar logo produk ini untuk mencampur branding Synbarra Technologies/InvoiceRapi.

Design token usulan (bukan warna resmi yang sudah disahkan): navy `#0B1020`, dark surface `#111827`, white `#FFFFFF`, light canvas `#F8FAFC`, teal `#0D9488`, purple `#7C3AED`, dark text `#0F172A`, muted `#64748B`. Pertahankan Jakarta Sans, Lucide, radius 12–16px, grid konsisten, dark sidebar dan workspace terang untuk keterbacaan editor/tabel. Tidak menambah dark/light toggle pada MVP; kontras, focus, keyboard navigation, aria-label pada icon button dan mobile responsive wajib.

- Landing `/`: branding asli Content Hub, teks “Kelola konten, jadwal, dan promosi dalam satu workspace”, CTA Masuk, ringkas fungsi yang tersedia. Hapus mock revenue/app store dan registrasi publik, bukan mengganti CMS legacy secara destruktif.
- Sidebar: Overview; Brands; Social Accounts; Content Studio (Content, AI Generator, Media Library); Calendar; Settings; CMS legacy sebagai grup tersendiri berizin. Analytics/SEO/Leads/Publishing Logs muncul saat tersedia, bukan dead link.
- Topbar: pemilih brand (Semua brand untuk overview), breadcrumb, profil. Brand wajib dipilih untuk operasi create/generate; warna brand hanya aksen lokal.
- Dashboard: header ringkas + CTA Buat Konten; KPI brand/accounts/content/scheduled/published/failed; area kalender terdekat dan aktivitas; impressions/engagement/clicks/leads tampil sebagai unavailable sampai data tersedia. Grafik performa dan platform/top content dari data nyata pada Phase 3.
- Editor: dua kolom form/preview platform, mobile stacked; content status badge, draft save, validation inline, loading/empty/error/retry. Kalender list dengan form reschedule sebagai alternatif drag/drop.
- Reuse `AdminLayout`, `GuestLayout`, `DataTable`, `Modal`, input/error/button. Tambah reusable card/status badge hanya setelah dibutuhkan lebih dari satu tampilan. Gunakan Inertia flash + loading form, pagination backend saat jumlah data meningkat.

## 7. Roadmap implementasi dan acceptance gate

| Tahap | Urutan kerja dan hasil |
| --- | --- |
| 1.0 Foundation | Triage dependency, fix test baseline, amankan auth/role/seed, scope CMS, migration organisasi/brand, logo dan shell UI. Gate: tidak ada akses admin tanpa permission; build/test lulus; data legacy aman. |
| 1.1 Brand & social registry | CRUD brand, logo/guideline, dua brand nyata, daftar akun manual dengan status jujur. Gate: tidak bisa akses resource brand/organisasi di luar izin. |
| 1.2 Content & media | Editor, asset library, varian platform, status, dashboard count nyata, filters. Gate: upload validation, relasi/cleanup aman, draft tersimpan. |
| 1.3 AI & calendar | Satu provider configurable, generasi/rewrite dan editor, calendar views/reschedule/duplicate. Gate: output relevan per brand/platform, error provider tidak menghilangkan draft. |
| 1.4 Manual publishing pilot | Download/copy, pencatatan URL/konfirmasi, aktivitas, real dashboard. Gate: tim mampu merencanakan, membuat, menjadwalkan dan menerbitkan konten kedua brand. Review waktu produksi dan konsistensi jadwal. |
| 2 Automation | Approval workflow, OAuth feasibility Meta terlebih dahulu (Instagram/Facebook, lalu Threads), queue/scheduler/retry/logs, LinkedIn/YouTube jika disetujui. TikTok manual. Gate: test token kedaluwarsa, 429, timeout, concurrent jobs, publish nyata dan bukti platform. |
| 3 Intelligence | Analytics sync, campaign, SEO keyword/article/export, UTM/lead pipeline. Gate: metric dan atribusi dapat ditelusuri sumbernya; evaluasi traffic/leads/won. |
| 4 SaaS | Berdasarkan penggunaan internal: membership tenant, organization roles, onboarding, quota, plans/billing dan SaaS admin. Gate: test isolation lintas tenant termasuk job/storage, lifecycle subscription. |

Role internal: Super Admin seluruh organisasi internal/user/setting; Admin brand/account/campaign/schedule, publish sesuai permission; Content Editor buat/edit draft dan submit review, tanpa approve/publish; Approver review/approve/reject, tanpa mengubah credential. Definisikan permission aksi, bukan hanya label role, dan jangan izinkan perubahan konten approved tanpa review ulang. Role client legacy tidak otomatis masuk workspace.

Setiap task: migration additive dan rollback aman, test PHPUnit (SQLite terisolasi + cek MySQL test database untuk FK/index/locking), frontend production build, smoke/browser desktop/mobile, permission/validation/empty/error states, update README. Jangan gunakan `migrate:fresh` pada database kerja. Sebelum automation, siapkan HTTPS host, object storage/URL temporer yang bisa di-fetch provider, cron scheduler, supervised queue worker, backup DB/media/secret, privacy policy dan prosedur data deletion.

Keputusan sebelum implementasi: setujui Phase 1.0 sebagai scope pertama; konfirmasi desain dark sidebar/light workspace, timezone internal dan provisioning admin. Sebelum AI pilih provider/model sesuai budget; sebelum OAuth verifikasi account ownership dan developer app; sebelum website publishing sepakati API dengan kedua website. Tidak ada perubahan schema atau integrasi sebelum tahap terkait disetujui.