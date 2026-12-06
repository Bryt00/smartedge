# ==============================================================================
# Lightweight Nginx Web Server Serving Static Public Assets + FastCGI
# Reuses compiled public/build assets directly from the `app` service stage.
# ==============================================================================
FROM nginx:1.27-alpine

RUN rm -f /etc/nginx/conf.d/default.conf

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app_image /var/www/html/public /var/www/html/public

# Symlink public/storage -> /var/www/html/storage/app/public (shared read-only volume)
RUN rm -rf /var/www/html/public/storage \
    && ln -s /var/www/html/storage/app/public /var/www/html/public/storage

EXPOSE 80
