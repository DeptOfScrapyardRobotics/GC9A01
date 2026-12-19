<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support;

use GeneralPurposeIO\SPI\SPIConnectionDriver;
use GeneralPurposeIO\SPI\SPIConnectionFactory;

/** Hands out SPI slaves that also send from memory, tagged by $dc, and keeps each one, keyed device:chip_select. */
final class FakeSPIConnectionDriver extends SPIConnectionDriver
{
    /** @var list<string|int> every bus connectTo() opened */
    public array $opened = [];

    /** @var array<string, FakeMemorySPITransport> */
    public array $slaves = [];

    /** The DC pin each write is tagged by. */
    public ?FakeOutputPin $dc = null;

    protected function newConnection(int|string $device): SPIConnectionFactory
    {
        $this->opened[] = $device;

        return new FakeSPIConnectionFactory($device, $this);
    }

    protected function getTransport(int|string $device, int $chip_select): FakeMemorySPITransport
    {
        return $this->slaves["{$device}:{$chip_select}"] = new FakeMemorySPITransport($this->dc, $chip_select);
    }

    protected function closeConnection(mixed $handle): void {}
}
