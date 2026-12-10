<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PermitSeeder extends Seeder
{
    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function run(): void
    {
        // Ambil user divisi (pemilik / pengaju permit)
        $divisi = User::where('role', 'divisi')->first();

        if (! $divisi) {
            $this->command->warn('User dengan role "divisi" tidak ditemukan. Jalankan UserSeeder terlebih dahulu.');
            return;
        }

        DB::transaction(function () use ($divisi) {
            // Hapus seluruh data pengajuan permit yang sudah ada.
            DB::table('permit_documents')->delete();
            DB::table('classification_permit')->delete();
            Permit::query()->delete();
            DB::table('permit_sequences')->delete();
        });

        $year = now()->year;

        $permits = [
            [
                'no_permit'             => sprintf('WP/001/INKA-MDN/%d', $year),
                'site'                  => 'Madiun',
                'tipe'                  => 'Internal',
                'divisi_pengaju'        => 'Divisi Teknik',
                'nama_pekerjaan'        => 'Pembersihan Area Produksi Gedung C',
                'kontraktor'            => 'PT Karya Bersih Nusantara',
                'lokasi'                => 'Gedung C, Area Produksi',
                'penanggung_jawab'      => 'Rahmat Hidayat',
                'telepon'               => '081234567811',
                'perusahaan'            => 'PT Karya Bersih Nusantara',
                'tanggal_mulai'         => Carbon::now()->addDays(3),
                'tanggal_selesai'       => Carbon::now()->addDays(6),
                'status'                => 'Draft',
                'klasifikasi_pekerjaan' => ['ruang_terbatas'],
                'daftar_pekerja'        => ['engineer' => 1, 'operator' => 2, 'helper' => 4],
                'peralatan_kerja'       => [
                    ['alat' => 'Vacuum Cleaner Industri', 'jumlah_alat' => '2', 'material' => 'Cleaner', 'jumlah_material' => '5 liter'],
                    ['alat' => 'Gerobak Sampah', 'jumlah_alat' => '3', 'material' => 'Kantong Sampah', 'jumlah_material' => '10 roll'],
                ],
                'bahaya_pekerjaan'      => ['lantai_licin', 'menghasilkan_debu', 'terperosok'],
                'tindakan_pencegahan'   => ['rambu_rambu', 'safety_briefing', 'barikade_polisi'],
                'apd'                   => ['helm', 'sarung_tangan', 'sepatu', 'rompi', 'kaca_mata_debu'],
                'submitted_at'          => null,
            ],
            [
                'no_permit'             => sprintf('WP/001/INKA-BWI/%d', $year),
                'site'                  => 'Banyuwangi',
                'tipe'                  => 'Internal',
                'divisi_pengaju'        => 'Divisi Teknik',
                'nama_pekerjaan'        => 'Instalasi Jaringan Listrik Panel Distribusi',
                'kontraktor'            => 'CV Sinar Teknik Mandiri',
                'lokasi'                => 'Ruang Panel Distribusi, Gedung Utama',
                'penanggung_jawab'      => 'Andi Prasetya',
                'telepon'               => '081345678922',
                'perusahaan'            => 'CV Sinar Teknik Mandiri',
                'tanggal_mulai'         => Carbon::now()->addDays(2),
                'tanggal_selesai'       => Carbon::now()->addDays(5),
                'status'                => 'Review Staff',
                'klasifikasi_pekerjaan' => ['tegangan_tinggi'],
                'daftar_pekerja'        => ['engineer' => 1, 'teknisi_listrik' => 2, 'helper' => 2],
                'peralatan_kerja'       => [
                    ['alat' => 'Tangga Fiberglass', 'jumlah_alat' => '1', 'material' => 'Kabel NYY', 'jumlah_material' => '50 meter'],
                    ['alat' => 'Multimeter', 'jumlah_alat' => '2', 'material' => 'MCB', 'jumlah_material' => '6 unit'],
                ],
                'bahaya_pekerjaan'      => ['bahaya_aliran_listrik', 'jatuh_ketinggian', 'bahaya_kebakaran'],
                'tindakan_pencegahan'   => ['sertifikat_kompetensi', 'proteksi_dari_jatuh', 'media_penghalang_api'],
                'apd'                   => ['helm', 'sarung_tangan', 'sepatu', 'tali_sabuk', 'baju_pelindung'],
                'submitted_at'          => Carbon::now()->subHours(3),
            ],
            [
                'no_permit'             => sprintf('WP/002/INKA-MDN/%d', $year),
                'site'                  => 'Madiun',
                'tipe'                  => 'Internal',
                'divisi_pengaju'        => 'Divisi Teknik',
                'nama_pekerjaan'        => 'Perbaikan Sistem Ventilasi Ruang Cat',
                'kontraktor'            => 'PT Udara Segar Teknologi',
                'lokasi'                => 'Ruang Pengecatan, Gedung B',
                'penanggung_jawab'      => 'Slamet Riyadi',
                'telepon'               => '081456789033',
                'perusahaan'            => 'PT Udara Segar Teknologi',
                'tanggal_mulai'         => Carbon::now()->addDays(1),
                'tanggal_selesai'       => Carbon::now()->addDays(4),
                'status'                => 'Review Manager',
                'klasifikasi_pekerjaan' => ['ruang_terbatas'],
                'daftar_pekerja'        => ['engineer' => 1, 'mekanik' => 2, 'helper' => 2],
                'peralatan_kerja'       => [
                    ['alat' => 'Blower Industri', 'jumlah_alat' => '1', 'material' => 'Ducting', 'jumlah_material' => '8 meter'],
                    ['alat' => 'Bor Listrik', 'jumlah_alat' => '2', 'material' => 'Baut & Mur', 'jumlah_material' => '1 box'],
                ],
                'bahaya_pekerjaan'      => ['keracunan_gas', 'bahaya_zat_kimia', 'terpotong_tertusuk'],
                'tindakan_pencegahan'   => ['safety_briefing', 'jalur_evakuasi', 'penyediaan_pemadam'],
                'apd'                   => ['helm', 'kaca_mata', 'sarung_tangan', 'sepatu', 'rompi'],
                'submitted_at'          => Carbon::now()->subDay(),
                'approval_signatures'   => [
                    [
                        'role'      => 'Safety Officer',
                        'name'      => 'Agus Purnomo',
                        'signature' => self::SIGNATURE,
                        'date'      => Carbon::now()->subHours(8)->toDateTimeString(),
                    ],
                ],
            ],
            [
                'no_permit'             => sprintf('WP/002/INKA-BWI/%d', $year),
                'site'                  => 'Banyuwangi',
                'tipe'                  => 'Internal',
                'divisi_pengaju'        => 'Divisi Teknik',
                'nama_pekerjaan'        => 'Pengelasan Rangka Baja Struktur',
                'kontraktor'            => 'PT Baja Perkasa Konstruksi',
                'lokasi'                => 'Area Fabrikasi, Workshop 2',
                'penanggung_jawab'      => 'Joko Susilo',
                'telepon'               => '081567890144',
                'perusahaan'            => 'PT Baja Perkasa Konstruksi',
                'tanggal_mulai'         => Carbon::now()->subDays(2),
                'tanggal_selesai'       => Carbon::now()->addDays(4),
                'status'                => 'Active',
                'klasifikasi_pekerjaan' => ['panas', 'ketinggian'],
                'daftar_pekerja'        => ['engineer' => 1, 'welder' => 3, 'helper' => 3],
                'peralatan_kerja'       => [
                    ['alat' => 'Mesin Las SMAW', 'jumlah_alat' => '3', 'material' => 'Elektroda', 'jumlah_material' => '20 kg'],
                    ['alat' => 'Gerinda Tangan', 'jumlah_alat' => '2', 'material' => 'Baja Profil H', 'jumlah_material' => '12 batang'],
                ],
                'bahaya_pekerjaan'      => ['percikan_panas', 'bahaya_kebakaran', 'jatuh_ketinggian', 'bising'],
                'tindakan_pencegahan'   => ['media_penghalang_api', 'proteksi_dari_jatuh', 'penyediaan_pemadam', 'rambu_rambu'],
                'apd'                   => ['helm', 'kaca_mata', 'sarung_tangan', 'baju_pelindung', 'sepatu', 'ear_plug', 'tali_sabuk'],
                'submitted_at'          => Carbon::now()->subDays(5),
                'approval_signatures'   => [
                    [
                        'role'      => 'Safety Officer',
                        'name'      => 'Agus Purnomo',
                        'signature' => self::SIGNATURE,
                        'date'      => Carbon::now()->subDays(4)->toDateTimeString(),
                    ],
                    [
                        'role'      => 'Manager',
                        'name'      => 'Dimas Ali Akbar',
                        'signature' => self::SIGNATURE,
                        'date'      => Carbon::now()->subDays(3)->toDateTimeString(),
                    ],
                ],
            ],
            [
                'no_permit'             => sprintf('WP/003/INKA-MDN/%d', $year),
                'site'                  => 'Madiun',
                'tipe'                  => 'Internal',
                'divisi_pengaju'        => 'Divisi Teknik',
                'nama_pekerjaan'        => 'Penggantian Lampu Penerangan Gudang',
                'kontraktor'            => 'CV Cahaya Terang Abadi',
                'lokasi'                => 'Gudang A, Area Logistik',
                'penanggung_jawab'      => 'Hendra Wijaya',
                'telepon'               => '081678901255',
                'perusahaan'            => 'CV Cahaya Terang Abadi',
                'tanggal_mulai'         => Carbon::now()->subDays(10),
                'tanggal_selesai'       => Carbon::now()->subDays(6),
                'status'                => 'Closed',
                'klasifikasi_pekerjaan' => ['ketinggian'],
                'daftar_pekerja'        => ['engineer' => 1, 'teknisi_listrik' => 2, 'helper' => 1],
                'peralatan_kerja'       => [
                    ['alat' => 'Tangga Aluminium', 'jumlah_alat' => '2', 'material' => 'Lampu LED', 'jumlah_material' => '30 unit'],
                    ['alat' => 'Toolkit Listrik', 'jumlah_alat' => '2', 'material' => 'Kabel NYM', 'jumlah_material' => '100 meter'],
                ],
                'bahaya_pekerjaan'      => ['bahaya_aliran_listrik', 'jatuh_ketinggian', 'penerangan_kurang'],
                'tindakan_pencegahan'   => ['proteksi_dari_jatuh', 'tangga_penyangga_kuat', 'sertifikat_kompetensi'],
                'apd'                   => ['helm', 'sarung_tangan', 'sepatu', 'tali_sabuk', 'rompi'],
                'submitted_at'          => Carbon::now()->subDays(12),
                'closed_at'             => Carbon::now()->subDays(6),
                'approval_signatures'   => [
                    [
                        'role'      => 'Safety Officer',
                        'name'      => 'Agus Purnomo',
                        'signature' => self::SIGNATURE,
                        'date'      => Carbon::now()->subDays(11)->toDateTimeString(),
                    ],
                    [
                        'role'      => 'Manager',
                        'name'      => 'Dimas Ali Akbar',
                        'signature' => self::SIGNATURE,
                        'date'      => Carbon::now()->subDays(10)->toDateTimeString(),
                    ],
                ],
            ],
        ];

        foreach ($permits as $permitData) {
            $status = $permitData['status'];
            $submittedAt = $permitData['submitted_at'];
            $closedAt = $permitData['closed_at'] ?? null;
            $signatures = $permitData['approval_signatures'] ?? null;
            $klasifikasi = $permitData['klasifikasi_pekerjaan'] ?? [];
            $createdAt = $submittedAt
                ? Carbon::parse($submittedAt)->subDay()
                : Carbon::now()->subDay();
            unset(
                $permitData['status'],
                $permitData['submitted_at'],
                $permitData['closed_at'],
                $permitData['approval_signatures'],
            );

            $permit = Permit::create(array_merge($permitData, [
                'user_id' => $divisi->id,
            ]));

            $permit->forceFill([
                'status'              => $status,
                'submitted_at'        => $submittedAt,
                'closed_at'           => $closedAt,
                'approval_signatures' => $signatures,
                'created_at'          => $createdAt->copy(),
                'updated_at'          => $createdAt->copy(),
            ])->saveQuietly();

            if (! empty($klasifikasi)) {
                $classificationIds = \App\Models\Classification::whereIn('code', $klasifikasi)->pluck('id');
                $permit->classifications()->sync($classificationIds);
            }
        }

        // Sinkronkan counter nomor permit per site agar pengajuan baru tidak bentrok.
        foreach (['INKA-MDN' => 3, 'INKA-BWI' => 2] as $siteCode => $lastNumber) {
            DB::table('permit_sequences')->updateOrInsert(
                ['site_code' => $siteCode, 'year' => $year],
                ['last_number' => $lastNumber]
            );
        }

        $this->command->info('PermitSeeder: seluruh data permit lama dihapus, ' . count($permits) . ' data permit baru berhasil dibuat.');
    }
}
