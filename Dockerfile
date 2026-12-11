FROM php:8.3-apache

RUN docker-php-ext-install mysqli

# Serve only public/: app/, db/ and storage/ (sold PDFs) stay outside the web root
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && printf 'upload_max_filesize=12M\npost_max_size=16M\n' > /usr/local/etc/php/conf.d/uploads.ini

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/public/assets/img
