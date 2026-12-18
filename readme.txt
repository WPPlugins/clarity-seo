=== Clarity SEO – Lightweight AI SEO, llms.txt, Schema & Rank Tracker ===
Contributors: aacers
Donate link: https://pluginjoy.com/plugins/clarity-seo/
Tags: llms-txt, ai-seo, rank-tracker, aeo, schema
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 2.9.9
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight SEO plugin with llms.txt generator, AI Search Score, Schema JSON-LD, XML sitemap, 301 redirects & free Search Console rank tracker.

== Description ==

**Clarity SEO** is a lightweight SEO, AEO (Answer Engine Optimization), and GEO (Generative Engine Optimization) plugin built for both Google Search and AI answer engines like ChatGPT, Claude, Gemini, and Perplexity. Get an automatic `llms.txt` generator, AI crawler `robots.txt` rules, live 0–100 AI Search Score and SEO Score, Schema.org JSON-LD markup, dynamic XML sitemap, 301 redirects, 404 monitor, and a free 5-keyword Google Search Console rank tracker — with **zero frontend JavaScript or CSS** and zero external API calls on visitor page loads.

Most SEO suites weigh down your admin and fill your dashboard with upsell banners. Clarity SEO focuses on clean, fast technical SEO and AI search readiness: inline SVG charts, a dedicated database table for 404 logs, and one-click migration from Yoast SEO or Rank Math so you can switch cleanly without losing your existing metadata.

= Why Choose Clarity SEO? =

* **Zero frontend JavaScript or CSS** — emits clean HTML meta tags and JSON-LD only, keeping Core Web Vitals fast.
* **Built for AI SEO, AEO & GEO** — automatic `/llms.txt` endpoint (llmstxt.org standard), AI crawler `robots.txt` rules, and a live per-post AI Search Score.
* **Free 5-keyword Rank Tracker & Search Console Dashboard** — auto-detects Google Site Kit (or connects via OAuth2 token) to display live clicks, impressions, CTR, positions, and 30-day sparklines inside wp-admin.
* **Complete technical SEO toolkit** — Schema.org JSON-LD, dynamic XML sitemap, 31-point site audit, 301 redirects, 404 monitor, readability, image alt SEO, and breadcrumbs.
* **One-click SEO migration** — batch import meta titles, descriptions, and focus keywords from Yoast SEO or Rank Math without overwriting existing Clarity SEO fields.
* **WooCommerce ready** — SEO metabox on products, Product schema support, and automatic sitemap inclusion.

= AI Search, AEO & GEO Features (Free) =

* **Automatic llms.txt Generator** — serves a structured, up-to-date `/llms.txt` file following the `llmstxt.org` specification, listing your site summary, top pages, recent posts with excerpts, and sitemap URL (works automatically even before permalinks are flushed).
* **AI Crawler robots.txt Rules** — explicitly welcomes major AI search crawlers (`GPTBot`, `ChatGPT-User`, `OAI-SearchBot`, `ClaudeBot`, `Claude-Web`, `anthropic-ai`, `PerplexityBot`, `Perplexity-User`, `Google-Extended`, `Applebot-Extended`, `Bytespider`, and `CCBot`) and references your `/llms.txt` endpoint; fully filterable via `clarity_seo_allow_ai_crawlers`.
* **Live Dual Scoring: SEO Score + AI Search Score (0–100)** — every post and page shows two inline SVG donut meters in the editor sidebar: classic on-page SEO checks (9 checks) alongside AI citation-readiness checks (9 checks covering Schema.org, plain-English summary, question-style headings, H2 structure, lists, external citations, word-count sweet spot, author byline, and content recency).
* **AI Search Readiness Audit Check** — verifies `/llms.txt` availability and AI crawler rules as part of the 31-point Full-Site SEO Audit.

= Free Search Console Dashboard & 5-Keyword Rank Tracker =

* **Google Site Kit Auto-Detection** — if Google Site Kit is connected to Search Console, Clarity SEO reads live Search Analytics data automatically with no API keys or manual OAuth setup (manual OAuth2 access token mode is also available for developers).
* **Search Performance Trends** — inline SVG dual-line chart for Clicks and Impressions across 7d, 28d, 3m, 6m, 12m, and 16m date ranges, with period-over-period percentage deltas and Top Keywords, Top Pages, and Top Countries tables (cached 6 hours).
* **Free 5-Keyword Rank Tracker** — track up to 5 target keywords daily via WP-Cron, storing 30 days of average position history with inline SVG trend sparklines and position-change indicators.

