<?php
/**
 * Register ability categories for CRUD operations.
 *
 * @package WordPress_CRUD_Abilities
 */

declare(strict_types=1);

add_action('wp_abilities_api_categories_init', function () {
    wp_register_ability_category('content', [
        'label'       => __('Content Management', 'wordpress-crud-abilities'),
        'description' => __('Abilities for managing WordPress content (posts, pages, media).', 'wordpress-crud-abilities'),
    ]);

    wp_register_ability_category('users', [
        'label'       => __('User Management', 'wordpress-crud-abilities'),
        'description' => __('Abilities for managing WordPress users.', 'wordpress-crud-abilities'),
    ]);

    wp_register_ability_category('taxonomy', [
        'label'       => __('Taxonomy Management', 'wordpress-crud-abilities'),
        'description' => __('Abilities for managing categories, tags, and custom taxonomies.', 'wordpress-crud-abilities'),
    ]);

    wp_register_ability_category('settings', [
        'label'       => __('Site Settings', 'wordpress-crud-abilities'),
        'description' => __('Abilities for reading and modifying site settings.', 'wordpress-crud-abilities'),
    ]);
});
