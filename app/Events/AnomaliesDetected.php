<?php

namespace App\Events;

use App\Models\History;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\Anomaly;

class AnomaliesDetected implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public History $history)
    {
        //
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('factories.'.$this->history->machine->factory_id)];
    }
    public function broadcastAs(): string
    {
        return 'anomalies.detected';
    }

    public function broadcastWith() : array
    {
        $this->history->load('anomalies');

        return [
            'history_id' => $this->history->id,
            'factory_id' => $this->history->machine->factory_id,
            'machine_id' => $this->history->machine_id,
            'machine_name' => $this->history->machine->name,
            'registered_temperature' => $this->history->registered_temperature,
            'registered_noise' => $this->history->registered_noise,
            'recorded_at' => $this->history->recorded_at->jsonSerialize(),
            'anomalies' => $this->history->anomalies->map(fn (Anomaly $anomaly) => [
                'id' => $anomaly->id,
                'type' => $anomaly->type->value,
                'status' => $anomaly->status->value,
            ])->all(),
        ];
    }
}
