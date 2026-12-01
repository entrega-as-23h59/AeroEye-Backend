<?php

namespace Database\Seeders;

use App\Models\Enterprise;
use App\Models\Factory;
use App\Models\User;
use Illuminate\Database\Seeder;

class FactorySeeder extends Seeder
{
    /**
     * Seed the application's factories and their user links.
     */
    public function run(): void
    {
        $firstEnterprise = Enterprise::where('code', 'AURORA')->firstOrFail();
        $secondEnterprise = Enterprise::where('code', 'DELTA')->firstOrFail();
        $thirdEnterprise = Enterprise::where('code', 'VEGA')->firstOrFail();

        $factories = [
            [
                'enterprise_id' => $firstEnterprise->id,
                'name' => 'Unidade São Paulo',
                'code' => 'SP-01',
                'location' => 'São Paulo, SP',
            ],
            [
                'enterprise_id' => $secondEnterprise->id,
                'name' => 'Unidade Curitiba',
                'code' => 'CWB-01',
                'location' => 'Curitiba, PR',
            ],
            [
                'enterprise_id' => $thirdEnterprise->id,
                'name' => 'Unidade Recife',
                'code' => 'REC-01',
                'location' => 'Recife, PE',
            ],
        ];

        foreach ($factories as $data) {
            Factory::updateOrCreate(
                [
                    'enterprise_id' => $data['enterprise_id'],
                    'code' => $data['code'],
                ],
                $data,
            );
        }

        $manager = User::where('email', 'marina.costa@aeroye.test')->firstOrFail();
        $operator = User::where('email', 'otavio.santos@aeroye.test')->firstOrFail();

        $firstFactory = Factory::where('code', 'SP-01')->firstOrFail();
        $secondFactory = Factory::where('code', 'CWB-01')->firstOrFail();
        $thirdFactory = Factory::where('code', 'REC-01')->firstOrFail();

        $firstFactory->users()->sync([$manager->id]);
        $secondFactory->users()->sync([$operator->id]);
        $thirdFactory->users()->sync([]);
    }
}
