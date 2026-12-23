FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql
# навчальний режим: помилки показуються на сторінці (у "fixed"-версії вимикаються кодом застосунку)
RUN printf "display_errors=On\nerror_reporting=E_ALL\n" > /usr/local/etc/php/conf.d/dev.ini
