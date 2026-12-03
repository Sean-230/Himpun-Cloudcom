<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_login_page_sends_content_security_policy_with_key_directives(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertHeader('Content-Security-Policy');

        $csp = $response->headers->get('Content-Security-Policy');

        foreach ([
            "default-src 'self'",
            "script-src 'self' 'unsafe-eval'",
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'self'",
            "form-action 'self'",
        ] as $directive) {
            $this->assertStringContainsString($directive, $csp);
        }
    }

    public function test_production_policy_allows_no_external_origins(): void
    {
        $csp = SecurityHeaders::policy(null);

        $this->assertStringNotContainsString('http', $csp);
        $this->assertStringNotContainsString('localhost', $csp);
        $this->assertStringContainsString("script-src-attr 'unsafe-inline'", $csp);
        $this->assertStringContainsString("style-src-attr 'unsafe-inline'", $csp);
        $this->assertStringNotContainsString("style-src-elem 'self' 'unsafe-inline'", $csp);
    }

    public function test_vite_dev_server_origin_and_websocket_are_allowed_only_when_given(): void
    {
        $csp = SecurityHeaders::policy('http://localhost:5173');

        $this->assertStringContainsString("script-src 'self' 'unsafe-eval' http://localhost:5173", $csp);
        $this->assertStringContainsString('connect-src \'self\' http://localhost:5173 ws://localhost:5173', $csp);
        $this->assertStringContainsString("style-src-elem 'self' 'unsafe-inline' http://localhost:5173", $csp);
    }
}
