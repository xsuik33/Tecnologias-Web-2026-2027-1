# Imagen para Render (Web Service con entorno Docker).
# PHP 8.3 + Apache con las extensiones que usa nexo.: pdo_pgsql (Supabase) y curl (Supabase Storage).
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libcurl4-openssl-dev \
 && docker-php-ext-install pdo_pgsql curl \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite headers

# Límites para subir constancias (5 MB) y logotipos; zona horaria de México.
RUN { echo 'upload_max_filesize=6M'; echo 'post_max_size=8M'; echo 'date.timezone=America/Mexico_City'; \
      echo 'expose_php=Off'; echo 'session.use_strict_mode=1'; } > /usr/local/etc/php/conf.d/nexo.ini \
 && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

COPY . /var/www/html/
RUN rm -rf /var/www/html/2_Diseno /var/www/html/.git \
 && mkdir -p /var/www/html/storage/constancias /var/www/html/imagenes/logos \
 && chown -R www-data:www-data /var/www/html/storage /var/www/html/imagenes

# Render indica el puerto en la variable PORT (por defecto 10000).
CMD sed -i "s/Listen 80/Listen ${PORT:-10000}/" /etc/apache2/ports.conf \
 && sed -i "s/:80>/:${PORT:-10000}>/" /etc/apache2/sites-available/000-default.conf \
 && apache2-foreground
