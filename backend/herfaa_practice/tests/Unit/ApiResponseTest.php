<?php

namespace Tests\Unit;

use App\Http\Concerns\ApiResponse;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    use ApiResponse;

    public function test_success_envelope_shape(): void
    {
        $res = $this->success(['id' => 1], 'ok', 201);
        $this->assertSame(201, $res->getStatusCode());
        $payload = $res->getData(true);
        $this->assertSame(['id' => 1], $payload['data']);
        $this->assertSame('ok', $payload['message']);
        $this->assertNull($payload['errors']);
    }

    public function test_error_envelope_shape(): void
    {
        $res = $this->error('bad', 422, ['email' => ['taken']]);
        $this->assertSame(422, $res->getStatusCode());
        $payload = $res->getData(true);
        $this->assertNull($payload['data']);
        $this->assertSame('bad', $payload['message']);
        $this->assertSame(['email' => ['taken']], $payload['errors']);
    }
}
