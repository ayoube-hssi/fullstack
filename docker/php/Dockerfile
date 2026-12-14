ARG PHP_VERSION=8.5.13
FROM php:${PHP_VERSION}-fpm

# PHP 8.5 already ships ctype, dom, fileinfo, json, mbstring, openssl,
# SimpleXML, tokenizer, xml and xmlwriter (lexbor is now built in).
# Only the extensions missing from php:8.5.x-fpm are installed here.
RUN apt-get update && apt-get install -y --no-install-recommends \
      git \
      unzip \
      zip \
      libzip-dev \
      libpng-dev \
      libjpeg62-turbo-dev \
      libfreetype6-dev \
      libicu-dev \
      default-mysql-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
      pdo_mysql \
      gd \
      zip \
      intl \
      bcmath \
      pcntl \
      exif \
    && printf "expose_php=Off\n" > /usr/local/etc/php/conf.d/zz-security.ini \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www
EXPOSE 9000 8000
