<?php

namespace App\Actions;

use App\Enums\AnomalyType;
use App\Models\Anomaly;
use App\Models\History;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CreateAnomalies
{
    private const DUPLICATE_WINDOW_SECONDS = 60;

    /**
     * @param  array<int, array{type: string, image: UploadedFile}>  $detections
     */
    public function handle(History $history, array $detections): void
    {
        $storedImagePaths = [];

        try {
            foreach ($this->limitAnomalies($history) as $anomaly) {
                if (! $this->isDuplicate($history, $anomaly['type'])) {
                    $history->anomalies()->create($anomaly);
                }
            }

            foreach ($detections as $detection) {
                $type = AnomalyType::from($detection['type']);

                if ($this->isDuplicate($history, $type)) {
                    continue;
                }

                $path = $detection['image']->store("anomalies/{$history->machine_id}", 'local');
                $storedImagePaths[] = $path;

                $history->anomalies()->create([
                    'type' => $type,
                    'media_path' => $path,
                ]);
            }
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedImagePaths);

            throw $exception;
        }
    }

    /**
     * @return array<int, array{type: AnomalyType}>
     */
    private function limitAnomalies(History $history): array
    {
        $machine = $history->machine;

        $readings = [
            [AnomalyType::Temperature, $history->registered_temperature, $machine->max_temperature],
            [AnomalyType::Noise, $history->registered_noise, $machine->max_noise],
        ];

        $anomalies = [];

        foreach ($readings as [$type, $value, $limit]) {
            if ($value > $limit) {
                $anomalies[] = [
                    'type' => $type,
                ];
            }
        }

        return $anomalies;
    }

    private function isDuplicate(History $history, AnomalyType $type): bool
    {
        $windowStart = $history->recorded_at->copy()->subSeconds(self::DUPLICATE_WINDOW_SECONDS);
        $windowEnd = $history->recorded_at->copy()->addSeconds(self::DUPLICATE_WINDOW_SECONDS);

        return Anomaly::query()
            ->where('type', $type->value)
            ->whereHas('history', fn ($query) => $query
                ->where('machine_id', $history->machine_id)
                ->where('recorded_at', '>', $windowStart)
                ->where('recorded_at', '<', $windowEnd))
            ->exists();
    }
}
