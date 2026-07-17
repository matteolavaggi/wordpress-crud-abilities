<?php
/**
 * WordPress CRUD Abilities
 *
 * Provides standard CRUD abilities for WordPress content management via the
 * Abilities API, ready to be exposed through MCP (Model Context Protocol).
 *
 * @package     WordPress_CRUD_Abilities
 * @author      Matteo Lavaggi
 * @copyright   2026 Matteo Lavaggi
 * @license     GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       WordPress CRUD Abilities
 * Plugin URI:        https://github.com/matteolavaggi/wordpress-crud-abilities
 * Description:       Content CRUD abilities for the Abilities API (posts, pages, media, users, taxonomies, settings). Ready for MCP Adapter — no official WP content abilities package yet.
 * Version:           1.1.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            Matteo Lavaggi
 * Author URI:        https://github.com/matteolavaggi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wordpress-crud-abilities
 * Domain Path:       /languages
 * Requires Plugins:  abilities-api
 */

declare(strict_types=1);

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('WCRUD_VERSION', '1.1.0');
define('WCRUD_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WCRUD_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Check if Abilities API is available
 */
function wcrud_check_dependencies(): bool {
    if (!function_exists('wp_register_ability')) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p>';
            echo esc_html__('WordPress CRUD Abilities requires the Abilities API plugin to be installed and activated.', 'wordpress-crud-abilities');
            echo ' <a href="https://github.com/WordPress/abilities-api" target="_blank">Download Abilities API</a>';
            echo '</p></div>';
        });
        return false;
    }
    return true;
}

add_action('plugins_loaded', function () {
    if (!wcrud_check_dependencies()) {
        return;
    }

    // Load ability registrations
    require_once WCRUD_PLUGIN_DIR . 'includes/categories.php';
    require_once WCRUD_PLUGIN_DIR . 'includes/abilities/posts.php';
    require_once WCRUD_PLUGIN_DIR . 'includes/abilities/pages.php';
    require_once WCRUD_PLUGIN_DIR . 'includes/abilities/menus.php';
    require_once WCRUD_PLUGIN_DIR . 'includes/abilities/media.php';
    require_once WCRUD_PLUGIN_DIR . 'includes/abilities/taxonomies.php';
    require_once WCRUD_PLUGIN_DIR . 'includes/abilities/users.php';
    require_once WCRUD_PLUGIN_DIR . 'includes/abilities/settings.php';
    require_once WCRUD_PLUGIN_DIR . 'includes/abilities/search.php';
});
