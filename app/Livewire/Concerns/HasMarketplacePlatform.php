<?php

namespace App\Livewire\Concerns;

use App\MarketplacePlatform;
use Livewire\Attributes\Locked;

trait HasMarketplacePlatform
{
    #[Locked]
    public string $platform = MarketplacePlatform::Shopee->value;

    protected function initializeMarketplacePlatform(?string $platform): void
    {
        $resolvedPlatform = MarketplacePlatform::tryFrom($platform ?? MarketplacePlatform::Shopee->value);

        abort_unless($resolvedPlatform !== null, 404);

        $this->platform = $resolvedPlatform->value;
    }

    protected function marketplacePlatform(): MarketplacePlatform
    {
        return MarketplacePlatform::tryFrom($this->platform) ?? abort(404);
    }
}
