<?php

namespace Database\Seeders;

use App\Enums\UserRole;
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
        [$firstEnterprise, $secondEnterprise, $thirdEnterprise] = Enterprise::orderBy('id')->take(3)->get()->all();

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

        $manager = User::where('role', UserRole::Manager)->firstOrFail();
        $operator = User::where('role', UserRole::Operator)->firstOrFail();

        [$firstFactory, $secondFactory, $thirdFactory] = Factory::orderBy('id')->take(3)->get()->all();

        $firstFactory->users()->sync([$manager->id]);
        $secondFactory->users()->sync([$operator->id]);
        $thirdFactory->users()->sync([]);
    }
}
