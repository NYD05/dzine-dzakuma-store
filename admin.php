<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/app.php';
$email = strtolower(trim($argv[1]??''));
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) exit("Supply a registered email.\n");
echo query('UPDATE users SET admin=1 WHERE email=?',[$email])->rowCount() ? "Staff access granted.\n" : "Register first.\n";
