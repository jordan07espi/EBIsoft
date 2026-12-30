FROM composer:2
WORKDIR /srv
COPY composer.* ./
RUN docker-php-ext-install pdo_mysql bcmath && composer install --no-dev --prefer-dist --no-interaction
CMD ["php","birthdays.php"]
