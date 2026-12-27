<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_help_center(): void
    {
        $this->get(route('help'))->assertRedirect(route('login'));
    }

    public function test_help_center_renders_interactive_guides_with_real_screenshots(): void
    {
        foreach ([
            User::factory()->chiefEngineer()->create(),
            User::factory()->technician()->create(),
            User::factory()->viewer()->create(),
        ] as $user) {
            $this->actingAs($user)->get(route('help'))
                ->assertOk()
                ->assertSee('User manual')
                ->assertSee('Search the manual')
                ->assertSee('Your checklist')
                ->assertSee('Guided walkthroughs')
                ->assertSee('Rules at a glance')
                ->assertSee('Who can do what')
                ->assertSee('Chief Engineer')
                ->assertSee('Technician')
                ->assertSee('Viewer')
                ->assertSee('manual/login.png', false)
                ->assertSee('manual/dashboard.png', false)
                ->assertSee('manual/work-order-review.png', false)
                ->assertSee('manual/spare-issue.png', false)
                ->assertSee('Click to enlarge');
        }
    }

    public function test_help_link_is_available_in_navigation_after_sign_in(): void
    {
        $this->actingAs(User::factory()->technician()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('help').'"', false);
    }
}
