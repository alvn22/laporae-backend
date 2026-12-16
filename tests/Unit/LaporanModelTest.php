<?php

namespace Tests\Unit;

use App\Models\Admin;
use App\Models\Laporan;
use App\Models\User;
use Tests\TestCase;

class LaporanModelTest extends TestCase
{
    public function test_laporan_fillable_attributes(): void
    {
        $laporan = new Laporan();

        $this->assertEquals([
            'judul',
            'deskripsi',
            'kategori',
            'lokasi',
            'foto',
            'status',
            'pelapor_id',
        ], $laporan->getFillable());
    }

    public function test_user_and_admin_hide_password_attribute(): void
    {
        $user = new User();
        $admin = new Admin();

        $this->assertContains('password', $user->getHidden());
        $this->assertContains('password', $admin->getHidden());
    }
}