<?php

namespace Walid1508\FilamentTweak\Commands;

use Illuminate\Console\Command;

class FilamentTweakCommand extends Command
{
    public $signature = 'filament-tweak';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
