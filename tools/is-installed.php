<?php
/**
 * Exit 0 when WordPress is installed for the configured database/prefix.
 * Exit 1 when the configured database is reachable but empty/uninstalled.
 */

define( 'WP_INSTALLING', true );

require_once dirname( __DIR__ ) . '/wp-load.php';

exit( is_blog_installed() ? 0 : 1 );

