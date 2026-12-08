<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Standardized JSON API Response utility.
 * Mirrors Abu Bakar Medical Store's backEnd/utils/apiResponse.js specification.
 */
class ApiResponse
{
    /**
     * Return a standardized JSON success response.
     */
    public static function success(
        string $message = 'Operation successful',
        mixed $data = [],
        int $statusCode = 200,
        ?array $meta = null,
        ?array $pagination = null,
        ?int $count = null
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data !== null ? $data : (object) [],
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        if ($pagination !== null) {
            $payload['pagination'] = $pagination;
        }

        if ($count !== null) {
            $payload['count'] = $count;
        }

        return response()->json($payload, $statusCode);
    }

    /**
     * Return a standardized 201 Created JSON response.
     */
    public static function created(
        string $message = 'Resource created successfully',
        mixed $data = []
    ): JsonResponse {
        return self::success($message, $data, 201);
    }

    /**
     * Return a standardized JSON error response.
     */
    public static function error(
        string $message = 'Operation failed',
        mixed $errors = [],
        int $statusCode = 500
    ): JsonResponse {
        if (is_array($errors)) {
            $formattedErrors = array_is_list($errors) ? $errors : [$errors];
        } elseif (is_string($errors) && $errors !== '') {
            $formattedErrors = [$errors];
        } elseif (is_object($errors)) {
            $formattedErrors = [$errors];
        } else {
            $formattedErrors = [];
        }

        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $formattedErrors,
        ], $statusCode);
    }
}
