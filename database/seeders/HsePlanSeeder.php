<?php

namespace Database\Seeders;

use App\Models\HsePlan;
use App\Models\HsePlanDocument;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HsePlanSeeder extends Seeder
{
    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAPAAAABGCAYAAADyxhn6AAAACXBIWXMAAA7EAAAOxAGVKw4bAAACkUlEQVR4nO3d3XHjIBQGUHtnu0gf6SbVuRv34TqyT5nNJDjRzwUucM5rJgJx+UYIyfblAgAAAAAAAAAAAAAAAAAAAIS79u4AtPTy+vb+098f99tQmRiqs7DXb4F95nG/XV9e396zBzp15+Coo8EtyRzitB2DI84ukZ/9f9YQp+wU7PFTaI8G7+sxsy6pU3UG9qp9xSwdP1OI03QE9moVrswhTtEJ2Ku0xG3ZXos2t+jega27hRkGi35q3OdG9KP3vOzW+Jnnc9F9Ia+ML1587lPv+di08VWezXHcKCuyLCHutvT4sPXkR3s+R9lMK68MIW7SaOQGQMYlFd9FrbYy1zPD/XD1BmudpCDnskJgS3qHuOnWe6tndCWjTYxR7A3ujHXoGeJqDfU6qciNspIZJ+BeW8Z4tXHqNd+rNJLh5r52kD98Pr+M78pGs5n4XI95X31Jm6WwrQJ9ueQ552hZ30bKpHWIQxvIGt5Iq95zr1DbKC1DHHbwVQu8wpJy1doe1XK8qjzSWbnAo3yOdCu1PabVuIUHWIHnuSoL7zktxu/0AYW3bPQQC2+M2uN46mDC+7sRd26FN1bN8fwTdSDKHvfb9WvBWj7S2kt449Ws/+EAu/ruM0KIhbee1JtYbJc1JFn7NZvocVakDrKFJVt/Zhe5L+IeuINMy2nhbS9yjBWro97h6d0+/2twdOwVrLMsH7sU3jEpWgK9v+NYeMelcEm0CpXwzsUmVhKlIEVvbgnvfBQwmVqvXgrvnBQxodpfwyu881DIpM5eMUf/NFQLLZ6/D/ONHNSxN8itgpvxXe6MBHhSArAGAS4w+Ykww+1Et19KYGwzTP4Z/O3dgVUJABGGDLDJDwAAAAAAAAAAAMT4B6uM2+TEJl8vAAAAAElFTkSuQmCC';

    public function run(): void
    {
        $manager = User::where('role', 'manager')->first();

        if (! $manager) {
            $this->command->warn('Manager HSE tidak ditemukan. Jalankan UserSeeder terlebih dahulu.');

            return;
        }

        DB::transaction(function () {
            DB::table('hse_plan_documents')->delete();
            DB::table('hse_plans')->delete();
        });

        Storage::disk('local')->deleteDirectory('hse-plans');

        $plans = $this->plans($manager);

        foreach ($plans as $data) {
            $documents = $data['documents'];
            unset($data['documents']);

            $hsePlan = HsePlan::create($data);

            $this->seedDocuments($hsePlan, $documents);
        }

        $this->command->info('HsePlanSeeder: seluruh data HSE Plan lama dihapus, ' . count($plans) . ' data HSE Plan baru (semua status) berhasil dibuat.');
    }

    private function plans(User $manager): array
    {
        return [
            $this->plan([
                'no_hse_plan' => '001/HSEPLAN/HSE/' . date('Y'),
                'no_po' => 'PO/MDN/2026/0142',
                'site' => 'Madiun',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Teknik',
                'nama_kontraktor' => 'PT Karya Presisi Nusantara',
                'nama_pimpinan_proyek' => 'Andi Prasetyo',
                'telepon' => '081234567801',
                'deskripsi_pekerjaan' => 'Perbaikan atap dan talang Gudang B, meliputi bongkar genteng rusak, penggantian rangka ringan, pemasangan penutup atap, serta pembersihan area kerja.',
                'lama_pekerjaan' => '5 hari kerja',
                'tanggal_mulai' => Carbon::now()->addDay(),
                'tanggal_selesai' => Carbon::now()->addDays(5),
                'jam_mulai' => '08:00',
                'jam_selesai' => '17:00',
                'status' => HsePlan::STATUS_REVIEW,
                'submitted_at' => Carbon::now()->subHours(2),
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
            ]),
            $this->plan([
                'no_hse_plan' => '002/HSEPLAN/HSE/' . date('Y'),
                'no_po' => 'PO/BWI/2026/0087',
                'site' => 'Banyuwangi',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Logistik',
                'nama_kontraktor' => 'PT Bahari Selatan Logistik',
                'nama_pimpinan_proyek' => 'Nur Aisyah',
                'telepon' => '081345678902',
                'deskripsi_pekerjaan' => 'Bongkar muat kontainer dan penataan material di Gudang Logistik, termasuk pengoperasian forklift dan pemeriksaan area kerja.',
                'lama_pekerjaan' => '3 hari kerja',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(4),
                'jam_mulai' => '07:00',
                'jam_selesai' => '16:00',
                'personil' => [
                    ['nama' => 'Nur Aisyah', 'tugas' => 'Supervisor'],
                    ['nama' => 'Bayu Saputra', 'tugas' => 'Operator Forklift'],
                    ['nama' => 'Hendra Wijaya', 'tugas' => 'Helper'],
                    ['nama' => 'Siti Aminah', 'tugas' => 'Checker'],
                ],
                'apd' => ['helm', 'sepatu', 'rompi', 'sarung_tangan', 'ear_plug'],
                'peralatan' => [
                    ['nama' => 'Forklift 3 ton', 'jumlah' => '1 unit'],
                    ['nama' => 'Hand pallet', 'jumlah' => '2 unit'],
                    ['nama' => 'Trolley', 'jumlah' => '2 unit'],
                ],
                'struktur_organisasi' => false,
                'status' => HsePlan::STATUS_REVIEW,
                'submitted_at' => Carbon::now()->subHours(6),
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi'],
            ]),
            $this->plan([
                'no_hse_plan' => '003/HSEPLAN/HSE/' . date('Y'),
                'no_po' => 'PO/MDN/2026/0158',
                'site' => 'Madiun',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Produksi',
                'nama_kontraktor' => 'PT Prima Coating Indonesia',
                'nama_pimpinan_proyek' => 'Dedi Kurniawan',
                'telepon' => '081456789003',
                'deskripsi_pekerjaan' => 'Pengecatan rangka kereta di area finishing, meliputi persiapan permukaan, masking, penyemprotan cat, pengeringan, dan pemeriksaan hasil akhir.',
                'lama_pekerjaan' => '7 hari kerja',
                'tanggal_mulai' => Carbon::now()->subDay(),
                'tanggal_selesai' => Carbon::now()->addDays(6),
                'jam_mulai' => '08:00',
                'jam_selesai' => '16:00',
                'apd' => ['helm', 'sepatu', 'kacamata', 'masker', 'sarung_tangan', 'baju_pelindung'],
                'apd_lainnya' => 'Respirator cartridge',
                'peralatan' => [
                    ['nama' => 'Air compressor', 'jumlah' => '2 unit'],
                    ['nama' => 'Spray gun', 'jumlah' => '3 unit'],
                    ['nama' => 'Exhaust fan', 'jumlah' => '2 unit'],
                ],
                'bahan_b3' => true,
                'limbah_b3' => true,
                'status' => HsePlan::STATUS_APPROVED,
                'submitted_at' => Carbon::now()->subDays(5),
                'reviewed_by' => $manager->id,
                'reviewed_at' => Carbon::now()->subDay(),
                'manager_signature' => self::SIGNATURE,
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'msds', 'limbah_b3', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
            ]),
            $this->plan([
                'no_hse_plan' => '004/HSEPLAN/HSE/' . date('Y'),
                'no_po' => null,
                'site' => 'Banyuwangi',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Pemeliharaan',
                'nama_kontraktor' => 'CV Sinar Mandiri Teknik',
                'nama_pimpinan_proyek' => 'Agus Setiawan',
                'telepon' => '081567890104',
                'deskripsi_pekerjaan' => 'Perbaikan instalasi listrik panel penerangan area produksi, termasuk pemeriksaan kabel, penggantian MCB, dan pengujian tegangan.',
                'lama_pekerjaan' => '5 hari kerja',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(6),
                'jam_mulai' => '08:00',
                'jam_selesai' => '15:00',
                'personil' => [
                    ['nama' => 'Agus Setiawan', 'tugas' => 'Teknisi Listrik'],
                    ['nama' => 'Bagus Prakoso', 'tugas' => 'Helper'],
                ],
                'apd' => ['helm', 'sepatu', 'kacamata', 'sarung_tangan', 'baju_pelindung'],
                'peralatan' => [
                    ['nama' => 'Multimeter', 'jumlah' => '1 unit'],
                    ['nama' => 'Tangga fiber', 'jumlah' => '1 unit'],
                    ['nama' => 'Set kunci insulated', 'jumlah' => '1 set'],
                ],
                'struktur_organisasi' => false,
                'tanggap_darurat' => true,
                'status' => HsePlan::STATUS_APPROVED,
                'submitted_at' => Carbon::now()->subDays(2),
                'reviewed_by' => $manager->id,
                'reviewed_at' => Carbon::now()->subHours(12),
                'manager_signature' => self::SIGNATURE,
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi'],
            ]),
            $this->plan([
                'no_hse_plan' => '005/HSEPLAN/HSE/' . date('Y'),
                'no_po' => 'PO/MDN/2026/0163',
                'site' => 'Madiun',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Umum',
                'nama_kontraktor' => 'CV Bangun Sejahtera',
                'nama_pimpinan_proyek' => 'Agus Setiawan',
                'telepon' => '081234567805',
                'deskripsi_pekerjaan' => 'Penggalian jalur drainase dan pemasangan pipa di Area Parkir Timur.',
                'lama_pekerjaan' => '4 hari kerja',
                'tanggal_mulai' => Carbon::now()->addDays(3),
                'tanggal_selesai' => Carbon::now()->addDays(6),
                'jam_mulai' => '07:30',
                'jam_selesai' => '16:30',
                'personil' => [
                    ['nama' => 'Agus Setiawan', 'tugas' => 'Supervisor'],
                    ['nama' => 'Rudi Hartono', 'tugas' => 'Operator Excavator'],
                    ['nama' => 'Slamet Riyadi', 'tugas' => 'Helper'],
                ],
                'apd' => ['helm', 'sepatu', 'rompi', 'sarung_tangan'],
                'peralatan' => [
                    ['nama' => 'Excavator mini', 'jumlah' => '1 unit'],
                    ['nama' => 'Pompa air', 'jumlah' => '1 unit'],
                ],
                'prosedur_kerja' => false,
                'status' => HsePlan::STATUS_REJECTED,
                'submitted_at' => Carbon::now()->subDay(),
                'reviewed_by' => $manager->id,
                'reviewed_at' => Carbon::now()->subHours(4),
                'rejection_reason' => 'HIRA belum mencantumkan prosedur LOTO dan batas area kerja. Mohon lengkapi sebelum diajukan kembali.',
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'inspeksi'],
            ]),
            $this->plan([
                'no_hse_plan' => '006/HSEPLAN/HSE/' . date('Y'),
                'no_po' => 'PO/BWI/2026/0090',
                'site' => 'Banyuwangi',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Produksi',
                'nama_kontraktor' => 'PT Radiografi Nusantara',
                'nama_pimpinan_proyek' => 'Bayu Saputra',
                'telepon' => '081234567808',
                'deskripsi_pekerjaan' => 'Pengujian radiografi sambungan las pada rangka kereta di Area Uji Jalur Produksi.',
                'lama_pekerjaan' => '4 hari kerja',
                'tanggal_mulai' => Carbon::now()->addDays(2),
                'tanggal_selesai' => Carbon::now()->addDays(5),
                'jam_mulai' => '20:00',
                'jam_selesai' => '04:00',
                'personil' => [
                    ['nama' => 'Bayu Saputra', 'tugas' => 'Supervisor NDT'],
                    ['nama' => 'Ahmad Fauzi', 'tugas' => 'Operator Radiografi'],
                    ['nama' => 'Yusuf Maulana', 'tugas' => 'Helper'],
                ],
                'apd' => ['helm', 'sepatu', 'rompi', 'dosimeter'],
                'peralatan' => [
                    ['nama' => 'Sumber radiasi gamma', 'jumlah' => '1 unit'],
                    ['nama' => 'Survey meter', 'jumlah' => '2 unit'],
                ],
                'status' => HsePlan::STATUS_REJECTED,
                'submitted_at' => Carbon::now()->subDays(2),
                'reviewed_by' => $manager->id,
                'reviewed_at' => Carbon::now()->subDay(),
                'rejection_reason' => 'Zona pengaman radiasi belum dijelaskan pada layout dan sertifikat kalibrasi survey meter belum diunggah.',
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi'],
            ]),
            $this->plan([
                'no_hse_plan' => '007/HSEPLAN/HSE/' . date('Y'),
                'no_po' => 'PO/MDN/2026/0170',
                'site' => 'Madiun',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Teknik',
                'nama_kontraktor' => 'PT Mitra Listrik Utama',
                'nama_pimpinan_proyek' => 'Rizky Ramadhan',
                'telepon' => '081234567804',
                'deskripsi_pekerjaan' => 'Pemeliharaan instalasi tegangan menengah dan pengujian panel di Gardu Induk.',
                'lama_pekerjaan' => '5 hari kerja',
                'tanggal_mulai' => Carbon::now()->addDays(4),
                'tanggal_selesai' => Carbon::now()->addDays(8),
                'jam_mulai' => '08:00',
                'jam_selesai' => '16:00',
                'personil' => [
                    ['nama' => 'Rizky Ramadhan', 'tugas' => 'Pimpinan Proyek'],
                    ['nama' => 'Dedi Kurniawan', 'tugas' => 'Teknisi Tegangan Menengah'],
                    ['nama' => 'Bagus Prakoso', 'tugas' => 'Helper'],
                ],
                'apd' => ['helm', 'sepatu', 'kacamata', 'sarung_tangan', 'baju_pelindung'],
                'peralatan' => [
                    ['nama' => 'Multimeter', 'jumlah' => '2 unit'],
                    ['nama' => 'Tangga fiberglass', 'jumlah' => '1 unit'],
                ],
                'status' => HsePlan::STATUS_REVISION,
                'submitted_at' => Carbon::now()->subDays(3),
                'reviewed_by' => $manager->id,
                'reviewed_at' => Carbon::now()->subHours(6),
                'rejection_reason' => 'Tambahkan prosedur verifikasi bebas tegangan dan nama petugas LOTO pada lampiran HIRA.',
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
            ]),
            $this->plan([
                'no_hse_plan' => '008/HSEPLAN/HSE/' . date('Y'),
                'no_po' => 'PO/BWI/2026/0093',
                'site' => 'Banyuwangi',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Pemeliharaan',
                'nama_kontraktor' => 'CV Sinar Mandiri Teknik',
                'nama_pimpinan_proyek' => 'Agus Setiawan',
                'telepon' => '081567890104',
                'deskripsi_pekerjaan' => 'Perbaikan instalasi listrik panel penerangan area produksi, termasuk pemeriksaan kabel, penggantian MCB, dan pengujian tegangan.',
                'lama_pekerjaan' => '4 hari kerja',
                'tanggal_mulai' => Carbon::now()->addDay(),
                'tanggal_selesai' => Carbon::now()->addDays(4),
                'jam_mulai' => '08:00',
                'jam_selesai' => '15:00',
                'personil' => [
                    ['nama' => 'Agus Setiawan', 'tugas' => 'Teknisi Listrik'],
                    ['nama' => 'Bagus Prakoso', 'tugas' => 'Helper'],
                ],
                'apd' => ['helm', 'sepatu', 'kacamata', 'sarung_tangan', 'baju_pelindung'],
                'peralatan' => [
                    ['nama' => 'Multimeter', 'jumlah' => '1 unit'],
                    ['nama' => 'Tangga fiber', 'jumlah' => '1 unit'],
                ],
                'prosedur_kerja' => false,
                'struktur_organisasi' => false,
                'status' => HsePlan::STATUS_REVISION,
                'submitted_at' => Carbon::now()->subDay(),
                'reviewed_by' => $manager->id,
                'reviewed_at' => Carbon::now()->subHours(8),
                'rejection_reason' => 'Lengkapi prosedur kerja dan struktur organisasi proyek sebelum disetujui.',
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'inspeksi'],
            ]),
            $this->plan([
                'no_hse_plan' => '009/HSEPLAN/HSE/' . date('Y'),
                'no_po' => 'PO/MDN/2026/0101',
                'site' => 'Madiun',
                'tipe' => 'Internal',
                'divisi_pengaju' => 'Divisi Produksi',
                'nama_kontraktor' => 'PT Nusantara Fabrikasi Utama',
                'nama_pimpinan_proyek' => 'Hendra Gunawan',
                'telepon' => '081678901005',
                'deskripsi_pekerjaan' => 'Fabrikasi dan erection tangki air 20 m3, meliputi pemotongan pelat, pengelasan, pemasangan komponen, dan uji hidrostatik.',
                'lama_pekerjaan' => '8 hari kerja',
                'tanggal_mulai' => Carbon::now()->subDays(18),
                'tanggal_selesai' => Carbon::now()->subDays(11),
                'jam_mulai' => '08:00',
                'jam_selesai' => '17:00',
                'personil' => [
                    ['nama' => 'Hendra Gunawan', 'tugas' => 'Project Manager'],
                    ['nama' => 'Joko Susilo', 'tugas' => 'Welder'],
                    ['nama' => 'Agung Nugroho', 'tugas' => 'Fitter'],
                    ['nama' => 'Bayu Firmansyah', 'tugas' => 'Safety Officer'],
                ],
                'apd' => ['helm', 'sepatu', 'pelindung_muka', 'kacamata', 'rompi', 'masker', 'sarung_tangan', 'ear_plug', 'baju_pelindung', 'safety_harness'],
                'apd_lainnya' => 'Apron las',
                'peralatan' => [
                    ['nama' => 'Mesin las', 'jumlah' => '3 unit'],
                    ['nama' => 'Gerinda', 'jumlah' => '4 unit'],
                    ['nama' => 'Crane', 'jumlah' => '1 unit'],
                ],
                'bahan_b3' => true,
                'limbah_b3' => true,
                'status' => HsePlan::STATUS_CLOSED,
                'submitted_at' => Carbon::now()->subDays(20),
                'reviewed_by' => $manager->id,
                'reviewed_at' => Carbon::now()->subDays(19),
                'manager_signature' => self::SIGNATURE,
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'msds', 'limbah_b3', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
            ]),
            $this->plan([
                'no_hse_plan' => '010/HSEPLAN/HSE/' . date('Y'),
                'no_po' => 'PO/BWI/2026/0075',
                'site' => 'Banyuwangi',
                'tipe' => 'Eksternal',
                'divisi_pengaju' => 'Divisi Logistik',
                'nama_kontraktor' => 'PT Bahari Selatan Logistik',
                'nama_pimpinan_proyek' => 'Nur Aisyah',
                'telepon' => '081345678902',
                'deskripsi_pekerjaan' => 'Bongkar muat kontainer dan penataan material di Gudang Logistik, termasuk pengoperasian forklift dan pemeriksaan area kerja.',
                'lama_pekerjaan' => '6 hari kerja',
                'tanggal_mulai' => Carbon::now()->subDays(25),
                'tanggal_selesai' => Carbon::now()->subDays(18),
                'jam_mulai' => '07:00',
                'jam_selesai' => '16:00',
                'personil' => [
                    ['nama' => 'Nur Aisyah', 'tugas' => 'Supervisor'],
                    ['nama' => 'Bayu Saputra', 'tugas' => 'Operator Forklift'],
                    ['nama' => 'Hendra Wijaya', 'tugas' => 'Helper'],
                ],
                'apd' => ['helm', 'sepatu', 'rompi', 'sarung_tangan', 'ear_plug'],
                'peralatan' => [
                    ['nama' => 'Forklift 3 ton', 'jumlah' => '1 unit'],
                    ['nama' => 'Hand pallet', 'jumlah' => '2 unit'],
                ],
                'bahan_b3' => true,
                'limbah_b3' => false,
                'status' => HsePlan::STATUS_CLOSED,
                'submitted_at' => Carbon::now()->subDays(27),
                'reviewed_by' => $manager->id,
                'reviewed_at' => Carbon::now()->subDays(26),
                'manager_signature' => self::SIGNATURE,
                'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'msds', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
            ]),
        ];
    }

    private function plan(array $data): array
    {
        return array_merge([
            'no_hse_plan' => '000/HSEPLAN/HSE/' . date('Y'),
            'no_po' => null,
            'site' => 'Madiun',
            'tipe' => 'Internal',
            'divisi_pengaju' => 'Divisi Teknik',
            'nama_kontraktor' => 'PT Contoh Kontraktor',
            'nama_pimpinan_proyek' => 'Budi Santoso',
            'telepon' => '081234567890',
            'deskripsi_pekerjaan' => 'Pekerjaan perbaikan dan pemeliharaan fasilitas produksi.',
            'lama_pekerjaan' => '5 hari kerja',
            'tanggal_mulai' => Carbon::now()->addDay(),
            'tanggal_selesai' => Carbon::now()->addDays(5),
            'jam_mulai' => '08:00',
            'jam_selesai' => '17:00',
            'personil' => [
                ['nama' => 'Andi Prasetyo', 'tugas' => 'Pimpinan Proyek'],
                ['nama' => 'Rudi Hartono', 'tugas' => 'Teknisi'],
                ['nama' => 'Slamet Riyadi', 'tugas' => 'Helper'],
            ],
            'apd' => ['helm', 'sepatu', 'rompi', 'sarung_tangan'],
            'apd_lainnya' => null,
            'peralatan' => [
                ['nama' => 'Peralatan kerja utama', 'jumlah' => '1 set'],
                ['nama' => 'Alat pelindung diri cadangan', 'jumlah' => '1 set'],
            ],
            'bahan_b3' => false,
            'limbah_b3' => false,
            'prosedur_kerja' => true,
            'rencana_inspeksi' => true,
            'tanggap_darurat' => true,
            'struktur_organisasi' => true,
            'tanda_tangan' => self::SIGNATURE,
            'status' => HsePlan::STATUS_REVIEW,
            'submitted_at' => Carbon::now()->subHours(2),
            'reviewed_by' => null,
            'reviewed_at' => null,
            'rejection_reason' => null,
            'manager_signature' => null,
            'documents' => ['jsa', 'sertifikat_personil', 'sertifikat_peralatan', 'prosedur_kerja', 'inspeksi', 'struktur_organisasi'],
        ], $data);
    }

    private function seedDocuments(HsePlan $hsePlan, array $types): void
    {
        $labels = [
            'jsa' => 'HIRA',
            'sertifikat_personil' => 'Sertifikat Keahlian Personil',
            'sertifikat_peralatan' => 'Sertifikat Peralatan',
            'msds' => 'MSDS Bahan B3',
            'limbah_b3' => 'Rencana Pengelolaan Limbah B3',
            'prosedur_kerja' => 'Prosedur / Instruksi Kerja',
            'inspeksi' => 'Rencana Pemantauan / Inspeksi',
            'struktur_organisasi' => 'Struktur Organisasi Proyek',
        ];

        foreach ($types as $jenis) {
            $label = $labels[$jenis] ?? $jenis;
            $path = 'hse-plans/' . $hsePlan->id . '/contoh-' . $jenis . '.pdf';

            if (! Storage::disk('local')->exists($path)) {
                $pdf = Pdf::loadHTML(
                    '<h1 style="font-family: sans-serif; font-size: 18px;">' . e($label) . '</h1>' .
                    '<p style="font-family: sans-serif; font-size: 12px;">Dokumen contoh untuk ' . e($hsePlan->no_hse_plan) . '</p>' .
                    '<p style="font-family: sans-serif; font-size: 12px;">Kontraktor: ' . e($hsePlan->nama_kontraktor) . '</p>'
                )->output();

                Storage::disk('local')->put($path, $pdf);
            }

            HsePlanDocument::updateOrCreate(
                ['hse_plan_id' => $hsePlan->id, 'jenis' => $jenis],
                [
                    'nama_dokumen' => $label,
                    'file_path' => $path,
                    'file_type' => 'pdf',
                    'file_size' => Storage::disk('local')->size($path),
                ]
            );
        }
    }
}
