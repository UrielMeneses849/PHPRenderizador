<?php
mb_internal_encoding("UTF-8");
/**
 * 
 *
 * Description: Muestra la ficha individual de una obra
 *
 * @package WordPress
 * @subpackage undestrap-child
 * @since Construleads 1.0
 */
$isPDF = false;

function formatText($text) {
    $text = mb_strtolower($text, 'UTF-8');

    // conectores en minúsculas
    $conectores = ['de', 'del', 'la', 'las', 'el', 'los', 'y', 'e', 'en', 'a', 'con', 'por', 'para'];

    $words = explode(' ', $text);

    foreach ($words as $index => $word) {

        // Primera palabra SIEMPRE capitalizada
        if ($index === 0) {
            $words[$index] = mb_strtoupper(mb_substr($word, 0, 1), 'UTF-8') . mb_substr($word, 1);
            continue;
        }

        // Si es conector → minúscula
        if (in_array($word, $conectores)) {
            $words[$index] = $word;
        } else {
            $words[$index] = mb_strtoupper(mb_substr($word, 0, 1), 'UTF-8') . mb_substr($word, 1);
        }
    }

    return implode(' ', $words);
}

function formatSentence($text) {
    if (!$text) return '';
    $text = mb_strtolower($text, 'UTF-8');
    return mb_strtoupper(mb_substr($text, 0, 1), 'UTF-8') . mb_substr($text, 1);
}

// 🔥 Leer XML SI existe (sin romper flujo)
$xml_raw = $_POST['xml_raw'] ?? file_get_contents("php://input") ?? '';
$xml = null;

if ($xml_raw) {
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($xml_raw);
}



libxml_use_internal_errors(true);


// 1. Modo tradicional (navegador)
if (isset($_GET['pdf']) && $_GET['pdf'] == 1) {
    $isPDF = true;
}

// 2. Modo microservicio (Puppeteer)
if (isset($_SERVER['HTTP_X_RENDER_PDF']) && $_SERVER['HTTP_X_RENDER_PDF'] === 'true') {
    $isPDF = true;
}

// 🔥 MODO XML
if (isset($_SERVER['HTTP_X_XML'])) {
$rawXML = file_get_contents("php://input");

// 🔥 fallback extremo (WordPress hack)
if (empty($rawXML)) {
    $rawXML = isset($GLOBALS['HTTP_RAW_POST_DATA']) ? $GLOBALS['HTTP_RAW_POST_DATA'] : '';
}

    if (!$rawXML) {
        echo "❌ No llegó XML en POST";
        exit;
    }

    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($rawXML);

    if (!$xml || !isset($xml->OBRAS)) {
        echo "❌ XML inválido o sin OBRAS";
        exit;
    }

    $data = $xml->OBRAS;

    $cias = [];

if (isset($data->CIAS->CIA)) {
    foreach ($data->CIAS->CIA as $cia) {

        $contactos = [];

        if (isset($cia->CONTACTOS->CONTACTO)) {
            foreach ($cia->CONTACTOS->CONTACTO as $cont) {
                $contactos[] = [
                    'nombre' => formatText(trim(
                        (string)$cont->cont_nombre . ' ' .
                        $cont->cont_paterno . ' ' .
                        $cont->cont_materno
                    )),
                    'puesto' => formatText((string)$cont->cont_puesto),
                    'email' => (string)$cont->cont_email
                ];
            }
        }

        $cias[] = [
            'nombre' => formatText((string)$cia->comp_razon_social),
            'rol' => formatText((string)$cia->roco_descripcion),
            'direccion' => formatText((string)$cia->sucu_calle),
            'telefono' => (string)$cia->sucu_telefono1,
            'contactos' => $contactos
        ];
    }
}


    // 🔥 AQUÍ ARMAS $obra COMPLETO
    $obra = [
        'proy_nombre' => (string)($data->proy_descripcioncorta ?? ''),
        'proy_clave' => (string)($data->proy_clave ?? ''),
        'proy_tipoproyectodescripcion' => (string)($data->proy_tipoproyectodescripcion ?? ''),
        'proy_localizacion' => (string)($data->proy_localizacion ?? ''),
        'proy_inversion' => (string)($data->proy_inversion ?? ''),
        'proy_fechacierre' => (string)($data->proy_fechacierre ?? ''),
        'proy_etapa' => (string)($data->proy_etapa ?? ''),
        'proy_fecha_inicio' => (string)$data->proy_fechainicio,
        'proy_fecha_fin' => (string)$data->proy_fechatermino,
        'esta_descripcion' => (string)($data->esta_descripcion ?? ''),
        'muni_descripcion' => (string)($data->muni_descripcion ?? ''),

        // 🔥 IMPORTANTES PARA QUE NO TRUENE
        'gene_descripcion' => (string)($data->gene_descripcion ?? ''),

        'acabados' => (string)($data->acabados ?? ''),
        'caracteristicas' => (string)($data->caracteristicas ?? ''),
        'descripcionextra' => (string)($data->descripcionextra ?? ''),
        'descripcion' => (string)($data->proy_descripcionlarga ?? ''),
        'observaciones' => (string)($data->observaciones ?? ''),
        
        'proy_codigopostal' => (string)($data->proy_codigopostal ?? ''),
        'proy_colonia' => (string)($data->proy_colonia ?? ''),

        // extras
        'genero' => (string)($data->gene_descripcion ?? ''),
        'subgenero' => (string)($data->suge_descripcion ?? ''),
        'sector' => (string)($data->proy_sectordescripcion ?? ''),
        'tipo_obra' => (string)($data->tiob_descripcion ?? ''),
        'superficie' => (string)($data->proy_superficie_construida ?? ''),
        'desa_descripcion' => (string)($data->desa_descripcion ?? ''),

        'cias_normalizadas' => $cias

        
    ];

    $isPDF = true;
}

