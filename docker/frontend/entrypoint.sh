#!/bin/sh
set -e

cd /app

if [ ! -f package.json ]; then
  echo "No Vue app found in /app"
  exit 1
fi

need_install=0

if [ ! -d node_modules/vue ]; then
  need_install=1
fi

if [ ! -d node_modules/vue-router ]; then
  need_install=1
fi

if [ -f package-lock.json ] && [ -f node_modules/.package-lock.json ]; then
  if ! cmp -s package-lock.json node_modules/.package-lock.json 2>/dev/null; then
    need_install=1
  fi
elif [ -f package-lock.json ] && [ ! -f node_modules/.package-lock.json ]; then
  need_install=1
fi

if [ "$need_install" = "1" ]; then
  echo "Installing / syncing npm dependencies..."
  npm install
  if [ -f package-lock.json ]; then
    cp package-lock.json node_modules/.package-lock.json
  fi
fi

rm -rf node_modules/.vite

exec "$@"
