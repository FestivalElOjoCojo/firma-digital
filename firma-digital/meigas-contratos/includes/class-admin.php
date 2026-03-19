<?php
/**
 * Admin class: WordPress dashboard menu page listing all signed contracts.
 *
 * @package Meigas_Contratos
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Meigas_Admin {

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
        add_action( 'admin_post_meigas_download_pdf', array( __CLASS__, 'handle_download' ) );
    }

    public static function add_menu() {
        add_menu_page(
            __( 'Contratos Meigas', 'meigas-contratos' ),
            __( 'Contratos Meigas', 'meigas-contratos' ),
            'manage_options',
            'meigas-contratos',
            array( __CLASS__, 'render_dashboard' ),
            'dashicons-media-document',
            80
        );
    }

    public static function render_dashboard() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'No tienes permisos para acceder a esta página.', 'meigas-contratos' ) );
        }

        $contracts = Meigas_Database::get_all_contracts();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Contratos firmados', 'meigas-contratos' ); ?></h1>

            <?php if ( empty( $contracts ) ) : ?>
                <p><?php esc_html_e( 'Todavía no hay contratos firmados.', 'meigas-contratos' ); ?></p>
            <?php else : ?>
                <table class="widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'ID', 'meigas-contratos' ); ?></th>
                            <th><?php esc_html_e( 'Nombre', 'meigas-contratos' ); ?></th>
                            <th><?php esc_html_e( 'DNI / NIE', 'meigas-contratos' ); ?></th>
                            <th><?php esc_html_e( 'Tipo de contrato', 'meigas-contratos' ); ?></th>
                            <th><?php esc_html_e( 'Fecha de firma', 'meigas-contratos' ); ?></th>
                            <th><?php esc_html_e( 'PDF', 'meigas-contratos' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $contracts as $row ) : ?>
                            <tr>
                                <td><?php echo esc_html( $row->id ); ?></td>
                                <td><?php echo esc_html( $row->nombre ); ?></td>
                                <td><?php echo esc_html( $row->dni ); ?></td>
                                <td><?php echo esc_html( $row->tipo_contrato ); ?></td>
                                <td><?php echo esc_html( $row->signed_at ); ?></td>
                                <td>
                                    <a href="<?php echo esc_url( self::download_url( $row->pdf_filename ) ); ?>" target="_blank">
                                        <?php esc_html_e( 'Descargar PDF', 'meigas-contratos' ); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Build a secure, nonce-protected download URL for an admin-only PDF.
     *
     * @param string $filename
     * @return string
     */
    private static function download_url( $filename ) {
        return add_query_arg(
            array(
                'action'   => 'meigas_download_pdf',
                'file'     => rawurlencode( $filename ),
                '_wpnonce' => wp_create_nonce( 'meigas_download_pdf' ),
            ),
            admin_url( 'admin-post.php' )
        );
    }

    /**
     * Stream a signed PDF to the browser (admin-only).
     */
    public static function handle_download() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'No tienes permisos.', 'meigas-contratos' ) );
        }

        check_admin_referer( 'meigas_download_pdf' );

        $filename = isset( $_GET['file'] ) ? sanitize_file_name( rawurldecode( wp_unslash( $_GET['file'] ) ) ) : '';
        if ( empty( $filename ) ) {
            wp_die( esc_html__( 'Archivo no especificado.', 'meigas-contratos' ) );
        }

        $filepath = MEIGAS_CONTRATOS_UPLOADS_DIR . $filename;

        if ( ! file_exists( $filepath ) || ! is_file( $filepath ) ) {
            wp_die( esc_html__( 'El archivo no existe.', 'meigas-contratos' ) );
        }

        // Ensure the resolved path is inside the uploads directory.
        $real_uploads = realpath( MEIGAS_CONTRATOS_UPLOADS_DIR );
        $real_file    = realpath( $filepath );
        if ( false === $real_file || 0 !== strpos( $real_file, $real_uploads ) ) {
            wp_die( esc_html__( 'Acceso no permitido.', 'meigas-contratos' ) );
        }

        header( 'Content-Type: application/pdf' );
        // Sanitize filename for the Content-Disposition header to prevent header injection.
        $safe_header_filename = str_replace( array( '"', "\r", "\n", "\0" ), '', $filename );
        header( 'Content-Disposition: attachment; filename="' . $safe_header_filename . '"' );
        header( 'Content-Length: ' . filesize( $filepath ) );
        header( 'Cache-Control: private, no-cache, no-store' );
        // phpcs:ignore WordPress.WP.AlternativeFunctions
        readfile( $filepath );
        exit;
    }
}
