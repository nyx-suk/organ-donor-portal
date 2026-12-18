FROM php:8.2-apache

RUN docker-php-ext-install mysqli

# EthioDeploy routes traffic to port 3000 for custom Dockerfiles
RUN sed -i 's/Listen 80/Listen 3000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:3000>/' /etc/apache2/sites-available/000-default.conf

# Allow 3 MB document uploads comfortably
RUN printf "upload_max_filesize = 5M\npost_max_size = 6M\n" > /usr/local/etc/php/conf.d/uploads.ini

COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 3000
