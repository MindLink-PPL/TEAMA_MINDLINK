<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\WellbeingCheckInReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendWeeklyWellbeingReminders extends Command
{
    protected $signature = 'app:send-weekly-wellbeing-reminders
        {--test-user= : Send a test reminder to one student ID}';

    protected $description = 'Send weekly wellbeing check-in reminders to students';

    public function handle(): int
    {
        $weekKey = now()->startOfWeek()->toDateString();

        $students = $this->option('test-user')
            ? User::where('id', $this->option('test-user'))
                ->where('role', 'student')
                ->get()
            : User::where('role', 'student')->get();

        if ($students->isEmpty()) {
            $this->warn('No students found.');
            return self::SUCCESS;
        }

        foreach ($students as $student) {
            $alreadySent = $student->notifications()
                ->where('type', WellbeingCheckInReminderNotification::class)
                ->whereRaw(
                    "JSON_UNQUOTE(JSON_EXTRACT(data, '$.week_key')) = ?",
                    [$weekKey]
                )
                ->exists();

            if ($alreadySent) {
                $this->line("Skipped student #{$student->id}: reminder already sent this week.");
                continue;
            }

            $student->notify(new WellbeingCheckInReminderNotification());

            $this->info("Sent weekly wellbeing reminder to student #{$student->id}.");
        }

        return self::SUCCESS;
    }
}
