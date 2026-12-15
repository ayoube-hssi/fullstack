# syntax=docker/dockerfile:1
FROM nginx:1.27-alpine

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
# Public assets served by Nginx; PHP is handled by the php-fpm service.
COPY backend/public /var/www/public

RUN chown -R nginx:nginx /var/www/public
EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
