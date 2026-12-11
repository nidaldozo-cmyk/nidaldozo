<?php

use OpenApi\Attributes as OA;

require_once __DIR__ . '/../middleware/AuthMiddleware.php';

Flight::route('POST /auth/register', function (): void {
    $authService = new AuthService();
    Flight::json($authService->register(getJsonBody()), 201);
});

Flight::route('POST /auth/login', function (): void {
    $authService = new AuthService();
    Flight::json($authService->login(getJsonBody()), 200);
});

Flight::route('GET /auth/me', function (): void {
    Flight::json(Flight::get('user'), 200);
})->addMiddleware(function (): void {
    AuthMiddleware::requireAuth();
});

final class AuthRouteDocumentation
{
    #[OA\Post(
        path: '/auth/register',
        operationId: 'register',
        summary: 'Register a new user.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password'],
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'email', type: 'string', format: 'email'),
                    new OA\Property(property: 'password', type: 'string', minLength: 6),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'User registered.', content: new OA\JsonContent(ref: '#/components/schemas/User')),
            new OA\Response(response: 400, description: 'Invalid registration data.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 409, description: 'Email already registered.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function register(): void
    {
    }

    #[OA\Post(
        path: '/auth/login',
        operationId: 'login',
        summary: 'Authenticate a user.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email'),
                    new OA\Property(property: 'password', type: 'string'),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Login successful.', content: new OA\JsonContent(
                required: ['token', 'user'],
                properties: [
                    new OA\Property(property: 'token', type: 'string'),
                    new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                ],
                type: 'object'
            )),
            new OA\Response(response: 401, description: 'Invalid credentials.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function login(): void
    {
    }

    #[OA\Get(
        path: '/auth/me',
        operationId: 'getAuthenticatedUser',
        summary: 'Get the authenticated user.',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Authenticated user retrieved.', content: new OA\JsonContent(ref: '#/components/schemas/User')),
            new OA\Response(response: 401, description: 'Unauthorized.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function getAuthenticatedUser(): void
    {
    }
}
