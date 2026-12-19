<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Transports;

use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;
use GeneralPurposeIO\Contracts\NutsAndBolts\SegmentKind;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionSegment;

/**
 * Keeps what the panel sends as the command file Linux's panel-mipi-dbi driver loads. After its header, each command is
 * its opcode, a parameter count and the parameters; opcode 0 with one parameter is a pause in milliseconds.
 */
final class KernelFirmwareTransport extends GC9A01DataTransport
{
    private string $commands = '';

    public function __construct()
    {
        parent::__construct(max_packet_size: 1);
    }

    /** The whole file: 15 bytes of magic, format version 1, then the commands. */
    public function file(): string
    {
        return str_pad('MIPI DBI', 15, "\0")."\x01".$this->commands;
    }

    public function close(): void {}

    protected function perform(Transaction $transaction): TransactionOutcome
    {
        foreach ($transaction->segments() as $segment) {
            $this->commands .= $segment->kind === SegmentKind::WAIT ? $this->pauses($segment) : $segment->bytes;
        }

        return TransactionOutcome::completed();
    }

    protected function frameCommand(Transaction $transaction, int $register, string $parameters): void
    {
        $transaction->write(pack('CC', $register, strlen($parameters)).$parameters);
    }

    protected function frameData(Transaction $transaction, array $parts): void
    {
        throw GC9A01Exception::firmwareHoldsNoPixels();
    }

    /** The kernel driver pulses the reset line itself, and waits 120 ms, before it sends the commands. */
    protected function frameReset(Transaction $transaction): void {}

    /** A wait in whole milliseconds, rounded up, in as many pauses as one-byte counts need. */
    private function pauses(TransactionSegment $wait): string
    {
        $milliseconds = intdiv($wait->microseconds + 999, 1000);
        $pauses = [...array_fill(0, intdiv($milliseconds, 0xFF), 0xFF), $milliseconds % 0xFF];

        return implode('', array_map(fn (int $pause): string => pack('CCC', 0, 1, $pause), array_filter($pauses)));
    }
}
