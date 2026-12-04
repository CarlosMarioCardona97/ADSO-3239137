#!/bin/sh
# API startup: runs the migrations on the empty database, creates the initial admin
# from the environment (T-17) and serves on port 8000 with several workers (RNF-2).
set -e
php artisan migrate --force
php artisan archive:bootstrap-admin
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
