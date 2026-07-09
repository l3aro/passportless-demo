#!/bin/sh
set -e

cd /app

if [ ! -f package.json ]; then
  echo "No Vue app found in /app"
  exit 1
fi

if [ ! -d node_modules/vue ]; then
  echo "Installing npm dependencies..."
  npm install
fi

exec "$@"
