<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    public function test_login_page_loads(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_valid_credentials_open_dashboard(): void
    {
        config()->set('mycard.admin_email', 'owner@example.com');
        config()->set('mycard.admin_password', 'secret-123');

        $this->post('/login', [
            'email' => 'owner@example.com',
            'password' => 'secret-123',
        ])->assertRedirect('/');
    }
}
