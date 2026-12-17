<?php

namespace MspChallenge\ConfigTools\Split;

/**
 * The values the schema marks as one unit ("x-as-whole": true), e.g. the layer_type of a layer: its indexes are not
 * independent (index 0 of one region is not index 0 of another), so such a value is never voted field by field. The
 * flag sits on the schema of the unit itself.
 */
final class WholeValueSchema
{
    private static ?self $bundled = null;

    /**
     * @param list<list<string>> $units schema path of each unit, "*" for every key or index of an object or list
     *        ("datamodel", "meta", "*", "layer_type")
     */
    private function __construct(private readonly array $units)
    {
    }

    /**
     * The schema of the tools (resources/SessionConfigJSONSchema.json), read once.
     *
     * @throws \JsonException
     */
    public static function bundled(): self
    {
        return self::$bundled ??= self::fromFile(dirname(__DIR__, 2) . '/resources/SessionConfigJSONSchema.json');
    }

    /**
     * @throws \JsonException
     */
    public static function fromFile(string $path): self
    {
        return self::fromJson(file_get_contents($path) ?: '');
    }

    /**
     * @throws \JsonException
     */
    public static function fromJson(string $json): self
    {
        $units = [];
        self::collect(json_decode($json, false, 512, JSON_THROW_ON_ERROR), [], $units);
        return new self($units);
    }

    /** No value is a unit: every object is split field by field. */
    public static function none(): self
    {
        return new self([]);
    }

    /**
     * Whether the value at this path is a unit.
     *
     * @param list<string> $path path in the config, e.g. ["datamodel", "meta", "A", "layer_type"]; a schema "*" matches
     *        any key or index
     */
    public function isWhole(array $path): bool
    {
        foreach ($this->units as $unit) {
            if (count($unit) !== count($path)) {
                continue;
            }
            foreach ($unit as $i => $step) {
                if ($step !== '*' && $step !== $path[$i]) {
                    continue 2;
                }
            }
            return true;
        }
        return false;
    }

    /**
     * @param list<string> $path
     * @param list<list<string>> $units
     */
    private static function collect(mixed $node, array $path, array &$units): void
    {
        if (!$node instanceof \stdClass) {
            return;
        }
        if (($node->{'x-as-whole'} ?? false) === true && $path !== []) {
            $units[] = $path;
        }
        foreach ((array)($node->properties ?? new \stdClass()) as $name => $child) {
            self::collect($child, [...$path, (string)$name], $units);
        }
        foreach ((array)($node->patternProperties ?? new \stdClass()) as $child) {
            self::collect($child, [...$path, '*'], $units);
        }
        $items = $node->items ?? null;
        foreach (is_array($items) ? $items : [$items] as $child) {
            self::collect($child, [...$path, '*'], $units);
        }
    }
}
