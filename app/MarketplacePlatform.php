<?php

namespace App;

enum MarketplacePlatform: string
{
    case Shopee = 'shopee';
    case TikTok = 'tiktok';

    public function label(): string
    {
        return match ($this) {
            self::Shopee => 'Shopee',
            self::TikTok => 'TikTok',
        };
    }
}
