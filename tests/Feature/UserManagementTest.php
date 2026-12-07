<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $adminA;
    private User $staffA;
    private User $teknisiA;
    private User $pimpinanA;
    private User $adminB;
    private User $userB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = $this->makeTenant('PT Tenant A');
        $this->tenantB = $this->makeTenant('PT Tenant B');

        $this->adminA = $this->makeUser($this->tenantA, 'admin', 'Admin A');
        $this->staffA = $this->makeUser($this->tenantA, 'staff_aset', 'Staff A');
        $this->teknisiA = $this->makeUser($this->tenantA, 'teknisi', 'Teknisi A');
        $this->pimpinanA = $this->makeUser($this->tenantA, 'pimpinan', 'Pimpinan A');
        $this->adminB = $this->makeUser($this->tenantB, 'admin', 'Admin B');
        $this->userB = $this->makeUser($this->tenantB, 'staff_aset', 'Staff B');
    }

    public function test_admin_only_sees_users_of_active_tenant(): void
    {
        $this->actingAs($this->adminA)
            ->get('/master/users')
            ->assertOk()
            ->assertSee($this->adminA->email)
            ->assertSee($this->staffA->email)
            ->assertDontSee($this->adminB->email)
            ->assertDontSee($this->userB->email);
    }

    public function test_store_uses_tenant_from_session_and_accepts_only_allowed_roles(): void
    {
        $email = 'baru-' . Str::random(6) . '@uji.test';

        $this->actingAs($this->adminA)
            ->post('/master/users', [
                'tenant_id' => $this->tenantB->tenant_id,
                'username'  => 'Pengguna Baru',
                'email'     => $email,
                'password'  => 'rahasia123',
                'role'      => 'teknisi',
                'is_active' => '1',
            ])
            ->assertRedirect(route('master.users.index'));

        $created = User::withoutGlobalScopes()->where('email', $email)->firstOrFail();
        $this->assertSame($this->tenantA->tenant_id, $created->tenant_id);
        $this->assertTrue($created->is_active);

        // Role di luar daftar aktor tidak boleh lolos validasi.
        $this->actingAs($this->adminA)
            ->post('/master/users', [
                'username' => 'Role Lama',
                'email'    => 'lama-' . Str::random(6) . '@uji.test',
                'password' => 'rahasia123',
                'role'     => 'manajer',
            ])
            ->assertSessionHasErrors('role');
    }

    public function test_non_admin_roles_are_forbidden_from_user_management(): void
    {
        $payload = [
            'username' => 'Tidak Boleh',
            'email'    => 'tolak-' . Str::random(6) . '@uji.test',
            'password' => 'rahasia123',
            'role'     => 'staff_aset',
        ];

        foreach ([$this->staffA, $this->teknisiA, $this->pimpinanA] as $user) {
            $this->actingAs($user)->get('/master/users')->assertForbidden();
            $this->actingAs($user)->post('/master/users', $payload)->assertForbidden();
            $this->actingAs($user)
                ->put('/master/users/' . $this->staffA->user_id, $payload)
                ->assertForbidden();
            $this->actingAs($user)
                ->delete('/master/users/' . $this->staffA->user_id)
                ->assertForbidden();
        }

        // Tidak ada pengguna baru yang tercipta dari percobaan di atas.
        $this->assertDatabaseMissing('users', ['email' => $payload['email']]);
    }

    public function test_admin_cannot_manage_users_of_another_tenant(): void
    {
        $payload = [
            'username' => 'Ubah Lintas Tenant',
            'email'    => $this->userB->email,
            'password' => '',
            'role'     => 'staff_aset',
            'is_active' => '1',
        ];

        $this->actingAs($this->adminA)
            ->put('/master/users/' . $this->userB->user_id, $payload)
            ->assertNotFound();

        $this->actingAs($this->adminA)
            ->delete('/master/users/' . $this->userB->user_id)
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['user_id' => $this->userB->user_id, 'tenant_id' => $this->tenantB->tenant_id]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $this->actingAs($this->adminA)
            ->delete('/master/users/' . $this->adminA->user_id)
            ->assertRedirect(route('master.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['user_id' => $this->adminA->user_id]);
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $this->actingAs($this->adminA)
            ->put('/master/users/' . $this->adminA->user_id, [
                'username'  => $this->adminA->username,
                'email'     => $this->adminA->email,
                'password'  => '',
                'role'      => 'staff_aset',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $this->adminA->fresh()->role);
    }

    public function test_last_admin_cannot_be_deactivated(): void
    {
        $this->actingAs($this->adminA)
            ->put('/master/users/' . $this->adminA->user_id, [
                'username'  => $this->adminA->username,
                'email'     => $this->adminA->email,
                'password'  => '',
                'role'      => 'admin',
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($this->adminA->fresh()->is_active);
    }

    public function test_admin_can_demote_another_admin_and_deactivate_users(): void
    {
        $secondAdmin = $this->makeUser($this->tenantA, 'admin', 'Admin Kedua');

        $this->actingAs($this->adminA)
            ->put('/master/users/' . $secondAdmin->user_id, [
                'username'  => $secondAdmin->username,
                'email'     => $secondAdmin->email,
                'password'  => '',
                'role'      => 'pimpinan',
                'is_active' => '1',
            ])
            ->assertRedirect(route('master.users.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('pimpinan', $secondAdmin->fresh()->role);

        $this->actingAs($this->adminA)
            ->put('/master/users/' . $this->staffA->user_id, [
                'username'  => $this->staffA->username,
                'email'     => $this->staffA->email,
                'password'  => '',
                'role'      => 'staff_aset',
                'is_active' => '0',
            ])
            ->assertRedirect(route('master.users.index'));

        $this->assertFalse($this->staffA->fresh()->is_active);
    }

    public function test_admin_can_delete_other_users(): void
    {
        $this->actingAs($this->adminA)
            ->delete('/master/users/' . $this->staffA->user_id)
            ->assertRedirect(route('master.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['user_id' => $this->staffA->user_id]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactive = $this->makeUser($this->tenantA, 'staff_aset', 'Nonaktif', false);

        $this->post('/login', [
            'email'    => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    private function makeTenant(string $name): Tenant
    {
        return Tenant::create([
            'company_name' => $name,
            'subdomain'    => 'uji-' . Str::lower(Str::random(8)),
            'status'       => 'active',
        ]);
    }

    private function makeUser(Tenant $tenant, string $role, string $name, bool $active = true): User
    {
        return User::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->tenant_id,
            'username'  => $name,
            'email'     => Str::slug($name) . '-' . Str::random(6) . '@uji.test',
            'password'  => 'password',
            'role'      => $role,
            'is_active' => $active,
        ]);
    }
}
