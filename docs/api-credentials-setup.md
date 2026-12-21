# Panduan API & credential Synbarra Content Hub

## 1. Tempat menyimpan credential

Menu `Pengaturan > Integrations` (`/admin/integrations`) menyediakan input credential aplikasi per organisasi. Admin saja (`manage integrations`). Pilih provider, paste ID/secret atau API key/model, simpan. Status **Tersimpan · belum diverifikasi** berarti konfigurasi tersedia, bukan API berhasil diuji atau akun connected. Form edit tidak pernah menampilkan secret lama; kosongkan untuk mempertahankannya. Ganti secret ketika mengganti client ID. Hapus konfigurasi lokal tidak mencabut izin pada provider.

`provider_credentials`: organization_id, provider unique per organization, client_id, client_secret encrypted, api_key encrypted, model, timestamps. Laravel encrypted cast menggunakan `APP_KEY` dari `.env`. Tidak perlu key baru per record. Jangan menjalankan `php artisan key:generate` pada instalasi yang sudah berisi encrypted credential; backup APP_KEY secara terpisah dan aman. Jangan commit `.env`, dump database atau OAuth JSON ke Git. Tidak ada credential seed.

Credential aplikasi berbeda dengan credential akun. OAuth token akan disimpan terpisah, terkait `social_accounts` dan provider app yang dipakai, dengan scopes dan expiry. AI service membaca credential organisasi dari backend; tidak mengirim API key ke Vue. Saat ini belum ada adapter/panggilan provider, generator AI atau OAuth callback. Jangan memasukkan production secret sebelum dependency hardening dan HTTPS siap. Gunakan test credential berhak akses minimum; rotasi/revoke bila bocor.

## 2. Apa yang bisa otomatis?

| Credential | Fungsi | Setelah paste |
| --- | --- | --- |
| App ID / Client ID | Identitas developer app | Disimpan untuk OAuth |
| App Secret / Client Secret | Autentikasi backend saat code exchange | Disimpan terenkripsi |
| Access / refresh token | Izin bertindak sebagai akun tertentu | Baru diperoleh setelah OAuth consent; refresh sesuai provider |
| AI API key | Autentikasi request generasi konten | Dapat digunakan generator setelah service ada, model dan quota valid |
| Google API key umum | Public data & quota proyek | Tidak dapat upload YouTube atau membaca data privat |

Alur target: paste credential di Integrations, simpan, setelah adapter tersedia klik Connect di Social Accounts, login/consent di website resmi, callback menukar code untuk token, ambil identitas akun, verifikasi brand mapping, simpan token. Tidak ada browser automation. AI: pilih brand/platform/topic, klik Generate, backend menggunakan key/model, validasi hasil, pengguna edit lalu simpan draft. Generate bukan publish.

## 3. Persiapan bersama

1. Siapkan email bisnis, nama produk Synbarra Content Hub, logo, organisasi/legal address bila diminta, website perusahaan dan privacy policy.
2. Siapkan domain staging HTTPS yang dikendalikan tim. OAuth redirect harus sama persis dengan yang didaftarkan; jangan memakai callback random/URL query tenant. Rencana path `/integrations/oauth/{provider}/callback` **belum tersedia**. Daftarkan setelah adapter dan URL staging benar-benar tersedia. Localhost HTTP hanya untuk provider yang mengizinkannya.
3. Siapkan privacy policy, terms, data deletion/revocation instructions dan demo video alur aplikasi jika app review meminta. Media publikasi membutuhkan URL yang dapat diakses provider atau upload resmi; jangan membuka seluruh library privat.
4. Gunakan developer app milik organisasi, MFA, role tester, least scopes. Mulai dari akun yang memang dikelola tim. Bedakan staging dan production credentials.
5. Periksa quota, billing, rate limit, format media dan permission review sebelum aktifkan publishing. Cek kembali dokumentasi resmi karena UI portal dan scope dapat berubah.

## 4. Meta / Facebook Page

Portal: https://developers.facebook.com/apps/

1. Login akun Facebook yang mempunyai akses Page. Registrasi sebagai developer bila belum.
2. Klik Create App, isi nama dan email kontak. Pilih use case **Manage everything on your Page** atau use case bisnis yang sesuai. Pilih business portfolio Synbarra; lakukan business verification jika diminta.
3. Buka App Dashboard, App settings / Basic. Salin App ID dan App Secret. Masukkan ke kartu **Meta / Facebook Page** di Integrations.
4. Konfigurasi Facebook Login for Business sesuai use case, redirect URL HTTPS ketika tersedia. Tambahkan app roles/tester dan Page yang dimiliki.
5. Untuk daftar Page dan posting, periksa `pages_show_list`, `pages_manage_posts`, `pages_read_engagement` serta task Page yang relevan. Engagement/video mendapat scope tambahan hanya jika dibutuhkan. Insights memerlukan permission yang disetujui.
6. Uji development mode pada akun berizin. Untuk akun di luar role app, selesaikan App Review/Advanced Access dan business verification sesuai persyaratan dashboard. App ID/Secret tidak sama dengan Page token. OAuth user token dipakai mengambil Page access token dan Page ID yang sesuai.

