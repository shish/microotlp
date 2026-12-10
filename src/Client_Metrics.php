<?php

declare(strict_types=1);

namespace MicroOTLP;

use MicroOTLP\MockTypes\AggregationTemporality;
use MicroOTLP\MockTypes\ExponentialHistogram;
use MicroOTLP\MockTypes\ExponentialHistogramDataPoint;
use MicroOTLP\MockTypes\Gauge;
use MicroOTLP\MockTypes\Histogram;
use MicroOTLP\MockTypes\HistogramDataPoint;
use MicroOTLP\MockTypes\Metric;
use MicroOTLP\MockTypes\MetricsData;
use MicroOTLP\MockTypes\NumberDataPoint;
use MicroOTLP\MockTypes\ResourceMetrics;
use MicroOTLP\MockTypes\ScopeMetrics;
use MicroOTLP\MockTypes\Sum;

trait Client_Metrics
{
    use Client_Utils;

    /** @var array<Metric> */
    protected array $metricData = [];

    /**
     * @param array<string, mixed> $metadata
     * @param array<string, mixed> $attributes
     */
    public function logCounter(
        string $name,
        float $value = 0,
        ?string $unit = null,
        ?string $description = null,
        array $metadata = [],
        array $attributes = [],
    ): void {
        $this->logMetric(
            $name,
            $unit,
            $description,
            $metadata,
            ["sum" => new Sum([
                "dataPoints" => [
                    new NumberDataPoint([
                        "asDouble" => $value,
                        "timeUnixNano" => $this->time(),
                        "attributes" => self::dict2otel($attributes),
                    ]),
                ],
                "aggregationTemporality" => AggregationTemporality::AGGREGATION_TEMPORALITY_DELTA,
                "isMonotonic" => true,
            ])],
        );
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array<string, mixed> $attributes
     */
    public function logGauge(
        string $name,
        float $value,
        ?string $unit = null,
        ?string $description = null,
        array $metadata = [],
        array $attributes = [],
    ): void {
        $this->logMetric(
            $name,
            $unit,
            $description,
            $metadata,
            ["gauge" => new Gauge([
                "dataPoints" => [
                    new NumberDataPoint([
                        "asDouble" => $value,
                        "timeUnixNano" => $this->time(),
                        "attributes" => self::dict2otel($attributes),
                    ]),
                ],
            ])],
        );
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array<int> $bucketCounts
     * @param array<int|float> $explicitBounds
     * @param array<string, mixed> $attributes
     */
    public function logHistogram(
        string $name,
        int $count,
        int|float $sum,
        array $bucketCounts,
        array $explicitBounds,
        int|float $min,
        int|float $max,
        ?string $unit = null,
        ?string $description = null,
        array $metadata = [],
        array $attributes = [],
    ): void {
        $this->logMetric(
            $name,
            $unit,
            $description,
            $metadata,
            ["histogram" => new Histogram([
                "aggregationTemporality" => AggregationTemporality::AGGREGATION_TEMPORALITY_DELTA,
                "dataPoints" => [
                    new HistogramDataPoint([
                        // "startTimeUnixNano",
                        "timeUnixNano" => $this->time(),
                        "count" => $count,
                        "sum" => $sum,
                        "bucketCounts" => $bucketCounts,
                        "explicitBounds" => $explicitBounds,
                        "min" => $min,
                        "max" => $max,
                        "attributes" => self::dict2otel($attributes),
                    ]),
                ],
            ])],
        );
    }

    /**
     * Log a single value as a histogram with one observation. The value
     * will be placed in the appropriate bucket based on the provided
     * explicit bounds.
     *
     * @param array<string, mixed> $metadata
     * @param array<int|float> $explicitBounds
     * @param array<string, mixed> $attributes
     */
    public function logHistogramValue(
        string $name,
        int|float $value,
        array $explicitBounds,
        ?string $unit = null,
        ?string $description = null,
        array $metadata = [],
        array $attributes = [],
    ): void {
        $bucketCounts = array_fill(0, count($explicitBounds) + 1, 0);

        foreach ($explicitBounds as $i => $bound) {
            if ($value <= $bound) {
                $bucketCounts[$i] = 1;
                break;
            }
        }

        // Overflow bucket
        if (array_sum($bucketCounts) === 0) {
            $bucketCounts[count($explicitBounds)] = 1;
        }

        $this->logHistogram(
            $name,
            1,                  // count
            $value,             // sum
            $bucketCounts,
            $explicitBounds,
            $value,             // min
            $value,             // max
            $unit,
            $description,
            $metadata,
            $attributes,
        );
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array{offset: int, bucketCounts: array<int>} $positive
     * @param array<string, mixed> $attributes
     */
    public function logExponentialHistogram(
        string $name,
        int $count,
        int|float $sum,
        int $scale,
        int $zeroCount,
        array $positive,
        int|float $min,
        int|float $max,
        int $zeroThreshold,
        ?string $unit = null,
        ?string $description = null,
        array $metadata = [],
        array $attributes = [],
    ): void {
        $this->logMetric(
            $name,
            $unit,
            $description,
            $metadata,
            ["exponentialHistogram" => new ExponentialHistogram([
                "aggregationTemporality" => AggregationTemporality::AGGREGATION_TEMPORALITY_DELTA,
                "dataPoints" => [
                    new ExponentialHistogramDataPoint([
                        // "startTimeUnixNano",
                        "timeUnixNano" => $this->time(),
                        "count" => $count,
                        "sum" => $sum,
                        "scale" => $scale,
                        "zeroCount" => $zeroCount,
                        "positive" => $positive,
                        "min" => $min,
                        "max" => $max,
                        "zeroThreshold" => $zeroThreshold,
                        "attributes" => self::dict2otel($attributes),
                    ]),
                ],
            ])],
        );
    }

    /**
     * Log a single non-negative value as an exponential histogram with one
     * observation. Bucket i covers (2^(i/2^scale), 2^((i+1)/2^scale)], so the
     * value is placed in the bucket containing it.
     *
     * @param array<string, mixed> $metadata
     * @param array<string, mixed> $attributes
     */
    public function logExponentialHistogramValue(
        string $name,
        int|float $value,
        int $scale = 8,
        ?string $unit = null,
        ?string $description = null,
        array $metadata = [],
        array $attributes = [],
    ): void {
        if ($value < 0) {
            throw new \InvalidArgumentException("Exponential histogram values must be non-negative, got $value");
        }

        if ($value == 0) {
            $zeroCount = 1;
            $positive = ["offset" => 0, "bucketCounts" => []];
        } else {
            $zeroCount = 0;
            // Rounding absorbs float error, so exact powers of 2 land in the right bucket
            $index = (int)ceil(round(log($value, 2) * 2 ** $scale, 9)) - 1;
            $positive = ["offset" => $index, "bucketCounts" => [1]];
        }

        $this->logExponentialHistogram(
            $name,
            1,                  // count
            $value,             // sum
            $scale,
            $zeroCount,
            $positive,
            $value,             // min
            $value,             // max
            0,                  // zeroThreshold
            $unit,
            $description,
            $metadata,
            $attributes,
        );
    }

    /**
     * @param array<string, mixed> $metadata
     * @param array<string, Gauge|Sum|Histogram|ExponentialHistogram> $metric
     */
    private function logMetric(
        string $name,
        ?string $unit = null,
        ?string $description = null,
        array $metadata = [],
        array $metric = [],
    ): void {
        if ($metadata) {
            $metric["metadata"] = self::dict2otel($metadata);
        }
        $this->metricData[] = new Metric(array_merge([
            "name" => $name,
            "description" => $description,
            "unit" => $unit,
        ], $metric));
    }

    public function flushMetrics(?string $url = null): void
    {
        if ($this->metricData) {
            $this->sendData(
                $this->getTransportUrl($url),
                "metrics",
                new MetricsData([
                    "resourceMetrics" => [
                        new ResourceMetrics([
                            "resource" => $this->getResource(),
                            "scopeMetrics" => [
                                new ScopeMetrics([
                                    "scope" => $this->getScope(),
                                    "metrics" => $this->metricData,
                                ]),
                            ],
                        ])
                    ]
                ])
            );
            $this->metricData = [];
        }
    }
}
