# Contributing

Thanks for helping improve WordPress CRUD Abilities.

## Scope

This plugin registers content-management abilities (`wcrud/*`) on top of the WordPress Abilities API. Prefer small, permission-safe abilities with clear input/output schemas.

## Development

1. Clone into `wp-content/plugins/wordpress-crud-abilities`
2. Activate **Abilities API** and this plugin
3. Add or change abilities under `includes/abilities/`
4. Register categories in `includes/categories.php` when needed

## Ability guidelines

- Namespace: `wcrud/<action>`
- Always set a `permission_callback` using WordPress capabilities
- Provide `input_schema` / output shape agents can rely on
- Set MCP meta when the ability should be public to adapters:

```php
'meta' => [
    'show_in_rest' => true,
    'mcp' => ['public' => true],
],
```

- Prefer WordPress APIs (`wp_insert_post`, `get_users`, …) over raw SQL

## Docs

Update `README.md`, `readme.txt`, and `CHANGELOG.md` when you add or remove abilities. Keep the ability count accurate.

## Pull requests

- One focused change per PR
- Describe the ability or bugfix in the PR body
- Note any new required capabilities
