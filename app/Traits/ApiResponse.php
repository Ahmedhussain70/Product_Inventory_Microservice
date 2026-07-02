<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * ApiResponse — centralises all JSON response formatting for the API.
 *
 * Every endpoint must return a consistent envelope:
 *
 * Success:
 * {
 *   "success": true,
 *   "message": "...",
 *   "data": {...},
 *   "meta": {...}
 * }
 *
 * Error:
 * {
 *   "success": false,
 *   "message": "...",
 *   "errors": {...}
 * }
 */
trait ApiResponse
{
    /**
     * Return a successful JSON response.
     *
     * @param  mixed                $data
     * @param  array<string, mixed> $meta
     */
    protected function successResponse(
        mixed $data = null,
        string $message = 'Success',
        int $statusCode = 200,
        array $meta = [],
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null) {
            $payload['data'] = $data instanceof JsonResource
                ? $data->resolve()
                : $data;
        }

        if (! empty($meta)) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $statusCode);
    }

    /**
     * Return a paginated JSON response with standardised meta block.
     *
     * @param  ResourceCollection|LengthAwarePaginator<mixed> $data
     */
    protected function paginatedResponse(
        ResourceCollection $data,
        string $message = 'Success',
    ): JsonResponse {
        $paginator = $data->resource;

        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data->resolve(),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
                'path'         => $paginator->path(),
                'links'        => [
                    'first' => $paginator->url(1),
                    'last'  => $paginator->url($paginator->lastPage()),
                    'prev'  => $paginator->previousPageUrl(),
                    'next'  => $paginator->nextPageUrl(),
                ],
            ],
        ]);
    }

    /**
     * Return a created (201) response.
     *
     * @param  mixed $data
     */
    protected function createdResponse(
        mixed $data = null,
        string $message = 'Resource created successfully',
    ): JsonResponse {
        return $this->successResponse($data, $message, 201);
    }

    /**
     * Return a no-content (204) response.
     */
    protected function noContentResponse(): JsonResponse
    {
        return response()->json(null, 204);
    }

    /**
     * Return an error JSON response.
     *
     * @param  array<string, mixed>|null $errors
     */
    protected function errorResponse(
        string $message,
        int $statusCode = 400,
        ?array $errors = null,
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $statusCode);
    }

    /**
     * Return a not-found (404) response.
     */
    protected function notFoundResponse(string $message = 'Resource not found'): JsonResponse
    {
        return $this->errorResponse($message, 404);
    }

    /**
     * Return a validation failure (422) response.
     *
     * @param  array<string, mixed> $errors
     */
    protected function validationErrorResponse(
        array $errors,
        string $message = 'Validation failed',
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
        ], 422);
    }
}
