<?php
namespace App\Enums;
enum AnomalyStatus: string {
    case Detected = 'detected';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
}