// 3. (Opcional) ejecución por CLI
if (php_sapi_name() === 'cli') {
    $isPDF = true;
}
function is_utf8($str) {
    return (bool) preg_match('//u', $str);
}

// 🔥 MODO DESARROLLO (sin login)
get_header();

// 🔥 Soporte para URL normal + microservicio
if (isset($_GET['claveProyecto'])) {

    $claveObra = preg_replace('/cl--/', '', base64_decode($_GET['claveProyecto']));

} elseif (isset($_GET['clave'])) {

    // 🔥 Para Puppeteer o pruebas simples
    $claveObra = $_GET['clave'];

} else {

    $claveObra = 'OC310160-2';

}
if (!isset($obra)) {
    $obra = array();
}
// 🔥 MOCK DESDE TXT (simula backend)
function getMockObraTXT() {
  global $claveObra;
$path = get_stylesheet_directory() . '/mock/' . $claveObra . '.txt';
    

if (!file_exists($path)) {
    echo "<pre>❌ No existe archivo: $path</pre>";
    return [
        'gene_descripcion' => '',
        'caracteristicas' => '',
        'acabados' => '',
        'proy_codigopostal' => '',
        'proy_colonia' => '',
        'cias_normalizadas' => []
    ];
}

    libxml_use_internal_errors(true);
$xml = simplexml_load_file($path);

    if (!$xml || !isset($xml->OBRAS)) {
        echo "<pre>❌ XML inválido</pre>";
        return [];
    }

    $data = $xml->datos;

// ===== INICIO AJUSTE 1: FORMATO DE TEXTO =====


function formatSentence($text) {
    $text = mb_strtolower($text, 'UTF-8');
    return mb_strtoupper(mb_substr($text, 0, 1), 'UTF-8') . mb_substr($text, 1);
}
// ===== Copiar este bloque =====

// ===== INICIO AJUSTE 2: NORMALIZACIÓN DE EMPRESAS Y CONTACTOS =====
$cias = [];

if (isset($data->CIAS->CIA)) {
    foreach ($data->CIAS->CIA as $cia) {

        $contactos = [];

        if (isset($cia->CONTACTOS->CONTACTO)) {
            foreach ($cia->CONTACTOS->CONTACTO as $cont) {
                $contactos[] = [
                    'nombre' => formatText(trim((string)$cont->cont_nombre . ' ' . $cont->cont_paterno)),
                    'puesto' => formatText((string)$cont->cont_puesto),
                    'email' => (string)$cont->cont_email
                ];
            }
        }

        $cias[] = [
            'nombre' => formatText((string)$cia->comp_razon_social),
            'rol' => formatText((string)$cia->roco_descripcion),
            'direccion' => formatText((string)$cia->sucu_calle),
            'telefono' => (string)$cia->sucu_telefono1,
            'contactos' => $contactos
        ];
    }
}
// ===== Copiar este bloque =====
// ===== FIN AJUSTE 2 =====

// =========== INICIO AJUSTE 3: ESTRUCTURA UNIFICADA DE DATOS ======
return [
    'proy_descripcioncorta' => (string)$data->proy_descripcioncorta,
    'proy_descripcionlarga' => (string)$data->proy_tipoproyectodescripcion,
    'proy_descripcion' => (string)$data->proy_descripcionlarga,

    'gene_descripcion' => strtoupper((string)$data->gene_descripcion),

    'proy_etapa' => (string)$data->proy_etapa,
    'proy_clave' => (string)$data->proy_clave,
    'proy_tipoproyectodescripcion' => (string)($data->proy_tipoproyectodescripcion ?? ''),
    'proy_fechacierre' => substr((string)$data->proy_fechacierre, 0, 10),

    'proy_localizacion' => (string)($data->proy_localizacion ?? ''),
    'esta_descripcion' => (string)($data->esta_descripcion ?? ''),
    'muni_descripcion' => (string)($data->muni_descripcion ?? ''),

    'proy_inversion' => (string)$data->proy_inversion,
    'desa_descripcion' => formatText((string)$data->desa_descripcion),

    'proy_colonia' => (string)($data->proy_colonia ?? ''),
    'proy_codigopostal' => (string)($data->proy_codigopostal ?? ''),

    'proy_sectordescripcion'=> (string)($data->proy_sectordescripcion ?? ''),

    'tiob_descripcion' => (string)($data->tiob_descripcion ?? ''),

    'caracteristicas' => (string)($data->caracteristicas ?? ''),
    'acabados' => (string)($data->acabados ?? ''),
    'comp_razon_social' => '',
    'cont_nombre' => '',
    'cont_puesto' => '',
    'cont_email'  => '',

    'proy_nombre' => formatText((string)($data->proy_descripcioncorta ?? '')),
    'proy_fecha_inicio' => substr((string)($data->proy_fechainicio ?? ''), 0, 10),
    'proy_fecha_fin' => substr((string)($data->proy_fechatermino ?? ''), 0, 10),

    'genero' => (string)($data->gene_descripcion ?? ''),
    'subgenero' => (string)($data->suge_descripcion ?? ''),
    'superficie' => (string)($data->proy_superficie_construida ?? ''),
    'sector' => formatText((string)($data->proy_sectordescripcion ?? '')),
    'tipo_obra' => formatText((string)($data->tiob_descripcion ?? '')),

    'observaciones' => (string)($data->observaciones ?? ''),
    'descripcionextra' => (string)($data->descripcionextra ?? ''),
    'cias_normalizadas' => $cias,
];
}

