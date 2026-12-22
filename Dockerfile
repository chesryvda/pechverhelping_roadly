# Roadly op Railway: PHP 8.2 met Apache, net als MAMP.
# Zo werkt onze .htaccess ook online (eigen 404, database/, settings/ en classes/ afgeschermd).

FROM php:8.2-apache

# PDO-driver voor MySQL (in MAMP staat die standaard aan)
RUN docker-php-ext-install pdo_mysql

# Belgische tijd
RUN echo "date.timezone=Europe/Brussels" > /usr/local/etc/php/conf.d/timezone.ini

# Apache: mod_rewrite aan en .htaccess-bestanden toelaten (AllowOverride All)
RUN a2dismod mpm_event mpm_worker || true \
    && a2enmod mpm_prefork rewrite \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# Composer (alleen het programma, uit de officiële Composer-image)
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# De code van Roadly in de webmap (zonder settings.php, .env en .git: zie .dockerignore)
COPY . /var/www/html/

# De autoloader van Composer opnieuw maken (PSR-4, zie composer.json).
# --optimize maakt een vaste lijst van alle klassen: iets sneller online.
WORKDIR /var/www/html
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-interaction

# Startscript: luistert op de poort die Railway kiest en vult een lege databank
COPY docker/start.sh /usr/local/bin/start-roadly
RUN chmod +x /usr/local/bin/start-roadly

CMD ["start-roadly"]
