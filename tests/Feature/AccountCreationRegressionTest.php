<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AccountCreationRegressionTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin.store.account', 'admin'])]
    #[TestWith(['admin.store.account', 'dosen'])]
    #[TestWith(['admin.store.account', 'mahasiswa'])]
    #[TestWith(['admin.store.dosen', 'dosen'])]
    #[TestWith(['admin.store.mahasiswa', 'mahasiswa'])]
    public function test_admin_creates_complete_account_even_when_mail_transport_is_unavailable(string $route, string $role): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        config(['mail.default' => 'unavailable-transport']);

        $this->actingAs($admin)->from(route('admin.account'))
            ->post(route($route), $this->payload($role) + ['id_pengguna' => $admin->id, 'kuota_bimbingan' => 999, 'role_1' => 'penguji'])
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $user = User::where('email', 'new@laras.test')->sole();
        $this->assertSame($role, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
        if ($role === 'dosen') {
            $this->assertDatabaseHas('dosens', ['id_pengguna' => $user->id, 'nama_dosen' => 'Nama Baru', 'kuota_bimbingan' => 0, 'role_1' => null, 'role_2' => null]);
        } elseif ($role === 'mahasiswa') {
            $this->assertDatabaseHas('mahasiswas', ['id_pengguna' => $user->id, 'nama_mahasiswa' => 'Nama Baru', 'nim' => '123456', 'program_studi' => 'Teknik Informatika']);
        } else {
            $this->assertDatabaseCount('dosens', 0);
            $this->assertDatabaseCount('mahasiswas', 0);
        }
        $this->assertDatabaseCount('users', 2);
    }

    #[TestWith(['admin.store.account', 'dosen', 'name'])]
    #[TestWith(['admin.store.dosen', 'dosen', 'nama_dosen'])]
    #[TestWith(['admin.store.account', 'mahasiswa', 'nim'])]
    #[TestWith(['admin.store.mahasiswa', 'mahasiswa', 'nim'])]
    public function test_duplicate_profile_is_validation_error_without_orphan_user(string $route, string $role, string $field): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        if ($role === 'dosen') {
            Dosen::factory()->create(['nama_dosen' => 'Nama Baru']);
        } else {
            Mahasiswa::factory()->create(['nim' => '123456']);
        }
        $count = User::count();
        $this->actingAs($admin)->post(route($route), $this->payload($role))
            ->assertRedirect()->assertSessionHasErrors($field);
        $this->assertDatabaseCount('users', $count);
        $this->assertDatabaseMissing('users', ['email' => 'new@laras.test']);
    }

    #[TestWith(['admin.store.account'])]
    #[TestWith(['admin.store.dosen'])]
    #[TestWith(['admin.store.mahasiswa'])]
    public function test_duplicate_email_is_validation_error(string $route): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'new@laras.test']);
        $this->actingAs($admin)->post(route($route), $this->payload('mahasiswa'))
            ->assertRedirect()->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('dosens', 0);
        $this->assertDatabaseCount('mahasiswas', 0);
    }

    #[TestWith(['admin.store.account', 'dosen', 'dosens'])]
    #[TestWith(['admin.store.account', 'mahasiswa', 'mahasiswas'])]
    #[TestWith(['admin.store.dosen', 'dosen', 'dosens'])]
    #[TestWith(['admin.store.mahasiswa', 'mahasiswa', 'mahasiswas'])]
    public function test_database_profile_failure_rolls_back_user(string $route, string $role, string $table): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        DB::unprepared("CREATE TRIGGER reject_profile BEFORE INSERT ON {$table} BEGIN SELECT RAISE(ABORT, 'profile unavailable'); END");
        $this->actingAs($admin)->post(route($route), $this->payload($role))->assertInternalServerError();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount($table, 0);
    }

    #[TestWith(['admin.store.account'])]
    #[TestWith(['admin.store.dosen'])]
    #[TestWith(['admin.store.mahasiswa'])]
    public function test_guest_and_non_admin_cannot_create_account(string $route): void
    {
        $this->post(route($route), $this->payload('dosen'))->assertRedirect(route('login'));
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($user)->post(route($route), $this->payload('dosen'))->assertForbidden();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('dosens', 0);
    }

    #[TestWith(['admin.store.account'])]
    #[TestWith(['admin.store.dosen'])]
    #[TestWith(['admin.store.mahasiswa'])]
    public function test_invalid_input_does_not_create_user(string $route): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route($route), [])->assertRedirect()->assertSessionHasErrors(['email', 'password']);
        $this->assertDatabaseCount('users', 1);
    }

    private function payload(string $role): array
    {
        return ['email' => 'new@laras.test', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => $role,
            'name' => 'Nama Baru', 'nama_dosen' => 'Nama Baru', 'nama_mahasiswa' => 'Nama Baru', 'nim' => '123456', 'program_studi' => 'Teknik Informatika'];
    }
}