if (!is_utf8($claveObra)) {
    echo '<h4 class="mt-3 py-5 text-center">La obra que intentas consultar no existe</h4>';
    get_footer();
    die();
}
// FIN AJUSTE 3

// 🔥 USAR MOCK SIEMPRE
if (empty($obra) && !isset($_SERVER['HTTP_X_XML'])) {
    $obra = getMockObraTXT();
}

$colorFuente = '';

$gene = $obra['gene_descripcion'] ?? '';

if ($gene == 'VIVIENDA') {
    $colorFuente = '#ee56f0';
} elseif ($gene == 'INDUSTRIAL') {
    $colorFuente = '#358fff';
} elseif ($gene == 'EDIFICACION') {
    $colorFuente = '#ee6f3c';
} elseif ($gene == 'INFRAESTRUCTURA') {
    $colorFuente = '#10d42b';
}

$caracteristicas = preg_replace('[,|\.]', '<br>', $obra['caracteristicas'] ?? '');
if (is_array($obra['caracteristicas'])) {
    $caracteristicas = implode('<br>', $obra['caracteristicas']);
}

$acabados = preg_replace('[,]', '<br>', $obra['acabados'] ?? '');
if (is_array($obra['acabados'])) {
    $acabados = implode('<br>', $obra['acabados']);
}

