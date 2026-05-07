<?php
/**
 * Drop all WordPress tables for the configured table prefix.
 *
 * This is intended only for disposable lab databases. It requires both:
 *
 *   SITEFIX_ALLOW_DB_RESET=yes php tools/reset-db.php --yes
 *
 * Then run:
 *
 *   php tools/install-local.php
 */

if ( PHP_SAPI !== 'cli' ) {
	fwrite( STDERR, "This script can only run from CLI.\n" );
	exit( 1 );
}

if ( ! in_array( '--yes', $argv, true ) || 'yes' !== getenv( 'SITEFIX_ALLOW_DB_RESET' ) ) {
	fwrite( STDERR, "Refusing to reset DB.\n" );
	fwrite( STDERR, "Run exactly: SITEFIX_ALLOW_DB_RESET=yes php tools/reset-db.php --yes\n" );
	exit( 1 );
}

define( 'WP_INSTALLING', true );

require_once dirname( __DIR__ ) . '/wp-load.php';

global $wpdb, $table_prefix;

if ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) {
	$db_file = trailingslashit( DB_DIR ) . DB_FILE;

	if ( is_file( $db_file ) ) {
		unlink( $db_file );
		echo "Deleted SQLite database {$db_file}\n";
	} else {
		echo "No SQLite database found at {$db_file}\n";
	}

	exit( 0 );
}

$prefix = $table_prefix;

if ( '' === $prefix || strlen( $prefix ) < 3 ) {
	fwrite( STDERR, "Refusing to drop tables for an empty or suspiciously short prefix.\n" );
	exit( 1 );
}

$like = $wpdb->esc_like( $prefix ) . '%';
$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $like ) );

if ( empty( $tables ) ) {
	echo "No tables found for prefix {$prefix}.\n";
	exit( 0 );
}

$wpdb->query( 'SET FOREIGN_KEY_CHECKS=0' );

foreach ( $tables as $table ) {
	if ( 0 !== strpos( $table, $prefix ) ) {
		continue;
	}

	$wpdb->query( 'DROP TABLE IF EXISTS `' . str_replace( '`', '``', $table ) . '`' );
	echo "Dropped {$table}\n";
}

$wpdb->query( 'SET FOREIGN_KEY_CHECKS=1' );

echo "Database reset complete for prefix {$prefix}.\n";
