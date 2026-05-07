<?php
/**
 * Plugin Name: Sitefix Lab Disable Mail
 * Description: Prevents all outbound mail in the local dummy lab.
 * Version: 1.0.0
 */

add_filter( 'pre_wp_mail', '__return_false' );

