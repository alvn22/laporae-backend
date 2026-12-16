<?php

namespace Tests\E2E;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanLifecycleE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_full_laporan_workflow_from_user_submission_to_admin_resolution(): void
    {
        // 1. Setup Admin di sistem
        Admin::create([
            'nama' => 'Admin Utama',
            'email' => 'admin@laporae.local',
            'password' => Hash::make('admin12345'),
        ]);

        // 2. Warga melakukan Registrasi akun baru
        $regRes = $this->postJson('/api/auth/register', [
            'nama_lengkap' => 'Warga Madiun',
            'email' => 'warga@laporae.local',
            'password' => 'rahasia123',
        ])->assertStatus(200);

        $userToken = $regRes->json('authorisation.token');

        // 3. Warga membuat laporan kerusakan fasilitas
        $createRes = $this->withHeader('Authorization', "Bearer $userToken")
            ->post('/api/laporans', [
                'judul' => 'Trotoar Berlubang',
                'deskripsi' => 'Trotoar rusak membahayakan pejalan kaki',
                'kategori' => 'Fasilitas Rusak',
                'lokasi' => 'Depan Stasiun Madiun',
                'foto' => UploadedFile::fake()->image('trotoar.jpg'),
            ])->assertStatus(201);

        $laporanId = $createRes->json('data.id');
        $fotoPath = public_path($createRes->json('data.foto'));

        // 4. Admin login ke sistem
        $adminLoginRes = $this->postJson('/api/auth/login', [
            'email' => 'admin@laporae.local',
            'password' => 'admin12345',
        ])->assertStatus(200);

        $adminToken = $adminLoginRes->json('authorisation.token');

        // 5. Admin melihat daftar laporan & mengubah status menjadi Selesai
        $this->withHeader('Authorization', "Bearer $adminToken")
            ->getJson('/api/admin/laporans')
            ->assertStatus(200)
            ->assertJsonFragment(['judul' => 'Trotoar Berlubang']);

        $this->withHeader('Authorization', "Bearer $adminToken")
            ->putJson("/api/admin/laporans/{$laporanId}", [
                'status' => 'Selesai Ditindaklanjuti',
            ])
            ->assertStatus(200)
            ->assertJsonPath('laporan.status', 'Selesai Ditindaklanjuti');

        // 6. Warga mengecek ulang detail laporannya & memastikan status sudah berubah
        $this->withHeader('Authorization', "Bearer $userToken")
            ->getJson("/api/laporans/{$laporanId}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'Selesai Ditindaklanjuti');

        // Bersihkan file upload test
        if (file_exists($fotoPath)) {
            unlink($fotoPath);
        }
    }
}