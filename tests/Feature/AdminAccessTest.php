<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusAbsensi;
use App\Models\Absensi;
use App\Models\JamAbsen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        JamAbsen::setBatas('08:00:00');
    }

    public function test_karyawan_dilarang_mengakses_halaman_tambah_akun(): void
    {
        $karyawan = User::factory()->karyawan()->create();

        $response = $this->actingAs($karyawan)->get(route('users.index'));

        $response->assertStatus(403);
    }

    public function test_karyawan_dilarang_mengakses_halaman_atur_jam_absen(): void
    {
        $karyawan = User::factory()->karyawan()->create();

        $response = $this->actingAs($karyawan)->get(route('jam-absen.edit'));

        $response->assertStatus(403);
    }

    public function test_karyawan_dilarang_mengubah_jam_absen(): void
    {
        $karyawan = User::factory()->karyawan()->create();

        $response = $this->actingAs($karyawan)->put(route('jam-absen.update'), [
            'jam_absen' => '09:00',
        ]);

        $response->assertStatus(403);
        $this->assertSame('08:00:00', JamAbsen::getBatas());
    }

    public function test_admin_dilarang_mengakses_menu_khusus_superadmin(): void
    {
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->karyawan()->create();

        $this->actingAs($admin)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($admin)->post(route('users.store'), [])->assertStatus(403);
        $this->actingAs($admin)->put(route('users.update-password', $karyawan), [
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(403);

        $this->actingAs($admin)->get(route('jam-absen.edit'))->assertStatus(403);
        $this->actingAs($admin)->put(route('jam-absen.update'), ['jam_absen' => '09:00'])->assertStatus(403);

        // Pastikan menu navigasi admin hanya Absen Sekarang dan Rekap Absensi
        $absenResponse = $this->actingAs($admin)->get(route('absensi.create'));
        $absenResponse->assertOk();
        $absenResponse->assertSee('Absen Sekarang');
        $absenResponse->assertSee('Rekap Absensi');
        $absenResponse->assertDontSee('Master Karyawan');
        $absenResponse->assertDontSee('Tambah Akun');
        $absenResponse->assertDontSee('Atur Jam Absen');
    }

    public function test_superadmin_dapat_mengakses_semua_menu_tanpa_terkecuali(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $responseAbsen = $this->actingAs($superadmin)->get(route('absensi.create'));
        $responseAbsen->assertStatus(200);
        $responseAbsen->assertSee('Master Karyawan');
        $responseAbsen->assertSee('Tambah Akun');
        $responseAbsen->assertSee('Atur Jam Absen');

        $responseRekap = $this->actingAs($superadmin)->get(route('rekap.index'));
        $responseRekap->assertStatus(200);

        $responseUsers = $this->actingAs($superadmin)->get(route('users.index'));
        $responseUsers->assertStatus(200);
        $responseUsers->assertSee('Tambah Akun');
        $responseUsers->assertSee('Superadmin');

        $responseJam = $this->actingAs($superadmin)->get(route('jam-absen.edit'));
        $responseJam->assertStatus(200);
        $responseJam->assertSee('Atur Batas Jam Masuk');

        $responseKaryawan = $this->actingAs($superadmin)->get(route('karyawan.index'));
        $responseKaryawan->assertStatus(200);
    }

    public function test_superadmin_dapat_mengubah_batas_jam_absen(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->put(route('jam-absen.update'), [
            'jam_absen' => '08:30',
        ]);

        $response->assertRedirect(route('jam-absen.edit'));
        $response->assertSessionHas('status_sukses');

        $this->assertSame('08:30:00', JamAbsen::getBatas());
    }

    public function test_superadmin_dapat_mendaftarkan_akun_baru_dengan_berbagai_role(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->post(route('users.store'), [
            'name' => 'Karyawan Baru',
            'email' => 'baru@absensi.test',
            'role' => Role::Karyawan->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('status_sukses');

        $userBaru = User::where('email', 'baru@absensi.test')->first();
        $this->assertNotNull($userBaru);
        $this->assertSame(Role::Karyawan, $userBaru->role);
        $this->assertTrue(Hash::check('password123', $userBaru->password));

        // Daftarkan akun Superadmin baru
        $this->actingAs($superadmin)->post(route('users.store'), [
            'username' => 'superadmin_baru',
            'role' => Role::Superadmin->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('users.index'));

        $this->assertSame(Role::Superadmin, User::where('username', 'superadmin_baru')->first()?->role);
    }

    public function test_superadmin_dapat_mendaftarkan_akun_baru_dengan_username_dan_tanpa_email(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->post(route('users.store'), [
            'username' => 'karyawan_opsional_email',
            'email' => '',
            'role' => Role::Karyawan->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('status_sukses');

        $userBaru = User::where('username', 'karyawan_opsional_email')->first();
        $this->assertNotNull($userBaru);
        $this->assertNull($userBaru->email);
        $this->assertSame('karyawan_opsional_email', $userBaru->username);
        $this->assertSame(Role::Karyawan, $userBaru->role);
    }

    public function test_superadmin_gagal_mendaftarkan_akun_jika_username_duplikat(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        User::factory()->create(['username' => 'user_kembar']);

        $response = $this->actingAs($superadmin)->post(route('users.store'), [
            'username' => 'user_kembar',
            'role' => Role::Karyawan->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_admin_dapat_mengubah_status_absensi_menjadi_izin_dan_sakit_dengan_surat_sakit(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->karyawan()->create();
        $absensi = Absensi::factory()->telat(30)->create([
            'user_id' => $karyawan->id,
            'tanggal' => '2026-10-30',
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.absensi.update-status', $absensi), [
            'status' => StatusAbsensi::Izin->value,
            'keterangan' => 'Izin keperluan keluarga',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status_sukses');

        $absensi->refresh();
        $this->assertSame(StatusAbsensi::Izin, $absensi->status);
        $this->assertSame(0, $absensi->telat_menit);
        $this->assertSame('Izin keperluan keluarga', $absensi->keterangan);

        // Ubah menjadi Sakit disertai upload bukti surat sakit
        $file = UploadedFile::fake()->image('surat_dokter.jpg');
        $responseSakit = $this->actingAs($admin)->patch(route('admin.absensi.update-status', $absensi), [
            'status' => StatusAbsensi::Sakit->value,
            'keterangan' => 'Demam berdarah',
            'bukti_sakit' => $file,
        ]);

        $responseSakit->assertRedirect();
        $responseSakit->assertSessionHas('status_sukses');

        $absensi->refresh();
        $this->assertSame(StatusAbsensi::Sakit, $absensi->status);
        $this->assertSame(0, $absensi->telat_menit);
        $this->assertSame('Demam berdarah', $absensi->keterangan);
        $this->assertNotNull($absensi->bukti_sakit);
        Storage::disk('public')->assertExists($absensi->bukti_sakit);
    }

    public function test_admin_dan_superadmin_dapat_mencatat_izin_dan_sakit_karyawan_secara_langsung(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $superadmin = User::factory()->superadmin()->create();
        $karyawan = User::factory()->karyawan()->create();

        $response = $this->actingAs($admin)->post(route('admin.absensi.store-izin'), [
            'user_id' => $karyawan->id,
            'tanggal' => '2026-10-31',
            'status' => StatusAbsensi::Izin->value,
            'keterangan' => 'Keperluan dinas luar kantor',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status_sukses');

        $absensiIzin = Absensi::where('user_id', $karyawan->id)->whereDate('tanggal', '2026-10-31')->first();
        $this->assertNotNull($absensiIzin);
        $this->assertSame(StatusAbsensi::Izin, $absensiIzin->status);
        $this->assertSame(0, $absensiIzin->telat_menit);
        $this->assertSame('Keperluan dinas luar kantor', $absensiIzin->keterangan);

        // Catat Sakit beserta bukti PDF oleh Superadmin
        $pdf = UploadedFile::fake()->create('surat_sakit.pdf', 120, 'application/pdf');
        $responseSakit = $this->actingAs($superadmin)->post(route('admin.absensi.store-izin'), [
            'user_id' => $karyawan->id,
            'tanggal' => '2026-11-02',
            'status' => StatusAbsensi::Sakit->value,
            'keterangan' => 'Rawat jalan',
            'bukti_sakit' => $pdf,
        ]);

        $responseSakit->assertRedirect();
        $responseSakit->assertSessionHas('status_sukses');

        $absensiSakit = Absensi::where('user_id', $karyawan->id)->whereDate('tanggal', '2026-11-02')->first();
        $this->assertNotNull($absensiSakit);
        $this->assertSame(StatusAbsensi::Sakit, $absensiSakit->status);
        $this->assertSame('Rawat jalan', $absensiSakit->keterangan);
        $this->assertNotNull($absensiSakit->bukti_sakit);
        Storage::disk('public')->assertExists($absensiSakit->bukti_sakit);
    }

    public function test_karyawan_dilarang_mengubah_status_absensi_atau_mencatat_izin(): void
    {
        $karyawan = User::factory()->karyawan()->create();
        $absensi = Absensi::factory()->create(['user_id' => $karyawan->id]);

        $responseUpdate = $this->actingAs($karyawan)->patch(route('admin.absensi.update-status', $absensi), [
            'status' => StatusAbsensi::Izin->value,
        ]);
        $responseUpdate->assertStatus(403);

        $responseIzin = $this->actingAs($karyawan)->post(route('admin.absensi.store-izin'), [
            'user_id' => $karyawan->id,
            'tanggal' => '2026-11-01',
        ]);
        $responseIzin->assertStatus(403);
    }
}
