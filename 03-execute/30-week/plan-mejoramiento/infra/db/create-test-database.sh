#!/bin/sh
# Creates a second EMPTY database for the automated tests (archive_test).
# It creates no tables: the schema comes from the API migrations (ADR-001).
set -e
psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "CREATE DATABASE ${POSTGRES_DB}_test OWNER $POSTGRES_USER;"
