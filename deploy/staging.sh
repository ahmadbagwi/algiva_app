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
bash deploy/check-staging.sh
