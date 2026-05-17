<?php

namespace App\Console\Commands;

use NunoMaduro\Collision\Adapters\Laravel\Commands\TestCommand;

class SafeTestCommand extends TestCommand
{
    protected function clearEnv()
    {
        if (! is_file($this->laravel->environmentPath().DIRECTORY_SEPARATOR.$this->laravel->environmentFile())) {
            return;
        }

        parent::clearEnv();
    }
}
