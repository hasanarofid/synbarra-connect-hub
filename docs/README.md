# Synbarra Content Hub — Development

Mulai dari penggunaan internal. Satu checkpoint per perubahan, uji lokal sebelum lanjut.

| Fase | Dokumen | Status |
| --- | --- | --- |
| 0 | [Audit](phase-0-audit.md) | Selesai |
| 1 | [Internal MVP](phase-1-internal-mvp.md) | Checkpoint 1.1: Brands, Social Accounts, layout; test otomatis lulus, menunggu uji lokal |
| 2 | [Automation](phase-2-automation.md) | Usulan |
| 3 | [Marketing Intelligence](phase-3-marketing-intelligence.md) | Usulan |
| 4 | [SaaS Readiness](phase-4-saas-readiness.md) | Usulan |

Setiap checkpoint: validation, permission, migration additive bila diperlukan, PHP test, frontend build, pengujian manual lokal, dokumentasi hasil. Jangan menjalankan `migrate:fresh` di DB kerja. Detail struktur dan sumber API ada pada audit Phase 0.

- [Admin menu & database roadmap](admin-menu-database.md)
- [Social media API integration](social-media-api-integration.md)