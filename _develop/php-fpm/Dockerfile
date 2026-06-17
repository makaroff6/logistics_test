FROM php:8.4.15-fpm

COPY configs/php.ini /usr/local/etc/php/php.ini
COPY configs/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY configs/docker.conf /usr/local/etc/php-fpm.d/docker.conf
COPY configs/zz-docker.conf /usr/local/etc/php-fpm.d/zz-docker.conf

RUN apt-get update && apt-get install -y wget git libbrotli-dev unzip ssh libpq-dev openssl supervisor

RUN docker-php-ext-install pdo_pgsql \
    sockets \
    opcache \
    bcmath

RUN nice pecl install redis

RUN docker-php-ext-enable redis opcache

# composer
RUN wget https://getcomposer.org/composer.phar && \
    mv composer.phar /usr/local/bin/composer && \
    chmod +x /usr/local/bin/composer

WORKDIR /data

EXPOSE 9000
