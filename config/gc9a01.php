<?php

/*
| conjure('gc9a01') builds the panel from default_config, or the config named.
| A config is named after its protocol unless it carries 'protocol'. 'panel'
| holds GC9A01Configuration's constructor arguments by name: width,
| height, x_offset, y_offset, orientation, bgr, invert_display, color_mode, and
| the chip's own registers.
*/
return [
    'default_config' => 'spi',
    'configs' => [
        'spi' => [
            'driver' => 'none',
            'device' => '',
            'chip_select' => 0,
            'mode' => 0,
            'speed' => 10_000_000,
            'dc' => [
                'driver' => 'none',
                'device' => '',
                'pin' => 0,
            ],
            'rst' => [
                'driver' => 'none',
                'device' => '',
                'pin' => 1,
            ],
            'panel' => [
                'width' => 240,
                'height' => 240,
            ],
        ],
    ],
];
