<?php

require __DIR__ . '/../vendor/autoload.php';

use OpenApi\Generator;

$openapi = Generator::scan([
    __DIR__ . '/../app/Documentation',
    __DIR__ . '/../app/Controllers',
]);

file_put_contents(
    __DIR__ . '/../public/docs/openapi.json',
    $openapi->toJson()
);

echo "OpenAPI generated successfully.\n";