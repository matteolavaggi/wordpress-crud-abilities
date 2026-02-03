<?php
/**
 * Taxonomy abilities (categories, tags, custom taxonomies).
 *
 * @package WordPress_CRUD_Abilities
 */

declare(strict_types=1);

add_action('wp_abilities_api_init', function () {

    // ========================================
    // LIST CATEGORIES
    // ========================================
    wp_register_ability('wcrud/list-categories', [
        'label'       => __('List Categories', 'wordpress-crud-abilities'),
        'description' => __('Retrieve all categories with their hierarchy.', 'wordpress-crud-abilities'),
        'category'    => 'taxonomy',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'hide_empty' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Hide categories with no posts',
                ],
                'parent' => [
                    'type'        => 'integer',
                    'description' => 'Parent category ID (0 for top-level only)',
                ],
                'number' => [
                    'type'        => 'integer',
                    'default'     => 100,
                    'maximum'     => 500,
                    'description' => 'Maximum number to retrieve',
                ],
                'orderby' => [
                    'type'        => 'string',
                    'default'     => 'name',
                    'description' => 'Field to order by (name, count, id, slug)',
                ],
                'order' => [
                    'type'        => 'string',
                    'enum'        => ['ASC', 'DESC'],
                    'default'     => 'ASC',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $args = [
                'taxonomy'   => 'category',
                'hide_empty' => $input['hide_empty'] ?? false,
                'number'     => $input['number'] ?? 100,
                'orderby'    => $input['orderby'] ?? 'name',
                'order'      => $input['order'] ?? 'ASC',
            ];

            if (isset($input['parent'])) {
                $args['parent'] = $input['parent'];
            }

            $categories = get_terms($args);

            if (is_wp_error($categories)) {
                return $categories;
            }

            return [
                'categories' => array_map(fn($cat) => [
                    'id'          => $cat->term_id,
                    'name'        => $cat->name,
                    'slug'        => $cat->slug,
                    'description' => $cat->description,
                    'parent'      => $cat->parent,
                    'count'       => $cat->count,
                    'link'        => get_term_link($cat),
                ], $categories),
                'total' => count($categories),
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
    // CREATE CATEGORY
    // ========================================
    wp_register_ability('wcrud/create-category', [
        'label'       => __('Create Category', 'wordpress-crud-abilities'),
        'description' => __('Create a new category.', 'wordpress-crud-abilities'),
        'category'    => 'taxonomy',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'name' => [
                    'type'        => 'string',
                    'description' => 'Category name',
                ],
                'slug' => [
                    'type'        => 'string',
                    'description' => 'Category slug (auto-generated if not provided)',
                ],
                'description' => [
                    'type'        => 'string',
                    'description' => 'Category description',
                ],
                'parent' => [
                    'type'        => 'integer',
                    'default'     => 0,
                    'description' => 'Parent category ID',
                ],
            ],
            'required' => ['name'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $args = [
                'description' => $input['description'] ?? '',
                'parent'      => $input['parent'] ?? 0,
            ];

            if (!empty($input['slug'])) {
                $args['slug'] = $input['slug'];
            }

            $result = wp_insert_term($input['name'], 'category', $args);

            if (is_wp_error($result)) {
                return $result;
            }

            $term = get_term($result['term_id'], 'category');

            return [
                'id'      => $result['term_id'],
                'name'    => $term->name,
                'slug'    => $term->slug,
                'link'    => get_term_link($term),
                'message' => __('Category created successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('manage_categories'),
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
    // UPDATE CATEGORY
    // ========================================
    wp_register_ability('wcrud/update-category', [
        'label'       => __('Update Category', 'wordpress-crud-abilities'),
        'description' => __('Update an existing category.', 'wordpress-crud-abilities'),
        'category'    => 'taxonomy',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'Category ID to update',
                    'minimum'     => 1,
                ],
                'name' => [
                    'type'        => 'string',
                    'description' => 'New category name',
                ],
                'slug' => [
                    'type'        => 'string',
                    'description' => 'New category slug',
                ],
                'description' => [
                    'type'        => 'string',
                    'description' => 'New category description',
                ],
                'parent' => [
                    'type'        => 'integer',
                    'description' => 'New parent category ID',
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $term = get_term($input['id'], 'category');

            if (!$term || is_wp_error($term)) {
                return new WP_Error('category_not_found', __('Category not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $args = [];

            if (isset($input['name'])) {
                $args['name'] = $input['name'];
            }
            if (isset($input['slug'])) {
                $args['slug'] = $input['slug'];
            }
            if (isset($input['description'])) {
                $args['description'] = $input['description'];
            }
            if (isset($input['parent'])) {
                $args['parent'] = $input['parent'];
            }

            $result = wp_update_term($input['id'], 'category', $args);

            if (is_wp_error($result)) {
                return $result;
            }

            $updated_term = get_term($result['term_id'], 'category');

            return [
                'id'      => $result['term_id'],
                'name'    => $updated_term->name,
                'slug'    => $updated_term->slug,
                'link'    => get_term_link($updated_term),
                'message' => __('Category updated successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('manage_categories'),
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
    // DELETE CATEGORY
    // ========================================
    wp_register_ability('wcrud/delete-category', [
        'label'       => __('Delete Category', 'wordpress-crud-abilities'),
        'description' => __('Delete a category. Posts will be reassigned to default category.', 'wordpress-crud-abilities'),
        'category'    => 'taxonomy',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'Category ID to delete',
                    'minimum'     => 1,
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $term = get_term($input['id'], 'category');

            if (!$term || is_wp_error($term)) {
                return new WP_Error('category_not_found', __('Category not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            // Prevent deleting the default category
            if ($input['id'] == get_option('default_category')) {
                return new WP_Error('cannot_delete_default', __('Cannot delete the default category', 'wordpress-crud-abilities'));
            }

            $result = wp_delete_term($input['id'], 'category');

            if (is_wp_error($result)) {
                return $result;
            }

            return [
                'id'      => $input['id'],
                'deleted' => true,
                'message' => __('Category deleted successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('manage_categories'),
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

    // ========================================
    // LIST TAGS
    // ========================================
    wp_register_ability('wcrud/list-tags', [
        'label'       => __('List Tags', 'wordpress-crud-abilities'),
        'description' => __('Retrieve all post tags.', 'wordpress-crud-abilities'),
        'category'    => 'taxonomy',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'hide_empty' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Hide tags with no posts',
                ],
                'number' => [
                    'type'        => 'integer',
                    'default'     => 100,
                    'maximum'     => 500,
                    'description' => 'Maximum number to retrieve',
                ],
                'search' => [
                    'type'        => 'string',
                    'description' => 'Search by tag name',
                ],
                'orderby' => [
                    'type'        => 'string',
                    'default'     => 'name',
                    'description' => 'Field to order by',
                ],
                'order' => [
                    'type'        => 'string',
                    'enum'        => ['ASC', 'DESC'],
                    'default'     => 'ASC',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $args = [
                'taxonomy'   => 'post_tag',
                'hide_empty' => $input['hide_empty'] ?? false,
                'number'     => $input['number'] ?? 100,
                'orderby'    => $input['orderby'] ?? 'name',
                'order'      => $input['order'] ?? 'ASC',
            ];

            if (!empty($input['search'])) {
                $args['search'] = $input['search'];
            }

            $tags = get_terms($args);

            if (is_wp_error($tags)) {
                return $tags;
            }

            return [
                'tags' => array_map(fn($tag) => [
                    'id'    => $tag->term_id,
                    'name'  => $tag->name,
                    'slug'  => $tag->slug,
                    'count' => $tag->count,
                    'link'  => get_term_link($tag),
                ], $tags),
                'total' => count($tags),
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
    // CREATE TAG
    // ========================================
    wp_register_ability('wcrud/create-tag', [
        'label'       => __('Create Tag', 'wordpress-crud-abilities'),
        'description' => __('Create a new tag.', 'wordpress-crud-abilities'),
        'category'    => 'taxonomy',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'name' => [
                    'type'        => 'string',
                    'description' => 'Tag name',
                ],
                'slug' => [
                    'type'        => 'string',
                    'description' => 'Tag slug (auto-generated if not provided)',
                ],
                'description' => [
                    'type'        => 'string',
                    'description' => 'Tag description',
                ],
            ],
            'required' => ['name'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $args = [
                'description' => $input['description'] ?? '',
            ];

            if (!empty($input['slug'])) {
                $args['slug'] = $input['slug'];
            }

            $result = wp_insert_term($input['name'], 'post_tag', $args);

            if (is_wp_error($result)) {
                return $result;
            }

            $term = get_term($result['term_id'], 'post_tag');

            return [
                'id'      => $result['term_id'],
                'name'    => $term->name,
                'slug'    => $term->slug,
                'link'    => get_term_link($term),
                'message' => __('Tag created successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('manage_categories'),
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
    // DELETE TAG
    // ========================================
    wp_register_ability('wcrud/delete-tag', [
        'label'       => __('Delete Tag', 'wordpress-crud-abilities'),
        'description' => __('Delete a tag.', 'wordpress-crud-abilities'),
        'category'    => 'taxonomy',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'Tag ID to delete',
                    'minimum'     => 1,
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $term = get_term($input['id'], 'post_tag');

            if (!$term || is_wp_error($term)) {
                return new WP_Error('tag_not_found', __('Tag not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $result = wp_delete_term($input['id'], 'post_tag');

            if (is_wp_error($result)) {
                return $result;
            }

            return [
                'id'      => $input['id'],
                'deleted' => true,
                'message' => __('Tag deleted successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('manage_categories'),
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

    // ========================================
    // LIST TAXONOMIES
    // ========================================
    wp_register_ability('wcrud/list-taxonomies', [
        'label'       => __('List Taxonomies', 'wordpress-crud-abilities'),
        'description' => __('Retrieve all registered taxonomies.', 'wordpress-crud-abilities'),
        'category'    => 'taxonomy',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'public' => [
                    'type'        => 'boolean',
                    'default'     => true,
                    'description' => 'Only public taxonomies',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $args = [];
            
            if (isset($input['public'])) {
                $args['public'] = $input['public'];
            }

            $taxonomies = get_taxonomies($args, 'objects');

            return [
                'taxonomies' => array_map(fn($tax) => [
                    'name'         => $tax->name,
                    'label'        => $tax->label,
                    'description'  => $tax->description,
                    'hierarchical' => $tax->hierarchical,
                    'public'       => $tax->public,
                    'post_types'   => $tax->object_type,
                ], $taxonomies),
                'total' => count($taxonomies),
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
});
