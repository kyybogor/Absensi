<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\StatusAbsensi;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'gaji_pokok',
        'uang_harian',
        'bonus_produksi',
        'kerajinan',
        'tunjangan_kesehatan_keluarga',
        'tunjangan_bpjs',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'gaji_pokok' => 'float',
            'uang_harian' => 'float',
            'bonus_produksi' => 'float',
            'kerajinan' => 'float',
            'tunjangan_kesehatan_keluarga' => 'float',
            'tunjangan_bpjs' => 'float',
        ];
    }

    /**
     * Relasi ke absensi user.
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    /**
     * Cek apakah user adalah superadmin.
     */
    public function isSuperadmin(): bool
    {
        return $this->role === Role::Superadmin;
    }

    /**
     * Cek apakah user adalah admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /**
     * Cek apakah user adalah karyawan.
     */
    public function isKaryawan(): bool
    {
        return $this->role === Role::Karyawan;
    }

    /**
     * Cek apakah user berwenang melihat rekap semua karyawan dan mengelola izin/sakit/status absensi.
     */
    public function bisaKelolaAbsensi(): bool
    {
        return in_array($this->role, [Role::Superadmin, Role::Admin], true);
    }

    /**
     * Hitung rincian gaji bulanan karyawan berdasarkan absensi masuk, izin/sakit (tidak dipotong), dan lembur pada bulan & tahun tertentu.
     *
     * @return array{
     *     total_masuk: int,
     *     gaji_pokok: float,
     *     uang_harian: float,
     *     total_uang_harian: float,
     *     total_menit_lembur: int,
     *     total_jam_lembur: float,
     *     tarif_lembur_per_jam: float,
     *     uang_lembur: float,
     *     bonus_produksi: float,
     *     kerajinan: float,
     *     tunjangan_kesehatan_keluarga: float,
     *     tunjangan_bpjs: float,
     *     total_tunjangan: float,
     *     total_gaji: float
     * }
     */
    public function hitungGajiBulanan(int $tahun, int $bulan): array
    {
        $absensiBulan = $this->absensi()
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->get(['status', 'jam_pulang']);

        return $this->hitungGajiDariAbsensi($absensiBulan);
    }

    /**
     * Hitung rincian gaji bulanan dari koleksi absensi yang sudah dimuat.
     *
     * @param  Collection<int, Absensi>|EloquentCollection<int, Absensi>  $absensiBulan
     * @return array{
     *     total_masuk: int,
     *     gaji_pokok: float,
     *     uang_harian: float,
     *     total_uang_harian: float,
     *     total_menit_lembur: int,
     *     total_jam_lembur: float,
     *     tarif_lembur_per_jam: float,
     *     uang_lembur: float,
     *     bonus_produksi: float,
     *     kerajinan: float,
     *     tunjangan_kesehatan_keluarga: float,
     *     tunjangan_bpjs: float,
     *     total_tunjangan: float,
     *     total_gaji: float
     * }
     */
    public function hitungGajiDariAbsensi(Collection $absensiBulan): array
    {
        // Kehadiran tepat waktu, telat, izin, dan sakit tetap dihitung (izin & sakit tidak dipotong)
        $totalMasuk = $absensiBulan
            ->filter(fn (Absensi $item): bool => in_array($item->status, [
                StatusAbsensi::TepatWaktu,
                StatusAbsensi::Telat,
                StatusAbsensi::Izin,
                StatusAbsensi::Sakit,
            ], true))
            ->count();

        // Lembur dihitung dari jam pulang mulai 18:00 ke atas secara prorate (menit / 60 * gaji pokok / 173)
        $totalMenitLembur = (int) $absensiBulan->sum(
            fn (Absensi $item): int => Absensi::hitungMenitLemburDariJam($item->jam_pulang)
        );

        $gajiPokok = (float) $this->gaji_pokok;
        $uangHarian = (float) $this->uang_harian;
        $totalUangHarian = $totalMasuk * $uangHarian;
        $tarifLemburPerJam = $gajiPokok / 173;
        $totalJamLembur = round($totalMenitLembur / 60, 2);
        $uangLembur = (float) round($tarifLemburPerJam * ($totalMenitLembur / 60));
        $bonusProduksi = (float) $this->bonus_produksi;
        $kerajinan = (float) $this->kerajinan;
        $tunjanganKesehatanKeluarga = (float) $this->tunjangan_kesehatan_keluarga;
        $tunjanganBpjs = (float) $this->tunjangan_bpjs;

        $totalTunjangan = $tunjanganKesehatanKeluarga + $tunjanganBpjs;
        $totalGaji = $gajiPokok + $totalUangHarian + $uangLembur + $bonusProduksi + $kerajinan + $totalTunjangan;

        return [
            'total_masuk' => $totalMasuk,
            'gaji_pokok' => $gajiPokok,
            'uang_harian' => $uangHarian,
            'total_uang_harian' => $totalUangHarian,
            'total_menit_lembur' => $totalMenitLembur,
            'total_jam_lembur' => $totalJamLembur,
            'tarif_lembur_per_jam' => (float) round($tarifLemburPerJam),
            'uang_lembur' => $uangLembur,
            'bonus_produksi' => $bonusProduksi,
            'kerajinan' => $kerajinan,
            'tunjangan_kesehatan_keluarga' => $tunjanganKesehatanKeluarga,
            'tunjangan_bpjs' => $tunjanganBpjs,
            'total_tunjangan' => $totalTunjangan,
            'total_gaji' => $totalGaji,
        ];
    }

    /**
     * Format nominal ke format Rupiah standar Indonesia.
     */
    public static function formatRupiah(float|int|string|null $nominal): string
    {
        return 'Rp '.number_format((float) ($nominal ?? 0), 0, ',', '.');
    }
}
