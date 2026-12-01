<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Permit;
use Barryvdh\DomPDF\Facade\Pdf;

class PermitPdfController extends Controller
{
    /** Tampilkan PDF permit di browser (untuk dicetak). */
    public function viewPdf(Permit $permit)
    {
        return $this->permitPdf($permit)->stream($this->permitPdfName($permit));
    }

    /** Unduh PDF permit. */
    public function downloadPdf(Permit $permit)
    {
        return $this->permitPdf($permit)->download($this->permitPdfName($permit));
    }

    private function permitPdf(Permit $permit)
    {
        return Pdf::loadView('divisi.permits.pdf', compact('permit'))
            ->setPaper('A4', 'portrait')
            ->setOptions(['defaultFont' => 'sans-serif']);
    }

    private function permitPdfName(Permit $permit): string
    {
        return 'Permit-' . str_replace('/', '-', $permit->no_permit) . '.pdf';
    }
}
