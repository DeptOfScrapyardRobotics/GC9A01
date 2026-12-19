<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Transports;

use Closure;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;
use GeneralPurposeIO\Contracts\IntegratedCircuits\DataCommander;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;

/**
 * Commands and pixel bytes to the panel, recorded into a transaction and run on the bus. Each call outside batch() is
 * a transaction of its own. What the bus refuses throws. SPI has no acknowledge, so a missing panel cannot be
 * detected from the bus.
 */
abstract class GC9A01DataTransport implements DataCommander
{
    private ?Transaction $transaction = null;

    /** @var array<int, string> what each part of the transaction is, by the position of its first segment */
    private array $names = [];

    public function __construct(
        protected int $max_packet_size
    ) {
        $this->maxPacketSize($max_packet_size);
    }

    /** @throws GC9A01Exception when the transaction cannot be performed at all */
    abstract protected function perform(Transaction $transaction): TransactionOutcome;

    abstract protected function frameCommand(Transaction $transaction, int $register, string $parameters): void;

    /**
     * One packet of pixel bytes, framed for this bus.
     *
     * @param  list<string|array{0: int, 1: int}>  $parts  bytes, or [address, length]; none only raises the data line
     */
    abstract protected function frameData(Transaction $transaction, array $parts): void;

    abstract protected function frameReset(Transaction $transaction): void;

    abstract public function close(): void;

    /** The bus pixel bytes can go out on straight from memory; null when this transport has none. */
    public function memoryBus(): ?WritesFromMemory
    {
        return null;
    }

    /**
     * Everything sent inside $body as one transaction, run when $body returns. Nothing is sent when $body throws. A
     * batch inside a batch joins it.
     *
     * @param  Closure(): void  $body
     *
     * @throws GC9A01Exception when the bus refuses a part of it, or cannot perform one
     */
    public function batch(Closure $body): void
    {
        if (! is_null($this->transaction)) {
            $body();

            return;
        }

        $transaction = $this->transaction = new Transaction;

        try {
            $body();
            $names = $this->names;
        } finally {
            $this->transaction = null;
            $this->names = [];
        }

        $this->run($transaction, $names);
    }

    /** @return int the bytes recorded or sent: the command and its parameters */
    public function command(int $register, array $command_data = []): int
    {
        $parameters = pack('C*', ...$command_data);
        $this->record(sprintf('command 0x%02X', $register), fn (Transaction $transaction) => $this->frameCommand($transaction, $register, $parameters));

        return 1 + strlen($parameters);
    }

    public function data(array|string $data = []): void
    {
        $bytes = is_array($data) ? pack('C*', ...$data) : $data;

        if ($bytes !== '') {
            $this->packets(array_map(fn (string $packet): array => [$packet], str_split($bytes, $this->max_packet_size)));
        }
    }

    /**
     * Pixel bytes at [address, length] spans, in order, in packets of at most max_packet_size bytes. Spans are cut at
     * packet boundaries by address, and no byte passes through PHP. The memory must stay valid until the transaction
     * has run.
     *
     * @param  list<array{0: int, 1: int}>  $spans
     *
     * @throws GC9A01Exception when the bus cannot send from memory, or refused a packet
     */
    public function dataFrom(array $spans): void
    {
        $packets = [];
        $packet = [];
        $room = $this->max_packet_size;

        foreach ($spans as [$address, $length]) {
            while ($length > 0) {
                $take = min($length, $room);
                $packet[] = [$address, $take];
                $address += $take;
                $length -= $take;
                $room -= $take;

                if ($room === 0) {
                    $packets[] = $packet;
                    $packet = [];
                    $room = $this->max_packet_size;
                }
            }
        }

        $this->packets($packet === [] ? $packets : [...$packets, $packet]);
    }

    /** Raise the data line: what follows on memoryBus() is pixel bytes. */
    public function beginData(): void
    {
        $this->record('data', fn (Transaction $transaction) => $this->frameData($transaction, []));
    }

    /** A pause between what came before it and what comes after. */
    public function pause(int $microseconds): void
    {
        $this->record('pause', fn (Transaction $transaction) => $transaction->wait($microseconds));
    }

    public function reset(): void
    {
        $this->record('reset', $this->frameReset(...));
    }

    /** Bytes per data packet; SPI adapters split a longer write into the bus's own message size. */
    public function maxPacketSize(int $size): static
    {
        if ($size < 1) {
            throw GC9A01Exception::invalidPacketSize($size);
        }

        $this->max_packet_size = $size;

        return $this;
    }

    /** @param  list<non-empty-list<string|array{0: int, 1: int}>>  $packets */
    private function packets(array $packets): void
    {
        $this->batch(function () use ($packets): void {
            foreach ($packets as $packet) {
                $this->record('data', fn (Transaction $transaction) => $this->frameData($transaction, $packet));
            }
        });
    }

    /** @param  Closure(Transaction): mixed  $frame */
    private function record(string $name, Closure $frame): void
    {
        $this->batch(function () use ($name, $frame): void {
            $this->names[count($this->transaction->segments())] = $name;
            $frame($this->transaction);
        });
    }

    /** @param  array<int, string>  $names */
    private function run(Transaction $transaction, array $names): void
    {
        if ($transaction->isEmpty()) {
            return;
        }

        $outcome = $this->perform($transaction);

        if (! $outcome->completed) {
            $before = array_filter($names, fn (int $at): bool => $at <= $outcome->failed_at, ARRAY_FILTER_USE_KEY);

            throw GC9A01Exception::writeFailed($before[array_key_last($before)]);
        }
    }
}
