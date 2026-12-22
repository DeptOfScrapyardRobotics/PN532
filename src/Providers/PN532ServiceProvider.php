<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Providers;

use DeptOfScrapyardRobotics\Sensors\PN532\PN532;
use Voyager\NutsAndBolts\ServiceProvider;

/**
 * The wiring config lives under the circuits tree: config('circuits.pn532'), published to
 * config/circuits/pn532.php, which the config loader keys the same way.
 */
class PN532ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/pn532.php', 'circuits.pn532');
    }

    public function boot(): void
    {
        $this->publishes([
            dirname(__DIR__, 2).'/config/pn532.php' => $this->app->configPath('circuits/pn532.php'),
        ], 'pn532-config');

        // With the GPIO catalog installed, the reader is conjurable by slug: app('circuit')->conjure('pn532').
        if ($this->app->isBound('circuit')) {
            $this->app->make('circuit')->addCircuit('pn532', PN532::class);
        }
    }
}
