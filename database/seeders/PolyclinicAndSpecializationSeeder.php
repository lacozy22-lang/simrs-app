<?php

namespace Database\Seeders;

use App\Models\Polyclinic;
use App\Models\Specialization;
use Illuminate\Database\Seeder;

class PolyclinicAndSpecializationSeeder extends Seeder
{
    public function run(): void
    {
        // ── Polyclinics ───────────────────────────────────────────────────────
        $polyclinics = [
            ['name' => 'General Practice',    'code' => 'UMM', 'description' => 'Poli Umum'],
            ['name' => 'Internal Medicine',   'code' => 'INT', 'description' => 'Poli Penyakit Dalam'],
            ['name' => 'Pediatrics',          'code' => 'ANK', 'description' => 'Poli Anak'],
            ['name' => 'Obstetrics & Gynecology', 'code' => 'OBG', 'description' => 'Poli Kebidanan dan Kandungan'],
            ['name' => 'Dentistry',           'code' => 'GIG', 'description' => 'Poli Gigi'],
            ['name' => 'ENT',                 'code' => 'THT', 'description' => 'Poli THT'],
            ['name' => 'Cardiology',          'code' => 'JTG', 'description' => 'Poli Jantung'],
        ];

        foreach ($polyclinics as $data) {
            Polyclinic::firstOrCreate(['code' => $data['code']], array_merge($data, ['is_active' => true]));
        }

        // ── Specializations ───────────────────────────────────────────────────
        $specializations = [
            ['name' => 'Dokter Umum',     'description' => 'General Practitioner'],
            ['name' => 'Sp.PD',           'description' => 'Internal Medicine (Penyakit Dalam)'],
            ['name' => 'Sp.A',            'description' => 'Pediatrics (Ilmu Kesehatan Anak)'],
            ['name' => 'Sp.OG',           'description' => 'Obstetrics & Gynecology'],
            ['name' => 'Sp.B',            'description' => 'Surgery (Bedah)'],
            ['name' => 'Sp.JP',           'description' => 'Cardiology (Jantung dan Pembuluh Darah)'],
            ['name' => 'Sp.THT-KL',       'description' => 'ENT (Telinga Hidung Tenggorok)'],
            ['name' => 'drg.',            'description' => 'Dentist (Dokter Gigi)'],
            ['name' => 'Sp.Rad',          'description' => 'Radiology'],
        ];

        foreach ($specializations as $data) {
            Specialization::firstOrCreate(['name' => $data['name']], $data);
        }

        $this->command->info('Polyclinics and specializations seeded.');
    }
}