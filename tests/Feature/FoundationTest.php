<?php

namespace Tests\Feature;

use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_home_page_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('MAISON');
    }

    public function test_authentication_pages_are_available(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }
}
