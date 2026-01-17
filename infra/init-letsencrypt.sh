#!/bin/bash
#
# init-letsencrypt.sh
#
# This script prepares TLS certificates for the domains used by
# HelsaCure.  It uses Certbot to request certificates from the
# Let's Encrypt CA using the webroot challenge.  You should run
# this script on your VPS after configuring DNS records for
# api.helsacure.com and helsacure.com.  The script creates a
# temporary self‑signed certificate so that nginx can start, then
# requests real certificates and reloads nginx.  Renewals are
# performed automatically by the `certbot` service in docker-compose.

set -e

# Update these variables if you wish to change domains or email
domains=(helsacure.com api.helsacure.com)
email="${LETSENCRYPT_EMAIL:-admin@helsacure.com}" # For certificate registration
data_path="./infra/certbot"
rsa_key_size=4096
staging=0 # Set to 1 for testing to avoid rate limits

if [ -d "$data_path/conf/live/${domains[0]}" ]; then
  echo "[INFO] Existing certificates found for ${domains[*]}.  Skipping initialization."
  exit 0
fi

echo "[INFO] Creating necessary directories..."
mkdir -p "$data_path/www" "$data_path/conf"

echo "[INFO] Generating dummy certificates..."
for domain in "${domains[@]}"; do
  mkdir -p "$data_path/conf/live/$domain"
  openssl req -x509 -nodes -newkey rsa:1024 -days 1 \
    -keyout "$data_path/conf/live/$domain/privkey.pem" \
    -out "$data_path/conf/live/$domain/fullchain.pem" \
    -subj "/CN=localhost"
done

echo "[INFO] Starting nginx with dummy certificates..."
docker-compose up --quiet-pull -d nginx

echo "[INFO] Deleting dummy certificates..."
for domain in "${domains[@]}"; do
  rm -rf "$data_path/conf/live/$domain"
done

echo "[INFO] Requesting Let's Encrypt certificates..."
for domain in "${domains[@]}"; do
  domain_args="-d $domain"
  email_arg="--email $email"
  staging_arg=""
  if [ $staging != "0" ]; then staging_arg="--staging"; fi
  docker-compose run --rm certbot certonly --webroot \
    -w /var/www/certbot \
    $staging_arg \
    $email_arg \
    --rsa-key-size $rsa_key_size \
    --agree-tos \
    --force-renewal \
    $domain_args
done

echo "[INFO] Reloading nginx with the new certificates..."
docker-compose exec nginx nginx -s reload

echo "[DONE] Certificates obtained successfully.  They will renew automatically via the certbot service."