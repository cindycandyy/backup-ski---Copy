<?php

namespace Tests\Feature;

use App\Models\PermintaanWaktuHard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermintaanWaktuHardUlangTest extends TestCase
{
    use RefreshDatabase;

    private function data(string $alasan): array
    {
        return ['tanggal' => now()->toDateString(), 'jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'alasan' => $alasan];
    }

    public function test_pengajuan_yang_ditolak_bisa_diajukan_ulang_di_tanggal_sama(): void
    {
        $user = User::factory()->create(['akses' => 'user']);

        $this->actingAs($user)->postJson('/ujian-hard-comp/permintaan-waktu', $this->data('Alasan pertama'))->assertOk();
        PermintaanWaktuHard::where('nik', $user->nik)->update(['status' => 'ditolak', 'catatan_admin' => 'Tidak cukup', 'diproses_oleh' => 'ADM']);

        $this->actingAs($user)->postJson('/ujian-hard-comp/permintaan-waktu', $this->data('Alasan kedua'))->assertOk();

        $this->assertSame(1, PermintaanWaktuHard::where('nik', $user->nik)->count());
        $p = PermintaanWaktuHard::where('nik', $user->nik)->first();
        $this->assertSame('menunggu', $p->status);
        $this->assertSame('Alasan kedua', $p->alasan);
        $this->assertNull($p->catatan_admin);
        $this->assertNull($p->diproses_oleh);
    }

    public function test_pengajuan_aktif_tetap_ditolak_dua_kali(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $this->actingAs($user)->postJson('/ujian-hard-comp/permintaan-waktu', $this->data('A'))->assertOk();
        $this->actingAs($user)->postJson('/ujian-hard-comp/permintaan-waktu', $this->data('B'))->assertStatus(422);
    }
}
