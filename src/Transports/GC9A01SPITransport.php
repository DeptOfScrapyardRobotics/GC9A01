<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Transports;

use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;
use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\Digital\DigitalOutTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;
use GeneralPurposeIO\Contracts\SPI\SPITransport;
use GeneralPurposeIO\NutsAndBolts\TransactionRunner;

/** 4-wire SPI: DC low for the command byte, high for its parameters and for pixel bytes; RST pulses on boot. */
class GC9A01SPITransport extends GC9A01DataTransport
{
    public function __construct(
        protected SPITransport $transport,
        protected DigitalOutTransport $dc,
        protected DigitalOutTransport $rst,
        int $max_packet_size = 2048
    ) {
        parent::__construct($max_packet_size);
    }

    public function memoryBus(): ?WritesFromMemory
    {
        return $this->transport instanceof WritesFromMemory ? $this->transport : null;
    }

    public function close(): void
    {
        $this->dc->close();
        $this->rst->close();
    }

    protected function perform(Transaction $transaction): TransactionOutcome
    {
        try {
            return TransactionRunner::run($this->transport, $transaction);
        } catch (GPIOLevelException $refusal) {
            throw GC9A01Exception::busCannotSend($this->transport::class, $refusal);
        }
    }

    protected function frameCommand(Transaction $transaction, int $register, string $parameters): void
    {
        $transaction->line($this->dc, false)->write(chr($register));

        if ($parameters !== '') {
            $transaction->line($this->dc, true)->write($parameters);
        }
    }

    protected function frameData(Transaction $transaction, array $parts): void
    {
        $transaction->line($this->dc, true);

        foreach ($parts as $part) {
            is_string($part) ? $transaction->write($part) : $transaction->writeFrom(...$part);
        }
    }

    /** RESX low resets the chip; a chip that was awake takes 120 ms after it before it can be told to wake again. */
    protected function frameReset(Transaction $transaction): void
    {
        $transaction
            ->line($this->rst, true)->wait(10_000)
            ->line($this->rst, false)->wait(10_000)
            ->line($this->rst, true)->wait(120_000);
    }
}
