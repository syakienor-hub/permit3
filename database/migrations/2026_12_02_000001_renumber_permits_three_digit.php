<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Samakan nomor permit lama ke format 3 digit per-site per-tahun:
     * WP/{urut 3 digit}/{INKA-MDN|INKA-BWI}/{tahun}
     *
     * Urutan ditentukan dari created_at lalu id (tie-break) dalam grup site+tahun,
     * sehingga nomor lama (termasuk format 4 digit) dirapikan tanpa mengubah urutan.
     */
    public function up(): void
    {
        $siteCodes = [
            'Madiun'     => 'INKA-MDN',
            'Banyuwangi' => 'INKA-BWI',
        ];

        $permits = DB::table('permits')
            ->select(['id', 'site', 'created_at'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($permits->isEmpty()) {
            return;
        }

        $groups = [];
        foreach ($permits as $permit) {
            $siteCode = $siteCodes[$permit->site] ?? $siteCodes['Madiun'];
            $year = $permit->created_at
                ? Carbon::parse($permit->created_at)->year
                : now()->year;

            $groups[$siteCode . '|' . $year][] = $permit->id;
        }

        DB::transaction(function () use ($groups) {
            // Pass 1: pindahkan ke nilai sementara agar tidak bentrok dengan unique index.
            foreach ($groups as $ids) {
                foreach ($ids as $id) {
                    DB::table('permits')
                        ->where('id', $id)
                        ->update(['no_permit' => 'TMP-' . $id]);
                }
            }

            // Pass 2: set nomor final 3 digit + sinkronkan counter.
            foreach ($groups as $groupId => $ids) {
                [$siteCode, $year] = explode('|', $groupId);
                $year = (int) $year;

                $sequence = 0;
                foreach ($ids as $id) {
                    $sequence++;
                    $noPermit = sprintf('WP/%03d/%s/%d', $sequence, $siteCode, $year);

                    DB::table('permits')
                        ->where('id', $id)
                        ->update(['no_permit' => $noPermit]);
                }

                DB::table('permit_sequences')->updateOrInsert(
                    ['site_code' => $siteCode, 'year' => $year],
                    ['last_number' => $sequence]
                );
            }
        });
    }

    public function down(): void
    {
        // Renumbering tidak dapat dibalik otomatis.
    }
};
