<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Concerns;

trait GC9A01IO
{
    public function spiCommand(int $register, array $command_data = []): int
    {
        $this->dc->low();
        $results = $this->spi->write([$register]);
        if (count($command_data) > 0) {
            $this->spiData($command_data);
        }

        return $results;
    }

    public function spiData(array $data = []): void
    {
        foreach (array_chunk($data, $this->max_packet_size) as $chunk) {
            $this->dc->high();
            $this->spi->write($chunk);
        }
    }
}
