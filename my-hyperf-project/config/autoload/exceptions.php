<?php

declare(strict_types=1);

/**
 * This file is part of Hyperf.
 *
 * @link     https://www.hyperf.io
 * @document https://hyperf.wiki
 * @contact  group@hyperf.io
 * @license  https://github.com/hyperf/hyperf/blob/master/LICENSE
 */

use App\Exception\Handler\QueryExceptionHandler;
use App\Exception\Handler\RateLimitExceptionHandler;
use App\Exception\Handler\ValidationExceptionHandler;

return [
    'handler' => [
        'http' => [
            Hyperf\HttpServer\Exception\Handler\HttpExceptionHandler::class,
            ValidationExceptionHandler::class,
            QueryExceptionHandler::class,
            App\Exception\Handler\AppExceptionHandler::class,
            RateLimitExceptionHandler::class,
        ],
    ],
];
