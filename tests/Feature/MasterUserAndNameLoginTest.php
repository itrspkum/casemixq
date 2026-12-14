<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterUserAndNameLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndUserSeeder::class,
            SystemSettingSeeder::class,
        ]);
    }

    public function test_master_data_user_crud_and_login_by_name_and_password(): void
    {
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        // 1. Buka halaman Master Data User
        $this->actingAs($casemix)
            ->get(route('master.index', ['tab' => 'users']))
            ->assertOk()
            ->assertSee('Master Data User')
            ->assertSee('Tambah Master Data User Login');

        // 2. Tambah user hanya dengan Nama dan Password
        $this->actingAs($casemix)
            ->post(route('master.users.store'), [
                'name' => 'Rindi Harti',
                'password' => 'rahasia2026',
            ])
            ->assertRedirect(route('master.index', ['tab' => 'users']));

        $created = User::where('name', 'Rindi Harti')->firstOrFail();
        $this->assertNotEmpty($created->email);
        $this->assertTrue($created->is_active);

        // Logout user sebelumnya lalu uji login memakai NAMA dan PASSWORD
        $this->post('/logout');
        $this->post('/login', [
            'login' => 'Rindi Harti',
            'password' => 'rahasia2026',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($created);

        // 3. Uji update nama & password baru oleh admin/casemix
        $this->actingAs($casemix)
            ->patch(route('master.users.update', $created), [
                'name' => 'Rindi Casemix',
                'password' => 'baru2027',
                'is_active' => '1',
            ])
            ->assertRedirect(route('master.index', ['tab' => 'users']));

        $this->post('/logout');

        // Password lama gagal
        $this->post('/login', [
            'login' => 'Rindi Casemix',
            'password' => 'rahasia2026',
        ])->assertSessionHasErrors('login');

        // Login nama baru + password baru berhasil
        $this->post('/login', [
            'login' => 'Rindi Casemix',
            'password' => 'baru2027',
        ])->assertRedirect(route('dashboard'));

        // 4. Hapus user
        $this->actingAs($casemix)
            ->delete(route('master.users.destroy', $created))
            ->assertRedirect(route('master.index', ['tab' => 'users']));

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }
}
