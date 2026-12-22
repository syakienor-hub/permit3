<?php

namespace Database\Seeders;

use App\Models\Contractor;
use App\Models\ContractorDocument;
use App\Models\HsePlan;
use App\Models\HsePlanDocument;
use App\Models\User;
use App\Services\HsePlanPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContractorSeeder extends Seeder
{
    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAPAAAABGCAYAAADyxhn6AAAACXBIWXMAAA7EAAAOxAGVKw4bAAACkUlEQVR4nO3d3XHjIBQGUHtnu0gf6SbVuRv34TqyT5nNJDjRzwUucM5rJgJx+UYIyfblAgAAAAAAAAAAAAAAAAAAAIS79u4AtPTy+vb+098f99tQmRiqs7DXb4F95nG/XV9e396zBzp15+Coo8EtyRzitB2DI84ukZ/9f9YQp+wU7PFTaI8G7+sxsy6pU3UG9qp9xSwdP1OI03QE9moVrswhTtEJ2Ku0xG3ZXos2t+jega27hRkGi35q3OdG9KP3vOzW+Jnnc9F9Ia+ML1587lPv+di08VWezXHcKCuyLCHutvT4sPXkR3s+R9lMK68MIW7SaOQGQMYlFd9FrbYy1zPD/XD1BmudpCDnskJgS3qHuOnWe6tndCWjTYxR7A3ujHXoGeJqDfU6qciNspIZJ+BeW8Z4tXHqNd+rNJLh5r52kD98Pr+M78pGs5n4XI95X31Jm6WwrQJ9ueQ552hZ30bKpHWIQxvIGt5Iq95zr1DbKC1DHHbwVQu8wpJy1doe1XK8qjzSWbnAo3yOdCu1PabVuIUHWIHnuSoL7zktxu/0AYW3bPQQC2+M2uN46mDC+7sRd26FN1bN8fwTdSDKHvfb9WvBWj7S2kt449Ws/+EAu/ruM0KIhbee1JtYbJc1JFn7NZvocVakDrKFJVt/Zhe5L+IeuINMy2nhbS9yjBWro97h6d0+/2twdOwVrLMsH7sU3jEpWgK9v+NYeMelcEm0CpXwzsUmVhKlIEVvbgnvfBQwmVqvXgrvnBQxodpfwyu881DIpM5eMUf/NFQLLZ6/D/ONHNSxN8itgpvxXe6MBHhSArAGAS4w+Ykww+1Et19KYGwzTP4Z/O3dgVUJABGGDLDJDwAAAAAAAAAAAMT4B6uM2+TEJl8vAAAAAElFTkSuQmCC';

    private const DOC_LABELS = [
        'jsa' => 'HIRA',
        'sertifikat_personil' => 'Sertifikat Keahlian Personil',
        'sertifikat_peralatan' => 'Sertifikat Peralatan',
        'msds' => 'MSDS Bahan B3',
        'limbah_b3' => 'Rencana Pengelolaan Limbah B3',
        'prosedur_kerja' => 'Prosedur / Instruksi Kerja',
        'inspeksi' => 'Rencana Pemantauan / Inspeksi',
        'struktur_organisasi' => 'Struktur Organisasi Proyek',
        'hse_plan_existing' => 'Dokumen HSE Plan (Upload Kontraktor)',
    ];

    private ?int $managerId = null;

    public function run(): void
    {
        $manager = User::where('role', 'manager')->first();
        $this->managerId = $manager?->id;

        $oldPlanIds = Contractor::query()
            ->whereNotNull('hse_plan_id')
            ->pluck('hse_plan_id')
            ->unique()
            ->values();

        DB::transaction(function () {
            DB::table('contractor_documents')->delete();
            DB::table('contractors')->delete();
        });

        if ($oldPlanIds->isNotEmpty()) {
            DB::transaction(function () use ($oldPlanIds) {
                DB::table('hse_plan_documents')->whereIn('hse_plan_id', $oldPlanIds)->delete();
                DB::table('hse_plans')->whereIn('id', $oldPlanIds)->delete();
            });

            foreach ($oldPlanIds as $planId) {
                Storage::disk('local')->deleteDirectory('hse-plans/' . $planId);
            }
        }

        Storage::disk('local')->deleteDirectory('contractors');

        $contractors = $this->contractors();

        foreach ($contractors as $data) {
            $documents = $data['documents'];
            $planData = $data['plan'];
            $key = $data['key'];

            unset($data['documents'], $data['plan'], $data['key']);

            $data['token'] = substr(hash('sha256', 'contractor-demo-' . $key), 0, 40);

            $contractor = Contractor::updateOrCreate(
                ['token' => $data['token']],
                $data
            );

            $hsePlan = null;

            if ($planData) {
                $hsePlan = $this->createPlan($contractor, $planData);

                $contractor->forceFill(['hse_plan_id' => $hsePlan->id])->save();
            }

            foreach ($documents as $jenis) {
                $this->attachDocument($contractor, $hsePlan, $jenis);
            }

            if ($hsePlan && $planData['mode'] === 'generated') {
                app(HsePlanPdfService::class)->storeFinal($hsePlan, $contractor);
            }
        }

        $this->command->info('ContractorSeeder: seluruh data kontraktor lama dihapus, ' . count($contractors) . ' data kontraktor baru (semua status & approval) berhasil dibuat.');
    }

    private function contractors(): array
    {
        return [
            [
                'key' => '01',
                'vendor' => 'CV Karya Teknik Mandiri',
                'pic' => 'Anang Suryadi',
                'jenis_pekerjaan' => 'ketinggian',
                'telepon' => '081234560101',
                'nama_pekerjaan' => 'Perbaikan atap dan talang Gudang B, termasuk bongkar genteng rusak serta pemasangan penutup atap baru.',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(5),
                'jumlah_pekerja' => 4,
                'lokasi' => 'Gudang B',
                'site' => 'Madiun',
                'status' => Contractor::STATUS_WAITING,
                'approval_status' => Contractor::APPROVAL_PENDING,
                'documents' => [],
                'plan' => null,
            ],
            [
                'key' => '02',
                'vendor' => 'PT Bahari Selatan Logistik',
                'pic' => 'Nur Aisyah',
                'jenis_pekerjaan' => 'panas',
                'telepon' => '081345670202',
                'nama_pekerjaan' => 'Pengelasan dan perbaikan rangka dudukan mesin di Area Workshop.',
                'tanggal_mulai' => Carbon::now()->addDays(3),
                'tanggal_selesai' => Carbon::now()->addDays(6),
                'jumlah_pekerja' => 3,
                'lokasi' => 'Workshop',
                'site' => 'Banyuwangi',
                'status' => Contractor::STATUS_WAITING,
                'approval_status' => Contractor::APPROVAL_PENDING,
                'documents' => ['jsa', 'sertifikat_personil'],
                'plan' => null,
            ],
            [
                'key' => '03',
                'vendor' => 'CV Karya Teknik Mandiri',
                'pic' => 'Anang Suryadi',
                'jenis_pekerjaan' => 'ruang_terbatas',
                'telepon' => '081234560103',
                'nama_pekerjaan' => 'Pembersihan dan perbaikan bagian dalam tangki air 20 m3 di Area Utilitas.',
                'tanggal_mulai' => Carbon::now()->addDays(1),
                'tanggal_selesai' => Carbon::now()->addDays(4),
                'jumlah_pekerja' => 4,
                'lokasi' => 'Area Utilitas',
                'site' => 'Madiun',
                'status' => Contractor::STATUS_FORM_SUBMITTED,
                'approval_status' => Contractor::APPROVAL_PENDING,
                'documents' => ['jsa', 'sertifikat_personil'],
                'plan' => [
                    'no' => '101/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/MDN/2026/0180',
                    'divisi' => 'Divisi Produksi',
                    'mode' => 'form',
                    'status' => HsePlan::STATUS_REVIEW,
                    'submitted_at' => Carbon::now()->subDay(),
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'rejection_reason' => null,
                    'manager_signature' => null,
                    'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi'],
                ],
            ],
            [
                'key' => '04',
                'vendor' => 'PT Mitra Listrik Utama',
                'pic' => 'Rizky Ramadhan',
                'jenis_pekerjaan' => 'tegangan_tinggi',
                'telepon' => '081456780404',
                'nama_pekerjaan' => 'Pemeliharaan instalasi listrik panel produksi dan pengujian panel distribusi.',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(6),
                'jumlah_pekerja' => 3,
                'lokasi' => 'Gardu Induk',
                'site' => 'Banyuwangi',
                'status' => Contractor::STATUS_REVIEW,
                'approval_status' => Contractor::APPROVAL_PENDING,
                'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja'],
                'plan' => [
                    'no' => '102/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/BWI/2026/0102',
                    'divisi' => 'Divisi Pemeliharaan',
                    'mode' => 'existing',
                    'status' => HsePlan::STATUS_REVIEW,
                    'submitted_at' => Carbon::now()->subDays(2),
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'rejection_reason' => null,
                    'manager_signature' => null,
                    'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja'],
                ],
            ],
            [
                'key' => '05',
                'vendor' => 'CV Bangun Sejahtera',
                'pic' => 'Agus Setiawan',
                'jenis_pekerjaan' => 'galian',
                'telepon' => '081234560505',
                'nama_pekerjaan' => 'Penggalian jalur drainase dan pemasangan pipa di Area Parkir Timur.',
                'tanggal_mulai' => Carbon::now()->addDays(1),
                'tanggal_selesai' => Carbon::now()->addDays(4),
                'jumlah_pekerja' => 5,
                'lokasi' => 'Area Parkir Timur',
                'site' => 'Madiun',
                'status' => Contractor::STATUS_REVIEW,
                'approval_status' => Contractor::APPROVAL_ON_HOLD,
                'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil'],
                'plan' => [
                    'no' => '103/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/MDN/2026/0129',
                    'divisi' => 'Divisi Umum',
                    'mode' => 'existing',
                    'status' => HsePlan::STATUS_REVIEW,
                    'submitted_at' => Carbon::now()->subDay(),
                    'reviewed_by' => 'manager',
                    'reviewed_at' => Carbon::now()->subHours(6),
                    'rejection_reason' => 'Sedang ditunda: menunggu konfirmasi layout jalur kabel bawah tanah dari Divisi Umum.',
                    'manager_signature' => null,
                    'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil'],
                ],
            ],
            [
                'key' => '06',
                'vendor' => 'PT Radiografi Nusantara',
                'pic' => 'Bayu Saputra',
                'jenis_pekerjaan' => 'radiasi',
                'telepon' => '081234560606',
                'nama_pekerjaan' => 'Pengujian radiografi sambungan las pada rangka kereta di Area Uji Jalur Produksi.',
                'tanggal_mulai' => Carbon::now()->addDays(3),
                'tanggal_selesai' => Carbon::now()->addDays(7),
                'jumlah_pekerja' => 4,
                'lokasi' => 'Area Uji Jalur Produksi',
                'site' => 'Banyuwangi',
                'status' => Contractor::STATUS_REVIEW,
                'approval_status' => Contractor::APPROVAL_ON_HOLD,
                'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi'],
                'plan' => [
                    'no' => '104/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/BWI/2026/0104',
                    'divisi' => 'Divisi Produksi',
                    'mode' => 'existing',
                    'status' => HsePlan::STATUS_REVIEW,
                    'jam_mulai' => '20:00',
                    'jam_selesai' => '04:00',
                    'submitted_at' => Carbon::now()->subDays(3),
                    'reviewed_by' => 'manager',
                    'reviewed_at' => Carbon::now()->subHours(8),
                    'rejection_reason' => 'Sedang ditunda: menunggu jadwal isolasi area uji dari tim operasi produksi.',
                    'manager_signature' => null,
                    'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi'],
                ],
            ],
            [
                'key' => '07',
                'vendor' => 'PT Prima Coating Indonesia',
                'pic' => 'Dedi Kurniawan',
                'jenis_pekerjaan' => 'umum',
                'telepon' => '081456780707',
                'nama_pekerjaan' => 'Pengecatan rangka kereta di area finishing, meliputi persiapan permukaan, masking, dan penyemprotan cat.',
                'tanggal_mulai' => Carbon::now()->subDay(),
                'tanggal_selesai' => Carbon::now()->addDays(5),
                'jumlah_pekerja' => 6,
                'lokasi' => 'Area Finishing',
                'site' => 'Madiun',
                'status' => Contractor::STATUS_FINAL,
                'approval_status' => Contractor::APPROVAL_APPROVED,
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
                'plan' => [
                    'no' => '105/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/MDN/2026/0142',
                    'divisi' => 'Divisi Produksi',
                    'mode' => 'generated',
                    'status' => HsePlan::STATUS_APPROVED,
                    'submitted_at' => Carbon::now()->subDays(5),
                    'reviewed_by' => 'manager',
                    'reviewed_at' => Carbon::now()->subDays(2),
                    'rejection_reason' => null,
                    'manager_signature' => self::SIGNATURE,
                    'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
                ],
            ],
            [
                'key' => '08',
                'vendor' => 'PT Nusantara Fabrikasi Utama',
                'pic' => 'Hendra Gunawan',
                'jenis_pekerjaan' => 'risiko_tinggi',
                'telepon' => '081678900808',
                'nama_pekerjaan' => 'Fabrikasi dan erection tangki air 20 m3, meliputi pemotongan pelat, pengelasan, dan pemasangan komponen.',
                'tanggal_mulai' => Carbon::now()->addDay(),
                'tanggal_selesai' => Carbon::now()->addDays(12),
                'jumlah_pekerja' => 8,
                'lokasi' => 'Area Utilitas',
                'site' => 'Banyuwangi',
                'status' => Contractor::STATUS_FINAL,
                'approval_status' => Contractor::APPROVAL_APPROVED,
                'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'msds', 'limbah_b3', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
                'plan' => [
                    'no' => '106/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/BWI/2026/0091',
                    'divisi' => 'Divisi Produksi',
                    'mode' => 'existing',
                    'status' => HsePlan::STATUS_APPROVED,
                    'submitted_at' => Carbon::now()->subDays(4),
                    'reviewed_by' => 'manager',
                    'reviewed_at' => Carbon::now()->subDay(),
                    'rejection_reason' => null,
                    'manager_signature' => self::SIGNATURE,
                    'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'msds', 'limbah_b3', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
                ],
            ],
            [
                'key' => '09',
                'vendor' => 'PT Karya Presisi Nusantara',
                'pic' => 'Andi Prasetyo',
                'jenis_pekerjaan' => 'ketinggian',
                'telepon' => '081234560909',
                'nama_pekerjaan' => 'Pemasangan rangka dan penutup atap Gudang C yang telah selesai dikerjakan.',
                'tanggal_mulai' => Carbon::now()->subDays(22),
                'tanggal_selesai' => Carbon::now()->subDays(15),
                'jumlah_pekerja' => 5,
                'lokasi' => 'Gudang C',
                'site' => 'Madiun',
                'status' => Contractor::STATUS_CLOSED,
                'approval_status' => Contractor::APPROVAL_INACTIVE,
                'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
                'plan' => [
                    'no' => '107/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/MDN/2026/0098',
                    'divisi' => 'Divisi Teknik',
                    'mode' => 'existing',
                    'status' => HsePlan::STATUS_CLOSED,
                    'submitted_at' => Carbon::now()->subDays(20),
                    'reviewed_by' => 'manager',
                    'reviewed_at' => Carbon::now()->subDays(19),
                    'rejection_reason' => null,
                    'manager_signature' => self::SIGNATURE,
                    'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
                ],
            ],
            [
                'key' => '10',
                'vendor' => 'PT Bahari Selatan Logistik',
                'pic' => 'Nur Aisyah',
                'jenis_pekerjaan' => 'ruang_terbatas',
                'telepon' => '0813456701010',
                'nama_pekerjaan' => 'Bongkar muat kontainer dan penataan material di Gudang Logistik yang telah selesai dikerjakan.',
                'tanggal_mulai' => Carbon::now()->subDays(30),
                'tanggal_selesai' => Carbon::now()->subDays(21),
                'jumlah_pekerja' => 6,
                'lokasi' => 'Gudang Logistik',
                'site' => 'Banyuwangi',
                'status' => Contractor::STATUS_CLOSED,
                'approval_status' => Contractor::APPROVAL_INACTIVE,
                'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'msds', 'limbah_b3', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
                'plan' => [
                    'no' => '108/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/BWI/2026/0065',
                    'divisi' => 'Divisi Logistik',
                    'mode' => 'existing',
                    'status' => HsePlan::STATUS_CLOSED,
                    'submitted_at' => Carbon::now()->subDays(29),
                    'reviewed_by' => 'manager',
                    'reviewed_at' => Carbon::now()->subDays(28),
                    'rejection_reason' => null,
                    'manager_signature' => self::SIGNATURE,
                    'documents' => ['hse_plan_existing', 'jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'msds', 'limbah_b3', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
                ],
            ],
            [
                'key' => '11',
                'vendor' => 'CV Sinar Mandiri Teknik',
                'pic' => 'Agus Setiawan',
                'jenis_pekerjaan' => 'umum',
                'telepon' => '0815678901111',
                'nama_pekerjaan' => 'Perbaikan instalasi listrik panel penerangan area produksi yang dibatalkan oleh pengaju.',
                'tanggal_mulai' => Carbon::now()->addDays(5),
                'tanggal_selesai' => Carbon::now()->addDays(8),
                'jumlah_pekerja' => 2,
                'lokasi' => 'Area Produksi',
                'site' => 'Madiun',
                'status' => Contractor::STATUS_WAITING,
                'approval_status' => Contractor::APPROVAL_INACTIVE,
                'documents' => ['jsa'],
                'plan' => null,
            ],
            [
                'key' => '12',
                'vendor' => 'PT Bahari Selatan Logistik',
                'pic' => 'Nur Aisyah',
                'jenis_pekerjaan' => 'panas',
                'telepon' => '0813456701212',
                'nama_pekerjaan' => 'Pengelasan dan perbaikan rangka dudukan mesin di Area Workshop.',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(6),
                'jumlah_pekerja' => 4,
                'lokasi' => 'Workshop',
                'site' => 'Banyuwangi',
                'status' => Contractor::STATUS_FORM_SUBMITTED,
                'approval_status' => Contractor::APPROVAL_PENDING,
                'documents' => ['jsa', 'sertifikat_personil', 'prosedur_kerja'],
                'plan' => [
                    'no' => '109/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/BWI/2026/0109',
                    'divisi' => 'Divisi Pemeliharaan',
                    'mode' => 'form',
                    'status' => HsePlan::STATUS_REVIEW,
                    'submitted_at' => Carbon::now()->subHours(12),
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'rejection_reason' => null,
                    'manager_signature' => null,
                    'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi'],
                ],
            ],
            [
                'key' => '13',
                'vendor' => 'CV Bangun Sejahtera',
                'pic' => 'Agus Setiawan',
                'jenis_pekerjaan' => 'panas',
                'telepon' => '0812345601313',
                'nama_pekerjaan' => 'Pengelasan perbaikan saluran udara bertekanan di Area Kompresor.',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(5),
                'jumlah_pekerja' => 3,
                'lokasi' => 'Area Kompresor',
                'site' => 'Madiun',
                'status' => Contractor::STATUS_REVIEW,
                'approval_status' => Contractor::APPROVAL_PENDING,
                'documents' => ['jsa', 'sertifikat_personil', 'prosedur_kerja', 'inspeksi'],
                'plan' => [
                    'no' => '110/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/MDN/2026/0188',
                    'divisi' => 'Divisi Pemeliharaan',
                    'mode' => 'form',
                    'status' => HsePlan::STATUS_REJECTED,
                    'submitted_at' => Carbon::now()->subDays(2),
                    'reviewed_by' => 'manager',
                    'reviewed_at' => Carbon::now()->subHours(3),
                    'rejection_reason' => 'HIRA belum mencantumkan prosedur hot work permit dan isolasi sumber udara bertekanan. Mohon revisi dan ajukan kembali.',
                    'manager_signature' => null,
                    'documents' => ['jsa', 'sertifikat_personil', 'prosedur_kerja', 'inspeksi'],
                ],
            ],
            [
                'key' => '14',
                'vendor' => 'PT Mitra Listrik Utama',
                'pic' => 'Rizky Ramadhan',
                'jenis_pekerjaan' => 'ketinggian',
                'telepon' => '0814567801414',
                'nama_pekerjaan' => 'Pemasangan lampu penerangan tinggi di area yard produksi.',
                'tanggal_mulai' => Carbon::now()->addDays(3),
                'tanggal_selesai' => Carbon::now()->addDays(7),
                'jumlah_pekerja' => 4,
                'lokasi' => 'Yard Produksi',
                'site' => 'Banyuwangi',
                'status' => Contractor::STATUS_REVIEW,
                'approval_status' => Contractor::APPROVAL_PENDING,
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi'],
                'plan' => [
                    'no' => '111/HSEPLAN/HSE/' . date('Y'),
                    'no_po' => 'PO/BWI/2026/0108',
                    'divisi' => 'Divisi Teknik',
                    'mode' => 'form',
                    'status' => HsePlan::STATUS_REVISION,
                    'submitted_at' => Carbon::now()->subDay(),
                    'reviewed_by' => 'manager',
                    'reviewed_at' => Carbon::now()->subHours(10),
                    'rejection_reason' => 'Tambahkan detail metode kerja ketinggian, sertifikasi operator, dan rencana penyelamatan jika terjadi jatuh.',
                    'manager_signature' => null,
                    'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi'],
                ],
            ],
        ];
    }

    private function createPlan(Contractor $contractor, array $data): HsePlan
    {
        $documents = $data['documents'] ?? [];
        $jamMulai = $data['jam_mulai'] ?? '08:00';
        $jamSelesai = $data['jam_selesai'] ?? '17:00';
        $tanggalMulai = $contractor->tanggal_mulai->format('Y-m-d');
        $tanggalSelesai = $contractor->tanggal_selesai->format('Y-m-d');
        $reviewedBy = $data['reviewed_by'] ?? null;

        $hsePlan = HsePlan::updateOrCreate(
            ['no_hse_plan' => $data['no']],
            [
                'no_po' => $data['no_po'] ?? null,
                'site' => $contractor->site,
                'tipe' => 'Eksternal',
                'divisi_pengaju' => $data['divisi'] ?? 'Divisi Produksi',
                'nama_kontraktor' => $contractor->vendor,
                'nama_pimpinan_proyek' => $contractor->pic,
                'telepon' => $contractor->telepon,
                'deskripsi_pekerjaan' => $contractor->nama_pekerjaan,
                'lama_pekerjaan' => $tanggalMulai . ' s/d ' . $tanggalSelesai . ' (' . $jamMulai . ' - ' . $jamSelesai . ')',
                'tanggal_mulai' => $contractor->tanggal_mulai,
                'tanggal_selesai' => $contractor->tanggal_selesai,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'personil' => $data['personil'] ?? $this->personilFor($contractor),
                'apd' => $data['apd'] ?? $this->apdFor($contractor->jenis_pekerjaan),
                'apd_lainnya' => $data['apd_lainnya'] ?? $this->apdLainnyaFor($contractor->jenis_pekerjaan),
                'peralatan' => $data['peralatan'] ?? $this->peralatanFor($contractor->jenis_pekerjaan),
                'bahan_b3' => in_array('msds', $documents, true) || in_array('limbah_b3', $documents, true),
                'limbah_b3' => in_array('limbah_b3', $documents, true),
                'prosedur_kerja' => in_array('prosedur_kerja', $documents, true),
                'rencana_inspeksi' => in_array('inspeksi', $documents, true),
                'tanggap_darurat' => true,
                'struktur_organisasi' => in_array('struktur_organisasi', $documents, true),
                'tanda_tangan' => self::SIGNATURE,
                'status' => $data['status'],
                'submitted_at' => $data['submitted_at'] ?? Carbon::now()->subHour(),
                'reviewed_by' => $reviewedBy === 'manager' ? $this->managerId : $reviewedBy,
                'reviewed_at' => $data['reviewed_at'] ?? null,
                'rejection_reason' => $data['rejection_reason'] ?? null,
                'manager_signature' => $data['manager_signature'] ?? null,
            ]
        );

        return $hsePlan;
    }

    private function personilFor(Contractor $contractor): array
    {
        return [
            ['nama' => $contractor->pic, 'tugas' => 'Pimpinan Proyek'],
            ['nama' => 'Petugas K3', 'tugas' => 'Ahli K3 Konstruksi'],
            ['nama' => 'Anggota Tim', 'tugas' => 'Pelaksana'],
        ];
    }

    private function apdFor(string $jenis): array
    {
        return match ($jenis) {
            'panas' => ['helm', 'sepatu', 'kacamata', 'masker', 'sarung_tangan', 'baju_pelindung'],
            'ketinggian' => ['helm', 'sepatu', 'kacamata', 'sarung_tangan', 'safety_harness'],
            'ruang_terbatas' => ['helm', 'sepatu', 'masker', 'sarung_tangan', 'safety_harness'],
            'galian' => ['helm', 'sepatu', 'rompi', 'sarung_tangan'],
            'tegangan_tinggi' => ['helm', 'sepatu', 'kacamata', 'sarung_tangan', 'baju_pelindung'],
            'radiasi' => ['helm', 'sepatu', 'rompi', 'kacamata', 'sarung_tangan'],
            'risiko_tinggi' => ['helm', 'sepatu', 'kacamata', 'masker', 'sarung_tangan', 'ear_plug', 'baju_pelindung', 'safety_harness'],
            default => ['helm', 'sepatu', 'rompi', 'sarung_tangan'],
        };
    }

    private function apdLainnyaFor(string $jenis): ?string
    {
        return match ($jenis) {
            'panas' => 'Apron las dan sarung tangan kulit',
            'ruang_terbatas' => 'SCBA / gas detector',
            'tegangan_tinggi' => 'Sarung tangan isolasi tegangan menengah',
            'radiasi' => 'Dosimeter personal dan survey meter',
            default => null,
        };
    }

    private function peralatanFor(string $jenis): array
    {
        return match ($jenis) {
            'panas' => [
                ['nama' => 'Mesin las', 'jumlah' => '2 unit'],
                ['nama' => 'Gerinda tangan', 'jumlah' => '2 unit'],
                ['nama' => 'APAR', 'jumlah' => '2 unit'],
            ],
            'ketinggian' => [
                ['nama' => 'Scaffolding', 'jumlah' => '1 set'],
                ['nama' => 'Tangga aluminium', 'jumlah' => '2 unit'],
                ['nama' => 'Full body harness', 'jumlah' => '4 unit'],
            ],
            'ruang_terbatas' => [
                ['nama' => 'Blower ventilasi', 'jumlah' => '1 unit'],
                ['nama' => 'Gas detector', 'jumlah' => '2 unit'],
                ['nama' => 'Tripod & winch', 'jumlah' => '1 set'],
            ],
            'galian' => [
                ['nama' => 'Excavator mini', 'jumlah' => '1 unit'],
                ['nama' => 'Pompa air', 'jumlah' => '1 unit'],
                ['nama' => 'Bracing parit', 'jumlah' => '1 set'],
            ],
            'tegangan_tinggi' => [
                ['nama' => 'Multimeter', 'jumlah' => '2 unit'],
                ['nama' => 'Tangga fiberglass', 'jumlah' => '1 unit'],
                ['nama' => 'Set kunci insulated', 'jumlah' => '1 set'],
            ],
            'radiasi' => [
                ['nama' => 'Sumber radiasi gamma', 'jumlah' => '1 unit'],
                ['nama' => 'Survey meter', 'jumlah' => '2 unit'],
                ['nama' => 'Collimator', 'jumlah' => '1 unit'],
            ],
            'risiko_tinggi' => [
                ['nama' => 'Crane', 'jumlah' => '1 unit'],
                ['nama' => 'Mesin las', 'jumlah' => '3 unit'],
                ['nama' => 'Gerinda', 'jumlah' => '3 unit'],
            ],
            default => [
                ['nama' => 'Peralatan kerja utama', 'jumlah' => '1 set'],
                ['nama' => 'Alat pelindung diri cadangan', 'jumlah' => '1 set'],
            ],
        };
    }

    private function attachDocument(Contractor $contractor, ?HsePlan $hsePlan, string $jenis): void
    {
        $label = self::DOC_LABELS[$jenis] ?? ucfirst(str_replace('_', ' ', $jenis));

        $path = 'contractors/' . $contractor->id . '/contoh-' . $jenis . '.pdf';

        if (! Storage::disk('local')->exists($path)) {
            $pdf = Pdf::loadHTML(
                '<h1 style="font-family: sans-serif; font-size: 18px;">' . e($label) . '</h1>' .
                '<p style="font-family: sans-serif; font-size: 12px;">Dokumen contoh kontraktor: ' . e($contractor->vendor) . '</p>' .
                '<p style="font-family: sans-serif; font-size: 12px;">Pekerjaan: ' . e($contractor->nama_pekerjaan) . '</p>'
            )->output();

            Storage::disk('local')->put($path, $pdf);
        }

        ContractorDocument::updateOrCreate(
            [
                'contractor_id' => $contractor->id,
                'jenis' => $jenis,
            ],
            [
                'nama_dokumen' => $label,
                'file_path' => $path,
                'file_type' => 'pdf',
                'file_size' => Storage::disk('local')->size($path),
            ]
        );

        if (! $hsePlan) {
            return;
        }

        $planPath = 'hse-plans/' . $hsePlan->id . '/contoh-' . $jenis . '.pdf';

        if (! Storage::disk('local')->exists($planPath)) {
            $pdf = Pdf::loadHTML(
                '<h1 style="font-family: sans-serif; font-size: 18px;">' . e($label) . '</h1>' .
                '<p style="font-family: sans-serif; font-size: 12px;">Dokumen contoh HSE Plan: ' . e($hsePlan->no_hse_plan) . '</p>' .
                '<p style="font-family: sans-serif; font-size: 12px;">Kontraktor: ' . e($hsePlan->nama_kontraktor) . '</p>'
            )->output();

            Storage::disk('local')->put($planPath, $pdf);
        }

        HsePlanDocument::updateOrCreate(
            [
                'hse_plan_id' => $hsePlan->id,
                'jenis' => $jenis,
            ],
            [
                'nama_dokumen' => $label,
                'file_path' => $planPath,
                'file_type' => 'pdf',
                'file_size' => Storage::disk('local')->size($planPath),
            ]
        );
    }
}
