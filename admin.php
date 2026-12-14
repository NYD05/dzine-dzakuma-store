<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - 
 *
 * Student input (requirements and testing, separate from coding):
 * - I specified the staff account and the permissions needed to manage the store.
 * -Created the command-line tool for granting Studio access.
 */

if (PHP_SAPI!=='cli') exit;
require __DIR__.'/app.php';
$email = strtolower(trim($argv[1]??''));
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) exit("Supply a registered email.\n");
echo query('UPDATE users SET admin=1 WHERE email=?',[$email])->rowCount() ? "Staff access granted.\n" : "Register first.\n";
