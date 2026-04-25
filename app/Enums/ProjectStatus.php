<?php

declare(strict_types=1);

namespace App\Enums;

enum ProjectStatus: string
{
    case Active    = 'active';
    case OnHold    = 'on_hold';
    case Completed = 'completed';
    case Archived  = 'archived';

    /** Return human-readable label */
    public function label(): string
    {
        return match($this) {
            self::Active    => 'Active',
            self::OnHold    => 'On Hold',
            self::Completed => 'Completed',
            self::Archived  => 'Archived',
        };
    }

    /** Return badge color for frontend components */
    public function color(): string
    {
        return match($this) {
            self::Active    => 'green',
            self::OnHold    => 'yellow',
            self::Completed => 'blue',
            self::Archived  => 'gray',
        };
    }

    /** Return all values as array for frontend selects/filters */
    public static function options(): array
    {
        return array_map(
            fn(self $case) => [
                'value' => $case->value,
                'label' => $case->label(),
                'color' => $case->color(),
            ],
            self::cases()
        );
    }
}

