<?php
/**
 * Example configuration.
 *
 * Copy this file to config.php in the same folder and fill in your own
 * MySQL details. config.php is listed in .gitignore so real passwords
 * never end up on GitHub.
 */

declare(strict_types=1);

// --- Database (data tier) ---------------------------------------------
const DB_HOST    = 'localhost';
const DB_NAME    = 'your_database_name';
const DB_USER    = 'your_database_user';
const DB_PASS    = 'your_database_password';
const DB_CHARSET = 'utf8mb4';

// --- App ----------------------------------------------------------------
const APP_NAME = 'Calm Space';

// true while developing: shows real error messages.
// Keep false on a live server so visitors only see friendly messages.
const APP_DEBUG = false;
