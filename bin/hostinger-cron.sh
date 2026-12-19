#!/bin/sh
set -eu

cd "$(dirname "$0")/.."
flock -n storage/framework/biuble-expire.lock /usr/bin/php artisan biuble:expire --no-interaction

flock -n storage/framework/biuble-reconcile.lock /usr/bin/php artisan biuble:reconcile --no-interaction

flock -n storage/framework/biuble-notifications.lock /usr/bin/php artisan biuble:notifications --no-interaction
