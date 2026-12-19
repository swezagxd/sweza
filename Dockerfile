FROM php:8.2-apache

# Tüm yolları index.php'ye yönlendir (mod_rewrite gerekmez)
RUN printf '<Directory /var/www/html>\n    FallbackResource /index.php\n    AllowOverride None\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/copyapi.conf \
 && a2enconf copyapi

COPY index.php /var/www/html/index.php
RUN chown -R www-data:www-data /var/www/html

# Render PORT değişkenini verir (varsayılan 10000)
ENV PORT=10000
EXPOSE 10000
CMD ["sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
