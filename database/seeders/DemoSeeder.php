<?php

namespace Database\Seeders;

use App\Enums\AnomalyStatus;
use App\Enums\AnomalyType;
use App\Enums\UserRole;
use App\Models\Anomaly;
use App\Models\Drone;
use App\Models\Enterprise;
use App\Models\Factory;
use App\Models\History;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    private const ENTERPRISES = 6;

    private const FACTORIES_PER_ENTERPRISE = 3;

    private const READINGS_PER_MACHINE = 40;

    private const HOURS_BETWEEN_READINGS = 36;

    public function run(): void
    {
        $this->copyAnomalyImages();

        if (Enterprise::withTrashed()->where('code', 'DEMO-01')->exists()) {
            $this->command?->warn('Demo data already exists, skipping.');

            return;
        }

        DB::transaction(function (): void {
            $technicians = $this->createTechnicians();

            foreach (range(1, self::ENTERPRISES) as $number) {
                $this->createEnterprise($number, $technicians);
            }

            $this->createEdgeCases();
        });
    }

    private function copyAnomalyImages(): void
    {
        foreach ([AnomalyType::Oil, AnomalyType::Smoke] as $type) {
            Storage::disk('local')->put(
                "anomalies/demo/{$type->value}.jpg",
                file_get_contents(database_path("seeders/images/{$type->value}.jpg")),
            );
        }
    }

    /**
     * @return Collection<int, User>
     */
    private function createTechnicians(): Collection
    {
        $technicians = collect(range(1, 5))
            ->map(fn (int $number): User => $this->createUser(UserRole::Technician, "tecnico{$number}"));

        $technicians->push(User::factory()->invited()->create([
            'role' => UserRole::Technician,
            'email' => 'tecnico.convidado@demo.test',
        ]));

        $this->createUser(UserRole::Technician, 'tecnico.livre');

        return $technicians;
    }

    /**
     * @param  Collection<int, User>  $technicians
     */
    private function createEnterprise(int $number, Collection $technicians): void
    {
        $enterprise = Enterprise::factory()
            ->for($this->createUser(UserRole::Admin, "admin{$number}"), 'owner')
            ->create(['code' => sprintf('DEMO-%02d', $number)]);

        $factories = Factory::factory()
            ->count(self::FACTORIES_PER_ENTERPRISE)
            ->for($enterprise)
            ->create();

        $this->createUser(UserRole::Manager, "gestor{$number}")->factories()->attach($factories);
        $this->createUser(UserRole::Operator, "operador{$number}")->factories()->attach($factories->first());

        $invited = User::factory()->invited()->create([
            'role' => UserRole::Operator,
            'email' => "operador.convidado{$number}@demo.test",
        ]);
        $invited->factories()->attach($factories->last());

        foreach ($factories as $factory) {
            $this->populateFactory($factory, $technicians);
        }
    }

    /**
     * @param  Collection<int, User>  $technicians
     */
    private function populateFactory(Factory $factory, Collection $technicians): void
    {
        $drones = collect([
            Drone::factory()->for($factory, 'belongsToFactory')->create(),
            Drone::factory()->for($factory, 'belongsToFactory')->lowBattery()->create(),
            Drone::factory()->for($factory, 'belongsToFactory')->inactive()->create(),
        ]);
        Drone::factory()->for($factory, 'belongsToFactory')->neverConnected()->create();
        Drone::factory()->for($factory, 'belongsToFactory')->create()->delete();

        $machines = Machine::factory()->count(7)->for($factory, 'belongsToFactory')->create();
        Machine::factory()->for($factory, 'belongsToFactory')->create();
        Machine::factory()->for($factory, 'belongsToFactory')->create()->delete();

        $combinations = collect(AnomalyType::cases())->crossJoin(AnomalyStatus::cases())->shuffle();

        foreach ($machines as $index => $machine) {
            $machineCombinations = $index < 4 ? $combinations->splice(0, 5) : collect();

            foreach (range(1, self::READINGS_PER_MACHINE) as $position) {
                $recordedAt = now()
                    ->subHours($position * self::HOURS_BETWEEN_READINGS)
                    ->subMinutes(fake()->numberBetween(0, 600));

                [$types, $status] = $this->pickReading($machineCombinations->shift());

                $history = $this->createReading($machine, $drones->random(), $types, $recordedAt);

                foreach ($types as $type) {
                    $this->createAnomaly($history, $type, $status, $technicians->random());
                }
            }
        }

        $deletedReading = $this->createReading($machines->last(), $drones->first(), [], now()->subDays(90));
        $deletedReading->delete();

        $reading = $this->createReading($machines->last(), $drones->first(), [AnomalyType::Noise], now()->subDays(91));
        $this->createAnomaly($reading, AnomalyType::Noise, AnomalyStatus::Detected, $technicians->first())->delete();
    }

    /**
     * @param  array{0: AnomalyType, 1: AnomalyStatus}|null  $combination
     * @return array{0: array<int, AnomalyType>, 1: AnomalyStatus}
     */
    private function pickReading(?array $combination): array
    {
        if ($combination !== null) {
            return [[$combination[0]], $combination[1]];
        }

        $types = match (true) {
            fake()->boolean(85) => [],
            fake()->boolean(30) => [AnomalyType::Temperature, AnomalyType::Noise],
            default => [fake()->randomElement(AnomalyType::cases())],
        };

        return [$types, AnomalyStatus::Resolved];
    }

    /**
     * @param  array<int, AnomalyType>  $types
     */
    private function createReading(Machine $machine, Drone $drone, array $types, Carbon $recordedAt): History
    {
        return History::factory()
            ->when($types === [] && fake()->boolean(5), fn ($factory) => $factory->atLimit())
            ->when(in_array(AnomalyType::Temperature, $types, true), fn ($factory) => $factory->hot())
            ->when(in_array(AnomalyType::Noise, $types, true), fn ($factory) => $factory->noisy())
            ->create([
                'machine_id' => $machine->id,
                'drone_id' => $drone->id,
                'recorded_at' => $recordedAt,
                'created_at' => $recordedAt,
                'updated_at' => $recordedAt,
            ]);
    }

    private function createAnomaly(History $history, AnomalyType $type, AnomalyStatus $status, User $technician): Anomaly
    {
        $solvedAt = $status === AnomalyStatus::Resolved
            ? $history->recorded_at->copy()->addHours(fake()->numberBetween(1, 24))
            : null;

        return Anomaly::factory()
            ->ofType($type)
            ->withStatus($status, $technician)
            ->create([
                'history_id' => $history->id,
                'solved_at' => $solvedAt,
                'created_at' => $history->recorded_at,
                'updated_at' => $solvedAt ?? $history->recorded_at,
            ]);
    }

    private function createEdgeCases(): void
    {
        Enterprise::factory()
            ->for($this->createUser(UserRole::Admin, 'admin.sem.fabricas'), 'owner')
            ->create(['code' => 'DEMO-EMPTY']);

        $enterprise = Enterprise::factory()
            ->for($this->createUser(UserRole::Admin, 'admin.fabrica.vazia'), 'owner')
            ->create(['code' => 'DEMO-NOMACHINES']);
        Factory::factory()->for($enterprise)->create();
        Factory::factory()->for($enterprise)->create()->delete();

        Enterprise::factory()
            ->for($this->createUser(UserRole::Admin, 'admin.empresa.apagada'), 'owner')
            ->create(['code' => 'DEMO-DELETED'])
            ->delete();

        $this->createUser(UserRole::SuperAdmin, 'superadmin');
        $this->createUser(UserRole::Manager, 'gestor.sem.fabrica');
        $this->createUser(UserRole::Operator, 'operador.apagado')->delete();
    }

    private function createUser(UserRole $role, string $name): User
    {
        return User::factory()->create(['role' => $role, 'email' => "{$name}@demo.test"]);
    }
}
