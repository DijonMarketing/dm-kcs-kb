=== KCS Knowledgebase ===

Contributors: dijonmarketing

Tags: knowledgebase, kcs, support, documentation, helpdesk

Requires at least: 6.2

Tested up to: 7.1

Requires PHP: 7.4

Stable tag: 1.0.0

License: GPLv2 or later

License URI: https://www.gnu.org/licenses/gpl-2.0.html



Build a Knowledge-Centered Success (KCS v6) knowledgebase in WordPress with structured Issue, Environment, Cause, and Resolution articles.



== Description ==



**KCS Knowledgebase** turns WordPress into a disciplined, standards-aligned **Knowledge-Centered Success (KCS® v6)** repository designed for support teams, engineers, and self-service customers.



Rather than treating documentation as a static blog, KCS Knowledgebase structures every article around the four core KCS diagnostic sections—**Issue**, **Environment**, **Cause**, and **Resolution**—and empowers support staff to capture, flag, and improve knowledge directly in the flow of work.



= Key Features =



* **Structured KCS® v6 Article Model (`dm-kcs-kb`):** Dedicated Custom Post Type with customizable labels and required-field validation for **Issue**, **Environment**, **Cause**, and **Resolution**, plus hierarchical **Categories** and normalized **Keywords**.

* **Front-End Authoring & Real-Time Flagging (`[dm_kcs_kb_add]` & `[dm_kcs_kb_edit]`):** Automatically provisions front-end submission and editing pages on activation with restricted rich-text toolbars, category/keyword autocomplete, and one-click AJAX **Flag for Review** toggles.

* **Per-Article Screenshot Organization (`/kcs-articles/{id}/`):** Front-end media uploads automatically route into dedicated per-article subdirectories (`/wp-content/uploads/kcs-articles/{article-id}/`) and include a **KCS Folder** filter in the WordPress Media Library.

* **Role-Based KCS Permissions:** Registers four purpose-built KCS roles out of the box—**KCS Contributor**, **KCS Editor**, **KCS Coach**, and **KCS Admin**—mapped to granular article capabilities.

* **Click-to-Copy Article ID & Slug-Proof Permalinks:** Every article header displays a clickable **Article ID** (copies the integer ID) and a **Permanent Link (`🔗`)** icon (copies the slug-proof `?p={id}` URL) for rapid CRM ticket linking and customer phone/chat support.

* **Relevance-Scored Related Articles & Incoming Links Widgets:** Includes **KCS Related Articles** (scored across shared Environment terms, Keywords, and Categories) and **KCS Incoming Links** (backlink discovery across articles).

* **Portable CSV & Media ZIP Import/Export:** Export your entire knowledgebase as a standalone CSV or a self-contained `.zip` package bundling `kcs-articles.csv` alongside every article's `/images/{article-id}/` folder for zero-broken-link migrations.

* **Theme-Agnostic & WordPress 7.0 Ready:** Ships with clean fallback single and archive templates for both Classic and Block Themes, exposes structured fields via the WordPress REST API, and registers WordPress 7.0+ Abilities API endpoints.



== Installation ==



1. Upload the `dm-kcs-kb` folder to the `/wp-content/plugins/` directory, or install the plugin ZIP directly via **Plugins > Add New > Upload Plugin** in WordPress.

2. Activate **KCS Knowledgebase** through the **Plugins** screen in WordPress.

3. Upon activation, the plugin automatically creates the **Submit KCS Article** (`/submit-article/`) and **Edit KCS Article** (`/edit-article/`) front-end authoring pages and registers the KCS user roles.

4. Navigate to **KCS Articles > Settings** to customize field labels, required fields, archive slug (default: `/articles/`), and metadata display options.

5. (Optional) Add the **KCS Related Articles** and **KCS Incoming Links** widgets to your sidebar under **Appearance > Widgets**.



== Frequently Asked Questions ==



= Does this plugin work with any WordPress theme? =

Yes. KCS Knowledgebase includes responsive single and archive templates that automatically adapt to both Classic Themes and modern Block Themes (Full Site Editing), and also supports theme-level template overrides (`single-dm-kcs-kb.php` and `archive-dm-kcs-kb.php`).



= How do support agents upload screenshots without cluttering the main Media Library? =

When agents click **Add Media** inside the front-end `[dm_kcs_kb_add]` or `[dm_kcs_kb_edit]` forms, uploads are automatically stored inside `/wp-content/uploads/kcs-articles/{article-id}/`, scoped to that article in the modal, and filterable by article folder inside **Media > Library**.



= Can I migrate articles with screenshots between staging and production sites? =

Yes. Under **KCS Articles > Settings > CSV & Media Import / Export**, use **Export Full Package (CSV + Images ZIP)** to download a portable archive containing both the CSV data and all per-article image folders. Importing that ZIP on another site automatically restores the articles and localizes all images into the new site's Media Library.



= What KCS user roles are created? =

The plugin registers **KCS Contributor** (create and edit own articles), **KCS Editor** (edit others' articles), **KCS Coach** (publish and validate articles), and **KCS Admin** (full KCS administration and settings access), while also granting full KCS capabilities to WordPress **Administrators**.



== Screenshots ==



1. Structured KCS Article view with Issue, Environment, Cause, Resolution, click-to-copy Article ID, and Related Articles sidebar.

2. Front-end KCS Article editor with per-article screenshot uploads and real-time Flag for Review toggle.

3. KCS Articles Settings dashboard with customizable KCS section labels and validation rules.

4. Portable CSV and Media ZIP Import/Export manager.



== Changelog ==



= 1.0.0 =

* Initial public release.

* Added `dm-kcs-kb` Custom Post Type with `dm-kcs-kb-categories` and `dm-kcs-kb-tags` taxonomies.

* Added `[dm_kcs_kb_add]` and `[dm_kcs_kb_edit]` front-end authoring shortcodes with automatic page provisioning on activation.

* Added hierarchical KCS roles (`kcs_contributor`, `kcs_editor`, `kcs_coach`, `kcs_admin`).

* Added per-article screenshot directory routing (`/kcs-articles/{id}/`) and Media Library folder filtering.

* Added real-time AJAX article flagging (`_dm_kcs_kb_flagged`) and wp-admin list table columns/filters.

* Added KCS Related Articles and KCS Incoming Links sidebar widgets.

* Added portable CSV and ZIP + Media Import/Export engine.

* Added WordPress REST API meta registration and WordPress 7.0 Abilities API search mapping.



== Upgrade Notice ==



= 1.0.0 =

Initial stable release of KCS Knowledgebase.