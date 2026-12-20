# Phase 2 — Automation

Prasyarat: Phase 1 dipakai tim, akun resmi diverifikasi, HTTPS callback, privacy/data deletion policy dan scope developer app tersedia.

1. Approval: revision konten, submit/reject/approve, invalidasi approval saat konten berubah. Editor tidak dapat approve/publish sendiri.
2. OAuth Meta Instagram/Facebook lalu Threads; LinkedIn dan YouTube sesuai review akses. Token encrypted, state satu kali, scope minimum, status expiry/reconnect/revoke.
3. Scheduler Laravel + database queue. Claim due publication atomik, dispatch setelah commit, identity stabil per publikasi, simpan operation ID provider, konfirmasi status sebelum Published.
4. Retry terbatas untuk kegagalan yang dipastikan aman, backoff dan rate limit; timeout ambigu masuk reconciliation, bukan retry publish buta. Logs disanitasi, worker diawasi.
5. Manual fallback seluruh platform. TikTok manual untuk internal sesuai kebijakan Direct Post.

Tabel: `content_approvals`, `publishing_attempts`, perluasan `social_accounts` dan `content_publications`; reuse `jobs` dan `failed_jobs`. Detail format, scopes, rate limits dan tautan resmi: [audit bagian 5](phase-0-audit.md). Verifikasi ulang versi API saat integrasi, jangan mengasumsikan developer approval.

Gate: test expiry, permission, invalid media, 429, timeout, race/retry, unique external ID; publish nyata pada akun uji yang disetujui, status terkonfirmasi. Tidak ada browser automation.