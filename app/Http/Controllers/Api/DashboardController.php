<?php

namespace App\Http\Controllers\Api;

use App\Enums\AnomalyStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\DashboardSummaryRequest;
use App\Models\Anomaly;
use App\Models\Enterprise;
use App\Models\Factory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    private const FACTORY_FIELDS = ['id', 'name', 'code', 'location', 'enterprise_id'];

    public function summary(DashboardSummaryRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::SuperAdmin, UserRole::Technician)) {
            return response()->json($this->emptySummary());
        }

        $enterpriseFactories = Factory::visibleTo($user)->orderBy('id')->get();

        $currentFactory = null;
        if ($request->validated('factoryId') !== null) {
            $currentFactory = $enterpriseFactories->firstWhere('id', (int) $request->validated('factoryId'));
            abort_if($currentFactory === null, 404, 'Factory not found.');
        }

        $factories = $currentFactory
            ? $enterpriseFactories->where('id', $currentFactory->id)->values()
            : $enterpriseFactories;

        $factories->load(['machines' => fn ($machines) => $machines->withCount([
            'anomalies as open_anomalies_count' => fn ($anomalies) => $anomalies
                ->where('anomalies.status', '!=', AnomalyStatus::Resolved->value),
        ])]);

        return response()->json([
            'enterprise' => Enterprise::visibleTo($user)->first()?->only(['id', 'name', 'code', 'description', 'user_id']),
            'enterpriseFactories' => $enterpriseFactories->map->only(self::FACTORY_FIELDS)->values(),
            'currentFactory' => $currentFactory?->only(self::FACTORY_FIELDS),
            'factoriesWithStats' => $factories->map(fn (Factory $factory) => [
                ...$factory->only(self::FACTORY_FIELDS),
                ...$this->machineStats($factory->machines),
            ])->values(),
            'anomalies' => $this->anomalies($user, $currentFactory),
            'stats' => [
                'totalFactories' => $factories->count(),
                ...$this->machineStats($factories->flatMap->machines),
            ],
        ]);
    }

    /**
     * @return array{totalMachines: int, operationalMachines: int, anomalousMachines: int, openAnomalies: int, healthPercentage: int}
     */
    private function machineStats(Collection $machines): array
    {
        $total = $machines->count();
        $anomalous = $machines->where('open_anomalies_count', '>', 0)->count();
        $operational = $total - $anomalous;

        return [
            'totalMachines' => $total,
            'operationalMachines' => $operational,
            'anomalousMachines' => $anomalous,
            'openAnomalies' => (int) $machines->sum('open_anomalies_count'),
            'healthPercentage' => $total === 0 ? 100 : (int) round($operational * 100 / $total),
        ];
    }

    private function anomalies(User $user, ?Factory $currentFactory): Collection
    {
        return Anomaly::visibleTo($user)
            ->when($currentFactory, fn ($query, Factory $factory) => $query->inFactory((string) $factory->id))
            ->with(['history.machine.belongsToFactory', 'technician'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Anomaly $anomaly) => [
                'id' => $anomaly->id,
                'type' => $anomaly->type?->value,
                'status' => $anomaly->status->value,
                'is_resolved' => $anomaly->status === AnomalyStatus::Resolved,
                'machine_location' => $anomaly->history?->machine?->location,
                'machine_code' => $anomaly->history?->machine?->code,
                'factory_id' => $anomaly->history?->machine?->factory_id,
                'factory_name' => $anomaly->history?->machine?->belongsToFactory?->name,
                'technician_id' => $anomaly->technician_id,
                'technician_name' => $anomaly->technician?->name,
                'registered_temperature' => $anomaly->history?->registered_temperature,
                'registered_noise' => $anomaly->history?->registered_noise,
                'temperature' => $anomaly->history?->machine?->max_temperature,
                'noise' => $anomaly->history?->machine?->max_noise,
                'created_at' => $anomaly->created_at,
                'recorded_at' => $anomaly->history?->recorded_at,
                'solved_at' => $anomaly->solved_at,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySummary(): array
    {
        return [
            'enterprise' => null,
            'enterpriseFactories' => [],
            'currentFactory' => null,
            'factoriesWithStats' => [],
            'anomalies' => [],
            'stats' => [
                'totalFactories' => 0,
                ...$this->machineStats(collect()),
            ],
        ];
    }
}
