<?php
/**
 * User abilities.
 *
 * @package WordPress_CRUD_Abilities
 */

declare(strict_types=1);

add_action('wp_abilities_api_init', function () {

    // ========================================
    // LIST USERS
    // ========================================
    wp_register_ability('wcrud/list-users', [
        'label'       => __('List Users', 'wordpress-crud-abilities'),
        'description' => __('Retrieve a list of WordPress users with optional role filtering.', 'wordpress-crud-abilities'),
        'category'    => 'users',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'role' => [
                    'type'        => 'string',
                    'description' => 'Filter by role (administrator, editor, author, contributor, subscriber)',
                ],
                'number' => [
                    'type'        => 'integer',
                    'default'     => 20,
                    'minimum'     => 1,
                    'maximum'     => 100,
                    'description' => 'Number of users to retrieve',
                ],
                'paged' => [
                    'type'        => 'integer',
                    'default'     => 1,
                    'minimum'     => 1,
                    'description' => 'Page number for pagination',
                ],
                'orderby' => [
                    'type'        => 'string',
                    'default'     => 'display_name',
                    'description' => 'Field to order by (display_name, ID, login, registered)',
                ],
                'order' => [
                    'type'        => 'string',
                    'enum'        => ['ASC', 'DESC'],
                    'default'     => 'ASC',
                ],
                'search' => [
                    'type'        => 'string',
                    'description' => 'Search by name, email, or username',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            // Validate orderby against allowed values
            $allowed_orderby = ['display_name', 'ID', 'login', 'registered', 'user_login', 'user_nicename', 'user_email', 'user_url', 'user_registered', 'post_count'];
            $orderby = $input['orderby'] ?? 'display_name';
            if (!in_array($orderby, $allowed_orderby, true)) {
                $orderby = 'display_name';
            }

            // Validate role if provided
            if (!empty($input['role'])) {
                $valid_roles = array_keys(wp_roles()->roles);
                if (!in_array($input['role'], $valid_roles, true)) {
                    return new WP_Error('invalid_role', __('Invalid user role', 'wordpress-crud-abilities'));
                }
            }

            $args = [
                'number'  => $input['number'] ?? 20,
                'paged'   => $input['paged'] ?? 1,
                'orderby' => $orderby,
                'order'   => $input['order'] ?? 'ASC',
            ];

            if (!empty($input['role'])) {
                $args['role'] = $input['role'];
            }
            if (!empty($input['search'])) {
                $args['search'] = '*' . esc_attr($input['search']) . '*';
            }

            $user_query = new WP_User_Query($args);
            $users = [];

            foreach ($user_query->get_results() as $user) {
                $users[] = [
                    'ID'           => $user->ID,
                    'user_login'   => $user->user_login,
                    'user_email'   => $user->user_email,
                    'display_name' => $user->display_name,
                    'first_name'   => $user->first_name,
                    'last_name'    => $user->last_name,
                    'roles'        => $user->roles,
                    'registered'   => $user->user_registered,
                    'posts_count'  => count_user_posts($user->ID),
                    'avatar'       => get_avatar_url($user->ID),
                ];
            }

            return [
                'users' => $users,
                'total' => (int) $user_query->get_total(),
            ];
        },
        'permission_callback' => fn() => current_user_can('list_users'),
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
    // GET USER
    // ========================================
    wp_register_ability('wcrud/get-user', [
        'label'       => __('Get User', 'wordpress-crud-abilities'),
        'description' => __('Retrieve a single user by ID with full profile information.', 'wordpress-crud-abilities'),
        'category'    => 'users',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'User ID to retrieve',
                    'minimum'     => 1,
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $user = get_user_by('ID', $input['id']);

            if (!$user) {
                return new WP_Error('user_not_found', __('User not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            return [
                'ID'              => $user->ID,
                'user_login'      => $user->user_login,
                'user_email'      => $user->user_email,
                'user_url'        => $user->user_url,
                'display_name'    => $user->display_name,
                'first_name'      => $user->first_name,
                'last_name'       => $user->last_name,
                'nickname'        => $user->nickname,
                'description'     => $user->description,
                'roles'           => $user->roles,
                'capabilities'    => array_keys($user->allcaps),
                'registered'      => $user->user_registered,
                'posts_count'     => count_user_posts($user->ID),
                'avatar'          => get_avatar_url($user->ID),
                'locale'          => get_user_locale($user->ID),
            ];
        },
        'permission_callback' => fn($input) => current_user_can('edit_user', $input['id'] ?? 0),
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
    // GET CURRENT USER
    // ========================================
    wp_register_ability('wcrud/get-current-user', [
        'label'       => __('Get Current User', 'wordpress-crud-abilities'),
        'description' => __('Retrieve the currently authenticated user information.', 'wordpress-crud-abilities'),
        'category'    => 'users',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'include_capabilities' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Include list of user capabilities',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $user = wp_get_current_user();

            if (!$user || !$user->exists()) {
                return new WP_Error('not_logged_in', __('No user is currently logged in', 'wordpress-crud-abilities'), ['status' => 401]);
            }

            $data = [
                'ID'           => $user->ID,
                'user_login'   => $user->user_login,
                'user_email'   => $user->user_email,
                'display_name' => $user->display_name,
                'first_name'   => $user->first_name,
                'last_name'    => $user->last_name,
                'roles'        => $user->roles,
                'locale'       => get_user_locale($user->ID),
                'avatar'       => get_avatar_url($user->ID),
            ];

            if (!empty($input['include_capabilities'])) {
                $data['capabilities'] = array_keys($user->allcaps);
            }

            return $data;
        },
        'permission_callback' => fn() => is_user_logged_in(),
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
    // CREATE USER
    // ========================================
    wp_register_ability('wcrud/create-user', [
        'label'       => __('Create User', 'wordpress-crud-abilities'),
        'description' => __('Create a new WordPress user.', 'wordpress-crud-abilities'),
        'category'    => 'users',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'user_login' => [
                    'type'        => 'string',
                    'description' => 'Username (cannot be changed after creation)',
                ],
                'user_email' => [
                    'type'        => 'string',
                    'format'      => 'email',
                    'description' => 'User email address',
                ],
                'user_pass' => [
                    'type'        => 'string',
                    'description' => 'User password (auto-generated if not provided)',
                ],
                'display_name' => [
                    'type'        => 'string',
                    'description' => 'Display name',
                ],
                'first_name' => [
                    'type'        => 'string',
                    'description' => 'First name',
                ],
                'last_name' => [
                    'type'        => 'string',
                    'description' => 'Last name',
                ],
                'role' => [
                    'type'        => 'string',
                    'default'     => 'subscriber',
                    'description' => 'User role',
                ],
                'user_url' => [
                    'type'        => 'string',
                    'description' => 'User website URL',
                ],
                'description' => [
                    'type'        => 'string',
                    'description' => 'Biographical info',
                ],
                'send_notification' => [
                    'type'        => 'boolean',
                    'default'     => true,
                    'description' => 'Send notification email to new user',
                ],
            ],
            'required' => ['user_login', 'user_email'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            // Validate role exists
            $role = $input['role'] ?? 'subscriber';
            $valid_roles = array_keys(wp_roles()->roles);
            if (!in_array($role, $valid_roles, true)) {
                return new WP_Error('invalid_role', __('Invalid user role', 'wordpress-crud-abilities'));
            }

            $user_data = [
                'user_login' => sanitize_user($input['user_login']),
                'user_email' => sanitize_email($input['user_email']),
                'user_pass'  => $input['user_pass'] ?? wp_generate_password(),
                'role'       => $role,
            ];

            if (!empty($input['display_name'])) {
                $user_data['display_name'] = sanitize_text_field($input['display_name']);
            }
            if (!empty($input['first_name'])) {
                $user_data['first_name'] = sanitize_text_field($input['first_name']);
            }
            if (!empty($input['last_name'])) {
                $user_data['last_name'] = sanitize_text_field($input['last_name']);
            }
            if (!empty($input['user_url'])) {
                $user_data['user_url'] = esc_url_raw($input['user_url']);
            }
            if (!empty($input['description'])) {
                $user_data['description'] = sanitize_textarea_field($input['description']);
            }

            $user_id = wp_insert_user($user_data);

            if (is_wp_error($user_id)) {
                return $user_id;
            }

            // Send notification if requested
            if ($input['send_notification'] ?? true) {
                wp_new_user_notification($user_id, null, 'user');
            }

            return [
                'id'         => $user_id,
                'user_login' => $user_data['user_login'],
                'user_email' => $user_data['user_email'],
                'edit_link'  => get_edit_user_link($user_id),
                'message'    => __('User created successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('create_users'),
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
    // UPDATE USER
    // ========================================
    wp_register_ability('wcrud/update-user', [
        'label'       => __('Update User', 'wordpress-crud-abilities'),
        'description' => __('Update an existing user profile.', 'wordpress-crud-abilities'),
        'category'    => 'users',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'User ID to update',
                    'minimum'     => 1,
                ],
                'user_email' => [
                    'type'        => 'string',
                    'format'      => 'email',
                    'description' => 'New email address',
                ],
                'display_name' => [
                    'type'        => 'string',
                    'description' => 'New display name',
                ],
                'first_name' => [
                    'type'        => 'string',
                    'description' => 'New first name',
                ],
                'last_name' => [
                    'type'        => 'string',
                    'description' => 'New last name',
                ],
                'nickname' => [
                    'type'        => 'string',
                    'description' => 'New nickname',
                ],
                'user_url' => [
                    'type'        => 'string',
                    'description' => 'New website URL',
                ],
                'description' => [
                    'type'        => 'string',
                    'description' => 'New biographical info',
                ],
                'role' => [
                    'type'        => 'string',
                    'description' => 'New user role',
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $user = get_user_by('ID', $input['id']);

            if (!$user) {
                return new WP_Error('user_not_found', __('User not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $user_data = ['ID' => $input['id']];

            if (isset($input['user_email'])) {
                $user_data['user_email'] = sanitize_email($input['user_email']);
            }
            if (isset($input['display_name'])) {
                $user_data['display_name'] = sanitize_text_field($input['display_name']);
            }
            if (isset($input['first_name'])) {
                $user_data['first_name'] = sanitize_text_field($input['first_name']);
            }
            if (isset($input['last_name'])) {
                $user_data['last_name'] = sanitize_text_field($input['last_name']);
            }
            if (isset($input['nickname'])) {
                $user_data['nickname'] = sanitize_text_field($input['nickname']);
            }
            if (isset($input['user_url'])) {
                $user_data['user_url'] = esc_url_raw($input['user_url']);
            }
            if (isset($input['description'])) {
                $user_data['description'] = sanitize_textarea_field($input['description']);
            }
            if (isset($input['role'])) {
                // Validate role exists
                $valid_roles = array_keys(wp_roles()->roles);
                if (!in_array($input['role'], $valid_roles, true)) {
                    return new WP_Error('invalid_role', __('Invalid user role', 'wordpress-crud-abilities'));
                }
                $user_data['role'] = $input['role'];
            }

            $result = wp_update_user($user_data);

            if (is_wp_error($result)) {
                return $result;
            }

            return [
                'id'      => $result,
                'message' => __('User updated successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn($input) => current_user_can('edit_user', $input['id'] ?? 0),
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
    // DELETE USER
    // ========================================
    wp_register_ability('wcrud/delete-user', [
        'label'       => __('Delete User', 'wordpress-crud-abilities'),
        'description' => __('Delete a user. Optionally reassign their content.', 'wordpress-crud-abilities'),
        'category'    => 'users',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'description' => 'User ID to delete',
                    'minimum'     => 1,
                ],
                'reassign' => [
                    'type'        => 'integer',
                    'description' => 'User ID to reassign posts to (null to delete posts)',
                ],
            ],
            'required' => ['id'],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $user = get_user_by('ID', $input['id']);

            if (!$user) {
                return new WP_Error('user_not_found', __('User not found', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            // Prevent self-deletion
            if ($input['id'] === get_current_user_id()) {
                return new WP_Error('cannot_delete_self', __('You cannot delete yourself', 'wordpress-crud-abilities'));
            }

            require_once ABSPATH . 'wp-admin/includes/user.php';
            
            $reassign = $input['reassign'] ?? null;
            $result = wp_delete_user($input['id'], $reassign);

            if (!$result) {
                return new WP_Error('delete_failed', __('Failed to delete user', 'wordpress-crud-abilities'));
            }

            return [
                'id'       => $input['id'],
                'deleted'  => true,
                'reassign' => $reassign,
                'message'  => __('User deleted successfully', 'wordpress-crud-abilities'),
            ];
        },
        'permission_callback' => fn() => current_user_can('delete_users'),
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
    // LIST ROLES
    // ========================================
    wp_register_ability('wcrud/list-roles', [
        'label'       => __('List Roles', 'wordpress-crud-abilities'),
        'description' => __('Retrieve all available user roles.', 'wordpress-crud-abilities'),
        'category'    => 'users',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'include_capabilities' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Include capabilities for each role',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) {
            $wp_roles = wp_roles();
            $roles = [];

            foreach ($wp_roles->roles as $slug => $role) {
                $role_data = [
                    'slug' => $slug,
                    'name' => translate_user_role($role['name']),
                ];

                if (!empty($input['include_capabilities'])) {
                    $role_data['capabilities'] = array_keys(array_filter($role['capabilities']));
                }

                $roles[] = $role_data;
            }

            return [
                'roles' => $roles,
                'total' => count($roles),
            ];
        },
        'permission_callback' => fn() => current_user_can('list_users'),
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
