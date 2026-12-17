<?php

namespace Tests\Unit;

use App\Services\BobotLabaBersih;
use PHPUnit\Framework\TestCase;

class BobotLabaBersihTest extends TestCase
{
    public function test_bobot_laba_bersih_menurut_jabatan(): void
    {
        $this->assertSame(5, BobotLabaBersih::untukJabatan('SVP Rantai Pasok'));
        $this->assertSame(5, BobotLabaBersih::untukJabatan('Staf Utama Hukum'));
        $this->assertSame(5, BobotLabaBersih::untukJabatan('SPM Pemasaran'));
        $this->assertSame(4, BobotLabaBersih::untukJabatan('VP Pengadaan'));
        $this->assertSame(4, BobotLabaBersih::untukJabatan('Pjs. VP Produksi'));
        $this->assertSame(4, BobotLabaBersih::untukJabatan('Staf Madya Hukum'));
        $this->assertSame(3, BobotLabaBersih::untukJabatan('Staf Muda Pengadaan Jasa'));
        $this->assertSame(2, BobotLabaBersih::untukJabatan('Staf Pemula Gudang Produk'));
        $this->assertSame(1, BobotLabaBersih::untukJabatan('Pelaksana Muda Gudang Produk'));
        $this->assertNull(BobotLabaBersih::untukJabatan('AVP Pabrik'));
        $this->assertNull(BobotLabaBersih::untukJabatan('Direktur Keuangan'));
        $this->assertNull(BobotLabaBersih::untukJabatan(null));
        $this->assertSame(4, BobotLabaBersih::untukJabatan('Staf Muda Perencanaan & Pengembangan Produk', 'TP19418'));
        $this->assertSame(3, BobotLabaBersih::untukJabatan('Staf Muda Perencanaan & Pengembangan Produk', 'TP00000'));
    }
}
