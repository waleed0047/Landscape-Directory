# AGENTS.md – Ocala Landscape Directory

Read this file fully before changing anything. It is the source of truth for how this project works and what you must not break. If a request conflicts with this file, say so and ask before proceeding.

## 1. What this project is

A production-oriented **landscaping business directory for Ocala, Florida (USA)**: local landscapers, lawn care, tree service and outdoor-service businesses, an interactive map, individual business profiles, a blog, service pages, and a complete custom admin panel. It must look and feel like an established American local directory with a premium botanical / editorial design (not a generic template).

Owner: works on Windows (PowerShell), writes in Roman Urdu/Hindi. **Reply to the owner in the language they write in; keep code, comments, commit messages and this file in English.**

## 2. Hard rules (never break these)

**Stack**
- Native PHP (7.4+ compatible), HTML5, CSS3, vanilla JavaScript. Flat-file JSON storage. No database.
- **No** React/Vue/jQuery/build tools/Composer/npm dependencies, **no** WordPress, **no** paid map APIs or paid mandatory services.
- Maps = Leaflet.js + OpenStreetMap tiles only (Leaflet loads from cdnjs on pages that set `$PAGE['map']`). Must stay functionally equal to the owner's "AreaMap Listings Pro" WordPress plugin map.
- Do not use PHP 8-only features: no `match`, `str_contains/str_starts_with/str_ends_with`, named arguments, nullsafe `?->`, union types, constructor promotion. (Arrow functions and `??` are fine.)

**Data integrity (most important)**
- **Never invent** business names, phone numbers, emails, addresses, coordinates, hours, services, reviews, ratings, business history or project photos.
- Unknown = empty field, and the business stays `verification: unverified` (or `partial`). Only set `verified` when the data was checked against an official source and the source is written in the `sources` field.
- Coordinates are never guessed. They come from a geocode of the real address (`coord_source` records how) and are reviewed by a human.
- Never add fake `AggregateRating`/`Review` schema or fake testimonials.
- Never present stock photos or demo images as a real business's work. Real before/after projects only come from the business (`projects` array) with usage rights.

**Admin-first**
- Every piece of content and every setting must be manageable from `/admin/` and must **actually change the frontend**. No fake settings, no dead buttons, no placeholder links for real features. If something cannot be done properly, explain the limitation instead of faking it.

**Scope discipline**
- Do not rename/move existing files, functions, data keys or public URLs unless the task requires it. Do not reformat or "clean up" code or JSON you were not asked to touch. Keep diffs small and focused.
- Do not break existing features when adding new ones. Re-check the checklist in section 12.

## 3. Run locally (Windows / PowerShell)

```powershell
cd <project root>              # the folder that contains router.php and index.php
php -S localhost:8000 router.php
```
- Site: http://localhost:8000  Admin: http://localhost:8000/admin/ (first visitor creates the admin account).
- **Always start with `router.php`, never `index.php`.** `index.php` is not a router; using it makes CSS/JS/images return HTML and the site looks unstyled.
- PHP extensions: `mbstring` required; `gd` optional (auto-creates WebP copies of uploads). The map and fonts need internet access.
- Production: Apache with `mod_rewrite` and `AllowOverride All` (`.htaccess` does routing and protects data). nginx rules are in `README.md`.
- No automated test suite. Syntax-check every PHP file you change: `php -l path\to\file.php`.

## 4. Repository layout

```
index.php            front controller (defines BASE, loads core/bootstrap.php + core/routes.php)
router.php           local dev router for `php -S` only
.htaccess            routing, deny rules for json/log/lock/tmp/md/bak, caching, security headers
core/bootstrap.php   constants, JSON store, settings/theme, helpers, SEO/schema helpers, view helpers
core/routes.php      all public URL routing + page building
core/adminlib.php    admin form/helper functions
admin/index.php      admin entry: setup, login, CSRF gate, route table
admin/pages.php      admin pages (dashboard, businesses, blog, categories, ...)
admin/pages2.php     admin pages (theme, map, SEO, media, settings, backup, ...)
templates/*.php      HTML templates (layout, home, directory, business, blog_*, service(s), ...)
assets/css/          style.css (source), style.min.css (generated), admin.css
assets/js/           app.js / app.min.js (site), admin.js
assets/images/       logos, icons, hero/demo SVGs
data/*.json          ALL site content and settings (see section 6)
uploads/             runtime uploads: businesses, blogs, projects, branding, media, stock
tools/               maintenance scripts (fetch-stock.ps1)
```
`data/`, `core/` and `templates/` must never be web-accessible (blocked by `.htaccess` and `router.php`). Verify `uploads/` cannot execute PHP.

