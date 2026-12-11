<?php

use App\Models\Contractor;
use App\Models\HsePlan;
use App\Models\Permit;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('permit:test-email {role=staff} {site?}', function ($role, $site = null) {
    $role = strtolower($role);
    if (! in_array($role, ['staff', 'manager'])) {
        $this->error("Role harus 'staff' atau 'manager'.");
        return 1;
    }

    if ($site && ! in_array($site, \App\Models\Permit::SITES, true)) {
        $this->error('Site harus salah satu dari: ' . implode(', ', \App\Models\Permit::SITES) . '.');
        return 1;
    }

    $permitQuery = \App\Models\Permit::with('user')->latest();
    if ($site) {
        $permitQuery->where('site', $site);
    }
    $permit = $permitQuery->first();
    if (! $permit) {
        $this->error('Belum ada data permit untuk dijadikan contoh email.');
        return 1;
    }

    $userQuery = \App\Models\User::where('role', $role)
        ->where('is_active', true)
        ->whereNotNull('email')
        ->where('email', '!=', '');
    if ($role === 'staff' && ($site ?? $permit->site)) {
        $userQuery->where('site', $site ?? $permit->site);
    }
    $recipients = $userQuery->pluck('email')
        ->filter()->unique()->values()->all();

    if (empty($recipients)) {
        $this->error("Tidak ada akun {$role} yang aktif / punya email.");
        return 1;
    }

    // Sengaja tanpa try-catch supaya error SMTP langsung terlihat di terminal.
    \Illuminate\Support\Facades\Mail::to($recipients)
        ->send(new \App\Mail\PermitMasukMail($permit, $role));

    $this->info('Email tes terkirim ke: ' . implode(', ', $recipients));
    $this->info('Contoh permit: ' . $permit->no_permit);
})->purpose('Kirim email tes notifikasi permit masuk ke staff/manager HSE');

/*
 * Tutup otomatis permit Active yang masa pengerjaannya sudah lewat.
 * tanggal_selesai dianggap inklusif: permit baru ditutup setelah tanggal itu lewat.
 */
Artisan::command('permits:close-expired', function () {
    $closed = Permit::where('status', 'Active')
        ->whereDate('tanggal_selesai', '<', today())
        ->update([
            'status'    => 'Closed',
            'closed_at' => now(),
        ]);

    $this->info("Permit ditutup otomatis: {$closed}");
})->purpose('Tutup otomatis permit Active yang sudah lewat tanggal selesai');

/*
 * Tandai HSE Plan yang sudah disetujui sebagai kedaluwarsa setelah
 * tanggal pekerjaan selesai lewat. tanggal_selesai tetap inklusif.
 */
Artisan::command('hse-plans:close-expired', function () {
    $expired = HsePlan::where('status', HsePlan::STATUS_APPROVED)
        ->whereDate('tanggal_selesai', '<', today())
        ->update(['status' => HsePlan::STATUS_EXPIRED]);

    $this->info("HSE Plan kedaluwarsa: {$expired}");
})->purpose('Tandai HSE Plan Approved yang sudah lewat tanggal selesai');

/*
 * Nonaktifkan data kontraktor yang masa pekerjaannya sudah selesai.
 */
Artisan::command('contractors:close-expired', function () {
    $expired = Contractor::where('status', '!=', Contractor::STATUS_EXPIRED)
        ->whereDate('tanggal_selesai', '<', today())
        ->update([
            'status' => Contractor::STATUS_EXPIRED,
            'approval_status' => Contractor::APPROVAL_INACTIVE,
        ]);

    $this->info("Data kontraktor kedaluwarsa: {$expired}");
})->purpose('Nonaktifkan data kontraktor yang sudah lewat tanggal selesai');

Schedule::command('permits:close-expired')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('hse-plans:close-expired')->dailyAt('00:10')->withoutOverlapping();
Schedule::command('contractors:close-expired')->dailyAt('00:15')->withoutOverlapping();
