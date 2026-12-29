<?php

namespace Tests\Feature;

use App\Models\Permit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermitNumberGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_permits_are_numbered_per_site_per_year(): void
    {
        $year = now()->year;

        $this->post('/ajukan-permit', array_merge($this->payload('Madiun'), [
            'divisi_pengaju' => 'Divisi Teknik',
        ]))->assertRedirect();

        $this->post('/ajukan-permit', array_merge($this->payload('Banyuwangi'), [
            'divisi_pengaju' => 'Divisi Teknik',
        ]))->assertRedirect();

        $this->post('/ajukan-permit', array_merge($this->payload('Madiun'), [
            'divisi_pengaju' => 'Divisi Teknik',
        ]))->assertRedirect();

        $this->assertSame([
            "WP/001/INKA-MDN/{$year}",
            "WP/001/INKA-BWI/{$year}",
            "WP/002/INKA-MDN/{$year}",
        ], Permit::orderBy('id')->pluck('no_permit')->all());
    }

    public function test_public_permit_uses_site_code_and_running_number(): void
    {
        $year = now()->year;

        $this->post('/ajukan-permit', array_merge($this->payload('Banyuwangi'), [
            'divisi_pengaju'   => 'Divisi Produksi',
            'tanda_tangan'     => 'data:image/png;base64,TEST',
            'action'           => 'submit',
        ]))->assertRedirect();

        $permit = Permit::latest('id')->firstOrFail();

        $this->assertSame("WP/001/INKA-BWI/{$year}", $permit->no_permit);
        $this->assertSame('Banyuwangi', $permit->site);
    }

    private function payload(string $site): array
    {
        return [
            'tipe'           => 'Internal',
            'site'           => $site,
            'nama_pekerjaan' => 'Pekerjaan ' . $site,
            'kontraktor'     => 'PT Contoh Kontraktor',
            'lokasi'         => 'Area Produksi',
            'tanggal_mulai'  => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'jam_mulai'      => '08:00',
            'jam_selesai'    => '17:00',
            'action'         => 'draft',
        ];
    }
}
