<?php
if ( ! defined( 'ABSPATH' ) ) exit;
define( 'BMW_VERSION', '1.2.10' );
define( 'BMW_DB_VERSION', '1.2.0' );
define( 'BMW_DIR', get_template_directory() );
define( 'BMW_URI', get_template_directory_uri() );

foreach ( [ 'theme-setup', 'database', 'user-roles', 'security', 'theme-settings', 'admin-ui', 'bib-generation', 'document-management', 'participant-management', 'participant-portal', 'participant-auth', 'receipt-generation', 'route-management', 'gallery-management', 'reports', 'extras', 'page-creation', 'admin-dashboard' ] as $f ) {
	require_once BMW_DIR . "/inc/{$f}.php";
}
