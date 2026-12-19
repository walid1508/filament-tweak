<?php

namespace Walid1508\FilamentTweak\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Walid1508\FilamentTweak\FilamentTweak
 */
class FilamentTweak extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Walid1508\FilamentTweak\FilamentTweak::class;
    }
}
