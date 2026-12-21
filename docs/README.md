# Synbarra Content Hub — Development

Mulai dari penggunaan internal. Satu checkpoint per perubahan, uji lokal sebelum lanjut.

| Fase | Dokumen | Status |
| --- | --- | --- |
| 0 | [Audit](phase-0-audit.md) | Selesai |
| 1 | [Internal MVP](phase-1-internal-mvp.md) | Checkpoint 1.3: AI Generator, Content Calendar & Integrations DB; siap uji lokal |
| 2 | [Automation](phase-2-automation.md) | Usulan |
| 3 | [Marketing Intelligence](phase-3-marketing-intelligence.md) | Usulan |
| 4 | [SaaS Readiness](phase-4-saas-readiness.md) | Usulan |

Setiap checkpoint: validation, permission, migration additive bila diperlukan, PHP test, frontend build, pengujian manual lokal, dokumentasi hasil. Jangan menjalankan `migrate:fresh` di DB kerja. Detail struktur dan sumber API ada pada audit Phase 0.

- [Admin menu & database roadmap](admin-menu-database.md)
- [Phase 1.2 Content Studio](phase-1-2-content-studio.md)
- [Social media API integration](social-media-api-integration.md)
- [Panduan mendapatkan dan menyimpan API credential](api-credentials-setup.md)
- [Panduan deploy & CI/CD connect-hub.synbarra.com](deploy-connect-hub.md)