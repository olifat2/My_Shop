<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_route_is_available_for_future_password_reset_flow(): void
    {
        $this->get('/login')->assertOk();
    }
}
