# KCS Knowledgebase (WordPress Plugin)

A WordPress knowledgebase plugin structured around **Knowledge-Centered Success (KCS®)** article workflows (`Issue`, `Environment`, `Cause`, `Resolution`, and `Keywords`), WordPress post revisions, and an admin list table tailored for reviewing recent edits and flagged articles.

> **Attribution:** KCS® is a registered service mark of the Consortium for Service Innovation™. This open-source plugin is an independent community project and is not officially endorsed by, certified by, or affiliated with the Consortium for Service Innovation.

## Key Features

* **Structured KCS Article Fields:** Organizes support and operational knowledge into clear `Issue`, `Environment`, `Cause`, and `Resolution` sections along with keywords.
* **Front-End & Admin Editing:** Supports creating and editing KCS articles with clean media handling and WordPress revision tracking.
* **Audit & Review Visibility:** Includes native WordPress revisions (with side-by-side diff and restore support) plus a sortable **Last Modified** column and flagged-article filtering in `wp-admin`.
* **WordPress Standards Focused:** Built to follow WordPress coding, escaping, sanitization, and internationalization practices.

## Installation

1. Upload the `dm-kcs-kb` directory to `/wp-content/plugins/` (or install via ZIP in **Plugins $\rightarrow$ Add New $\rightarrow$ Upload Plugin**).
2. Activate **KCS Knowledgebase** in the WordPress **Plugins** screen.
3. Configure your knowledgebase settings under **KCS Articles $\rightarrow$ Settings**.

## Contributing & Pull Requests

Contributions, bug reports, and pull requests are welcome:

1. Fork the repository and create a feature or fix branch from `main`.
2. Test your changes in WordPress and verify there are no PHP errors, warnings, or WordPress coding-standard / Plugin Check regressions.
3. Open a pull request against `main` with a clear description of what changed and how you tested it.

Maintainers review all pull requests before merging into `main`.

## License

This plugin is licensed under the **GPL v2 or later** (`GPL-2.0-or-later`), matching WordPress's license model.