$cp = is_array($obra['proy_codigopostal']) ? '' : ($obra['proy_codigopostal'] ?? '');
$colonia = is_array($obra['proy_colonia']) ? '' : ($obra['proy_colonia'] ?? '');
?>
<style>
@media print {

<?php if ($isPDF): ?>
footer {
  display: none !important;
}

.site-footer {
  display: none !important;
}

#colophon {
  display: none !important;
}
<?php endif; ?>

  .no-break {

    white-space: nowrap;

  }

  /* 💰 Inversión */

  .pdf-fix-money {

    font-size: 14px !important;

    white-space: nowrap;

  }

  /* 📅 Fechas */

  .pdf-fix-date {

    font-size: 13px !important;

    white-space: nowrap;

  }

  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  body {
    zoom: 1.15; /* 🔥 antes 0.95 → ahora más grande */
  }

  .container {
    max-width: 100% !important;
    width: 100% !important;
  }

  .row {
    margin: 0 !important;
  }

  .info-result {
    padding: 0 !important;
  }

  
}

.empresa-card {
  page-break-inside: avoid;
}
</style>
<div style="max-width:1200px; margin:0 auto;">
  
<div class="row mt-3 ">

      <div class="col-12">

        <div class="container my-2" style="width:100%;
  <?php echo $isPDF ? 'padding-top:12px;' : ''; ?>
">

<div class="row" style="
  align-items:center;

">

  <!-- LOGO -->
   <div class="col-md-6" style="
  display:flex;
  align-items:center;
">
<img 
  src="<?php echo get_stylesheet_directory_uri(); ?>/logo_bimsa.png"
  style="
    height:70px;
    display:block;
    <?php echo $isPDF ? 'margin-bottom:-20px;' : ''; ?>
  "
>
  </div>
  <!-- INFO DERECHA -->
<div class="col-md-6 text-right" style="
  <?php echo $isPDF ? '' : 'display:flex; flex-direction:column; justify-content:center;'; ?>
  <?php echo $isPDF ? 'margin-top:20px;' : ''; ?>
">


    <h2 style="
      font-size:22px;
      font-weight:400;
      margin-bottom:5px;
    ">
      Ficha Técnica del Proyecto
    </h2>

    <p style="
      font-size:14px;
      margin-bottom:10px;
    ">
      Fecha de publicación: 
      <?php echo isset($obra['proy_fechacierre']) ? $obra['proy_fechacierre'] : '' ?>
    </p>

    <div style="display:flex; justify-content:flex-end; gap:8px;">

      <!-- BADGE NARANJA -->
      <span style="
  background:#FD4900;
  color:#ffffff;
  padding:6px 12px;
  border-radius:8px;
  font-size:13px;
  display:inline-block;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
">
<?php echo formatText($obra['proy_tipoproyectodescripcion'] ?? '') ?>
      </span>

      <!-- BADGE GRIS -->
      <span style="
        background:#e5e7eb;
        color:#374151;
        padding:6px 12px;
        border-radius:8px;
        font-size:13px;
      ">
        <?php echo isset($obra['proy_clave']) ? $obra['proy_clave'] : '' ?>
      </span>

    </div>

  </div>

</div>
          <div class="row mb-4 <?php echo strtolower( $obra['gene_descripcion'] ?? '' ); ?> template-resultados">
            <div class="info-result p-2" style="width: 100%;">

              <div class="row txt-gris">

                <div class="col-12">
            
                  <!-- Descripción -->
                  <br class="clearfix"/>

<!-- NUEVO BLOQUE INFO GENERAL (REDISEÑO PRO) -->
<div style="margin:0 auto;">

<div style="
  border-radius:20px;
  padding:20px;
  border:1px solid rgba(110,116,130,0.2);
  border-left:6px solid #FD4900;
