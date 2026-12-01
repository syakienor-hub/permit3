<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Renumber seluruh permit lama ke format per-site per-tahun:
     * WP/{urut 4 digit}/{INKA-MDN|INKA-BWI}/{tahun}
     *
     * Urutan ditentukan dari created_at lalu id (tie-break) dalam grup site+tahun.
     * Migrasi ini satu arah: nomor lama tidak bisa dipulihkan otomatis.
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

        // Kelompokkan per site_code + tahun, lalu beri nomor urut.
        $groups = [];
        foreach ($permits as $permit) {
            $siteCode = $siteCodes[$permit->site] ?? $siteCodes['Madiun'];
            $year = $permit->created_at
                ? Carbon::parse($permit->created_at)->year
                : now()->year;

            $groups[$siteCode . '|' . $year][] = $permit->id;
        }

        DB::transaction(function () use ($groups) {
            // Pass 1: pindahkan semua ke nilai sementara agar tidak bentrok dengan
            // unique index saat penomoran ulang.
            foreach ($groups as $groupId => $ids) {
                foreach ($ids as $id) {
                    DB::table('permits')
                        ->where('id', $id)
                        ->update(['no_permit' => 'TMP-' . $id]);
                }
            }

            // Pass 2: set nomor final + isi counter.
            foreach ($groups as $groupId => $ids) {
                [$siteCode, $year] = explode('|', $groupId);
                $year = (int) $year;

                $sequence = 0;
                foreach ($ids as $id) {
                    $sequence++;
                    $noPermit = sprintf('WP/%04d/%s/%d', $sequence, $siteCode, $year);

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
