<?php

declare(strict_types=1);

use App\Core\Request;
use App\Core\Router;

$routes = require dirname(__DIR__) . '/app/bootstrap.php';

(new Router($routes))->dispatch(new Request());
