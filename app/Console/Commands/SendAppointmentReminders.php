<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Notifications\AppointmentReminderNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendAppointmentReminders extends Command
{
    protected $signature = 'app:send-appointment-reminders
        {--test-appointment= : Appointment ID to test}
        {--test-reminder= : Test interval: 24h or 1h}';

    protected $description = 'Send 24-hour and 1-hour appointment reminders';

    public function handle(): int
    {
        $testId = $this->option('test-appointment');
        $testReminder = $this->option('test-reminder');

        // Test mode: send one selected reminder for one appointment.
        if ($testId !== null || $testReminder !== null) {
            if (!$testId || !in_array($testReminder, ['24h', '1h'], true)) {
                $this->error('Use both --test-appointment=ID and --test-reminder=24h or 1h.');
                return self::FAILURE;
            }

            $appointment = Appointment::find($testId);

            if (!$appointment) {
                $this->error('Appointment not found.');
                return self::FAILURE;
            }

            $this->sendReminder($appointment, $testReminder);

            return self::SUCCESS;
        }

        $now = Carbon::now(config('app.timezone'));

        Appointment::with(['student', 'counsellor'])
            ->whereNotIn(DB::raw('LOWER(status)'), ['cancelled', 'completed'])
            ->chunkById(100, function ($appointments) use ($now) {
                foreach ($appointments as $appointment) {
                    if (!$appointment->student || !$appointment->counsellor) {
                        continue;
                    }

                    $appointmentDateTime = Carbon::parse(
                        $appointment->date->format('Y-m-d') . ' ' . $appointment->time,
                        config('app.timezone')
                    );

                    $secondsUntil = $now->diffInSeconds(
                        $appointmentDateTime,
                        false
                    );

                    // Send within a 2-minute window around each reminder time.
                    if ($secondsUntil <= 86400 && $secondsUntil > 86280) {
                        $this->sendReminder($appointment, '24h');
                    }

                    if ($secondsUntil <= 3600 && $secondsUntil > 3480) {
                        $this->sendReminder($appointment, '1h');
                    }
                }
            });

        $this->info('Appointment reminder check completed.');

        return self::SUCCESS;
    }

    private function sendReminder(Appointment $appointment, string $reminderTime): void
    {
        $recipients = [
            $appointment->student,
            $appointment->counsellor,
        ];

        foreach ($recipients as $recipient) {
            if (!$recipient) {
                continue;
            }

            // Prevent the same reminder being sent twice to this recipient.
            $alreadySent = $recipient->notifications()
                ->where('type', AppointmentReminderNotification::class)
                ->whereRaw(
                    "JSON_UNQUOTE(JSON_EXTRACT(data, '$.appointment_id')) = ?",
                    [(string) $appointment->id]
                )
                ->whereRaw(
                    "JSON_UNQUOTE(JSON_EXTRACT(data, '$.reminder_time')) = ?",
                    [$reminderTime]
                )
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $recipient->notify(
                new AppointmentReminderNotification(
                    $appointment->id,
                    $reminderTime,
                    $appointment->date->format('d M Y'),
                    $appointment->time,
                    $appointment->mode
                )
            );
        }

        $this->info(
            "Checked appointment #{$appointment->id} ({$reminderTime})."
        );
    }
}
