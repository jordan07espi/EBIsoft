FROM php:8.3-apache
RUN apt-get update && apt-get install -y libzip-dev libpng-dev libonig-dev unzip && docker-php-ext-install -j4 pdo_mysql zip gd mbstring
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
RUN sed -i 's!DocumentRoot /var/www/html!DocumentRoot /var/www/html/public!' /etc/apache2/sites-available/000-default.conf
COPY composer.* ./
RUN composer install --no-dev --prefer-dist --no-interaction
