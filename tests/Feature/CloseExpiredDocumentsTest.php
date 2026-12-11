<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\HsePlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CloseExpiredDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_hse_plan_expires_after_end_date_passes(): void
    {
        $hsePlan = $this->makeHsePlan([
            'status' => HsePlan::STATUS_APPROVED,
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);

        $this->artisan('hse-plans:close-expired')->assertExitCode(0);

        $this->assertSame(HsePlan::STATUS_EXPIRED, $hsePlan->fresh()->status);
    }

    public function test_hse_plan_ending_today_or_later_is_not_expired(): void
    {
        $today = $this->makeHsePlan([
            'status' => HsePlan::STATUS_APPROVED,
            'tanggal_selesai' => now()->toDateString(),
        ]);
        $future = $this->makeHsePlan([
            'status' => HsePlan::STATUS_APPROVED,
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
        ]);

        $this->artisan('hse-plans:close-expired')->assertExitCode(0);

        $this->assertSame(HsePlan::STATUS_APPROVED, $today->fresh()->status);
        $this->assertSame(HsePlan::STATUS_APPROVED, $future->fresh()->status);
    }

    public function test_hse_plan_not_yet_approved_is_not_expired(): void
    {
        $hsePlan = $this->makeHsePlan([
            'status' => HsePlan::STATUS_REVIEW,
            'tanggal_selesai' => now()->subDays(2)->toDateString(),
        ]);

        $this->artisan('hse-plans:close-expired')->assertExitCode(0);

        $this->assertSame(HsePlan::STATUS_REVIEW, $hsePlan->fresh()->status);
    }

    public function test_contractor_expires_and_is_marked_inactive_after_end_date(): void
    {
        $contractor = $this->makeContractor([
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);

        $this->artisan('contractors:close-expired')->assertExitCode(0);

        $contractor->refresh();
        $this->assertSame(Contractor::STATUS_EXPIRED, $contractor->status);
        $this->assertSame(Contractor::APPROVAL_INACTIVE, $contractor->approval_status);
    }

    public function test_contractor_ending_today_or_later_stays_unchanged(): void
    {
        $today = $this->makeContractor([
            'tanggal_selesai' => now()->toDateString(),
        ]);
        $future = $this->makeContractor([
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
        ]);

        $this->artisan('contractors:close-expired')->assertExitCode(0);

        $this->assertSame(Contractor::STATUS_FINAL, $today->fresh()->status);
        $this->assertSame(Contractor::APPROVAL_APPROVED, $today->fresh()->approval_status);
        $this->assertSame(Contractor::STATUS_FINAL, $future->fresh()->status);
    }

    private function makeHsePlan(array $attributes = []): HsePlan
    {
        $hsePlan = HsePlan::create([
            'no_hse_plan' => 'HSE-TEST-' . strtoupper(Str::random(8)),
            'no_po' => 'PO-001',
            'site' => 'Madiun',
            'tipe' => 'Internal',
            'divisi_pengaju' => 'Divisi Teknik',
            'nama_kontraktor' => 'PT Contoh Kontraktor',
            'nama_pimpinan_proyek' => 'Budi Santoso',
            'telepon' => '08123456789',
            'deskripsi_pekerjaan' => 'Pekerjaan uji.',
            'lama_pekerjaan' => '5 hari kerja',
            'tanggal_mulai' => now()->subDays(5)->toDateString(),
            'tanggal_selesai' => now()->subDay()->toDateString(),
            'personil' => [['nama' => 'Andi', 'tugas' => 'Teknisi']],
            'apd' => ['helm'],
            'peralatan' => [['nama' => 'Gerinda', 'jumlah' => '2']],
            'tanda_tangan' => 'data:image/png;base64,abc',
            'status' => HsePlan::STATUS_APPROVED,
        ]);

        if (! empty($attributes)) {
            $hsePlan->forceFill($attributes)->save();
        }

        return $hsePlan->fresh();
    }

    private function makeContractor(array $attributes = []): Contractor
    {
        $contractor = Contractor::create([
            'token' => Str::random(40),
            'vendor' => 'PT Contoh Kontraktor',
            'pic' => 'Budi Santoso',
            'jenis_pekerjaan' => 'umum',
            'telepon' => '08123456789',
            'nama_pekerjaan' => 'Pekerjaan uji.',
            'tanggal_mulai' => now()->subDays(5)->toDateString(),
            'tanggal_selesai' => now()->subDay()->toDateString(),
            'jumlah_pekerja' => 5,
            'lokasi' => 'Gudang Madiun',
            'site' => 'Madiun',
            'status' => Contractor::STATUS_FINAL,
            'approval_status' => Contractor::APPROVAL_APPROVED,
        ]);

        if (! empty($attributes)) {
            $contractor->forceFill($attributes)->save();
        }

        return $contractor->fresh();
    }
}
