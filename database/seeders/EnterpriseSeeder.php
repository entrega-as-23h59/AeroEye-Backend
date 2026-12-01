<?php

namespace Database\Seeders;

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
        $firstAdmin = User::where('email', 'ana.lima@aeroye.test')->firstOrFail();
        $secondAdmin = User::where('email', 'bruno.almeida@aeroye.test')->firstOrFail();
        $thirdAdmin = User::where('email', 'diego.rocha@aeroye.test')->firstOrFail();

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
