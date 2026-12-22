<?php

use DeptOfScrapyardRobotics\Sensors\PN532\PN532;
use DeptOfScrapyardRobotics\Sensors\PN532\Providers\PN532ServiceProvider;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\ConfigPathVessel;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use Voyager\Config\Repository;
use Voyager\NutsAndBolts\ServiceProvider;

it('registers the wiring config under the circuits tree, keeping what the app set', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository(['circuits' => ['pn532' => ['default_config' => 'bench']]]));

    (new PN532ServiceProvider($app))->register();

    $line = ['enabled' => false, 'driver' => 'none', 'device' => '', 'pin' => 0];
    $shared = [
        'timeout_ms' => 1000, 'retries' => 1,
        'on_loop' => false, 'name' => 'pn532', 'interval_s' => 0.1, 'tags' => true, 'gpio' => false,
    ];

    expect($app->make('config')->get('circuits.pn532.default_config'))->toBe('bench')
        ->and($app->make('config')->get('circuits.pn532.configs'))->toBe([
            'spi' => [
                'driver' => 'none', 'device' => '', 'chip_select' => 0, 'speed' => 1_000_000,
                'irq' => $line, 'rsto' => $line, 'int0' => $line, ...$shared,
            ],
            'i2c' => ['driver' => 'none', 'device' => '', 'slave' => 0x24, 'irq' => $line, 'rsto' => $line, 'int0' => $line, ...$shared],
            'uart' => ['driver' => 'none', 'device' => '', 'baud' => 115200, ...$shared],
        ]);
});

it('publishes the config into config/circuits under the pn532-config tag', function (): void {
    $app = new ConfigPathVessel('/app/config');
    $app->registerInstance('config', new Repository);

    $provider = new PN532ServiceProvider($app);
    $provider->register();
    $provider->boot();

    expect(ServiceProvider::pathsToPublish(PN532ServiceProvider::class, 'pn532-config'))
        ->toBe([dirname(__DIR__, 2).'/config/pn532.php' => '/app/config/circuits/pn532.php']);
});

it('adds the reader to the circuit catalog when one is bound, and boots without one', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository);
    $app->registerInstance('circuit', $catalog = new CircuitRegistry);
    $bare = new ConfigPathVessel;
    $bare->registerInstance('config', new Repository);

    foreach ([$app, $bare] as $vessel) {
        $provider = new PN532ServiceProvider($vessel);
        $provider->register();
        $provider->boot();
    }

    expect($catalog->resolveClass('pn532'))->toBe(PN532::class);
});
