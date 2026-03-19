<?php
/**
 * Plugin Name: Meigas da rúa – Gestión de Contratos
 * Plugin URI:  https://meigasdarua.org
 * Description: Gestión de contratos de prácticas y voluntariado con firma digital FNMT y generación automática de PDF firmado.
 * Version:     1.0.0
 * Author:      Meigas da rúa
 * License:     GPL-2.0-or-later
 * Text Domain: meigas-contratos
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MEIGAS_CONTRATOS_VERSION', '1.0.0' );
define( 'MEIGAS_CONTRATOS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MEIGAS_CONTRATOS_URL', plugin_dir_url( __FILE__ ) );
define( 'MEIGAS_CONTRATOS_UPLOADS_DIR', WP_CONTENT_DIR . '/uploads/firmados/' );
define( 'MEIGAS_CONTRATOS_UPLOADS_URL', WP_CONTENT_URL . '/uploads/firmados/' );

require_once MEIGAS_CONTRATOS_DIR . 'includes/class-database.php';
require_once MEIGAS_CONTRATOS_DIR . 'includes/class-contracts.php';
require_once MEIGAS_CONTRATOS_DIR . 'includes/class-admin.php';

register_activation_hook( __FILE__, array( 'Meigas_Database', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Meigas_Database', 'deactivate' ) );

add_action( 'plugins_loaded', 'meigas_contratos_init' );

/**
 * Initialise the plugin after all plugins are loaded.
 */
function meigas_contratos_init() {
    Meigas_Admin::init();
    Meigas_Contracts::init();
}
