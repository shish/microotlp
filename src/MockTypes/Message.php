<?php

declare(strict_types=1);

namespace MicroOTLP\MockTypes;

class Message implements \JsonSerializable
{
    /**
     * @param array<string, mixed> $props
     */
    public function __construct(protected array $props)
    {
    }

    /**
     * OTLP/JSON rules: unset fields are omitted rather than null, and
     * uint64/fixed64 fields (the *UnixNano timestamps) are decimal strings.
     */
    public function jsonSerialize(): mixed
    {
        $out = [];
        foreach ($this->props as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (str_ends_with($key, 'UnixNano') && is_int($value)) {
                $value = (string)$value;
            }
            $out[$key] = $value;
        }
        return $out;
    }
}
