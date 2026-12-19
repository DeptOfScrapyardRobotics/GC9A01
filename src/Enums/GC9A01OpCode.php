<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Enums;

/** The commands the datasheet describes. The ones it does not are in GC9A01VendorSequence. */
enum GC9A01OpCode: int
{
    case SOFTWARE_RESET = 0x01;
    case ENTER_SLEEP_MODE = 0x10;
    case EXIT_SLEEP_MODE = 0x11;
    case PARTIAL_MODE_ON = 0x12;
    case NORMAL_MODE_ON = 0x13;
    case DISPLAY_INVERSION_OFF = 0x20;
    case DISPLAY_INVERSION_ON = 0x21;
    case TOGGLE_DISPLAY_OFF = 0x28;
    case TOGGLE_DISPLAY_ON = 0x29;
    case SET_COLUMN_ADDRESS = 0x2A;
    case SET_ROW_ADDRESS = 0x2B;
    case WRITE_MEMORY_START = 0x2C;
    case TEARING_EFFECT_LINE_OFF = 0x34;
    case TEARING_EFFECT_LINE_ON = 0x35;
    case MEMORY_ACCESS_CONTROL = 0x36;
    case SET_PIXEL_FORMAT = 0x3A;
    case DISPLAY_FUNCTION_CONTROL = 0xB6;
    case GRAYSCALE_VOLTAGE_POSITIVE = 0xC3;
    case GRAYSCALE_VOLTAGE_NEGATIVE = 0xC4;
    case GRAYSCALE_VOLTAGE_AMPLITUDE = 0xC9;
    case INVERSION_MODE = 0xE8;
    case INTER_REGISTER_ENABLE_2 = 0xEF;
    case GAMMA_NEGATIVE_1 = 0xF0;
    case GAMMA_NEGATIVE_2 = 0xF1;
    case GAMMA_POSITIVE_1 = 0xF2;
    case GAMMA_POSITIVE_2 = 0xF3;
    case INTER_REGISTER_ENABLE_1 = 0xFE;
}
