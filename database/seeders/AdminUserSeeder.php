<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Role;
use App\Models\Specialization;
use App\Models\Polyclinic;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds the initial admin account plus one demo doctor for development.
 *
 * WHY a separate seeder from RoleAndPermissionSeeder:
 * In production, you run RoleAndPermissionSeeder once and never again.
 * AdminUserSeeder may be run only on first deployment (or skipped and
 * replaced with a manual account creation). Keeping them separate lets
 * you re-run role/permission changes without re-creating user accounts.
 *
 * SECURITY NOTE: The admin password below is for development only.
 * In production, change it immediately after first login.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // ── Super Admin ───────────────────────────────────────────────────────
        $admin = User::firstOrCreate(
            ['email' => 'admin@simrs.test'],
            [
                'name'     => 'System Administrator',
                'password' => Hash::make('Admin@12345'),
                'status'   => UserStatus::Active,
            ]
        );

        $adminRole = Role::whereName('admin')->first();
        if ($adminRole && ! $admin->roles->contains($adminRole)) {
            $admin->roles()->attach($adminRole);
        }

        // ── Demo Doctor ───────────────────────────────────────────────────────
        $doctorUser = User::firstOrCreate(
            ['email' => 'dr.siti@simrs.test'],
            [
                'name'     => 'Siti Aminah',
                'password' => Hash::make('Doctor@12345'),
                'status'   => UserStatus::Active,
            ]
        );

        $doctorRole = Role::whereName('doctor')->first();
        if ($doctorRole && ! $doctorUser->roles->contains($doctorRole)) {
            $doctorUser->roles()->attach($doctorRole);
        }

        $specPd  = Specialization::whereName('Sp.PD')->first();
        $polyInt = Polyclinic::whereCode('INT')->first();

        if ($specPd && $polyInt && ! $doctorUser->doctor) {
            $doctor = Doctor::create([
                'user_id'           => $doctorUser->id,
                'specialization_id' => $specPd->id,
                'polyclinic_id'     => $polyInt->id,
                'employee_number'   => 'EMP-001',
                'str_number'        => 'STR-12345678',
                'phone'             => '081234567890',
                'bio'               => 'Specialist in Internal Medicine with 10 years of experience.',
            ]);

            // Mon–Fri schedule, 08:00–12:00, 20 patients
            foreach ([1, 2, 3, 4, 5] as $day) {
                DoctorSchedule::firstOrCreate(
                    ['doctor_id' => $doctor->id, 'day_of_week' => $day],
                    [
                        'start_time' => '08:00:00',
                        'end_time'   => '12:00:00',
                        'quota'      => 20,
                        'is_active'  => true,
                    ]
                );
            }
        }

        // ── Demo Receptionist ─────────────────────────────────────────────────
        $receptionist = User::firstOrCreate(
            ['email' => 'receptionist@simrs.test'],
            [
                'name'     => 'Budi Santoso',
                'password' => Hash::make('Staff@12345'),
                'status'   => UserStatus::Active,
            ]
        );

        $receptionistRole = Role::whereName('receptionist')->first();
        if ($receptionistRole && ! $receptionist->roles->contains($receptionistRole)) {
            $receptionist->roles()->attach($receptionistRole);
        }

        $this->command->info('Admin, demo doctor, and receptionist accounts seeded.');
        $this->command->table(
            ['Email', 'Password', 'Role'],
            [
                ['admin@simrs.test',         'Admin@12345',  'Administrator'],
                ['dr.siti@simrs.test',        'Doctor@12345', 'Doctor'],
                ['receptionist@simrs.test',   'Staff@12345',  'Receptionist'],
            ]
        );
    }
}