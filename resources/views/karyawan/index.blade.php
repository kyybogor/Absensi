<x-layouts.app title="Master Karyawan & Penggajian">
    <div class="space-y-6">
        {{-- Header Halaman --}}
        <div class="pb-4 border-b border-[#DDD5C7] flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <span class="text-xs font-mono uppercase tracking-widest text-[#57574E] block mb-1">
                    Manajemen Karyawan & Penggajian
                </span>
                <h1 class="text-2xl md:text-3xl font-extrabold text-[#1B1B18] uppercase tracking-tight">
                    Master Karyawan
                </h1>
                <p class="text-xs text-[#57574E] mt-1">
                    Daftar pengguna dengan peran Karyawan, konfigurasi gaji & tunjangan, serta rekap kalkulasi gaji bulanan berdasarkan kehadiran.
                </p>
            </div>

            {{-- Form Filter Periode Bulan & Tahun --}}
            <form method="GET" action="{{ route('karyawan.index') }}" class="bg-[#FAF7F2] p-3 border border-[#DDD5C7] rounded-[2px] flex items-center gap-2 self-start md:self-auto shadow-2xs">
                <div>
                    <label for="filterBulan" class="sr-only">Bulan</label>
                    <select id="filterBulan" name="bulan" class="bg-[#F4EFE6] border border-[#DDD5C7] text-xs font-mono py-1.5 px-2.5 rounded-[2px] focus:outline-none focus:border-[#1F3D2B]">
                        @foreach ($daftarBulan as $num => $nama)
                            <option value="{{ $num }}" {{ $filterBulan === $num ? 'selected' : '' }}>
                                {{ $nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filterTahun" class="sr-only">Tahun</label>
                    <select id="filterTahun" name="tahun" class="bg-[#F4EFE6] border border-[#DDD5C7] text-xs font-mono py-1.5 px-2.5 rounded-[2px] focus:outline-none focus:border-[#1F3D2B]">
                        @foreach ($tahunOptions as $thn)
                            <option value="{{ $thn }}" {{ $filterTahun === $thn ? 'selected' : '' }}>
                                {{ $thn }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-button type="submit" variant="primary" class="py-1.5 px-3 text-xs">
                    Hitung
                </x-button>
            </form>
        </div>

        {{-- Kartu Ringkasan Periode Ini (1 Baris Sejajar / Hemat Ruang) --}}
        <div class="grid grid-cols-3 gap-3 md:gap-4" style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem;">
            <div class="bg-[#FAF7F2] border border-[#DDD5C7] p-3 sm:p-4 rounded-[2px] min-w-0">
                <span class="block text-[10px] sm:text-[11px] font-mono uppercase tracking-wider text-[#57574E] mb-1 truncate" title="Total Karyawan Aktif">
                    Total Karyawan Aktif
                </span>
                <span class="text-lg sm:text-2xl font-bold font-mono text-[#1B1B18] block truncate">
                    {{ $totalKaryawan }} <span class="text-xs font-normal text-[#57574E]">Orang</span>
                </span>
            </div>

            <div class="bg-[#FAF7F2] border border-[#DDD5C7] p-3 sm:p-4 rounded-[2px] min-w-0">
                <span class="block text-[10px] sm:text-[11px] font-mono uppercase tracking-wider text-[#57574E] mb-1 truncate" title="Total Kehadiran ({{ $namaBulan }} {{ $filterTahun }})">
                    Total Kehadiran ({{ $namaBulan }})
                </span>
                <span class="text-lg sm:text-2xl font-bold font-mono text-[#1F3D2B] block truncate">
                    {{ $totalSemuaMasuk }} <span class="text-xs font-normal text-[#57574E]">Hari Masuk</span>
                </span>
            </div>

            <div class="bg-[#FAF7F2] border border-[#DDD5C7] p-3 sm:p-4 rounded-[2px] min-w-0">
                <span class="block text-[10px] sm:text-[11px] font-mono uppercase tracking-wider text-[#57574E] mb-1 truncate" title="Total Estimasi Gaji Periode Ini">
                    Total Estimasi Gaji
                </span>
                <span class="text-base sm:text-xl md:text-2xl font-bold font-mono text-[#1F3D2B] block truncate">
                    {{ \App\Models\User::formatRupiah($totalEstimasiGaji) }}
                </span>
            </div>
        </div>

        {{-- Info Rumus Perhitungan Gaji --}}
        <div class="p-3.5 bg-[#EAE4D9] border border-[#DDD5C7] rounded-[2px] text-xs font-mono text-[#1B1B18] flex flex-col md:flex-row md:items-center justify-between gap-2">
            <div>
                <span class="font-bold text-[#1F3D2B] uppercase tracking-wide">Rumus Gaji Bulanan:</span>
                <span class="text-[#57574E]">Gaji Pokok + (Hari Dibayar × Uang Harian) + Uang Lembur (≥ 18.00, Gaji Pokok ÷ 173 × Menit/60) + Bonus Produksi + Kerajinan + Tunjangan Kes &amp; Keluarga + Tunjangan BPJS</span>
                <span class="block text-[10px] text-[#57574E] mt-0.5">* Absensi berstatus Izin dan Sakit tetap dihitung penuh (tidak dipotong uang harian).</span>
            </div>
            <div class="text-[11px] text-[#57574E] shrink-0">
                Periode: <strong class="text-[#1B1B18]">{{ $namaBulan }} {{ $filterTahun }}</strong>
            </div>
        </div>

        {{-- Tabel Master Karyawan --}}
        <div class="bg-[#FAF7F2] border border-[#DDD5C7] rounded-[2px] overflow-hidden">
            <div class="p-4 border-b border-[#DDD5C7] bg-[#ECE5DA] flex items-center justify-between">
                <h2 class="text-xs font-mono font-bold uppercase tracking-wider text-[#1B1B18]">
                    Daftar Karyawan & Rincian Gaji ({{ $karyawanList->total() }})
                </h2>
                <span class="text-[11px] font-mono text-[#57574E]">
                    Menampilkan data kolom: Name, Email & Komponen Penggajian
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#DDD5C7] bg-[#F4EFE6] text-[11px] font-mono uppercase tracking-wider text-[#57574E]">
                            <th class="py-2.5 px-3 font-semibold">Nama Karyawan</th>
                            <th class="py-2.5 px-3 font-semibold">Email</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Gaji Pokok</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Uang Harian</th>
                            <th class="py-2.5 px-3 font-semibold text-center" title="Termasuk Hadir, Izin, dan Sakit (tidak dipotong)">Masuk</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Subtotal Harian</th>
                            <th class="py-2.5 px-3 font-semibold text-right" title="Otomatis dari jam pulang ≥ 18:00 (Gaji Pokok ÷ 173 × Menit/60)">Lembur</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Bonus</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Kerajinan</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Tunjangan</th>
                            <th class="py-2.5 px-4 font-semibold text-right bg-[#EAE4D9]">Total Gaji</th>
                            <th class="py-2.5 px-3 font-semibold text-center" style="min-width: 130px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DDD5C7] text-xs">
                        @forelse ($karyawanList as $karyawan)
                            @php
                                $rincian = $karyawan->rincian_gaji ?? $karyawan->hitungGajiBulanan($filterTahun, $filterBulan);
                                $totalMasuk = (int) $rincian['total_masuk'];
                                $subtotalHarian = (float) $rincian['total_uang_harian'];
                                $totalMenitLembur = (int) $rincian['total_menit_lembur'];
                                $tarifLemburPerJam = (float) $rincian['tarif_lembur_per_jam'];
                                $uangLembur = (float) $rincian['uang_lembur'];
                                $totalTunjangan = (float) $rincian['total_tunjangan'];
                                $totalGajiBulanan = (float) $rincian['total_gaji'];
                            @endphp
                            <tr class="hover:bg-[#F4EFE6] transition duration-75">
                                {{-- Nama --}}
                                <td class="py-3 px-3">
                                    <span class="font-bold text-[#1B1B18] block">{{ $karyawan->name }}</span>
                                    <span class="text-[10px] font-mono text-[#57574E] block">@ {{ $karyawan->username }}</span>
                                </td>

                                {{-- Email --}}
                                <td class="py-3 px-3 font-mono text-xs text-[#57574E]">
                                    {{ $karyawan->email ?? '—' }}
                                </td>

                                {{-- Gaji Pokok --}}
                                <td class="py-3 px-3 font-mono text-right text-[#1B1B18] whitespace-nowrap">
                                    {{ \App\Models\User::formatRupiah($karyawan->gaji_pokok) }}
                                </td>

                                {{-- Uang Harian --}}
                                <td class="py-3 px-3 font-mono text-right text-[#1B1B18] whitespace-nowrap">
                                    {{ \App\Models\User::formatRupiah($karyawan->uang_harian) }}
                                    <span class="text-[10px] text-[#57574E] block">/ hari</span>
                                </td>

                                {{-- Total Masuk (Termasuk Izin & Sakit) --}}
                                <td class="py-3 px-3 font-mono text-center whitespace-nowrap">
                                    <span class="inline-block px-2 py-0.5 font-bold rounded-[2px] {{ $totalMasuk > 0 ? 'bg-[#E5EEE8] text-[#1F3D2B] border border-[#1F3D2B]' : 'bg-[#FBECE7] text-[#C2542D] border border-[#C2542D]' }}">
                                        {{ $totalMasuk }} hari
                                    </span>
                                </td>

                                {{-- Subtotal Uang Harian --}}
                                <td class="py-3 px-3 font-mono text-right text-[#1F3D2B] whitespace-nowrap">
                                    {{ \App\Models\User::formatRupiah($subtotalHarian) }}
                                    <span class="text-[10px] text-[#57574E] block">{{ $totalMasuk }} × {{ number_format($karyawan->uang_harian, 0, ',', '.') }}</span>
                                </td>

                                {{-- Uang Lembur --}}
                                <td class="py-3 px-3 font-mono text-right whitespace-nowrap">
                                    <span class="font-medium {{ $uangLembur > 0 ? 'text-[#9A5B13]' : 'text-[#57574E]' }} block">
                                        {{ \App\Models\User::formatRupiah($uangLembur) }}
                                    </span>
                                    <span class="text-[10px] text-[#57574E] block">
                                        @if ($totalMenitLembur > 0)
                                            {{ $totalMenitLembur }} mnt ({{ $totalMenitLembur }}/60 jam)
                                        @else
                                            0 mnt
                                        @endif
                                    </span>
                                </td>

                                {{-- Bonus Produksi --}}
                                <td class="py-3 px-3 font-mono text-right text-[#1B1B18] whitespace-nowrap">
                                    {{ \App\Models\User::formatRupiah($karyawan->bonus_produksi) }}
                                </td>

                                {{-- Kerajinan --}}
                                <td class="py-3 px-3 font-mono text-right text-[#1B1B18] whitespace-nowrap">
                                    {{ \App\Models\User::formatRupiah($karyawan->kerajinan) }}
                                </td>

                                {{-- Tunjangan (Kes/Keluarga & BPJS) --}}
                                <td class="py-3 px-3 font-mono text-right whitespace-nowrap">
                                    <span class="font-medium text-[#1B1B18] block">{{ \App\Models\User::formatRupiah($totalTunjangan) }}</span>
                                    <span class="text-[9px] text-[#57574E] block" title="Kes & Keluarga: {{ \App\Models\User::formatRupiah($karyawan->tunjangan_kesehatan_keluarga) }} | BPJS: {{ \App\Models\User::formatRupiah($karyawan->tunjangan_bpjs) }}">
                                        K: {{ number_format($karyawan->tunjangan_kesehatan_keluarga, 0, ',', '.') }} / B: {{ number_format($karyawan->tunjangan_bpjs, 0, ',', '.') }}
                                    </span>
                                </td>

                                {{-- Total Gaji Bulanan --}}
                                <td class="py-3 px-4 font-mono font-bold text-right text-[#1F3D2B] bg-[#F4EFE6] whitespace-nowrap">
                                    {{ \App\Models\User::formatRupiah($totalGajiBulanan) }}
                                </td>

                                {{-- Aksi --}}
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center space-x-1.5">
                                        {{-- Tombol Edit Gaji --}}
                                        <button type="button"
                                                onclick="openEditGajiModal({{ json_encode([
                                                    'id' => $karyawan->id,
                                                    'name' => $karyawan->name,
                                                    'email' => $karyawan->email ?? '—',
                                                    'gaji_pokok' => (float) $karyawan->gaji_pokok,
                                                    'uang_harian' => (float) $karyawan->uang_harian,
                                                    'bonus_produksi' => (float) $karyawan->bonus_produksi,
                                                    'kerajinan' => (float) $karyawan->kerajinan,
                                                    'tunjangan_kesehatan_keluarga' => (float) $karyawan->tunjangan_kesehatan_keluarga,
                                                    'tunjangan_bpjs' => (float) $karyawan->tunjangan_bpjs,
                                                ]) }})"
                                                class="px-2 py-1 text-[11px] font-mono font-medium border border-[#DDD5C7] hover:border-[#1F3D2B] hover:text-[#1F3D2B] bg-[#FAF7F2] text-[#57574E] rounded-[2px] transition cursor-pointer"
                                                title="Edit Komponen Gaji">
                                            Edit
                                        </button>

                                        {{-- Tombol Lihat Slip Gaji --}}
                                        <button type="button"
                                                onclick="openSlipGajiModal({{ json_encode([
                                                    'name' => $karyawan->name,
                                                    'email' => $karyawan->email ?? '—',
                                                    'username' => $karyawan->username,
                                                    'periode' => "{$namaBulan} {$filterTahun}",
                                                    'gaji_pokok' => (float) $karyawan->gaji_pokok,
                                                    'uang_harian' => (float) $karyawan->uang_harian,
                                                    'total_masuk' => $totalMasuk,
                                                    'subtotal_harian' => $subtotalHarian,
                                                    'total_menit_lembur' => $totalMenitLembur,
                                                    'tarif_lembur_per_jam' => $tarifLemburPerJam,
                                                    'uang_lembur' => $uangLembur,
                                                    'bonus_produksi' => (float) $karyawan->bonus_produksi,
                                                    'kerajinan' => (float) $karyawan->kerajinan,
                                                    'tunjangan_kesehatan_keluarga' => (float) $karyawan->tunjangan_kesehatan_keluarga,
                                                    'tunjangan_bpjs' => (float) $karyawan->tunjangan_bpjs,
                                                    'total_tunjangan' => $totalTunjangan,
                                                    'total_gaji' => $totalGajiBulanan,
                                                ]) }})"
                                                class="px-2 py-1 text-[11px] font-mono font-medium border border-[#1F3D2B] bg-[#1F3D2B] text-[#FAF7F2] hover:bg-[#162c1f] rounded-[2px] transition cursor-pointer"
                                                title="Lihat Slip Gaji Bulanan">
                                            Slip
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="py-8 px-4 text-center font-mono text-xs text-[#57574E]">
                                    Belum ada data pengguna dengan peran Karyawan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($karyawanList->hasPages())
                <div class="p-4 border-t border-[#DDD5C7] bg-[#FAF7F2]">
                    {{ $karyawanList->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- MODAL 1 & MODAL 2 dipindahkan ke @push('modals') agar dirender di root <body>, bebas dari overflow/transform layout parent --}}
