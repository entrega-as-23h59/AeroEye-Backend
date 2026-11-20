<?php
namespace App\Enums;
enum UserRole: string {
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Manager = 'manager';
    case Operator = 'operator';
    case Technician = 'technician';
}
