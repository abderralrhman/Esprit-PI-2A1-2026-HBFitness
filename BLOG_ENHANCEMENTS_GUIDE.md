# HB FITNESS — Blog Module Enhancements & Academic Demonstration Guide

This document describes the 16 enhancements added to the **HB FITNESS** Blog module (`C:\xampp\htdocs\Blog-Model`) on top of the professor-approved User Management + Blog baseline.

All enhancements strictly preserve:
- The **HB FITNESS** brand identity and unified Frontoffice / Backoffice visual theme.
- The native **PHP 8+ OOP MVC + PDO** architecture (zero Composer or external unapproved libraries).
- The shared **`hbfitess_db`** database with **zero modifications** to `users`, `roles`, or `user_statuses`.
- Every existing approved route, CRUD flow, authentication/session check, and SQL JOIN.

---

## 1. Relational Database Extensions (`hbfitess_db`)

Upgraded non-destructively and idempotently via `config/SchemaInitializer.php` and consolidated into the single `hbfitess.sql` installation file (all 15 tables, 24 foreign keys, and required reference seeds).

### Extended Existing Tables (Additive Only)
- **`articles`**: `slug`, `content_format` (`plain`/`markdown`), `status` (`draft`/`scheduled`/`published`), `category_id` (FK → `blog_categories.id`, `ON DELETE SET NULL`), `cover_image`, `cover_alt`, `is_featured`, `scheduled_at`, `updated_at`, `reading_time_min`, `views_count`, `deleted_at`, `deleted_by`.
- **`comments`**: `updated_at`, `parent_id` (self-referencing FK → `comments.id`, `ON DELETE CASCADE`), `moderation_status` (`visible`/`pending`/`hidden`), `is_pinned`, `deleted_at`.

### 10 New Blog-Owned Tables
1. `blog_categories` — 1:N article categories with unique `slug` and badge `color` (6 default topics seeded).
2. `blog_tags` — M:N reusable tags with unique `slug` (8 default fitness tags seeded).
3. `article_tags` — M:N join table `(article_id, tag_id)` with composite PK and `ON DELETE CASCADE`.
4. `article_likes` — `UNIQUE (article_id, user_id)` preventing duplicate likes.
5. `article_bookmarks` — `UNIQUE (article_id, user_id)` powering Saved Articles.
6. `article_views` — `UNIQUE (article_id, viewer_key, viewed_date)` deduplicating views per user/session per day.
7. `comment_likes` — `UNIQUE (comment_id, user_id)` preventing duplicate comment likes.
8. `comment_reports` — User-submitted abuse/spam reports (`open`, `resolved`, `dismissed`) linked to `comments` and `users`.
9. `comment_moderation_logs` — Audit trail of every Admin moderation action (`approve`, `hide`, `restore`, `pin`, `unpin`, `resolve_report`, `dismiss_report`, `bulk_*`).
10. `article_interactive_blocks` — Structured JSON-backed interactive blocks (`tip`, `takeaways`, `checklist`, `quiz`, `cta`) per article.

---

## 2. Summary of the 16 Implemented Features

