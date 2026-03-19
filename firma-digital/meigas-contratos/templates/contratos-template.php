<?php
/**
 * Template: Contratos admin page.
 * Rendered by the [meigas_contratos_admin] shortcode.
 *
 * @package Meigas_Contratos
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$contracts = Meigas_Database::get_all_contracts();

// Build upload URL for template PDFs.
$upload_url = admin_url( 'admin-ajax.php' );
?>
<div class="meigas-contratos-wrap meigas-admin-page">

    <h2><?php esc_html_e( 'Panel de administración – Contratos', 'meigas-contratos' ); ?></h2>

    <!-- Upload section -->
    <section class="meigas-admin-section">
        <h3><?php esc_html_e( 'Subir plantilla de contrato (PDF)', 'meigas-contratos' ); ?></h3>
        <div id="meigas-upload-alert" class="meigas-alert" role="alert" aria-live="polite" style="display:none;"></div>
        <form id="meigas-upload-form" enctype="multipart/form-data">
            <?php wp_nonce_field( 'meigas_save_pdf', 'meigas_nonce' ); ?>
            <input type="hidden" name="action" value="meigas_upload_template">
            <div class="meigas-field">
                <label for="mc-template-pdf"><?php esc_html_e( 'Seleccionar PDF', 'meigas-contratos' ); ?></label>
                <input type="file" id="mc-template-pdf" name="template_pdf" accept="application/pdf" required>
            </div>
            <button type="submit" class="meigas-btn meigas-btn-primary">
                <?php esc_html_e( 'Subir plantilla', 'meigas-contratos' ); ?>
            </button>
        </form>
    </section>

    <!-- Contracts list -->
    <section class="meigas-admin-section">
        <h3><?php esc_html_e( 'Contratos firmados', 'meigas-contratos' ); ?></h3>

        <?php if ( empty( $contracts ) ) : ?>
            <p><?php esc_html_e( 'Todavía no hay contratos firmados.', 'meigas-contratos' ); ?></p>
        <?php else : ?>
            <div class="meigas-table-scroll">
                <table class="meigas-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'ID', 'meigas-contratos' ); ?></th>
                            <th><?php esc_html_e( 'Nombre', 'meigas-contratos' ); ?></th>
                            <th><?php esc_html_e( 'DNI / NIE', 'meigas-contratos' ); ?></th>
                            <th><?php esc_html_e( 'Tipo', 'meigas-contratos' ); ?></th>
                            <th><?php esc_html_e( 'Fecha', 'meigas-contratos' ); ?></th>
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
                                    <a href="<?php echo esc_url( add_query_arg(
                                        array(
                                            'action'   => 'meigas_download_pdf',
                                            'file'     => rawurlencode( $row->pdf_filename ),
                                            '_wpnonce' => wp_create_nonce( 'meigas_download_pdf' ),
                                        ),
                                        admin_url( 'admin-post.php' )
                                    ) ); ?>" target="_blank">
                                        <?php esc_html_e( 'Descargar', 'meigas-contratos' ); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

</div><!-- /.meigas-contratos-wrap -->

<script>
(function () {
    'use strict';
    var form = document.getElementById('meigas-upload-form');
    var alert = document.getElementById('meigas-upload-alert');

    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var data = new FormData(form);

        fetch('<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>', {
            method: 'POST',
            body: data
        })
        .then(function (r) { return r.json(); })
        .then(function (json) {
            alert.style.display = 'block';
            if (json.success) {
                alert.className = 'meigas-alert meigas-alert-success';
                alert.textContent = json.data.message;
                form.reset();
            } else {
                alert.className = 'meigas-alert meigas-alert-error';
                alert.textContent = json.data ? json.data.message : '<?php echo esc_js( __( 'Error desconocido.', 'meigas-contratos' ) ); ?>';
            }
        })
        .catch(function () {
            alert.style.display = 'block';
            alert.className = 'meigas-alert meigas-alert-error';
            alert.textContent = '<?php echo esc_js( __( 'Error de red.', 'meigas-contratos' ) ); ?>';
        });
    });
}());
</script>
