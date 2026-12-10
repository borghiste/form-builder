<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_responses_include_a_restrictive_content_security_policy(): void
    {
        $response = $this->get('/up');

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("script-src 'self'", $policy);
        $this->assertStringContainsString("connect-src 'self'", $policy);
        $this->assertStringContainsString("font-src 'self' data:", $policy);
        $this->assertStringContainsString("object-src 'none'", $policy);
    }

    public function test_secure_responses_include_hsts(): void
    {
        $response = $this->withServerVariables(['HTTPS' => 'on'])->get('/up');

        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_production_redirects_http_requests_to_https(): void
    {
        config(['app.env' => 'production']);

        $response = $this->get('/up?status=ok');

        $response->assertStatus(308);
        $response->assertRedirect('https://localhost/up?status=ok');
    }
}
