=== WordPress CRUD Abilities ===
Contributors: matteolavaggi
Tags: abilities, mcp, crud, api, ai, automation
Requires at least: 6.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Standard CRUD abilities for WordPress content management via the Abilities API.

== Description ==

WordPress CRUD Abilities provides a complete set of content management abilities for WordPress. When combined with the Abilities API and MCP Adapter plugins, it enables AI assistants to manage your WordPress site programmatically.

**Features:**

* Full CRUD operations for Posts, Pages, Media, Categories, Tags, and Users
* Site settings management
* Global search functionality
* Markdown content support (with Jetpack)
* Secure permission-based access
* MCP (Model Context Protocol) compatible

**38 abilities included:**

* 5 Post abilities (list, get, create, update, delete)
* 5 Page abilities (list, get, create, update, delete)
* 4 Media abilities (list, get, update, delete)
* 8 Taxonomy abilities (categories & tags CRUD)
* 8 User abilities (list, get, create, update, delete, roles)
* 5 Settings abilities (site settings, options)
* 3 Utility abilities (search, post types, site health)

== Installation ==

1. Install and activate the Abilities API plugin from https://github.com/WordPress/abilities-api
2. Upload the `wordpress-crud-abilities` folder to `/wp-content/plugins/`
3. Activate the plugin through the 'Plugins' menu in WordPress
4. (Optional) Install MCP Adapter for MCP protocol support

== Frequently Asked Questions ==

= What is the Abilities API? =

The Abilities API is a WordPress framework for registering and executing discrete capabilities. It provides a standardized way to define functionality that can be discovered and invoked by AI agents and other systems.

= What is MCP? =

MCP (Model Context Protocol) is an open protocol for connecting AI assistants to external tools and data sources. With MCP Adapter, your WordPress abilities become available to AI assistants like Claude.

= Do I need Jetpack for Markdown? =

No, but if you have Jetpack with Markdown enabled, post content will be automatically converted from Markdown to HTML.

= Is this secure? =

Yes. All abilities respect WordPress capabilities. Users can only perform actions they have permission for. Create/update operations require appropriate edit capabilities, and settings require admin access.

== Changelog ==

= 1.0.0 =
* Initial release
* 38 CRUD abilities for posts, pages, media, users, taxonomies, and settings
* Full MCP compatibility
* Markdown support

== Upgrade Notice ==

= 1.0.0 =
Initial release.
