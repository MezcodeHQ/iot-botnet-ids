FROM php:8.3-apache
RUN apt-get update && apt-get install -y libpq-dev && docker-php-ext-install pdo pdo_pgsql && rm -rf /var/lib/apt/lists/*
RUN a2enmod rewrite headers
ENV PORT=10000
COPY . /var/www/html/
COPY apache-render.conf /etc/apache2/sites-available/000-default.conf
RUN chown -R www-data:www-data /var/www/html
CMD ["apache2-foreground"]
