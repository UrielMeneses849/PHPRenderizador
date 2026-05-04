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

function is_utf8($str) {
        return (bool) preg_match('//u', $str);
  }

  if( isset($_SESSION['id_usuario']) ){
    get_header('perfil');
  }
  else{
    wp_redirect( home_url() );
      exit;
  }

  $claveObra      = preg_replace('/cl--/', '', base64_decode( $_GET['claveProyecto'] ) );
  $obra           = array();

  if( !is_utf8( $claveObra ) ){
      echo '<h4 class="mt-3 py-5 text-center">La obra que intentas consultar no existe</h4>';

      get_footer();

      die();
  }

  if( isset($_GET['muestra']) && $_GET['muestra'] == 1){
    $obra = homeObraDetalle($claveObra);
  }
  else {
    $obra = array_shift(userObraDetalle($claveObra));
  }


  $caracteristicas = preg_replace( '[,|\.]', '<br>', $obra['caracteristicas'] );
if( is_array( $obra['caracteristicas'] ) ){
    $caracteristicas = implode('<br>', $obra['caracteristicas']);
  }

  $acabados = preg_replace( '[,]', '<br>', $obra['acabados'] );
  if( is_array( $obra['acabados'] ) ){
    $acabados = implode('<br>', $obra['acabados']);
  }
$cp = $obra['proy_codigopostal'];
  if( is_array( $obra['proy_codigopostal'] ) ){
    $cp = '';
  }

  $colonia = $obra['proy_colonia'];
  if( is_array( $obra['proy_colonia'] ) ){
    $colonia = '';
  }





// ===== INICIO AJUSTE 1: FORMATO DE TEXTO =====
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
    $text = mb_strtolower($text, 'UTF-8');
    return mb_strtoupper(mb_substr($text, 0, 1), 'UTF-8') . mb_substr($text, 1);
}

$colorFuente = '';

if ($obra['gene_descripcion'] == 'VIVIENDA') {
    $colorFuente = '#ee56f0';
} elseif ($obra['gene_descripcion'] == 'INDUSTRIAL') {
    $colorFuente = '#358fff';
} elseif ($obra['gene_descripcion'] == 'EDIFICACION') {
    $colorFuente = '#ee6f3c';
} elseif ($obra['gene_descripcion'] == 'INFRAESTRUCTURA') {
    $colorFuente = '#10d42b';
}

$caracteristicas = preg_replace('[,|\.]', '<br>', $obra['caracteristicas']);
if (is_array($obra['caracteristicas'])) {
    $caracteristicas = implode('<br>', $obra['caracteristicas']);
}

$acabados = preg_replace('[,]', '<br>', $obra['acabados']);
if (is_array($obra['acabados'])) {
    $acabados = implode('<br>', $obra['acabados']);
}