= Core Technical & On-Page SEO Features (Free) =

* **Per-Page Meta Tags, Open Graph & Twitter Cards** — automatic title, description, canonical URL (removes duplicate WordPress core canonical tags), Open Graph tags, and Twitter Card tags with full manual overrides per post, page, or product.
* **Document Title Integration** — sets your custom meta title via `document_title_parts` cleanly.
* **Live Google SERP Preview** — real-time Desktop and Mobile Google search result preview right inside the editor, with green/orange/red character counters.
* **Schema.org JSON-LD Markup** — structured data for `WebPage`, `Article`, `BlogPosting`, `NewsArticle`, `FAQPage` (auto-extracted from heading + paragraph blocks), `VideoObject`, `LocalBusiness`, `Organization`, and `Product`, plus multiple schema types per page and individual schema toggles.
* **Dynamic XML Sitemap** — serves `/sitemap.xml` with public post types, taxonomy terms, image tags, video tags, and Google News tags; automatically disables duplicate core `/wp-sitemap.xml` and excludes noindexed pages.
* **31-Point Full-Site SEO Audit** — automated checklist covering HTTPS, permalinks, sitemap, `robots.txt`, `/llms.txt`, alt tags, full-site meta title/description coverage, canonical tags, duplicate titles, content length, keyword density, internal/external links, readability, GSC connection, schema, local SEO, redirects, 404s, and Setup Wizard status, with one-click filtered post lists.
* **301 Redirect Manager** — create exact-path or validated regex 301 redirects directly in Settings.
* **404 Monitor** — logs 404 hits, timestamps, referrers, and user agents in a dedicated custom database table (zero `wp_options` bloat), with bot/scanner filtering, CSV export, and automatic 30-day cleanup.
* **Readability, Focus Keywords & Internal Links** — Flesch-Kincaid readability score, focus keyword density indicator, related-post internal linking suggestions, and a color-coded SEO Score column in the Posts and Pages list.
* **Image SEO** — optional auto-generated alt text on upload plus a batch find-and-replace tool (up to 500 images per batch).
* **Breadcrumbs, Local SEO & Bulk Meta Tools** — Schema.org `BreadcrumbList` shortcode (`[clarity_seo_breadcrumbs]`), LocalBusiness address & geo coordinates, 3-step Setup Wizard, Conflict Detector (alerts if another SEO plugin is active), and one-click bulk generation for missing meta titles and descriptions.
* **23 Built-in UI Languages** — fast `.l10n.php` and `.mo` translations included across 24 languages total (including English).

= Clarity SEO Pro (Optional) =

