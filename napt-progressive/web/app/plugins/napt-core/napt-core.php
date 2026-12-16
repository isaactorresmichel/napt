<?php
/**
 * Plugin Name: NAPT Core
 * Description: CPTs y utilidades portados 1:1 de A (`napt-legacy/src/crayon`). Sin lógica nueva.
 * Version: 0.1.0
 * Author: NAPT
 * Text Domain: napt-core
 *
 * @package napt-core
 */

defined('ABSPATH') || exit;

/**
 * Autoloader mínimo para el namespace `Crayon\` portado de A.
 *
 * Se conserva el namespace original para que los templates copiados de A
 * (`\Crayon\Utils\ContentSplitter`, `\Crayon\Entity\Videos`, …) funcionen sin
 * reescribir lógica.
 */
spl_autoload_register(function ($class) {
    $prefix = 'Crayon\\';

    if (strpos($class, $prefix) !== 0) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file     = __DIR__ . '/src/' . $relative . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// Mismo registro y prioridad que A (`lib/setup.php`).
add_action('init', ['\Crayon\Entity\ServicesFrontSlider', 'registerDataType'], 0);
add_action('init', ['\Crayon\Entity\Videos', 'registerDataType'], 0);

/**
 * Los singles de video son 404 en A porque el CPT no tiene single público.
 *
 * `redirect_canonical` intenta resolver `/videos/<slug>/` contra un post o
 * página con el mismo slug. Se cancela solo para un segmento bajo las bases
 * de video, sin desactivar el canonical global ni tocar el registro del CPT.
 * Referencia: `napt-next/web/app/mu-plugins/napt-content-types.php`.
 */
add_filter('redirect_canonical', function ($redirect, $requested) {
    $path = wp_parse_url($requested, PHP_URL_PATH);

    if (is_string($path) && preg_match('~^/(?:videos|es/videos-es)/[^/]+/?$~', $path)) {
        return false;
    }

    return $redirect;
}, 10, 2);
