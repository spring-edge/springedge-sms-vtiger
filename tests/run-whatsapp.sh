#!/usr/bin/env bash
# WhatsApp module tests on PHP 7.4, 8.2 and 8.4 (Docker) against the SpringEdge API stand-in (tests/wa-mock, Node, on the host).
# Nothing is sent to SpringEdge. Needs Docker and Node 18+.
set -euo pipefail
cd "$(dirname "$0")/.."
PORT=${SE_WA_PORT:-18970}
HOST=127.0.0.1 node tests/wa-mock/server.mjs "$PORT" >/dev/null 2>&1 &
MOCK=$!
trap 'kill $MOCK' EXIT
for i in $(seq 1 50); do curl -s -o /dev/null "http://127.0.0.1:$PORT/v1/__mock/stats" && break; sleep 0.1; done
rc=0
for v in ${PHP_VERSIONS:-7.4 8.2 8.4}; do
  echo "== PHP $v"
  out=$(docker run --rm --network host -e SE_WA_BASE="http://127.0.0.1:$PORT/v1" -v "$PWD":/w:ro "php:$v-cli" php /w/tests/whatsapp.php 2>&1) || rc=1
  echo "$out" | grep -E '^FAIL|passed|Error|error' || { echo "$out" | tail -5; rc=1; }
done
exit $rc
