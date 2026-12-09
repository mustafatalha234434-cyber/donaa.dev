# donaa.dev — site + admin paneli (PHP) için Apache imajı. Coolify bu dosyayla derler.
FROM php:8.4-apache

# .htaccess içindeki yönlendirme, başlık ve önbellek ayarları için gereken Apache modülleri
RUN a2enmod rewrite headers expires \
 && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

COPY . /var/www/html/

# Müşteri kayıtları bu klasöre yazılır; Coolify'da kalıcı depolama olarak bağlanmalı
RUN mkdir -p /var/www/html/admin/data \
 && chown -R www-data:www-data /var/www/html/admin/data

EXPOSE 80
