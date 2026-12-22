<?php

namespace Database\Seeders;

use App\Models\Classification;
use App\Models\Permit;
use App\Models\PermitDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PermitSeeder extends Seeder
{
    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function run(): void
    {
        DB::transaction(function () {
            DB::table('permit_documents')->delete();
            DB::table('classification_permit')->delete();
            Permit::query()->delete();
            DB::table('permit_sequences')->delete();
        });

        Storage::disk('local')->deleteDirectory('permits');

        $year = now()->year;
        $counters = array_fill_keys(array_values(Permit::SITE_CODES), 0);
        $permits = $this->permits();

        foreach ($permits as $data) {
            $siteCode = Permit::SITE_CODES[$data['site']];
            $counters[$siteCode]++;
            $noPermit = sprintf('WP/%03d/%s/%d', $counters[$siteCode], $siteCode, $year);

            $status = $data['status'];
            $submittedAt = $data['submitted_at'] ?? null;
            $closedAt = $data['closed_at'] ?? null;
            $meta = [
                'cancelled_at' => $data['cancelled_at'] ?? null,
                'cancellation_reason' => $data['cancellation_reason'] ?? null,
                'cancellation_signatures' => $data['cancellation_signatures'] ?? null,
                'approval_signatures' => $data['approval_signatures'] ?? null,
                'catatan_revisi' => $data['catatan_revisi'] ?? null,
                'edit_history' => $data['edit_history'] ?? null,
            ];
            $documents = $data['documents'] ?? [];
            $klasifikasi = $data['klasifikasi_pekerjaan'] ?? [];

            unset(
                $data['status'],
                $data['submitted_at'],
                $data['closed_at'],
                $data['cancelled_at'],
                $data['cancellation_reason'],
                $data['cancellation_signatures'],
                $data['approval_signatures'],
                $data['catatan_revisi'],
                $data['edit_history'],
                $data['documents'],
            );

            $createdAt = $submittedAt
                ? Carbon::parse($submittedAt)->subDay()
                : Carbon::now()->subDays(2);

            $permit = Permit::create(array_merge($data, [
                'no_permit' => $noPermit,
                'user_id' => null,
            ]));

            $permit->forceFill(array_merge($meta, [
                'status' => $status,
                'submitted_at' => $submittedAt,
                'closed_at' => $closedAt,
                'created_at' => $createdAt->copy(),
                'updated_at' => $createdAt->copy(),
            ]))->saveQuietly();

            if (! empty($klasifikasi)) {
                $classificationIds = Classification::whereIn('code', $klasifikasi)->pluck('id');
                $permit->classifications()->sync($classificationIds);
            }

            $this->seedDocuments($permit, $documents);
        }

        foreach ($counters as $siteCode => $lastNumber) {
            DB::table('permit_sequences')->updateOrInsert(
                ['site_code' => $siteCode, 'year' => $year],
                ['last_number' => $lastNumber]
            );
        }

        $this->command->info('PermitSeeder: seluruh data permit lama dihapus, ' . count($permits) . ' data permit baru (semua status) berhasil dibuat.');
    }

    private function permits(): array
    {
        return [
            $this->permit([
                'site' => 'Madiun',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Teknik',
                'nama_pekerjaan' => 'Perbaikan Railing Bordes Gedung C',
                'kontraktor' => 'PT Karya Bersih Nusantara',
                'lokasi' => 'Gedung C, Area Produksi',
                'penanggung_jawab' => 'Rahmat Hidayat',
                'telepon' => '081234567811',
                'perusahaan' => 'PT Karya Bersih Nusantara',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(4),
                'status' => 'Draft',
                'klasifikasi_pekerjaan' => ['ketinggian'],
                'daftar_pekerja' => ['engineer' => 1, 'operator' => 2, 'helper' => 3],
                'peralatan_kerja' => [
                    ['alat' => 'Mesin Gerinda', 'jumlah_alat' => '2', 'material' => 'Besi Railing', 'jumlah_material' => '10 batang'],
                    ['alat' => 'Tangga Aluminium', 'jumlah_alat' => '2', 'material' => 'Cat Besi', 'jumlah_material' => '5 liter'],
                ],
                'bahaya_pekerjaan' => ['jatuh_ketinggian', 'terpotong_tertusuk'],
                'tindakan_pencegahan' => ['proteksi_dari_jatuh', 'safety_briefing', 'barikade_polisi'],
                'apd' => ['helm', 'sarung_tangan', 'sepatu', 'tali_sabuk', 'rompi'],
                'submitted_at' => null,
            ]),
            $this->permit([
                'site' => 'Banyuwangi',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Umum',
                'nama_pekerjaan' => 'Penggalian Jalur Drainase Area Parkir Timur',
                'kontraktor' => 'CV Bangun Sejahtera',
                'lokasi' => 'Area Parkir Timur',
                'penanggung_jawab' => 'Agus Setiawan',
                'telepon' => '081234567805',
                'perusahaan' => 'CV Bangun Sejahtera',
                'tanggal_mulai' => Carbon::now()->addDays(3),
                'tanggal_selesai' => Carbon::now()->addDays(6),
                'status' => 'Draft',
                'klasifikasi_pekerjaan' => ['galian'],
                'daftar_pekerja' => ['engineer' => 1, 'operator_alat_berat' => 1, 'helper' => 4],
                'peralatan_kerja' => [
                    ['alat' => 'Excavator Mini', 'jumlah_alat' => '1', 'material' => 'Pipa PVC', 'jumlah_material' => '24 batang'],
                    ['alat' => 'Sekop & Cangkul', 'jumlah_alat' => '6', 'material' => 'Pasir Urug', 'jumlah_material' => '4 m3'],
                ],
                'bahaya_pekerjaan' => ['tanah_longor', 'terperosok', 'tertimpa_material'],
                'tindakan_pencegahan' => ['penopang_galian', 'barikade_polisi', 'rambu_rambu'],
                'apd' => ['helm', 'sepatu', 'rompi', 'sarung_tangan'],
                'submitted_at' => null,
            ]),
            $this->permit([
                'site' => 'Madiun',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Produksi',
                'nama_pekerjaan' => 'Overhaul Rangka Kereta di Gedung Perakitan',
                'kontraktor' => 'PT Sinar Baja Perkasa',
                'lokasi' => 'Gedung Perakitan, Bay 2',
                'penanggung_jawab' => 'Dedi Kurniawan',
                'telepon' => '081234567803',
                'perusahaan' => 'PT Sinar Baja Perkasa',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(5),
                'status' => 'Submitted',
                'klasifikasi_pekerjaan' => ['panas'],
                'daftar_pekerja' => ['engineer' => 1, 'welder' => 3, 'helper' => 2],
                'peralatan_kerja' => [
                    ['alat' => 'Mesin Las SMAW', 'jumlah_alat' => '3', 'material' => 'Elektroda', 'jumlah_material' => '20 kg'],
                    ['alat' => 'Gerinda Tangan', 'jumlah_alat' => '2', 'material' => 'Plat Baja', 'jumlah_material' => '8 lembar'],
                ],
                'bahaya_pekerjaan' => ['percikan_panas', 'bahaya_kebakaran', 'bising'],
                'tindakan_pencegahan' => ['media_penghalang_api', 'penyediaan_pemadam', 'safety_briefing'],
                'apd' => ['helm', 'kaca_mata', 'sarung_tangan', 'baju_pelindung', 'sepatu', 'ear_plug'],
                'submitted_at' => Carbon::now()->subHours(2),
            ]),
            $this->permit([
                'site' => 'Banyuwangi',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Pemeliharaan',
                'nama_pekerjaan' => 'Pembersihan Bak Penampungan Air Proses',
                'kontraktor' => 'CV Ruang Terbatas Teknik',
                'lokasi' => 'Bak Penampungan, Area Utilitas',
                'penanggung_jawab' => 'Hendra Wijaya',
                'telepon' => '081234567807',
                'perusahaan' => 'CV Ruang Terbatas Teknik',
                'tanggal_mulai' => Carbon::now()->addDay(),
                'tanggal_selesai' => Carbon::now()->addDays(3),
                'status' => 'Submitted',
                'klasifikasi_pekerjaan' => ['ruang_terbatas'],
                'daftar_pekerja' => ['engineer' => 1, 'operator' => 2, 'helper' => 2],
                'peralatan_kerja' => [
                    ['alat' => 'Pompa Celup', 'jumlah_alat' => '2', 'material' => 'Bahan Pembersih', 'jumlah_material' => '10 liter'],
                    ['alat' => 'Blower Ventilasi', 'jumlah_alat' => '1', 'material' => 'Selang Air', 'jumlah_material' => '2 roll'],
                ],
                'bahaya_pekerjaan' => ['keracunan_gas', 'kekurangan_oksigen', 'terperosok'],
                'tindakan_pencegahan' => ['pengujian_atmosfer', 'pengawas_luar', 'safety_briefing'],
                'apd' => ['helm', 'masker', 'sarung_tangan', 'sepatu', 'rompi', 'tali_sabuk'],
                'submitted_at' => Carbon::now()->subHours(6),
            ]),
            $this->permit([
                'site' => 'Madiun',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Teknik',
                'nama_pekerjaan' => 'Penggantian Lampu Penerangan Gudang A',
                'kontraktor' => 'CV Cahaya Terang Abadi',
                'lokasi' => 'Gudang A, Area Logistik',
                'penanggung_jawab' => 'Hendra Wijaya',
                'telepon' => '081678901255',
                'perusahaan' => 'CV Cahaya Terang Abadi',
                'tanggal_mulai' => Carbon::now()->addDays(3),
                'tanggal_selesai' => Carbon::now()->addDays(7),
                'status' => 'Review Staff',
                'klasifikasi_pekerjaan' => ['panas', 'ketinggian'],
                'daftar_pekerja' => ['engineer' => 1, 'teknisi_listrik' => 2, 'helper' => 1],
                'peralatan_kerja' => [
                    ['alat' => 'Tangga Aluminium', 'jumlah_alat' => '2', 'material' => 'Lampu LED', 'jumlah_material' => '30 unit'],
                    ['alat' => 'Toolkit Listrik', 'jumlah_alat' => '2', 'material' => 'Kabel NYM', 'jumlah_material' => '100 meter'],
                ],
                'bahaya_pekerjaan' => ['bahaya_aliran_listrik', 'jatuh_ketinggian', 'percikan_panas'],
                'tindakan_pencegahan' => ['proteksi_dari_jatuh', 'sertifikat_kompetensi', 'lockout_tagout'],
                'apd' => ['helm', 'sarung_tangan', 'sepatu', 'tali_sabuk', 'rompi'],
                'submitted_at' => Carbon::now()->subHours(4),
                'edit_history' => [
                    [
                        'by' => 'Agus Purnomo',
                        'role' => 'Staff HSE',
                        'at' => Carbon::now()->subHours(3)->toDateTimeString(),
                        'changes' => [
                            ['label' => 'Lokasi', 'from' => 'Gudang B', 'to' => 'Gudang A, Area Logistik'],
                            ['label' => 'Tanggal Selesai', 'from' => Carbon::now()->addDays(5)->format('d/m/Y'), 'to' => Carbon::now()->addDays(7)->format('d/m/Y')],
                        ],
                    ],
                ],
                'documents' => [
                    ['nama_dokumen' => 'HIRA Pekerjaan Listrik', 'deskripsi' => 'Analisis bahaya dan pengendalian risiko pekerjaan listrik.'],
                    ['nama_dokumen' => 'Sertifikat Kompetensi Teknisi', 'deskripsi' => 'Sertifikat keahlian teknisi listrik.'],
                ],
            ]),
            $this->permit([
                'site' => 'Banyuwangi',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Teknik',
                'nama_pekerjaan' => 'Pemeliharaan Panel Tegangan Menengah Gardu Induk',
                'kontraktor' => 'PT Mitra Listrik Utama',
                'lokasi' => 'Gardu Induk, Area Utilitas',
                'penanggung_jawab' => 'Rizky Ramadhan',
                'telepon' => '081234567804',
                'perusahaan' => 'PT Mitra Listrik Utama',
                'tanggal_mulai' => Carbon::now()->addDays(4),
                'tanggal_selesai' => Carbon::now()->addDays(8),
                'status' => 'Review Staff',
                'klasifikasi_pekerjaan' => ['tegangan_tinggi'],
                'daftar_pekerja' => ['engineer' => 2, 'teknisi_listrik' => 4, 'helper' => 2],
                'peralatan_kerja' => [
                    ['alat' => 'Multimeter & Earth Tester', 'jumlah_alat' => '2 set', 'material' => 'MCB', 'jumlah_material' => '6 unit'],
                    ['alat' => 'Tangga Fiberglass', 'jumlah_alat' => '1', 'material' => 'Kabel NYY', 'jumlah_material' => '50 meter'],
                ],
                'bahaya_pekerjaan' => ['bahaya_aliran_listrik', 'busur_api', 'jatuh_ketinggian'],
                'tindakan_pencegahan' => ['verifikasi_bebas_tegangan', 'lockout_tagout', 'media_penghalang_api'],
                'apd' => ['helm', 'kaca_mata', 'sarung_tangan_isolasi', 'sepatu', 'baju_pelindung'],
                'submitted_at' => Carbon::now()->subDay(),
                'documents' => [
                    ['nama_dokumen' => 'Prosedur LOTO', 'deskripsi' => 'Prosedur Lockout/Tagout panel tegangan menengah.'],
                ],
            ]),
            $this->permit([
                'site' => 'Madiun',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Produksi',
                'nama_pekerjaan' => 'Pengecatan Rangka Kereta Area Finishing',
                'kontraktor' => 'PT Prima Coating Indonesia',
                'lokasi' => 'Area Finishing, Gedung B',
                'penanggung_jawab' => 'Dedi Kurniawan',
                'telepon' => '081456789003',
                'perusahaan' => 'PT Prima Coating Indonesia',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(6),
                'status' => 'Review Manager',
                'klasifikasi_pekerjaan' => ['ruang_terbatas', 'panas'],
                'daftar_pekerja' => ['engineer' => 1, 'painter' => 4, 'helper' => 2],
                'peralatan_kerja' => [
                    ['alat' => 'Spray Gun', 'jumlah_alat' => '3', 'material' => 'Cat Epoxy', 'jumlah_material' => '40 liter'],
                    ['alat' => 'Air Compressor', 'jumlah_alat' => '2', 'material' => 'Thinner', 'jumlah_material' => '10 liter'],
                ],
                'bahaya_pekerjaan' => ['keracunan_gas', 'bahaya_zat_kimia', 'bahaya_kebakaran'],
                'tindakan_pencegahan' => ['ventilasi_ruang', 'penyediaan_pemadam', 'msds_bahan'],
                'apd' => ['helm', 'kaca_mata', 'masker', 'sarung_tangan', 'baju_pelindung', 'sepatu'],
                'apd_lainnya' => 'Respirator cartridge',
                'submitted_at' => Carbon::now()->subDays(2),
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Agus Purnomo',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDay()->toDateTimeString(),
                    ],
                ],
                'documents' => [
                    ['nama_dokumen' => 'MSDS Cat Epoxy', 'deskripsi' => 'Lembar data keselamatan bahan cat epoxy.'],
                    ['nama_dokumen' => 'Sertifikat Personil', 'deskripsi' => 'Sertifikat personil pengecatan.'],
                ],
            ]),
            $this->permit([
                'site' => 'Banyuwangi',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Quality Control',
                'nama_pekerjaan' => 'Pengujian Radiografi Sambungan Las Rangka Kereta',
                'kontraktor' => 'PT Radiografi Nusantara',
                'lokasi' => 'Area Uji Jalur Produksi',
                'penanggung_jawab' => 'Bayu Saputra',
                'telepon' => '081234567808',
                'perusahaan' => 'PT Radiografi Nusantara',
                'tanggal_mulai' => Carbon::now()->addDays(5),
                'tanggal_selesai' => Carbon::now()->addDays(9),
                'status' => 'Review Manager',
                'klasifikasi_pekerjaan' => ['radiasi'],
                'daftar_pekerja' => ['engineer' => 1, 'operator_ndt' => 2, 'helper' => 2],
                'peralatan_kerja' => [
                    ['alat' => 'Sumber Radiasi Gamma', 'jumlah_alat' => '1 unit', 'material' => 'Film Radiografi', 'jumlah_material' => '20 lembar'],
                    ['alat' => 'Survey Meter', 'jumlah_alat' => '2', 'material' => 'Marker', 'jumlah_material' => '2 set'],
                ],
                'bahaya_pekerjaan' => ['paparan_radiasi', 'terpapar_sinar_berbahaya'],
                'tindakan_pencegahan' => ['barikade_radiasi', 'pengawas_luar', 'rambu_rambu'],
                'apd' => ['helm', 'sepatu', 'rompi', 'dosimeter'],
                'bahaya_lainnya' => 'Paparan radiasi pengion',
                'submitted_at' => Carbon::now()->subDays(3),
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Bambang Sutrisno',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(2)->toDateTimeString(),
                    ],
                ],
                'documents' => [
                    ['nama_dokumen' => 'Izin Pemanfaatan Radiasi', 'deskripsi' => 'Dokumen perizinan penggunaan sumber radiasi.'],
                ],
            ]),
            $this->permit([
                'site' => 'Madiun',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Teknik',
                'nama_pekerjaan' => 'Instalasi Jaringan Listrik Panel Distribusi',
                'kontraktor' => 'CV Sinar Teknik Mandiri',
                'lokasi' => 'Ruang Panel Distribusi, Gedung Utama',
                'penanggung_jawab' => 'Andi Prasetya',
                'telepon' => '081345678922',
                'perusahaan' => 'CV Sinar Teknik Mandiri',
                'tanggal_mulai' => Carbon::now()->addDays(6),
                'tanggal_selesai' => Carbon::now()->addDays(10),
                'status' => 'Revision',
                'klasifikasi_pekerjaan' => ['tegangan_tinggi', 'radiasi'],
                'daftar_pekerja' => ['engineer' => 1, 'teknisi_listrik' => 2, 'helper' => 2],
                'peralatan_kerja' => [
                    ['alat' => 'Tangga Fiberglass', 'jumlah_alat' => '1', 'material' => 'Kabel NYY', 'jumlah_material' => '50 meter'],
                    ['alat' => 'Multimeter', 'jumlah_alat' => '2', 'material' => 'MCB', 'jumlah_material' => '6 unit'],
                ],
                'bahaya_pekerjaan' => ['bahaya_aliran_listrik', 'jatuh_ketinggian', 'bahaya_kebakaran'],
                'tindakan_pencegahan' => ['sertifikat_kompetensi', 'proteksi_dari_jatuh', 'media_penghalang_api'],
                'apd' => ['helm', 'sarung_tangan', 'sepatu', 'tali_sabuk', 'baju_pelindung'],
                'submitted_at' => Carbon::now()->subDays(4),
                'catatan_revisi' => 'Lengkapi prosedur LOTO dan tambahkan rambu zona tegangan tinggi pada layout area kerja.',
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Agus Purnomo',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(2)->toDateTimeString(),
                    ],
                ],
            ]),
            $this->permit([
                'site' => 'Banyuwangi',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Umum',
                'nama_pekerjaan' => 'Pemasangan Pipa Air Bawah Tanah Area Workshop',
                'kontraktor' => 'CV Bangun Sejahtera',
                'lokasi' => 'Area Workshop, Jalur Utilitas',
                'penanggung_jawab' => 'Agus Setiawan',
                'telepon' => '081234567805',
                'perusahaan' => 'CV Bangun Sejahtera',
                'tanggal_mulai' => Carbon::now()->addDays(4),
                'tanggal_selesai' => Carbon::now()->addDays(9),
                'status' => 'Revision',
                'klasifikasi_pekerjaan' => ['galian', 'ketinggian'],
                'daftar_pekerja' => ['engineer' => 1, 'operator' => 2, 'helper' => 3],
                'peralatan_kerja' => [
                    ['alat' => 'Excavator Mini', 'jumlah_alat' => '1', 'material' => 'Pipa HDPE', 'jumlah_material' => '30 meter'],
                    ['alat' => 'Scaffolding', 'jumlah_alat' => '2 set', 'material' => 'Pasir Urug', 'jumlah_material' => '3 m3'],
                ],
                'bahaya_pekerjaan' => ['tanah_longor', 'utilitas_bawah_tanah', 'jatuh_ketinggian'],
                'tindakan_pencegahan' => ['pemetaan_utilitas', 'penopang_galian', 'proteksi_dari_jatuh'],
                'apd' => ['helm', 'sepatu', 'rompi', 'sarung_tangan', 'tali_sabuk'],
                'submitted_at' => Carbon::now()->subDays(5),
                'catatan_revisi' => 'Tambahkan hasil pemetaan utilitas bawah tanah dan sketsa penopang galian.',
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Bambang Sutrisno',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(3)->toDateTimeString(),
                    ],
                ],
            ]),
            $this->permit([
                'site' => 'Madiun',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Pemeliharaan',
                'nama_pekerjaan' => 'Pengelasan Rangka Baja Struktur Workshop 2',
                'kontraktor' => 'PT Baja Perkasa Konstruksi',
                'lokasi' => 'Area Fabrikasi, Workshop 2',
                'penanggung_jawab' => 'Joko Susilo',
                'telepon' => '081567890144',
                'perusahaan' => 'PT Baja Perkasa Konstruksi',
                'tanggal_mulai' => Carbon::now()->subDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(4),
                'status' => 'Active',
                'klasifikasi_pekerjaan' => ['panas', 'ketinggian'],
                'daftar_pekerja' => ['engineer' => 1, 'welder' => 3, 'helper' => 3],
                'peralatan_kerja' => [
                    ['alat' => 'Mesin Las SMAW', 'jumlah_alat' => '3', 'material' => 'Elektroda', 'jumlah_material' => '20 kg'],
                    ['alat' => 'Gerinda Tangan', 'jumlah_alat' => '2', 'material' => 'Baja Profil H', 'jumlah_material' => '12 batang'],
                ],
                'bahaya_pekerjaan' => ['percikan_panas', 'bahaya_kebakaran', 'jatuh_ketinggian', 'bising'],
                'tindakan_pencegahan' => ['media_penghalang_api', 'proteksi_dari_jatuh', 'penyediaan_pemadam', 'rambu_rambu'],
                'apd' => ['helm', 'kaca_mata', 'sarung_tangan', 'baju_pelindung', 'sepatu', 'ear_plug', 'tali_sabuk'],
                'submitted_at' => Carbon::now()->subDays(5),
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Agus Purnomo',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(4)->toDateTimeString(),
                    ],
                    [
                        'role' => 'Manager',
                        'name' => 'Dimas Ali Akbar',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(3)->toDateTimeString(),
                    ],
                ],
                'documents' => [
                    ['nama_dokumen' => 'HIRA Pengelasan', 'deskripsi' => 'Analisis bahaya pengelasan rangka baja.'],
                    ['nama_dokumen' => 'Sertifikat Welder', 'deskripsi' => 'Sertifikat kompetensi juru las.'],
                ],
            ]),
            $this->permit([
                'site' => 'Banyuwangi',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Produksi',
                'nama_pekerjaan' => 'Pembersihan dan Inspeksi Tangki T-02',
                'kontraktor' => 'PT Nusa Kimia Persada',
                'lokasi' => 'Tangki T-02, Area Utilitas',
                'penanggung_jawab' => 'Nur Aisyah',
                'telepon' => '081234567806',
                'perusahaan' => 'PT Nusa Kimia Persada',
                'tanggal_mulai' => Carbon::now()->subDays(10),
                'tanggal_selesai' => Carbon::now()->subDays(3),
                'status' => 'Active',
                'klasifikasi_pekerjaan' => ['ruang_terbatas', 'radiasi'],
                'daftar_pekerja' => ['engineer' => 1, 'operator' => 3, 'helper' => 3, 'safety_officer' => 1],
                'peralatan_kerja' => [
                    ['alat' => 'Blower Ventilasi', 'jumlah_alat' => '2', 'material' => 'Bahan Kimia Pembersih', 'jumlah_material' => '50 liter'],
                    ['alat' => 'Gas Detector', 'jumlah_alat' => '2', 'material' => 'APD CBRN', 'jumlah_material' => '4 set'],
                ],
                'bahaya_pekerjaan' => ['keracunan_gas', 'kekurangan_oksigen', 'bahaya_zat_kimia'],
                'tindakan_pencegahan' => ['pengujian_atmosfer', 'pengawas_luar', 'komunikasi_dua_arah', 'safety_briefing'],
                'apd' => ['helm', 'masker', 'sarung_tangan', 'sepatu', 'rompi', 'tali_sabuk'],
                'submitted_at' => Carbon::now()->subDays(12),
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Bambang Sutrisno',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(11)->toDateTimeString(),
                    ],
                    [
                        'role' => 'Manager',
                        'name' => 'Dimas Ali Akbar',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(10)->toDateTimeString(),
                    ],
                ],
                'documents' => [
                    ['nama_dokumen' => 'MSDS Bahan Pembersih', 'deskripsi' => 'Lembar data keselamatan bahan kimia pembersih.'],
                ],
            ]),
            $this->permit([
                'site' => 'Madiun',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Pengadaan',
                'nama_pekerjaan' => 'Fabrikasi dan Erection Tangki Air 20 m3',
                'kontraktor' => 'PT Nusantara Fabrikasi Utama',
                'lokasi' => 'Area Utilitas, Sisi Barat',
                'penanggung_jawab' => 'Hendra Gunawan',
                'telepon' => '081678901005',
                'perusahaan' => 'PT Nusantara Fabrikasi Utama',
                'tanggal_mulai' => Carbon::now()->subDays(18),
                'tanggal_selesai' => Carbon::now()->subDays(10),
                'status' => 'Closed',
                'klasifikasi_pekerjaan' => ['ruang_terbatas'],
                'daftar_pekerja' => ['engineer' => 2, 'welder' => 4, 'fitter' => 2, 'rigger' => 1],
                'peralatan_kerja' => [
                    ['alat' => 'Mesin Las', 'jumlah_alat' => '3', 'material' => 'Pelat Baja', 'jumlah_material' => '20 lembar'],
                    ['alat' => 'Crane', 'jumlah_alat' => '1', 'material' => 'Pipa Support', 'jumlah_material' => '15 batang'],
                ],
                'bahaya_pekerjaan' => ['percikan_panas', 'tertimpa_material', 'terperosok'],
                'tindakan_pencegahan' => ['safety_briefing', 'barikade_polisi', 'pengawas_luar'],
                'apd' => ['helm', 'sepatu', 'kacamata', 'masker', 'sarung_tangan', 'ear_plug', 'baju_pelindung', 'safety_harness'],
                'submitted_at' => Carbon::now()->subDays(20),
                'closed_at' => Carbon::now()->subDays(10),
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Agus Purnomo',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(19)->toDateTimeString(),
                    ],
                    [
                        'role' => 'Manager',
                        'name' => 'Dimas Ali Akbar',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(18)->toDateTimeString(),
                    ],
                ],
            ]),
            $this->permit([
                'site' => 'Banyuwangi',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Teknik',
                'nama_pekerjaan' => 'Perbaikan Sistem Ventilasi Ruang Cat',
                'kontraktor' => 'PT Udara Segar Teknologi',
                'lokasi' => 'Ruang Pengecatan, Gedung B',
                'penanggung_jawab' => 'Slamet Riyadi',
                'telepon' => '081456789033',
                'perusahaan' => 'PT Udara Segar Teknologi',
                'tanggal_mulai' => Carbon::now()->subDays(24),
                'tanggal_selesai' => Carbon::now()->subDays(15),
                'status' => 'Closed',
                'klasifikasi_pekerjaan' => ['ketinggian'],
                'daftar_pekerja' => ['engineer' => 1, 'mekanik' => 2, 'helper' => 2],
                'peralatan_kerja' => [
                    ['alat' => 'Blower Industri', 'jumlah_alat' => '1', 'material' => 'Ducting', 'jumlah_material' => '8 meter'],
                    ['alat' => 'Bor Listrik', 'jumlah_alat' => '2', 'material' => 'Baut & Mur', 'jumlah_material' => '1 box'],
                ],
                'bahaya_pekerjaan' => ['keracunan_gas', 'bahaya_zat_kimia', 'terpotong_tertusuk'],
                'tindakan_pencegahan' => ['safety_briefing', 'jalur_evakuasi', 'penyediaan_pemadam'],
                'apd' => ['helm', 'kaca_mata', 'sarung_tangan', 'sepatu', 'rompi'],
                'submitted_at' => Carbon::now()->subDays(26),
                'closed_at' => Carbon::now()->subDays(15),
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Bambang Sutrisno',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(25)->toDateTimeString(),
                    ],
                    [
                        'role' => 'Manager',
                        'name' => 'Dimas Ali Akbar',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(24)->toDateTimeString(),
                    ],
                ],
            ]),
            $this->permit([
                'site' => 'Madiun',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Logistik',
                'nama_pekerjaan' => 'Bongkar Muat Material Baja di Gudang Logistik',
                'kontraktor' => 'PT Bahari Selatan Logistik',
                'lokasi' => 'Gudang Logistik, Dermaga Bongkar',
                'penanggung_jawab' => 'Nur Aisyah',
                'telepon' => '081345678902',
                'perusahaan' => 'PT Bahari Selatan Logistik',
                'tanggal_mulai' => Carbon::now()->subDays(5),
                'tanggal_selesai' => Carbon::now()->addDays(2),
                'status' => 'Cancelled',
                'klasifikasi_pekerjaan' => ['panas', 'ruang_terbatas'],
                'daftar_pekerja' => ['engineer' => 1, 'operator_forklift' => 2, 'helper' => 3],
                'peralatan_kerja' => [
                    ['alat' => 'Forklift 3 Ton', 'jumlah_alat' => '1 unit', 'material' => 'Baja Ringan', 'jumlah_material' => '5 ton'],
                    ['alat' => 'Hand Pallet', 'jumlah_alat' => '2 unit', 'material' => 'Kayu Pengganjal', 'jumlah_material' => '10 buah'],
                ],
                'bahaya_pekerjaan' => ['tertimpa_material', 'terperosok', 'bahaya_kebakaran'],
                'tindakan_pencegahan' => ['barikade_polisi', 'safety_briefing', 'penyediaan_pemadam'],
                'apd' => ['helm', 'sepatu', 'rompi', 'sarung_tangan'],
                'submitted_at' => Carbon::now()->subDays(7),
                'cancelled_at' => Carbon::now()->subDays(4),
                'cancellation_reason' => 'Pekerjaan dibatalkan karena perubahan jadwal pengiriman material dari pemasok.',
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Agus Purnomo',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(6)->toDateTimeString(),
                    ],
                    [
                        'role' => 'Manager',
                        'name' => 'Dimas Ali Akbar',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(5)->toDateTimeString(),
                    ],
                ],
                'cancellation_signatures' => [
                    [
                        'role' => 'HSE (Manager)',
                        'name' => 'Dimas Ali Akbar',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDays(4)->toDateTimeString(),
                        'ip' => '127.0.0.1',
                    ],
                ],
            ]),
            $this->permit([
                'site' => 'Banyuwangi',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Teknik',
                'nama_pekerjaan' => 'Pengelasan Support Panel Listrik Area Produksi',
                'kontraktor' => 'CV Sinar Mandiri Teknik',
                'lokasi' => 'Area Produksi, Gedung Utama',
                'penanggung_jawab' => 'Agus Setiawan',
                'telepon' => '081567890104',
                'perusahaan' => 'CV Sinar Mandiri Teknik',
                'tanggal_mulai' => Carbon::now(),
                'tanggal_selesai' => Carbon::now()->addDays(5),
                'status' => 'Cancelled',
                'klasifikasi_pekerjaan' => ['tegangan_tinggi', 'radiasi'],
                'daftar_pekerja' => ['engineer' => 1, 'teknisi_listrik' => 2, 'helper' => 2],
                'peralatan_kerja' => [
                    ['alat' => 'Mesin Las Listrik', 'jumlah_alat' => '2', 'material' => 'Elektroda', 'jumlah_material' => '10 kg'],
                    ['alat' => 'Multimeter', 'jumlah_alat' => '1', 'material' => 'Bracket Besi', 'jumlah_material' => '20 buah'],
                ],
                'bahaya_pekerjaan' => ['bahaya_aliran_listrik', 'percikan_panas', 'paparan_radiasi'],
                'tindakan_pencegahan' => ['lockout_tagout', 'media_penghalang_api', 'safety_briefing'],
                'apd' => ['helm', 'kaca_mata', 'sarung_tangan', 'sepatu', 'baju_pelindung'],
                'submitted_at' => Carbon::now()->subDays(2),
                'cancelled_at' => Carbon::now()->subDay(),
                'cancellation_reason' => 'Pekerjaan dihentikan karena cuaca ekstrem dan area kerja tergenang air.',
                'approval_signatures' => [
                    [
                        'role' => 'Staff',
                        'name' => 'Bambang Sutrisno',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDay()->subHours(6)->toDateTimeString(),
                    ],
                ],
                'cancellation_signatures' => [
                    [
                        'role' => 'Pemohon (Publik)',
                        'name' => 'Agus Setiawan',
                        'signature' => self::SIGNATURE,
                        'date' => Carbon::now()->subDay()->toDateTimeString(),
                        'ip' => '127.0.0.1',
                    ],
                ],
            ]),
        ];
    }

    private function permit(array $data): array
    {
        return array_merge([
            'site' => 'Madiun',
            'tipe' => 'Internal',
            'divisi_pengaju' => 'Divisi Teknik',
            'nama_pekerjaan' => 'Pekerjaan Umum',
            'kontraktor' => 'PT Contoh Kontraktor',
            'lokasi' => 'Area Produksi',
            'penanggung_jawab' => 'Penanggung Jawab',
            'telepon' => '081234567890',
            'perusahaan' => 'PT Contoh Kontraktor',
            'tanggal_mulai' => Carbon::now()->addDays(2),
            'tanggal_selesai' => Carbon::now()->addDays(5),
            'status' => 'Review Staff',
            'klasifikasi_pekerjaan' => ['panas'],
            'daftar_pekerja' => ['engineer' => 1, 'operator' => 1, 'helper' => 2],
            'peralatan_kerja' => [
                ['alat' => 'Peralatan Kerja Standar', 'jumlah_alat' => '1 set', 'material' => 'Material Kerja', 'jumlah_material' => '1 set'],
            ],
            'bahaya_pekerjaan' => ['terperosok'],
            'tindakan_pencegahan' => ['safety_briefing'],
            'apd' => ['helm', 'sepatu', 'rompi', 'sarung_tangan'],
            'bahaya_lainnya' => null,
            'pencegahan_lainnya' => null,
            'apd_lainnya' => null,
            'tanda_tangan' => self::SIGNATURE,
            'submitted_at' => Carbon::now()->subHours(6),
            'closed_at' => null,
        ], $data);
    }

    private function seedDocuments(Permit $permit, array $documents): void
    {
        foreach ($documents as $document) {
            $nama = $document['nama_dokumen'];
            $slug = Str::slug($nama) ?: 'dokumen';
            $path = 'permits/' . $permit->id . '/' . $slug . '.pdf';

            $pdf = Pdf::loadHTML(
                '<h1 style="font-family: sans-serif; font-size: 18px;">' . e($nama) . '</h1>' .
                '<p style="font-family: sans-serif; font-size: 12px;">Dokumen contoh untuk ' . e($permit->no_permit) . '</p>' .
                '<p style="font-family: sans-serif; font-size: 12px;">Pekerjaan: ' . e($permit->nama_pekerjaan) . '</p>'
            )->output();

            Storage::disk('local')->put($path, $pdf);

            PermitDocument::updateOrCreate(
                ['permit_id' => $permit->id, 'nama_dokumen' => $nama],
                [
                    'deskripsi' => $document['deskripsi'] ?? null,
                    'file_path' => $path,
                    'file_type' => 'pdf',
                    'file_size' => strlen($pdf),
                ]
            );
        }
    }
}
