<?php
/** AI did abouut 12% of this file because of the debugging.
 * Prepare a separate shop database for live or test mode from the demo shop.
 * This script is intended to be run from the command line only.
 * It will fail if checkout is not paused in the existing demo shop.
 * The new database will contain only owner and staff accounts, menu and branches.
 * It will not contain any customer accounts, orders or reviews.
 * The new database will be created in data/king2-live.sqlite or data/king2-test.sqlite.
 * If the target database already exists, it will not be overwritten.
 */
if (PHP_SAPI !== 'cli') exit(1);
require_once __DIR__.'/../app/config.php';

function prepareLiveShop(): array {
    return prepareShop('live');
}


function prepareShop(string $destination): array {
    if (!in_array($destination, ['test','live'], true)) throw new InvalidArgumentException('Unknown shop mode.');
    $root = dirname(__DIR__);
    $dir = $root.'/data';
    $source = $dir.'/king2-demo.sqlite';
    $target = $dir.'/king2-'.$destination.'.sqlite';
    if (mode() !== 'demo' || !checkoutPaused() || !is_file($source)) {
        throw new RuntimeException('Pause checkout in the existing demo shop before preparing a separate shop.');
    }
    umask(0077);
    $lock = fopen($dir.'/prepare-'.$destination.'.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new RuntimeException('Preparation already running.');
    if (file_exists($target)) throw new RuntimeException('Existing destination database left untouched.');

    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
    $db->exec(file_get_contents($root.'/schema.sql'));
    foreach (glob($root.'/migrations/*.sql') as $migration) {
        $db->exec(file_get_contents($migration));
    }
    $db->exec("CREATE TABLE shop_migrations(name TEXT PRIMARY KEY);
        INSERT INTO shop_migrations VALUES('002-counter');
        DELETE FROM deals; DELETE FROM menu; DELETE FROM branches;");
    $db->exec('ATTACH DATABASE '.$db->quote($source).' AS preview');
    $db->beginTransaction();
    $db->exec("INSERT INTO main.users(id,email,hash,role)
        SELECT id,email,hash,role FROM preview.users WHERE role IN ('owner','staff')");
    foreach (['staff_access','verified_users','sign_in_codes'] as $table) {
        $db->exec("INSERT INTO main.$table SELECT p.* FROM preview.$table p JOIN main.users u ON u.id=p.user_id");
    }
    foreach (['menu','branches','weekly_hours','branch_menu'] as $table) {
        $db->exec("INSERT INTO main.$table SELECT * FROM preview.$table");
    }
    $db->commit();
    $db->exec('DETACH DATABASE preview');
    $counts = [];
    foreach (['users','branches','menu','weekly_hours','orders','reviews'] as $table) {
        $counts[$table] = (int)$db->query("SELECT count(*) FROM $table")->fetchColumn();
    }
    if (!$db->query("SELECT 1 FROM users u LEFT JOIN staff_access a ON a.user_id=u.id
            WHERE u.role='owner' AND COALESCE(a.enabled,1)=1 AND u.hash<>'pending'")->fetchColumn()
        || !$db->query('SELECT 1 FROM branches WHERE active=1')->fetchColumn()
        || !$db->query('SELECT 1 FROM menu WHERE active=1')->fetchColumn()
        || $counts['orders'] || $counts['reviews']
        || $db->query("SELECT 1 FROM users WHERE role='customer'")->fetchColumn()
        || $db->query('PRAGMA foreign_key_check')->fetch()
        || $db->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
        throw new RuntimeException('Shop data checks failed. Review accounts, menu and branches.');
    }
    $tmp = $dir.'/prepare-'.bin2hex(random_bytes(12)).'.sqlite';
    try {
        $db->exec('VACUUM INTO '.$db->quote($tmp));
        $copy = new PDO('sqlite:'.$tmp);
        if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
            throw new RuntimeException('Shop database verification failed.');
        }
        $copy = null;
        if (file_exists($target) || !rename($tmp, $target)) throw new RuntimeException('Cannot install the new database.');
    } finally {
        if (is_file($tmp)) unlink($tmp);
    }
    return $counts;
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    echo json_encode(prepareShop($argv[1] ?? 'live'), JSON_THROW_ON_ERROR).PHP_EOL;
}
