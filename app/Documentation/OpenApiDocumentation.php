<?php

namespace App\Documentation;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'PropFlow API criado por William Mateus',
    version: '1.0.0',
    description: 'REST API Teste Técnico - Desenvolvedor FullStack - CodeIgniter 4.'
)]
#[OA\Server(
    url: 'http://localhost:8080',
    description: 'Docker Development Server'
)]
final class OpenApiDocumentation
{
}