# syntax=docker/dockerfile:1

###############################################################################
# Builder: Composer + WordPress core + GeneratePress (WPackagist)
###############################################################################
FROM composer:2 AS builder

WORKDIR /app

# Build reproducible: `composer install` falla si el lock no corresponde a
# composer.json. No se ejecuta `composer update` en build.
COPY composer.json composer.lock ./
RUN composer validate --strict --no-check-all --no-check-publish \
    && composer install \
    --no-dev \
    --optimize-autoloader \
    --prefer-dist \
    --no-interaction

COPY . .

# Plugins que no vienen de Composer (premium + free: Ninja Forms, Rank Math,
# WP Mail SMTP, PDF Invoices, WP Super Cache y Autoptimize).
# Se preparan en el host con ./scripts/prepare-plugins.sh antes del build;
# si falta alguno, el build falla con un mensaje explícito.
RUN for f in \
      web/app/plugins/ninja-forms/ninja-forms.php \
      web/app/plugins/wp-mail-smtp/wp_mail_smtp.php \
      web/app/plugins/seo-by-rank-math/rank-math.php \
      web/app/plugins/seo-by-rank-math-pro/rank-math-pro.php \
      web/app/plugins/LayerSlider/layerslider.php \
      web/app/plugins/polylang-pro/polylang.php \
      web/app/plugins/polylang-wc/polylang-wc.php \
      web/app/plugins/woocommerce-pdf-invoices-packing-slips/woocommerce-pdf-invoices-packingslips.php \
      web/app/plugins/woocommerce-pdf-ips-pro/woocommerce-pdf-ips-pro.php \
      web/app/plugins/wp-super-cache/wp-cache.php \
      web/app/plugins/autoptimize/autoptimize.php; do \
      test -f "$f" || { echo "Falta $f: ejecuta ./scripts/prepare-plugins.sh antes del build" >&2; exit 1; }; \
    done

# D-70/S-01: Dynamic Featured Image retirado (About usa featured image nativa
# de napt-core). El guard falla si quedara una copia de un build anterior.
RUN test ! -e web/app/plugins/dynamic-featured-image \
      || { echo "Dynamic Featured Image retirado (D-70/S-01): elimina web/app/plugins/dynamic-featured-image antes del build" >&2; exit 1; }

# D-64/D-67: packs de idioma horneados en la imagen (root:root, solo lectura).
# Se generan en el host con ./scripts/fetch-languages.sh antes del build.
RUN test -f web/app/languages/es_ES.mo \
      || { echo "Falta web/app/languages/es_ES.mo: ejecuta ./scripts/fetch-languages.sh antes del build" >&2; exit 1; }

###############################################################################
# PHP-FPM 8.4 (target dev)
###############################################################################
FROM php:8.4-fpm AS php

RUN apt-get update && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libicu-dev \
        libzip-dev \
        libxml2-dev \
        libonig-dev \
        libcurl4-openssl-dev \
        unzip \
        curl \
        libfcgi-bin \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        mysqli \
        pdo_mysql \
        gd \
        intl \
        zip \
        exif \
        opcache \
        bcmath \
        xml \
        dom \
        mbstring \
        curl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Las variables de entorno de Docker deben llegar a PHP-FPM (Bedrock las usa).
RUN sed -i 's/^;*clear_env.*/clear_env = no/' /usr/local/etc/php-fpm.d/www.conf; \
    grep -q '^clear_env' /usr/local/etc/php-fpm.d/www.conf || echo 'clear_env = no' >> /usr/local/etc/php-fpm.d/www.conf

# Límites de memoria por pool (Plan C: 192–256M), pool PHP-FPM para 2 GB (C-12)
# y endpoint FastCGI `/ping` para el healthcheck real del contenedor.
COPY docker/php/php.ini /usr/local/etc/php/conf.d/napt.ini
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zz-napt.conf

# WP-CLI para instalación y mantenimiento.
RUN curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
        -o /usr/local/bin/wp \
    && chmod +x /usr/local/bin/wp \
    && wp --info --allow-root | head -n 5

WORKDIR /var/www/html
COPY --from=builder /app /var/www/html

# WP Super Cache: drop-in y configuración horneados como root legibles
# (código read-only). La caché escribe solo en web/app/cache (volumen nombrado).
COPY config/cache/advanced-cache.php /var/www/html/web/app/advanced-cache.php
COPY config/cache/wp-cache-config.php /var/www/html/web/app/wp-cache-config.php

# Política de permisos: código de solo lectura para www-data. Solo los
# artefactos mutables concretos son escribibles:
#   - web/app/uploads  (medios; volumen nombrado)
#   - web/app/cache    (WP Super Cache + Autoptimize; volumen nombrado)
#   - web/app/debug.log (log local de depuración)
# `web/app/languages` queda root:root legible (D-64/D-67) y no es escribible.
RUN mkdir -p web/app/uploads web/app/cache \
    && touch web/app/debug.log \
    && chown -R root:root /var/www/html \
    && chmod -R a+rX /var/www/html \
    && chmod -R go-w /var/www/html \
    && chmod 755 /var/www/html web/app \
    && chown -R www-data:www-data web/app/uploads web/app/cache \
    && chown www-data:www-data web/app/debug.log \
    && chmod 755 web/app/uploads web/app/cache \
    && chmod 644 web/app/debug.log

EXPOSE 9000
CMD ["php-fpm"]

###############################################################################
# PHP-FPM 8.4 (target producción): OPcache sin revalidar timestamps
###############################################################################
FROM php AS php-prod

COPY docker/php/php-prod.ini /usr/local/etc/php/conf.d/zz-napt-prod.ini

###############################################################################
# NGINX (target dev: configuración local)
###############################################################################
FROM nginx:1.27-alpine AS nginx

COPY --from=builder /app/web /var/www/html/web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

RUN chmod -R a+rX /var/www/html/web \
    && mkdir -p /var/www/html/web/app/cache \
    && chown 33:33 /var/www/html/web/app/cache \
    && chmod 775 /var/www/html/web/app/cache

EXPOSE 80

###############################################################################
# NGINX (target producción: HTTP-only/bootstrap ACME + HTTPS con plantilla)
###############################################################################
FROM nginx:1.27-alpine AS nginx-prod

COPY --from=builder /app/web /var/www/html/web
COPY docker/nginx/napt-locations.conf /etc/nginx/napt/locations.conf
COPY docker/nginx/prod-http.conf /etc/nginx/napt-templates/prod-http.conf
COPY docker/nginx/prod-https.conf /etc/nginx/napt-templates/prod-https.conf
COPY docker/nginx/robots-index.conf /etc/nginx/napt-templates/robots-index.conf
COPY docker/nginx/robots-preview.conf /etc/nginx/napt-templates/robots-preview.conf
COPY docker/nginx/docker-entrypoint-prod.sh /usr/local/bin/napt-nginx-entrypoint.sh

RUN chmod -R a+rX /var/www/html/web \
    && mkdir -p /var/www/html/web/app/cache \
    && chown 33:33 /var/www/html/web/app/cache \
    && chmod 775 /var/www/html/web/app/cache \
    && chmod +x /usr/local/bin/napt-nginx-entrypoint.sh \
    && rm -f /etc/nginx/conf.d/default.conf \
    && mkdir -p /etc/nginx/napt-templates /etc/nginx/auth /var/www/certbot

EXPOSE 80 443
ENTRYPOINT ["/usr/local/bin/napt-nginx-entrypoint.sh"]
CMD ["nginx", "-g", "daemon off;"]
