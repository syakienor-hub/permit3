<?php

namespace Tests\Feature;

use App\Models\Permit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CloseExpiredPermitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_permit_is_closed_after_end_date_passes(): void
    {
        $permit = $this->makePermit([
            'status'          => 'Active',
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);

        $this->artisan('permits:close-expired')->assertExitCode(0);

        $permit->refresh();
        $this->assertSame('Closed', $permit->status);
        $this->assertNotNull($permit->closed_at);
    }

    public function test_active_permit_ending_today_or_later_stays_active(): void
    {
        $today = $this->makePermit([
            'status'          => 'Active',
            'tanggal_selesai' => now()->toDateString(),
        ]);
        $future = $this->makePermit([
            'status'          => 'Active',
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
        ]);

        $this->artisan('permits:close-expired')->assertExitCode(0);

        $this->assertSame('Active', $today->fresh()->status);
        $this->assertSame('Active', $future->fresh()->status);
    }

    public function test_active_permit_without_end_date_is_ignored(): void
    {
        $permit = $this->makePermit([
            'status'          => 'Active',
            'tanggal_selesai' => null,
        ]);

        $this->artisan('permits:close-expired')->assertExitCode(0);

        $this->assertSame('Active', $permit->fresh()->status);
    }

    public function test_non_active_permits_are_not_touched(): void
    {
        $cancelled = $this->makePermit([
            'status'          => 'Cancelled',
            'tanggal_selesai' => now()->subDays(2)->toDateString(),
        ]);
        $alreadyClosed = $this->makePermit([
            'status'          => 'Closed',
            'tanggal_selesai' => now()->subDays(2)->toDateString(),
        ]);

        $this->artisan('permits:close-expired')->assertExitCode(0);

        $this->assertSame('Cancelled', $cancelled->fresh()->status);
        $this->assertSame('Closed', $alreadyClosed->fresh()->status);
    }

    public function test_permit_requires_start_and_end_dates(): void
    {
        $divisi = User::factory()->create(['role' => 'divisi']);

        $this->actingAs($divisi)->post('/divisi/permits', [
            'tipe'           => 'Internal',
            'site'           => 'Madiun',
            'nama_pekerjaan' => 'Pekerjaan Tanpa Tanggal',
            'kontraktor'     => 'PT Contoh Kontraktor',
            'lokasi'         => 'Area Produksi',
            'action'         => 'draft',
        ])->assertSessionHasErrors(['tanggal_mulai', 'tanggal_selesai']);

        $this->assertSame(0, Permit::count());
    }

    private function makePermit(array $attributes = []): Permit
    {
        $permit = Permit::create([
            'no_permit'       => 'WP-TEST-' . strtoupper(bin2hex(random_bytes(4))),
            'nama_pekerjaan'  => 'Pekerjaan Uji',
            'kontraktor'      => 'PT Contoh Kontraktor',
            'lokasi'          => 'Area Produksi',
            'tipe'            => 'Internal',
            'site'            => 'Madiun',
            'divisi_pengaju'  => 'Divisi Teknik',
            'telepon'         => '08123456789',
            'tanggal_mulai'   => now()->subDays(5)->toDateString(),
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);

        if (! empty($attributes)) {
            $permit->forceFill($attributes)->save();
        }

        return $permit->fresh();
    }
}