## 5. Request flow and routing

`index.php` → `core/bootstrap.php` (constants `ROOT`, `DATA`, `UPLOADS`, helpers) → `core/routes.php` (matches the path, calls `set_page()`/`page_seo()`, then `out(render('template', [...]))`). 404s go through `not_found()`.

Public URLs (keep them stable, trailing slash canonical, non-slash GET redirects to slash):
- `/` home · `/find-landscapers/` directory (search, service filter, sort, pagination) · `/landscaping-services/` · `/services/<category-slug>/` · `/explore-the-map/` · `/landscaping-ideas/` · `/contact/` · `/submit-listing/` · `/sitemap/` (HTML)
- `/blog/` · `/blog/category/<slug>/` · `/blog/<post-slug>/`
- `/<business-slug>/` business profile · `/<page-slug>/` static page from `data/pages.json`
- `/api/businesses` JSON feed used by the map (only published businesses with coordinates) · `/robots.txt` · `/sitemap.xml`

Business slugs live at the site root, so slugs must be unique and must not collide with reserved routes (`reserved_slugs()` and `unique_slug()` in `core/adminlib.php`). Use them whenever creating slugs.

Page rendering: build the page with `set_page($title, $desc, $canonical, $crumbs, $extra)` (or `page_seo()` for entities with SEO overrides), then `render()` a template inside `templates/layout.php`. Titles go through `title_fit()`.

## 6. Data layer (flat-file JSON)

Always use `db_read($name, $default)` and `db_write($name, $data)`. **Never** `file_put_contents` JSON directly.
- `db_write` takes a lock, writes a temp file and renames it atomically, and keeps timestamped backups in `data/backups/` (newest 15 per file). `db_read` falls back to the newest backup if a file is corrupted, and caches per request.
- Write JSON/PHP files as **UTF-8 without BOM** (a BOM breaks `json_decode` and HTTP headers). Do not add a closing `?>` to pure-PHP files.
- Treat `data/*.json` as content: never bulk-rewrite, re-sort or re-indent them; edit only the records you are asked to.

Files and their main fields:
- `businesses.json`: `id, slug, name, status (published|draft), featured, short, description, address, city, state, zip, lat, lng, coord_source, phone, email, website, hours{}, service_areas[], services[] (category slugs), social{}, image, gallery[], projects[], verification (verified|partial|unverified), sources, seo{}, created, updated`
- `blogs.json`: `id, slug, title, status, date (future date = scheduled), author, category, tags[], excerpt, content (HTML), image, seo{}, updated`
- `categories.json` (the 12 services): `slug, name, description, image, intro, intro2, faqs[], seo_title, seo_desc`
- `pages.json`: `slug, title, content, seo{}` · `navigation.json`: `header`, `footer` · `seo-settings.json` · `theme-settings.json` (overrides over `theme_defaults()`) · `settings.json` (overrides over defaults in `settings()`: `general`, `map`, `sitemap`, ...)
- `users.json`, `attempts.json` (login lockouts), `inquiries.json`, `submissions.json` (public listing submissions, unverified), `media.json`, `activity.json`, `data/backups/`.

Business rules:
- `thin_business()` counts real data points; thin profiles are automatically `noindex` and left out of `sitemap.xml` until completed. Do not "fix" this by padding profiles with filler text.
- Public submissions from `/submit-listing/` are always unverified and unpublished until an admin reviews them.

## 7. Theme and homepage system

- Defaults in `theme_defaults()`; admin overrides saved in `theme-settings.json`; CSS variables are emitted by `theme_css()` into `<style>` in the layout. Fonts via `font_list()` / `fonts_url()` (loaded non-blocking).
- Brand palette (defaults): Forest Green `#173F32`, Deep Botanical Green `#244E3D`, Sage `#A5B59A`, Soft Cream `#F7F5ED`, Warm White `#FCFBF7`, Earth Brown `#8B765D`, Charcoal `#252B27`. Headings: Cormorant Garamond (serif). Body: Inter. Use CSS variables, never hard-code colors in templates.
- Homepage sections are data-driven and orderable/toggleable from admin: `hero, blog, map, featured, services, beforeafter, why, inspiration, cta` (see `templates/home.php`). New sections must be added to the theme defaults, the admin Theme page and `home.php` together.
- Design direction: premium botanical magazine / landscape-architecture studio. Tasteful leaf patterns, organic curves, dividers (`leaf_divider()`), subtle motion. Must not look like a generic AI template.

