<?php
/**
 * Contracts class: shortcodes, asset enqueuing and AJAX handlers.
 *
 * @package Meigas_Contratos
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Meigas_Contracts {

    public static function init() {
        add_shortcode( 'meigas_contratos_form', array( __CLASS__, 'render_form' ) );
        add_shortcode( 'meigas_contratos_admin', array( __CLASS__, 'render_admin_page' ) );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
        add_action( 'wp_ajax_meigas_save_pdf', array( __CLASS__, 'ajax_save_pdf' ) );
        add_action( 'wp_ajax_nopriv_meigas_save_pdf', array( __CLASS__, 'ajax_deny' ) );
        add_action( 'wp_ajax_meigas_upload_template', array( __CLASS__, 'ajax_upload_template' ) );
    }

    // ---------------------------------------------------------------
    // Shortcode: Prácticas / Voluntariado form
    // ---------------------------------------------------------------

    public static function render_form() {
        if ( ! is_user_logged_in() ) {
            return '<p>' . esc_html__( 'Debes iniciar sesión para acceder a este formulario.', 'meigas-contratos' ) . '</p>';
        }

        ob_start();
        include MEIGAS_CONTRATOS_DIR . 'templates/practicas-template.php';
        return ob_get_clean();
    }

    // ---------------------------------------------------------------
    // Shortcode: Admin contracts page
    // ---------------------------------------------------------------

    public static function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return '<p>' . esc_html__( 'No tienes permisos para ver esta página.', 'meigas-contratos' ) . '</p>';
        }

        ob_start();
        include MEIGAS_CONTRATOS_DIR . 'templates/contratos-template.php';
        return ob_get_clean();
    }

    // ---------------------------------------------------------------
    // Asset enqueuing
    // ---------------------------------------------------------------

    public static function enqueue_assets() {
        // Only enqueue on pages that use our shortcodes.
        global $post;
        if ( ! is_a( $post, 'WP_Post' ) ) {
            return;
        }
        if (
            ! has_shortcode( $post->post_content, 'meigas_contratos_form' ) &&
            ! has_shortcode( $post->post_content, 'meigas_contratos_admin' )
        ) {
            return;
        }

        // pdf-lib from CDN (MIT licence, no advisory issues at 1.17.x).
        wp_enqueue_script(
            'pdf-lib',
            'https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js',
            array(),
            '1.17.1',
            true
        );

        wp_enqueue_style(
            'meigas-contratos',
            MEIGAS_CONTRATOS_URL . 'assets/css/style.css',
            array(),
            MEIGAS_CONTRATOS_VERSION
        );

        wp_enqueue_script(
            'meigas-contratos',
            MEIGAS_CONTRATOS_URL . 'assets/js/contract-form.js',
            array( 'pdf-lib' ),
            MEIGAS_CONTRATOS_VERSION,
            true
        );

        wp_localize_script(
            'meigas-contratos',
            'meigasContratos',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'meigas_save_pdf' ),
                'userId'  => get_current_user_id(),
            )
        );
    }

    // ---------------------------------------------------------------
    // AJAX: save signed PDF
    // ---------------------------------------------------------------

    public static function ajax_save_pdf() {
        check_ajax_referer( 'meigas_save_pdf', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Acceso no autorizado.' ), 403 );
        }

        // Validate required POST fields.
        $required = array( 'tipo_contrato', 'nombre', 'dni', 'pdf_data' );
        foreach ( $required as $field ) {
            if ( empty( $_POST[ $field ] ) ) {
                wp_send_json_error(
                    array( 'message' => sprintf( 'Campo obligatorio ausente: %s', $field ) ),
                    400
                );
            }
        }

        $tipo_contrato = sanitize_text_field( wp_unslash( $_POST['tipo_contrato'] ) );
        $nombre        = sanitize_text_field( wp_unslash( $_POST['nombre'] ) );
        $dni           = sanitize_text_field( wp_unslash( $_POST['dni'] ) );

        // pdf_data is a base-64-encoded PDF sent from the browser.
        $pdf_data_b64 = sanitize_text_field( wp_unslash( $_POST['pdf_data'] ) );
        $pdf_bytes    = base64_decode( $pdf_data_b64, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions

        if ( false === $pdf_bytes ) {
            wp_send_json_error( array( 'message' => 'PDF inválido (base64 incorrecto).' ), 400 );
        }

        // Verify it starts with the PDF magic bytes.
        if ( strncmp( $pdf_bytes, '%PDF', 4 ) !== 0 ) {
            wp_send_json_error( array( 'message' => 'Los datos enviados no son un PDF válido.' ), 400 );
        }

        // Build a safe filename.
        $timestamp = gmdate( 'Ymd_His' );
        $safe_name = sanitize_file_name( $nombre );
        $filename  = "Contrato_{$tipo_contrato}_{$safe_name}_{$timestamp}.pdf";

        $uploads_dir = MEIGAS_CONTRATOS_UPLOADS_DIR;
        if ( ! file_exists( $uploads_dir ) ) {
            wp_mkdir_p( $uploads_dir );
        }

        $filepath = $uploads_dir . $filename;

        // phpcs:ignore WordPress.WP.AlternativeFunctions
        $bytes_written = file_put_contents( $filepath, $pdf_bytes );
        if ( false === $bytes_written ) {
            wp_send_json_error( array( 'message' => 'No se pudo guardar el PDF en el servidor.' ), 500 );
        }

        // Log to database.
        Meigas_Database::log_contract(
            array(
                'user_id'       => get_current_user_id(),
                'tipo_contrato' => $tipo_contrato,
                'nombre'        => $nombre,
                'dni'           => $dni,
                'pdf_filename'  => $filename,
            )
        );

        wp_send_json_success(
            array(
                'message'  => 'PDF guardado correctamente.',
                'filename' => $filename,
            )
        );
    }

    /**
     * Deny unauthenticated AJAX requests.
     */
    public static function ajax_deny() {
        wp_send_json_error( array( 'message' => 'Acceso no autorizado.' ), 403 );
    }

    // ---------------------------------------------------------------
    // AJAX: admin template upload
    // ---------------------------------------------------------------

    public static function ajax_upload_template() {
        check_ajax_referer( 'meigas_save_pdf', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Acceso no autorizado.' ), 403 );
        }

        if ( empty( $_FILES['template_pdf'] ) ) {
            wp_send_json_error( array( 'message' => 'No se recibió ningún archivo.' ), 400 );
        }

        $file = $_FILES['template_pdf']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

        // Only allow PDF uploads.
        if ( ! extension_loaded( 'fileinfo' ) ) {
            wp_send_json_error( array( 'message' => 'La extensión fileinfo de PHP no está disponible. Contacta con el administrador del servidor.' ), 500 );
        }
        $finfo = new finfo( FILEINFO_MIME_TYPE );
        $mime  = $finfo->file( $file['tmp_name'] );
        if ( false === $mime || 'application/pdf' !== $mime ) {
            wp_send_json_error( array( 'message' => 'Solo se permiten archivos PDF.' ), 400 );
        }

        $uploads_dir = MEIGAS_CONTRATOS_UPLOADS_DIR . 'templates/';
        if ( ! file_exists( $uploads_dir ) ) {
            wp_mkdir_p( $uploads_dir );
        }

        $filename    = sanitize_file_name( $file['name'] );
        $destination = $uploads_dir . $filename;

        if ( ! move_uploaded_file( $file['tmp_name'], $destination ) ) {
            wp_send_json_error( array( 'message' => 'No se pudo guardar la plantilla.' ), 500 );
        }

        wp_send_json_success(
            array(
                'message'  => 'Plantilla subida correctamente.',
                'filename' => $filename,
            )
        );
    }
}
