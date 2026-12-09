<?php

namespace Tests\Feature;

use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdminUserSeeder::class);
    }

    public function test_guest_is_redirected_to_login_when_accessing_protected_pages(): void
    {
        foreach (['/', '/insight', '/master', '/transaksi', '/ahp', '/topsis'] as $uri) {
            $response = $this->get($uri);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk ke Dashboard SPK');
    }

    public function test_login_rejects_non_gmail_addresses(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'admindid@yahoo.com',
            'password' => 'adminganteng123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_login_rejects_invalid_password_with_generic_error(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'admindid@gmail.com',
            'password' => 'passwordsalah999',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => 'Email atau password yang Anda masukkan salah.']);
        $this->assertGuest();
    }

    public function test_login_rate_limiter_blocks_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'admindid@gmail.com',
                'password' => 'salah12345',
            ]);
        }

        $lockedResponse = $this->from('/login')->post('/login', [
            'email' => 'admindid@gmail.com',
            'password' => 'adminganteng123',
        ]);

        $lockedResponse->assertRedirect('/login');
        $lockedResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login gagal', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_admin_can_login_with_valid_gmail_and_logout_safely(): void
    {
        $response = $this->post('/login', [
            'email' => 'admindid@gmail.com',
            'password' => 'adminganteng123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        // Cek header anti-cache pada halaman terproteksi
        $ahpRes = $this->get('/ahp');
        $ahpRes->assertStatus(200);
        $this->assertStringContainsString('no-store', (string) $ahpRes->headers->get('Cache-Control'));
        $this->assertSame('SAMEORIGIN', $ahpRes->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $ahpRes->headers->get('X-Content-Type-Options'));

        // Logout aman
        $logoutRes = $this->post('/logout');
        $logoutRes->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_rbac_three_roles_enforce_exact_permissions(): void
    {
        // 1. Direktur (Full Access): boleh akses semua halaman termasuk /users & ubah/reset AHP
        $direktur = \App\Models\User::where('email', 'direkturdid@gmail.com')->firstOrFail();
        $this->actingAs($direktur)->get('/')->assertStatus(200);
        $this->actingAs($direktur)->get('/master')->assertStatus(200);
        $this->actingAs($direktur)->get('/transaksi')->assertStatus(200);
        $this->actingAs($direktur)->get('/ahp')->assertStatus(200)->assertSee('Hitung & Simpan Bobot AHP', false);
        $this->actingAs($direktur)->get('/topsis')->assertStatus(200);
        $this->actingAs($direktur)->get('/topsis/print')->assertStatus(200)->assertSee('Ida Fitriyah');
        $this->actingAs($direktur)->get('/users')->assertStatus(200);

        // 2. Admin (CRUD Data & Kriteria, AHP Matrix Read-Only, Tidak Boleh /users & POST /ahp/matrix)
        $admin = \App\Models\User::where('email', 'admindid@gmail.com')->firstOrFail();
        $this->actingAs($admin)->get('/master')->assertStatus(200);
        $this->actingAs($admin)->get('/transaksi')->assertStatus(200);
        $this->actingAs($admin)->get('/ahp')->assertStatus(200)->assertSee('Read-Only (Khusus Direksi)');
        $this->actingAs($admin)->post('/ahp/matrix', ['matrix' => []])->assertStatus(403);
        $this->actingAs($admin)->post('/ahp/reset-default')->assertStatus(403);
        $this->actingAs($admin)->get('/users')->assertStatus(403);

        // 3. Marketing (Read-Only Dashboard, Insight, Peringkat TOPSIS & Laporan; 403 untuk Master/Transaksi/AHP/Users)
        $marketing = \App\Models\User::where('email', 'marketingdid@gmail.com')->firstOrFail();
        $this->actingAs($marketing)->get('/')->assertStatus(200);
        $this->actingAs($marketing)->get('/insight')->assertStatus(200);
        $this->actingAs($marketing)->get('/topsis')->assertStatus(200)
            ->assertSee('Mode Referensi Penawaran')
            ->assertSee('Insight Keputusan Ranking');
        $this->actingAs($marketing)->postJson('/topsis/insight-ai', [
            'question' => 'Siapa kandidat perbatasan naik tier?',
        ])->assertStatus(200)->assertJsonStructure(['mode', 'model', 'answer']);
        $this->actingAs($marketing)->get('/topsis/print')->assertStatus(200)->assertSee('Dodi Purnama');
        $this->actingAs($marketing)->get('/master')->assertStatus(403);
        $this->actingAs($marketing)->get('/transaksi')->assertStatus(403);
        $this->actingAs($marketing)->get('/ahp')->assertStatus(403);
        $this->actingAs($marketing)->get('/users')->assertStatus(403);
        $this->actingAs($marketing)->post('/master/kendaraan', [])->assertStatus(403);
        $this->actingAs($marketing)->post('/ahp/matrix', [])->assertStatus(403);
    }
}
