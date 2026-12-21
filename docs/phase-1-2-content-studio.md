# Phase 1.2 — Content Management & Media Library

Status: implemented, local migration applied; manual browser acceptance pending. No AI, OAuth, scheduler or automatic publishing in this checkpoint.

## Content Studio

- `/admin/contents`: search title, filter brand/status/platform, pagination 15, list owner/brand/platform/media count, create/edit/delete.
- `/admin/contents/create`: choose brand, title, topic, product, objective, pillar, language, tone, hook, caption, hashtags, CTA, image prompt and video script. Apply stored brand guideline explicitly. Preview caption locally; no generated or published claim.
- Edit stores main content and separate platform variants (Instagram, Facebook, Threads, LinkedIn, TikTok, YouTube). Each variant has independent caption, hashtags and CTA. Copy base is optional and editable; not AI-generated. One variant per platform for now; account-specific publishing target follows Phase 1.3/1.4.
- Editorial status Idea, Draft, Archived. Published/Scheduled/Approved cannot be set directly. Review/approval state machine in Phase 2. Owner assigned on creation from authenticated session. Brand immutable after save; media can only belong to that brand. Delete removes variants and pivot, not media files.
- Media selection on editor, same brand only. Save content before opening library in another tab, refresh editor after upload. Form uses full-width two-column desktop layout, stacks on mobile, shares Light/Dark tokens.

## Media Library

- `/admin/media`: card grid, upload, preview image/video and PDF in separate tab, search filename/name/tags, filter brand/type, pagination 12, edit name and tags, download, delete if unused. Shows linked content list and current usage count (not full historical audit; activities later).
- PNG/JPG/WEBP/MP4/PDF validated by detected MIME, max 50 MiB application limit; image dimensions read from actual file. No SVG or executable uploads. MP4 technical codec/duration validation for publishing deferred until provider integration; campaign filter follows Phase 3.
- Files stored under `storage/app/private/media/{organization_id}` via local disk, generated filenames. File route requires permission and organization scope. Response supports range requests for video, `nosniff`, private/no-store, CSP sandbox. No direct public link or exposed path in Inertia. File metadata edit does not replace binary or move brand; upload a new asset for a new version.
- Current PHP CLI server has `upload_max_filesize=2M`, `post_max_size=8M`. UI displays effective size limit and rejects oversized selections. To test larger MP4 locally, stop the existing Laravel serve process in its own terminal using Ctrl+C, then run from project root:

  ```bash
  php -d upload_max_filesize=50M -d post_max_size=55M artisan serve --host=127.0.0.1 --port=8001
  ```

  PHP child server may reload defaults when spawned by Artisan; verify limit displayed in Media Library. If still 2 MB, use the CLI PHP configuration `/etc/php/8.3/cli/php.ini` (change upload/post limits, restart serve) or run PHP built-in server explicitly as below:

  ```bash
  cd /home/hasanarofid/Documents/synbarra/synbarra-content-hub/public
  php -d upload_max_filesize=50M -d post_max_size=55M -S 127.0.0.1:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
  ```

  Keep server bound to localhost. No global PHP config changed by this checkpoint.

## Schema and authorization

Migration `2026_12_21_000002_create_content_studio` adds:

| Table | Purpose / key constraints |
| --- | --- |
| `contents` | brand_id (restrict), owner_id (null on user delete), editorial and brief fields, status, index brand/status/created_at |
| `content_publications` | content_id (cascade), platform, caption/hashtags/CTA, unique content/platform. Currently editorial variants only; later add target account, scheduling and publication lifecycle with migration. |
| `media_assets` | brand_id (restrict), uploaded_by (null on user delete), path unique, name/original_name, MIME/bytes/dimensions/tags, index brand/date |
| `content_media` | many-to-many content/media, sort_order/timestamps, composite PK; content delete cascade, media delete restrict |

Admin and editor have `manage contents` and `manage media`, client denied. All routes require marketing organization membership, queries and file access are scoped. Cross-brand asset association rejected even within the same organization. Content owner is attribution, not individual permission isolation; internal editors collaborate across their organization. Brand deletion blocked if content/assets remain. Existing CMS remains separate.

Atomic DB save for content, variants and pivot. Upload failure cleans stored file on DB error; deleting unused asset deletes row first then removes file, logs cleanup error. Database FK remains last defense against orphaned references. Dashboard brand/account/content/draft/media counts and recent contents from DB; analytics and scheduled/published metrics are not fabricated.

## Local acceptance

1. Refresh dashboard; open All Content and Media Library (admin or organization editor).
2. Upload an image for Synbarra, one for InvoiceRapi. Verify preview, dimensions, tags, download and filters.
3. Create a draft for Synbarra, attach only Synbarra assets, add Instagram and LinkedIn variants. Save; edit and confirm persisted fields, preview, and relation.
4. Check dashboard counts and media usage. Attempt to delete attached asset (blocked), detach/delete content, then delete unused media. Test archive and search/filter.
5. Switch Light/Dark and test mobile. Validate MP4/PDF using actual files within server size limit.

Automated test `ContentStudioTest` covers CRUD, permissions, cross-organization file access, cross-brand media rejection, invalid type/status, protected deletion, dashboard count and variant updates. Baseline: 28 tests / 193 assertions passed; Vite build passed. MySQL migration applied after private backup. No production dummy seed. Dependency hardening and provisioning tasks remaining from 1.0B are not resolved here; deployment still blocked.