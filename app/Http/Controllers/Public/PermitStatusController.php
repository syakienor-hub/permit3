<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Permit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class PermitStatusController extends Controller
{
    /** Form cek status permit publik. */
    public function create()
    {
        return view('public.permits.status');
    }

    /** Cari permit berdasarkan tanggal mulai pekerjaan + nomor telepon PIC. */
    public function show(Request $request)
    {
        $validated = $request->validate([
            'tanggal_mulai' => 'required|date',
            'telepon'       => 'required|string|max:50',
        ]);

        $tanggalMulai = $validated['tanggal_mulai'];
        $tanggal = Carbon::parse($tanggalMulai)->toDateString();
        $phone = $this->normalizePhone($validated['telepon']);

        $permit = Permit::whereDate('tanggal_mulai', $tanggal)
            ->orderByDesc('id')
            ->get()
            ->first(fn (Permit $item) => $phone !== '' && $this->normalizePhone((string) $item->telepon) === $phone);

        if (! $permit) {
            return back()
                ->withInput($request->only('tanggal_mulai', 'telepon'))
                ->withErrors([
                    'tanggal_mulai' => 'Data permit tidak ditemukan. Periksa kembali tanggal mulai pekerjaan dan nomor telepon PIC yang dipakai saat mengajukan.',
                ]);
        }

        return view('public.permits.status', [
            'permit' => $permit,
            'successUrl' => URL::signedRoute('public.permits.success', ['permit' => $permit->id]),
            'cancelUrl' => URL::signedRoute('public.permits.cancel.show', ['permit' => $permit->id]),
            'pdfViewUrl' => URL::signedRoute('public.permits.pdf', ['permit' => $permit->id]),
            'pdfDownloadUrl' => URL::signedRoute('public.permits.pdf.download', ['permit' => $permit->id]),
        ]);
    }

    /** Samakan format nomor: buang non-digit, ubah +62 menjadi 0. */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0' . $digits;
        }

        return $digits;
    }
}