| # | Feature | Primary Files & Routes | Key Academic Concepts |
|---|---------|------------------------|-----------------------|
| 1 | **Featured Articles** | `ArticleController::getFeaturedArticles()`, `toggleFeatured()`, `index.php?action=admin_toggle_featured` | Editorial curation, homepage hero strip, recent-article fallback, Admin-only POST + CSRF |
| 2 | **Smart Categories & Tags** | `CategoryTagController`, `Views/Backoffice/blog/taxonomy.php`, `index.php?action=admin_blog_taxonomy` | 1:N Category FK (`ON DELETE SET NULL`), M:N `article_tags`, multi-filter + search + sort + pagination |
| 3 | **Article Engagement** | `EngagementController`, `Views/Frontoffice/blog/savedArticles.php`, `ajax_toggle_like`, `ajax_toggle_bookmark`, `saved_articles` | Vanilla JS `fetch()` AJAX + CSRF header, unique constraints, daily deduplicated views, reading time, Trending ranking |
| 4 | **Advanced Comments** | `CommentController`, `ajax_toggle_comment_like`, `report_comment` | 2-level threaded replies (self-FK), comment likes, Edited badge, Pinned comments, sort (`newest`/`oldest`/`liked`), 5s anti-spam cooldown, soft-delete preserving replies |
| 5 | **Personalized Recommendations** | `EngagementController::getRecommendedArticles()`, `getRelatedArticles()` | Explainable native PHP+SQL scoring (user likes/bookmarks/views → shared categories & tags) with Popular/Recent fallback; zero external AI APIs |
| 6 | **Draft & Publish Lifecycle** | `ArticleController::createArticle()`, `updateArticle()`, `publicVisibilityWhere()` | Centralized public visibility predicate (`status='published' AND deleted_at IS NULL AND (scheduled_at IS NULL OR scheduled_at <= NOW())`), relaxed draft validation vs. strict publish validation |
| 7 | **Article Preview** | `index.php?action=article_preview&id={id}` | Authorized Author/Admin only (HTTP 403 otherwise), Preview Mode banner + Return to Editor, zero view increment, disabled engagement/comment forms |
| 8 | **Article Cover Image** | `BlogContentService::handleCoverUpload()`, `Views/assets/uploads/blog/.htaccess`, `blog-default-cover.svg` | `finfo` MIME check + `getimagesize()` + 3 MB cap + random filename + `.htaccess` blocking PHP execution + replace/remove cleanup + branded SVG fallback |
| 9 | **Advanced Comment Moderation** | `CommentController::moderateComment()`, `bulkModerate()`, `getReportsQueue()`, `Views/Backoffice/blog/manageComments.php` | Open Reports Queue, Approve/Hide/Restore/Pin, transactional Bulk Moderation, `comment_moderation_logs` audit trail |
| 10 | **Advanced Blog Analytics** | `ArticleController::getAdvancedAnalytics()`, `getCoachOwnStats()`, `Views/Backoffice/blog/analytics.php` | Multi-subquery SQL aggregation (preventing Cartesian count inflation), date-range filter, pure CSS/HTML charts (14-day views, category distribution, lifecycle bar), Top Articles & Coach Performance |
| 11 | **Scheduled Publishing** | `ArticleController::publishDueScheduledArticles()` | Future `scheduled_at` validation + XAMPP-compatible idempotent auto-promotion on Blog entry without external cron |
| 12 | **Soft Delete & Recycle Bin** | `deleteArticle()`, `restoreArticle()`, `permanentlyDeleteArticle()`, `Views/Backoffice/blog/trash.php` | Recoverable `deleted_at`/`deleted_by`, Restore safely as `draft`, Admin-only Permanent Delete with CSRF + cover file cleanup |
| 13 | **Export Reports** | `index.php?action=export_blog_csv`, `index.php?action=print_blog_report`, `Views/Backoffice/blog/printReport.php` | Native PHP UTF-8 BOM CSV with formula-injection neutralization (`csvSafeCell`), standalone `@media print` Save-as-PDF report; Admin (all) / Coach (own) scoping |
| 14 | **Safe Rich Text / Markdown** | `BlogContentService::renderContent()`, `Views/assets/js/blog.js` | Interactive toolbar (H2/H3/B/I/UL/OL/Quote/Link/Table/Undo/Redo + live preview + reading time) + server-side XSS-proof Markdown parser (`htmlspecialchars` first, allowlisted `http`/`https` links only) |
| 15 | **Coach Author Identity** | `ArticleController::getAuthorSummary()`, `BlogContentService::isCoachVerified()`, `articles&author_id={id}` | Author profile cards, author archive filtering, Coach My Articles dashboard strip, non-intrusive verification hook |
| 16 | **Interactive Articles** | `BlogContentService::parseInteractiveBlocksFromPost()`, `article_interactive_blocks` | Structured Coach Tip, Key Takeaways, Interactive Checklist, Quick Knowledge Quiz, and allowlisted CTA; preserves nullable `recipe_id` cross-module hook |

---

## 3. Database Installation & Non-Destructive Upgrade (XAMPP)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. **Fresh installation:** Import the unified `hbfitess.sql` file in phpMyAdmin (or let `config/database.php` auto-bootstrap `hbfitess_db` on first visit to `http://localhost/Blog-Model/`).
3. **Existing legacy database upgrade:** Opening `http://localhost/Blog-Model/` invokes `config/SchemaInitializer.php` once per connection (fast-path cached, advisory-locked with MySQL `GET_LOCK`), upgrading legacy 5-table databases non-destructively while preserving all existing records.

---

## 4. 16-Step Professor Demonstration Scenario

