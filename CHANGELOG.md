# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-01-26

### Added
- Initial release
- **Posts abilities**: list-posts, get-post, create-post, update-post, delete-post
- **Pages abilities**: list-pages, get-page, create-page, update-page, delete-page
- **Media abilities**: list-media, get-media, update-media, delete-media
- **Categories abilities**: list-categories, create-category, update-category, delete-category
- **Tags abilities**: list-tags, create-tag, delete-tag
- **Taxonomy abilities**: list-taxonomies
- **Users abilities**: list-users, get-user, get-current-user, create-user, update-user, delete-user, list-roles
- **Settings abilities**: get-site-settings, update-site-settings, get-option, update-option, delete-option
- **Utility abilities**: search, list-post-types, get-site-health
- MCP integration via `mcp.public` meta flag
- Full WordPress capabilities/permissions support
- Markdown content support (when Jetpack Markdown is enabled)
