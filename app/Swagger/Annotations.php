<?php

namespace App\Swagger;

use OpenApi\Attributes as OA;

#[OA\Info(version: '1.0.0', title: 'API RH Sonatel', description: 'API de gestion des ressources humaines avec IA - Sonatel')]
#[OA\Server(url: '/api', description: 'API Server')]
#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer', bearerFormat: 'JWT')]
class Annotations
{
}
