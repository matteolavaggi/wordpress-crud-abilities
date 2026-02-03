<?php
/**
 * Search abilities.
 *
 * @package WordPress_CRUD_Abilities
 */

declare(strict_types=1);

add_action('wp_abilities_api_init', function () {

    // ========================================
    // GLOBAL SEARCH
    // ========================================
    wp_register_ability('wcrud/search', [
        'label'       => __('Search Content', 'wordpress-crud-abilities'),
        'description' => __('Search across posts, pages, and custom post types.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'query' => [
                    'type'        => 'string',
                    'description' => 'Search query',
                    'minLength'   => 2,
                ],
                'post_type' => [
                    'type'        => 'array',
                    'items'       => ['type' => 'string'],
                    'default'     => ['post', 'page'],
                    'description' => 'Post types to search in',
                ],
                'post_status' => [
                    'type'        => 'string',
                    'default'     => 'publish',
                    'description' => 'Post status to filter by',
                ],
                'posts_per_page' => [
                    'type'        => 'integer',
                    'default'     => 10,
                    'minimum'     => 1,
                    'maximum'     => 50,
                    'description' => 'Number of results to return',
                ],
                'paged' => [
                    'type'        => 'integer',
                    'default'     => 1,
                    'minimum'     => 1,
                    'description' => 'Page number for pagination',
                ],
                'orderby' => [
                    'type'        => 'string',
                    'default'     => 'relevance',
                    'description' => 'Order by (relevance, date, title)',
                ],
            ],
            'required' => ['query'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $args = [
                's'              => $input['query'],
                'post_type'      => $input['post_type'] ?? ['post', 'page'],
                'post_status'    => $input['post_status'] ?? 'publish',
                'posts_per_page' => $input['posts_per_page'] ?? 10,
                'paged'          => $input['paged'] ?? 1,
            ];

            if (isset($input['orderby']) && $input['orderby'] !== 'relevance') {
                $args['orderby'] = $input['orderby'];
            }

            $query = new WP_Query($args);
            $results = [];

            foreach ($query->posts as $post) {
                $results[] = [
                    'ID'          => $post->ID,
                    'post_title'  => $post->post_title,
                    'post_type'   => $post->post_type,
                    'post_status' => $post->post_status,
                    'post_date'   => $post->post_date,
                    'excerpt'     => wp_trim_words(strip_tags($post->post_content), 30),
                    'permalink'   => get_permalink($post->ID),
                    'author'      => get_the_author_meta('display_name', $post->post_author),
                ];
            }

            return [
                'query'       => $input['query'],
                'results'     => $results,
                'total'       => (int) $query->found_posts,
                'total_pages' => (int) $query->max_num_pages,
                'current_page' => $input['paged'] ?? 1,
            ];
        },
        'permission_callback' => '__return_true',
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
    // LIST POST TYPES
    // ========================================
    wp_register_ability('wcrud/list-post-types', [
        'label'       => __('List Post Types', 'wordpress-crud-abilities'),
        'description' => __('Retrieve all registered post types.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'public' => [
                    'type'        => 'boolean',
                    'default'     => true,
                    'description' => 'Only show public post types',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $args = [];
            
            if (isset($input['public'])) {
                $args['public'] = $input['public'];
            }

            $post_types = get_post_types($args, 'objects');

            return [
                'post_types' => array_map(fn($pt) => [
                    'name'         => $pt->name,
                    'label'        => $pt->label,
                    'singular'     => $pt->labels->singular_name,
                    'description'  => $pt->description,
                    'public'       => $pt->public,
                    'hierarchical' => $pt->hierarchical,
                    'has_archive'  => $pt->has_archive,
                    'supports'     => get_all_post_type_supports($pt->name),
                    'taxonomies'   => get_object_taxonomies($pt->name),
                    'rest_base'    => $pt->rest_base ?: $pt->name,
                ], $post_types),
                'total' => count($post_types),
            ];
        },
        'permission_callback' => fn() => current_user_can('read'),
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
    // GET SITE HEALTH
    // ========================================
    wp_register_ability('wcrud/get-site-health', [
        'label'       => __('Get Site Health', 'wordpress-crud-abilities'),
        'description' => __('Retrieve basic site health and statistics.', 'wordpress-crud-abilities'),
        'category'    => 'settings',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'detailed' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Include detailed statistics',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            global $wpdb;

            $data = [
                'wordpress_version' => get_bloginfo('version'),
                'php_version'       => phpversion(),
                'mysql_version'     => $wpdb->db_version(),
                'site_url'          => get_site_url(),
                'is_ssl'            => is_ssl(),
                'is_multisite'      => is_multisite(),
                'timezone'          => get_option('timezone_string') ?: 'UTC',
                'memory_limit'      => WP_MEMORY_LIMIT,
                'max_upload_size'   => size_format(wp_max_upload_size()),
                'counts' => [
                    'posts'      => (int) wp_count_posts()->publish,
                    'pages'      => (int) wp_count_posts('page')->publish,
                    'comments'   => (int) wp_count_comments()->approved,
                    'users'      => (int) count_users()['total_users'],
                    'categories' => (int) wp_count_terms('category'),
                    'tags'       => (int) wp_count_terms('post_tag'),
                ],
            ];

            if (!empty($input['detailed'])) {
                $data['detailed'] = [
                    'post_statuses' => (array) wp_count_posts(),
                    'page_statuses' => (array) wp_count_posts('page'),
                    'comment_statuses' => (array) wp_count_comments(),
                    'users_by_role' => count_users()['avail_roles'],
                    'db_prefix' => $wpdb->prefix,
                    'debug_mode' => defined('WP_DEBUG') && WP_DEBUG,
                    'script_debug' => defined('SCRIPT_DEBUG') && SCRIPT_DEBUG,
                    'cron_disabled' => defined('DISABLE_WP_CRON') && DISABLE_WP_CRON,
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
});
