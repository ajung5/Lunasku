<?php

namespace App\Console\Commands;

use App\Mail\InstallmentReminderMail;
use App\Models\Installment;
use App\Models\User;
use App\Services\AccountRecovery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class SendInstallmentReminders extends Command
{
    protected $signature = 'lunasku:remind {--dry-run : Hitung calon pengingat tanpa mengirim email}';
    protected $description = 'Kirim pengingat cicilan belum dibayar H-7, H-5, H-3 dan H-1 (WIB)';

    private function eligible()
    {
        return Installment::query()->whereDoesntHave('payment')
            ->whereHas('debt', fn ($q) => $q->whereNull('archived_at'));
    }

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        if (!$dry && !config('lunasku.reminders_enabled')) {
            $this->info('Pengingat dinonaktifkan.');
            return self::SUCCESS;
        }
        $base = AccountRecovery::baseUrl();
        if (!$dry && $base === null) {
            $this->error('Periksa APP_URL dan konfigurasi mail.');
            return self::FAILURE;
        }
        $today = now('Asia/Jakarta')->startOfDay();
        $dates = [];
        foreach ([7, 5, 3, 1] as $days) {
            $dates[$today->copy()->addDays($days)->toDateString()] = $days;
        }
        $sent = $failed = $candidates = 0;
        $this->eligible()->whereIn('due_on', array_keys($dates))->with('debt')
            ->chunkById(100, function ($items) use ($dates, $base, $dry, &$sent, &$failed, &$candidates) {
                foreach ($items as $item) {
                    $due = $item->due_on->toDateString();
                    $key = ['installment_id' => $item->id, 'due_on' => $due, 'days_before' => $dates[$due]];
                    $user = User::where('role', 'user')->find($item->debt?->user_id);
                    if (!$user || !filter_var($user->email, FILTER_VALIDATE_EMAIL) || DB::table('installment_reminders')->where($key)->exists()) {
                        continue;
                    }
                    $candidates++;
                    if ($dry) {
                        continue;
                    }
                    // Unique database claim prevents simultaneous scheduler/manual sends.
                    if (!DB::table('installment_reminders')->insertOrIgnore($key + ['claimed_at' => now()])) {
                        continue;
                    }
                    $current = $this->eligible()->with('debt')->whereDate('due_on', $due)->find($item->id);
                    $recipient = $current ? User::where('role', 'user')->find($current->debt?->user_id) : null;
                    if (!$current || !$recipient || !filter_var($recipient->email, FILTER_VALIDATE_EMAIL)) {
                        DB::table('installment_reminders')->where($key)->whereNull('sent_at')->delete();
                        continue;
                    }
                    try {
                        Mail::to($recipient->email)->send(new InstallmentReminderMail(
                            $dates[$due], $current->debt->name, $current->debt->creditor,
                            (int) $current->number, $current->due_on->locale('id')->translatedFormat('j F Y'),
                            (int) $current->amount, $base.route('schedule', [], false)
                        ));
                    } catch (\Throwable) {
                        // Release known failed attempts for the next run that day.
                        DB::table('installment_reminders')->where($key)->whereNull('sent_at')->delete();
                        Log::warning('LunasKU reminder mail failed.', ['installment_id' => $item->id, 'days_before' => $dates[$due]]);
                        $failed++;
                        continue;
                    }
                    DB::table('installment_reminders')->where($key)->update(['sent_at' => now()]);
                    $sent++;
                }
            });
        $this->info("Kandidat: $candidates | Terkirim: $sent | Gagal: $failed".($dry ? ' | DRY RUN' : ''));
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
