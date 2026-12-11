<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserNamaJabatanTampilTest extends TestCase
{
    public function test_peserta_pengembangan_diberi_akhiran(): void
    {
        $u = new User(['pengembangan' => true]);

        $this->assertSame('Staf Pemula Kepatuhan & Manajemen Risiko (Pengembangan)', $u->namaJabatanTampil('Staf Pemula Kepatuhan & Manajemen Risiko'));
        $this->assertNull($u->namaJabatanTampil(null));
    }

    public function test_pegawai_biasa_tanpa_akhiran(): void
    {
        $this->assertSame('SVP Komersial', (new User)->namaJabatanTampil('SVP Komersial'));
    }
}
