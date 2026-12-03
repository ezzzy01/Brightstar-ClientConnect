<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_json_and_error_pages_carry_the_security_headers(): void
    {
        $expected = [
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];
        $user = User::factory()->create();

        $responses = [
            'sign-in page' => $this->get('/login'),
            'page' => $this->actingAs($user)->get('/dashboard'),
            'JSON' => $this->actingAs($user)->getJson('/dashboard/charts'),
            '404 page' => $this->get('/no-such-page'),
        ];

        foreach ($responses as $what => $response) {
            foreach ($expected as $header => $value) {
                $this->assertSame($value, $response->headers->get($header), "$header missing on the $what");
            }
        }
    }
}
