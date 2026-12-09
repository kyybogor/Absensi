<?php

namespace App\Http\Controllers;

use App\Actions\HitungRingkasanAbsensi;
use App\Enums\StatusAbsensi;
use App\Models\Absensi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RekapAbsensiController extends Controller
{
    /**
     * Tampilkan rekap data absensi dengan filter dan ringkasan.
     */
    public function index(Request $request, HitungRingkasanAbsensi $hitungRingkasan): View
    {
        $user = $request->user();
        $isAdmin = $user->bisaKelolaAbsensi();

        $query = Absensi::query()
            ->with('user')
            ->latest('tanggal')
            ->latest('jam_masuk');

        // Jika karyawan biasa, hanya bisa melihat absensi miliknya sendiri
        if (! $isAdmin) {
            $query->milikUser($user->id);
        } else {
            // Admin & Superadmin dapat melihat semua dan memfilter berdasarkan user tertentu
            if ($request->filled('user_id')) {
                $query->milikUser((int) $request->input('user_id'));
            }
        }

        // Filter rentang tanggal
        $dariTanggal = $request->input('dari');
        $sampaiTanggal = $request->input('sampai');
        $query->rentangTanggal($dariTanggal, $sampaiTanggal);

        // Hitung ringkasan statistik dari query terfilter
        $ringkasan = $hitungRingkasan->execute($query);

        // Ambil data dengan pagination
        $absensiList = $query->paginate(15)->withQueryString();

        // Daftar seluruh pengguna untuk pilihan filter admin/superadmin
        $karyawanList = $isAdmin
            ? User::orderBy('name')->get(['id', 'name', 'username', 'email', 'role'])
            : collect();

        return view('rekap.index', [
            'absensiList' => $absensiList,
            'ringkasan' => $ringkasan,
            'karyawanList' => $karyawanList,
            'isAdmin' => $isAdmin,
            'filterUserId' => $request->input('user_id'),
            'filterDari' => $dariTanggal,
            'filterSampai' => $sampaiTanggal,
        ]);
    }

    /**
     * Ubah status catatan absensi (misalnya ditandai sebagai izin atau sakit oleh admin/superadmin).
     */
    public function updateStatus(Request $request, Absensi $absensi): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(StatusAbsensi::class)],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'telat_menit' => ['nullable', 'integer', 'min:0'],
            'bukti_sakit' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'bukti_sakit.file' => 'Bukti surat sakit harus berupa berkas yang valid.',
            'bukti_sakit.mimes' => 'Bukti surat sakit harus berformat JPG, PNG, WEBP, atau PDF.',
            'bukti_sakit.max' => 'Ukuran bukti surat sakit maksimal 5 MB.',
        ]);

        $status = $validated['status'] instanceof StatusAbsensi
            ? $validated['status']
            : StatusAbsensi::from($validated['status']);

        $updateData = [
            'status' => $status,
            'keterangan' => array_key_exists('keterangan', $validated) && $validated['keterangan'] !== null
                ? $validated['keterangan']
                : $absensi->keterangan,
        ];

        // Jika diubah menjadi Izin, Sakit, atau Tepat Waktu, keterlambatan direset ke 0
        if ($status->isIzinAtauSakit() || $status === StatusAbsensi::TepatWaktu) {
            $updateData['telat_menit'] = 0;
        } elseif ($status === StatusAbsensi::Telat && isset($validated['telat_menit'])) {
            $updateData['telat_menit'] = (int) $validated['telat_menit'];
        }

        if ($status === StatusAbsensi::Sakit) {
            if ($request->hasFile('bukti_sakit')) {
                if ($absensi->bukti_sakit && Storage::disk('public')->exists($absensi->bukti_sakit)) {
                    Storage::disk('public')->delete($absensi->bukti_sakit);
                }

                $updateData['bukti_sakit'] = $request->file('bukti_sakit')->store('bukti_sakit', 'public');
            }
        } elseif ($absensi->bukti_sakit) {
            if (Storage::disk('public')->exists($absensi->bukti_sakit)) {
                Storage::disk('public')->delete($absensi->bukti_sakit);
            }

            $updateData['bukti_sakit'] = null;
        }

        $absensi->update($updateData);

        $tanggalFormat = $absensi->tanggal->translatedFormat('d/m/Y');

        $namaKaryawan = $absensi->user?->name ?? 'Karyawan';

        return back()->with('status_sukses', "Status absensi {$namaKaryawan} tanggal {$tanggalFormat} berhasil diubah menjadi {$status->label()}.");
    }

    /**
     * Catat izin atau sakit karyawan langsung oleh admin/superadmin untuk tanggal tertentu.
     */
    public function storeIzin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'tanggal' => ['required', 'date'],
            'status' => ['nullable', Rule::in([StatusAbsensi::Izin->value, StatusAbsensi::Sakit->value])],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'bukti_sakit' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'user_id.required' => 'Pilih karyawan terlebih dahulu.',
            'user_id.exists' => 'Karyawan yang dipilih tidak valid.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'status.in' => 'Status hanya dapat berupa Izin atau Sakit.',
            'bukti_sakit.file' => 'Bukti surat sakit harus berupa berkas yang valid.',
            'bukti_sakit.mimes' => 'Bukti surat sakit harus berformat JPG, PNG, WEBP, atau PDF.',
            'bukti_sakit.max' => 'Ukuran bukti surat sakit maksimal 5 MB.',
        ]);

        $user = User::findOrFail($validated['user_id']);
        $status = isset($validated['status'])
            ? StatusAbsensi::from($validated['status'])
            : StatusAbsensi::Izin;

        $existing = Absensi::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $validated['tanggal'])
            ->first();

        $buktiSakitPath = $existing?->bukti_sakit;

        if ($status === StatusAbsensi::Sakit) {
            if ($request->hasFile('bukti_sakit')) {
                if ($buktiSakitPath && Storage::disk('public')->exists($buktiSakitPath)) {
                    Storage::disk('public')->delete($buktiSakitPath);
                }

                $buktiSakitPath = $request->file('bukti_sakit')->store('bukti_sakit', 'public');
            }
        } elseif ($buktiSakitPath) {
            if (Storage::disk('public')->exists($buktiSakitPath)) {
                Storage::disk('public')->delete($buktiSakitPath);
            }

            $buktiSakitPath = null;
        }

        $defaultKeterangan = $status === StatusAbsensi::Sakit
            ? 'Sakit (dicatat Admin)'
            : 'Izin disetujui Admin';

        $absensi = Absensi::updateOrCreate(
            [
                'user_id' => $user->id,
                'tanggal' => $validated['tanggal'],
            ],
            [
                'status' => $status,
                'telat_menit' => 0,
                'keterangan' => $validated['keterangan'] ?: $defaultKeterangan,
                'bukti_sakit' => $buktiSakitPath,
            ],
        );

        $tanggalFormat = $absensi->tanggal->translatedFormat('d/m/Y');

        return back()->with('status_sukses', "{$status->label()} untuk {$user->name} pada tanggal {$tanggalFormat} berhasil dicatat.");
    }
}