$cp = is_array($obra['proy_codigopostal']) ? '' : $obra['proy_codigopostal'];
$colonia = is_array($obra['proy_colonia']) ? '' : $obra['proy_colonia'];
?>
<style>
@media print {

  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  body {
    zoom: 1.15; /*  antes 0.95 → ahora más grande */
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

<div class="row mt-3 " style="<?php echo $isPDF ? 'min-height:100vh;' : ''; ?>">

      <div class="col-12">

        <div class="container my-2" style="
  <?php echo $isPDF ? 'padding-top:120px;' : ''; ?>
">
  <?php if (!$isPDF): ?>
<div style="
  display:flex;
  justify-content:flex-end;
  margin-bottom:8px;
">
  <a href="?pdf=1" target="_blank" style="
    display:inline-flex;
    align-items:center;
    gap:8px;
    background:#FD4900;
    color:white;
    padding:8px 14px;
    border-radius:8px;
    font-size:13px;
    font-weight:500;
    text-decoration:none;
    box-shadow:0 3px 8px rgba(0,0,0,0.08);
    transition:all 0.2s ease;
  "
  onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 5px 12px rgba(0,0,0,0.12)'"
  onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 3px 8px rgba(0,0,0,0.08)'"
  >

    <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
      <path d="M12 16V4M12 16l-4-4M12 16l4-4" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M4 20h16" stroke="white" stroke-width="2" stroke-linecap="round"/>
    </svg>
Exportar PDF
  </a>
</div>
<?php endif; ?>
<div class="row" style="
  align-items:center;
  <?php echo $isPDF ? '' : 'display:flex;'; ?>
  margin-top:<?php echo $isPDF ? '40px' : '0'; ?>;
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
    <?php echo $isPDF ? 'margin-bottom:-100px;' : ''; ?>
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
      font-weight:600;
      color:#2d3748;
      margin-bottom:5px;
    ">
      Ficha Técnica del Proyecto
    </h2>

    <p style="
      color:#6b7280;
      font-size:14px;
      margin-bottom:10px;
    ">
      Fecha de publicación: 
      <?php echo customFormatDate( isset($obra['proy_fechacierre']) ? $obra['proy_fechacierre'] : '') ?>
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
        <?php echo isset($obra['proy_tipoproyectodescripcion']) ? $obra['proy_tipoproyectodescripcion'] : '' ?>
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
          <div class="row mb-4 <?php echo strtolower( $obra['gene_descripcion'] ); ?> template-resultados">
            <div class="info-result p-2">

              <div class="row txt-gris">

                <div class="col-12">

                  <!-- Descripción -->
                  <br class="clearfix"/>

<!-- NUEVO BLOQUE INFO GENERAL -->
<div style="
  max-width:1200px; 
  margin:0 auto; 
  padding:<?php echo $isPDF ? '24px 0' : '0'; ?>
">
<div style="
    display:flex;
    gap:16px;
    align-items:stretch;
  ">

    <!-- IZQUIERDA -->
    <div style="
      flex:1.9;
      background:#F9FAFB;
      padding:16px;
      position:relative;
      border-radius:16px;
      box-shadow:0 1px 3px rgba(0,0,0,0.05);
      border-left:6px solid #FD4900;
    ">
    <div style="
  position:absolute;
  top:6px;
  right:16px;
  background:#FFF7ED;
  color:#FD4900;
  padding:6px 12px;
  border-radius:999px;
  font-size:13px;
  font-weight:500;
  border:1px solid #FD4900;
">
  Etapa: <?php echo formatText($obra['proy_etapa'] ?? ''); ?>
</div>

      <!-- TITLE -->
      <h3 style="
        font-weight:600;
        color:#374151;
        font-size:18px;
        margin-bottom:8px;
      ">
        Información General
      </h3>
<!-- NOMBRE -->
      <div style="
        background:#F3F4F6;
        padding:16px;
        border-radius:12px;
        margin-bottom:12px;
      ">
        <p style="
          font-size:14px;
          color:#6B7280;
          margin:0;
        ">
          Nombre del proyecto:
        </p>

        <p style="
          font-weight:600;
          color:#1F2937;
          margin:4px 0 0 0;
        ">
          <?php echo $obra['proy_descripcioncorta'] ?? '' ?>
        </p>
      </div>

      <!-- GRID -->
     <div style="
  display:grid;
  grid-template-columns:<?php echo $isPDF ? '1.5fr 1.5fr 1fr' : '1fr 1fr 1fr'; ?>;
  gap:16px;
">

        <!-- FECHA INICIO -->
        <div style="
                  background:#F3F4F6;
                  border-radius:12px;
                  padding:16px;
                  text-align:center;
                  display:flex;
                  flex-direction:column;
                  justify-content:center;
                ">
          <p style="font-size:14px; color:#6B7280; margin:0;">
            Fecha Inicio Probable
          </p>

          <p style="font-weight:500; margin:0; font-size:13px;">
            <?php echo $obra['proy_fechainicio'] ?? '' ?>
          </p>
        </div>
<!-- FECHA FIN -->
          <div style="
            background:#F3F4F6;
            border-radius:12px;
            padding:16px;
            text-align:center;
            display:flex;
            flex-direction:column;
            justify-content:center;
          ">
          <p style="font-size:14px; color:#6B7280; margin:0;">
            Fecha Termino Probable
          </p>

          <p style="font-weight:500; margin:0; font-size:13px;">
            <?php echo $obra['proy_fechatermino'] ?? 'Sin fecha definida' ?>
          </p>
        </div>

        <!-- GENERO + SUB -->
        <div style="
          background:#F3F4F6;
          gap:8px;
          border-radius:12px;
          padding:12px;
          display:flex;
          justify-content:space-around;
          align-items:center;
        ">

          <!-- GENERO -->
<div style="
  background:#f8f8f8;
  border-radius:10px;
  padding:10px 12px;
  display:flex;
  flex-direction:column;
  align-items:flex-start;
  gap:2px;
  border:1px solid #E5E7EB;
  min-width:100px;
">
<span style="
    font-weight:600;
    color:#1F2937;
    font-size:14px;
  ">
    Genero
  </span>

  <span style="
              display:inline-block;
              margin-top:6px;
              padding:4px 10px;
              border-radius:999px;
              background:#F3F4F6;
              color:#374151;
              border:none;
              font-size:14px;
               font-weight:500;
              padding:4px 8px;
            ">
    <?php echo formatText($obra['gene_descripcion'] ?? '') ?>
  </span>

</div>

          <!-- SUBGENERO -->
<div style="
  background:#f8f8f8;
  border-radius:10px;
  padding:10px 12px;
  display:flex;
  flex-direction:column;
  align-items:flex-start;
  gap:2px;
  border:1px solid #E5E7EB;
  min-width:100px;
">

  <span style="
    font-weight:600;
    color:#1F2937;
    font-size:14px;
  ">
    Subgenero
  </span>
<span style="
              display:inline-block;
              margin-top:6px;
              padding:3px 8px;
              border-radius:999px;
              background:#F3F4F6;
              color:#374151;
              border:none;
              font-size:14px;
               font-weight:500;
              padding:4px 8px;
            ">
              <?php echo formatText($obra['suge_descripcion'] ?? '') ?>
            </span>
          </div>

        </div>

      </div>

    </div>

    <!-- DERECHA (NO CAMBIAR SI YA TE GUSTA) -->
<div style="
  flex:1.1;
  background:#F9FAFB;
  padding:24px;
  border-radius:16px;
  box-shadow:0 1px 3px rgba(0,0,0,0.05);
  display:flex;
  flex-direction:column;
  justify-content:center;
  gap:16px;
">

      <div style="
        display:flex;
        align-items:center;
        justify-content:space-between;
        border-bottom:1px solid #E5E7EB;
        padding-bottom:12px;
        margin-bottom:16px;
      ">

        <div style="display:flex; align-items:center; gap:12px;">

<div style="
            width:32px;
            height:32px;
            border-radius:50%;
            display:flex;
            align-items:center;
            justify-content:center;
            background:#FFECD2;
            color:#FD4900;
            border:1px solid #FD4900;
            font-weight:bold;
          ">
            $
          </div>

          <span style="font-weight:600; color:#374151;">
            Inversión:
          </span>

        </div>

        <span style="font-weight:600; color:#1F2937;">
          MXN $<?php echo number_format((float)($obra['proy_inversion'] ?? 0), 0, '.', ',') ?>
        </span>

      </div>

<div style="
  display:grid;
  grid-template-columns:1fr;
  gap:16px 16px;
  font-size:14px;
">

<div style="display:flex; gap:6px; align-items:center;">
  <span style="color:#6B7280; white-space:nowrap;">Superficie construida:</span>
  <span style="font-weight:600; white-space:nowrap;">
    <?php echo number_format((float)($obra['proy_superficie_construida'] ?? 0), 0) ?> m²
  </span>
</div>

<div style="display:flex; gap:6px; align-items:center;">
  <span style="color:#6B7280; white-space:nowrap;">Sector:</span>
  <span style="font-weight:600; white-space:nowrap;">
    <?php echo formatText($obra['proy_sectordescripcion'] ?? '') ?>
  </span>
</div>

<div style="display:flex; gap:6px; align-items:center;">
  <span style="color:#6B7280; white-space:nowrap;">Tipo de obra:</span>
  <span style="font-weight:600; white-space:nowrap;">
    <?php echo formatText($obra['tiob_descripcion'] ?? '') ?>
  </span>
</div>

<div style="display:flex; gap:6px; align-items:center;">
  <span style="color:#6B7280; white-space:nowrap;">Tipo de desarrollo:</span>
  <span style="font-weight:600; white-space:nowrap;">
    <?php echo formatText($obra['desa_descripcion'] ?? '') ?>
  </span>
</div>

      </div>

    </div>

  </div>

</div>
<!-- /NUEVO BLOQUE -->
<!-- NUEVO BLOQUE INFERIOR -->
<div style="max-width:1200px; margin:0 auto; margin-top:<?php echo $isPDF ? '24px' : '16px'; ?>;">

  <div style="
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
  ">

    <!-- ================= IZQUIERDA ================= -->
    <div style="display:flex; flex-direction:column; gap:16px;">

      <!-- UBICACIÓN -->
      <div style="
        background:#F9FAFB;
        border-radius:16px;
        padding:16px 24px;
        box-shadow:0 1px 3px rgba(0,0,0,0.05);
      ">

        <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:12px;">
          <div style="display:flex; align-items:center; gap:10px;">
            <h3 style="font-size:18px; font-weight:600; color:#374151; margin:0;">
              Ubicación del proyecto
            </h3>
          </div>

<div style="display:flex; flex-direction:column; gap:4px; font-size:14px; color:#6B7280;">

<div>
    <strong style="color:#374151;">Estado:</strong> 
    <?php echo formatText($obra['esta_descripcion'] ?? '') ?>
  </div>

  <div>
    <strong style="color:#374151;">Municipio:</strong> 
    <?php echo formatText($obra['muni_descripcion'] ?? '') ?>
  </div>

</div>
        </div>

        <p style="color:#374151; font-size:14px; margin:0;">
          <?php echo formatText($obra['proy_localizacion'] ?? '') ?>
        </p>
      </div>
    <!-- HEADER COMPAÑÍAS -->
<div style="
  display:flex;
  align-items:center;
  gap:10px;
  padding:0 4px;
  margin-top:8px;
">
  <h3 style="
    font-size:18px;
    font-weight:600;
    color:#374151;
    margin:0;
  ">
    Compañías
  </h3>
</div>
<?php
      //  FALLBACK SI SOLO HAY UNA EMPRESA
      if (!isset($obra['cias_normalizadas'])) {
        $obra['cias_normalizadas'] = [
          [
            'nombre' => $obra['comp_razon_social'] ?? '',
            'rol' => $obra['roco_descripcion'] ?? 'Empresa',
            'direccion' => $obra['sucu_direccion'] ?? '',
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



<!-- // ===== INICIO AJUSTE 5: RENDER DINÁMICO DE EMPRESAS ===== -->
<?php foreach ($cias as $index => $cia): ?>
<?php
  //  En PDF solo mostrar empresa 0
  if ($isPDF && $index > 0) continue;
?>
<div style="
  background:#F9FAFB;
  border-radius:16px;
  box-shadow:0 1px 3px rgba(0,0,0,0.05);
  overflow:hidden;
">

  <!-- HEADER -->
<div <?php if (!$isPDF): ?>onclick="toggleEmpresa(<?php echo $index; ?>)"<?php endif; ?> style="
  cursor:pointer;
  padding:16px 24px;
  display:flex;
  justify-content:space-between;
  align-items:center;
">

<!-- IZQUIERDA -->
  <div style="display:flex; align-items:center; gap:10px;">
    <strong><?php echo ucwords(strtolower($cia['nombre'])); ?></strong>
  </div>

  <!-- FLECHA -->
  <?php if (!$isPDF): ?>
    <svg 
        id="icon-<?php echo $index; ?>"
      width="18" 
      height="18" 
      viewBox="0 0 24 24" 
      fill="none"
      style="
        transition: transform 0.25s ease;
      "
    >
    <path 
      d="M6 9l6 6 6-6" 
      stroke="#374151" 
      stroke-width="2.5" 
      stroke-linecap="round" 
      stroke-linejoin="round"
    />
  </svg>
  <?php endif; ?>

</div>

  <!-- CONTENIDO -->
<div id="content-<?php echo $index; ?>" style="
  display:<?php echo $isPDF ? 'block' : 'none'; ?>;
    padding:16px 24px;
    border-top:1px solid #E5E7EB;
  ">

    <div style="display:grid; grid-template-columns:170px 1fr; gap:8px; font-size:14px;">

      <span style="color:#6B7280;">Rol:</span>
      <span><?php echo formatText($cia['roco_descripcion']); ?></span>

      <span style="color:#6B7280;">Dirección:</span>
      <span><?php echo ucwords(strtolower($cia['sucu_direccion'])); ?></span>

      <span style="color:#6B7280;">Teléfono:</span>
      <span><?php echo $cia['sucu_telefono1']; ?></span>

    </div>

<!-- CONTACTOS -->
    <?php if (!empty($cia['contactos'])): ?>
    <div style="margin-top:16px;">

<div style="
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:12px 24px;
">
  <?php foreach ($cia['contactos'] as $contacto): ?>
    <div style="
      background:#F3F4F6;
      padding:10px;
      border-radius:10px;
    ">
      <div style="font-weight:600;">
        <?php echo formatText($contacto['puesto']); ?>
      </div>

      <div>
        <?php echo ucwords(strtolower($contacto['nombre'])); ?>
      </div>

      <div style="color:#6B7280; font-size:13px;">
        <?php echo $contacto['email']; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

    </div>
    <?php endif; ?>

  </div>

</div>

<?php endforeach; ?>
<!-- // ===== FIN AJUSTE 5 ===== -->
    </div>

    <!-- ================= DERECHA ================= -->
    <div>
<!-- INFORMACIÓN ADICIONAL -->
<div class="empresa-card" style="
  background:#F9FAFB;
  border-radius:16px;
  padding:16px 24px;
  box-shadow:0 1px 3px rgba(0,0,0,0.05);
  height:auto;
  align-self:flex-start;
  position:relative;
  overflow:hidden;
">
<?php
$camposConContenido = 0;

if (!empty($obra['descripcion'])) $camposConContenido++;
if (!empty($obra['acabados'])) $camposConContenido++;
if (!empty($obra['observaciones'])) $camposConContenido++;
if (!empty($obra['descripcionextra'])) $camposConContenido++;
?>


        <div style="display:flex; align-items:center; gap:10px; margin-bottom:16px;">
          <span style="color:#FD4900; font-size:20px;">≡</span>
          <h3 style="font-size:18px; font-weight:600; color:#374151; margin:0;">
            Información Adicional
          </h3>
        </div>

 <div style="display:flex; flex-direction:column; gap:16px; font-size:14px;">

          <?php if (!empty($obra['descripcion'])): ?>
          <div>
            <p style="color:#6B7280; margin:0;">Descripción</p>
            <p style="font-weight:500;"><?php echo formatSentence($obra['descripcion']); ?></p>
          </div>
          <?php endif; ?>

          <?php if (!empty($obra['acabados'])): ?>
          <div>
            <p style="color:#6B7280; margin:0;">Acabados</p>
            <p style="font-weight:500;"><?php echo formatSentence($obra['acabados']); ?></p>
          </div>
          <?php endif; ?>

          <?php if (!empty($obra['observaciones'])): ?>
          <div>
            <p style="color:#6B7280; margin:0;">Observaciones</p>

</div>
          <?php endif; ?>

          <?php if (!empty($obra['descripcionextra'])): ?>
          <div>
            <p style="color:#6B7280; margin:0;">Descripción extra</p>
            <p style="font-weight:500;"><?php echo formatSentence($obra['descripcionextra']); ?></p>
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
<?php if ($isPDF && count($cias) > 1): ?>

<div style="
  width:100%;
  margin-top:40px;
  page-break-before: always;
">

  <h2 style="
    font-size:20px;
    font-weight:600;
    margin-bottom:16px;
  ">
    Compañías relacionadas
  </h2>
</div>
          <?php endif; ?>

          <?php if (!empty($obra['descripcionextra'])): ?>
          <div>
            <p style="color:#6B7280; margin:0;">Descripción extra</p>
            <p style="font-weight:500;"><?php echo formatSentence($obra['descripcionextra']); ?></p>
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
<?php if ($isPDF && count($cias) > 1): ?>

<div style="
  width:100%;
  margin-top:40px;
  page-break-before: always;
">

  <h2 style="
    font-size:20px;
    font-weight:600;
    margin-bottom:16px;
  ">
    Compañías relacionadas
  </h2>

<div style="
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
    width:100%;
  ">

    <?php foreach ($cias as $index => $cia): ?>

      <?php if ($index === 0) continue; ?>

      <div style="
        background:#F9FAFB;
        border-radius:16px;
        padding:16px;
        box-shadow:0 1px 3px rgba(0,0,0,0.05);
        page-break-inside: avoid;
      ">

        <strong><?php echo formatText($cia['nombre']); ?></strong>

        <p><strong>Rol:</strong> <?php echo formatText($cia['rol']); ?></p>
        <p><strong>Dirección:</strong> <?php echo formatText($cia['direccion']); ?></p>
        <p><strong>Tel:</strong> <?php echo $cia['telefono']; ?></p>
<?php if (!empty($cia['contactos'])): ?>
  <div style="margin-top:12px;">
    <strong style="display:block; margin-bottom:6px;">Contactos</strong>

    <div style="
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:10px;
    ">
<?php foreach ($cia['contactos'] as $contacto): ?>
        <div style="
          background:#F3F4F6;
          padding:10px;
          border-radius:10px;
        ">
          <div style="font-weight:600;">
            <?php echo formatText($contacto['puesto']); ?>
          </div>

          <div>
            <?php echo formatText($contacto['nombre']); ?>
          </div>

          <div style="color:#6B7280; font-size:13px;">
            <?php echo $contacto['email']; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
      </div>

    <?php endforeach; ?>

  </div>

</div>

<?php endif; ?>
<!-- /NUEVO BLOQUE INFERIOR -->

    <?php if( isset($_SESSION['id_usuario']) ): ?>
      <!-- Asesoría BR Analytics -->
      <?php get_template_part( 'partials/content', 'ampliar' ); ?>
    <?php else: ?>
      <!-- Asesoría BR Analytics -->
      <?php get_template_part( 'partials/content', 'asesoria' ); ?>
    <?php endif; ?>

<!--// ===== INICIO AJUSTE 6: COMPORTAMIENTO ACORDEÓN ===== -->


<script>
function toggleEmpresa(index) {
  const allContents = document.querySelectorAll('[id^="content-"]');
  const allIcons = document.querySelectorAll('[id^="icon-"]');

  const currentContent = document.getElementById('content-' + index);
  const currentIcon = document.getElementById('icon-' + index);

  const isOpen = currentContent.style.display === 'block';

  // 🔥 CERRAR TODOS
  allContents.forEach(el => el.style.display = 'none');
  allIcons.forEach(el => el.style.transform = 'rotate(0deg)');

  // 🔥 ABRIR SOLO EL SELECCIONADO
  if (!isOpen) {
    currentContent.style.display = 'block';
    currentIcon.style.transform = 'rotate(180deg)';
  }
}

// 🔥 ABRIR EL PRIMERO AUTOMÁTICAMENTE
document.addEventListener("DOMContentLoaded", function() {
  const first = document.getElementById('content-0');
  const icon = document.getElementById('icon-0');

  if (first && icon) {
    first.style.display = 'block';
    icon.style.transform = 'rotate(180deg)';
  }
});
</script>

<?php if ($isPDF): ?>
<script>
  window.onload = () => {
    window.print();
  };
</script>

<!--// ===== FIN AJUSTE 6: COMPORTAMIENTO ACORDEÓN Y RENDERIZADO A PDF ===== -->
<?php endif; ?>

<?php if (!$isPDF) get_footer(); ?>