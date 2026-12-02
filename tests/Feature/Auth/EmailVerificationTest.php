<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_route_is_available(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_registration_route_is_available(): void
    {
        $this->get('/register')->assertOk();
    }
}
