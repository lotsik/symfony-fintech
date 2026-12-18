FROM php:8.5-fpm

ARG UID=1000
ARG GID=1000

RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    libonig-dev \
    && docker-php-ext-install pdo pdo_sqlite intl zip mbstring

RUN git clone --depth 1 --branch 3.5.3 https://github.com/xdebug/xdebug.git /tmp/xdebug \
    && cd /tmp/xdebug \
    && phpize \
    && ./configure \
    && make \
    && make install \
    && docker-php-ext-enable xdebug \
    && cd / && rm -rf /tmp/xdebug

COPY docker/xdebug.ini /usr/local/etc/php/conf.d/xdebug.ini

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

RUN git config --system --add safe.directory /var/www/symfony \
    && (getent group ${GID} || groupadd --gid ${GID} app) \
    && useradd --uid ${UID} --gid ${GID} --create-home --shell /bin/bash app

COPY composer.* /var/www/symfony/

WORKDIR /var/www/symfony

ENV COMPOSER_CACHE_DIR=/var/cache/composer

RUN composer install --no-interaction \
    && chmod -R a+rwX /var/cache/composer

USER app

EXPOSE 8000

CMD ["php", "-S", "0.0.0.0:8000", "-t", "public/"]
