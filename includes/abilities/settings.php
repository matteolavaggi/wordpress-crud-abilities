<?php
/**
 * Settings abilities.
 *
 * @package WordPress_CRUD_Abilities
 */

declare(strict_types=1);

add_action('wp_abilities_api_init', function () {

    // ========================================
    // GET SITE SETTINGS
    // ========================================
    wp_register_ability('wcrud/get-site-settings', [
        'label'       => __('Get Site Settings', 'wordpress-crud-abilities'),
        'description' => __('Retrieve WordPress site settings (title, tagline, URLs, timezone, etc.).', 'wordpress-crud-abilities'),
        'category'    => 'settings',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'include_plugins' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Include active plugins list',
                ],
                'include_theme' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Include active theme info',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $data = [
                'site_title'        => get_bloginfo('name'),
                'site_tagline'      => get_bloginfo('description'),
                'site_url'          => get_bloginfo('url'),
                'home_url'          => home_url(),
                'admin_url'         => admin_url(),
                'admin_email'       => get_bloginfo('admin_email'),
                'language'          => get_bloginfo('language'),
                'charset'           => get_bloginfo('charset'),
                'timezone'          => get_option('timezone_string') ?: 'UTC',
                'gmt_offset'        => get_option('gmt_offset'),
                'date_format'       => get_option('date_format'),
                'time_format'       => get_option('time_format'),
                'start_of_week'     => (int) get_option('start_of_week'),
                'posts_per_page'    => (int) get_option('posts_per_page'),
                'default_category'  => (int) get_option('default_category'),
                'wordpress_version' => get_bloginfo('version'),
                'php_version'       => phpversion(),
                'is_multisite'      => is_multisite(),
                'permalink_structure' => get_option('permalink_structure'),
            ];

            if (!empty($input['include_plugins'])) {
                if (!function_exists('get_plugins')) {
                    require_once ABSPATH . 'wp-admin/includes/plugin.php';
                }
                $active_plugins = get_option('active_plugins', []);
                $all_plugins = get_plugins();
                $data['active_plugins'] = array_map(function ($plugin_file) use ($all_plugins) {
                    return [
                        'file'    => $plugin_file,
                        'name'    => $all_plugins[$plugin_file]['Name'] ?? $plugin_file,
                        'version' => $all_plugins[$plugin_file]['Version'] ?? 'unknown',
                    ];
                }, $active_plugins);
            }

            if (!empty($input['include_theme'])) {
                $theme = wp_get_theme();
                $data['active_theme'] = [
                    'name'       => $theme->get('Name'),
                    'version'    => $theme->get('Version'),
                    'author'     => $theme->get('Author'),
                    'template'   => $theme->get_template(),
                    'stylesheet' => $theme->get_stylesheet(),
                    'is_child'   => $theme->parent() !== false,
                ];
            }

            return $data;
        },
        'permission_callback' => fn() => current_user_can('manage_options'),
        'meta' => [
            'annotations' => [
                'readonly'    => true,
                'destructive' => false,
                'idempotent'  => true,
            ],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ],
    ]);

    // ========================================
    // UPDATE SITE SETTINGS
    // ========================================
    wp_register_ability('wcrud/update-site-settings', [
        'label'       => __('Update Site Settings', 'wordpress-crud-abilities'),
        'description' => __('Update basic WordPress site settings.', 'wordpress-crud-abilities'),
        'category'    => 'settings',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'site_title' => [
                    'type'        => 'string',
                    'description' => 'Site title (blogname)',
                ],
                'site_tagline' => [
                    'type'        => 'string',
                    'description' => 'Site tagline (blogdescription)',
                ],
                'admin_email' => [
                    'type'        => 'string',
                    'format'      => 'email',
                    'description' => 'Administrator email',
                ],
                'timezone' => [
                    'type'        => 'string',
                    'description' => 'Timezone string (e.g., Europe/Rome)',
                ],
                'date_format' => [
                    'type'        => 'string',
                    'description' => 'Date format string',
                ],
                'time_format' => [
                    'type'        => 'string',
                    'description' => 'Time format string',
                ],
                'posts_per_page' => [
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => 100,
                    'description' => 'Posts per page',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $updated = [];

            if (isset($input['site_title'])) {
                update_option('blogname', sanitize_text_field($input['site_title']));
                $updated['site_title'] = $input['site_title'];
            }
            if (isset($input['site_tagline'])) {
                update_option('blogdescription', sanitize_text_field($input['site_tagline']));
                $updated['site_tagline'] = $input['site_tagline'];
            }
            if (isset($input['admin_email'])) {
                update_option('admin_email', sanitize_email($input['admin_email']));
                $updated['admin_email'] = $input['admin_email'];
            }
            if (isset($input['timezone'])) {
                // Validate timezone against PHP's list
                $valid_timezones = timezone_identifiers_list();
                if (in_array($input['timezone'], $valid_timezones, true) || $input['timezone'] === '') {
                    update_option('timezone_string', $input['timezone']);
                    $updated['timezone'] = $input['timezone'];
                } else {
                    return new WP_Error('invalid_timezone', __('Invalid timezone', 'wordpress-crud-abilities'));
                }
            }
            if (isset($input['date_format'])) {
                // Sanitize date format - allow only safe characters
                $date_format = preg_replace('/[^a-zA-Z0-9\s\-\/\.,:]/', '', $input['date_format']);
                update_option('date_format', $date_format);
                $updated['date_format'] = $date_format;
            }
            if (isset($input['time_format'])) {
                // Sanitize time format - allow only safe characters
                $time_format = preg_replace('/[^a-zA-Z0-9\s\-\/\.,:]/', '', $input['time_format']);
                update_option('time_format', $time_format);
                $updated['time_format'] = $time_format;
            }
            if (isset($input['posts_per_page'])) {
                update_option('posts_per_page', (int) $input['posts_per_page']);
                $updated['posts_per_page'] = $input['posts_per_page'];
            }

            if (empty($updated)) {
                return new WP_Error('no_changes', __('No settings were provided to update', 'wordpress-crud-abilities'));
            }

            return [
                'updated' => $updated,
                'message' => __('Settings updated successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('manage_options'),
        'meta' => [
            'annotations' => [
                'readonly'    => false,
                'destructive' => false,
                'idempotent'  => true,
            ],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ],
    ]);

    // ========================================
    // GET OPTION
    // ========================================
    wp_register_ability('wcrud/get-option', [
        'label'       => __('Get Option', 'wordpress-crud-abilities'),
        'description' => __('Retrieve a WordPress option value by name.', 'wordpress-crud-abilities'),
        'category'    => 'settings',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'name' => [
                    'type'        => 'string',
                    'description' => 'Option name to retrieve',
                ],
            ],
            'required' => ['name'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $value = get_option($input['name'], null);

            if ($value === null) {
                return new WP_Error('option_not_found', __('Option not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            return [
                'name'  => $input['name'],
                'value' => $value,
            ];
        },
        'permission_callback' => fn() => current_user_can('manage_options'),
        'meta' => [
            'annotations' => [
                'readonly'    => true,
                'destructive' => false,
                'idempotent'  => true,
            ],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ],
    ]);

    // ========================================
    // UPDATE OPTION
    // ========================================
    wp_register_ability('wcrud/update-option', [
        'label'       => __('Update Option', 'wordpress-crud-abilities'),
        'description' => __('Update or create a WordPress option.', 'wordpress-crud-abilities'),
        'category'    => 'settings',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'name' => [
                    'type'        => 'string',
                    'description' => 'Option name',
                ],
                'value' => [
                    'description' => 'Option value (can be any type)',
                ],
                'autoload' => [
                    'type'        => 'boolean',
                    'default'     => true,
                    'description' => 'Whether to autoload the option',
                ],
            ],
            'required' => ['name', 'value'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            // Prevent updating critical options
            $protected = ['siteurl', 'home', 'active_plugins', 'template', 'stylesheet'];
            
            if (in_array($input['name'], $protected, true)) {
                return new WP_Error('protected_option', __('This option cannot be modified directly', 'wordpress-crud-abilities'));
            }

            $autoload = ($input['autoload'] ?? true) ? 'yes' : 'no';
            $result = update_option($input['name'], $input['value'], $autoload);

            return [
                'name'    => $input['name'],
                'updated' => $result,
                'message' => $result 
                    ? __('Option updated successfully', 'wordpress-crud-abilities')
                    : __('Option value unchanged', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('manage_options'),
        'meta' => [
            'annotations' => [
                'readonly'    => false,
                'destructive' => false,
                'idempotent'  => true,
            ],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ],
    ]);

    // ========================================
    // DELETE OPTION
    // ========================================
    wp_register_ability('wcrud/delete-option', [
        'label'       => __('Delete Option', 'wordpress-crud-abilities'),
        'description' => __('Delete a WordPress option.', 'wordpress-crud-abilities'),
        'category'    => 'settings',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'name' => [
                    'type'        => 'string',
                    'description' => 'Option name to delete',
                ],
            ],
            'required' => ['name'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            // Prevent deleting critical options
            $protected = ['siteurl', 'home', 'blogname', 'admin_email', 'active_plugins', 'template', 'stylesheet'];
            
            if (in_array($input['name'], $protected, true)) {
                return new WP_Error('protected_option', __('This option cannot be deleted', 'wordpress-crud-abilities'));
            }

            $result = delete_option($input['name']);

            if (!$result) {
                return new WP_Error('delete_failed', __('Failed to delete option (may not exist)', 'wordpress-crud-abilities'));
            }

            return [
                'name'    => $input['name'],
                'deleted' => true,
                'message' => __('Option deleted successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('manage_options'),
        'meta' => [
            'annotations' => [
                'readonly'    => false,
                'destructive' => true,
                'idempotent'  => true,
            ],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ],
    ]);
});
