=== Clarity SEO ===
Contributors: aacers
Tags: seo, schema, meta tags, sitemap, robots.txt
Tested up to: 6.9
Stable tag: 2.2.4
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight free SEO plugin with meta tags, schema markup, dynamic sitemap, robots.txt, readability analysis, focus keywords, redirects, image SEO, local SEO, and more — all without bloat.

== Description ==

Lightweight SEO plugin: meta tags, schema markup, dynamic sitemap, robots.txt, readability scoring, focus keywords, redirects, image SEO

Clarity SEO is a lightweight WordPress SEO plugin delivering essential tools in under 100KB. Customize per-page meta tags (title, description, keywords, Open Graph), add rich Schema.org markup (20+ types), generate dynamic XML sitemaps with images/video/news support, manage virtual robots.txt, analyze readability, optimize focus keywords, handle advanced redirects, auto-improve image alts, add local business schema, track keywords via GSC, and more.

Key Features:
* **Per-Page Meta & OG Tags** — Auto-fill from title/excerpt/content + manual override in Gutenberg sidebar.
* **Advanced Schema** — WebPage, Article, FAQPage, VideoObject, LocalBusiness, Product + custom types.
* **Readability Score** — Real-time Flesch-Kincaid in editor (aim for 60+).
* **Focus Keywords** — Up to 5 per post with density tips + internal linking suggestions.
* **Dynamic Sitemap** — `/sitemap.xml` with priorities, changefreq, images, video/news tags.
* **Redirect Manager** — 301 redirects with regex support + 404 logging/monitoring.
* **Image SEO** — Auto alt/title on upload + bulk find/replace.
* **Local SEO** — Business address + geo coordinates schema.
* **GSC Integration** — Fetch top pages and URL index status (requires valid OAuth2 access token).
* **Keyword Tracking** — Position history + weekly email reports (GSC-based).
* **SEO Audit** — 30+ point checklist under Tools.
* **Breadcrumbs** — Shortcode `[clarity_seo_breadcrumbs]` with schema.
* **Setup Wizard** — Quick onboarding for globals (logo, social, contact).

== Installation ==

1. Upload the `clarity-seo` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Run the Setup Wizard at Settings → SEO Wizard.
4. Configure global options at Settings → SEO Optimizer.
5. Edit posts/pages — the Clarity SEO metabox appears automatically.

== Frequently Asked Questions ==

= Does it support WooCommerce? =
Yes — metabox on products, schema on product pages, sitemap includes products.

= How accurate is the readability score? =
Uses Flesch-Kincaid Grade Level formula. Aim for 60–70 for good readability. It's approximate; always refine manually.

= Can I add custom post types? =
Yes — use the `seo_schema_add_metabox` filter to extend supported types.

= Does it conflict with Yoast/Rank Math? =
Priority 1 output helps, but disable duplicate meta/schema in other plugins.

= How do I set up GSC integration? =
Add a valid OAuth2 access token (not just API key) in settings. Full setup guide available in Pro version.

== Screenshots ==

1. SEO Metabox with Readability & Focus Keywords (Gutenberg)
2. Global Settings Page with Redirects & Bulk Tools
3. Generated Schema Markup (validated in Google Rich Results Test)
4. Dynamic `/sitemap.xml` Output Example

== Changelog ==

= 2.2.4 =
* Fixed Google Search Console endpoints (correct v3 searchanalytics + v1 inspection paths).
* Added transient caching to GSC API calls (quota-friendly).
* Improved bulk image alt replace: limited to 500 images, added success/error notices.
* Bumped version and updated readme.

= 2.2.3 =
* Updated readme.txt.

= 2.2 =
* Expanded features: More schema types, advanced tools, integrations.

= 2.1 =
* Added SEO Audit dashboard (Tools > SEO Audit).
* Basic GSC integration (fetch errors/index status).
* Expanded schema to 16+ types via metabox.
* Internal linking suggestions.
* Bug fixes for blank editors.

= 2.0 =
* Added readability analysis (Flesch-Kincaid).
* Focus keywords with density tips.
* New redirect manager (301/404).
* WooCommerce support.
* 2025 compatibility bump.

= 1.3 =
* Global organization settings.
* Improved FAQ schema parsing.
* Text domain for translations.
* Enhanced sitemap (changefreq/images).

= 1.2 =
* Fixed Gutenberg JS dependencies.
* Better OG image fallbacks.

= 1.1 =
* Initial release.

== Upgrade Notice ==

= 2.2.4 =
Important GSC API fixes + bulk image processing safety. No data loss — backup recommended before update.
