<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\HsePlan;
use App\Models\Permit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class StatusCheckController extends Controller
{
    /** Jenis pengajuan yang bisa dicek statusnya. */
    private const TYPES = ['permit', 'hse-plan'];

    /** Form cek status terpadu (permit, HSE Plan). */
    public function create(Request $request)
    {
        return view('public.status-check', ['jenis' => $this->resolveType($request->query('jenis'))]);
    }

    /** Cari data berdasarkan jenis pengajuan + tanggal mulai pekerjaan + nomor telepon PIC. */
    public function show(Request $request)
    {
        $jenis = $this->resolveType($request->input('jenis'));

        $validated = $request->validate([
            'jenis' => 'required|in:' . implode(',', self::TYPES),
            'tanggal_mulai' => 'required|date',
            'telepon' => 'required|string|max:50',
        ]);

        $tanggalMulai = $validated['tanggal_mulai'];
        $telepon = $validated['telepon'];

        return match ($jenis) {
            'permit' => $this->checkPermit($tanggalMulai, $telepon),
            'hse-plan' => $this->checkHsePlan($tanggalMulai, $telepon),
        };
    }

    private function checkPermit(string $tanggalMulai, string $telepon)
    {
        $tanggal = Carbon::parse($tanggalMulai)->toDateString();
        $phone = $this->normalizePhone($telepon);

        $permit = Permit::whereDate('tanggal_mulai', $tanggal)
            ->orderByDesc('id')
            ->get()
            ->first(fn (Permit $item) => $phone !== '' && $this->normalizePhone((string) $item->telepon) === $phone);

        if (! $permit) {
            return $this->notFound('permit', $tanggalMulai, $telepon, 'Data permit tidak ditemukan. Periksa kembali tanggal mulai pekerjaan dan nomor telepon PIC yang dipakai saat mengajukan.');
        }

        return view('public.status-check', [
            'jenis' => 'permit',
            'permit' => $permit,
            'successUrl' => URL::signedRoute('public.permits.success', ['permit' => $permit->id]),
            'cancelUrl' => URL::signedRoute('public.permits.cancel.show', ['permit' => $permit->id]),
            'pdfViewUrl' => URL::signedRoute('public.permits.pdf', ['permit' => $permit->id]),
            'pdfDownloadUrl' => URL::signedRoute('public.permits.pdf.download', ['permit' => $permit->id]),
        ]);
    }

    private function checkHsePlan(string $tanggalMulai, string $telepon)
    {
        $tanggal = Carbon::parse($tanggalMulai)->toDateString();
        $phone = $this->normalizePhone($telepon);

        $hsePlan = HsePlan::whereDate('tanggal_mulai', $tanggal)
            ->orderByDesc('id')
            ->get()
            ->first(fn (HsePlan $item) => $phone !== '' && $this->normalizePhone((string) $item->telepon) === $phone);

        if (! $hsePlan) {
            return $this->notFound('hse-plan', $tanggalMulai, $telepon, 'Data HSE Plan tidak ditemukan. Periksa kembali tanggal mulai pekerjaan dan nomor telepon PIC yang dipakai saat mengajukan.');
        }

        return view('public.status-check', ['jenis' => 'hse-plan', 'hsePlan' => $hsePlan]);
    }

    private function notFound(string $jenis, string $tanggalMulai, string $telepon, string $message)
    {
        return redirect('/cek-status?jenis=' . urlencode($jenis))
            ->withInput(['tanggal_mulai' => $tanggalMulai, 'telepon' => $telepon])
            ->withErrors(['tanggal_mulai' => $message]);
    }

    private function resolveType(mixed $jenis): string
    {
        return is_string($jenis) && in_array($jenis, self::TYPES, true) ? $jenis : 'permit';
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
