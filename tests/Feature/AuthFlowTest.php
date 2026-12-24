<?php

namespace Tests\Feature;

use App\Models\SysUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'owner', bool $active = true): SysUser
    {
        return SysUser::query()->create([
            'username' => $role.'-user',
            'no_telepon' => '080000000000',
            'email' => $role.'@example.com',
            'password' => Hash::make('password'),
            'hak_akses' => $role,
            'is_active' => $active,
        ]);
    }

    public function test_root_redirects_to_dashboard(): void
    {
        $this->get('/')->assertRedirectToRoute('dashboard');
    }

    public function test_guest_can_view_login(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Yunus Fotocopy');
    }

    public function test_owner_can_login_and_open_owner_dashboard(): void
    {
        $owner = $this->user();

        $this->post('/login', [
            'username' => $owner->username,
            'password' => 'password',
        ])->assertRedirectToRoute('dashboard');

        $this->assertAuthenticatedAs($owner);

        $this->get('/owner/dashboard')
            ->assertOk()
            ->assertSee('Data Master')
            ->assertSee('Laporan Pembelian')
            ->assertSee('href="'.route('products.index').'"', false);
        $this->get('/karyawan/dashboard')->assertForbidden();
    }

    public function test_karyawan_can_only_open_karyawan_dashboard(): void
    {
        $karyawan = $this->user('karywan');

        $this->actingAs($karyawan);

        $this->get('/karyawan/dashboard')
            ->assertOk()
            ->assertSee('Penjualan')
            ->assertSee('Laporan Penjualan')
            ->assertDontSee('href="'.route('products.index').'"', false)
            ->assertDontSee('href="'.route('purchases.index').'"', false)
            ->assertDontSee('href="'.route('finance.index').'"', false);
        $this->get('/owner/dashboard')->assertForbidden();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->user(active: false);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }
}
