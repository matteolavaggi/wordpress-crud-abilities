=== WordPress CRUD Abilities ===
Contributors: matteolavaggi
Tags: abilities, mcp, crud, api, ai, automation, agents
Requires at least: 6.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Content CRUD abilities for the WordPress Abilities API — manage posts, pages, media, users, and more from AI agents. No official WP alternative yet.

== Description ==

WordPress provides the Abilities API (register, discover, execute) and an MCP Adapter to expose abilities to AI tools. It does **not** yet ship an official package of content-management CRUD abilities.

WordPress CRUD Abilities fills that gap with **40** ready-to-use `wcrud/*` abilities so agents can manage your site through normal WordPress capabilities.

**Requires:** [Abilities API](https://github.com/WordPress/abilities-api)
**Optional:** [MCP Adapter](https://github.com/WordPress/mcp-adapter) for Model Context Protocol

**Features:**

* Full CRUD for posts, pages, categories, and users
* Navigation menus: list menus, get items, fetch linked pages
* Media list/get/update/delete
* Tags create/list/delete, taxonomy discovery
* Site settings and options
* Global search, post types, site health
* Permission-aware callbacks
* MCP-ready (`mcp.public` meta)
* Markdown post content when Jetpack Markdown is enabled

**40 abilities:**

* 5 posts · 5 pages · 3 menus · 4 media · 8 taxonomies · 7 users · 5 settings · 3 utilities

== Installation ==

1. Install and activate Abilities API: https://github.com/WordPress/abilities-api
2. Upload `wordpress-crud-abilities` to `/wp-content/plugins/`
3. Activate the plugin in WordPress
4. (Optional) Install MCP Adapter and configure your MCP client

== Frequently Asked Questions ==

= Why do I need this if WordPress has an Abilities API? =

The Abilities API is the framework. Core does not currently provide a complete official set of content CRUD abilities. This plugin registers those abilities so AI agents have something concrete to call.

= What is MCP? =

MCP (Model Context Protocol) connects AI assistants to external tools. With MCP Adapter, registered abilities become tools for Claude, Cursor, ChatGPT, and similar clients.

= Is MCP Adapter required? =

No. Abilities work with the Abilities API alone (PHP/REST). MCP Adapter is only needed to expose them over MCP.

= Is this secure? =

Yes. Each ability checks WordPress capabilities. Use a dedicated Application Password user with least privilege for agents.

= Do I need Jetpack for Markdown? =

No. Jetpack Markdown is optional; if enabled, post content can be submitted as Markdown.

== Changelog ==

= 1.1.0 =
* Menus: list-menus, get-menu, get-menu-pages (menu → fetch linked pages)
* 40 abilities total

= 1.0.0 =
* Initial release
* 37 CRUD abilities for posts, pages, media, users, taxonomies, settings, and utilities
* MCP-ready meta flags
* Markdown support via Jetpack when available

== Upgrade Notice ==

= 1.1.0 =
Adds navigation menu abilities for SEO/profile init workflows.

= 1.0.0 =
Initial release.
