<?php
/**
 * Post CRUD abilities.
 *
 * @package WordPress_CRUD_Abilities
 */

declare(strict_types=1);

add_action('wp_abilities_api_init', function () {

    // ========================================
    // LIST POSTS
    // ========================================
    wp_register_ability('wcrud/list-posts', [
        'label'       => __('List Posts', 'wordpress-crud-abilities'),
        'description' => __('Retrieve a list of posts with optional filtering by status, category, author, and pagination.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'post_type' => [
                    'type'        => 'string',
                    'description' => 'Post type to retrieve (post, page, or custom post type)',
                    'default'     => 'post',
                ],
                'post_status' => [
                    'type'        => 'string',
                    'description' => 'Post status (publish, draft, pending, private, trash, any)',
                    'default'     => 'publish',
                ],
                'posts_per_page' => [
                    'type'        => 'integer',
                    'description' => 'Number of posts to retrieve (-1 for all)',
                    'default'     => 10,
                    'minimum'     => -1,
                    'maximum'     => 100,
                ],
                'paged' => [
                    'type'        => 'integer',
                    'description' => 'Page number for pagination',
                    'default'     => 1,
                    'minimum'     => 1,
                ],
                'orderby' => [
                    'type'        => 'string',
                    'description' => 'Field to order by (date, title, modified, ID, author, rand)',
                    'default'     => 'date',
                ],
                'order' => [
                    'type'        => 'string',
                    'enum'        => ['ASC', 'DESC'],
                    'default'     => 'DESC',
                ],
                'category' => [
                    'type'        => 'integer',
                    'description' => 'Category ID to filter by',
                ],
                'tag' => [
                    'type'        => 'string',
                    'description' => 'Tag slug to filter by',
                ],
                'author' => [
                    'type'        => 'integer',
                    'description' => 'Author ID to filter by',
                ],
                'search' => [
                    'type'        => 'string',
                    'description' => 'Search keyword',
                ],
            ],
            'additionalProperties' => false,
        ],
        'output_schema' => [
            'type'       => 'object',
            'properties' => [
                'posts' => [
                    'type'  => 'array',
                    'items' => [
                        'type'       => 'object',
                        'properties' => [
                            'ID'           => ['type' => 'integer'],
                            'post_title'   => ['type' => 'string'],
                            'post_content' => ['type' => 'string'],
                            'post_excerpt' => ['type' => 'string'],
                            'post_status'  => ['type' => 'string'],
                            'post_date'    => ['type' => 'string'],
                            'post_author'  => ['type' => 'integer'],
                            'permalink'    => ['type' => 'string'],
                        ],
                    ],
                ],
                'total'       => ['type' => 'integer'],
                'total_pages' => ['type' => 'integer'],
            ],
        ],
        'execute_callback' => function ($input) {
            // Validate post_type exists
            $post_type = $input['post_type'] ?? 'post';
            if (!post_type_exists($post_type)) {
                return new WP_Error('invalid_post_type', __('Invalid post type', 'wordpress-crud-abilities'));
            }

            // Validate orderby against allowed values
            $allowed_orderby = ['date', 'title', 'modified', 'ID', 'author', 'rand', 'menu_order', 'name'];
            $orderby = $input['orderby'] ?? 'date';
            if (!in_array($orderby, $allowed_orderby, true)) {
                $orderby = 'date';
            }

            $args = [
                'post_type'      => $post_type,
                'post_status'    => $input['post_status'] ?? 'publish',
                'posts_per_page' => $input['posts_per_page'] ?? 10,
                'paged'          => $input['paged'] ?? 1,
                'orderby'        => $orderby,
                'order'          => $input['order'] ?? 'DESC',
            ];

            if (!empty($input['category'])) {
                $args['cat'] = (int) $input['category'];
            }
            if (!empty($input['tag'])) {
                $args['tag'] = sanitize_title($input['tag']);
            }
            if (!empty($input['author'])) {
                $args['author'] = (int) $input['author'];
            }
            if (!empty($input['search'])) {
                $args['s'] = $input['search'];
            }

            $query = new WP_Query($args);
            $posts = [];

            foreach ($query->posts as $post) {
                $posts[] = [
                    'ID'           => $post->ID,
                    'post_title'   => $post->post_title,
                    'post_content' => $post->post_content,
                    'post_excerpt' => $post->post_excerpt,
                    'post_status'  => $post->post_status,
                    'post_date'    => $post->post_date,
                    'post_author'  => (int) $post->post_author,
                    'permalink'    => get_permalink($post->ID),
                ];
            }

            return [
                'posts'       => $posts,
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
    // GET SINGLE POST
    // ========================================
    wp_register_ability('wcrud/get-post', [
        'label'       => __('Get Post', 'wordpress-crud-abilities'),
        'description' => __('Retrieve a single post by ID with full content, meta, and taxonomy information.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'The post ID to retrieve',
                    'minimum'     => 1,
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $post = get_post($input['id']);

            if (!$post) {
                return new WP_Error('post_not_found', __('Post not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $categories = wp_get_post_categories($post->ID, ['fields' => 'all']);
            $tags = wp_get_post_tags($post->ID, ['fields' => 'all']);

            return [
                'ID'             => $post->ID,
                'post_title'     => $post->post_title,
                'post_content'   => $post->post_content,
                'post_excerpt'   => $post->post_excerpt,
                'post_status'    => $post->post_status,
                'post_type'      => $post->post_type,
                'post_date'      => $post->post_date,
                'post_modified'  => $post->post_modified,
                'post_author'    => (int) $post->post_author,
                'author_name'    => get_the_author_meta('display_name', $post->post_author),
                'permalink'      => get_permalink($post->ID),
                'featured_image' => get_the_post_thumbnail_url($post->ID, 'full'),
                'categories'     => array_map(fn($cat) => ['id' => $cat->term_id, 'name' => $cat->name, 'slug' => $cat->slug], $categories),
                'tags'           => array_map(fn($tag) => ['id' => $tag->term_id, 'name' => $tag->name, 'slug' => $tag->slug], $tags),
                'meta'           => get_post_meta($post->ID),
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
    // CREATE POST
    // ========================================
    wp_register_ability('wcrud/create-post', [
        'label'       => __('Create Post', 'wordpress-crud-abilities'),
        'description' => __('Create a new post with title, content, status, and taxonomy terms. Supports Markdown when Jetpack Markdown is enabled.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'post_title' => [
                    'type'        => 'string',
                    'description' => 'The post title',
                ],
                'post_content' => [
                    'type'        => 'string',
                    'description' => 'The post content (HTML or Markdown supported)',
                ],
                'post_excerpt' => [
                    'type'        => 'string',
                    'description' => 'The post excerpt',
                ],
                'post_status' => [
                    'type'        => 'string',
                    'enum'        => ['publish', 'draft', 'pending', 'private', 'future'],
                    'default'     => 'draft',
                    'description' => 'The post status',
                ],
                'post_type' => [
                    'type'        => 'string',
                    'default'     => 'post',
                    'description' => 'The post type (post, page, or custom post type)',
                ],
                'post_date' => [
                    'type'        => 'string',
                    'description' => 'The post date (Y-m-d H:i:s format)',
                ],
                'post_category' => [
                    'type'        => 'array',
                    'items'       => ['type' => 'integer'],
                    'description' => 'Array of category IDs',
                ],
                'tags_input' => [
                    'type'        => 'array',
                    'items'       => ['type' => 'string'],
                    'description' => 'Array of tag names or slugs',
                ],
                'meta_input' => [
                    'type'        => 'object',
                    'description' => 'Key-value pairs of post meta',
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
                'post_type'    => $input['post_type'] ?? 'post',
            ];

            if (!empty($input['post_date'])) {
                $post_data['post_date'] = $input['post_date'];
            }
            if (!empty($input['post_category'])) {
                $post_data['post_category'] = $input['post_category'];
            }
            if (!empty($input['tags_input'])) {
                $post_data['tags_input'] = $input['tags_input'];
            }
            if (!empty($input['meta_input'])) {
                $post_data['meta_input'] = $input['meta_input'];
            }

            $post_id = wp_insert_post($post_data, true);

            if (is_wp_error($post_id)) {
                return $post_id;
            }

            return [
                'id'        => $post_id,
                'permalink' => get_permalink($post_id),
                'edit_link' => get_edit_post_link($post_id, 'raw'),
                'message'   => __('Post created successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => function ($input) {
            $post_type = $input['post_type'] ?? 'post';
            $post_type_obj = get_post_type_object($post_type);
            return $post_type_obj && current_user_can($post_type_obj->cap->create_posts);
        },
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
    // UPDATE POST
    // ========================================
    wp_register_ability('wcrud/update-post', [
        'label'       => __('Update Post', 'wordpress-crud-abilities'),
        'description' => __('Update an existing post by ID. Only provided fields will be updated.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'The post ID to update',
                    'minimum'     => 1,
                ],
                'post_title' => [
                    'type'        => 'string',
                    'description' => 'The new post title',
                ],
                'post_content' => [
                    'type'        => 'string',
                    'description' => 'The new post content (HTML or Markdown supported)',
                ],
                'post_excerpt' => [
                    'type'        => 'string',
                    'description' => 'The new post excerpt',
                ],
                'post_status' => [
                    'type'        => 'string',
                    'enum'        => ['publish', 'draft', 'pending', 'private', 'trash'],
                    'description' => 'The new post status',
                ],
                'post_category' => [
                    'type'        => 'array',
                    'items'       => ['type' => 'integer'],
                    'description' => 'Array of category IDs',
                ],
                'tags_input' => [
                    'type'        => 'array',
                    'items'       => ['type' => 'string'],
                    'description' => 'Array of tag names or slugs',
                ],
                'meta_input' => [
                    'type'        => 'object',
                    'description' => 'Key-value pairs of post meta to update',
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $post = get_post($input['id']);

            if (!$post) {
                return new WP_Error('post_not_found', __('Post not found', 'wordpress-crud-abilities'), ['status' => 404]);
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
            if (!empty($input['post_category'])) {
                $post_data['post_category'] = $input['post_category'];
            }
            if (!empty($input['tags_input'])) {
                $post_data['tags_input'] = $input['tags_input'];
            }
            if (!empty($input['meta_input'])) {
                $post_data['meta_input'] = $input['meta_input'];
            }

            $result = wp_update_post($post_data, true);

            if (is_wp_error($result)) {
                return $result;
            }

            return [
                'id'        => $result,
                'permalink' => get_permalink($result),
                'message'   => __('Post updated successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn($input) => current_user_can('edit_post', $input['id'] ?? 0),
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
    // DELETE POST
    // ========================================
    wp_register_ability('wcrud/delete-post', [
        'label'       => __('Delete Post', 'wordpress-crud-abilities'),
        'description' => __('Delete a post by ID. Can move to trash or permanently delete.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'The post ID to delete',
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
            $post = get_post($input['id']);

            if (!$post) {
                return new WP_Error('post_not_found', __('Post not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $force = $input['force'] ?? false;
            $result = wp_delete_post($input['id'], $force);

            if (!$result) {
                return new WP_Error('delete_failed', __('Failed to delete post', 'wordpress-crud-abilities'));
            }

            return [
                'id'      => $input['id'],
                'deleted' => true,
                'trashed' => !$force,
                'message' => $force 
                    ? __('Post permanently deleted', 'wordpress-crud-abilities')
                    : __('Post moved to trash', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn($input) => current_user_can('delete_post', $input['id'] ?? 0),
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
