# Phase 4 — SaaS Readiness

Prasyarat: pilot internal menunjukkan manfaat nyata, kebutuhan pelanggan dan biaya operasi sudah diketahui.

1. Migrasi membership organisasi dari ownership internal menjadi pivot, organization switching dengan authorization, Spatie teams/role scope. Migrasi additive dan backfill aman.
2. Roles: Organization Owner/Admin, Marketing Manager, Creator, Viewer. Audit isolation semua query, binding, jobs, cache, storage, export, OAuth callback, CMS legacy.
3. Onboarding, feature permissions, usage meter/quota; subscription/billing hanya setelah model bisnis disepakati. Webhook billing signed dan idempotent.
4. SaaS admin, backup/restore, monitoring, retention/deletion, audit akses dan privacy. Evaluasi eligibility TikTok untuk use case publik, tanpa janji approval.

Gate: test lintas dua organisasi (termasuk ID guessing, queue, file download), billing lifecycle, quota, onboarding dan recovery. Tidak ada data tenant bocor, tidak ada dummy analytics. Struktur detail setelah kebutuhan nyata ditemukan.