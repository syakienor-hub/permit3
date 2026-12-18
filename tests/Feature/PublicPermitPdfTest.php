<?php

namespace Tests\Feature;

use App\Models\Permit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicPermitPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_permit_pdf_through_signed_url(): void
    {
        $permit = $this->makePermit();

        $url = URL::signedRoute('public.permits.pdf', ['permit' => $permit->id]);

        $this->get($url)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_guest_can_download_permit_pdf_through_signed_url(): void
    {
        $permit = $this->makePermit();

        $url = URL::signedRoute('public.permits.pdf.download', ['permit' => $permit->id]);

        $response = $this->get($url);

        $response->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
    }

    public function test_permit_pdf_requires_valid_signature(): void
    {
        $permit = $this->makePermit();

        $this->get("/ajukan-permit/{$permit->id}/pdf")->assertForbidden();
        $this->get("/ajukan-permit/{$permit->id}/pdf/download")->assertForbidden();
    }

    public function test_status_check_displays_pdf_actions(): void
    {
        $permit = $this->makePermit(['telepon' => '08123456789']);

        $this->post('/cek-status', [
            'jenis' => 'permit',
            'tanggal_mulai' => $permit->tanggal_mulai->toDateString(),
            'telepon' => '08123456789',
        ])
            ->assertOk()
            ->assertSee('Lihat PDF')
            ->assertSee('Unduh PDF');
    }

    private function makePermit(array $attributes = []): Permit
    {
        return Permit::create(array_merge([
            'no_permit'       => 'WP-TEST-' . strtoupper(bin2hex(random_bytes(4))),
            'nama_pekerjaan'  => 'Pekerjaan Uji',
            'kontraktor'      => 'PT Contoh Kontraktor',
            'lokasi'          => 'Area Produksi',
            'tipe'            => 'Internal',
            'site'            => 'Madiun',
            'divisi_pengaju'  => 'Divisi Teknik',
            'telepon'         => '08123456789',
            'tanggal_mulai'   => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
        ], $attributes));
    }
}
