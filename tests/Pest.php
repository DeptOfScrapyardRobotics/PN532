<?php

/*
| Proven against RecordingSPI, RecordingI2C and RecordingUART, which answer from a
| script of the frames a PN532 sends and record every frame written to them, with a
| FakeInterruptPin on IRQ. Nothing here touches a bus, a pin or a tag.
*/

use DeptOfScrapyardRobotics\Sensors\PN532\PN532;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\FakeDigitalIOConnectionDriver;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\FakeInterruptPin;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\FakeSPIConnectionDriver;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\RecordingSPI;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532SPITransport;
use GeneralPurposeIO\Digital\DigitalOConnectionManager;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use GeneralPurposeIO\SPI\SPIConnectionManager;
use Voyager\Config\Repository;
use Voyager\Contracts\IOPools\Loop as LoopInterface;
use Voyager\Contracts\IOPools\LoopResources\Deadlined;
use Voyager\Contracts\IOPools\MailHandler;
use Voyager\IOPools\EventLoop;
use Voyager\IOPools\LoopWaiter;
use Voyager\IOPools\PromiseEngines\GuzzlePromiseEngine;
use Voyager\IOPools\ResourceRegistry;
use Voyager\IOPools\Waiter\StreamSelectWaiterBackend;
use Voyager\Vessel\ControlPanel;

/*
| A Venusian app's core defines config() over the container's config repository;
| CircuitRegistry::conjure() calls it. A package suite has no core, so this
| stands in for it the same way.
*/
if (! function_exists('config')) {
    function config(array|string|null $key = null, mixed $default = null): mixed
    {
        $config = ControlPanel::getInstance()->make('config');

        return match (true) {
            is_null($key) => $config,
            is_array($key) => $config->set($key),
            default => $config->get($key, $default),
        };
    }
}

/**
 * The shared container as an app sets it up: config, the circuit catalog, and the SPI and digital managers, each with
 * a 'fake' driver.
 *
 * @return array{spi: FakeSPIConnectionDriver, digital: FakeDigitalIOConnectionDriver, app: ConfigPathVessel}
 */
function fakeBench(array $config = []): array
{
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository($config));
    $app->registerInstance('circuit', new CircuitRegistry);
    ControlPanel::setInstance($app);

    $bench = ['spi' => new FakeSPIConnectionDriver, 'digital' => new FakeDigitalIOConnectionDriver, 'app' => $app];
    $app->registerInstance('gpio.spi', (new SPIConnectionManager($app))->extend('fake', fn () => $bench['spi']));
    $app->registerInstance('gpio.digital', (new DigitalOConnectionManager($app))->extend('fake', fn () => $bench['digital']));

    return $bench;
}

/**
 * A booted reader over a RecordingSPI, with its IRQ pin where one is given. Its three boot commands are
 * $bus->writes[0] to [2], so a test's own start at [3].
 *
 * @return array{PN532, RecordingSPI}
 */
function reader(?FakeInterruptPin $irq = null): array
{
    $bus = new RecordingSPI(0);
    $bus->bootReplies();
    $irq && $bus->attach($irq->boundTo('gpio0'));

    return [new PN532(new PN532SPITransport($bus, $irq), boot_now: true), $bus];
}

/**
 * A loop on the select backend, the way IOPools builds one, whose mail lands in $mail. The delivery that brings it to
 * $count stops it: a test waits on its mail, not on a moment. Five seconds with too little mail stop it too, and the
 * test then fails on the mail it expected.
 *
 * @param  list<object>  $mail
 */
function testLoop(array &$mail, int $count = 1): EventLoop
{
    $registry = new ResourceRegistry;
    $handler = new class($mail, $count) implements MailHandler
    {
        public function __construct(private array &$mail, private int $count) {}

        public function handOff(array $mail, LoopInterface $loop): void
        {
            array_push($this->mail, ...$mail);

            if (count($this->mail) >= $this->count) {
                $loop->stop();
            }
        }
    };

    $loop = new EventLoop($registry, new LoopWaiter($registry, new StreamSelectWaiterBackend, 1_000_000), new GuzzlePromiseEngine, $handler);
    loopGuard($loop, $loop->at(5.0, fn () => $loop->stop()));

    return $loop;
}

/** The timer that stops a test loop after five seconds with too little mail. Given one, it is kept for that loop. */
function loopGuard(EventLoop $loop, ?Deadlined $guard = null): ?Deadlined
{
    static $guards = new WeakMap;

    if (! is_null($guard)) {
        $guards[$loop] = $guard;
    }

    return $guards[$loop] ?? null;
}

pest()->afterEach(function (): void {
    ControlPanel::setInstance(null);
})->in(__DIR__);
