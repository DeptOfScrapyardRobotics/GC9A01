<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support;

use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;

/**
 * A fake SPI bus that also writes from memory: each writeFrom() is recorded with the DC level it went out under. It
 * reads no memory. $wire keeps every write and send from memory in the order they came: [kind, bytes] for a write,
 * ['memory', spans] for a send from memory under DC high ('memory-cmd' under DC low).
 */
final class FakeMemorySPITransport extends FakeSPITransport implements WritesFromMemory
{
    /** @var list<array{0: string, 1: list<array{int, int}>}> ['cmd'|'data', spans] */
    public array $spans = [];

    /** @var list<array{0: string, 1: list<int>|list<array{int, int}>}> */
    public array $wire = [];

    /** Every send from memory answers -1, as a failed spidev ioctl does. */
    public bool $refuse_memory = false;

    public function write(array|string $data): int
    {
        $written = parent::write($data);
        $this->wire[] = end($this->writes);

        return $written;
    }

    public function writeFrom(array $spans): int
    {
        $this->spans[] = [$this->dc->state ? 'data' : 'cmd', $spans];
        $this->wire[] = [$this->dc->state ? 'memory' : 'memory-cmd', $spans];

        return $this->refuse_memory ? -1 : array_sum(array_column($spans, 1));
    }

    /** Forget everything recorded so far. */
    public function forget(): void
    {
        $this->writes = [];
        $this->spans = [];
        $this->wire = [];
    }
}
