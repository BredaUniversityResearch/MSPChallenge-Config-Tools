#!/usr/bin/env bash
# parallel, one process per test method; --filter, --group and --stop-on-failure work too
export XDEBUG_MODE=off

# The tests work on original configs that are downloaded once and cached. Fetch them here, in a single process,
# so the parallel processes below do not all download (and write the cache) at the same time.
revision=$(grep -o "REVISION = '[0-9a-f]*'" tests/ConfigFixtures.php | grep -o "[0-9a-f]\{7,\}" | cut -c1-7)
if [ -z "$MSP_CONFIG_FIXTURES_DIR" ] && [ -n "$revision" ] && [ ! -f "var/test-fixtures/msp-configs-$revision.zip" ]; then
    echo "Downloading the original configs (revision $revision)..."
    php vendor/bin/phpunit --no-progress --filter testTheFixturesAreTheSixOriginalConfigs || exit $?
fi

exec php vendor/bin/paratest --functional "$@"
