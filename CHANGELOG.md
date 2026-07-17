# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-07-17

### Added
- **Menus** (3): `wcrud/list-menus`, `wcrud/get-menu`, `wcrud/get-menu-pages`
- `get-menu-pages` resolves a nav menu and fetches up to N linked pages (for SEO planner init)

### Changed
- Ability count **37 → 40**

## [Unreleased]

### Changed
- Rewrote GitHub README and `readme.txt` to clarify positioning: Abilities API + MCP Adapter are official; content CRUD abilities are not yet shipped by WordPress
- Corrected ability counts (37 total; 7 user abilities)
- Added `CONTRIBUTING.md`

## [1.0.0] - 2026-01-26

### Added
- Initial release — **37** content CRUD abilities (`wcrud/*`)
- **Posts** (5): list-posts, get-post, create-post, update-post, delete-post
- **Pages** (5): list-pages, get-page, create-page, update-page, delete-page
- **Media** (4): list-media, get-media, update-media, delete-media
- **Taxonomies** (8): categories CRUD, tags list/create/delete, list-taxonomies
- **Users** (7): list-users, get-user, get-current-user, create-user, update-user, delete-user, list-roles
- **Settings** (5): get-site-settings, update-site-settings, get-option, update-option, delete-option
- **Utilities** (3): search, list-post-types, get-site-health
- MCP integration via `mcp.public` meta flag
- Full WordPress capabilities/permissions support
- Markdown content support (when Jetpack Markdown is enabled)
