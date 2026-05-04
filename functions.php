<?php

// ✅ Registrar endpoint /api/ficha
add_action('init', function () {
    add_rewrite_rule('^api/ficha$', 'index.php?ficha_api=1', 'top');
});

// ✅ Permitir query var
add_filter('query_vars', function ($vars) {
    $vars[] = 'ficha_api';
    return $vars;
});

// ✅ Interceptar request
add_action('template_redirect', function () {

    if (get_query_var('ficha_api')) {

        status_header(200);
        nocache_headers();

        // 🔥 Leer XML RAW desde Node
        $raw = file_get_contents("php://input");

        // 🔥 Inyectar variables como si fuera POST normal
        $_POST['xml_raw'] = $raw;
        $_SERVER['HTTP_X_XML'] = 'true';

        // 🔥 Cargar template REAL
        include get_stylesheet_directory() . '/ficha-obra.php';

        exit;
    }
});


add_action('rest_api_init', function () {

    register_rest_route('bimsa/v1', '/ficha', [
        'methods'  => 'POST',
        'callback' => function ($request) {

            $rawXML = $request->get_body();

            if (!$rawXML) {
                return [
                    'error' => 'No llegó XML'
                ];
            }

            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($rawXML);

            if (!$xml || !isset($xml->OBRAS)) {
                return [
                    'error' => 'XML inválido'
                ];
            }

            $data = $xml->OBRAS;

            return [
                'nombre' => (string)$data->proy_descripcioncorta,
                'inversion' => (string)$data->proy_inversion
            ];
        },
        'permission_callback' => '__return_true'
    ]);

});