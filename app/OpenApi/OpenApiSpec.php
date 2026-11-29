<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'BrainBox API',
    version: '1.0.0',
    description: 'API documentation for BrainBox Smart Quiz & Assessment System.'
)]

#[OA\Server(
    url: 'http://127.0.0.1:8000',
    description: 'Local Development Server'
)]

#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum Token'
)]

class OpenApiSpec
{
    #[OA\Get(
        path: '/api/auth/me',
        operationId: 'getAuthenticatedUser',
        summary: 'Get authenticated user profile',
        tags: ['Authentication'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Authenticated user profile'
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            )
        ]
    )]
    public function authenticatedUser(): void
    {
    }
}