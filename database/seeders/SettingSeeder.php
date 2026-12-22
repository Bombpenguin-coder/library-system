<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['school_name', "Army's Angels Integrated School Inc.", 'general', 'Official school name displayed on reports and receipts.'],
            ['school_address', '301 Salazar, Taguig, 1630 Metro Manila', 'general', 'School address displayed on printed reports.'],
            ['library_open_time', '07:00', 'general', 'Daily library opening time (24-hour format).'],
            ['library_close_time', '18:00', 'general', 'Daily library closing time (24-hour format).'],
            ['school_year', '2026-2027', 'general', 'Active school year label.'],
            ['retention_years', null, 'general', 'Years to retain old borrowing records (pending confirmation).'],

            ['fines_enabled', false, 'fines', 'Enable overdue fine assessment (disabled per current school policy).'],
            ['grace_period_days', 0, 'fines', 'Days after due date before overdue penalties apply.'],

            ['email_enabled', false, 'notifications', 'Enable automated SMTP email notifications.'],
            ['sms_enabled', false, 'notifications', 'Enable SMS gateway notifications.'],
            ['due_reminder_days_before', 1, 'notifications', 'Days before due date to send reminders.'],
        ];

        foreach ($settings as [$key, $value, $group, $description]) {
            Setting::setValue($key, $value, $group, $description);
        }
    }
}