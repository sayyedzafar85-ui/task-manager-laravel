<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data: 2 admins, 6 users, 6 projects and 31 tasks.
 *
 *   admin@taskmanager.test  / Admin@12345  (admin)
 *   daniel@taskmanager.test / Admin@12345  (admin)
 *   john, sara, ahmed, emily, luca, priya @taskmanager.test / User@12345
 *
 * Due dates are relative to the day you seed. Four open tasks are already
 * past due, so the first overdue sweep turns them OVERDUE.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->user('Admin', 'admin@taskmanager.test', 'Admin@12345', Role::Admin);
        $daniel = $this->user('Daniel Borg', 'daniel@taskmanager.test', 'Admin@12345', Role::Admin);

        $john = $this->user('John Carter', 'john@taskmanager.test', 'User@12345', Role::User);
        $sara = $this->user('Sara Khan', 'sara@taskmanager.test', 'User@12345', Role::User);
        $ahmed = $this->user('Ahmed Raza', 'ahmed@taskmanager.test', 'User@12345', Role::User);
        $emily = $this->user('Emily Zammit', 'emily@taskmanager.test', 'User@12345', Role::User);
        $luca = $this->user('Luca Vella', 'luca@taskmanager.test', 'User@12345', Role::User);
        $priya = $this->user('Priya Nair', 'priya@taskmanager.test', 'User@12345', Role::User);

        // title, assignee, status, priority, due in (days), description
        $this->tasks($this->project($admin, 'Website Redesign', 'Refresh the marketing site and move it to the new CMS.'), [
            ['Design new homepage layout', $john, TaskStatus::InProgress, TaskPriority::High, 5, 'Two layout options in Figma, mobile first. Marketing signs off before we build.'],
            ['Write copy for services pages', $sara, TaskStatus::Todo, TaskPriority::Medium, 10, 'Six service pages, under 300 words each, following the new tone of voice guide.'],
            ['Set up redirects from old URLs', $john, TaskStatus::Todo, TaskPriority::Low, -2, '301 redirects for every old blog and service URL so we keep our search rankings.'],
            ['Compress and upload images', $sara, TaskStatus::Done, TaskPriority::Low, -4, 'Convert hero and gallery images to WebP and upload them to the new media library.'],
            ['Accessibility audit', $emily, TaskStatus::Todo, TaskPriority::Medium, 12, 'Run axe plus a keyboard-only pass on the main templates. Log each issue separately.'],
            ['Set up GA4 events', $emily, TaskStatus::Done, TaskPriority::Medium, 2, 'Track contact form submits, brochure downloads and outbound clicks.'],
        ]);

        $this->tasks($this->project($admin, 'CRM Migration', 'Move customer records and sales pipelines to the new CRM.'), [
            ['Export contacts from old CRM', $john, TaskStatus::Done, TaskPriority::High, -6, 'Full CSV export including archived contacts. Check row counts against the old system.'],
            ['Map custom fields', $sara, TaskStatus::InProgress, TaskPriority::High, -1, 'Match the custom fields from the old CRM to the new schema and list anything we drop.'],
            ['Remove duplicate contacts', $ahmed, TaskStatus::Closed, TaskPriority::Medium, -5, 'Merge duplicates by email before the import.'],
            ['Rebuild sales pipeline stages', $ahmed, TaskStatus::InProgress, TaskPriority::Medium, 6, 'Same stages as today, plus a "Contract sent" step the sales team asked for.'],
            ['Train sales team on new CRM', $john, TaskStatus::Todo, TaskPriority::Medium, 14, 'One hour session plus a short recorded walkthrough for anyone who misses it.'],
        ]);

        $this->tasks($this->project($daniel, 'Student Onboarding Portal', 'Self-service onboarding for new students: documents, deposit and welcome info.'), [
            ['Draft onboarding checklist', $sara, TaskStatus::Todo, TaskPriority::Medium, 7, 'Everything a new student has to do before day one, in the right order.'],
            ['Build document upload form', $john, TaskStatus::Todo, TaskPriority::High, 4, 'Passport, transcripts and proof of address. PDF and JPG only, 5 MB limit.'],
            ['Student dashboard wireframes', $emily, TaskStatus::InProgress, TaskPriority::High, 8, 'Progress bar, missing documents and next steps on one screen.'],
            ['Welcome email sequence', $emily, TaskStatus::Done, TaskPriority::Low, -3, 'Three emails: welcome, documents reminder and first week info.'],
            ['Online deposit payment', $ahmed, TaskStatus::Todo, TaskPriority::High, 15, 'Card payment for the course deposit with a PDF receipt by email.'],
        ]);

        $this->tasks($this->project($daniel, 'Mobile App Launch', 'First release of the student app on Android and iOS.'), [
            ['Fix login crash on Android 12', $luca, TaskStatus::Todo, TaskPriority::High, -3, 'Crashes right after the splash screen on Android 12 devices. Stack trace is in the beta feedback.'],
            ['Push notifications for reminders', $luca, TaskStatus::InProgress, TaskPriority::Medium, 9, 'Reminder one day before a task is due. Users can turn it off in settings.'],
            ['Offline mode for task list', $luca, TaskStatus::Todo, TaskPriority::Medium, 21, 'Cache the last synced list and show a banner when the device is offline.'],
            ['Collect beta tester feedback', $sara, TaskStatus::Done, TaskPriority::Medium, -8, 'Short survey for the 20 beta students and a summary of the top issues.'],
            ['App Store screenshots and listing', $emily, TaskStatus::Todo, TaskPriority::Low, 18, 'Five screenshots per store, short description and privacy details.'],
        ]);

        $this->tasks($this->project($admin, 'Marketing Campaign Q1', 'January intake campaign across email, social and partner agencies.'), [
            ['Campaign landing page', $emily, TaskStatus::InProgress, TaskPriority::High, 4, 'One page with the course list, an enquiry form and UTM tracking.'],
            ['Social media content calendar', $sara, TaskStatus::Done, TaskPriority::Medium, -2, 'Posts for Instagram and LinkedIn for the first six weeks.'],
            ['Partner agency briefing', $ahmed, TaskStatus::Todo, TaskPriority::Low, -4, 'Send the agencies the new course list, fees and campaign assets.'],
            ['Get budget approval from finance', $sara, TaskStatus::Todo, TaskPriority::High, 5, 'Final numbers for paid ads and agency commission.'],
            ['January newsletter', $emily, TaskStatus::Todo, TaskPriority::Medium, 25, 'Intake dates, scholarship news and two student stories.'],
        ]);

        $this->tasks($this->project($daniel, 'Internal IT Upgrade', 'Hardware refresh and security improvements for the office.'), [
            ['Update password policy', $priya, TaskStatus::Closed, TaskPriority::High, -7, 'Minimum 12 characters and no reuse of the last five passwords.'],
            ['Set up nightly database backups', $priya, TaskStatus::Done, TaskPriority::High, -10, 'Nightly backup to cloud storage, kept for 30 days. Restore tested once.'],
            ['Replace office Wi-Fi access points', $priya, TaskStatus::InProgress, TaskPriority::Medium, 11, 'Four new access points. Install them after hours so nobody loses the connection.'],
            ['Enable 2FA on company email', $john, TaskStatus::InProgress, TaskPriority::High, 3, 'Turn it on for everyone and help staff set up the authenticator app.'],
            ['Laptop refresh for sales team', $priya, TaskStatus::Todo, TaskPriority::Medium, 20, 'Order six laptops, move the data over and wipe the old ones.'],
        ]);
    }

    private function user(string $name, string $email, string $password, Role $role): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ]);
    }

    private function project(User $owner, string $name, string $description): Project
    {
        return Project::factory()->create([
            'name' => $name,
            'description' => $description,
            'created_by' => $owner->id,
        ]);
    }

    private function tasks(Project $project, array $tasks): void
    {
        foreach ($tasks as [$title, $assignee, $status, $priority, $dueInDays, $description]) {
            $closed = $status === TaskStatus::Closed;

            Task::factory()->create([
                'project_id' => $project->id,
                'assigned_to' => $assignee->id,
                'created_by' => $project->created_by,
                'title' => $title,
                'description' => $description,
                'status' => $status,
                'priority' => $priority,
                'due_date' => now()->addDays($dueInDays)->toDateString(),
                'closed_by' => $closed ? $project->created_by : null,
                'closed_at' => $closed ? now()->subDay() : null,
            ]);
        }
    }
}
