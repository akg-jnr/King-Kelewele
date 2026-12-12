#!/bin/sh
# Run in the private shop directory. Keep logs and databases private.
# 100% AI 
set -eu
umask 077
cd "$HOME/king-shop"
for php in /usr/local/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php84/usr/bin/php /opt/alt/php82/usr/bin/php; do
    if [ -x "$php" ] && "$php" -q -r 'exit(PHP_SAPI==="cli" && PHP_VERSION_ID>=80200 && extension_loaded("pdo_sqlite") && function_exists("putenv") ? 0 : 1);'; then
        break
    fi
done
"$php" -q -r 'echo PHP_VERSION," SQLite ",(new PDO("sqlite::memory:"))->query("select sqlite_version()")->fetchColumn()," mail=", (int)function_exists("mail")," curl=",(int)extension_loaded("curl")," GD=",(int)extension_loaded("gd"),PHP_EOL;'
if [ ! -f data/.initialized ]; then
    "$php" -q setup.php
    "$php" -q tools/operations.php health
    touch data/.initialized
fi
"$php" -q tools/operations.php work
"$php" -q tools/operations.php health