## 8. Images

- Output images with `img($path, $alt, $class, $lazy)` (adds dimensions, lazy loading, WebP `<picture>` for uploads). Always give meaningful alt text; admin media alt text is honored via `media_alt()`.
- `media_url()` resolves relative paths and absolute URLs. Uploads go through `save_upload()` (6 MB max, JPG/PNG/WebP/GIF only, validated with `getimagesize`). Never accept uploads any other way.
- **No placeholder look.** The owner wants real-world photographs. Fallback order for a missing image: the record's own image → matching stock photo → (last resort) the neutral `noimg` leaf block.
- Stock photos (free-licence, downloaded locally by `tools/fetch-stock.ps1` into `uploads/stock/`): helpers `stock($slot)`, `biz_img($b)`, `post_img($p)`. Slots: `hero`, `svc-<category-slug>`, `post-<post-slug>`, `insp-0..4`, `ba-before`, `ba-after`. Credits are written to `data/stock-credits.json` and the footer shows the source.
- Stock is only a fallback: it must never replace a business's own photo, and a business profile showing a stock image must keep the "Stock photo – not a project by this business" note. The home before/after block is a labeled demonstration, never a real project.

## 9. Frontend conventions

- Semantic HTML, one `<h1>` per page, correct heading hierarchy, skip link, visible focus states, labeled form fields, good contrast, keyboard navigation.
- Escape **all** output with `e()`. Admin-authored rich text is stored via `clean_html()`/`store_html()`; do not output unsanitized HTML.
- Animations must be lightweight and respect `prefers-reduced-motion` (scroll reveal, hover transitions, marker animation, before/after slider, counters, accordions).
- Responsive layouts must be genuinely redesigned for tablet/mobile, not just shrunk. Map + list must be usable on mobile (list/map tabs exist in `templates/map_embed.php`; the map must call `invalidateSize()` after layout changes).
- Map behaviour that must keep working: markers for all published businesses with coordinates, popup (name, image, address, View Details), card ↔ marker highlight/focus, name search, service filter, city/location search, distance filter in miles, zoom controls, loading and empty states, correct render on first load, resize and mobile. Map options (center, zoom, height, tiles, marker color, layout, filters, sidebar) come from `settings()['map']` and the admin Map page.
- Keep JS vanilla and small. After editing source assets, see section 10.

## 10. Minified assets (common trap)

`asset_min()` serves `style.min.css` / `app.min.js` **only if they are newer than** `style.css` / `app.js`; otherwise it serves the source. After editing a source file either delete its `.min` file or regenerate it. Never edit the `.min` files by hand.

## 11. SEO and structured data

- Canonical URL, unique title and meta description per page, Open Graph tags, breadcrumbs (`breadcrumbs()`), XML sitemap (`/sitemap.xml`, controlled from admin SEO), robots rules, internal linking, descriptive image alt text.
- JSON-LD: Organization/WebSite on the site, BreadcrumbList, BlogPosting on articles, and a local-business schema on a business profile **only when the data supports it** (currently requires both address and phone; subtype `HomeAndConstructionBusiness`). No duplicate or misleading schema.
- Service pages with no businesses are `noindex`. Old `?cat=` blog URLs 301 to `/blog/category/<slug>/`.
- Set the website URL in Admin → General Settings before launch (canonicals/sitemap/schema depend on it).
- Never promise guaranteed rankings or AI-search citations in copy.

## 12. Security checklist (every change)

- Every POST form: `csrf_field()` in the form and `csrf_ok()` on submit (admin enforces it globally in `admin/index.php`). Public forms also use the honeypot field `website_url` and the session rate limit in `handle_form()`.
- Admin pages must only run behind `is_admin()`. Sessions are bound to user agent and use `session_regenerate_id` on login; login lockout after 5 failures (15 min). Do not weaken any of this.
- Validate and clean all input with the existing helpers (`clean_url`, `clean_phone`, `clean_email`, `clean_hex`, `clean_num`, `clean_path`, `slugify`, `clean_html`). Never trust `$_GET`/`$_POST` directly; use `get()` / `post()`.
- No secrets, API keys or passwords in code or in the repo.

## 13. How to add things

