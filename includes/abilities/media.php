<?php
/**
 * Media abilities.
 *
 * @package WordPress_CRUD_Abilities
 */

declare(strict_types=1);

add_action('wp_abilities_api_init', function () {

    // ========================================
    // LIST MEDIA
    // ========================================
    wp_register_ability('wcrud/list-media', [
        'label'       => __('List Media', 'wordpress-crud-abilities'),
        'description' => __('Retrieve a list of media attachments from the media library.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'posts_per_page' => [
                    'type'        => 'integer',
                    'default'     => 20,
                    'minimum'     => 1,
                    'maximum'     => 100,
                    'description' => 'Number of media items to retrieve',
                ],
                'paged' => [
                    'type'        => 'integer',
                    'default'     => 1,
                    'minimum'     => 1,
                    'description' => 'Page number for pagination',
                ],
                'mime_type' => [
                    'type'        => 'string',
                    'description' => 'Filter by mime type (image, video, audio, application, or specific like image/jpeg)',
                ],
                'search' => [
                    'type'        => 'string',
                    'description' => 'Search by title or filename',
                ],
                'author' => [
                    'type'        => 'integer',
                    'description' => 'Filter by uploader user ID',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $args = [
                'post_type'      => 'attachment',
                'post_status'    => 'inherit',
                'posts_per_page' => $input['posts_per_page'] ?? 20,
                'paged'          => $input['paged'] ?? 1,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ];

            if (!empty($input['mime_type'])) {
                $args['post_mime_type'] = $input['mime_type'];
            }
            if (!empty($input['search'])) {
                $args['s'] = $input['search'];
            }
            if (!empty($input['author'])) {
                $args['author'] = $input['author'];
            }

            $query = new WP_Query($args);
            $media = [];

            foreach ($query->posts as $attachment) {
                $metadata = wp_get_attachment_metadata($attachment->ID);
                $media[] = [
                    'ID'         => $attachment->ID,
                    'title'      => $attachment->post_title,
                    'caption'    => $attachment->post_excerpt,
                    'description' => $attachment->post_content,
                    'alt'        => get_post_meta($attachment->ID, '_wp_attachment_alt', true),
                    'mime_type'  => $attachment->post_mime_type,
                    'url'        => wp_get_attachment_url($attachment->ID),
                    'date'       => $attachment->post_date,
                    'author'     => (int) $attachment->post_author,
                    'filesize'   => isset($metadata['filesize']) ? size_format($metadata['filesize']) : null,
                    'dimensions' => isset($metadata['width']) ? [
                        'width'  => $metadata['width'],
                        'height' => $metadata['height'],
                    ] : null,
                    'sizes'      => wp_attachment_is_image($attachment->ID) ? [
                        'thumbnail' => wp_get_attachment_image_url($attachment->ID, 'thumbnail'),
                        'medium'    => wp_get_attachment_image_url($attachment->ID, 'medium'),
                        'large'     => wp_get_attachment_image_url($attachment->ID, 'large'),
                        'full'      => wp_get_attachment_image_url($attachment->ID, 'full'),
                    ] : null,
                ];
            }

            return [
                'media'       => $media,
                'total'       => (int) $query->found_posts,
                'total_pages' => (int) $query->max_num_pages,
            ];
        },
        'permission_callback' => fn() => current_user_can('upload_files'),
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
    // GET MEDIA
    // ========================================
    wp_register_ability('wcrud/get-media', [
        'label'       => __('Get Media', 'wordpress-crud-abilities'),
        'description' => __('Retrieve a single media attachment by ID with full metadata.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'The media attachment ID',
                    'minimum'     => 1,
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $attachment = get_post($input['id']);

            if (!$attachment || $attachment->post_type !== 'attachment') {
                return new WP_Error('media_not_found', __('Media not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $metadata = wp_get_attachment_metadata($attachment->ID);
            $is_image = wp_attachment_is_image($attachment->ID);

            return [
                'ID'          => $attachment->ID,
                'title'       => $attachment->post_title,
                'caption'     => $attachment->post_excerpt,
                'description' => $attachment->post_content,
                'alt'         => get_post_meta($attachment->ID, '_wp_attachment_alt', true),
                'mime_type'   => $attachment->post_mime_type,
                'url'         => wp_get_attachment_url($attachment->ID),
                'date'        => $attachment->post_date,
                'modified'    => $attachment->post_modified,
                'author'      => (int) $attachment->post_author,
                'author_name' => get_the_author_meta('display_name', $attachment->post_author),
                'filename'    => basename(get_attached_file($attachment->ID)),
                'filesize'    => isset($metadata['filesize']) ? [
                    'raw'       => $metadata['filesize'],
                    'formatted' => size_format($metadata['filesize']),
                ] : null,
                'dimensions'  => isset($metadata['width']) ? [
                    'width'  => $metadata['width'],
                    'height' => $metadata['height'],
                ] : null,
                'sizes'       => $is_image ? array_map(function ($size) use ($attachment) {
                    $image = wp_get_attachment_image_src($attachment->ID, $size);
                    return $image ? [
                        'url'    => $image[0],
                        'width'  => $image[1],
                        'height' => $image[2],
                    ] : null;
                }, ['thumbnail', 'medium', 'medium_large', 'large', 'full']) : null,
                'meta'        => $metadata,
            ];
        },
        'permission_callback' => fn() => current_user_can('upload_files'),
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
    // UPDATE MEDIA
    // ========================================
    wp_register_ability('wcrud/update-media', [
        'label'       => __('Update Media', 'wordpress-crud-abilities'),
        'description' => __('Update media metadata (title, caption, alt text, description).', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'The media attachment ID',
                    'minimum'     => 1,
                ],
                'title' => [
                    'type'        => 'string',
                    'description' => 'New title',
                ],
                'caption' => [
                    'type'        => 'string',
                    'description' => 'New caption',
                ],
                'alt' => [
                    'type'        => 'string',
                    'description' => 'New alt text (for images)',
                ],
                'description' => [
                    'type'        => 'string',
                    'description' => 'New description',
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $attachment = get_post($input['id']);

            if (!$attachment || $attachment->post_type !== 'attachment') {
                return new WP_Error('media_not_found', __('Media not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $post_data = ['ID' => $input['id']];

            if (isset($input['title'])) {
                $post_data['post_title'] = sanitize_text_field($input['title']);
            }
            if (isset($input['caption'])) {
                $post_data['post_excerpt'] = sanitize_textarea_field($input['caption']);
            }
            if (isset($input['description'])) {
                $post_data['post_content'] = wp_kses_post($input['description']);
            }

            $result = wp_update_post($post_data, true);

            if (is_wp_error($result)) {
                return $result;
            }

            // Update alt text separately
            if (isset($input['alt'])) {
                update_post_meta($input['id'], '_wp_attachment_alt', sanitize_text_field($input['alt']));
            }

            return [
                'id'      => $result,
                'url'     => wp_get_attachment_url($result),
                'message' => __('Media updated successfully', 'wordpress-crud-abilities'),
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
    // DELETE MEDIA
    // ========================================
    wp_register_ability('wcrud/delete-media', [
        'label'       => __('Delete Media', 'wordpress-crud-abilities'),
        'description' => __('Delete a media attachment. This permanently removes the file.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'The media attachment ID to delete',
                    'minimum'     => 1,
                ],
                'force' => [
                    'type'        => 'boolean',
                    'default'     => true,
                    'description' => 'Media attachments are always permanently deleted',
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $attachment = get_post($input['id']);

            if (!$attachment || $attachment->post_type !== 'attachment') {
                return new WP_Error('media_not_found', __('Media not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $result = wp_delete_attachment($input['id'], true);

            if (!$result) {
                return new WP_Error('delete_failed', __('Failed to delete media', 'wordpress-crud-abilities'));
            }

            return [
                'id'      => $input['id'],
                'deleted' => true,
                'message' => __('Media permanently deleted', 'wordpress-crud-abilities'),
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
