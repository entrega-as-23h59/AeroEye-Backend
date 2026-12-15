<?php

namespace App\Actions;

use App\Enums\AnomalyStatus;
use App\Enums\UserRole;
use App\Models\Anomaly;
use App\Models\User;
use App\Notifications\TechnicianAssignedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AssignTechnician
{
    public function handle(Anomaly $anomaly, User $assigner, string $name, string $email): Anomaly
    {
        $technician = DB::transaction(function () use ($anomaly, $name, $email): User {
            $technician = User::withTrashed()->firstWhere('email', $email)
                ?? User::create([
                    'name' => $name,
                    'email' => $email,
                    'role' => UserRole::Technician,
                ]);

            if ($technician->trashed() || ! $technician->hasRole(UserRole::Technician)) {
                throw ValidationException::withMessages([
                    'email' => 'It\'s not possible to assign the anomaly to this email, try another one.',
                ]);
            }

            $updated = Anomaly::query()
                ->where('id', $anomaly->id)
                ->whereIn('status', [AnomalyStatus::Verified->value, AnomalyStatus::Assigned->value])
                ->update([
                    'technician_id' => $technician->id,
                    'status' => AnomalyStatus::Assigned->value,
                ]);

            abort_if($updated === 0, 409, 'Anomaly can no longer be assigned');

            return $technician;
        });

        $isNewAccount = ! $technician->hasVerifiedEmail();

        if ($isNewAccount) {
            $technician->touch();
        }

        $token = Password::broker($isNewAccount ? 'invites' : 'users')->createToken($technician);

        $technician->notify(new TechnicianAssignedNotification($anomaly, $assigner->name, $token, $isNewAccount));

        return $anomaly->refresh();
    }
}
