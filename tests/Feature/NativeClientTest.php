<?php

namespace Tests\Feature;

use App\Console\Commands\RegisterClient;
use App\Models\User;
use App\Support\PlatformAccess;
use Tests\TestCase;

class NativeClientTest extends TestCase
{
    public function test_app_schemes_are_reverse_domain_with_one_slash(): void
    {
        $this->assertTrue(RegisterClient::isAppScheme('se.plainshow.os:/oauth'));
        $this->assertFalse(RegisterClient::isAppScheme('plainshow:/oauth'));
        $this->assertFalse(RegisterClient::isAppScheme('se.plainshow.os://oauth'));
        $this->assertFalse(RegisterClient::isAppScheme('http://example.com/cb'));
        $this->assertFalse(RegisterClient::isAppScheme('javascript:/alert'));
    }

    public function test_every_active_account_may_sign_in_to_the_phone(): void
    {
        $user = new User(['username' => 'tester', 'role' => 'user']);
        $user->id = 7;
        $user->status = 'active';
        $this->assertTrue(PlatformAccess::canUseClient($user, 'os'));

        $user->status = 'disabled';
        $this->assertFalse(PlatformAccess::canUseClient($user, 'os'));
    }

    public function test_discovery_offers_public_clients(): void
    {
        $this->getJson('/.well-known/openid-configuration')
            ->assertOk()
            ->assertJsonFragment(['token_endpoint_auth_methods_supported' => ['client_secret_post', 'client_secret_basic', 'none']]);
    }
}
