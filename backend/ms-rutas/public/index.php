<?php

declare(strict_types=1);

use App\Config\Database;
use App\Helpers\ErrorHandler;
use App\Middleware\CorsMiddleware;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

date_default_timezone_set('America/Bogota');

Database::boot(dirname(__DIR__));

$app = AppFactory::create();

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

$errorMiddleware = $app->addErrorMiddleware(true, false, false);
$errorMiddleware->setDefaultErrorHandler(new ErrorHandler($app));

// CORS va al final para quedar como capa más externa (también cubre errores y OPTIONS)
$app->add(new CorsMiddleware());

(require __DIR__ . '/../app/Routes/api.php')($app);

$app->run();
