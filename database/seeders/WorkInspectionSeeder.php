<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\WorkInspection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorkInspectionSeeder extends Seeder
{
    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private const NA_ITEMS = [
        'tanda_radiasi',
        'monitor_radiasi',
        'perisai_radiasi',
        'pengujian_atmosfer',
        'pengawas_luar',
        'komunikasi_dua_arah',
        'pemutusan_listrik',
        'verifikasi_bebas_tegangan',
        'zona_tegangan_tinggi',
        'isolasi_listrik',
        'lockout_tagout',
        'penopang_galian',
        'alat_berat',
        'alat_potong',
        'pengosongan_pipa',
        'utilitas_bawah_tanah',
        'tanah_stabil',
    ];

    public function run(): void
    {
        DB::table('work_inspections')->delete();

        $managerId = User::where('role', 'manager')->value('id');
        $managerName = 'Dimas Ali Akbar';

        foreach ($this->inspections() as $data) {
            $answers = $this->answers($data['na'] ?? self::NA_ITEMS, $data['nok'] ?? []);

            unset($data['na'], $data['nok']);

            WorkInspection::updateOrCreate(
                ['no_periksa' => $data['no_periksa']],
                array_merge($data, [
                    'answers' => $answers,
                    'tanda_tangan' => in_array($data['status'], [WorkInspection::STATUS_APPROVED, WorkInspection::STATUS_REJECTED], true)
                        ? self::SIGNATURE
                        : '',
                    'staff_signature' => self::SIGNATURE,
                    'manager_nama' => in_array($data['status'], [WorkInspection::STATUS_APPROVED, WorkInspection::STATUS_REJECTED], true)
                        ? $managerName
                        : null,
                    'reviewed_by' => in_array($data['status'], [WorkInspection::STATUS_APPROVED, WorkInspection::STATUS_REJECTED], true)
                        ? $managerId
                        : null,
                ])
            );
        }

        $this->command->info('WorkInspectionSeeder: seluruh data lama dihapus, 4 daftar periksa izin berhasil dibuat (menunggu, review manager, disetujui, ditolak).');
    }

    private function answers(array $na, array $nok): array
    {
        $answers = [];

        foreach (array_keys(WorkInspection::ITEMS) as $key) {
            if (in_array($key, $nok, true)) {
                $answers[$key] = 'nok';
            } elseif (in_array($key, $na, true)) {
                $answers[$key] = 'na';
            } else {
                $answers[$key] = 'ok';
            }
        }

        return $answers;
    }

    private function inspections(): array
    {
        return [
            [
                'no_periksa' => 'DP/001/INKA-MDN/' . date('Y'),
                'tanggal_terbit' => now()->subDay()->toDateString(),
                'site' => 'Madiun',
                'otorisasi' => 'Area Produksi',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Produksi',
                'nama_pekerjaan' => 'Pemeriksaan Jalur Evakuasi dan APAR Area Press Shop',
                'kontraktor' => 'PT INKA (Persero)',
                'jenis_peralatan' => 'Alat ukur dan troli',
                'material' => 'Rambu keselamatan dan APAR',
                'lokasi' => 'Area Press Shop, Gedung 1',
                'telepon' => '-',
                'tanggal_mulai' => now()->subDay()->toDateString(),
                'petugas_pemeriksa' => 'Agus Purnomo',
                'catatan_tambahan' => null,
                'catatan_tambahan_hasil' => null,
                'loto_nama' => null,
                'loto_tanggal' => null,
                'loto_jam' => null,
                'supervisor_nama' => null,
                'supervisor_tanggal' => null,
                'supervisor_jam' => null,
                'safety_officer_nama' => 'Agus Purnomo',
                'status' => WorkInspection::STATUS_PENDING,
                'submitted_at' => now()->subDay(),
                'reviewed_at' => null,
                'rejection_reason' => null,
            ],
            [
                'no_periksa' => 'DP/001/INKA-BWI/' . date('Y'),
                'tanggal_terbit' => now()->subHours(6)->toDateString(),
                'site' => 'Banyuwangi',
                'otorisasi' => 'Area Fabrikasi',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Teknik',
                'nama_pekerjaan' => 'Daftar Periksa Pekerjaan Pengelasan Rangka Baja',
                'kontraktor' => 'PT Sinar Baja Perkasa',
                'jenis_peralatan' => 'Mesin las, gerinda, dan alat potong',
                'material' => 'Plat baja dan elektroda',
                'lokasi' => 'Area Fabrikasi, Gedung 2',
                'telepon' => '081234567803',
                'tanggal_mulai' => now()->subHours(6)->toDateString(),
                'petugas_pemeriksa' => 'Bambang Sutrisno',
                'catatan_tambahan' => 'Perisai las pada dua unit mesin las sudah retak dan perlu diganti sebelum pekerjaan dimulai.',
                'catatan_tambahan_hasil' => 'nok',
                'loto_nama' => null,
                'loto_tanggal' => null,
                'loto_jam' => null,
                'supervisor_nama' => 'Joko Santoso',
                'supervisor_tanggal' => now()->subHours(6)->toDateString(),
                'supervisor_jam' => '08:30',
                'safety_officer_nama' => 'Bambang Sutrisno',
                'status' => WorkInspection::STATUS_REVIEW_MANAGER,
                'submitted_at' => now()->subHours(6),
                'reviewed_at' => null,
                'rejection_reason' => null,
                'na' => array_merge(self::NA_ITEMS, ['alat_potong']),
                'nok' => ['alat_potong'],
            ],
            [
                'no_periksa' => 'DP/002/INKA-MDN/' . date('Y'),
                'tanggal_terbit' => now()->subDays(5)->toDateString(),
                'site' => 'Madiun',
                'otorisasi' => 'Area Utilitas',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Umum',
                'nama_pekerjaan' => 'Daftar Periksa Pembersihan dan Inspeksi Tangki Air T-02',
                'kontraktor' => 'PT Nusa Kimia Persada',
                'jenis_peralatan' => 'Pompa, selang, dan alat pembersih',
                'material' => 'Bahan kimia pembersih',
                'lokasi' => 'Tangki T-02, Area Utilitas',
                'telepon' => '081234567806',
                'tanggal_mulai' => now()->subDays(5)->toDateString(),
                'petugas_pemeriksa' => 'Agus Purnomo',
                'catatan_tambahan' => 'Pengujian atmosfer wajib diulang setiap pergantian shift.',
                'catatan_tambahan_hasil' => 'ok',
                'loto_nama' => 'Slamet Riyadi',
                'loto_tanggal' => now()->subDays(5)->toDateString(),
                'loto_jam' => '07:45',
                'supervisor_nama' => 'Joko Santoso',
                'supervisor_tanggal' => now()->subDays(5)->toDateString(),
                'supervisor_jam' => '08:00',
                'safety_officer_nama' => 'Agus Purnomo',
                'status' => WorkInspection::STATUS_APPROVED,
                'submitted_at' => now()->subDays(5),
                'reviewed_at' => now()->subDays(4),
                'rejection_reason' => null,
                'na' => array_merge(self::NA_ITEMS, ['tanda_radiasi', 'perisai_radiasi', 'pengawas_luar', 'pemutusan_listrik', 'verifikasi_bebas_tegangan', 'zona_tegangan_tinggi', 'isolasi_listrik', 'lockout_tagout']),
            ],
            [
                'no_periksa' => 'DP/002/INKA-BWI/' . date('Y'),
                'tanggal_terbit' => now()->subDays(3)->toDateString(),
                'site' => 'Banyuwangi',
                'otorisasi' => 'Area Parkir Timur',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Umum',
                'nama_pekerjaan' => 'Daftar Periksa Pekerjaan Penggalian Jalur Drainase',
                'kontraktor' => 'CV Bangun Sejahtera',
                'jenis_peralatan' => 'Excavator dan alat tangan',
                'material' => 'Pipa PVC dan pasir urug',
                'lokasi' => 'Area Parkir Timur',
                'telepon' => '081234567805',
                'tanggal_mulai' => now()->subDays(3)->toDateString(),
                'petugas_pemeriksa' => 'Bambang Sutrisno',
                'catatan_tambahan' => 'Jalur evakuasi terhalang material galian dan penopang dinding galian belum terpasang.',
                'catatan_tambahan_hasil' => 'nok',
                'loto_nama' => null,
                'loto_tanggal' => null,
                'loto_jam' => null,
                'supervisor_nama' => 'Joko Santoso',
                'supervisor_tanggal' => now()->subDays(3)->toDateString(),
                'supervisor_jam' => '08:15',
                'safety_officer_nama' => 'Bambang Sutrisno',
                'status' => WorkInspection::STATUS_REJECTED,
                'submitted_at' => now()->subDays(3),
                'reviewed_at' => now()->subDays(2),
                'rejection_reason' => 'Jalur evakuasi masih terhalang material dan penopang dinding galian belum sesuai standar. Mohon diperbaiki dan ajukan ulang sebelum pekerjaan dimulai.',
                'na' => array_merge(self::NA_ITEMS, ['tanda_radiasi', 'monitor_radiasi', 'perisai_radiasi', 'pengujian_atmosfer', 'pengawas_luar', 'komunikasi_dua_arah', 'pemutusan_listrik', 'verifikasi_bebas_tegangan', 'zona_tegangan_tinggi', 'isolasi_listrik', 'lockout_tagout', 'alat_potong']),
                'nok' => ['jalur_evakuasi', 'penopang_galian', 'tanda_bahaya'],
            ],
        ];
    }
}
