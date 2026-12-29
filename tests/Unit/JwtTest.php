<?php

namespace Tests\Unit;

use App\Services\Jwt;
use Tests\TestCase;

class JwtTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    public function test_a_signed_token_round_trips(): void
    {
        $jwt = new Jwt;
        $claims = $jwt->decode($jwt->encode(['sub' => 7], 60));

        $this->assertSame(7, $claims['sub']);
    }

    public function test_tampered_or_expired_tokens_are_refused(): void
    {
        $jwt = new Jwt;
        $token = $jwt->encode(['sub' => 7], 60);
        [$h, $b, $s] = explode('.', $token);
        $forged = $h.'.'.rtrim(strtr(base64_encode(json_encode(['sub' => 1, 'exp' => time() + 99])), '+/', '-_'), '=').'.'.$s;

        $this->assertNull($jwt->decode($forged));
        $this->assertNull($jwt->decode($jwt->encode(['sub' => 7], -10)));
        $this->assertNull($jwt->decode('pas.un.jeton'));
    }
}
