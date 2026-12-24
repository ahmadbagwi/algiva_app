#!/usr/bin/env bash
set -euo pipefail
root="$HOME/algiva-staging"
cd "$1"
export REVISION="${PWD##*/}"
compose=(docker compose --env-file "$root/staging.env" -f deploy/compose.yml)
"${compose[@]}" config -q
"${compose[@]}" build backend frontend
"${compose[@]}" up -d --wait postgres
"${compose[@]}" run --rm --no-deps -T backend php artisan migrate --force --no-interaction
"${compose[@]}" up -d --no-build --pull never --wait backend frontend worker
ln -sfn "$PWD" "$root/current"
curl -fsS --retry 15 --retry-all-errors --retry-delay 2 --max-time 8 http://127.0.0.1:8009/up >/dev/null
curl -fsS --retry 10 --retry-all-errors --retry-delay 2 --max-time 8 http://127.0.0.1:3009/psb >/dev/null
url=https://app-dev.sekolahalam-algiva.sch.id
[[ $(curl -sS --max-time 20 -o /dev/null -w '%{http_code}' "$url/psb") == 200 ]]
# A missing signature must reach Laravel validation and must never create a payment.
code=$(curl -sS --max-time 20 -o /dev/null -w '%{http_code}' -H 'Accept: application/json' \
    -H 'Content-Type: application/json' -d '{}' "$url/api/v1/psb/webhook")
[[ $code == 422 ]] || { echo "Webhook HTTP $code, diharapkan 422 untuk JSON kosong"; exit 1; }
"${compose[@]}" ps --status running --services | grep -qx worker
