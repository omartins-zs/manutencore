<?php

namespace App\Console\Commands;

use App\Support\IconManifest;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('icons:cache')]
#[Description('Cache the frontend icon manifest used by Manutencore.')]
class IconsCacheCommand extends Command
{
    public function __construct(
        private readonly IconManifest $iconManifest,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->iconManifest->cache();

        $this->info("Icon manifest cached successfully with {$count} icon(s).");
        $this->line('Path: '.$this->iconManifest->path());

        return self::SUCCESS;
    }
}
