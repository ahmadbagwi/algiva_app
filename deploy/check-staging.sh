#!/usr/bin/env bash
set -euo pipefail
root="$HOME/algiva-staging"
cd -P "$root/current"
export REVISION="${PWD##*/}"
compose=(docker compose --env-file "$root/staging.env" -f deploy/compose.yml)
trap 'echo "Pemeriksaan staging gagal. Status container:" >&2; "${compose[@]}" ps -a --format "table {{.Service}}\t{{.State}}\t{{.Status}}" >&2 || true' ERR

check_http() {
  local label=$1 expected=$2 code
  shift 2
  echo "Memeriksa $label"
  if ! code=$(curl -sS --max-time 15 --connect-timeout 5 --retry 3 --retry-delay 2 \
    --retry-connrefused -o /dev/null -w '%{http_code}' "$@"); then
    echo "$label gagal terhubung. Periksa pesan curl di atas." >&2
    return 1
  fi
  echo "$label HTTP $code (diharapkan $expected)"
  if [[ $code != "$expected" ]]; then return 1; fi
}

check_http 'Laravel lokal /up' 200 http://127.0.0.1:8009/up
check_http 'Nuxt lokal /psb' 200 http://127.0.0.1:3009/psb
url=https://app-dev.sekolahalam-algiva.sch.id
check_http 'HTTPS publik /psb' 200 "$url/psb"
check_http 'Webhook JSON kosong' 422 -H 'Accept: application/json' \
  -H 'Content-Type: application/json' -d '{}' "$url/api/v1/psb/webhook"

echo 'Memeriksa queue worker'
services=$("${compose[@]}" ps --status running --services)
if ! grep -Fxq worker <<<"$services"; then
  echo 'Worker tidak berjalan. Periksa log worker di VPS.' >&2
  false
fi
echo 'Pemeriksaan staging berhasil.'
