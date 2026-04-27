<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Registers custom post types and taxonomies (reserved for future extensibility).
 * Core data is stored in custom tables, but post types allow deeper WP integration.
 */
class BPAI_Post_Types {

    public static function init() {
        // No custom post types needed for this plugin's core functionality.
        // This class is a hook point for third-party extensions.
        do_action( 'bpai_register_post_types' );
    }
}
