<?php
/**
 * Database class: handles plugin activation, deactivation and schema.
 *
 * @package Meigas_Contratos
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Meigas_Database {

    /** Name (without prefix) of the contracts log table. */
    const TABLE = 'meigas_contratos';

    /**
     * Run on plugin activation.
     *  - Creates the uploads directory.
     *  - Creates the database table.
     *  - Creates the two private pages if they do not already exist.
     */
    public static function activate() {
        self::create_uploads_dir();
        self::create_table();
        self::create_pages();
    }

    /**
     * Run on plugin deactivation (non-destructive – keeps data).
     */
    public static function deactivate() {
        // Intentionally left blank to preserve data on deactivation.
    }

    // ---------------------------------------------------------------
    // Private helpers
    // ---------------------------------------------------------------

    private static function create_uploads_dir() {
        $dir = MEIGAS_CONTRATOS_UPLOADS_DIR;
        if ( ! file_exists( $dir ) ) {
            wp_mkdir_p( $dir );
        }

        // Place an .htaccess so the folder is not publicly browsable.
        $htaccess = $dir . '.htaccess';
        if ( ! file_exists( $htaccess ) ) {
            $written = file_put_contents( // phpcs:ignore WordPress.WP.AlternativeFunctions
                $htaccess,
                "Options -Indexes\n"
            );
            if ( false === $written ) {
                // Non-fatal: log a warning but continue activation.
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions
                error_log( '[meigas-contratos] Could not write .htaccess to ' . $htaccess );
            }
        }

        // Prevent direct PHP execution.
        $index = $dir . 'index.php';
        if ( ! file_exists( $index ) ) {
            $written = file_put_contents( // phpcs:ignore WordPress.WP.AlternativeFunctions
                $index,
                "<?php // Silence is golden.\n"
            );
            if ( false === $written ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions
                error_log( '[meigas-contratos] Could not write index.php to ' . $index );
            }
        }
    }

    private static function create_table() {
        global $wpdb;

        $table   = $wpdb->prefix . self::TABLE;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id       BIGINT UNSIGNED NOT NULL,
            tipo_contrato VARCHAR(50)     NOT NULL,
            nombre        VARCHAR(255)    NOT NULL,
            dni           VARCHAR(50)     NOT NULL,
            pdf_filename  VARCHAR(255)    NOT NULL,
            signed_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Create the two private pages used by the plugin (idempotent).
     */
    private static function create_pages() {
        $pages = array(
            array(
                'slug'  => 'contratos',
                'title' => 'Contratos',
                'content' => '[meigas_contratos_admin]',
            ),
            array(
                'slug'  => 'practicas-voluntariado',
                'title' => 'Prácticas / Voluntariado',
                'content' => '[meigas_contratos_form]',
            ),
        );

        foreach ( $pages as $page ) {
            $existing = get_page_by_path( $page['slug'] );
            if ( $existing ) {
                continue;
            }
            wp_insert_post(
                array(
                    'post_title'   => $page['title'],
                    'post_name'    => $page['slug'],
                    'post_content' => $page['content'],
                    'post_status'  => 'private',
                    'post_type'    => 'page',
                )
            );
        }
    }

    // ---------------------------------------------------------------
    // Public query helpers
    // ---------------------------------------------------------------

    /**
     * Log a signed contract to the database.
     *
     * @param array $data {
     *     @type int    $user_id       WordPress user ID.
     *     @type string $tipo_contrato Contract type (Prácticas|Voluntariado).
     *     @type string $nombre        Full name.
     *     @type string $dni           Identity document.
     *     @type string $pdf_filename  Stored PDF filename.
     * }
     * @return int|false Inserted row ID or false on failure.
     */
    public static function log_contract( array $data ) {
        global $wpdb;

        $table = $wpdb->prefix . self::TABLE;

        $result = $wpdb->insert(
            $table,
            array(
                'user_id'       => absint( $data['user_id'] ),
                'tipo_contrato' => sanitize_text_field( $data['tipo_contrato'] ),
                'nombre'        => sanitize_text_field( $data['nombre'] ),
                'dni'           => sanitize_text_field( $data['dni'] ),
                'pdf_filename'  => sanitize_file_name( $data['pdf_filename'] ),
                'signed_at'     => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s' )
        );

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Return all logged contracts (newest first).
     *
     * @return array
     */
    public static function get_all_contracts() {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY signed_at DESC" );
    }
}
