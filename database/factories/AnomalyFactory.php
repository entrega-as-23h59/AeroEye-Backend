<?php

namespace Database\Factories;

use App\Enums\AnomalyStatus;
use App\Enums\AnomalyType;
use App\Enums\UserRole;
use App\Models\Anomaly;
use App\Models\History;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Anomaly>
 */
class AnomalyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'history_id' => History::factory()->hot(),
            'technician_id' => null,
            'type' => AnomalyType::Temperature,
            'status' => AnomalyStatus::Detected,
            'media_path' => null,
            'annotations' => null,
            'solved_at' => null,
        ];
    }

    public function ofType(AnomalyType $type): static
    {
        return $this->state([
            'type' => $type,
            'media_path' => in_array($type, [AnomalyType::Smoke, AnomalyType::Oil], true)
                ? "anomalies/demo/{$type->value}.jpg"
                : null,
        ]);
    }

    public function withStatus(AnomalyStatus $status, ?User $technician = null): static
    {
        $hasTechnician = in_array($status, [AnomalyStatus::Assigned, AnomalyStatus::InProgress, AnomalyStatus::Resolved], true);

        return $this->state([
            'status' => $status,
            'technician_id' => $hasTechnician
                ? ($technician ?? User::factory()->state(['role' => UserRole::Technician]))
                : null,
            'solved_at' => $status === AnomalyStatus::Resolved ? now() : null,
        ]);
    }
}
