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
 * - Implemented database snapshots, backup retention and login log cleanup.
 */

if (PHP_SAPI!=='cli') exit;
require __DIR__.'/app.php';
$folder=vault().'/backups';
if (!is_dir($folder)) mkdir($folder,0700);
$target=$folder.'/store-'.gmdate('Y-m-d').'.sqlite.gz';
if (!is_file($target)) {
    $tmp=$folder.'/'.bin2hex(random_bytes(10));
    try {
        $db->exec('VACUUM INTO '.$db->quote($tmp));
        $compressed=gzencode(file_get_contents($tmp),6);
        if (!$compressed || file_put_contents($tmp.'.gz',$compressed)!==strlen($compressed)) throw new RuntimeException('Backup failed');
        rename($tmp.'.gz',$target);
        $copies=glob($folder.'/store-*.sqlite.gz');
        rsort($copies);
        foreach(array_slice($copies,14) as $old) unlink($old);
    } finally {
        @unlink($tmp);
        @unlink($tmp.'.gz');
    }
}
query('DELETE FROM credentials_log WHERE stamp<?',[time()-86400]);