Need automated AI writing and cross-LLM brand tracking? **[Clarity SEO Pro](https://pluginjoy.com/plugins/clarity-seo/)** adds optional cloud AI features with monthly included credits (no third-party API keys required):

* **AI Meta Suggestions (Pro)** — generate click-optimized meta titles and descriptions inside the editor.
* **AI Visibility Tracker (Pro)** — monitor how your brand and site appear across ChatGPT, Claude, Gemini, and Perplexity for target queries with weekly reports.
* **Expanded Rank Tracker (Pro)** — track up to 100 keywords with 12-month history, hourly refreshes, and rank-drop alerts.
* **Advanced Schema Pack (Pro)** — Recipe, HowTo, Event, Course, Job, and Software schema types.
* **Multi-language SEO & WooCommerce SEO Pro (Pro)** — hreflang automation, dynamic product variables, and variant-aware Product schema.
* **Priority support & 30-day money-back guarantee** — [view full Pro details](https://pluginjoy.com/plugins/clarity-seo/).

= Compatibility =

* WordPress 5.8 through 7.2 and PHP 7.4 through 8.4
* Gutenberg Block Editor and Classic Editor
* WooCommerce product SEO metabox, Product schema, and XML sitemap
* Developer filters: `clarity_seo_metabox_post_types`, `clarity_seo_allow_ai_crawlers`, `clarity_seo_sitemap_limit`

== External Services ==

Clarity SEO adds zero external scripts or API requests on visitor frontend page loads. Two optional external services are available strictly inside wp-admin when explicitly enabled by a site administrator:

1. **Google Search Console API (`www.googleapis.com` and `searchconsole.googleapis.com`)**
   * **What it is used for:** Displays Search Analytics performance data (clicks, impressions, CTR, average position), URL inspection verdicts, and daily position updates for the optional free 5-keyword rank tracker inside wp-admin.
   * **What data is sent and when:** Active only if you connect Google Site Kit's Search Console module or manually save a Google OAuth2 access token and Search Console property URL under **Clarity SEO → Settings → Search Console**. When active, wp-admin requests and scheduled daily rank-tracker cron runs transmit your configured property URL, OAuth2 bearer token, requested date ranges, and inspected URLs to Google's APIs. Results are cached locally as WordPress transients.
   * **Policies:** [Google Privacy Policy](https://policies.google.com/privacy) · [Google Terms of Service](https://policies.google.com/terms)

2. **PluginJoy Newsletter Subscription (`https://pluginjoy.com/wp-json/pluginjoy/v1/subscribe`)**
   * **What it is used for:** An optional, one-time, permanently dismissible wp-admin sign-up form offering an AI SEO checklist and occasional product updates.
   * **What data is sent and when:** Strictly opt-in. Nothing is sent on plugin activation, normal usage, dismissal, or frontend visits. Only if an administrator explicitly submits the form by clicking **Subscribe me**, the plugin sends the entered email address, source identifier (`clarity-seo-plugin-optin`), and site URL (`home_url()`) to `pluginjoy.com`.
   * **Policies:** [PluginJoy Privacy Policy](https://pluginjoy.com/privacy/) · [PluginJoy Terms of Service](https://pluginjoy.com/terms/)

== Installation ==

1. Go to **Plugins → Add New**, search for **Clarity SEO**, and click **Install Now**, then **Activate**.
2. Open **Clarity SEO → Setup Wizard** to enter your organization details, logo URL, social profiles, and defaults.
3. Visit `yourdomain.com/llms.txt` and `yourdomain.com/sitemap.xml` to verify your AI search index and XML sitemap are live.
4. Go to **Clarity SEO → SEO Audit** to run the 31-point site checkup, or **Clarity SEO → Settings → Search Console** to view live Search Console data and configure your 5 free tracked keywords.
5. Edit any post, page, or product to review your SEO Score, AI Search Score, and live Google SERP preview.

== Frequently Asked Questions ==

= Does Clarity SEO automatically generate an llms.txt file? =

Yes. Upon activation, Clarity SEO automatically serves a structured `llms.txt` file at `yourdomain.com/llms.txt` following the `llmstxt.org` standard. It includes your site name, tagline, canonical URL, top-level pages, recent posts with excerpts, and a link to your XML sitemap — and works automatically even before you flush WordPress permalinks.

= How does Clarity SEO help with AI SEO, AEO, and GEO? =

Clarity SEO prepares your content for Answer Engine Optimization (AEO) and Generative Engine Optimization (GEO) across ChatGPT, Claude, Gemini, and Perplexity in three free ways: it serves an automatic `/llms.txt` site index, configures virtual `robots.txt` rules welcoming major AI search crawlers (customizable via the `clarity_seo_allow_ai_crawlers` filter), and scores every post in the editor with a 0–100 **AI Search Score** checking Schema.org markup, plain-English summaries, question-style headings, structured H2 sections, lists, external citations, word count, author E-E-A-T signals, and recency.

= How does the free Google Search Console keyword rank tracker work? =

Under **Clarity SEO → Settings → Search Console**, Clarity SEO automatically detects an active Google Site Kit Search Console connection (or lets developers enter an OAuth2 token manually). Inside the **Rank tracker** tab, you can track up to 5 keywords for free. A daily WP-Cron task pulls average positions, clicks, and impressions from Search Console, stores 30 days of history, and renders an inline SVG trend sparkline for each keyword.

= Does Clarity SEO slow down my website or add frontend bloat? =

No. Clarity SEO loads zero frontend JavaScript and zero frontend CSS. On visitor requests, it only outputs clean HTML meta tags, canonical tags, and JSON-LD structured data. Admin assets load strictly on Clarity SEO and post-editor screens, all charts use pure inline SVG without external chart libraries, and 404 logs live in a dedicated database table to avoid `wp_options` bloat.

= Can I migrate from Yoast SEO or Rank Math without losing rankings? =

Yes. Go to **Clarity SEO → Settings → Tools → Import SEO Data**, select Yoast SEO or Rank Math, and click **Import Now**. Clarity SEO imports your existing meta titles, meta descriptions, and focus keywords in safe batches of 100 without overwriting any Clarity SEO fields you have already customized. A built-in Conflict Detector also warns you when another SEO plugin is active so you do not output duplicate tags.

= What Schema.org JSON-LD types and WooCommerce SEO features are included free? =

The free plugin outputs JSON-LD structured data for `WebPage`, `Article`, `BlogPosting`, `NewsArticle`, `FAQPage` (automatically parsed from heading + paragraph blocks), `VideoObject`, `Organization`, `LocalBusiness` (address and geo coordinates), `Product`, and `BreadcrumbList` via the `[clarity_seo_breadcrumbs]` shortcode. Multiple schema types can be assigned per page, individual types can be toggled in Settings, and WooCommerce products get the full SEO metabox, Product schema, and automatic XML sitemap inclusion.

= Does Clarity SEO include 301 redirects, a 404 monitor, and an XML sitemap? =

Yes, all three are included in the free plugin. The **301 Redirect Manager** supports exact URLs and validated regex rules. The **404 Monitor** logs broken URLs in a dedicated database table with bot/scanner filtering, CSV export, and automatic 30-day cleanup. The **Dynamic XML Sitemap** at `/sitemap.xml` includes public post types, taxonomy terms, images, video, and Google News tags, automatically disables WordPress core's duplicate `/wp-sitemap.xml`, and excludes noindexed posts.

== Screenshots ==

1. Clarity SEO Dashboard — at-a-glance 6-point SEO health status, `/llms.txt` AI search visibility card, Search Console mini-summary, and Quick Optimize tool.
2. Dual SEO Score and AI Search Score checklist — live 0–100 citation-readiness checks for Google, ChatGPT, Claude, Gemini, and Perplexity.
3. 3-step Setup Wizard — quick guided onboarding for Organization schema, Open Graph defaults, contact details, social profiles, and Local SEO.
4. 31-point Full-Site SEO Audit — filterable Pass, Warning, and Fail checks including `/llms.txt` and AI crawler readiness with one-click fix links.
5. Post Editor Metabox — live SEO Score and AI Search Score donuts, character counters, and Desktop/Mobile Google SERP preview.
6. Live Google Search Console Dashboard — Site Kit / OAuth2 integration with 7d–16m inline SVG Clicks and Impressions trend charts and period deltas.
7. Free 5-Keyword Rank Tracker — daily Search Console position tracking with 30-day history, rank deltas, and inline SVG sparklines.
8. Tabbed Settings — General, Schema & Local SEO, Search Console, 301 Redirects, 404 Monitor, and Yoast SEO / Rank Math import in one clean interface.

== Changelog ==

= 2.9.9 =
* **SEO & AI Search Documentation:** Updated plugin metadata, description, and FAQs to accurately document all free features including the `/llms.txt` generator, AI crawler `robots.txt` rules, live AI Search Score, Free 5-keyword Rank Tracker, Google Site Kit Search Console dashboard, and 31-point SEO audit. Removed outdated package-size wording in favor of accurate zero frontend JS/CSS architecture details.
* **Compliance & External Services Disclosure:** Added dedicated `External Services` section disclosing Google Search Console API usage and the optional wp-admin newsletter subscription endpoint (`pluginjoy.com`) with privacy and terms links.
* **Admin & Review Prompt Hygiene:** Enforced a genuine 7-day + active-usage gate for the optional review notice (removed activation-time backfill, eager bypass, and post-editor metabox review injection), switched to honest review wording without pre-selected ratings alongside a Support Forum link, and added zero-nag Support/Rate links in plugin row meta and Clarity SEO admin footers.
* **Package & Asset Cleanup:** Removed redundant raw `.po` source files from `trunk/languages/` (keeping fast `.l10n.php`, `.mo`, and `.pot` files across all 23 languages) and refreshed all 8 WordPress.org screenshots to clean Free v2.9.9 views.

= 2.9.8 =
* **Compatibility:** Tested and verified compatible with WordPress 7.2.

= 2.9.7 =
* **New:** Complete native translations for 23 languages (24 incl. English: NL, DE, FR, ES, IT, PT-BR, JA, PL, KO, ZH-CN, ZH-TW, TR, SV, DA, NB, FI, CS, ID, VI, RU, RO, UK, AR) with fast WordPress 6.5+ `.l10n.php` files and updated `.pot` catalog.
* **Improved:** Full WordPress 7.2 i18n compatibility (`Domain Path: /languages` and `init` textdomain loading).

= 2.9.6 =
* **Fixed (Critical UI):** Restored SEO Score and AI Search Score SVG donut charts in the post editor metabox (replaced `wp_kses_post` with a dedicated `clarity_seo_svg_kses()` allowlist so `<svg>`, `<circle>`, and `<text>` elements render cleanly).
* **Fixed (Cron Crash):** Guarded `is_plugin_active()` in Site Kit GSC integration, Settings, and Conflict Detector so background WP-Cron rank-tracker runs never hit an undefined function fatal error.
* **Fixed:** Setup Wizard completion check in SEO Audit now reads `clarity_seo_wizard_complete` accurately, and Setup Wizard textarea sanitization preserves multi-line addresses and descriptions.
* **Fixed:** Dashboard GSC shortcut card now recognizes Google Site Kit Search Console connections, and XML sitemap `<news:name>` is properly XML-escaped with exact `/sitemap.xml` path matching and safe batch limits.
* **New:** Added `/llms.txt` & AI Search Readiness check (#31) to the SEO Audit dashboard plus automatic `/llms.txt` path fallback even before permalinks are flushed.
* **Security:** Added `JSON_HEX_TAG | JSON_HEX_AMP` to JSON-LD output (`schema.php` & `local-seo.php`), CSV formula-injection neutralization to 404 CSV exports (`database.php`), missing `current_user_can( 'manage_options' )` guards on Setup Wizard save and AJAX dismissal handlers, and replaced hardcoded `sslverify => false` with WordPress's `https_local_ssl_verify` filter.
* **Improved:** Automatically hides all Free upgrade links, cards, and rank-tracker promos when `CLARITY_SEO_PRO_VERSION` is active; removed external site-URL query parameter from upgrade links; scoped review notice strictly to Clarity SEO screens (WordPress.org Guideline #11); unscheduled `clarity_seo_rank_daily` on deactivation.
* **Improved:** Updated all Pro URLs to `https://pluginjoy.com/plugins/clarity-seo/`, added `mbstring` fallbacks and PHP 8.4 null-safety, and verified WordPress 7.2 compatibility.

= 2.9.2 =
* **Hotfix:** Fixed PHP Fatal Error in rank-tracker.php when saving tracked keywords on PHP 7.4+.

= 2.9.1 =
* **Improved:** Added optional in-plugin email opt-in notice on Clarity SEO admin pages and refined admin UI notices.

= 2.9.0 =
* **New:** Live Google Search Console dashboard via Google Site Kit with 7d–16m SVG click/impression chart and Top Keywords, Pages, and Countries tables.
* **New:** Free 5-keyword Rank Tracker with daily updates and 30-day inline SVG sparklines.
* **New:** Dual scoring system (SEO Score + AI Search Score) and live Desktop/Mobile SERP preview in the post editor.
* **New:** Closed-loop 30+ point SEO audit, Conflict Detector, unified hero header, tabbed Settings, and 3-step Setup Wizard.

= 2.8.7 =
* **New:** Automatic `/llms.txt` endpoint (llmstxt.org standard) and AI search crawler rules in `robots.txt` (`clarity_seo_allow_ai_crawlers` filter).
* **Fixed:** Removed duplicate WordPress core canonical tag and disabled core `/wp-sitemap.xml` so `/sitemap.xml` is canonical.

= 2.6.0 =
* **New:** Google SERP preview in metabox, SEO Score column in post lists, Quick Optimize bulk meta generator, schema toggles, full Rank Math import, and inline Redirect Manager UI.

= 2.4.0 =
* **New:** Per-post noindex/nofollow, Schema BreadcrumbList support, Open Graph and Twitter Card enhancements, and SEO Audit improvements.

= 2.3.0 =
* **Performance:** Dedicated custom database table for 404 logs, batched settings, and regex redirect validation.

= 1.1 =
* Initial release.

== Upgrade Notice ==

= 2.9.9 =
Cleaner admin review & privacy hygiene, mandatory external services disclosures, smaller package size with `.l10n.php`/`.mo` translations retained, and updated AI SEO documentation.

= 2.9.6 =
Recommended update: fixes metabox SVG score donuts, prevents WP-Cron fatal error when Site Kit is active, adds /llms.txt AI-readiness audit check, hardens JSON-LD & CSV export security, and verifies WordPress 7.2 / PHP 8.4 compatibility.
