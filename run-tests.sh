#!/usr/bin/env bash
# parallel, one process per test method; --filter, --group and --stop-on-failure work too
XDEBUG_MODE=off exec php vendor/bin/paratest --functional "$@"


