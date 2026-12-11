<?php

use OpenApi\Attributes as OA;

Flight::route('GET /users', function (): void {
    $userService = new UserService();
    Flight::json($userService->getAll(), 200);
})->addMiddleware(function (): void {
    RoleMiddleware::requireRole(['admin']);
});

Flight::route('GET /users/@id', function (string $id): void {
    $user = Flight::get('user');
    if (($user['role'] ?? null) !== 'admin' && (int) ($user['sub'] ?? 0) !== (int) $id) {
        throw new Exception('Forbidden.', 403);
    }
    $userService = new UserService();
    Flight::json($userService->getById((int) $id), 200);
})->addMiddleware(function (): void {
    AuthMiddleware::requireAuth();
});

Flight::route('POST /users', function (): void {
    $userService = new UserService();
    Flight::json($userService->create(getJsonBody()), 201);
})->addMiddleware(function (): void {
    RoleMiddleware::requireRole(['admin']);
});

Flight::route('PUT /users/@id', function (string $id): void {
    $user = Flight::get('user');
    if (($user['role'] ?? null) !== 'admin' && (int) ($user['sub'] ?? 0) !== (int) $id) {
        throw new Exception('Forbidden.', 403);
    }
    $userService = new UserService();
    Flight::json($userService->update((int) $id, getJsonBody()), 200);
})->addMiddleware(function (): void {
    AuthMiddleware::requireAuth();
});

Flight::route('PATCH /users/@id', function (string $id): void {
    $user = Flight::get('user');
    if (($user['role'] ?? null) !== 'admin' && (int) ($user['sub'] ?? 0) !== (int) $id) {
        throw new Exception('Forbidden.', 403);
    }
    $userService = new UserService();
    Flight::json($userService->update((int) $id, getJsonBody()), 200);
})->addMiddleware(function (): void {
    AuthMiddleware::requireAuth();
});

Flight::route('DELETE /users/@id', function (string $id): void {
    $userService = new UserService();
    $userService->delete((int) $id);
    Flight::json(['message' => 'User deleted successfully.'], 200);
})->addMiddleware(function (): void {
    RoleMiddleware::requireRole(['admin']);
});

final class UserRouteDocumentation
{
    #[OA\Get(
        path: '/users',
        operationId: 'listUsers',
        summary: 'List users.',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Users retrieved.',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/User')
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Forbidden.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
        ]
    )]
    public function listUsers(): void
    {
    }

    #[OA\Get(
        path: '/users/{id}',
        operationId: 'getUserById',
        summary: 'Get a user by ID.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User retrieved.',
                content: new OA\JsonContent(ref: '#/components/schemas/User')
            ),
            new OA\Response(
                response: 404,
                description: 'User not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(response: 401, description: 'Unauthorized.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Forbidden.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
        ]
    )]
    public function getUserById(): void
    {
    }

    #[OA\Post(
        path: '/users',
        operationId: 'createUser',
        summary: 'Create a user.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UserInput')
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'User created.',
                content: new OA\JsonContent(ref: '#/components/schemas/User')
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid user data.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(response: 401, description: 'Unauthorized.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Forbidden.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
        ]
    )]
    public function createUser(): void
    {
    }

    #[OA\Put(
        path: '/users/{id}',
        operationId: 'replaceUser',
        summary: 'Update a user.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UserInput')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'User updated.',
                content: new OA\JsonContent(ref: '#/components/schemas/User')
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid user data.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(
                response: 404,
                description: 'User not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(response: 401, description: 'Unauthorized.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Forbidden.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
        ]
    )]
    public function replaceUser(): void
    {
    }

    #[OA\Patch(
        path: '/users/{id}',
        operationId: 'updateUser',
        summary: 'Partially update a user.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UserInput')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'User updated.',
                content: new OA\JsonContent(ref: '#/components/schemas/User')
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid user data.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(
                response: 404,
                description: 'User not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(response: 401, description: 'Unauthorized.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Forbidden.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
        ]
    )]
    public function updateUser(): void
    {
    }

    #[OA\Delete(
        path: '/users/{id}',
        operationId: 'deleteUser',
        summary: 'Delete a user.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User deleted.',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                    ],
                    required: ['message']
                )
            ),
            new OA\Response(
                response: 404,
                description: 'User not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(response: 401, description: 'Unauthorized.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Forbidden.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
        ]
    )]
    public function deleteUser(): void
    {
    }
}
