# Phase 3 — Marketing Intelligence

Prasyarat: publikasi dan identitas platform tercatat, akses read/insights disetujui, kebutuhan laporan sudah diuji tim.

1. Analytics sync: `analytics_snapshots`, impressions/reach/likes/comments/shares/saves/views/clicks nullable, definisi dan waktu sync; jangan jumlahkan cumulative snapshots atau tampilkan data tak tersedia sebagai nol.
2. Campaign: `campaigns`, relasi content/media/lead dan filter brand/platform/periode. Dashboard/top content dari data aktual.
3. SEO: `seo_keywords`, perluasan `posts` existing dengan brand, search intent, meta title/description, slug, heading, internal links, CTA. Review manusia; export artikel sebelum integrasi API website disepakati.
4. Lead tracking: `leads`, source/landing/UTM, publication/campaign, nilai dan pipeline New Lead hingga Won/Lost. Atribusi via form website dan UTM; tidak mengarang attribution.

Gate: periksa sumber dan denominator setiap KPI, test filter/brand scope, artikel berguna dan siap export, lead dapat ditelusuri ke campaign/content jika bukti tersedia. Batasi akses PII, retention dan log.