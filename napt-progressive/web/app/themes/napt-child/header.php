<?php
/**
 * Header global NAPT — port 1:1 de A (`templates/header.php`).
 *
 * El header vive en el tema hijo (no en el editor). La navegación y el
 * switcher de idioma son condicionales: sin Polylang o sin menús asignados no
 * se imprime nada inventado.
 *
 * @package napt-child
 */

if (!defined('ABSPATH')) {
    exit;
}

$napt_logo = get_stylesheet_directory_uri() . '/assets/images/logo-header.png';
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e('Saltar al contenido', 'napt-child'); ?></a>

<header id="main-header" data-spy="affix" data-offset-top="60">
    <div class="wrapper">

        <ul class="language-container">
            <?php
            if (function_exists('pll_the_languages')) {
                // Equivalente 3.9 de la llamada de A (`show_flags` + `show_names`).
                // Sin `show_labels`, Polylang imprime `alt="English"`/`alt="Español"`
                // en la bandera (UI-04); el CSS mantiene el mismo layout de solo flags.
                pll_the_languages([
                    'show_flags'   => 1,
                    'show_labels'  => '',
                    'show_wrapper' => false,
                ]);
            }
            ?>
        </ul>

        <div class="brand-container">
            <a class="brand" href="<?php echo esc_url(home_url('/')); ?>">
                <img src="<?php echo esc_url($napt_logo); ?>" alt="<?php echo esc_attr('Nutrition & Personal Training'); ?>">
            </a>
            <div class="btn-container">
                <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#navigation-superior" aria-expanded="false" aria-controls="navigation-superior">
                    <span class="sr-only"><?php esc_html_e('Alternar navegación', 'napt-child'); ?></span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                </button>
            </div>
        </div>

        <nav class="navbar" aria-label="<?php esc_attr_e('Navegación principal', 'napt-child'); ?>">
            <?php
            if (has_nav_menu('primary_navigation')) {
                wp_nav_menu([
                    'theme_location'  => 'primary_navigation',
                    'depth'           => 1,
                    'container'       => 'div',
                    'container_class' => 'collapse navbar-collapse',
                    'container_id'    => 'navigation-superior',
                    'menu_class'      => 'nav navbar-nav',
                    'fallback_cb'     => false,
                ]);
            }
            ?>
        </nav>
    </div>
</header>

<div class="main-wrapper">
<main class="main" id="main">
