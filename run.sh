#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"

CONTAINER="quivitech-im-dev"
ARTISAN_PORT="8001"
NVM_DIR="$HOME/.var/app/com.visualstudio.code/config/nvm"

# Inside a Flatpak sandbox (e.g. VSCode's built-in terminal), docker/nvm
# live on the host only and must be reached via flatpak-spawn --host.
if command -v docker >/dev/null 2>&1; then
  DOCKER=(docker)
  RUN_ON_HOST=()
elif command -v flatpak-spawn >/dev/null 2>&1; then
  DOCKER=(flatpak-spawn --host docker)
  RUN_ON_HOST=(flatpak-spawn --host)
else
  echo "docker not found and flatpak-spawn not available — run this script from a real host shell." >&2
  exit 1
fi

echo "==> Ensuring $CONTAINER is running..."
if ! "${DOCKER[@]}" ps --filter "name=${CONTAINER}" --format '{{.Names}}' | grep -q "^${CONTAINER}\$"; then
  "${DOCKER[@]}" start "$CONTAINER"
fi

echo "==> Starting php artisan serve on port ${ARTISAN_PORT} (inside ${CONTAINER})..."
"${DOCKER[@]}" exec -d "$CONTAINER" php artisan serve --host=0.0.0.0 --port="$ARTISAN_PORT"

echo "==> Starting npm run watch..."
if [ "${#RUN_ON_HOST[@]}" -gt 0 ]; then
  "${RUN_ON_HOST[@]}" bash -lc "
    export NVM_DIR='$NVM_DIR'
    [ -s \"\$NVM_DIR/nvm.sh\" ] && . \"\$NVM_DIR/nvm.sh\"
    nvm use 12
    cd '$(pwd)'
    npm run watch
  "
else
  if [ -s "$NVM_DIR/nvm.sh" ]; then
    # shellcheck disable=SC1091
    . "$NVM_DIR/nvm.sh"
    nvm use 12
  fi
  npm run watch
fi
