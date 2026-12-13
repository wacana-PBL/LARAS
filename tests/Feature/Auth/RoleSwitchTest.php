<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public static function rolePairs(): array
    {
        $pairs = [];

        foreach (['admin', 'dosen', 'mahasiswa'] as $previousRole) {
            foreach (['admin', 'dosen', 'mahasiswa'] as $nextRole) {
                if ($previousRole !== $nextRole) {
                    $pairs["{$previousRole} to {$nextRole}"] = [$previousRole, $nextRole];
                }
            }
        }

        return $pairs;
    }

    #[DataProvider('rolePairs')]
    public function test_role_switch_discards_guest_intended_and_preserves_authorization(string $previousRole, string $nextRole): void
    {
        $previousUser = User::factory()->create(['role' => $previousRole]);
        $nextUser = User::factory()->create(['role' => $nextRole]);
        $previousDashboard = route("{$previousRole}.dashboard");
        $nextDashboard = route("{$nextRole}.dashboard");

        $this->post('/login', [
            'email' => $previousUser->email,
            'password' => 'password',
            'consent' => '1',
            'remember' => '1',
        ])->assertRedirect($previousDashboard);
        $this->assertAuthenticatedAs($previousUser);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        // A stale tab can set a new intended URL after logout.
        $this->get($previousDashboard)
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', $previousDashboard);

        $this->post('/login', [
            'email' => $nextUser->email,
            'password' => 'password',
            'consent' => '1',
        ])->assertRedirect($nextDashboard)
            ->assertSessionMissing('url.intended');
        $this->assertAuthenticatedAs($nextUser);

        $this->get($nextDashboard)->assertOk();
        $this->get($previousDashboard)->assertForbidden();
        $this->assertAuthenticatedAs($nextUser);
    }

    public static function intendedUrls(): array
    {
        return [
            'same role deep link' => ['/mahasiswa/bimbingan'],
            'other role deep link' => ['/admin/jadwal'],
            'external URL' => ['https://example.test/untrusted'],
        ];
    }

    #[DataProvider('intendedUrls')]
    public function test_login_always_uses_role_dashboard_even_with_intended_url(string $intended): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        $this->withSession(['url.intended' => $intended])->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'consent' => '1',
        ])->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionMissing('url.intended');

        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_invalidates_previous_session_and_protected_routes_require_login(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->withSession([
            'url.intended' => '/admin/jadwal',
            'previous_account_marker' => 'private',
            '_token' => 'previous-csrf-token',
        ]);
        $previousSessionId = session()->getId();

        $this->post('/logout')
            ->assertRedirect('/')
            ->assertSessionMissing('url.intended')
            ->assertSessionMissing('previous_account_marker');

        $this->assertGuest();
        $this->assertNotSame($previousSessionId, session()->getId());
        $this->assertNotSame('previous-csrf-token', session()->token());

        foreach (['admin', 'dosen', 'mahasiswa'] as $role) {
            $this->get(route("{$role}.dashboard"))->assertRedirect(route('login'));
        }
    }
}
