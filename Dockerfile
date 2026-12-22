FROM php:8.4-cli
RUN docker-php-ext-install pdo_mysql
WORKDIR /clinic
COPY src src
COPY database database
COPY public public
COPY tests tests
CMD ["sh","-c","php database/setup.php && exec php -d display_errors=Off -S 0.0.0.0:8080 -t public"]
