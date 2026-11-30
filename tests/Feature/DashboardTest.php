<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_dashboard_with_kpis_and_audit_trail(): void
    {
        $user = User::where('email', 'akuntan@nusantara.test')->firstOrFail();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Eksekutif Aset Tetap')
            ->assertSee('Nilai Perolehan Bruto')
            ->assertSee('Nilai Buku Bersih')
            ->assertSee('Akumulasi Penyusutan')
            ->assertSee('Kesehatan Aset')
            ->assertSee('Jejak Audit Jurnal');
    }
}
