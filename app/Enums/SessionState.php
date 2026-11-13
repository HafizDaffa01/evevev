<?php

namespace App\Enums;

enum SessionState: string
{
    case Pending = 'pending';
    case Charging = 'charging';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Charging => 'Mengisi Daya',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Failed => 'Gagal',
        };
    }

    public function isRunning(): bool
    {
        return $this === self::Pending || $this === self::Charging;
    }

    public function isFinished(): bool
    {
        return ! $this->isRunning();
    }
}
