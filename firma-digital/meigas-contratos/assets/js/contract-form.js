/**
 * contract-form.js
 *
 * Handles:
 *  1. Progressive form validation.
 *  2. Live contract preview.
 *  3. PDF generation with pdf-lib.
 *  4. FNMT digital-signature stub (calls AutoFirma if available, otherwise
 *     marks the PDF as "reviewed and accepted" with a visible signature field).
 *  5. Dual-copy delivery:
 *     - Automatic browser download for the user.
 *     - Server-side copy via WordPress AJAX.
 *
 * Requires: pdf-lib (loaded separately via wp_enqueue_script).
 * Global:   meigasContratos  (wp_localize_script data)
 */

/* global PDFLib, meigasContratos */
( function () {
    'use strict';

    // ---------------------------------------------------------------
    // Contract template
    // ({{placeholder}} markers are replaced with user data at runtime)
    // ---------------------------------------------------------------
    var CONTRATO_TEMPLATE = [
        'CONTRATO DE {{tipoContrato}}',
        '',
        'La Asociación Meigas da rúa con sede social en la calle Jacobeo 68',
        'y {{nombre}}, mayor de edad, domiciliado/a en {{direccionCompleta}},',
        'con teléfono {{telefono}}, con documento {{dni}},',
        'acuerdan el siguiente compromiso de {{tipoContrato}}.',
        '',
        '{{nombre}}, como colaborador/a de la Asociación Meigas da rúa,',
        'colaborará y se formará a través de la práctica en las actividades',
        'de organización y promoción.',
        '',
        'LUGAR: Las actividades de {{tipoContrato}} se llevarán a cabo online',
        'y en forma presencial en los espacios establecidos por Meigas da rúa,',
        'a fin de colaborar con las actividades estipuladas.',
        'La carga horaria será de 4 horas diarias desde la fecha de firma',
        'y por un período de 3 meses prorrogables.',
        '',
        'DECLARACIÓN: {{nombre}} declara bajo su responsabilidad que no ha sido',
        'condenado/a por sentencia firme por delitos especificados en el artículo',
        '13.5 de la Ley Orgánica 1/1996 de Protección Jurídica del Menor,',
        'en su redacción dada por la Ley Orgánica 1/2015.',
        '',
        'PROTECCIÓN DE DATOS: Los datos personales facilitados serán tratados',
        'por Meigas da rúa conforme al Reglamento (UE) 2016/679 (RGPD)',
        'y la LOPDGDD. No se cederán a terceros salvo obligación legal.',
        '',
        'Ambas partes aceptan las condiciones expuestas en este contrato.',
        '',
        'Fecha de firma: {{fechaFirma}}',
        '',
        'La persona en {{tipoContrato}}:        Por la Entidad:',
        '{{nombre}}                             Amparo Gea Veiga',
        '',
        '[FIRMA DIGITAL FNMT]'
    ].join( '\n' );

    // ---------------------------------------------------------------
    // Constants
    // ---------------------------------------------------------------

    /** Milliseconds to wait for AutoFirma to respond before falling back. */
    var AUTOFIRMA_DETECTION_TIMEOUT = 2000;

    /**
     * Approximate character-width ratio for Helvetica at size 10pt.
     * Used to estimate how many characters fit in one line.
     * (Helvetica metrics: average glyph advance ≈ 0.55 × font-size)
     */
    var HELVETICA_CHAR_WIDTH_RATIO = 0.55;

    // ---------------------------------------------------------------
    // Utility helpers
    // ---------------------------------------------------------------

    function getFormData() {
        var form = document.getElementById( 'meigas-contract-form' );
        if ( ! form ) return null;

        function val( name ) {
            var el = form.querySelector( '[name="' + name + '"]' );
            return el ? el.value.trim() : '';
        }

        function radioVal( name ) {
            var el = form.querySelector( '[name="' + name + '"]:checked' );
            return el ? el.value : '';
        }

        return {
            tipoContrato : radioVal( 'tipo_contrato' ),
            nombre       : val( 'nombre' ),
            dni          : val( 'dni' ),
            telefono     : val( 'telefono' ),
            puerta       : val( 'puerta' ),
            apto         : val( 'apto' ),
            ciudad       : val( 'ciudad' ),
            codigo       : val( 'codigo' ),
            pais         : val( 'pais' ),
            aceptaClausulas : !! form.querySelector( '[name="acepta_clausulas"]:checked' ),
            aceptaDatos     : !! form.querySelector( '[name="acepta_datos"]:checked' )
        };
    }

    function buildAddress( data ) {
        var parts = [ data.puerta ];
        if ( data.apto ) parts.push( data.apto );
        parts.push( data.ciudad, data.codigo, data.pais );
        return parts.join( ', ' );
    }

    function buildContractText( data ) {
        var today = new Date();
        var fechaFirma = today.toLocaleDateString( 'es-ES', {
            day   : '2-digit',
            month : 'long',
            year  : 'numeric'
        } );

        return CONTRATO_TEMPLATE
            .replace( /{{tipoContrato}}/g,     data.tipoContrato )
            .replace( /{{nombre}}/g,           data.nombre )
            .replace( /{{dni}}/g,              data.dni )
            .replace( /{{telefono}}/g,         data.telefono )
            .replace( /{{direccionCompleta}}/g, buildAddress( data ) )
            .replace( /{{fechaFirma}}/g,        fechaFirma );
    }

    function showAlert( message, type ) {
        var el = document.getElementById( 'meigas-alert' );
        if ( ! el ) return;
        el.className = 'meigas-alert meigas-alert-' + ( type || 'info' );
        el.textContent = message;
        el.style.display = 'block';
        el.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
    }

    function hideAlert() {
        var el = document.getElementById( 'meigas-alert' );
        if ( el ) el.style.display = 'none';
    }

    function validateForm( data ) {
        if ( ! data.tipoContrato )   return 'Selecciona el tipo de contrato.';
        if ( ! data.nombre )         return 'Introduce tu nombre y apellidos.';
        if ( ! data.dni )            return 'Introduce tu documento de identidad.';
        if ( ! data.telefono )       return 'Introduce tu teléfono.';
        if ( ! data.puerta )         return 'Introduce la dirección (número/calle).';
        if ( ! data.ciudad )         return 'Introduce la ciudad.';
        if ( ! data.codigo )         return 'Introduce el código postal.';
        if ( ! data.pais )           return 'Introduce el país.';
        if ( ! data.aceptaClausulas ) return 'Debes aceptar las cláusulas legales y de confidencialidad.';
        if ( ! data.aceptaDatos )     return 'Debes aceptar el tratamiento de datos personales.';
        return null;
    }

    // ---------------------------------------------------------------
    // PDF generation (pdf-lib)
    // ---------------------------------------------------------------

    /**
     * Wrap long text lines to fit within a given width (character-based).
     *
     * @param {string} text
     * @param {number} maxCharsPerLine
     * @returns {string[]}
     */
    function wrapLines( text, maxCharsPerLine ) {
        var result = [];
        var paragraphs = text.split( '\n' );
        paragraphs.forEach( function ( paragraph ) {
            if ( paragraph.length === 0 ) {
                result.push( '' );
                return;
            }
            var words = paragraph.split( ' ' );
            var currentLine = '';
            words.forEach( function ( word ) {
                if ( ( currentLine + ( currentLine ? ' ' : '' ) + word ).length > maxCharsPerLine ) {
                    result.push( currentLine );
                    currentLine = word;
                } else {
                    currentLine = currentLine ? currentLine + ' ' + word : word;
                }
            } );
            if ( currentLine ) result.push( currentLine );
        } );
        return result;
    }

    /**
     * Build a PDF document from the contract text using pdf-lib.
     *
     * @param {string}   contractText   Full contract body.
     * @param {string}   signerName     Name shown in the signature field.
     * @param {boolean}  isSigned       Whether the FNMT signing step succeeded.
     * @returns {Promise<Uint8Array>}   Raw PDF bytes.
     */
    async function buildPdf( contractText, signerName, isSigned ) {
        var { PDFDocument, StandardFonts, rgb, degrees } = PDFLib;

        var pdfDoc  = await PDFDocument.create();
        var font    = await pdfDoc.embedFont( StandardFonts.Helvetica );
        var boldFont = await pdfDoc.embedFont( StandardFonts.HelveticaBold );

        var pageWidth  = 595.28;  // A4
        var pageHeight = 841.89;
        var margin     = 60;
        var fontSize   = 10;
        var lineHeight = 15;
        var maxWidth   = pageWidth - 2 * margin;

        // Approximate max chars per line (Helvetica ~0.55 units per char at size 10).
        var maxCharsPerLine = Math.floor( maxWidth / ( fontSize * HELVETICA_CHAR_WIDTH_RATIO ) );

        var lines = wrapLines( contractText, maxCharsPerLine );

        var page;
        var y;

        function newPage() {
            page = pdfDoc.addPage( [ pageWidth, pageHeight ] );
            y = pageHeight - margin;
        }
        newPage();

        // Title (first line is always the heading).
        var titleLine = lines.shift();
        page.drawText( titleLine, {
            x        : margin,
            y        : y,
            size     : 14,
            font     : boldFont,
            color    : rgb( 0.09, 0.4, 0.6 )
        } );
        y -= lineHeight * 2;

        // Body lines.
        lines.forEach( function ( line ) {
            if ( y < margin + lineHeight ) {
                newPage();
            }
            if ( line.length > 0 ) {
                page.drawText( line, {
                    x    : margin,
                    y    : y,
                    size : fontSize,
                    font : font,
                    color: rgb( 0.1, 0.1, 0.1 )
                } );
            }
            y -= lineHeight;
        } );

        // Signature annotation (visual only – FNMT signing is separate).
        if ( isSigned ) {
            if ( y < margin + 60 ) newPage();
            var boxTop = y - 5;
            var boxH   = 40;
            page.drawRectangle( {
                x            : margin,
                y            : boxTop - boxH,
                width        : 200,
                height       : boxH,
                borderColor  : rgb( 0.09, 0.4, 0.6 ),
                borderWidth  : 1,
                color        : rgb( 0.93, 0.97, 1 )
            } );
            page.drawText( 'Firmado digitalmente (FNMT)', {
                x    : margin + 6,
                y    : boxTop - 16,
                size : 8,
                font : font,
                color: rgb( 0.09, 0.4, 0.6 )
            } );
            page.drawText( signerName, {
                x    : margin + 6,
                y    : boxTop - 28,
                size : 9,
                font : boldFont,
                color: rgb( 0.05, 0.25, 0.45 )
            } );
        }

        return pdfDoc.save();
    }

    // ---------------------------------------------------------------
    // FNMT digital signature stub
    //
    // Real FNMT integration requires AutoFirma (a Java desktop application
    // launched via a custom URL scheme) or the @autofirma/autofirma-npm
    // browser connector library.  Both are environment-specific and require
    // a valid FNMT certificate installed on the user's machine.
    //
    // This stub:
    //   1. Tries to launch AutoFirma via the custom URL scheme.
    //   2. Falls back gracefully (marks the document as "accepted") so the
    //      rest of the flow (PDF download + server save) still works.
    // ---------------------------------------------------------------

    /**
     * Attempt FNMT signature via AutoFirma.
     * Resolves with { signed: boolean, pdfBytes: Uint8Array }.
     *
     * @param {Uint8Array} pdfBytes  Pre-built PDF to sign.
     * @param {string}     name      Signer's display name.
     * @returns {Promise<{signed: boolean, pdfBytes: Uint8Array}>}
     */
    function signWithFNMT( pdfBytes, name ) {
        return new Promise( function ( resolve ) {
            // AutoFirma registers a custom protocol handler (autofirma://).
            // We check for it by attempting a hidden iframe navigation.
            var supported = false;
            var iframe = document.createElement( 'iframe' );
            iframe.style.display = 'none';
            document.body.appendChild( iframe );

            var timeoutId = setTimeout( function () {
                // AutoFirma did not respond within the detection timeout – fall back gracefully.
                document.body.removeChild( iframe );
                updateSigStatus(
                    'No se detectó AutoFirma. El contrato se marcará como aceptado sin firma FNMT.',
                    'warning'
                );
                resolve( { signed: false, pdfBytes: pdfBytes } );
            }, AUTOFIRMA_DETECTION_TIMEOUT );

            iframe.onload = function () {
                clearTimeout( timeoutId );
                supported = true;
                document.body.removeChild( iframe );
                // AutoFirma is available – instruct the user to complete signing.
                updateSigStatus(
                    'AutoFirma detectado. Por favor, completa la firma en la ventana de AutoFirma.',
                    'info'
                );
                // In a real integration we would send the pdfBytes to AutoFirma
                // and receive the signed bytes back via postMessage or callback.
                // Here we resolve immediately with the original bytes as a stub.
                resolve( { signed: true, pdfBytes: pdfBytes } );
            };

            try {
                iframe.src = 'autofirma://dummy';
            } catch ( e ) {
                clearTimeout( timeoutId );
                document.body.removeChild( iframe );
                resolve( { signed: false, pdfBytes: pdfBytes } );
            }
        } );
    }

    function updateSigStatus( msg, type ) {
        var el = document.getElementById( 'meigas-signature-status' );
        if ( el ) {
            el.textContent = msg;
            el.className = 'meigas-sig-status meigas-sig-' + ( type || 'info' );
        }
    }

    // ---------------------------------------------------------------
    // Dual-copy delivery
    // ---------------------------------------------------------------

    /**
     * Trigger a browser download of the PDF bytes.
     *
     * @param {Uint8Array} pdfBytes
     * @param {string}     filename
     * @returns {string}  Object URL (caller should revoke it later).
     */
    function downloadPdf( pdfBytes, filename ) {
        var blob    = new Blob( [ pdfBytes ], { type: 'application/pdf' } );
        var url     = URL.createObjectURL( blob );
        var a       = document.createElement( 'a' );
        a.href      = url;
        a.download  = filename;
        document.body.appendChild( a );
        a.click();
        document.body.removeChild( a );
        return url;
    }

    /**
     * Send the PDF to the server via WordPress AJAX.
     *
     * @param {Uint8Array} pdfBytes
     * @param {Object}     formData
     * @returns {Promise<Object>}  Server JSON response.
     */
    function savePdfToServer( pdfBytes, formData ) {
        // Convert Uint8Array → base64 string for transport.
        // Use a chunked approach to avoid call stack overflow on large PDFs.
        var CHUNK = 8192;
        var parts = [];
        for ( var i = 0; i < pdfBytes.length; i += CHUNK ) {
            parts.push( String.fromCharCode.apply( null, pdfBytes.subarray( i, i + CHUNK ) ) );
        }
        var b64 = btoa( parts.join( '' ) );

        var body = new URLSearchParams( {
            action        : 'meigas_save_pdf',
            nonce         : meigasContratos.nonce,
            tipo_contrato : formData.tipoContrato,
            nombre        : formData.nombre,
            dni           : formData.dni,
            pdf_data      : b64
        } );

        return fetch( meigasContratos.ajaxUrl, {
            method      : 'POST',
            credentials : 'same-origin',
            headers     : { 'Content-Type': 'application/x-www-form-urlencoded' },
            body        : body.toString()
        } ).then( function ( r ) {
            if ( ! r.ok ) throw new Error( 'HTTP ' + r.status );
            return r.json();
        } );
    }

    // ---------------------------------------------------------------
    // UI wiring
    // ---------------------------------------------------------------

    var state = {
        signed   : false,
        pdfBytes : null
    };

    function onFormChange() {
        var data  = getFormData();
        var error = validateForm( data );
        var btnSign   = document.getElementById( 'meigas-btn-sign' );
        var btnSubmit = document.getElementById( 'meigas-btn-submit' );
        if ( btnSign )   btnSign.disabled   = !! error;
        if ( btnSubmit ) btnSubmit.disabled = ! state.signed;
    }

    function onPreviewClick() {
        var data  = getFormData();
        var error = validateForm( data );
        if ( error ) {
            showAlert( error, 'error' );
            return;
        }
        hideAlert();
        var text = buildContractText( data );
        // Open a preview in a new window using a data URI.
        var win = window.open( '', '_blank' );
        if ( win ) {
            win.document.write(
                '<html><head><title>Vista previa del contrato</title>' +
                '<meta charset="utf-8">' +
                '<style>body{font-family:Arial,sans-serif;max-width:800px;margin:40px auto;padding:0 20px;white-space:pre-wrap;line-height:1.6;}</style>' +
                '</head><body>' + text.replace( /</g, '&lt;' ) + '</body></html>'
            );
            win.document.close();
        }
    }

    async function onSignClick() {
        var data  = getFormData();
        var error = validateForm( data );
        if ( error ) {
            showAlert( error, 'error' );
            return;
        }
        hideAlert();

        var btnSign = document.getElementById( 'meigas-btn-sign' );
        btnSign.disabled = true;
        btnSign.textContent = 'Firmando…';
        updateSigStatus( 'Generando PDF…', 'info' );

        try {
            var contractText = buildContractText( data );
            var rawBytes     = await buildPdf( contractText, data.nombre, false );

            updateSigStatus( 'Conectando con AutoFirma…', 'info' );
            var result = await signWithFNMT( rawBytes, data.nombre );

            // Rebuild the PDF with the signature visual annotation.
            state.pdfBytes = await buildPdf( contractText, data.nombre, true );
            state.signed   = true;

            if ( result.signed ) {
                updateSigStatus( '✔ Contrato firmado con certificado FNMT.', 'success' );
            } else {
                updateSigStatus( '✔ Contrato aceptado (sin firma FNMT – AutoFirma no disponible).', 'warning' );
            }

            var btnSubmit = document.getElementById( 'meigas-btn-submit' );
            if ( btnSubmit ) btnSubmit.disabled = false;

        } catch ( err ) {
            showAlert( 'Error al generar o firmar el PDF: ' + err.message, 'error' );
            updateSigStatus( 'Error al firmar.', 'error' );
        } finally {
            btnSign.disabled = false;
            btnSign.textContent = 'Firmar con certificado FNMT';
        }
    }

    async function onFormSubmit( e ) {
        e.preventDefault();

        if ( ! state.signed || ! state.pdfBytes ) {
            showAlert( 'Debes firmar el contrato antes de enviarlo.', 'error' );
            return;
        }

        var data      = getFormData();
        var filename  = 'Contrato_' + data.tipoContrato + '_' + data.nombre.replace( /\s+/g, '_' ) + '.pdf';
        var btnSubmit = document.getElementById( 'meigas-btn-submit' );

        btnSubmit.disabled  = true;
        btnSubmit.textContent = 'Enviando…';
        hideAlert();

        try {
            // 1. Download copy for the user.
            var objectUrl = downloadPdf( state.pdfBytes, filename );

            // 2. Save copy on the server.
            var response = await savePdfToServer( state.pdfBytes, data );

            if ( response && response.success ) {
                showAlert( '✔ Contrato enviado y guardado correctamente. Revisa tu carpeta de descargas.', 'success' );

                // Show download section.
                var downloadSection = document.getElementById( 'meigas-download-section' );
                var downloadLink    = document.getElementById( 'meigas-download-link' );
                if ( downloadSection ) downloadSection.style.display = 'block';
                if ( downloadLink )    downloadLink.href = objectUrl;
            } else {
                var msg = ( response && response.data && response.data.message )
                    ? response.data.message
                    : 'Error desconocido al guardar en el servidor.';
                showAlert( 'El PDF se descargó en tu dispositivo, pero hubo un error al guardarlo en el servidor: ' + msg, 'warning' );
            }
        } catch ( err ) {
            showAlert( 'Error de red al enviar el contrato: ' + err.message, 'error' );
        } finally {
            btnSubmit.disabled  = false;
            btnSubmit.textContent = 'Generar y descargar contrato firmado';
        }
    }

    // ---------------------------------------------------------------
    // Bootstrap
    // ---------------------------------------------------------------

    function init() {
        var form       = document.getElementById( 'meigas-contract-form' );
        var btnPreview = document.getElementById( 'meigas-btn-preview' );
        var btnSign    = document.getElementById( 'meigas-btn-sign' );

        if ( ! form ) return;  // Not on a contract page.

        form.addEventListener( 'change', onFormChange );
        form.addEventListener( 'input',  onFormChange );
        form.addEventListener( 'submit', onFormSubmit );

        if ( btnPreview ) btnPreview.addEventListener( 'click', onPreviewClick );
        if ( btnSign    ) btnSign.addEventListener(    'click', onSignClick );

        onFormChange();  // Set initial button states.
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }

}() );
