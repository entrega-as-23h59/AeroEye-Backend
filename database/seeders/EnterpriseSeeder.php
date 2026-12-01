<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Enterprise;
use App\Models\User;
use Illuminate\Database\Seeder;

class EnterpriseSeeder extends Seeder
{
    /**
     * Seed the application's enterprises.
     */
    public function run(): void
    {
        [$firstAdmin, $secondAdmin, $thirdAdmin] = User::where('role', UserRole::Admin)->orderBy('id')->take(3)->get()->all();

        $enterprises = [
            [
                'user_id' => $firstAdmin->id,
                'name' => 'Empresa 1',
                'code' => 'AURORA',
                'logo_path' => null,
                'description' => 'Um sistema de qualidade.',
            ],
            [
                'user_id' => $secondAdmin->id,
                'name' => 'Indústria Delta S.A.',
                'code' => 'DELTA',
                'logo_path' => null,
                'description' => 'Fabricante de componentes industriais sob encomenda.',
            ],
            [
                'user_id' => $thirdAdmin->id,
                'name' => 'Componentes Vega Ltda',
                'code' => 'VEGA',
                'logo_path' => null,
                'description' => 'Produção de componentes automotivos de precisão.',
            ],
        ];

        foreach ($enterprises as $data) {
            Enterprise::updateOrCreate(
                ['code' => $data['code']],
                $data,
            );
        }
    }
}
