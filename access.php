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
 * - I requested protected staff access.
 * - No independent coding claimed for this file.
 * - Implemented server commands to disable accounts and reset linked devices.
 */

if (PHP_SAPI!=='cli') exit;
require __DIR__.'/app.php';
$a=accountBy('email',strtolower(trim($argv[2]??'')));
if (!$a || !in_array($argv[1],['disable','enable','reset-factor'],true)) exit("Usage: php access.php disable|enable|reset-factor registered-email\n");
atomic(function() use($argv,$a){
    query('INSERT OR IGNORE INTO protection(uid) VALUES(?)',[$a['id']]);
    if ($argv[1]==='reset-factor') {
        query('UPDATE protection SET secret=NULL,last_step=-1,revision=revision+1 WHERE uid=?',[$a['id']]);
    } else {
        query('UPDATE protection SET disabled=?,revision=revision+1 WHERE uid=?',[(int)($argv[1]==='disable'),$a['id']]);
    }
    audit('Server maintenance',$argv[1].' / account '.$a['id'],0);
});
