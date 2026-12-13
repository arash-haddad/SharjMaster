#!/bin/sh

if [ "$APP_ENV" = "local" ]; then
    php -d variables_order=EGPCS \
        artisan octane:start \
        --server=roadrunner \
        --host=0.0.0.0 \
        --rpc-port=6001 \
        --port=8000 \
        --watch
else
    php -d variables_order=EGPCS \
        artisan octane:start \
        --server=roadrunner \
        --host=0.0.0.0 \
        --rpc-port=6001 \
        --port=8000 \
        --no-interaction --quiet
fi
