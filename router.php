<?php

// Router for PHP's built-in server, the Dockerfile starts the app with it.
// I don't use `php artisan serve` there because it starts the server as a child process
// and only passes on a whitelist of env variables (DB_URL isn't on it), so the app
// would read the .env inside the image instead of the real database settings.
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if ($uri !== '/' && file_exists(__DIR__.'/public'.$uri)) {
    return false; // real files in public/ are served directly
}

require_once __DIR__.'/public/index.php';
