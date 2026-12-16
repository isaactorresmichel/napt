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
# Dynamic Featured Image y PDF Invoices).
# Se preparan en el host con ./scripts/prepare-plugins.sh antes del build;
# si falta alguno, el build falla con un mensaje explícito.
RUN for f in \
      web/app/plugins/ninja-forms/ninja-forms.php \
      web/app/plugins/dynamic-featured-image/dynamic-featured-image.php \
      web/app/plugins/seo-by-rank-math/rank-math.php \
      web/app/plugins/seo-by-rank-math-pro/rank-math-pro.php \
      web/app/plugins/LayerSlider/layerslider.php \
      web/app/plugins/polylang-pro/polylang.php \
      web/app/plugins/polylang-wc/polylang-wc.php \
      web/app/plugins/woocommerce-pdf-invoices-packing-slips/woocommerce-pdf-invoices-packingslips.php \
      web/app/plugins/woocommerce-pdf-ips-pro/woocommerce-pdf-ips-pro.php; do \
      test -f "$f" || { echo "Falta $f: ejecuta ./scripts/prepare-plugins.sh antes del build" >&2; exit 1; }; \
    done

###############################################################################
# PHP-FPM 8.4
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

# Límites de memoria por pool (Plan C: 192–256M) y pool PHP-FPM para 2 GB (C-12).
COPY docker/php/php.ini /usr/local/etc/php/conf.d/napt.ini
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zz-napt.conf

# WP-CLI para instalación y mantenimiento.
RUN curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
        -o /usr/local/bin/wp \
    && chmod +x /usr/local/bin/wp \
    && wp --info --allow-root | head -n 5

WORKDIR /var/www/html
COPY --from=builder /app /var/www/html

# Política de permisos: código de solo lectura para www-data. Solo los
# artefactos mutables concretos son escribibles:
#   - web/app/uploads  (medios; volumen nombrado)
#   - web/app/debug.log (log local de depuración)
RUN mkdir -p web/app/uploads \
    && touch web/app/debug.log \
    && chown -R root:root /var/www/html \
    && chmod -R a+rX /var/www/html \
    && chmod -R go-w /var/www/html \
    && chmod 755 /var/www/html web/app \
    && chown -R www-data:www-data web/app/uploads \
    && chown www-data:www-data web/app/debug.log \
    && chmod 755 web/app/uploads \
    && chmod 644 web/app/debug.log

EXPOSE 9000
CMD ["php-fpm"]

###############################################################################
# NGINX (edge del sitio dev)
###############################################################################
FROM nginx:1.27-alpine AS nginx

COPY --from=builder /app/web /var/www/html/web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

RUN chmod -R a+rX /var/www/html/web

EXPOSE 80
