<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProxyHttpsTest extends TestCase
{
    public function test_login_urls_use_https_for_the_trusted_local_reverse_proxy(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '::1'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://www.spibms1m.my.id/login');

        $response->assertOk();
        $response->assertSee('https://www.spibms1m.my.id', false);
        $response->assertDontSee('http://www.spibms1m.my.id', false);
    }

    public function test_login_urls_ignore_forwarded_https_from_untrusted_clients(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.198.52'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://www.spibms1m.my.id/login');

        $response->assertOk();
        $response->assertSee('http://www.spibms1m.my.id', false);
        $response->assertDontSee('https://www.spibms1m.my.id', false);
    }
}
