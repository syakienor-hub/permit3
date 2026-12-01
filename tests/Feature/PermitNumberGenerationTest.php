<?php

namespace Tests\Feature;

use App\Models\Permit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermitNumberGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_divisi_permits_are_numbered_per_site_per_year(): void
    {
        $divisi = User::factory()->create(['role' => 'divisi']);
        $year = now()->year;

        $this->actingAs($divisi)
            ->post('/divisi/permits', $this->payload('Madiun'))
            ->assertRedirect('/divisi/dashboard');

        $this->actingAs($divisi)
            ->post('/divisi/permits', $this->payload('Banyuwangi'))
            ->assertRedirect('/divisi/dashboard');

        $this->actingAs($divisi)
            ->post('/divisi/permits', $this->payload('Madiun'))
            ->assertRedirect('/divisi/dashboard');

        $this->assertSame([
            "WP/0001/INKA-MDN/{$year}",
            "WP/0001/INKA-BWI/{$year}",
            "WP/0002/INKA-MDN/{$year}",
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

        $this->assertSame("WP/0001/INKA-BWI/{$year}", $permit->no_permit);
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
            'action'         => 'draft',
        ];
    }
}
