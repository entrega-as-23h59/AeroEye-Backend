<?php
namespace App\Enums;
enum AnomalyType: string {
    case Noise = 'noise';
    case Temperature = 'temperature';
    case Smoke = 'smoke';
    case Oil = 'oil';
}