">

    <!-- HEADER E INFORMACIÓN PRINCIPAL -->
    <div style="
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:16px;
    ">

      <h3 style="
        font-size:22px;
        font-weight:300;
        color:#374151;
        margin:0;
        padding-left: 12px;
      ">
        Información General
      </h3>

      <div style="
        border:1px solid #FD4900;
        color:#FD4900;
        padding:6px 14px;
        border-radius:999px;
        font-size:12px;
        font-weight:400;
        background:#FFF7ED;
      ">
        Etapa: <?php echo formatText($obra['proy_etapa'] ?? ''); ?>
      </div>

    </div>

    <!-- GRID PRINCIPAL -->
    <div style="
      display:grid;
      grid-template-columns:2fr 1fr;
      gap:16px;
    ">

      <!-- IZQUIERDA -->
      <div>

        <!-- NOMBRE DEL PROYECTO-->
        <div style="
          background:#F9FAFB;
          padding:14px;
          border-radius:12px;
          margin-bottom:12px;
        ">
          <div style="font-size:14px; font-weight:300;">
            Nombre del proyecto:
          </div>

          <div style="
            font-weight:400;
            font-size:14px;
          ">
            <?php echo $obra['proy_nombre'] ?? '' ?>
          </div>
        </div>

        <!-- FECHAS + TAGS -->
        <div style="
          display:grid;
          grid-template-columns:1fr 0.5fr 0.5fr;
          gap:10px;
        ">

          <!-- FECHAS -->
          <div style="
            background:#F9FAFB;
            border-radius:12px;
            padding:12px;
            width:100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 8px;
          ">
            <div style="display: flex; gap:40px;">
            <div style="font-size:14px; font-weight:300; white-space: nowrap;">
              Fecha Inicio Probable
            </div>
            <div class="pdf-fix-date" style="font-size:14px; font-weight:400; width:100%;">
              <?php echo $obra['proy_fecha_inicio'] ?? '' ?>
            </div>
            </div>

            <div style="display: flex; gap:24px;">
            <div style="font-size:14px; font-weight:300; white-space: nowrap;">
              Fecha Termino Probable
            </div>
            <div class="pdf-fix-date" style="font-size:14px; font-weight:400; width:100%;">
              <?php echo $obra['proy_fecha_fin'] ?? '' ?>
            </div>
            </div>
          </div>

          <!-- GENERO -->
          <div style="
            background:#F9FAFB;
            border-radius:12px;
            padding:10px;
            display:flex;
            gap:6px;
            justify-content:center;
            align-items:center;
            flex-direction:column;
          ">

            <div style="
              font-size:14px;
            ">
              Genero
            </div>

            <div style="display:flex; gap:6px; flex-wrap:wrap; justify-content:center;">

              <span style="
                border:1px solid #FD4900;
                color:#FD4900;
                padding:2px 8px;
                border-radius:999px;
                font-size:14px;
              ">
                <?php echo formatText($obra['genero'] ?? '') ?>
              </span>
            </div>
          </div>
          
          <!-- SUB -->
          <div style="
            background:#F9FAFB;
            border-radius:12px;
            padding:10px;
            display:flex;
            gap:6px;
            justify-content:center;
            align-items:center;
            flex-direction:column;
          ">

            <div style="
              font-size:14px;
            ">
             Subgenero
            </div>

            <div style="display:flex; gap:6px; flex-wrap:wrap; justify-content:center;">

              <span style="
                border:1px solid #FD4900;
                color:#FD4900;
                padding:2px 8px;
                border-radius:999px;
                font-size:14px;
              ">
                <?php echo formatText($obra['subgenero'] ?? '') ?>
              </span>

            </div>

          </div>

        </div>

        <!-- UBICACIÓN -->
<div style="
  margin-top:12px;
  background:#F9FAFB;
  border-radius:16px;
  padding:16px 12px;
">

  <!-- HEADER -->
  <div style="
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    margin-bottom:10px;
  ">

    <!-- TÍTULO DE DIRECCION -->
    <h3 style="
      font-size:18px;
      font-weight:300;
      margin:0;
    ">
      Ubicación del proyecto
    </h3>

    <!-- ESTADO / MUNICIPIO -->
    <div style="
      text-align:right;
      font-size:14px;
      line-height:1.4;
      display:flex;
      gap: 16px;
      font-weight:300; 
    ">

      <div>
        <span>Estado:</span>
        <?php echo formatText($obra['esta_descripcion'] ?? '') ?>
      </div>

      <div>
        <span>Municipio:</span>
        <?php echo formatText($obra['muni_descripcion'] ?? '') ?>
      </div>

    </div>

  </div>

  <!-- DIRECCIÓN -->
  <div style="
    font-size:14px;
    color:#374151;
    line-height:1.5;
  ">
    <?php echo formatText($obra['proy_localizacion'] ?? '') ?>
  </div>

