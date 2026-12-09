<?php

namespace Tests\Feature;

use App\Enums\StatusAbsensi;
use App\Models\Absensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaryawanGajiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_dapat_mengakses_master_karyawan(): void
    {
        $response = $this->get(route('karyawan.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_karyawan_biasa_dilarang_mengakses_master_karyawan(): void
    {
        $karyawan = User::factory()->karyawan()->create();

        $response = $this->actingAs($karyawan)->get(route('karyawan.index'));

        $response->assertForbidden();
    }

    public function test_admin_dilarang_mengakses_master_karyawan(): void
    {
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->karyawan()->create();

        $this->actingAs($admin)->get(route('karyawan.index'))->assertForbidden();
        $this->actingAs($admin)->put(route('karyawan.update-gaji', $karyawan), [
            'gaji_pokok' => 4000000,
            'uang_harian' => 50000,
            'bonus_produksi' => 0,
            'kerajinan' => 0,
            'tunjangan_kesehatan_keluarga' => 0,
            'tunjangan_bpjs' => 0,
        ])->assertForbidden();
        $this->actingAs($admin)->getJson(route('karyawan.slip-gaji', $karyawan))->assertForbidden();
    }

    public function test_superadmin_dapat_melihat_daftar_karyawan_dan_komponen_gaji(): void
    {
        $superadmin = User::factory()->superadmin()->create(['name' => 'Superadmin Boss']);
        $karyawan1 = User::factory()->karyawan()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@kantor.test',
            'gaji_pokok' => 3500000,
            'uang_harian' => 60000,
            'bonus_produksi' => 250000,
            'kerajinan' => 175000,
            'tunjangan_kesehatan_keluarga' => 200000,
            'tunjangan_bpjs' => 150000,
        ]);

        $response = $this->actingAs($superadmin)->get(route('karyawan.index'));

        $response->assertOk();
        $response->assertSee('Siti Aminah');
        $response->assertSee('siti@kantor.test');
        $response->assertSee('Rp 175.000');
        $response->assertSee('4. Kerajinan');
        // Superadmin sendiri tidak masuk dalam data list karyawan
        $response->assertViewHas('karyawanList', function ($list) use ($superadmin) {
            return ! $list->contains('id', $superadmin->id);
        });
    }

    public function test_superadmin_dapat_memperbarui_komponen_gaji_karyawan(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $karyawan = User::factory()->karyawan()->create([
            'gaji_pokok' => 3000000,
            'uang_harian' => 50000,
            'bonus_produksi' => 0,
            'kerajinan' => 0,
            'tunjangan_kesehatan_keluarga' => 0,
            'tunjangan_bpjs' => 0,
        ]);

        $response = $this->actingAs($superadmin)->put(route('karyawan.update-gaji', $karyawan), [
            'gaji_pokok' => 4500000,
            'uang_harian' => 75000,
            'bonus_produksi' => 500000,
            'kerajinan' => 250000,
            'tunjangan_kesehatan_keluarga' => 300000,
            'tunjangan_bpjs' => 200000,
        ]);

        $response->assertSessionHas('status_sukses');

        $karyawan->refresh();
        $this->assertEquals(4500000, (float) $karyawan->gaji_pokok);
        $this->assertEquals(750000, (float) $karyawan->uang_harian * 10);
        $this->assertEquals(500000, (float) $karyawan->bonus_produksi);
        $this->assertSame(250000.0, (float) $karyawan->kerajinan);
        $this->assertEquals(300000, (float) $karyawan->tunjangan_kesehatan_keluarga);
        $this->assertEquals(200000, (float) $karyawan->tunjangan_bpjs);
    }

    public function test_pembaruan_gaji_menolak_kerajinan_negatif_atau_kosong(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $karyawan = User::factory()->karyawan()->create(['kerajinan' => 100000]);

        $response = $this->actingAs($superadmin)->put(route('karyawan.update-gaji', $karyawan), [
            'gaji_pokok' => 3000000,
            'uang_harian' => 50000,
            'bonus_produksi' => 0,
            'kerajinan' => -5000,
            'tunjangan_kesehatan_keluarga' => 0,
            'tunjangan_bpjs' => 0,
        ]);

        $response->assertSessionHasErrors('kerajinan');
        $karyawan->refresh();
        $this->assertSame(100000.0, (float) $karyawan->kerajinan);
    }

    public function test_kalkulasi_total_gaji_bulanan_tidak_memotong_izin_sakit_dan_menghitung_lembur_otomatis(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $karyawan = User::factory()->karyawan()->create([
            'gaji_pokok' => 3460000, // 3.460.000 / 173 = 20.000 per jam
            'uang_harian' => 50000,
            'bonus_produksi' => 200000,
            'kerajinan' => 150000,
            'tunjangan_kesehatan_keluarga' => 150000,
            'tunjangan_bpjs' => 100000,
        ]);

        // 4 hari di bulan November 2026:
        // 1. Tepat waktu pulang 17:30 (0 menit lembur)
        // 2. Telat pulang 19:00 (60 menit lembur)
        // 3. Izin (tetap dibayar uang harian, 0 menit lembur)
        // 4. Sakit (tetap dibayar uang harian, 0 menit lembur)
        // 5. Tepat waktu pulang 19:25 (85 menit lembur)
        Absensi::factory()->create([
            'user_id' => $karyawan->id,
            'tanggal' => '2026-11-02',
            'jam_pulang' => '17:30:00',
            'status' => StatusAbsensi::TepatWaktu,
        ]);
        Absensi::factory()->create([
            'user_id' => $karyawan->id,
            'tanggal' => '2026-11-03',
            'jam_pulang' => '19:00:00',
            'status' => StatusAbsensi::Telat,
        ]);
        Absensi::factory()->create([
            'user_id' => $karyawan->id,
            'tanggal' => '2026-11-04',
            'jam_pulang' => null,
            'status' => StatusAbsensi::Izin,
        ]);
        Absensi::factory()->create([
            'user_id' => $karyawan->id,
            'tanggal' => '2026-11-05',
            'jam_pulang' => null,
            'status' => StatusAbsensi::Sakit,
        ]);
        Absensi::factory()->create([
            'user_id' => $karyawan->id,
            'tanggal' => '2026-11-06',
            'jam_pulang' => '19:25:00',
            'status' => StatusAbsensi::TepatWaktu,
        ]);

        // Total hari dibayar = 5 (TepatWaktu, Telat, Izin, Sakit semuanya dihitung / tidak dipotong)
        // Total uang harian = 5 * 50.000 = 250.000
        // Total lembur = 60 + 85 = 145 menit => (145 / 60) * (3.460.000 / 173) = (145 / 60) * 20.000 = 48.333,33 => round 48.333
        // Total gaji = 3.460.000 + 250.000 + 48.333 + 200.000 + 150.000 + 150.000 + 100.000 = 4.358.333
        $hitung = $karyawan->hitungGajiBulanan(2026, 11);

        $this->assertEquals(5, $hitung['total_masuk']);
        $this->assertEquals(250000, $hitung['total_uang_harian']);
        $this->assertEquals(145, $hitung['total_menit_lembur']);
        $this->assertEquals(20000, $hitung['tarif_lembur_per_jam']);
        $this->assertEquals(48333, $hitung['uang_lembur']);
        $this->assertSame(150000.0, $hitung['kerajinan']);
        $this->assertEquals(4358333, $hitung['total_gaji']);

        // Cek endpoint slip gaji JSON
        $response = $this->actingAs($superadmin)->getJson(route('karyawan.slip-gaji', [
            'user' => $karyawan,
            'bulan' => 11,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $response->assertJsonPath('rincian.total_masuk', 5);
        $response->assertJsonPath('rincian.total_menit_lembur', 145);
        $response->assertJsonPath('rincian.uang_lembur', 48333);
        $response->assertJsonPath('rincian.kerajinan', 150000);
        $response->assertJsonPath('rincian.kerajinan_formatted', 'Rp 150.000');
        $response->assertJsonPath('rincian.total_gaji', 4358333);

        // Cek tampilan halaman Master Karyawan menampilkan nominal lembur, kerajinan, dan hari dibayar
        $indexResponse = $this->actingAs($superadmin)->get(route('karyawan.index', [
            'bulan' => 11,
            'tahun' => 2026,
        ]));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Rp 48.333');
        $indexResponse->assertSee('Rp 150.000');
        $indexResponse->assertSee('145 mnt');
    }

    public function test_tarif_lembur_berbeda_sesuai_gaji_pokok_masing_masing_karyawan(): void
    {
        $karyawanA = User::factory()->karyawan()->create(['gaji_pokok' => 1730000]); // 10.000 / jam
        $karyawanB = User::factory()->karyawan()->create(['gaji_pokok' => 5190000]); // 30.000 / jam

        // Keduanya pulang jam 19:25 (85 menit lembur)
        Absensi::factory()->create([
            'user_id' => $karyawanA->id,
            'tanggal' => '2026-11-10',
            'jam_pulang' => '19:25:00',
            'status' => StatusAbsensi::TepatWaktu,
        ]);
        Absensi::factory()->create([
            'user_id' => $karyawanB->id,
            'tanggal' => '2026-11-10',
            'jam_pulang' => '19:25:00',
            'status' => StatusAbsensi::TepatWaktu,
        ]);

        $hitungA = $karyawanA->hitungGajiBulanan(2026, 11);
        $hitungB = $karyawanB->hitungGajiBulanan(2026, 11);

        $this->assertEquals(85, $hitungA['total_menit_lembur']);
        $this->assertEquals(round((1730000 / 173) * (85 / 60)), $hitungA['uang_lembur']); // 14.167
        $this->assertEquals(85, $hitungB['total_menit_lembur']);
        $this->assertEquals(round((5190000 / 173) * (85 / 60)), $hitungB['uang_lembur']); // 42.500
    }
}
