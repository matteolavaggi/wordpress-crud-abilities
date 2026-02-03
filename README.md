# WordPress CRUD Abilities

Standard CRUD (Create, Read, Update, Delete) abilities for WordPress content management. Works with the [Abilities API](https://github.com/WordPress/abilities-api) and [MCP Adapter](https://github.com/WordPress/mcp-adapter) plugins.

## Description

This plugin provides a complete set of WordPress content management abilities that can be exposed via MCP (Model Context Protocol) for AI agent integration. It allows AI assistants like Claude, ChatGPT, or other MCP-compatible agents to manage WordPress content programmatically.

## Requirements

- WordPress 6.8 or later
- PHP 7.4 or later
- [Abilities API](https://github.com/WordPress/abilities-api) plugin
- [MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin (optional, for MCP exposure)

## Installation

1. Install and activate the [Abilities API](https://github.com/WordPress/abilities-api) plugin
2. Download this plugin and upload to `/wp-content/plugins/wordpress-crud-abilities/`
3. Activate through the WordPress admin panel
4. (Optional) Install [MCP Adapter](https://github.com/WordPress/mcp-adapter) to expose abilities via MCP

## Available Abilities

### Posts (5 abilities)
| Ability | Description |
|---------|-------------|
| `wcrud/list-posts` | List posts with filtering and pagination |
| `wcrud/get-post` | Get a single post by ID |
| `wcrud/create-post` | Create a new post (supports Markdown) |
| `wcrud/update-post` | Update an existing post |
| `wcrud/delete-post` | Delete or trash a post |

### Pages (5 abilities)
| Ability | Description |
|---------|-------------|
| `wcrud/list-pages` | List pages with hierarchy |
| `wcrud/get-page` | Get a single page by ID |
| `wcrud/create-page` | Create a new page |
| `wcrud/update-page` | Update an existing page |
| `wcrud/delete-page` | Delete or trash a page |

### Media (4 abilities)
| Ability | Description |
|---------|-------------|
| `wcrud/list-media` | List media library items |
| `wcrud/get-media` | Get media details |
| `wcrud/update-media` | Update media metadata |
| `wcrud/delete-media` | Delete media permanently |

### Taxonomies (8 abilities)
| Ability | Description |
|---------|-------------|
| `wcrud/list-categories` | List all categories |
| `wcrud/create-category` | Create a new category |
| `wcrud/update-category` | Update a category |
| `wcrud/delete-category` | Delete a category |
| `wcrud/list-tags` | List all tags |
| `wcrud/create-tag` | Create a new tag |
| `wcrud/delete-tag` | Delete a tag |
| `wcrud/list-taxonomies` | List registered taxonomies |

### Users (8 abilities)
| Ability | Description |
|---------|-------------|
| `wcrud/list-users` | List users with role filtering |
| `wcrud/get-user` | Get user by ID |
| `wcrud/get-current-user` | Get authenticated user |
| `wcrud/create-user` | Create a new user |
| `wcrud/update-user` | Update user profile |
| `wcrud/delete-user` | Delete a user |
| `wcrud/list-roles` | List available roles |

### Settings (5 abilities)
| Ability | Description |
|---------|-------------|
| `wcrud/get-site-settings` | Get site configuration |
| `wcrud/update-site-settings` | Update site settings |
| `wcrud/get-option` | Get a WordPress option |
| `wcrud/update-option` | Update a WordPress option |
| `wcrud/delete-option` | Delete a WordPress option |

### Search & Utilities (3 abilities)
| Ability | Description |
|---------|-------------|
| `wcrud/search` | Global content search |
| `wcrud/list-post-types` | List registered post types |
| `wcrud/get-site-health` | Get site health statistics |

## MCP Integration

When used with the MCP Adapter plugin, all abilities are automatically exposed via MCP.

### VS Code Configuration

1. Open VS Code Settings (JSON) or edit `~/.vscode/mcp.json` (Windows: `%APPDATA%\Code\User\mcp.json`)
2. Add the following configuration:

```json
{
  "servers": {
    "wordpress": {
      "command": "npx",
      "args": ["-y", "@automattic/mcp-wordpress-remote@latest"],
      "env": {
        "WP_API_URL": "https://your-site.com/wp-json/mcp/mcp-adapter-default-server",
        "WP_API_USERNAME": "your-wordpress-username",
        "WP_API_PASSWORD": "your-application-password"
      }
    }
  }
}
```

3. Replace the placeholder values:
   - `WP_API_URL`: Your WordPress site URL + `/wp-json/mcp/mcp-adapter-default-server`
   - `WP_API_USERNAME`: WordPress username with appropriate permissions
   - `WP_API_PASSWORD`: Application password (generate from WordPress Admin → Users → Profile → Application Passwords)

4. Restart VS Code or reload the MCP server

### Claude Desktop Configuration

Edit `claude_desktop_config.json`:

```json
{
  "mcpServers": {
    "wordpress": {
      "command": "npx",
      "args": ["-y", "@automattic/mcp-wordpress-remote@latest"],
      "env": {
        "WP_API_URL": "https://your-site.com/wp-json/mcp/mcp-adapter-default-server",
        "WP_API_USERNAME": "your-wordpress-username",
        "WP_API_PASSWORD": "your-application-password"
      }
    }
  }
}
```

## Markdown Support

When [Jetpack](https://jetpack.com/) with Markdown enabled is installed, post content supports full Markdown syntax:

- Headings (`#`, `##`, `###`)
- **Bold** and *italic* text
- Lists (ordered and unordered)
- Code blocks with syntax highlighting
- Blockquotes
- Tables
- Links and images

## Security

All abilities respect WordPress capabilities and permissions:
- Read abilities require appropriate read permissions
- Create/Update abilities require edit permissions  
- Delete abilities require delete permissions
- Settings abilities require `manage_options` capability

## Hooks & Filters

### Filter: Modify ability registration
```php
add_filter('wp_register_ability_args', function($args, $name) {
    if (strpos($name, 'wcrud/') === 0) {
        // Modify WCRUD abilities
    }
    return $args;
}, 10, 2);
```

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## License

GPL-2.0-or-later
