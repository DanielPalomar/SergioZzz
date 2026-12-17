<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_renders_home_and_login_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('Turnoges')->assertSee('Iniciar sesión');
        $this->get(route('login'))->assertOk();
    }
}
