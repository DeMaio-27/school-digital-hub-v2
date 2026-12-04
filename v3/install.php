<?php
declare(strict_types=1);
/**
 * Run ONLY from terminal: php install.php
 * Creates schema and demo accounts. Never expose this installer on a web server.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$configFile = __DIR__ . '/config.local.php';
$configPath = is_file($configFile) ? $configFile : __DIR__ . '/config.php';
$config = require $configPath;
try {
 $pdo = new PDO("mysql:host={$config['db_host']};charset=utf8mb4", $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $db = preg_replace('/[^a-zA-Z0-9_]/','',$config['db_name']);
 $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
 $pdo->exec("USE `$db`");
 $sql = file_get_contents(__DIR__.'/schema.sql');
 foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) $pdo->exec($statement);
 $users = [
  ['admin@school.local','ChangeMe_Admin_2026!','Admin','Sistema','admin',null],
  ['teacher@school.local','ChangeMe_Teacher_2026!','Anna','Verdi','teacher',null],
  ['student@school.local','ChangeMe_Student_2026!','Luca','Rossi','student','3A'],
 ];
 $stmt=$pdo->prepare('INSERT INTO users(email,password_hash,first_name,last_name,role,class_name) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE email=email');
 foreach($users as $u) $stmt->execute([$u[0],password_hash($u[1],PASSWORD_DEFAULT),$u[2],$u[3],$u[4],$u[5]]);
 $subjects=['Matematica','Italiano','Inglese','Informatica','Storia'];
 $s=$pdo->prepare('INSERT IGNORE INTO subjects(name) VALUES(?)'); foreach($subjects as $name)$s->execute([$name]);
 echo "Installazione completata.\n";
 echo "Admin: admin@school.local / ChangeMe_Admin_2026!\nTeacher: teacher@school.local / ChangeMe_Teacher_2026!\nStudent: student@school.local / ChangeMe_Student_2026!\n";
 echo "Cambia subito tutte le password demo dopo il primo accesso.\n";
} catch(Throwable $e) { fwrite(STDERR,"Installazione fallita: ".$e->getMessage()."\n"); exit(1); }