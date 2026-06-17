<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->create());

        $this->get('/dashboard')->assertOk();
    }

    public function test_unapproved_users_are_redirected_to_pending_approval()
    {
        $user = User::factory()->unapproved()->employee()->create();

        $this->actingAs($user);

        $this->get('/dashboard')->assertRedirect(route('approval.pending'));
        $this->get('/approval-pending')->assertOk();
    }
}
