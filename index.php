<?php
/*
Plugin Name: Export Media Library
Plugin URI: https://github.com/massedge/wordpress-plugin-export-media-library
Description: Allows admins to export media library files as a compressed zip archive.
Version: 5.0.0
Requires at least: 5.2
Requires PHP: 7.4
Author: Mass Edge Technologies Inc.
Author URI: https://www.massedge.com/
License: GPL3
License URI: https://www.gnu.org/licenses/gpl-3.0.html
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

define( 'MASSEDGE_WORDPRESS_PLUGIN_EXPORT_MEDIA_LIBRARY_PLUGIN_PATH', __FILE__ );
require 'run.php';
