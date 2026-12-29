<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Classification;
use App\Models\Permit;
use App\Models\PermitDocument;
use App\Services\PermitMailNotifier;
use App\Services\PermitNumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class PermitController extends Controller
{
    /** Tampilkan form wizard publik (tanpa login) */
    public function create()
    {
        return view('public.permits.create');
    }

    /** Simpan permit publik — langsung Review Staff, user_id = null */
    public function store(Request $request)
    {
        $request->validate([
            'divisi_pengaju'   => 'required|string|max:255',
            'tipe'             => 'required|in:Internal,Eksternal',
            'site'             => 'required|in:Madiun,Banyuwangi',
            'nama_pekerjaan'   => 'required|string|max:255',
            'kontraktor'       => 'nullable|string|max:255',
            'lokasi'           => 'required|string|max:255',
            'penanggung_jawab' => 'nullable|string|max:255',
            'telepon'          => 'nullable|string|max:50',
            'tanggal_mulai'    => 'required|date',
            'tanggal_selesai'  => 'required|date|after_or_equal:tanggal_mulai',
            'jam_mulai'        => ['required', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'jam_selesai'      => ['required', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'tanda_tangan'     => 'nullable|string',
        ]);

        // Dokumen pendukung bersifat opsional untuk Internal maupun Eksternal.
        if ($request->has('dokumen')) {
            $request->validate([
                'dokumen'             => 'array',
                'dokumen.*.nama'      => 'required|string|max:255',
                'dokumen.*.deskripsi' => 'required|string|max:500',
                'dokumen.*.file'      => 'required|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif',
            ]);
        }

        $permit = DB::transaction(function () use ($request) {
            $site = $request->input('site', 'Madiun');
            $noPermit = app(PermitNumberGenerator::class)->generate($site);

            $permit = Permit::create([
                'no_permit'             => $noPermit,
                'user_id'               => null,
                'divisi_pengaju'        => $request->divisi_pengaju,
                'tipe'                  => $request->input('tipe', 'Internal'),
                'site'                  => $site,
                'nama_pekerjaan'        => $request->nama_pekerjaan,
                'kontraktor'            => $request->input('kontraktor') ?: $request->divisi_pengaju,
                'lokasi'                => $request->lokasi,
                'penanggung_jawab'      => $request->penanggung_jawab,
                'telepon'               => $request->telepon,
                'tanggal_mulai'         => $request->tanggal_mulai,
                'tanggal_selesai'       => $request->tanggal_selesai,
                'jam_mulai'             => $request->jam_mulai,
                'jam_selesai'           => $request->jam_selesai,
                'klasifikasi_pekerjaan' => $request->input('klasifikasi_pekerjaan', []),
                'daftar_pekerja'        => $request->input('daftar_pekerja', []),
                'peralatan_kerja'       => $request->input('peralatan_kerja', []),
                'bahaya_pekerjaan'      => $request->input('bahaya_pekerjaan', []),
                'bahaya_lainnya'        => $request->bahaya_lainnya,
                'tindakan_pencegahan'   => $request->input('tindakan_pencegahan', []),
                'pencegahan_lainnya'    => $request->pencegahan_lainnya,
                'apd'                   => $request->input('apd', []),
                'apd_lainnya'           => $request->apd_lainnya,
                'tanda_tangan'          => $request->input('tanda_tangan'),
            ]);

            $permit->forceFill([
                'status'       => 'Review Staff',
                'submitted_at' => now(),
            ])->save();

            $klasifikasiSelected = (array) $request->input('klasifikasi_pekerjaan', []);
            if (!empty($klasifikasiSelected)) {
                $cIds = Classification::whereIn('code', $klasifikasiSelected)->pluck('id');
                $permit->classifications()->sync($cIds);
            }

            $dokumenInput = $request->input('dokumen', []);
            $dokumenFiles = $request->file('dokumen', []);

            foreach ($dokumenInput as $i => $doc) {
                if (!isset($dokumenFiles[$i]['file'])) {
                    continue;
                }
                $file = $dokumenFiles[$i]['file'];
                $ext = $file->getClientOriginalExtension();
                $filename = time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                $path = $file->storeAs('permits/' . $permit->id, $filename);

                PermitDocument::create([
                    'permit_id'    => $permit->id,
                    'nama_dokumen' => $doc['nama'] ?? 'Dokumen',
                    'deskripsi'    => $doc['deskripsi'] ?? null,
                    'file_path'    => $path,
                    'file_type'    => $ext,
                    'file_size'    => $file->getSize(),
                ]);
            }

            return $permit;
        });

        if ($permit->status === 'Review Staff') {
            PermitMailNotifier::notifyStaff($permit);
        }

        return redirect(URL::signedRoute('public.permits.success', ['permit' => $permit->id]));
    }

    /** Halaman sukses setelah submit publik (signed URL, dapat dibuka ulang) */
    public function success(Permit $permit)
    {
        return view('public.permits.success', [
            'permit' => $permit,
            'cancelUrl' => URL::signedRoute('public.permits.cancel.show', ['permit' => $permit->id]),
            'successUrl' => URL::signedRoute('public.permits.success', ['permit' => $permit->id]),
        ]);
    }
}
