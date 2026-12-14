<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'admin',
                'display_name' => 'Administrator Sistem',
                'description' => 'Akses penuh konfigurasi sistem, pengguna, parser profile, dan backup.',
                'permissions' => ['*'],
            ],
            [
                'name' => 'casemix',
                'display_name' => 'Tim Casemix',
                'description' => 'Upload TXT E-Klaim, analisis klaim, pending prediction, revenue optimization, dan laporan.',
                'permissions' => ['upload.txt', 'claims.view', 'claims.analyze', 'reports.generate', 'action_plans.manage', 'strategies.view'],
            ],
            [
                'name' => 'coder',
                'display_name' => 'Medical Coder',
                'description' => 'Review ICD-10, ICD-9-CM, grouping INA-CBG, severity level, dan tindak lanjut rekomendasi coding.',
                'permissions' => ['claims.view', 'claims.review', 'recommendations.update', 'references.view'],
            ],
            [
                'name' => 'verifikator',
                'display_name' => 'Verifikator Internal',
                'description' => 'Verifikasi kelengkapan resume medis, penunjang, SEP, dan risiko pending.',
                'permissions' => ['claims.view', 'claims.verify', 'recommendations.update', 'pending.view'],
            ],
            [
                'name' => 'direksi',
                'display_name' => 'Direksi Rumah Sakit',
                'description' => 'Dashboard eksekutif, analisis pendapatan, strategi optimalisasi, dan laporan PDF/Excel Direksi.',
                'permissions' => ['dashboard.executive', 'reports.view', 'reports.generate', 'strategies.view', 'action_plans.view'],
            ],
        ];

        $roleMap = [];
        foreach ($roles as $roleData) {
            $role = Role::updateOrCreate(['name' => $roleData['name']], $roleData);
            $roleMap[$roleData['name']] = $role->id;
        }

        $users = [
            [
                'name' => 'Administrator Casemix',
                'email' => 'admin@casemix.rs',
                'nip' => '198801012015031001',
                'unit_kerja' => 'Instalasi SIMRS & IT',
                'role' => 'admin',
            ],
            [
                'name' => 'dr. Ratna Dewi, MARS',
                'email' => 'casemix@casemix.rs',
                'nip' => '198505122012122002',
                'unit_kerja' => 'Unit Casemix Center',
                'role' => 'casemix',
            ],
            [
                'name' => 'Budi Santoso, A.Md.PK',
                'email' => 'coder@casemix.rs',
                'nip' => '199203182018011003',
                'unit_kerja' => 'Instalasi Rekam Medis & Coding',
                'role' => 'coder',
            ],
            [
                'name' => 'Siti Aminah, S.Kep., Ns',
                'email' => 'verifikator@casemix.rs',
                'nip' => '199007222016042004',
                'unit_kerja' => 'Tim Verifikator Internal JKN',
                'role' => 'verifikator',
            ],
            [
                'name' => 'dr. Hendra Wijaya, Sp.PD, MARS',
                'email' => 'direksi@casemix.rs',
                'nip' => '197611092005011005',
                'unit_kerja' => 'Direktorat Pelayanan & Keuangan',
                'role' => 'direksi',
            ],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'nip' => $u['nip'],
                    'unit_kerja' => $u['unit_kerja'],
                    'role_id' => $roleMap[$u['role']],
                    'is_active' => true,
                    'password' => Hash::make('password123'),
                ]
            );
        }
    }
}
