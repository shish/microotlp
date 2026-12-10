<?php

declare(strict_types=1);

namespace MicroOTLP\Tests;

use MicroOTLP\Units;

require __DIR__ . '/../vendor/autoload.php';

$cwd = getcwd();
$c = new \MicroOTLP\Client(
    targetUrl: ($_SERVER["argv"][1] ?? null) ?: "file://$cwd/output-gen/out.jsonl",
    traceId: "5B8EFFF798038103D269B633813FC60C",
    spanId: "EEE19B7EC3C1B173",
    resourceAttributes: [
        "service.name" => "my.service",
    ],
    scopeAttributes: [
        "my.scope.attribute" => "some scope attribute",
    ],
);

usleep(100_000);

$s1 = $c->startSpan("MicroOTLP Manual Test", ["my.span.attr" => "some value"]);
//$span->addEvent("test-event", ["key" => "value"]);

usleep(100_000);

$c->logCounter("my.counter", 42);
$s2Start = microtime(true);
$s2 = $c->startSpan("First subspan", ["my.span.attr" => "some value"]);

usleep(100_000);

$c->logMessage(
    "Example log record",
    attributes: [
        "string.attribute" => "some string",
        "boolean.attribute" => true,
        "int.attribute" => 10,
        "double.attribute" => 637.704,
        "array.attribute" => ["many", "values"],
        "map.attribute" => ["some.map.key" => "some value"],
    ]
);
$c->logCounter("my.counter", 63);

usleep(100_000);

$s2->end();
$c->logExponentialHistogramValue("my.exp.subspan.duration", (microtime(true) - $s2Start) * 1000, unit: Units::MILLISECONDS, description: "Duration of the first subspan");

usleep(20_000);

$s3Start = microtime(true);
$s3 = $c->startSpan("Second Subspan", ["my.span.attr" => "some value"]);
usleep(100_000);
$c->logMessage("Another log record");
$c->logCounter("my.counter", 74, attributes: ["extra" => "attribute"]);
usleep(100_000);
$s3->end();
$c->logHistogramValue("my.subspan.duration", (microtime(true) - $s3Start) * 1000, [100, 250, 500], unit: Units::MILLISECONDS, description: "Duration of the second subspan");

usleep(100_000);

$s1->end();

$c->logGauge("process.memory.usage", memory_get_usage(), unit: Units::BYTES, description: "Memory currently allocated by PHP");
$c->logGauge("process.memory.peak", memory_get_peak_usage(), unit: Units::BYTES, description: "Peak memory allocated by PHP");
$c->logGauge("process.uptime", microtime(true) - $_SERVER["REQUEST_TIME_FLOAT"], unit: Units::SECONDS, description: "Time since the script started");

$c->flush();
