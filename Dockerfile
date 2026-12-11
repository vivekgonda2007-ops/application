FROM php:8.3-apache

WORKDIR /var/www/html
COPY . /var/www/html/

# Enable clean Apache port binding for cloud platforms (Render, Railway, Fly.io, Cloud Run)
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/80/$PORT/g\" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground"]
