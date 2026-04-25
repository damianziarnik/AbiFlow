<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskStatus: string
{
    case Todo       = 'todo';
    case InProgress = 'in_progress';
    case InReview   = 'in_review';
    case Done       = 'done';
    case Cancelled  = 'cancelled';

    /** Return human-readable label */
    public function label(): string
    {
        return match($this) {
            self::Todo       => 'To Do',
            self::InProgress => 'In Progress',
            self::InReview   => 'In Review',
            self::Done       => 'Done',
            self::Cancelled  => 'Cancelled',
        };
    }

    /** Return badge color for frontend components */
    public function color(): string
    {
        return match($this) {
            self::Todo       => 'gray',
            self::InProgress => 'blue',
            self::InReview   => 'yellow',
            self::Done       => 'green',
            self::Cancelled  => 'red',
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

