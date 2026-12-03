<?php

namespace Tests\Unit;

use App\Support\Access;
use PHPUnit\Framework\TestCase;

class AccessTest extends TestCase
{
    public function test_each_role_lands_on_its_own_home(): void
    {
        $this->assertSame('dashboard', Access::home(['role' => 'hod']));
        $this->assertSame('dosen.index', Access::home(['role' => 'dosen']));
        $this->assertSame('proker.index', Access::home(['role' => 'koor']));
        $this->assertSame('proker.index', Access::home(['role' => 'anggota']));
        $this->assertSame('proker.index', Access::home(['role' => 'guest']));
    }

    public function test_role_labels_cover_the_three_committee_roles(): void
    {
        $this->assertSame(['hod' => 'HOD', 'koor' => 'Koordinator', 'anggota' => 'Anggota'], Access::ROLE_LABELS);
    }
}