Resmi: [Create an app](https://developers.facebook.com/docs/development/create-an-app/), [Pages API](https://developers.facebook.com/docs/pages-api/posts/), [App Review](https://developers.facebook.com/documentation/resp-plat-initiatives/individual-processes/app-review), [token debugger](https://developers.facebook.com/tools/debug/accesstoken/).

## 5. Instagram Professional

1. Pastikan @synbarra.tech merupakan business/creator account. Untuk InvoiceRapi, gunakan akun produk yang benar; jangan membuat koneksi palsu.
2. Pada Meta App Dashboard, tambahkan Instagram product/use case dan pilih **API setup with Instagram login**. Mode ini tidak mewajibkan linked Facebook Page. Jangan mencampurnya dengan Facebook Login flow, yang menggunakan permission dan token berbeda.
3. Pada setup Instagram business login, ambil Instagram App ID dan Instagram App Secret yang sesuai. Paste ke kartu **Instagram Login**, bukan otomatis menggunakan Meta App ID.
4. Tambahkan tester/akun yang dikelola, selesaikan undangan bila diperlukan; konfigurasi business login OAuth redirect saat adapter tersedia.
5. Scope dasar `instagram_business_basic`, `instagram_business_content_publish` untuk publishing. Scope insights/komentar hanya sesuai kebutuhan dan dokumen endpoint. Standard access bagi akun sendiri/managed yang ditambahkan ke app; Advanced Access untuk akun di luar itu.
6. OAuth code ditukar menjadi short-lived Instagram user token, kemudian long-lived (dokumentasi menyebut 60 hari, refresh sebelum expiry). Simpan IG user ID, scopes dan expiry; publishing container perlu URL media yang dapat di-fetch.

Resmi: [Instagram Login](https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/), [Business login](https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/business-login/), [publishing](https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/content-publishing/).

## 6. Threads

1. Create Meta app dengan **Threads use case**, atau tambahkan use case jika kompatibel.
2. Ambil **Threads App ID dan Threads App Secret** pada setup Threads; bukan pasangan Meta umum. Paste ke kartu Threads.
3. Tambahkan Threads Tester via App Roles. Terima undangan dari account settings Threads. Konfigurasi redirect ketika adapter tersedia.
4. Scope `threads_basic`, `threads_content_publish`; `threads_manage_insights` jika analytics diperlukan. App Review diperlukan untuk pengguna tanpa role app.
5. OAuth code exchange; short-lived token sekitar 1 jam dan long-lived token 60 hari menurut dokumen saat audit. Refresh/re-consent sesuai status/visibility akun. Media perlu URL publik sementara.

Resmi: [Threads Get Started](https://developers.facebook.com/docs/threads/get-started/), [Threads Posts](https://developers.facebook.com/docs/threads/posts/).

## 7. Google / YouTube

Portal: https://console.cloud.google.com/

1. Create project untuk Synbarra Content Hub, pilih organisasi dan billing jika dibutuhkan layanan.
2. APIs & Services > Library, enable **YouTube Data API v3**. Untuk analytics kemudian enable **YouTube Analytics API**.
3. Google Auth Platform (atau OAuth consent screen): Branding, Audience, Data Access. Isi nama app, email support, domain, privacy policy. Pilih Internal hanya jika memenuhi syarat Google Workspace; jika External/testing tambahkan test users.
4. Clients / Credentials > Create OAuth client ID > **Web application**. Daftarkan authorized redirect URI exact ketika adapter tersedia. Salin Client ID dan Client Secret ke **Google / YouTube**. Jangan upload JSON credential ke repo.
5. Scope `https://www.googleapis.com/auth/youtube.upload` untuk upload; `https://www.googleapis.com/auth/youtube.readonly` bila perlu identifikasi channel. Analytics: `https://www.googleapis.com/auth/yt-analytics.readonly` sesuai API.
6. Consent pemilik channel, server-side authorization code flow, offline access/refresh token saat dibutuhkan. Simpan channel ID yang benar dan token expiry, hormati testing restrictions/verification Google. API key biasa hanya untuk data publik, tidak dapat menggantikan OAuth. Quota terukur di Cloud Console; audit/extension sesuai persyaratan.

Resmi: [YouTube authorization](https://developers.google.com/youtube/registering_an_application), [Google web server OAuth](https://developers.google.com/identity/protocols/oauth2/web-server), [quota](https://developers.google.com/youtube/v3/determine_quota_cost).

## 8. LinkedIn Company Page

1. Buka https://www.linkedin.com/developers/apps, Create App, hubungkan LinkedIn Company Page resmi, verifikasi admin jika diminta.
2. Products > **Community Management API**, ajukan Development tier. Siapkan legal business name, email, alamat, website/privacy policy, use case dan demo. Upgrade Standard sesuai kebutuhan. Akses personal share tidak otomatis memberi company publishing.
3. Auth tab: copy Client ID dan Client Secret, paste pada LinkedIn di Integrations. Tambahkan authorized redirect URL HTTPS saat callback tersedia.
4. Scope `w_organization_social`, `r_organization_social` untuk retrieval sesuai approval; user harus memiliki role Page yang sesuai. OAuth consent lalu simpan organization URN dan token. Refresh token hanya jika provider memberikan akses refresh, jika tidak reconnect.
5. Posts API memakai version header dan media upload URN. Rate limit app/member per endpoint di Developer Portal.

Resmi: [Community Management API access](https://developer.linkedin.com/product-catalog/marketing/community-management-api), [OAuth flow](https://learn.microsoft.com/en-us/linkedin/shared/authentication/authorization-code-flow), [Posts API](https://learn.microsoft.com/en-us/linkedin/marketing/community-management/shares/posts-api).

## 9. TikTok

1. Buka https://developers.tiktok.com/, Manage apps, register app dan platform Web. Isi informasi dan domain yang diminta, privacy policy, redirect HTTPS (saat callback tersedia).
2. Pada app settings ambil Client Key dan Client Secret. Paste ke kartu TikTok. Login Kit memerlukan consent dan `user.info.basic` jika diaktifkan.
3. **Jangan ajukan Direct Post dengan menyatakan tool internal memenuhi syarat.** Content Sharing Guidelines menolak utility yang hanya mengelola akun sendiri/tim. Untuk penggunaan internal tetap manual. SaaS kelak perlu use case yang memenuhi syarat, Content Posting API approval, `video.publish` serta audit/consent/privacy UX. Upload as draft juga perlu izin terpisah; bukan bypass.

Resmi: [TikTok Login Kit Web](https://developers.tiktok.com/doc/login-kit-web), [Content Sharing Guidelines](https://developers.tiktok.com/doc/content-sharing-guidelines). Halaman create-app terpisah timeout saat audit; langkah detail UI perlu dicek langsung di portal.

## 10. AI Generator: Gemini atau OpenAI

### Gemini (Google AI Studio)

1. Buka https://aistudio.google.com/apikey, login akun Google, terima persyaratan.
2. Create API key dan pilih/create Cloud project. Dokumentasi saat audit menyebut key baru AI Studio menggunakan authorization key secara default; jangan gunakan unrestricted standard key.
3. Copy key ke kartu **Google Gemini**; isi Model ID yang tersedia dan didukung akun berdasarkan katalog/model list (bukan label ChatGPT atau nama produk). Jika key dibatasi, pastikan Generative Language API diizinkan. Cek quota/billing dan region.
4. Setelah Phase 1.3 tersedia, pilih Gemini sebagai provider, uji generasi pendek; cek error 401/403, 429 dan billing. Key tidak digunakan untuk YouTube OAuth.

Resmi: [Gemini API keys](https://ai.google.dev/gemini-api/docs/api-key), [models](https://ai.google.dev/gemini-api/docs/models).

### OpenAI

1. Buka https://platform.openai.com/api-keys, pilih project organisasi yang benar.
2. Buat project API key dengan izin minimum yang dibutuhkan; simpan key saat dibuat. Siapkan billing/credits jika diperlukan, tetapkan budget/usage monitoring.
3. Paste ke kartu **OpenAI**, isi Model ID yang tersedia di katalog dan project. API key adalah akses API, bukan login ChatGPT.
4. Setelah generator tersedia, uji request backend dan validasi structured output. Jangan paste key di prompt chat, JavaScript, atau repo.

Resmi: [OpenAI quickstart](https://platform.openai.com/docs/quickstart), [models](https://platform.openai.com/docs/models).

## 11. Security dan pengujian

- Admin organisasi saja dapat edit credential; ciphertext DB, hidden attributes, whitelist provider, secret tidak ikut Inertia atau flashed old input. Jangan memasang request logger yang merekam body credential. Production wajib HTTPS, debug off, secret storage/backup access restricted, advisory dependency diselesaikan.
- APP_KEY diperlukan untuk decrypt; simpan backup terpisah dari DB. Rencanakan rotasi key memakai mekanisme Laravel; jangan reset key begitu saja. Hapus key di portal provider untuk revoke sebenarnya.
- Adapter nanti menggunakan URL resmi yang ditentukan backend, bukan endpoint arbitrer dari form. OAuth state/PKCE, verify granted scopes/member/channel identity, encrypt tokens, expiry dan redacted logs. Jangan simpan authorization code sebagai credential permanen.
- Uji lokal: paste test credential, simpan, reload; secret tidak tampil. Edit model tanpa key baru, ganti key, hapus. Editor tidak dapat membuka menu; organisasi lain tidak dapat membaca konfigurasi. Tidak ada request ke provider atau biaya AI sampai service diimplementasikan.