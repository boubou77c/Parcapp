FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod headers \
 && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/zz-gcs1.conf
COPY gcs1.ini /usr/local/etc/php/conf.d/zz-gcs1.ini
