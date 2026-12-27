FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql
RUN printf 'upload_max_filesize=6M\npost_max_size=8M\nexpose_php=Off\ndisplay_errors=Off\nlog_errors=On\n' > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html

RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod 755 /var/www/html/uploads

EXPOSE 80
