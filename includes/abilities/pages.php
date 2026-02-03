<?php
/**
 * Pages abilities.
 *
 * @package WordPress_CRUD_Abilities
 */

declare(strict_types=1);

add_action('wp_abilities_api_init', function () {

    // ========================================
    // LIST PAGES
    // ========================================
    wp_register_ability('wcrud/list-pages', [
        'label'       => __('List Pages', 'wordpress-crud-abilities'),
        'description' => __('Retrieve a list of pages with optional filtering and pagination.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'post_status' => [
                    'type'    => 'string',
                    'default' => 'publish',
                    'description' => 'Page status (publish, draft, pending, private, trash, any)',
                ],
                'posts_per_page' => [
                    'type'    => 'integer',
                    'default' => 10,
                    'minimum' => -1,
                    'maximum' => 100,
                    'description' => 'Number of pages to retrieve (-1 for all)',
                ],
                'paged' => [
                    'type'    => 'integer',
                    'default' => 1,
                    'minimum' => 1,
                    'description' => 'Page number for pagination',
                ],
                'orderby' => [
                    'type'    => 'string',
                    'default' => 'menu_order',
                    'description' => 'Field to order by (menu_order, date, title, modified)',
                ],
                'order' => [
                    'type'    => 'string',
                    'enum'    => ['ASC', 'DESC'],
                    'default' => 'ASC',
                ],
                'parent' => [
                    'type'        => 'integer',
                    'description' => 'Parent page ID (0 for top-level pages only)',
                ],
                'search' => [
                    'type'        => 'string',
                    'description' => 'Search keyword',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $args = [
                'post_type'      => 'page',
                'post_status'    => $input['post_status'] ?? 'publish',
                'posts_per_page' => $input['posts_per_page'] ?? 10,
                'paged'          => $input['paged'] ?? 1,
                'orderby'        => $input['orderby'] ?? 'menu_order',
                'order'          => $input['order'] ?? 'ASC',
            ];

            if (isset($input['parent'])) {
                $args['post_parent'] = $input['parent'];
            }
            if (!empty($input['search'])) {
                $args['s'] = $input['search'];
            }

            $query = new WP_Query($args);
            $pages = [];

            foreach ($query->posts as $page) {
                $pages[] = [
                    'ID'          => $page->ID,
                    'post_title'  => $page->post_title,
                    'post_status' => $page->post_status,
                    'post_parent' => (int) $page->post_parent,
                    'menu_order'  => (int) $page->menu_order,
                    'permalink'   => get_permalink($page->ID),
                    'template'    => get_page_template_slug($page->ID),
                ];
            }

            return [
                'pages'       => $pages,
                'total'       => (int) $query->found_posts,
                'total_pages' => (int) $query->max_num_pages,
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
    // GET PAGE
    // ========================================
    wp_register_ability('wcrud/get-page', [
        'label'       => __('Get Page', 'wordpress-crud-abilities'),
        'description' => __('Retrieve a single page by ID with full content and hierarchy information.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'The page ID to retrieve',
                    'minimum'     => 1,
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $page = get_post($input['id']);

            if (!$page || $page->post_type !== 'page') {
                return new WP_Error('page_not_found', __('Page not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            // Get children pages
            $children = get_children([
                'post_parent' => $page->ID,
                'post_type'   => 'page',
                'post_status' => 'publish',
            ]);

            return [
                'ID'             => $page->ID,
                'post_title'     => $page->post_title,
                'post_content'   => $page->post_content,
                'post_excerpt'   => $page->post_excerpt,
                'post_status'    => $page->post_status,
                'post_date'      => $page->post_date,
                'post_modified'  => $page->post_modified,
                'post_parent'    => (int) $page->post_parent,
                'parent_title'   => $page->post_parent ? get_the_title($page->post_parent) : null,
                'menu_order'     => (int) $page->menu_order,
                'template'       => get_page_template_slug($page->ID),
                'permalink'      => get_permalink($page->ID),
                'featured_image' => get_the_post_thumbnail_url($page->ID, 'full'),
                'children'       => array_map(fn($child) => [
                    'id'    => $child->ID,
                    'title' => $child->post_title,
                ], $children),
                'meta'           => get_post_meta($page->ID),
            ];
        },
        'permission_callback' => fn($input) => current_user_can('read_post', $input['id'] ?? 0),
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
    // CREATE PAGE
    // ========================================
    wp_register_ability('wcrud/create-page', [
        'label'       => __('Create Page', 'wordpress-crud-abilities'),
        'description' => __('Create a new page with title, content, parent, and template.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'post_title' => [
                    'type'        => 'string',
                    'description' => 'The page title',
                ],
                'post_content' => [
                    'type'        => 'string',
                    'description' => 'The page content (HTML or Markdown supported)',
                ],
                'post_excerpt' => [
                    'type'        => 'string',
                    'description' => 'The page excerpt',
                ],
                'post_status' => [
                    'type'        => 'string',
                    'enum'        => ['publish', 'draft', 'pending', 'private'],
                    'default'     => 'draft',
                    'description' => 'The page status',
                ],
                'post_parent' => [
                    'type'        => 'integer',
                    'description' => 'Parent page ID (0 for top-level)',
                    'default'     => 0,
                ],
                'menu_order' => [
                    'type'        => 'integer',
                    'description' => 'Menu order for page ordering',
                    'default'     => 0,
                ],
                'page_template' => [
                    'type'        => 'string',
                    'description' => 'Page template file to use',
                ],
                'meta_input' => [
                    'type'        => 'object',
                    'description' => 'Key-value pairs of page meta',
                ],
            ],
            'required' => ['post_title'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $post_data = [
                'post_title'   => sanitize_text_field($input['post_title']),
                'post_content' => wp_kses_post($input['post_content'] ?? ''),
                'post_excerpt' => sanitize_textarea_field($input['post_excerpt'] ?? ''),
                'post_status'  => $input['post_status'] ?? 'draft',
                'post_type'    => 'page',
                'post_parent'  => $input['post_parent'] ?? 0,
                'menu_order'   => $input['menu_order'] ?? 0,
            ];

            if (!empty($input['meta_input'])) {
                $post_data['meta_input'] = $input['meta_input'];
            }

            $page_id = wp_insert_post($post_data, true);

            if (is_wp_error($page_id)) {
                return $page_id;
            }

            // Set page template if provided
            if (!empty($input['page_template'])) {
                update_post_meta($page_id, '_wp_page_template', $input['page_template']);
            }

            return [
                'id'        => $page_id,
                'permalink' => get_permalink($page_id),
                'edit_link' => get_edit_post_link($page_id, 'raw'),
                'message'   => __('Page created successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('publish_pages'),
        'meta' => [
            'annotations' => [
                'readonly'    => false,
                'destructive' => false,
                'idempotent'  => false,
            ],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ],
    ]);

    // ========================================
    // UPDATE PAGE
    // ========================================
    wp_register_ability('wcrud/update-page', [
        'label'       => __('Update Page', 'wordpress-crud-abilities'),
        'description' => __('Update an existing page by ID.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'The page ID to update',
                    'minimum'     => 1,
                ],
                'post_title' => [
                    'type'        => 'string',
                    'description' => 'The new page title',
                ],
                'post_content' => [
                    'type'        => 'string',
                    'description' => 'The new page content',
                ],
                'post_excerpt' => [
                    'type'        => 'string',
                    'description' => 'The new page excerpt',
                ],
                'post_status' => [
                    'type'        => 'string',
                    'enum'        => ['publish', 'draft', 'pending', 'private', 'trash'],
                    'description' => 'The new page status',
                ],
                'post_parent' => [
                    'type'        => 'integer',
                    'description' => 'New parent page ID',
                ],
                'menu_order' => [
                    'type'        => 'integer',
                    'description' => 'New menu order',
                ],
                'page_template' => [
                    'type'        => 'string',
                    'description' => 'New page template',
                ],
                'meta_input' => [
                    'type'        => 'object',
                    'description' => 'Key-value pairs of page meta to update',
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $page = get_post($input['id']);

            if (!$page || $page->post_type !== 'page') {
                return new WP_Error('page_not_found', __('Page not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $post_data = ['ID' => $input['id']];

            if (isset($input['post_title'])) {
                $post_data['post_title'] = sanitize_text_field($input['post_title']);
            }
            if (isset($input['post_content'])) {
                $post_data['post_content'] = wp_kses_post($input['post_content']);
            }
            if (isset($input['post_excerpt'])) {
                $post_data['post_excerpt'] = sanitize_textarea_field($input['post_excerpt']);
            }
            if (isset($input['post_status'])) {
                $post_data['post_status'] = $input['post_status'];
            }
            if (isset($input['post_parent'])) {
                $post_data['post_parent'] = $input['post_parent'];
            }
            if (isset($input['menu_order'])) {
                $post_data['menu_order'] = $input['menu_order'];
            }
            if (!empty($input['meta_input'])) {
                $post_data['meta_input'] = $input['meta_input'];
            }

            $result = wp_update_post($post_data, true);

            if (is_wp_error($result)) {
                return $result;
            }

            // Update page template if provided
            if (isset($input['page_template'])) {
                update_post_meta($input['id'], '_wp_page_template', $input['page_template']);
            }

            return [
                'id'        => $result,
                'permalink' => get_permalink($result),
                'message'   => __('Page updated successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn($input) => current_user_can('edit_page', $input['id'] ?? 0),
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
    // DELETE PAGE
    // ========================================
    wp_register_ability('wcrud/delete-page', [
        'label'       => __('Delete Page', 'wordpress-crud-abilities'),
        'description' => __('Delete a page by ID. Can move to trash or permanently delete.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'The page ID to delete',
                    'minimum'     => 1,
                ],
                'force' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'If true, permanently delete. If false, move to trash.',
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $page = get_post($input['id']);

            if (!$page || $page->post_type !== 'page') {
                return new WP_Error('page_not_found', __('Page not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $force = $input['force'] ?? false;
            $result = wp_delete_post($input['id'], $force);

            if (!$result) {
                return new WP_Error('delete_failed', __('Failed to delete page', 'wordpress-crud-abilities'));
            }

            return [
                'id'      => $input['id'],
                'deleted' => true,
                'trashed' => !$force,
                'message' => $force 
                    ? __('Page permanently deleted', 'wordpress-crud-abilities')
                    : __('Page moved to trash', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn($input) => current_user_can('delete_page', $input['id'] ?? 0),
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