- **New admin page:** write `pg_<name>()` in `admin/pages.php` or `admin/pages2.php`, register it in the `$routes` array in `admin/index.php`, add it to the admin menu, build the form with the helpers in `core/adminlib.php` (`f_text`, `f_area`, `f_check`, `f_sel`, `f_img`, `f_rte`, `seo_fields`, `save_bar`, ...), save through `db_write`, log with `log_act()`, and make the saved value visibly change the public site.
- **New public page/route:** add it in `core/routes.php` (before the business-slug and static-page fallthrough), create a template in `templates/`, add it to the sitemap, breadcrumbs and navigation data, and give it SEO fields in admin.
- **New content type or field:** extend the JSON record with a safe default so old records still work, update the admin form, the template, the sitemap/schema if relevant, and this file.

## 14. Definition of done / manual test checklist

Before saying a task is finished, verify (and report what you could not verify):
1. `php -l` passes for every changed PHP file; no PHP notices/warnings with `error_reporting(E_ALL)`.
2. Pages load without errors: `/`, `/find-landscapers/`, `/landscaping-services/`, a `/services/<slug>/`, `/explore-the-map/`, `/blog/`, a post, a business profile, `/contact/`, `/submit-listing/`, `/sitemap/`, a missing URL (404), `/robots.txt`, `/sitemap.xml`.
3. Styling and images load (browser network tab shows no HTML returned for CSS/JS/images).
4. Map renders on load, after resize, and on a phone-width viewport; filters and card↔marker interaction work.
5. Admin: login, create/edit/delete a business and a post, save theme/map/SEO/general settings, and confirm each change appears on the public site. CSRF failure shows a friendly message.
6. `/data/businesses.json`, `/core/bootstrap.php` and `/templates/home.php` return 403.
7. Layout is correct at ~375px, ~768px and desktop width; reduced-motion respected.
8. No fake data introduced; unverified information is labeled.

## 15. Known state / gaps (update when it changes)

- Seed data: 15 researched businesses (1 verified, 3 partial, 11 unverified); only 2 have coordinates so far. Missing coordinates are filled via Admin → Map Settings → "Find missing coordinates" (OpenStreetMap lookup, human review, then apply).
- Businesses have no photos of their own yet. `uploads/stock/*.jpg` (the only committed `uploads/` folder) holds illustrative, AI-generated fallback images for the hero and the `svc-<category>` slots; `stock()`, `biz_img()` and `post_img()` fall back to them and every page labels them in the footer plus a "not a project by this business" note on business profiles. `data/stock-credits.json` `_credit` holds that footer label — update it whenever the image source changes (e.g. after running `tools/fetch-stock.ps1` for real Pixabay photos, which rewrites the file with per-photo credits).
- Blog has 7 original articles; keep new articles useful and location-specific, no keyword stuffing.
- Before assuming a feature from the original brief is missing, check `README.md` and the admin menu first.

## 16. Do NOT

- Do not add frameworks, package managers, databases, or paid services.
- Do not invent business data, reviews, ratings, projects or coordinates.
- Do not write JSON files by hand in code or hand-edit `data/backups/`, `*.lock`, `*.tmp`.
- Do not commit secrets or runtime/PII data (see `.gitignore` below).
- Do not edit `.min` assets directly, or leave stale `.min` files behind source edits.
- Do not run formatters or mass renames across the repo, and do not change unrelated files.
- Do not remove security checks (CSRF, honeypot, lockout, upload validation, deny rules) to make something "work".

## 17. Git hygiene (suggested `.gitignore`)

```gitignore
# runtime / private data (contains password hashes and visitor details)
data/users.json
data/attempts.json
data/inquiries.json
data/submissions.json
data/activity.json
data/backups/
data/*.lock
data/*.tmp
data/*.bak
# uploads are content, not code (keep the folder and its .htaccess if present)
uploads/*
!uploads/.htaccess
# OS / editor
.DS_Store
Thumbs.db
.vscode/
.idea/
```
`data/businesses.json`, `blogs.json`, `categories.json`, `pages.json`, `navigation.json`, `theme-settings.json`, `seo-settings.json` and `settings.json` are site content/config; whether they live in git or only on the server is the owner's decision – do not change that arrangement without asking.

## 18. Working style for the agent

- Read the relevant code first; describe your plan briefly; then make the smallest change that solves the task.
- Prefer existing helpers and patterns over new abstractions. Match the surrounding code style (compact procedural PHP, `e()` for output, helper-based forms).
- State clearly what you changed, what you tested, and anything you could not test. If something is ambiguous or risky (data loss, deleting content, security), ask first.
- Update this file and `README.md` when you change architecture, routes, data fields or workflows.
