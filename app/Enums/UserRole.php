<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Manager = 'manager';
    case Operator = 'operator';
    case Technician = 'technician';

    public function rank(): int
    {
        return match ($this) {
            self::SuperAdmin => 3,
            self::Admin => 2,
            self::Manager => 1,
            self::Operator, self::Technician => 0,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Administrador',
            self::Admin => 'Administrador',
            self::Manager => 'Gestor',
            self::Operator => 'Operador',
            self::Technician => 'Técnico',
        };
    }

    public function outranks(self $other): bool
    {
        return $this->rank() > $other->rank();
    }

    public function assignableRoles(): array
    {
        if ($this === self::SuperAdmin) {
            return [self::Admin];
        }

        return array_values(array_filter(
            self::cases(),
            fn (self $role): bool => $this->outranks($role),
        ));
    }

    /**
     * Roles this role may add to or remove from a factory.
     *
     * @return array<int, self>
     */
    public function factoryMemberRoles(): array
    {
        return match ($this) {
            self::SuperAdmin => [self::Admin],
            self::Admin => [self::Manager, self::Operator],
            self::Manager => [self::Operator],
            default => [],
        };
    }
}
