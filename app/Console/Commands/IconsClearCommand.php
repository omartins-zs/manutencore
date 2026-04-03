<?php

namespace App\Console\Commands;

use App\Support\IconManifest;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('icons:clear')]
#[Description('Clear the cached frontend icon manifest used by Manutencore.')]
class IconsClearCommand extends Command
{
    public function __construct(
        private readonly IconManifest $iconManifest,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $deleted = $this->iconManifest->clear();

        $this->info($deleted
            ? 'Icon manifest cleared successfully.'
            : 'No cached icon manifest was found.');
        $this->line('Path: '.$this->iconManifest->path());

        return self::SUCCESS;
    }
}
