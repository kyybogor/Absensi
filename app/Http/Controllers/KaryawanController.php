<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UpdateKaryawanGajiRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    /**
     * Daftar nama bulan dalam bahasa Indonesia.
     *
     * @var array<int, string>
     */
    protected const DAFTAR_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Peran yang memiliki data penggajian.
     *
     * @var array<int, Role>
     */
    protected const ROLE_DIGAJI = [
        Role::Karyawan,
        Role::Admin,
    ];

    /**
     * Tampilkan halaman Master Karyawan dengan data gaji dan kalkulasi bulanan.
     */
    public function index(Request $request): View
    {
        $bulanSekarang = (int) now()->month;
        $tahunSekarang = (int) now()->year;

        $filterBulan = (int) $request->input('bulan', $bulanSekarang);
        $filterTahun = (int) $request->input('tahun', $tahunSekarang);

        // Validasi bulan dan tahun berada dalam batas wajar
        if ($filterBulan < 1 || $filterBulan > 12) {
            $filterBulan = $bulanSekarang;
        }

        if ($filterTahun < 2020 || $filterTahun > 2035) {
            $filterTahun = $tahunSekarang;
        }

        // Absensi bulan terpilih (eager load, tanpa N+1)
        $absensiFilter = function ($query) use ($filterTahun, $filterBulan): void {
            $query->whereYear('tanggal', $filterTahun)
                ->whereMonth('tanggal', $filterBulan)
                ->select(['id', 'user_id', 'status', 'jam_pulang']);
        };

        // Query user dengan role karyawan dan admin
        $karyawanList = User::query()
            ->whereIn('role', self::ROLE_DIGAJI)
            ->with(['absensi' => $absensiFilter])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $karyawanList->getCollection()->transform(function (User $karyawan): User {
            $rincian = $karyawan->hitungGajiDariAbsensi($karyawan->absensi);
            $karyawan->setAttribute('rincian_gaji', $rincian);
            $karyawan->setAttribute('total_masuk', $rincian['total_masuk']);

            return $karyawan;
        });

        // Hitung total ringkasan untuk seluruh karyawan dan admin di bulan tersebut
        $semuaKaryawan = User::query()
            ->whereIn('role', self::ROLE_DIGAJI)
            ->with(['absensi' => $absensiFilter])
            ->get();

        $totalKaryawan = $semuaKaryawan->count();
        $totalSemuaMasuk = 0;
        $totalEstimasiGaji = 0.0;

        foreach ($semuaKaryawan as $karyawan) {
            $rincian = $karyawan->hitungGajiDariAbsensi($karyawan->absensi);
            $totalSemuaMasuk += $rincian['total_masuk'];
            $totalEstimasiGaji += $rincian['total_gaji'];
        }

        // Pilihan rentang tahun (3 tahun ke belakang sampai 2 tahun ke depan)
        $tahunOptions = range($tahunSekarang - 3, $tahunSekarang + 2);

        return view('karyawan.index', [
            'karyawanList' => $karyawanList,
            'filterBulan' => $filterBulan,
            'filterTahun' => $filterTahun,
            'namaBulan' => self::DAFTAR_BULAN[$filterBulan] ?? 'Bulan',
            'daftarBulan' => self::DAFTAR_BULAN,
            'tahunOptions' => $tahunOptions,
            'totalKaryawan' => $totalKaryawan,
            'totalSemuaMasuk' => $totalSemuaMasuk,
            'totalEstimasiGaji' => $totalEstimasiGaji,
        ]);
    }

    /**
     * Perbarui data gaji pokok, uang harian, bonus, dan tunjangan karyawan/admin.
     */
    public function updateGaji(UpdateKaryawanGajiRequest $request, User $user): RedirectResponse
    {
        if (! $this->punyaDataGaji($user)) {
            return back()->withErrors(['error' => 'Data penggajian hanya berlaku untuk pengguna dengan peran Karyawan atau Admin.']);
        }

        $user->update($request->validated());

        return back()->with('status_sukses', "Data gaji dan tunjangan {$user->name} berhasil diperbarui.");
    }

    /**
     * Ambil data kalkulasi rincian slip gaji untuk modal / cetak (JSON).
     */
    public function slipGaji(Request $request, User $user): JsonResponse
    {
        if (! $this->punyaDataGaji($user)) {
            return response()->json(['error' => 'Data karyawan tidak ditemukan.'], 404);
        }

        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);

        $rincian = $user->hitungGajiBulanan($tahun, $bulan);
        $namaBulan = self::DAFTAR_BULAN[$bulan] ?? "Bulan {$bulan}";

        return response()->json([
            'success' => true,
            'karyawan' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email ?? '—',
                'username' => $user->username,
            ],
            'periode' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'label' => "{$namaBulan} {$tahun}",
            ],
            'rincian' => array_merge($rincian, [
                'gaji_pokok_formatted' => User::formatRupiah($rincian['gaji_pokok']),
                'uang_harian_formatted' => User::formatRupiah($rincian['uang_harian']),
                'total_uang_harian_formatted' => User::formatRupiah($rincian['total_uang_harian']),
                'tarif_lembur_per_jam_formatted' => User::formatRupiah($rincian['tarif_lembur_per_jam']),
                'uang_lembur_formatted' => User::formatRupiah($rincian['uang_lembur']),
                'bonus_produksi_formatted' => User::formatRupiah($rincian['bonus_produksi']),
                'kerajinan_formatted' => User::formatRupiah($rincian['kerajinan']),
                'tunjangan_kesehatan_keluarga_formatted' => User::formatRupiah($rincian['tunjangan_kesehatan_keluarga']),
                'tunjangan_bpjs_formatted' => User::formatRupiah($rincian['tunjangan_bpjs']),
                'total_tunjangan_formatted' => User::formatRupiah($rincian['total_tunjangan']),
                'total_gaji_formatted' => User::formatRupiah($rincian['total_gaji']),
            ]),
        ]);
    }

    /**
     * Cek apakah user termasuk peran yang digaji.
     */
    private function punyaDataGaji(User $user): bool
    {
        return in_array($user->role, self::ROLE_DIGAJI, true);
    }
}