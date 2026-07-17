<?php
/**
 * Navigation menu abilities.
 *
 * @package WordPress_CRUD_Abilities
 */

declare(strict_types=1);

add_action('wp_abilities_api_init', function () {

    /**
     * Normalize a WP_Post menu item into a plain array.
     *
     * @param WP_Post $item Menu item.
     * @return array<string, mixed>
     */
    $wcrud_format_menu_item = static function ($item): array {
        $object_id = (int) ($item->object_id ?? 0);
        $type      = (string) ($item->type ?? '');
        $object    = (string) ($item->object ?? '');

        $permalink = '';
        if ($type === 'post_type' && $object_id > 0) {
            $permalink = (string) get_permalink($object_id);
        } elseif ($type === 'taxonomy' && $object_id > 0) {
            $term_link = get_term_link($object_id);
            $permalink = is_wp_error($term_link) ? '' : (string) $term_link;
        } elseif (!empty($item->url)) {
            $permalink = (string) $item->url;
        }

        return [
            'id'         => (int) $item->ID,
            'title'      => (string) $item->title,
            'url'        => (string) ($item->url ?? $permalink),
            'permalink'  => $permalink,
            'type'       => $type,
            'object'     => $object,
            'object_id'  => $object_id,
            'parent'     => (int) ($item->menu_item_parent ?? 0),
            'menu_order' => (int) ($item->menu_order ?? 0),
            'target'     => (string) ($item->target ?? ''),
            'classes'    => array_values(array_filter((array) ($item->classes ?? []))),
            'is_page'    => ($type === 'post_type' && $object === 'page'),
            'is_post'    => ($type === 'post_type' && $object === 'post'),
        ];
    };

    // ========================================
    // LIST MENUS
    // ========================================
    wp_register_ability('wcrud/list-menus', [
        'label'       => __('List Menus', 'wordpress-crud-abilities'),
        'description' => __('List WordPress navigation menus and theme menu locations.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'                 => 'object',
            'properties'           => new stdClass(),
            'additionalProperties' => false,
        ],
        'execute_callback' => function () {
            $menus     = wp_get_nav_menus();
            $locations = get_nav_menu_locations();
            $registered = get_registered_nav_menus();

            $location_map = [];
            foreach ($registered as $location => $description) {
                $menu_id = isset($locations[$location]) ? (int) $locations[$location] : 0;
                $location_map[] = [
                    'location'    => $location,
                    'description' => $description,
                    'menu_id'     => $menu_id,
                    'menu_slug'   => $menu_id ? ((wp_get_nav_menu_object($menu_id))->slug ?? '') : '',
                    'menu_name'   => $menu_id ? ((wp_get_nav_menu_object($menu_id))->name ?? '') : '',
                ];
            }

            $menu_list = [];
            foreach ($menus as $menu) {
                $assigned = [];
                foreach ($locations as $loc => $id) {
                    if ((int) $id === (int) $menu->term_id) {
                        $assigned[] = $loc;
                    }
                }
                $menu_list[] = [
                    'id'          => (int) $menu->term_id,
                    'name'        => $menu->name,
                    'slug'        => $menu->slug,
                    'count'       => (int) $menu->count,
                    'description' => $menu->description,
                    'locations'   => $assigned,
                ];
            }

            return [
                'menus'     => $menu_list,
                'locations' => $location_map,
                'total'     => count($menu_list),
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
    // GET MENU
    // ========================================
    wp_register_ability('wcrud/get-menu', [
        'label'       => __('Get Menu', 'wordpress-crud-abilities'),
        'description' => __('Get a navigation menu by ID, slug, or theme location, including items (pages, posts, custom links).', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'id' => [
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'Menu term ID',
                ],
                'slug' => [
                    'type'        => 'string',
                    'description' => 'Menu slug',
                ],
                'location' => [
                    'type'        => 'string',
                    'description' => 'Theme menu location (e.g. primary, main, header)',
                ],
                'top_level_only' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'If true, return only top-level items (parent = 0)',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) use ($wcrud_format_menu_item) {
            $menu = null;

            if (!empty($input['location'])) {
                $locations = get_nav_menu_locations();
                $loc       = (string) $input['location'];
                if (empty($locations[$loc])) {
                    return new WP_Error('wcrud_menu_location', __('No menu assigned to that location.', 'wordpress-crud-abilities'), ['status' => 404]);
                }
                $menu = wp_get_nav_menu_object((int) $locations[$loc]);
            } elseif (!empty($input['id'])) {
                $menu = wp_get_nav_menu_object((int) $input['id']);
            } elseif (!empty($input['slug'])) {
                $menu = wp_get_nav_menu_object((string) $input['slug']);
            } else {
                // Prefer first assigned location, else first menu
                $locations = get_nav_menu_locations();
                if (!empty($locations)) {
                    $first_id = (int) reset($locations);
                    if ($first_id > 0) {
                        $menu = wp_get_nav_menu_object($first_id);
                    }
                }
                if (!$menu) {
                    $menus = wp_get_nav_menus();
                    // Prefer menus whose slug/name looks primary, else largest
                    $preferred_slugs = ['primary', 'main', 'header', 'menu-principale', 'primary-menu', 'main-menu', 'top'];
                    foreach ($menus as $candidate) {
                        $slug = strtolower((string) $candidate->slug);
                        $name = strtolower((string) $candidate->name);
                        foreach ($preferred_slugs as $p) {
                            if ($slug === $p || strpos($slug, $p) !== false || strpos($name, $p) !== false) {
                                $menu = $candidate;
                                break 2;
                            }
                        }
                    }
                    if (!$menu && $menus) {
                        usort($menus, static function ($a, $b) {
                            return (int) $b->count <=> (int) $a->count;
                        });
                        $menu = $menus[0];
                    }
                }
            }

            if (!$menu || is_wp_error($menu)) {
                return new WP_Error('wcrud_menu_not_found', __('Menu not found.', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $raw_items = wp_get_nav_menu_items($menu->term_id, ['post_status' => 'publish']) ?: [];
            $items     = [];
            foreach ($raw_items as $item) {
                if (!empty($input['top_level_only']) && (int) $item->menu_item_parent !== 0) {
                    continue;
                }
                $items[] = $wcrud_format_menu_item($item);
            }

            $assigned = [];
            foreach (get_nav_menu_locations() as $loc => $id) {
                if ((int) $id === (int) $menu->term_id) {
                    $assigned[] = $loc;
                }
            }

            return [
                'id'        => (int) $menu->term_id,
                'name'      => $menu->name,
                'slug'      => $menu->slug,
                'locations' => $assigned,
                'items'     => $items,
                'total'     => count($items),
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
    // GET MENU PAGES (menu → fetch pages)
    // ========================================
    wp_register_ability('wcrud/get-menu-pages', [
        'label'       => __('Get Menu Pages', 'wordpress-crud-abilities'),
        'description' => __('Resolve a nav menu and fetch linked WordPress pages (and optionally posts) for SEO/profile init. Prefer primary/main location.', 'wordpress-crud-abilities'),
        'category'    => 'content',
        'input_schema' => [
            'type'       => 'object',
            'properties' => [
                'location' => [
                    'type'        => 'string',
                    'description' => 'Theme menu location (preferred). If omitted, first assigned location or first menu.',
                ],
                'id' => [
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'Menu term ID (alternative to location)',
                ],
                'max_pages' => [
                    'type'        => 'integer',
                    'default'     => 10,
                    'minimum'     => 1,
                    'maximum'     => 20,
                    'description' => 'Max pages to fully load',
                ],
                'top_level_only' => [
                    'type'        => 'boolean',
                    'default'     => true,
                    'description' => 'Only use top-level menu items when collecting pages',
                ],
                'include_posts' => [
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Also fetch posts linked from the menu (counts toward max_pages)',
                ],
                'include_homepage' => [
                    'type'        => 'boolean',
                    'default'     => true,
                    'description' => 'Always include the site front page when it is a static page',
                ],
            ],
            'additionalProperties' => false,
        ],
        'execute_callback' => function ($input) use ($wcrud_format_menu_item) {
            $max_pages = (int) ($input['max_pages'] ?? 10);
            $menu      = null;

            if (!empty($input['id'])) {
                $menu = wp_get_nav_menu_object((int) $input['id']);
            } elseif (!empty($input['location'])) {
                $locations = get_nav_menu_locations();
                $loc       = (string) $input['location'];
                if (!empty($locations[$loc])) {
                    $menu = wp_get_nav_menu_object((int) $locations[$loc]);
                }
            } else {
                $locations = get_nav_menu_locations();
                // Prefer common primary location names
                foreach (['primary', 'main', 'header', 'menu-1', 'primary-menu', 'main-menu'] as $preferred) {
                    if (!empty($locations[$preferred])) {
                        $menu = wp_get_nav_menu_object((int) $locations[$preferred]);
                        break;
                    }
                }
                if (!$menu && !empty($locations)) {
                    $menu = wp_get_nav_menu_object((int) reset($locations));
                }
                if (!$menu) {
                    $menus = wp_get_nav_menus();
                    // Prefer menus whose slug/name looks primary, else largest
                    $preferred_slugs = ['primary', 'main', 'header', 'menu-principale', 'primary-menu', 'main-menu', 'top'];
                    foreach ($menus as $candidate) {
                        $slug = strtolower((string) $candidate->slug);
                        $name = strtolower((string) $candidate->name);
                        foreach ($preferred_slugs as $p) {
                            if ($slug === $p || strpos($slug, $p) !== false || strpos($name, $p) !== false) {
                                $menu = $candidate;
                                break 2;
                            }
                        }
                    }
                    if (!$menu && $menus) {
                        usort($menus, static function ($a, $b) {
                            return (int) $b->count <=> (int) $a->count;
                        });
                        $menu = $menus[0];
                    }
                }
            }

            if (!$menu || is_wp_error($menu)) {
                return new WP_Error('wcrud_menu_not_found', __('Menu not found.', 'wordpress-crud-abilities'), ['status' => 404]);
            }

            $raw_items = wp_get_nav_menu_items($menu->term_id, ['post_status' => 'publish']) ?: [];
            $items     = [];
            $page_ids  = [];

            foreach ($raw_items as $item) {
                $formatted = $wcrud_format_menu_item($item);
                $items[]   = $formatted;

                if (!empty($input['top_level_only']) && $formatted['parent'] !== 0) {
                    continue;
                }

                if ($formatted['is_page'] && $formatted['object_id'] > 0) {
                    $page_ids[] = $formatted['object_id'];
                } elseif (!empty($input['include_posts']) && $formatted['is_post'] && $formatted['object_id'] > 0) {
                    $page_ids[] = $formatted['object_id'];
                } elseif ($formatted['type'] === 'custom' && !empty($formatted['url'])) {
                    // Resolve custom menu URLs to local pages (ignore in-page hashes)
                    $clean_url = preg_replace('/#.*$/', '', $formatted['url']);
                    if ($clean_url && $clean_url !== '/' && !preg_match('#https?://[^/]+/?$#', $clean_url)) {
                        $resolved = url_to_postid($clean_url);
                        if ($resolved > 0) {
                            $resolved_post = get_post($resolved);
                            if ($resolved_post && $resolved_post->post_type === 'page') {
                                $page_ids[] = $resolved;
                            } elseif (!empty($input['include_posts']) && $resolved_post && $resolved_post->post_type === 'post') {
                                $page_ids[] = $resolved;
                            }
                        }
                    }
                }
            }

            // Front page (static)
            if (!empty($input['include_homepage']) || !isset($input['include_homepage'])) {
                if (get_option('show_on_front') === 'page') {
                    $front_id = (int) get_option('page_on_front');
                    if ($front_id > 0) {
                        array_unshift($page_ids, $front_id);
                    }
                }
            }

            $page_ids = array_values(array_unique(array_filter(array_map('intval', $page_ids))));
            $page_ids = array_slice($page_ids, 0, $max_pages);

            // Top up with top-level published pages if menu yields fewer than max
            if (count($page_ids) < $max_pages) {
                $extra = get_posts([
                    'post_type'      => 'page',
                    'post_status'    => 'publish',
                    'post_parent'    => 0,
                    'orderby'        => 'menu_order',
                    'order'          => 'ASC',
                    'posts_per_page' => $max_pages,
                    'fields'         => 'ids',
                ]);
                foreach ($extra as $eid) {
                    $eid = (int) $eid;
                    if (!in_array($eid, $page_ids, true)) {
                        $page_ids[] = $eid;
                    }
                    if (count($page_ids) >= $max_pages) {
                        break;
                    }
                }
            }

            $pages = [];
            foreach ($page_ids as $pid) {
                $post = get_post($pid);
                if (!$post || $post->post_status === 'trash') {
                    continue;
                }
                $content = $post->post_content;
                // Soft trim for agent consumption
                if (strlen($content) > 8000) {
                    $content = substr($content, 0, 8000) . "\n<!-- truncated -->";
                }
                $pages[] = [
                    'ID'           => (int) $post->ID,
                    'post_title'   => $post->post_title,
                    'post_type'    => $post->post_type,
                    'post_status'  => $post->post_status,
                    'post_content' => $content,
                    'post_excerpt' => $post->post_excerpt,
                    'permalink'    => get_permalink($post->ID),
                    'menu_order'   => (int) $post->menu_order,
                ];
            }

            $assigned = [];
            foreach (get_nav_menu_locations() as $loc => $id) {
                if ((int) $id === (int) $menu->term_id) {
                    $assigned[] = $loc;
                }
            }

            return [
                'menu' => [
                    'id'        => (int) $menu->term_id,
                    'name'      => $menu->name,
                    'slug'      => $menu->slug,
                    'locations' => $assigned,
                ],
                'items'       => $items,
                'page_ids'    => $page_ids,
                'pages'       => $pages,
                'pages_count' => count($pages),
                'home_url'    => home_url('/'),
                'show_on_front' => get_option('show_on_front'),
                'page_on_front' => (int) get_option('page_on_front'),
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
