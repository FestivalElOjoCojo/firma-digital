<?php
/**
 * Template: Prácticas / Voluntariado form page.
 * Rendered by the [meigas_contratos_form] shortcode.
 *
 * @package Meigas_Contratos
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_user = wp_get_current_user();
?>
<div class="meigas-contratos-wrap" id="meigas-contratos-app">

    <h2><?php esc_html_e( 'Contrato de Prácticas / Voluntariado', 'meigas-contratos' ); ?></h2>
    <p class="meigas-intro">
        <?php esc_html_e( 'Por favor, rellena todos los campos obligatorios y firma digitalmente el contrato con tu certificado FNMT.', 'meigas-contratos' ); ?>
    </p>

    <div id="meigas-alert" class="meigas-alert" role="alert" aria-live="polite" style="display:none;"></div>

    <form id="meigas-contract-form" novalidate>
        <?php wp_nonce_field( 'meigas_save_pdf', 'meigas_nonce' ); ?>

        <!-- Tipo de contrato -->
        <fieldset class="meigas-fieldset">
            <legend><?php esc_html_e( 'Tipo de contrato', 'meigas-contratos' ); ?> *</legend>
            <label class="meigas-radio">
                <input type="radio" name="tipo_contrato" value="Prácticas" required>
                <?php esc_html_e( 'Prácticas', 'meigas-contratos' ); ?>
            </label>
            <label class="meigas-radio">
                <input type="radio" name="tipo_contrato" value="Voluntariado" required>
                <?php esc_html_e( 'Voluntariado', 'meigas-contratos' ); ?>
            </label>
        </fieldset>

        <!-- Datos personales -->
        <fieldset class="meigas-fieldset">
            <legend><?php esc_html_e( 'Datos personales', 'meigas-contratos' ); ?></legend>

            <div class="meigas-field">
                <label for="mc-nombre"><?php esc_html_e( 'Nombre y apellidos', 'meigas-contratos' ); ?> *</label>
                <input type="text" id="mc-nombre" name="nombre" required autocomplete="name"
                    value="<?php echo esc_attr( $current_user->display_name ); ?>">
            </div>

            <div class="meigas-field">
                <label for="mc-dni"><?php esc_html_e( 'Documento de identidad (DNI/NIE/Pasaporte)', 'meigas-contratos' ); ?> *</label>
                <input type="text" id="mc-dni" name="dni" required autocomplete="off" placeholder="12345678A">
            </div>

            <div class="meigas-field">
                <label for="mc-telefono"><?php esc_html_e( 'Teléfono', 'meigas-contratos' ); ?> *</label>
                <input type="tel" id="mc-telefono" name="telefono" required autocomplete="tel">
            </div>
        </fieldset>

        <!-- Dirección -->
        <fieldset class="meigas-fieldset">
            <legend><?php esc_html_e( 'Dirección', 'meigas-contratos' ); ?></legend>

            <div class="meigas-field">
                <label for="mc-puerta"><?php esc_html_e( 'Número de puerta / calle', 'meigas-contratos' ); ?> *</label>
                <input type="text" id="mc-puerta" name="puerta" required autocomplete="address-line1">
            </div>

            <div class="meigas-field">
                <label for="mc-apto"><?php esc_html_e( 'Apartamento / piso', 'meigas-contratos' ); ?></label>
                <input type="text" id="mc-apto" name="apto" autocomplete="address-line2">
            </div>

            <div class="meigas-field">
                <label for="mc-ciudad"><?php esc_html_e( 'Ciudad', 'meigas-contratos' ); ?> *</label>
                <input type="text" id="mc-ciudad" name="ciudad" required autocomplete="address-level2">
            </div>

            <div class="meigas-field">
                <label for="mc-codigo"><?php esc_html_e( 'Código postal', 'meigas-contratos' ); ?> *</label>
                <input type="text" id="mc-codigo" name="codigo" required autocomplete="postal-code">
            </div>

            <div class="meigas-field">
                <label for="mc-pais"><?php esc_html_e( 'País', 'meigas-contratos' ); ?> *</label>
                <input type="text" id="mc-pais" name="pais" required autocomplete="country-name" value="España">
            </div>
        </fieldset>

        <!-- Cláusulas legales -->
        <fieldset class="meigas-fieldset">
            <legend><?php esc_html_e( 'Cláusulas legales y confidencialidad', 'meigas-contratos' ); ?></legend>

            <div class="meigas-clauses">
                <p>
                    <?php
                    esc_html_e(
                        'La persona firmante declara bajo su responsabilidad que no ha sido condenada por sentencia firme por ninguno de los delitos contemplados en el artículo 13.5 de la Ley Orgánica 1/1996, de Protección Jurídica del Menor, en su redacción dada por la Ley Orgánica 1/2015.',
                        'meigas-contratos'
                    );
                    ?>
                </p>
                <p>
                    <?php
                    esc_html_e(
                        'Los datos personales facilitados serán tratados por Meigas da rúa con la finalidad de gestionar la relación de prácticas/voluntariado, conforme al Reglamento (UE) 2016/679 (RGPD) y la LOPDGDD. No se cederán a terceros salvo obligación legal.',
                        'meigas-contratos'
                    );
                    ?>
                </p>
            </div>

            <label class="meigas-checkbox">
                <input type="checkbox" id="mc-acepta-clausulas" name="acepta_clausulas" required>
                <?php esc_html_e( 'He leído y acepto las cláusulas legales y de confidencialidad.', 'meigas-contratos' ); ?> *
            </label>

            <label class="meigas-checkbox">
                <input type="checkbox" id="mc-acepta-datos" name="acepta_datos" required>
                <?php esc_html_e( 'Consiento el tratamiento de mis datos personales para la gestión de este contrato.', 'meigas-contratos' ); ?> *
            </label>
        </fieldset>

        <!-- Firma digital FNMT -->
        <fieldset class="meigas-fieldset">
            <legend><?php esc_html_e( 'Firma digital FNMT', 'meigas-contratos' ); ?></legend>

            <p class="meigas-fnmt-info">
                <?php
                esc_html_e(
                    'La firma se realizará mediante tu certificado digital FNMT. Asegúrate de tener instalado AutoFirma o el componente de firma FNMT en tu navegador.',
                    'meigas-contratos'
                );
                ?>
                <a href="https://www.sede.fnmt.gob.es/certificados/persona-fisica" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'Más información sobre el certificado FNMT', 'meigas-contratos' ); ?>
                </a>
            </p>

            <div id="meigas-signature-area" class="meigas-signature-area">
                <p id="meigas-signature-status" class="meigas-sig-status">
                    <?php esc_html_e( 'Pendiente de firma', 'meigas-contratos' ); ?>
                </p>
                <button type="button" id="meigas-btn-preview" class="meigas-btn meigas-btn-secondary">
                    <?php esc_html_e( 'Vista previa del contrato', 'meigas-contratos' ); ?>
                </button>
                <button type="button" id="meigas-btn-sign" class="meigas-btn meigas-btn-primary" disabled>
                    <?php esc_html_e( 'Firmar con certificado FNMT', 'meigas-contratos' ); ?>
                </button>
            </div>
        </fieldset>

        <div class="meigas-actions">
            <button type="submit" id="meigas-btn-submit" class="meigas-btn meigas-btn-success" disabled>
                <?php esc_html_e( 'Generar y descargar contrato firmado', 'meigas-contratos' ); ?>
            </button>
        </div>
    </form>

    <!-- Progress / download section (shown after successful sign) -->
    <div id="meigas-download-section" style="display:none;" class="meigas-download-section">
        <h3><?php esc_html_e( '✔ Contrato firmado correctamente', 'meigas-contratos' ); ?></h3>
        <p><?php esc_html_e( 'Tu contrato ha sido firmado, descargado y guardado en nuestros registros.', 'meigas-contratos' ); ?></p>
        <a id="meigas-download-link" href="#" class="meigas-btn meigas-btn-primary" download>
            <?php esc_html_e( 'Descargar de nuevo', 'meigas-contratos' ); ?>
        </a>
    </div>

</div><!-- /.meigas-contratos-wrap -->
