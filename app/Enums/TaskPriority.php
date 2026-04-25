<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskPriority: string
{
    case Low    = 'low';
    case Medium = 'medium';
    case High   = 'high';
    case Urgent = 'urgent';

    /** Return human-readable label */
    public function label(): string
    {
        return match($this) {
            self::Low    => 'Low',
            self::Medium => 'Medium',
            self::High   => 'High',
            self::Urgent => 'Urgent',
        };
    }

    /** Return numeric weight for sorting */
    public function weight(): int
    {
        return match($this) {
            self::Low    => 1,
            self::Medium => 2,
            self::High   => 3,
            self::Urgent => 4,
        };
    }

    /** Return badge color for frontend components */
    public function color(): string
    {
        return match($this) {
            self::Low    => 'green',
            self::Medium => 'yellow',
            self::High   => 'orange',
            self::Urgent => 'red',
        };
    }

    /** Return all values as array for frontend selects/filters */
    public static function options(): array
    {
        return array_map(
            fn(self $case) => [
                'value'  => $case->value,
                'label'  => $case->label(),
                'color'  => $case->color(),
                'weight' => $case->weight(),
            ],
            self::cases()
        );
    }
}

