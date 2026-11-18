FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers

WORKDIR /var/www/html
COPY . /var/www/html

RUN chown -R www-data:www-data /var/www/html/uploads \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && find /var/www/html -type f -exec chmod 644 {} \;

EXPOSE 80

CMD ["bash", "-lc", "chown -R www-data:www-data /var/www/html/uploads && exec apache2-foreground"]
