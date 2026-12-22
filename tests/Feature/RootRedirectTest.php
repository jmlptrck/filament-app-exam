<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RootRedirectTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_the_root_redirects_to_the_panel_and_guests_must_log_in(): void
    {
        $this->get('/')->assertRedirect('/admin');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('EquipTrack');
    }
}
