<?php
declare(strict_types=1);

use App\Controllers\JobController;
use App\Core\Database;
use App\Models\Job;

require dirname(__DIR__) . '/src/autoload.php';

if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false; // let the built-in server send static files such as js/app.js
}

$body = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$controller = new JobController(new Job(Database::connect(Database::configFromEnvironment())));
$routes = require dirname(__DIR__) . '/src/routes.php';
$routes($controller, $_GET, $body)->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'])->send();
