<?php
/**
 * Port 1:1 de `template-frontpage.php` de A.
 * El shortcode de LayerSlider se ejecuta cuando el plugin esté instalado (C-08-06).
 *
 * Mientras no exista una portada estática (C-08), delega en `index.php` para
 * que el home siga siendo el listado del blog.
 */
if (!is_page()) {
    get_template_part('index');
    return;
}

get_header();
?>
<?php while (have_posts()) : the_post(); ?>
  <?php $content = Crayon\Utils\ContentSplitter::get_the_content(); ?>
  <?php
  /*
   * C-08-06 pendiente: el hero usa LayerSlider (id 1 EN / 2 ES en A).
   * Se conserva la estructura de A, pero no se imprime el shortcode hasta que
   * existan slides reales importados en B. El slider TMP-NAPT-INSPECT de la BD
   * local no cuenta como contenido.
   */
  $napt_slider_id    = (function_exists('pll_current_language') && pll_current_language() == 'en') ? 1 : 2;
  $napt_slider_ready = false;

  if (class_exists('LS_Sliders')) {
      $napt_slider = LS_Sliders::find($napt_slider_id);
      $napt_layers = $napt_slider['data']['layers'] ?? [];

      /*
       * Un slider importado a medias conserva textos e imágenes pero pierde
       * los `styles` de cada capa (posición/tipografía). Solo se considera
       * listo cuando al menos una capa trae estilos.
       */
      foreach ((array) $napt_layers as $napt_slide) {
          $napt_sublayers = (is_array($napt_slide) && isset($napt_slide['sublayers']))
              ? $napt_slide['sublayers']
              : $napt_slide;

          foreach ((array) $napt_sublayers as $napt_layer) {
              if (!empty($napt_layer['styles'])) {
                  $napt_slider_ready = true;
                  break 2;
              }
          }
      }
  }
  ?>
  <section id="landing">
    <div id="slider-container">
      <?php if ($napt_slider_ready && shortcode_exists('layerslider')) : ?>
        <?= do_shortcode('[layerslider id="' . (int) $napt_slider_id . '"]') ?>
      <?php else : ?>
        <!-- C-08-06 pendiente: hero LayerSlider sin slides importados en B. -->
      <?php endif; ?>
    </div>
  </section>
  <section id="page-content">
    <?php if ($content_item = array_shift($content)) : ?>
      <div class="block-1">
        <?= $content_item ?>
      </div>
    <?php endif; ?>
    <?php if ($content_item = array_shift($content)) : ?>
      <div class="block-2 flex">
        <div class="block-large background"></div>
        <div class="block-small">
          <div class="top">
            <?= $content_item ?>
          </div>
          <div class="bottom"></div>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($content_item = array_shift($content)) : ?>
      <div class="block-3 flex">
        <div class="block-small">
          <div class="top"><?= $content_item ?></div>
          <div class="bottom"></div>
        </div>
        <div class="block-large"></div>
      </div>
    <?php endif; ?>
    <?php if ($content_item = array_shift($content)) : ?>
      <?php
      /*
       * D-84: ContentSplitter separa por `<!--more-->`; cuando el marcador cae
       * dentro de un `<p>` (EN), el chunk final empieza por `<strong>` y el
       * `<p>` de apertura se pierde al pasar por `do_blocks`/`core/post-content`.
       * A renderiza la frase dentro de `<p>` (strong en línea y mayúsculas).
       * Se restaura el `<p>` únicamente si el chunk abre con un inline.
       */
      if (preg_match('/^\s*<(?:strong|em|b|i|span)\b/i', $content_item)) {
          $content_item = '<p>' . $content_item;
      }
      ?>
      <div class="block-4 flex">
        <div class="block-medium block-medium-1"></div>
        <div class="block-medium block-medium-2">
          <div class="top"><?= $content_item ?></div>
          <div class="bottom"></div>
        </div>
        <div class="block-medium block-medium-3"></div>
      </div>
    <?php endif; ?>
  </section>
  <?php $services = \Crayon\Entity\ServicesFrontSlider::getPostItems(-1, 'DESC', true); ?>
  <?php if ($services) : ?>
    <section id="personal-training">
      <div class="swiper-container">
        <div class="swiper-wrapper">
          <?php foreach ($services as $service) : ?>
            <div class="swiper-slide">
              <h2><?= $service->post_title ?></h2>
              <p><?= $service->post_content; ?></p>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="swiper-pagination"></div>
      </div>
    </section>
  <?php endif; ?>
  <section id="gallery">
    <div class="part">
      <div class="img-square" style="background-image: url('<?= get_stylesheet_directory_uri() ?>/assets/images/img-1.jpg')">
      </div>
      <div class="img-square" style="background-image: url('<?= get_stylesheet_directory_uri() ?>/assets/images/img-2.jpg')">
      </div>
      <div class="img-horizontal-rectangle background-btm" style="background-image: url('<?= get_stylesheet_directory_uri() ?>/assets/images/img-3.jpg')">
      </div>
    </div>
    <div class="part">
      <div class="img-vertical-rectangle" style="background-image: url('<?= get_stylesheet_directory_uri() ?>/assets/images/img-4.jpg')">
      </div>
      <div class="img-vertical-rectangle background-top" style="background-image: url('<?= get_stylesheet_directory_uri() ?>/assets/images/img-5.jpg')">
      </div>
    </div>
    <div class="part">
      <div class="img-full" style="background-image: url('<?= get_stylesheet_directory_uri() ?>/assets/images/img-6.jpg')">
      </div>
    </div>
  </section>
  <?php
  /*
   * CTA de servicios: resuelve la página Services EN por slug y su traducción
   * con Polylang. Si no se puede resolver, no se inventa una URL.
   */
  $napt_services_page = get_page_by_path('services');
  $napt_services_id   = $napt_services_page instanceof WP_Post ? $napt_services_page->ID : 0;

  if (!$napt_services_id) {
      $napt_services_es = get_page_by_path('servicios');

      if ($napt_services_es instanceof WP_Post && function_exists('pll_get_post')) {
          $napt_services_id = (int) pll_get_post($napt_services_es->ID, 'en');
      }
  }

  if ($napt_services_id && function_exists('pll_get_post')) {
      $napt_services_translation = pll_get_post($napt_services_id);

      if ($napt_services_translation) {
          $napt_services_id = $napt_services_translation;
      }
  }

  $napt_services_url = $napt_services_id ? get_permalink($napt_services_id) : '';
  ?>
  <section id="services">
    <?php if ($napt_services_url) : ?>
      <a href="<?= esc_url($napt_services_url) ?>" title="Services"><?= __('Services', 'napt-child') ?></a>
    <?php else : ?>
      <!-- C-05 pendiente: no se pudo resolver la página Services. -->
    <?php endif; ?>
  </section>
<?php endwhile; ?>
<?php get_footer(); ?>
