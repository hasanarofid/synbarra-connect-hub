# Social media API integration — checklist

Status: registry manual tersedia; OAuth/publishing otomatis belum aktif. Audit dokumentasi resmi tercatat pada [Phase 0 bagian 5](phase-0-audit.md), 20 Desember 2026. Verifikasi ulang versi, eligibility, media specs dan quota sebelum tiap adapter dibangun. Tidak perlu mengisi API key untuk CRUD akun saat ini.

| Platform | Persiapan developer app & scope minimum | Rencana |
| --- | --- | --- |
| Instagram | Meta developer app, Professional account, Instagram Login `instagram_business_basic`, `instagram_business_content_publish`; atau Facebook Login dan Page terkait + scope relevan | JPEG, container, poll, publish; media URL dapat di-fetch, quota `content_publishing_limit` |
| Facebook Page | Meta developer app, Facebook Login, Page task, Page token; `pages_manage_posts`, `pages_read_engagement`, scope tambahan sesuai media | Text/link/photo terlebih dahulu; video terpisah |
| Threads | Meta Threads app, `threads_basic`, `threads_content_publish`, tester/advanced access | Text/image, container dan publish; 500 karakter text, cek quota aktual |
| LinkedIn Company | Community Management API approval, admin Page, `w_organization_social`, `r_organization_social` bila membaca insights | REST Posts API version header, image upload URN; quota Developer Portal |
| TikTok | Direct Post guidelines melarang alat internal untuk akun sendiri/tim. | Tetap manual; evaluasi SaaS dan audit ketika memenuhi use case |
| YouTube | Google Cloud project, Data API v3, OAuth consent, `youtube.upload`, channel owner | Video/resumable upload, konfirmasi processing/privacy; quota project aktual |

## Persiapan Synbarra sebelum OAuth

1. Konfirmasi kepemilikan akun, jenis account, brand mapping dan developer app. Jangan meminta password akun sosial.
2. Siapkan HTTPS domain staging, callback resmi per platform, privacy policy, data deletion URL, contact dan app review. Verifikasi redirect URI exact. Localhost dipakai hanya jika provider mendukung.
3. Client ID/secret dan AI API key dapat disimpan terenkripsi via Settings > Integrations. `APP_KEY` tetap server-side; endpoint dan API version ditentukan adapter backend. Lihat [panduan credential](api-credentials-setup.md). OAuth redirect/callback belum diaktifkan.
4. OAuth state sekali pakai terikat user/org/account, PKCE jika tersedia, least scopes. Simpan access/refresh token encrypted, provider account ID, expiry, scopes dan status koneksi; jangan kirim token ke Vue/flash/log. Revoke/disconnect/reconnect dan webhook signature jika ada.
5. Publisher harus menyimpan operation/container ID, external post ID, hasil verifikasi dan log tersanitasi. Claim job atomik, retry terbatas/backoff, hormati rate limits; timeout ambigu reconciliation sebelum retry untuk mencegah post ganda. HTTP request accepted bukan bukti published.
6. Asset download dan copy caption sebagai fallback. Validasi format/durasi/ukuran sesuai platform. Media draft privat, URL sementara hanya untuk asset yang perlu di-fetch provider. Analytics hanya data resmi dan definisi metric yang diketahui.

## Referensi resmi

- [Instagram publishing](https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/content-publishing/), [publishing limits](https://developers.facebook.com/docs/instagram-platform/instagram-graph-api/reference/ig-user/content_publishing_limit/).
- [Facebook Pages](https://developers.facebook.com/docs/pages-api/posts/), [Meta rate limits](https://developers.facebook.com/docs/graph-api/overview/rate-limiting/), [Threads](https://developers.facebook.com/docs/threads/posts/).
- [LinkedIn access](https://developer.linkedin.com/product-catalog/marketing/community-management-api), [Posts API](https://learn.microsoft.com/en-us/linkedin/marketing/community-management/shares/posts-api), [rate limits](https://learn.microsoft.com/en-us/linkedin/shared/api-guide/concepts/rate-limits).
- [TikTok policy](https://developers.tiktok.com/doc/content-sharing-guidelines), [Direct Post](https://developers.tiktok.com/doc/content-posting-api-get-started).
- [YouTube upload](https://developers.google.com/youtube/v3/docs/videos/insert), [quota](https://developers.google.com/youtube/v3/determine_quota_cost), [compliance](https://developers.google.com/youtube/v3/guides/quota_and_compliance_audits).

Acceptance per platform: OAuth success/cancel/revoke, scope insufficient, expiry, 429, invalid media, timeout/retry, confirmation nyata tanpa duplikasi. Tidak mengklaim connected sebelum response OAuth/account identity diverifikasi.