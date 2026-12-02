<?php

namespace App\Services;

use App\Models\Permit;
use App\Models\PermitSequence;
use Illuminate\Support\Facades\DB;

class PermitNumberGenerator
{
    /**
     * Buat nomor permit berurutan per site per tahun.
     * Format: WP/{urut 3 digit}/{INKA-MDN|INKA-BWI}/{tahun}
     */
    public function generate(string $site): string
    {
        $siteCode = Permit::SITE_CODES[$site] ?? Permit::SITE_CODES['Madiun'];
        $year = now()->year;

        return DB::transaction(function () use ($siteCode, $year) {
            DB::table('permit_sequences')->insertOrIgnore([
                'site_code'   => $siteCode,
                'year'        => $year,
                'last_number' => 0,
            ]);

            $sequence = PermitSequence::where('site_code', $siteCode)
                ->where('year', $year)
                ->lockForUpdate()
                ->firstOrFail();

            $next = $sequence->last_number + 1;
            $sequence->last_number = $next;
            $sequence->save();

            return sprintf('WP/%03d/%s/%d', $next, $siteCode, $year);
        });
    }
}
