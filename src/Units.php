<?php

declare(strict_types=1);

namespace MicroOTLP;

/**
 * Standard metric units, as used in the OTLP `unit` field.
 *
 * OTLP units are UCUM codes (https://ucum.org/), eg "s" for seconds, not
 * "seconds". Annotations in curly braces (eg "{request}") are used for
 * counts of things that have no standard unit.
 */
final class Units
{
    // Dimensionless
    public const ONE = "1";
    public const PERCENT = "%";

    // Time
    public const NANOSECONDS = "ns";
    public const MICROSECONDS = "us";
    public const MILLISECONDS = "ms";
    public const SECONDS = "s";
    public const MINUTES = "min";
    public const HOURS = "h";
    public const DAYS = "d";

    // Data size, decimal (SI) prefixes
    public const BYTES = "By";
    public const KILOBYTES = "kBy";
    public const MEGABYTES = "MBy";
    public const GIGABYTES = "GBy";
    public const TERABYTES = "TBy";

    // Data size, binary (IEC) prefixes
    public const KIBIBYTES = "KiBy";
    public const MEBIBYTES = "MiBy";
    public const GIBIBYTES = "GiBy";
    public const TEBIBYTES = "TiBy";

    // Bits
    public const BITS = "bit";
    public const KILOBITS = "kbit";
    public const MEGABITS = "Mbit";
    public const GIGABITS = "Gbit";
}
