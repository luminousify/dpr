<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WelcomeAndPrefixTest extends TestCase
{
    public function test_welcome_routes_render_inertia_page(): void
    {
        foreach (['/', '/welcome', '/welcome/index', '/index.php/welcome'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('welcome/index'));
        }
    }
}