@push('modals')
    {{-- MODAL 1: Edit Gaji & Tunjangan Karyawan --}}
    <div id="modalEditGaji"
         class="hidden fixed inset-0 z-50 bg-[#1B1B18]/80 backdrop-blur-xs overflow-y-auto"
         style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; background-color: rgba(27, 27, 24, 0.78); backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px); z-index: 99999; box-sizing: border-box;"
         onclick="closeEditGajiModal(event)"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modalEditGajiTitle">
        <div class="min-h-full w-full flex items-center justify-center p-3 sm:p-4 md:p-6"
             style="min-height: 100%; width: 100%; display: flex; align-items: center; justify-content: center; padding: 1rem; box-sizing: border-box;"
             onclick="closeEditGajiModal(event)">
            <div class="modal-card bg-[#FAF7F2] border border-[#DDD5C7] rounded-[2px] w-full max-w-2xl sm:max-w-3xl shadow-2xl overflow-hidden my-auto"
                 style="max-width: 52rem; width: 100%; margin: auto; box-sizing: border-box;"
                 onclick="event.stopPropagation()">
                {{-- Header Modal --}}
                <div class="px-5 py-3.5 border-b border-[#DDD5C7] bg-[#ECE5DA] flex items-center justify-between">
                    <div>
                        <h3 id="modalEditGajiTitle" class="text-sm font-bold font-mono uppercase tracking-wider text-[#1B1B18]">
                            Edit Gaji & Tunjangan Karyawan
                        </h3>
                        <p id="editKaryawanSub" class="text-xs text-[#57574E] mt-0.5 font-mono"></p>
                    </div>
                    <button type="button" onclick="closeEditGajiModal()" class="text-[#57574E] hover:text-[#1B1B18] text-base font-mono cursor-pointer px-1" title="Tutup (Esc)">
                        ✕
                    </button>
                </div>

                {{-- Formulir Edit Gaji --}}
                <form id="formEditGaji" method="POST" action="" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')

                    {{-- Baris 1: 3 Input (Gaji Pokok, Uang Harian, Bonus Produksi) --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.875rem;">
                        {{-- 1. Gaji Pokok --}}
                        <div>
                            <label for="input_gaji_pokok" class="block font-mono text-[11px] uppercase tracking-wider text-[#1B1B18] mb-1 font-semibold truncate" title="1. Gaji Pokok (Per Bulan)">
                                1. Gaji Pokok
                            </label>
                            <div class="flex items-stretch border border-[#DDD5C7] rounded-[2px] bg-[#FAF7F2] focus-within:border-[#1F3D2B] focus-within:ring-1 focus-within:ring-[#1F3D2B] overflow-hidden">
                                <span class="inline-flex items-center px-2.5 py-1.5 bg-[#ECE5DA] border-r border-[#DDD5C7] font-mono text-xs text-[#57574E] font-semibold select-none shrink-0">
                                    Rp
                                </span>
                                <input type="text"
                                       id="input_gaji_pokok"
                                       name="gaji_pokok"
                                       inputmode="numeric"
                                       required
                                       oninput="maskRupiah(this)"
                                       placeholder="0"
                                       class="w-full bg-transparent px-2.5 py-1.5 text-xs sm:text-sm font-mono text-[#1B1B18] text-right focus:outline-none">
                            </div>
                            <span class="text-[9px] font-mono text-[#57574E] block mt-0.5">Per Bulan</span>
                        </div>

                        {{-- 2. Uang Harian --}}
                        <div>
                            <label for="input_uang_harian" class="block font-mono text-[11px] uppercase tracking-wider text-[#1B1B18] mb-1 font-semibold truncate" title="2. Uang Harian (Per Hari Masuk)">
                                2. Uang Harian
                            </label>
                            <div class="flex items-stretch border border-[#DDD5C7] rounded-[2px] bg-[#FAF7F2] focus-within:border-[#1F3D2B] focus-within:ring-1 focus-within:ring-[#1F3D2B] overflow-hidden">
                                <span class="inline-flex items-center px-2.5 py-1.5 bg-[#ECE5DA] border-r border-[#DDD5C7] font-mono text-xs text-[#57574E] font-semibold select-none shrink-0">
                                    Rp
                                </span>
                                <input type="text"
                                       id="input_uang_harian"
                                       name="uang_harian"
                                       inputmode="numeric"
                                       required
                                       oninput="maskRupiah(this)"
                                       placeholder="0"
                                       class="w-full bg-transparent px-2.5 py-1.5 text-xs sm:text-sm font-mono text-[#1B1B18] text-right focus:outline-none">
                            </div>
                            <span class="text-[9px] font-mono text-[#57574E] block mt-0.5">Per Hari Masuk</span>
                        </div>

                        {{-- 3. Bonus Produksi --}}
                        <div>
                            <label for="input_bonus_produksi" class="block font-mono text-[11px] uppercase tracking-wider text-[#1B1B18] mb-1 font-semibold truncate" title="3. Bonus Produksi">
                                3. Bonus Produksi
                            </label>
                            <div class="flex items-stretch border border-[#DDD5C7] rounded-[2px] bg-[#FAF7F2] focus-within:border-[#1F3D2B] focus-within:ring-1 focus-within:ring-[#1F3D2B] overflow-hidden">
                                <span class="inline-flex items-center px-2.5 py-1.5 bg-[#ECE5DA] border-r border-[#DDD5C7] font-mono text-xs text-[#57574E] font-semibold select-none shrink-0">
                                    Rp
                                </span>
                                <input type="text"
                                       id="input_bonus_produksi"
                                       name="bonus_produksi"
                                       inputmode="numeric"
                                       required
                                       oninput="maskRupiah(this)"
                                       placeholder="0"
                                       class="w-full bg-transparent px-2.5 py-1.5 text-xs sm:text-sm font-mono text-[#1B1B18] text-right focus:outline-none">
                            </div>
                            <span class="text-[9px] font-mono text-[#57574E] block mt-0.5">Insentif Performa</span>
                        </div>
                    </div>

                    {{-- Baris 2: 3 Input (Kerajinan, Tunjangan Kesehatan & Keluarga, Tunjangan BPJS) --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.875rem;">
                        {{-- 4. Kerajinan --}}
                        <div>
                            <label for="input_kerajinan" class="block font-mono text-[11px] uppercase tracking-wider text-[#1B1B18] mb-1 font-semibold truncate" title="4. Kerajinan">
                                4. Kerajinan
                            </label>
                            <div class="flex items-stretch border border-[#DDD5C7] rounded-[2px] bg-[#FAF7F2] focus-within:border-[#1F3D2B] focus-within:ring-1 focus-within:ring-[#1F3D2B] overflow-hidden">
                                <span class="inline-flex items-center px-2.5 py-1.5 bg-[#ECE5DA] border-r border-[#DDD5C7] font-mono text-xs text-[#57574E] font-semibold select-none shrink-0">
                                    Rp
                                </span>
                                <input type="text"
                                       id="input_kerajinan"
                                       name="kerajinan"
                                       inputmode="numeric"
                                       required
                                       oninput="maskRupiah(this)"
                                       placeholder="0"
                                       class="w-full bg-transparent px-2.5 py-1.5 text-xs sm:text-sm font-mono text-[#1B1B18] text-right focus:outline-none">
                            </div>
                            <span class="text-[9px] font-mono text-[#57574E] block mt-0.5">Uang Kerajinan</span>
                        </div>

                        {{-- 5. Tunjangan Kesehatan & Keluarga --}}
                        <div>
                            <label for="input_tunjangan_kesehatan_keluarga" class="block font-mono text-[11px] uppercase tracking-wider text-[#1B1B18] mb-1 font-semibold truncate" title="5. Tunjangan Kesehatan & Keluarga">
                                5. Tunjangan Kes & Keluarga
                            </label>
                            <div class="flex items-stretch border border-[#DDD5C7] rounded-[2px] bg-[#FAF7F2] focus-within:border-[#1F3D2B] focus-within:ring-1 focus-within:ring-[#1F3D2B] overflow-hidden">
                                <span class="inline-flex items-center px-2.5 py-1.5 bg-[#ECE5DA] border-r border-[#DDD5C7] font-mono text-xs text-[#57574E] font-semibold select-none shrink-0">
                                    Rp
                                </span>
                                <input type="text"
                                       id="input_tunjangan_kesehatan_keluarga"
                                       name="tunjangan_kesehatan_keluarga"
                                       inputmode="numeric"
                                       required
                                       oninput="maskRupiah(this)"
                                       placeholder="0"
                                       class="w-full bg-transparent px-2.5 py-1.5 text-xs sm:text-sm font-mono text-[#1B1B18] text-right focus:outline-none">
                            </div>
                            <span class="text-[9px] font-mono text-[#57574E] block mt-0.5">Tunjangan Medis & Keluarga</span>
                        </div>

                        {{-- 6. Tunjangan BPJS --}}
                        <div>
                            <label for="input_tunjangan_bpjs" class="block font-mono text-[11px] uppercase tracking-wider text-[#1B1B18] mb-1 font-semibold truncate" title="6. Tunjangan BPJS">
                                6. Tunjangan BPJS
                            </label>
                            <div class="flex items-stretch border border-[#DDD5C7] rounded-[2px] bg-[#FAF7F2] focus-within:border-[#1F3D2B] focus-within:ring-1 focus-within:ring-[#1F3D2B] overflow-hidden">
                                <span class="inline-flex items-center px-2.5 py-1.5 bg-[#ECE5DA] border-r border-[#DDD5C7] font-mono text-xs text-[#57574E] font-semibold select-none shrink-0">
                                    Rp
                                </span>
                                <input type="text"
                                       id="input_tunjangan_bpjs"
                                       name="tunjangan_bpjs"
                                       inputmode="numeric"
                                       required
                                       oninput="maskRupiah(this)"
                                       placeholder="0"
                                       class="w-full bg-transparent px-2.5 py-1.5 text-xs sm:text-sm font-mono text-[#1B1B18] text-right focus:outline-none">
                            </div>
                            <span class="text-[9px] font-mono text-[#57574E] block mt-0.5">BPJS Ketenagakerjaan & Kes</span>
                        </div>
                    </div>

                    {{-- Simulasi Perhitungan Gaji Pokok + Tunjangan Tetap --}}
                    <div class="p-3 bg-[#EAE4D9] border border-[#DDD5C7] rounded-[2px] font-mono text-xs">
                        <div class="flex justify-between items-center text-[#57574E] text-[11px] mb-1">
                            <span>Total Komponen Tetap (Pokok + Bonus + Kerajinan + Tunjangan):</span>
                            <span id="previewKomponenTetap" class="font-bold text-[#1B1B18]">Rp 0</span>
                        </div>
                        <div class="text-[10px] text-[#57574E]">
                            * Total gaji bulanan akhir akan dihitung otomatis: Total Komponen Tetap + (Jumlah Hari Masuk × Uang Harian).
                        </div>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="pt-3 border-t border-[#DDD5C7] flex items-center justify-end space-x-2">
                        <button type="button"
                                onclick="closeEditGajiModal()"
                                class="px-3.5 py-2 text-xs font-mono text-[#57574E] hover:text-[#1B1B18] border border-[#DDD5C7] rounded-[2px] cursor-pointer">
                            Batal
                        </button>
                        <x-button type="submit" variant="primary" class="py-2 px-4 text-xs font-mono">
                            Simpan Perubahan
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL 2: Rincian Slip Gaji Karyawan (Bisa Cetak) --}}
    <div id="modalSlipGaji"
         class="hidden fixed inset-0 z-50 bg-[#1B1B18]/80 backdrop-blur-xs overflow-y-auto"
         style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; background-color: rgba(27, 27, 24, 0.78); backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px); z-index: 99999; box-sizing: border-box;"
         onclick="closeSlipGajiModal(event)"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modalSlipGajiTitle">
        <div class="min-h-full w-full flex items-center justify-center p-3 sm:p-4 md:p-6"
             style="min-height: 100%; width: 100%; display: flex; align-items: center; justify-content: center; padding: 1rem; box-sizing: border-box;"
             onclick="closeSlipGajiModal(event)">
            <div class="modal-card bg-[#FAF7F2] border border-[#DDD5C7] rounded-[2px] w-full max-w-lg shadow-2xl overflow-hidden my-auto"
                 style="max-width: 36rem; width: 100%; margin: auto; box-sizing: border-box;"
                 onclick="event.stopPropagation()">
                {{-- Header Modal --}}
                <div class="px-5 py-4 border-b border-[#DDD5C7] bg-[#ECE5DA] flex items-center justify-between no-print">
                    <h3 id="modalSlipGajiTitle" class="text-sm font-bold font-mono uppercase tracking-wider text-[#1B1B18]">
                        Slip Gaji Karyawan
                    </h3>
                    <div class="flex items-center space-x-2">
                        <button type="button"
                                onclick="printSlipGaji()"
                                class="inline-flex items-center px-2.5 py-1 text-xs font-mono font-medium border border-[#1F3D2B] bg-[#1F3D2B] text-[#FAF7F2] hover:bg-[#162c1f] rounded-[2px] transition cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            Cetak Slip
                        </button>
                        <button type="button" onclick="closeSlipGajiModal()" class="text-[#57574E] hover:text-[#1B1B18] text-base font-mono cursor-pointer px-1" title="Tutup (Esc)">
                            ✕
                        </button>
                    </div>
                </div>

                {{-- Area Slip Gaji (Target Cetak) --}}
                <div id="printAreaSlipGaji" class="p-6 font-mono text-xs text-[#1B1B18] space-y-4">
                    {{-- Kop Slip Gaji --}}
                    <div class="text-center pb-3 border-b-2 border-[#1B1B18]">
                        <span class="text-base font-extrabold uppercase tracking-tight block">SISTEM ABSENSI & PENGGAJIAN KANTOR</span>
                        <span class="text-xs uppercase tracking-widest text-[#57574E] block">SLIP GAJI BULANAN KARYAWAN</span>
                    </div>

                    {{-- Data Karyawan & Periode --}}
                    <div class="grid grid-cols-2 gap-2 text-xs py-1 border-b border-[#DDD5C7]">
                        <div>
                            <span class="text-[10px] text-[#57574E] block uppercase">Nama Karyawan</span>
                            <strong id="slip_karyawan_nama" class="text-sm text-[#1B1B18] block"></strong>
                            <span id="slip_karyawan_email" class="text-[11px] text-[#57574E] block"></span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-[#57574E] block uppercase">Periode Pembayaran</span>
                            <strong id="slip_periode" class="text-sm text-[#1F3D2B] block"></strong>
                            <span class="text-[10px] text-[#57574E] block">Status: Karyawan</span>
                        </div>
                    </div>

                    {{-- Tabel Rincian Penghasilan --}}
                    <div class="space-y-2 pt-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#57574E] block border-b border-[#DDD5C7] pb-1">
                            Rincian Penghasilan:
                        </span>

                        <div class="space-y-1.5 divide-y divide-[#DDD5C7]">
                            {{-- 1. Gaji Pokok --}}
                            <div class="flex justify-between items-center pt-1.5">
                                <div>
                                    <span class="font-medium text-[#1B1B18]">1. Gaji Pokok</span>
                                    <span class="text-[10px] text-[#57574E] block">Gaji dasar bulanan</span>
                                </div>
                                <span id="slip_gaji_pokok" class="font-bold text-[#1B1B18]"></span>
                            </div>

                            {{-- 2. Uang Harian --}}
                            <div class="flex justify-between items-center pt-1.5">
                                <div>
                                    <span class="font-medium text-[#1B1B18]">2. Uang Harian (Kehadiran)</span>
                                    <span id="slip_uang_harian_desc" class="text-[10px] text-[#57574E] block"></span>
                                </div>
                                <span id="slip_subtotal_harian" class="font-bold text-[#1F3D2B]"></span>
                            </div>

                            {{-- 3. Uang Lembur --}}
                            <div class="flex justify-between items-center pt-1.5">
                                <div>
                                    <span class="font-medium text-[#1B1B18]">3. Uang Lembur (≥ 18:00 WIB)</span>
                                    <span id="slip_lembur_desc" class="text-[10px] text-[#57574E] block"></span>
                                </div>
                                <span id="slip_uang_lembur" class="font-bold text-[#9A5B13]"></span>
                            </div>

                            {{-- 4. Bonus Produksi --}}
                            <div class="flex justify-between items-center pt-1.5">
                                <div>
                                    <span class="font-medium text-[#1B1B18]">4. Bonus Produksi</span>
                                    <span class="text-[10px] text-[#57574E] block">Insentif / performa produksi</span>
                                </div>
                                <span id="slip_bonus_produksi" class="font-bold text-[#1B1B18]"></span>
                            </div>

                            {{-- 5. Kerajinan --}}
                            <div class="flex justify-between items-center pt-1.5">
                                <div>
                                    <span class="font-medium text-[#1B1B18]">5. Kerajinan</span>
                                    <span class="text-[10px] text-[#57574E] block">Uang / insentif kerajinan</span>
                                </div>
                                <span id="slip_kerajinan" class="font-bold text-[#1B1B18]"></span>
                            </div>

                            {{-- 6. Tunjangan Kesehatan & Keluarga --}}
                            <div class="flex justify-between items-center pt-1.5">
                                <div>
                                    <span class="font-medium text-[#1B1B18]">6. Tunjangan Kesehatan & Keluarga</span>
                                    <span class="text-[10px] text-[#57574E] block">Fasilitas tunjangan keluarga & medis</span>
                                </div>
                                <span id="slip_tunjangan_kes" class="font-bold text-[#1B1B18]"></span>
                            </div>

                            {{-- 7. Tunjangan BPJS --}}
                            <div class="flex justify-between items-center pt-1.5">
                                <div>
                                    <span class="font-medium text-[#1B1B18]">7. Tunjangan BPJS</span>
                                    <span class="text-[10px] text-[#57574E] block">BPJS Ketenagakerjaan & Kesehatan</span>
                                </div>
                                <span id="slip_tunjangan_bpjs" class="font-bold text-[#1B1B18]"></span>
                            </div>
                        </div>
                    </div>

                    {{-- Total Bersih (Take Home Pay) --}}
                    <div class="pt-3 border-t-2 border-[#1B1B18] bg-[#EAE4D9] p-3 rounded-[2px] flex justify-between items-center">
                        <div>
                            <span class="text-xs uppercase tracking-wider font-extrabold text-[#1B1B18] block">Total Gaji Diterima</span>
                            <span class="text-[10px] text-[#57574E] block">Take Home Pay</span>
                        </div>
                        <span id="slip_total_gaji" class="text-lg font-extrabold font-mono text-[#1F3D2B]"></span>
                    </div>

                    {{-- Catatan Bawah & Tanda Tangan --}}
                    <div class="pt-4 grid grid-cols-2 gap-4 text-center text-[10px] border-t border-[#DDD5C7] mt-4">
                        <div>
                            <span class="text-[#57574E] block mb-12">Diterima oleh,</span>
                            <strong id="slip_ttd_karyawan" class="block border-t border-[#DDD5C7] pt-1"></strong>
                        </div>
                        <div>
                            <span class="text-[#57574E] block mb-12">Disetujui oleh (Admin / HRD),</span>
                            <strong class="block border-t border-[#DDD5C7] pt-1">{{ auth()->user()->name }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endpush

    @push('scripts')
    <script>
        // Pindahkan elemen modal langsung ke <body> agar terbebas dari overflow/transform layout parent
        function ensureModalInBody(modalId) {
            const el = document.getElementById(modalId);
            if (el && el.parentElement !== document.body) {
                document.body.appendChild(el);
            }
            return el;
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                ensureModalInBody('modalEditGaji');
                ensureModalInBody('modalSlipGaji');
            });
        } else {
            ensureModalInBody('modalEditGaji');
            ensureModalInBody('modalSlipGaji');
        }

        function formatRupiahJs(val) {
            return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
        }

        function maskRupiah(el) {
            let clean = el.value.replace(/\D/g, '');
            if (clean === '') {
                el.value = '0';
            } else {
                el.value = Number(clean).toLocaleString('id-ID');
            }
            recalculateModalTotal();
        }

        function getRawNumber(id) {
            const el = document.getElementById(id);
            if (!el) return 0;
            const clean = el.value.replace(/\D/g, '');
            return parseFloat(clean) || 0;
        }

        function recalculateModalTotal() {
            const pokok = getRawNumber('input_gaji_pokok');
            const bonus = getRawNumber('input_bonus_produksi');
            const kerajinan = getRawNumber('input_kerajinan');
            const kes = getRawNumber('input_tunjangan_kesehatan_keluarga');
            const bpjs = getRawNumber('input_tunjangan_bpjs');

            const tetap = pokok + bonus + kerajinan + kes + bpjs;
            document.getElementById('previewKomponenTetap').textContent = 'Rp ' + Math.round(tetap).toLocaleString('id-ID');
        }

        // Modal Edit Gaji
        function openEditGajiModal(data) {
            const m = ensureModalInBody('modalEditGaji');
            const form = document.getElementById('formEditGaji');
            form.action = "{{ url('admin/karyawan') }}/" + data.id + "/gaji";

            document.getElementById('editKaryawanSub').textContent = data.name + ' (' + data.email + ')';
            document.getElementById('input_gaji_pokok').value = Math.round(data.gaji_pokok || 0).toLocaleString('id-ID');
            document.getElementById('input_uang_harian').value = Math.round(data.uang_harian || 0).toLocaleString('id-ID');
            document.getElementById('input_bonus_produksi').value = Math.round(data.bonus_produksi || 0).toLocaleString('id-ID');
            document.getElementById('input_kerajinan').value = Math.round(data.kerajinan || 0).toLocaleString('id-ID');
            document.getElementById('input_tunjangan_kesehatan_keluarga').value = Math.round(data.tunjangan_kesehatan_keluarga || 0).toLocaleString('id-ID');
            document.getElementById('input_tunjangan_bpjs').value = Math.round(data.tunjangan_bpjs || 0).toLocaleString('id-ID');

            recalculateModalTotal();

            m.classList.remove('hidden');
            m.style.display = 'block';
            m.scrollTop = 0;
            document.body.classList.add('overflow-hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeEditGajiModal(event) {
            if (event && event.target) {
                const card = document.querySelector('#modalEditGaji .modal-card');
                if (card && card.contains(event.target)) {
                    return;
                }
            }
            const m = document.getElementById('modalEditGaji');
            if (m) {
                m.classList.add('hidden');
                m.style.display = 'none';
            }
            document.body.classList.remove('overflow-hidden');
            document.body.style.overflow = '';
        }

        // Sebelum submit, hilangkan titik ribuan agar angka valid dikirim ke backend
        document.getElementById('formEditGaji').addEventListener('submit', function() {
            ['input_gaji_pokok', 'input_uang_harian', 'input_bonus_produksi', 'input_kerajinan', 'input_tunjangan_kesehatan_keluarga', 'input_tunjangan_bpjs'].forEach(function(id) {
                const input = document.getElementById(id);
                if (input) {
                    input.value = input.value.replace(/\D/g, '') || '0';
                }
            });
        });

        // Modal Slip Gaji
        function openSlipGajiModal(data) {
            const m = ensureModalInBody('modalSlipGaji');

            document.getElementById('slip_karyawan_nama').textContent = data.name;
            document.getElementById('slip_karyawan_email').textContent = data.email !== '—' ? data.email : ('@' + data.username);
            document.getElementById('slip_periode').textContent = data.periode;

            document.getElementById('slip_gaji_pokok').textContent = formatRupiahJs(data.gaji_pokok);
            document.getElementById('slip_uang_harian_desc').textContent = data.total_masuk + ' hari dibayar (termasuk izin/sakit) × ' + formatRupiahJs(data.uang_harian);
            document.getElementById('slip_subtotal_harian').textContent = formatRupiahJs(data.subtotal_harian);
            const menitLembur = Number(data.total_menit_lembur || 0);
            document.getElementById('slip_lembur_desc').textContent = menitLembur > 0
                ? menitLembur + ' menit (' + menitLembur + '/60 jam) × ' + formatRupiahJs(data.tarif_lembur_per_jam) + '/jam (Gaji Pokok ÷ 173)'
                : 'Tidak ada lembur (pulang < 18:00)';
            document.getElementById('slip_uang_lembur').textContent = formatRupiahJs(data.uang_lembur);
            document.getElementById('slip_bonus_produksi').textContent = formatRupiahJs(data.bonus_produksi);
            document.getElementById('slip_kerajinan').textContent = formatRupiahJs(data.kerajinan);
            document.getElementById('slip_tunjangan_kes').textContent = formatRupiahJs(data.tunjangan_kesehatan_keluarga);
            document.getElementById('slip_tunjangan_bpjs').textContent = formatRupiahJs(data.tunjangan_bpjs);

            document.getElementById('slip_total_gaji').textContent = formatRupiahJs(data.total_gaji);
            document.getElementById('slip_ttd_karyawan').textContent = data.name;

            m.classList.remove('hidden');
            m.style.display = 'block';
            m.scrollTop = 0;
            document.body.classList.add('overflow-hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeSlipGajiModal(event) {
            if (event && event.target) {
                const card = document.querySelector('#modalSlipGaji .modal-card');
                if (card && card.contains(event.target)) {
                    return;
                }
            }
            const m = document.getElementById('modalSlipGaji');
            if (m) {
                m.classList.add('hidden');
                m.style.display = 'none';
            }
            document.body.classList.remove('overflow-hidden');
            document.body.style.overflow = '';
        }

        function printSlipGaji() {
            window.print();
        }

        // Tutup modal dengan tombol Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeEditGajiModal();
                closeSlipGajiModal();
            }
        });
    </script>
    <style>
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: scale(0.98) translateY(-6px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }
        .modal-card {
            animation: modalFadeIn 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @media print {
            body * {
                visibility: hidden;
            }
            #printAreaSlipGaji, #printAreaSlipGaji * {
                visibility: visible;
            }
            #printAreaSlipGaji {
                position: fixed;
                left: 0;
                top: 0;
                width: 100%;
                background: white;
                color: black;
                padding: 20px;
                border: 1px solid #999;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
    @endpush
</x-layouts.app>