</div>

      </div>

      <!-- LADO DERECHO -->
      <div style="
        background:#F9FAFB;
        border-radius:12px;
        padding:14px;
        align-content: center;
      ">

        <!-- INVERSIÓN -->
        <div style="
          display:flex;
          justify-content:space-between;
          align-items:center;
          margin-bottom:32px;
        ">

          <div style="display:flex; align-items:center; gap:6px;">
            <div style="
              width:28px;
              height:28px;
              border-radius:50%;
              background:#FFF7ED;
              border:1px solid #FD4900;
              display:flex;
              align-items:center;
              justify-content:center;
              color:#FD4900;
              font-weight:bold;
            ">
              $
            </div>

            <span style="font-weight:300; font-size:18px;">
              Inversión:
            </span>
          </div>

          <span class="pdf-fix-money" style="font-weight:300; font-size:18px;">
            MXN $<?php echo number_format((float)($obra['proy_inversion'] ?? 0), 0, '.', ',') ?>
          </span>

        </div>

        <!-- DATOS de inversion y obra -->
        <div style="
          display:flex;
          flex-direction:column;
          gap:24px;
          font-size:14px;
          font-weight:300;
        ">

          <div>
            <strong>Superficie construida:</strong>
            <?php echo number_format((float)($obra['superficie'] ?? 0), 0) ?> m²
          </div>

          <div>
            <strong>Sector:</strong>
            <?php echo formatText($obra['sector'] ?? '') ?>
          </div>

          <div>
            <strong>Tipo de obra:</strong>
            <?php echo formatText($obra['tipo_obra'] ?? '') ?>
          </div>

          <div>
            <strong>Tipo de desarrollo:</strong>
            <?php echo formatText($obra['desa_descripcion'] ?? '') ?>
          </div>

        </div>

      </div>

    </div>

  </div>

</div>
<!-- /NUEVO BLOQUE -->





<div style="margin:0 auto; margin-top:20px;
            border-radius:20px; padding:20px; border:1px solid rgba(110,116,130,0.2);">


  <!-- TITLE COMPAÑIAS -->
  <h3 style="
    font-size:22px;
    font-weight:300;
    margin-bottom:12px;
    padding-left: 12px;
  ">
    Compañías
  </h3>
  <!-- MAPEO DE  COMPAÑIAS -->
  <?php
  if (!isset($obra['cias_normalizadas'])) {
    $obra['cias_normalizadas'] = [
      [
        'nombre' => $obra['comp_razon_social'] ?? '',
        'rol' => $obra['proy_descripcionlarga'] ?? 'Empresa',
        'direccion' => $obra['proy_localizacion'] ?? '',
        'telefono' => '',
        'contactos' => [
          [
            'puesto' => $obra['cont_puesto'] ?? '',
            'nombre' => $obra['cont_nombre'] ?? '',
            'email' => $obra['cont_email'] ?? ''
          ]
        ]
      ]
    ];
  }

  $cias = $obra['cias_normalizadas'];
  if (!is_array($cias)) $cias = [$cias];
  ?>


  <!-- ================= COMPAÑÍAS REDISEÑO ================= -->

<?php 
$totalCias = count($cias);
foreach ($cias as $cia): ?>

<div style="

  padding:12px;

  margin-bottom:<?php echo ($totalCias > 1) ? '32px' : '0px'; ?>;

">

<!-- CAMBIO EN LOS CONTACTOS-->
 <!-- HEADER CORRECTO -->
<div style="
  display:grid;
  grid-template-columns:1.3fr 2fr;
  align-items:center;
  margin-bottom:16px;
  column-gap:16px;
">

  <!-- IZQUIERDA: Nombre + línea -->
  <div style="
    display:flex;
    align-items:center;
    gap:10px;
  ">
    <div style="font-weight:300; font-size:16px;">
      <?php echo formatText($cia['nombre']); ?>
    </div>

    <div style="flex:1; height:1px; background:#E5E7EB;"></div>
  </div>

  <!-- DERECHA: CONTACTOS alineado -->
  <div style="
    font-size:13px;
    color:#6B7280;
    padding-left:4px;
  ">
    Contactos
  </div>