1. **Homepage & Featured Articles:** Open `http://localhost/Blog-Model/` to show the Hero, Topic bar, Featured Articles, Trending, and Latest Articles.
2. **Categories & Tags:** Sign in as Admin → Backoffice → **Categories & Tags** (`admin_blog_taxonomy`) → create a new Category and Tag.
3. **Markdown Editor + Cover Image + Interactive Blocks + Draft:** Go to **New Article** (`create_article`), use the Markdown toolbar + Live Preview, upload a cover image, add a Tip + Quick Quiz block, and click **Save Draft**.
4. **Article Preview & Draft Privacy:** Open **Preview** (`article_preview&id=...`) as Admin, then test the same URL in a guest/user session to demonstrate HTTP 403 protection and draft privacy.
5. **Scheduled Publishing:** Edit the draft, set status to **Scheduled** with a future timestamp, save, and verify it stays hidden until due.
6. **Publish & Feature:** Publish the article, then click the ★ **Feature** button in **All Articles** (`admin_articles`) and verify it appears in the homepage Featured section.
7. **Frontoffice Discovery:** Browse **Blog** (`articles`) and demonstrate combined Search + Category + Tag + Sort + Pagination filters.
8. **AJAX Engagement & Saved Articles:** Sign in as a Member → open an article → click **Like** and **Save/Bookmark** (no page reload), test **Share Link**, interact with the **Checklist** & **Quick Quiz**, then visit **Saved** (`saved_articles`).
9. **Personalized Recommendations:** Return to the Blog Home as that Member to show **Recommended for You** with explainable match reasons (shared category/tags) and **Related Articles** on the detail page.
10. **Threaded Comments, Likes & Reporting:** Post a comment, reply to it (2-level thread), edit it (showing the **Edited** badge), like it via AJAX, and submit a **Report** from another account.
11. **Comment Moderation & Bulk Actions:** Sign in as Admin → **Moderate Comments** (`admin_comments`) → inspect the **Open Reports Queue**, Hide/Resolve a report, Pin a top comment, and run a **Bulk Moderate** action.
12. **Coach Author Identity:** Sign in as Coach → visit **Blog** (`articles&mine=1`) to show Coach-only stats, author filter (`author_id`), and own-article Export CSV / Print buttons.
13. **Soft Delete & Recycle Bin:** Move a test article to Trash (`delete_article`), verify it disappears from public views, then open **Trash / Recycle Bin** (`admin_blog_trash`) and click **Restore as Draft** (or **Permanent Delete** as Admin).
14. **Advanced Analytics:** Open **Analytics & Reports** (`admin_blog_analytics`), filter by date range, and inspect the 14-day views chart, category bars, lifecycle bar, Top Performing Articles, and Coach Performance table.
15. **CSV & Printable PDF Exports:** Click **Export CSV** (`export_blog_csv`) and **Print / PDF** (`print_blog_report`) to show Excel-safe CSV output and clean print-ready reporting.
16. **Security Highlights:** Show `Views/assets/uploads/blog/.htaccess`, CSRF tokens on every POST/AJAX form, prepared PDO statements, and XSS neutralization in Markdown rendering.

---

## 5. Verification Results Summary

- **PHP & JS Syntax:** 55 / 55 `.php` files passed `php -l` (0 errors); `Views/assets/js/blog.js` and `Views/assets/js/main.js` passed `node --check` (0 syntax errors); 0 obsolete references to `blog.sql`, `migrations/`, or `BlogSchemaManager`.
- **Unified Schema & Upgrade Verification:** Verified on isolated disposable databases (9 / 9 passed): fresh installation from unified `hbfitess.sql` created all 15 tables, 24 foreign keys, and reference seeds; legacy 5-table upgrade via `config/SchemaInitializer.php` upgraded non-destructively and idempotently while preserving all legacy rows. Pre-cleanup backup verified (58,060 bytes). All live `hbfitess_db` baseline counts preserved.
- **Live MySQL Integration Suite:** 48 / 48 passed (23 offline unit/security checks + 25 live MySQL integration tests across all 16 features).
- **Security & Business Rules Suite:** 27 / 27 passed (RBAC, Coach ownership, CSRF, DB-backed 5s anti-spam cooldown, hidden comments, draft/scheduled/soft-deleted privacy, non-inflated SQL analytics counts) + 2 / 2 live suspended-account tests passed (session guard + HTTP login block using a disposable suspended user).
- **Live Apache HTTP End-to-End Suite:** 42 / 42 passed across Guest, User, Coach, and Admin sessions on `http://localhost/Blog-Model/` with zero PHP warnings/notices/errors.
- **Full Cover Image Lifecycle & Security Test:** 7 / 7 passed against live Apache + MySQL (real multipart PNG upload, preservation when editing without removal, HTTP 403 block on unauthorized Coach removal, replacement + old-file deletion on disk, `remove_cover=1` → DB `NULL` + file deletion on disk, and default SVG fallback rendering).
- **Interactive Chrome Browser QA (DevTools / Screenshots / JS Console / Responsive):** **8 / 8 Passed** in isolated Chrome session with **0 JS console errors/warnings** and **0 failed network requests**:
  - Desktop (`1366×900`), Tablet (`768×1024`), and Mobile (`390×844`) layouts verified with zero horizontal overflow.
  - Markdown toolbar (H2, Bold, List), Undo/Redo, reading-time counter, and Live Content Preview verified.
  - Cover image client-side preview (`naturalWidth: 400`, `naturalHeight: 240`) and live upload verified.
  - AJAX Like (`Like 1`), AJAX Bookmark (`Saved`), and AJAX Comment Like (`0 → 1`) live DOM counter/state updates verified without page reload.
  - Interactive Expandable Tip, Checklist (`1 / 2 completed`), and Quick Quiz (`Correct! Great fitness knowledge.`) verified.
  - Threaded comment reply inline form, comment report inline dialog, and Admin Back Office Dashboard, Open Reports Queue, and Analytics charts verified with screenshots.
