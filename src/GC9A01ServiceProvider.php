<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01;

use Fabricate\NutsAndBolts\MagicAliases\Circuit;
use Fabricate\NutsAndBolts\ServiceProvider;

class GC9A01ServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Circuit::addCircuit('gc9a01', GC9A01::class);
    }
}
