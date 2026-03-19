# Meigas da rúa – Gestión de Contratos

Plugin de WordPress para la gestión de contratos de prácticas y voluntariado con firma digital FNMT y generación automática de PDF firmado.

---

## Índice

1. [Requisitos](#requisitos)
2. [Instalación](#instalación)
3. [Estructura del plugin](#estructura-del-plugin)
4. [Configuración](#configuración)
5. [Uso](#uso)
   - [Página Prácticas / Voluntariado](#página-prácticas--voluntariado)
   - [Panel de administración](#panel-de-administración)
6. [Firma digital FNMT](#firma-digital-fnmt)
7. [Almacenamiento de PDFs](#almacenamiento-de-pdfs)
8. [Control de acceso](#control-de-acceso)
9. [Base de datos](#base-de-datos)
10. [Desinstalación](#desinstalación)
11. [Seguridad](#seguridad)
12. [Preguntas frecuentes](#preguntas-frecuentes)

---

## Requisitos

| Componente         | Versión mínima |
|--------------------|----------------|
| WordPress          | 5.9            |
| PHP                | 7.4            |
| MySQL / MariaDB    | 5.7 / 10.3     |
| Navegador usuario  | Chrome 80+, Firefox 75+, Edge 80+ |
| AutoFirma (FNMT)   | 1.8+ (instalado en el equipo del firmante) |

---

## Instalación

1. Descarga o clona este repositorio.
2. Copia la carpeta `meigas-contratos/` en `wp-content/plugins/`.
3. En el panel de WordPress ve a **Plugins → Plugins instalados** y activa **Meigas da rúa – Gestión de Contratos**.
4. La activación:
   - Crea la tabla `wp_meigas_contratos` en la base de datos.
   - Crea la carpeta `wp-content/uploads/firmados/` con protección `.htaccess`.
   - Crea dos páginas privadas: **Contratos** (`/contratos`) y **Prácticas / Voluntariado** (`/practicas-voluntariado`).

---

## Estructura del plugin

```
meigas-contratos/
├── meigas-contratos.php          ← Archivo principal del plugin
├── includes/
│   ├── class-admin.php           ← Menú WP-Admin y descarga segura de PDFs
│   ├── class-contracts.php       ← Shortcodes, encolado de assets y handlers AJAX
│   └── class-database.php        ← Activación, esquema y consultas de BD
├── templates/
│   ├── practicas-template.php    ← Formulario Prácticas / Voluntariado
│   └── contratos-template.php    ← Panel admin de contratos (shortcode)
├── assets/
│   ├── js/
│   │   └── contract-form.js      ← Generación de PDF, firma FNMT y envío AJAX
│   └── css/
│       └── style.css             ← Estilos del plugin
└── README.md                     ← Esta documentación
```

---

## Configuración

No se requiere configuración adicional tras la activación. Los PDFs firmados se guardan automáticamente en:

```
wp-content/uploads/firmados/
```

Las plantillas de contrato subidas por el administrador se guardan en:

```
wp-content/uploads/firmados/templates/
```

---

## Uso

### Página Prácticas / Voluntariado

URL: `/practicas-voluntariado` (página privada, requiere inicio de sesión)

Shortcode: `[meigas_contratos_form]`

**Flujo del usuario:**

1. El usuario inicia sesión en WordPress.
2. Accede a la página `/practicas-voluntariado`.
3. Rellena todos los campos obligatorios:
   - Tipo de contrato (Prácticas / Voluntariado)
   - Nombre y apellidos
   - Documento de identidad (DNI/NIE/Pasaporte)
   - Teléfono
   - Dirección completa (calle, apartamento, ciudad, código postal, país)
   - Acepta las cláusulas legales y de confidencialidad
4. Hace clic en **Vista previa del contrato** para revisar el texto.
5. Hace clic en **Firmar con certificado FNMT** → se lanza AutoFirma.
6. Completa la firma en AutoFirma.
7. Hace clic en **Generar y descargar contrato firmado**:
   - **Descarga automática** del PDF firmado en el dispositivo del usuario.
   - **Copia guardada** automáticamente en el servidor (`wp-content/uploads/firmados/`).
   - Registro en la base de datos: usuario, fecha, tipo de contrato, nombre del archivo.

### Panel de administración

**WordPress Admin** (menú lateral): `Contratos Meigas`

**Shortcode en página privada** (`/contratos`): `[meigas_contratos_admin]` (solo visible para administradores)

Funcionalidades:
- **Subir plantilla PDF**: sube una plantilla base en formato PDF.
- **Listar contratos firmados**: tabla con todos los contratos firmados, con enlace de descarga segura.

---

## Firma digital FNMT

El plugin integra la firma mediante **AutoFirma**, la aplicación de escritorio de la FNMT:

1. El JavaScript detecta automáticamente si AutoFirma está instalado en el equipo del usuario (mediante el protocolo `autofirma://`).
2. Si AutoFirma está disponible, se delega en él la firma del PDF generado.
3. Si AutoFirma **no** está disponible, el contrato se marca como "aceptado" con una anotación visual en el PDF y se continúa el flujo normalmente.

**Para pruebas con certificado real:**
- Instala [AutoFirma 1.8+](https://firmaelectronica.gob.es/Home/Descargas.html).
- Asegúrate de tener instalado en el navegador el certificado FNMT de persona física.
- La integración completa de AutoFirma requiere la librería JavaScript `autofirma-npm` o el uso del protocolo `autofirma://` con los parámetros documentados por la FNMT.

---

## Almacenamiento de PDFs

| Ruta en servidor                                       | Descripción                     |
|--------------------------------------------------------|---------------------------------|
| `wp-content/uploads/firmados/`                         | PDFs firmados de contratos      |
| `wp-content/uploads/firmados/templates/`               | Plantillas PDF subidas por admin|

La carpeta está protegida con:
- `.htaccess` con `Options -Indexes` (impide el listado del directorio).
- `index.php` vacío (protección adicional).
- Los PDFs solo son accesibles para administradores mediante la URL de descarga protegida con nonce de WordPress.

---

## Control de acceso

| Página / Función                  | Requiere            |
|-----------------------------------|---------------------|
| `/practicas-voluntariado`         | Usuario autenticado |
| `/contratos`                      | Rol `manage_options` (admin) |
| Menú WP-Admin "Contratos Meigas"  | Rol `manage_options` (admin) |
| Descarga de PDFs firmados         | Rol `manage_options` + nonce |

Se recomienda usar el plugin **Members** o **User Role Editor** para asignar permisos granulares si se necesita que otros roles accedan a las páginas de contratos.

---

## Base de datos

Tabla: `wp_meigas_contratos`

| Columna        | Tipo             | Descripción                         |
|----------------|------------------|-------------------------------------|
| `id`           | BIGINT UNSIGNED  | Clave primaria auto-incremental     |
| `user_id`      | BIGINT UNSIGNED  | ID del usuario de WordPress         |
| `tipo_contrato`| VARCHAR(50)      | "Prácticas" o "Voluntariado"        |
| `nombre`       | VARCHAR(255)     | Nombre completo del firmante        |
| `dni`          | VARCHAR(50)      | Documento de identidad              |
| `pdf_filename` | VARCHAR(255)     | Nombre del archivo PDF guardado     |
| `signed_at`    | DATETIME         | Fecha y hora de la firma (UTC)      |

---

## Desinstalación

La desactivación del plugin **no** elimina datos (tabla de BD ni PDFs guardados).

Para una desinstalación completa:
1. Desactiva y elimina el plugin desde **Plugins → Plugins instalados**.
2. Elimina manualmente la tabla `wp_meigas_contratos` desde phpMyAdmin o via WP-CLI:
   ```bash
   wp db query "DROP TABLE IF EXISTS wp_meigas_contratos;"
   ```
3. Elimina la carpeta `wp-content/uploads/firmados/` si no se necesitan los PDFs guardados.

---

## Seguridad

- Todas las peticiones AJAX están protegidas con **nonces de WordPress**.
- Los PDFs guardados en el servidor solo son accesibles para administradores mediante un enlace protegido con nonce (`admin-post.php`).
- El endpoint de descarga verifica que el archivo esté dentro del directorio autorizado (previene _path traversal_).
- Los uploads de plantillas verifican el tipo MIME real del archivo (`application/pdf`), no solo la extensión.
- Todos los datos de usuario se sanitizan antes de usarse en consultas de BD o en el sistema de archivos.
- La carpeta de uploads tiene `.htaccess` con `Options -Indexes` para prevenir el listado del directorio.

---

## Preguntas frecuentes

**¿El plugin funciona sin AutoFirma?**  
Sí. Si AutoFirma no está instalado, el contrato se genera con una anotación visual de "aceptado" y el flujo de descarga/guardado funciona normalmente. La firma FNMT real requiere AutoFirma.

**¿Se pueden personalizar las cláusulas del contrato?**  
El texto del contrato está en `assets/js/contract-form.js` en la constante `CONTRATO_TEMPLATE`. Puedes editarla directamente o adaptar el plugin para leer la plantilla desde la base de datos.

**¿Puedo usar una plantilla PDF existente en lugar del texto generado?**  
Sí. Usa la funcionalidad "Subir plantilla PDF" del panel de administración. Para superponer los datos del formulario sobre la plantilla, se requeriría integrar pdf-lib con campos de formulario PDF (AcroForm), lo cual es una extensión prevista para futuras versiones.

**¿Qué navegadores son compatibles?**  
Cualquier navegador moderno compatible con ES2017 (async/await) y la API Fetch: Chrome 80+, Firefox 75+, Edge 80+. Safari 14+.
