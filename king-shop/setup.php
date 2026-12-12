<?php
// AI use: 10% AI-assisted, 90% independently coded.

if(PHP_SAPI!=='cli')exit;
require __DIR__.'/app/config.php';
if(!is_dir(__DIR__."/data"))mkdir(__DIR__."/data",0700);
$s=new Store;
if(!$s->one("SELECT 1 FROM sqlite_master WHERE name='users'")){
 $s->db->exec(file_get_contents(__DIR__.'/schema.sql'));
 if(mode()==='live')$s->db->exec('DELETE FROM deals;UPDATE branches SET active=0;UPDATE menu SET active=0');
}
$s->db->exec(file_get_contents(__DIR__.'/migrations/001-shop.sql'));
$s->db->exec('BEGIN IMMEDIATE');
try {
 $s->db->exec('CREATE TABLE IF NOT EXISTS shop_migrations(name TEXT PRIMARY KEY)');
 if (!$s->one('SELECT 1 FROM shop_migrations WHERE name=?','002-counter')) {
  $s->db->exec(file_get_contents(__DIR__.'/migrations/002-counter.sql'));
  $s->db->exec("UPDATE branches SET opens='18:00',closes='01:00'");
  $s->db->exec('DELETE FROM weekly_hours');
  $s->run('INSERT INTO shop_migrations VALUES(?)','002-counter');
 }
 $s->db->exec(file_get_contents(__DIR__.'/migrations/003-preferences.sql'));
 $s->db->exec(file_get_contents(__DIR__.'/migrations/004-staff.sql'));
 $s->db->exec(file_get_contents(__DIR__.'/migrations/005-email.sql'));
 $s->db->exec(file_get_contents(__DIR__.'/migrations/006-sign-in.sql'));
 $s->db->exec('COMMIT');
} catch (Throwable $e) { $s->db->exec('ROLLBACK'); throw $e; }
if(isset($argv[1])){
 $email=strtolower(trim($argv[2]??''));
 if(!in_array($argv[1],['owner','staff'],true)||!filter_var($email,FILTER_VALIDATE_EMAIL))exit("Use setup.php owner|staff email\n");
 echo "New password, visible on this terminal (at least 12 characters; up to 72 plain letters, numbers or signs): ";
 $pw=rtrim(fgets(STDIN),"\r\n");
 try { newPassword($pw,$pw); } catch (DomainException $e) { exit($e->getMessage()."\n"); }
 $s->run('INSERT INTO users(email,hash,role) VALUES(?,?,?)',$email,password_hash($pw,PASSWORD_DEFAULT),$argv[1]);
}
echo mode()." database ready\n";
