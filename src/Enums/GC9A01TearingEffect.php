<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Enums;

/** What the TE pin reports, so a frame can be sent between two refreshes. */
enum GC9A01TearingEffect: int
{
    case OFF = 0;

    /** A pulse in the blank time after each refresh. */
    case EACH_REFRESH = 1;

    /** The same, and one after each line. */
    case EACH_LINE = 2;
}
