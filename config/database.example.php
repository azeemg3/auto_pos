<?php
/**
 * Database config template.
 *
 * Copy this file to one of:
 *   config/database.local.php       (your local machine / XAMPP)
 *   config/database.production.php  (the live server)
 * and fill in the credentials. Both of those files are git-ignored, so
 * pushing / pulling code never overwrites the credentials on either side.
 *
 * If database.local.php exists it is used; otherwise database.production.php.
 */
return [
    'host'     => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'auto_pos',
    'charset'  => 'utf8',
];
