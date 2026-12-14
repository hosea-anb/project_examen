FROM php:8.3-apache-bookworm
RUN set -eux; apt-get update; apt-get install -y --no-install-recommends libaio1 libnsl2 unzip curl; rm -rf /var/lib/apt/lists/*; \
    cd /opt; for p in basic sdk; do curl -fSL --retry 3 "https://download.oracle.com/otn_software/linux/instantclient/2124000/instantclient-$p-linux.x64-21.24.0.0.0dbru.zip" -o "$p.zip"; done; \
    echo "e384447b08e8242b80b3f225703312e66c8fd522e1450c93f774b9545744d87e  basic.zip" | sha256sum -c -; \
    echo "47224bbdc42c120528079a08e5463f3b9ab53d6dfa2626ab01fde309969ff44a  sdk.zip" | sha256sum -c -; \
    unzip -qo basic.zip; unzip -qo sdk.zip; rm basic.zip sdk.zip; \
    echo /opt/instantclient_21_24 > /etc/ld.so.conf.d/oracle.conf; ldconfig; \
    echo 'instantclient,/opt/instantclient_21_24' | pecl install oci8-3.4.0; docker-php-ext-enable oci8; php --ri oci8
WORKDIR /var/www/emsi
COPY . .
RUN cp docker/connexion.php config/oracle.php && sed -i 's|/var/www/html|/var/www/emsi/public|g' /etc/apache2/sites-available/000-default.conf
