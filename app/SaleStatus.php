<?php

namespace App;

enum SaleStatus: string
{
    case Pending = 'pending';
    case Packing = 'packing';
    case Shipped = 'shipped';
    case Received = 'received';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Diproses',
            self::Packing => 'Packing',
            self::Shipped => 'Dikirim',
            self::Received => 'Diterima',
            self::Paid => 'Lunas',
            self::Cancelled => 'Cancel',
        };
    }
}
