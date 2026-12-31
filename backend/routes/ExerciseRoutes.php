<?php

use OpenApi\Attributes as OA;

Flight::route('GET /exercises', function (): void {
    $exerciseService = new ExerciseService();
    if (array_key_exists('muscle_group', $_GET)) {
        $muscleGroup = is_string($_GET['muscle_group']) ? $_GET['muscle_group'] : '';
        Flight::json($exerciseService->getByMuscleGroup($muscleGroup), 200);
        return;
    }

    Flight::json($exerciseService->getAll(), 200);
})->addMiddleware(function (): void {
    AuthMiddleware::requireAuth();
});

Flight::route('GET /exercises/@id', function (string $id): void {
    $exerciseService = new ExerciseService();
    Flight::json($exerciseService->getById((int) $id), 200);
})->addMiddleware(function (): void {
    AuthMiddleware::requireAuth();
});

Flight::route('POST /exercises', function (): void {
    $exerciseService = new ExerciseService();
    Flight::json($exerciseService->create(getJsonBody()), 201);
})->addMiddleware(function (): void {
    RoleMiddleware::requireRole(['admin']);
});

Flight::route('PUT /exercises/@id', function (string $id): void {
    $exerciseService = new ExerciseService();
    Flight::json($exerciseService->update((int) $id, getJsonBody()), 200);
})->addMiddleware(function (): void {
    RoleMiddleware::requireRole(['admin']);
});

Flight::route('PATCH /exercises/@id', function (string $id): void {
    $exerciseService = new ExerciseService();
    Flight::json($exerciseService->update((int) $id, getJsonBody()), 200);
})->addMiddleware(function (): void {
    RoleMiddleware::requireRole(['admin']);
});

Flight::route('DELETE /exercises/@id', function (string $id): void {
    $exerciseService = new ExerciseService();
    $exerciseService->delete((int) $id);
    Flight::json(['message' => 'Exercise deleted successfully.'], 200);
})->addMiddleware(function (): void {
    RoleMiddleware::requireRole(['admin']);
});

final class ExerciseRouteDocumentation
{
    #[OA\Get(
        path: '/exercises',
        operationId: 'listExercises',
        summary: 'List exercises, optionally filtered by muscle group.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'muscle_group',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Exercises retrieved.',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/Exercise')
                )
            ),
            new OA\Response(
                response: 400,
                description: 'The muscle_group parameter must not be empty.',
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
    public function listExercises(): void
    {
    }

    #[OA\Get(
        path: '/exercises/{id}',
        operationId: 'getExerciseById',
        summary: 'Get an exercise by ID.',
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
                description: 'Exercise retrieved.',
                content: new OA\JsonContent(ref: '#/components/schemas/Exercise')
            ),
            new OA\Response(
                response: 404,
                description: 'Exercise not found.',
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
    public function getExerciseById(): void
    {
    }

    #[OA\Post(
        path: '/exercises',
        operationId: 'createExercise',
        summary: 'Create an exercise.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ExerciseInput')
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Exercise created.',
                content: new OA\JsonContent(ref: '#/components/schemas/Exercise')
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid exercise data.',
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
    public function createExercise(): void
    {
    }

    #[OA\Put(
        path: '/exercises/{id}',
        operationId: 'replaceExercise',
        summary: 'Update an exercise.',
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
            content: new OA\JsonContent(ref: '#/components/schemas/ExerciseInput')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Exercise updated.',
                content: new OA\JsonContent(ref: '#/components/schemas/Exercise')
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid exercise data.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(
                response: 404,
                description: 'Exercise not found.',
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
    public function replaceExercise(): void
    {
    }

    #[OA\Patch(
        path: '/exercises/{id}',
        operationId: 'updateExercise',
        summary: 'Partially update an exercise.',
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
            content: new OA\JsonContent(ref: '#/components/schemas/ExerciseInput')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Exercise updated.',
                content: new OA\JsonContent(ref: '#/components/schemas/Exercise')
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid exercise data.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(
                response: 404,
                description: 'Exercise not found.',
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
    public function updateExercise(): void
    {
    }

    #[OA\Delete(
        path: '/exercises/{id}',
        operationId: 'deleteExercise',
        summary: 'Delete an exercise.',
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
                description: 'Exercise deleted.',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                    ],
                    required: ['message']
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Exercise is referenced by workout logs or goals.',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(
                response: 404,
                description: 'Exercise not found.',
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
    public function deleteExercise(): void
    {
    }
}
