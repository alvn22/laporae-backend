<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndLaporanIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_login_via_api(): void
    {
        $registerResponse = $this->postJson('/api/auth/register', [
            'nama_lengkap' => 'Alvian Tester',
            'email' => 'alvian@test.com',
            'password' => 'password123',
        ]);

        $registerResponse->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['authorisation' => ['token']]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'alvian@test.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('user.email', 'alvian@test.com');
    }

    public function test_authenticated_user_can_create_laporan(): void
    {
        User::create([
            'nama_lengkap' => 'Pelapor Test',
            'email' => 'pelapor@test.com',
            'password' => Hash::make('password123'),
        ]);

        // Login via endpoint API untuk mendapatkan token JWT
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'pelapor@test.com',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('authorisation.token');

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->post('/api/laporans', [
                'judul' => 'Lampu Jalan Mati',
                'deskripsi' => 'Lampu jalan mati total di depan gang',
                'kategori' => 'Keamanan',
                'lokasi' => 'Jl. Pahlawan Madiun',
                'foto' => UploadedFile::fake()->image('bukti.jpg'),
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.judul', 'Lampu Jalan Mati')
            ->assertJsonPath('data.status', 'Baru Masuk');

        // Bersihkan file dummy setelah test
        $fotoPath = public_path($response->json('data.foto'));
        if (file_exists($fotoPath)) {
            unlink($fotoPath);
        }
    }
}