</div>
<!-- CAMBIO EN LOS CONTACTOS-->


  <!-- CONTENIDO -->
  <div style="
    display:grid;
    grid-template-columns:1.3fr 2fr;
    gap:16px;
  ">

    <!-- INFO -->
    <div style="
      display:grid;
      grid-template-columns:100px 1fr;
      gap:6px 10px;
      font-size:13px;
    ">

      <span style="font-weight:300; font-size:14px;">Rol</span>
      <span style="font-weight:300; font-size:14px;"><?php echo formatText($cia['rol']); ?></span>

      <span style="font-weight:300; font-size:14px;">Dirección</span>
      <span style="font-weight:300; font-size:14px;"><?php echo formatText($cia['direccion']); ?></span>

      <span style="font-weight:300; font-size:14px;">Teléfono</span>
      <span style="font-weight:300; font-size:14px;"><?php echo $cia['telefono']; ?></span>

    </div>

    <!-- CONTACTOS -->
    <div style="
      display:grid;
        grid-template-columns:repeat(2, 1fr);
      gap:10px;
    ">

      <?php foreach ($cia['contactos'] as $contacto): ?>

      <div style="
        background:#F9FAFB;
        border-radius:12px;
        padding:10px;
        display:flex;
        flex-direction:column;
        gap:8px;
        justify-content:center;
      ">

        <div style="font-weight:400; font-size:14px;">
          <?php echo formatText($contacto['puesto']); ?>
        </div>

        <div style="font-weight:300; font-size:14px;">
          <?php echo formatText($contacto['nombre']); ?>
        </div>

        <div style="color:#6B7280; font-size:12px;">
          <?php echo $contacto['email']; ?>
        </div>

      </div>

      <?php endforeach; ?>

    </div>

  </div>

</div>

<?php endforeach; ?>
<!-- ================= FIN COMPAÑÍAS ================= -->

</div>

      <!-- INFORMACIÓN ADICIONAL -->
<div class="empresa-card" style="
  border-radius:16px;
  height:auto;
  align-self:flex-start;
  position:relative;
  overflow:hidden;
  padding:20px 32px; 
  border:1px solid rgba(110,116,130,0.2);
  margin: 16px 0;
">
<?php
$camposConContenido = 0;

if (!empty($obra['descripcion'])) $camposConContenido++;
if (!empty($obra['acabados'])) $camposConContenido++;
if (!empty($obra['observaciones'])) $camposConContenido++;
if (!empty($obra['descripcionextra'])) $camposConContenido++;
?>

<!-- Información Adicional -->
<div style="display:flex; align-items:center; gap:10px; margin-bottom:16px; ">
  <h3 style="font-size:22px; font-weight:300; color:#374151; margin:0;">
    Información Adicional
  </h3>
</div>

 <div style="display:flex; flex-direction:column; gap:16px; font-size:14px;">

          <?php if (!empty($obra['descripcion'])): ?>
          <div>
            <p style="font-weight:300; font-size:16px;">Descripción</p>
            <p style="font-weight:300;"><?php echo formatSentence($obra['descripcion']); ?></p>
          </div>
          <?php endif; ?>

          <?php if (!empty($obra['acabados'])): ?>
          <div>
            <p style="font-weight:300; font-size:16px;">Acabados</p>
            <p style="font-weight:300; font-size:14px;"><?php echo formatSentence($obra['acabados']); ?></p>
          </div>
          <?php endif; ?>

          <?php if (!empty($obra['observaciones'])): ?>
          <div>
            <p style="font-weight:300; font-size:16px;">Observaciones</p>
            
            <p style="font-weight:300; font-size:14px;"><?php echo formatSentence($obra['observaciones']); ?></p>
          </div>
          <?php endif; ?>

          <?php if (!empty($obra['descripcionextra'])): ?>
          <div>
            <p style="font-weight:300; font-size:16px;">Descripción extra</p>
            <p style="font-weight:300; font-size:14px;"><?php echo formatSentence($obra['descripcionextra']); ?></p>
          </div>
          <?php endif; ?>

        </div>

      </div>
<?php if (!$isPDF): ?>
  <div style="
    margin-top:24px;
    display:flex;
    justify-content:center;
    align-items:center;
  ">
    <img 
      src="<?php echo get_stylesheet_directory_uri(); ?>/logo_bimsa.svg"
      style="
        width:300px;
        opacity:0.35;
      "
    />
  </div>
<?php endif; ?>
    </div>

  </div>

</div>
</div>
<!-- / Información Adicional -->
 
<!-- /NUEVO BLOQUE INFERIOR -->

    <?php if( isset($_SESSION['id_usuario']) ): ?>
      <!-- Asesoría BR Analytics -->
      <?php get_template_part( 'partials/content', 'ampliar' ); ?>
    <?php else: ?>
      <!-- Asesoría BR Analytics -->
      <?php get_template_part( 'partials/content', 'asesoria' ); ?>
    <?php endif; ?>


<?php if (!$isPDF) get_footer(); ?>