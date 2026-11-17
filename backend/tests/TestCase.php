<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /**
     * Assert bahwa response mengandung validation error untuk field tertentu.
     *
     * Sesuai konvensi AB-10: format error → {"error": {"code": "VALIDATION_ERROR", "fields": {...}}}
     * Menggantikan assertJsonValidationErrors() bawaan Laravel yang expect format lama.
     *
     * @param  string|array  $fields  Nama field atau array nama field
     */
    protected function assertValidationError(TestResponse $response, string|array $fields): void
    {
        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $errorFields = $response->json('error.fields') ?? [];

        foreach ((array) $fields as $field) {
            $this->assertArrayHasKey(
                $field,
                $errorFields,
                "Expected validation error for field '{$field}' di error.fields. Fields yang ada: ".implode(', ', array_keys($errorFields))
            );
        }
    }
}
