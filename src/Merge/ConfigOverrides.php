<?php

namespace MspChallenge\ConfigTools\Merge;

use MspChallenge\ConfigTools\Split\ConfigValues;

/**
 * What a stripped config (a region) overrides of its parent: every value it gives that the parent (the pool, see
 * ConfigParents::poolOf) gives too, and that is different. Things only the region has (its own layers, layer_name,
 * the region specific top-level values) are not overrides.
 *
 * Paths are those of the region file: "datamodel.meta[3].layer_short", "datamodel.dependencies". A layer or a
 * layer_info_properties item is named too, so a person can find it.
 */
final class ConfigOverrides
{
    /**
     * @return list<array{path: string, field: string, layer: ?string, generic: mixed, region: mixed}>
     *         field: the path with every index and key of a list made generic ("datamodel.meta[].layer_short")
     */
    public function of(\stdClass $pool, \stdClass $region): array
    {
        $out = [];
        $poolData = $pool->datamodel ?? null;
        $regionData = $region->datamodel ?? null;
        if (!$poolData instanceof \stdClass || !$regionData instanceof \stdClass) {
            return [];
        }
        foreach (ConfigValues::props($regionData) as $key => $value) {
            if (!ConfigValues::has($poolData, $key)) {
                continue;
            }
            if ($key === 'meta') {
                $this->layers($poolData->meta, $value, $out);
                continue;
            }
            $this->walk($poolData->{$key}, $value, "datamodel.$key", "datamodel.$key", null, $out);
        }
        return $out;
    }

    /**
     * @param mixed $generic the generic layers
     * @param mixed $region the layers of the region
     * @param list<array<string, mixed>> $out
     */
    private function layers(mixed $generic, mixed $region, array &$out): void
    {
        if (!is_array($generic) || !is_array($region)) {
            return;
        }
        $byName = [];
        foreach ($generic as $layer) {
            if ($layer instanceof \stdClass && isset($layer->msp_config_generic_name)) {
                $byName[$layer->msp_config_generic_name] = $layer;
            }
        }
        foreach ($region as $i => $entry) {
            $name = $entry instanceof \stdClass ? ($entry->msp_config_generic_name ?? null) : null;
            if (!is_string($name) || !isset($byName[$name])) {
                continue; // a layer of the region only
            }
            $base = "datamodel.meta[$i]";
            foreach (ConfigValues::props($entry) as $key => $value) {
                if ($key === 'msp_config_generic_name' || !ConfigValues::has($byName[$name], $key)) {
                    continue;
                }
                if ($key === 'layer_info_properties') {
                    $this->infoProperties($byName[$name]->{$key}, $value, "$base.$key", $name, $out);
                    continue;
                }
                $this->walk(
                    $byName[$name]->{$key},
                    $value,
                    "$base.$key",
                    "datamodel.meta[].$key",
                    $name,
                    $out
                );
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $out
     */
    private function infoProperties(mixed $generic, mixed $region, string $path, string $layer, array &$out): void
    {
        if (!is_array($generic) || !is_array($region)) {
            return;
        }
        $byName = [];
        foreach ($generic as $item) {
            $name = LayerReferences::propertyName($item);
            if ($name !== null) {
                $byName[$name] ??= $item;
            }
        }
        foreach ($region as $i => $item) {
            $name = LayerReferences::propertyName($item);
            if ($name === null || !isset($byName[$name]) || !$item instanceof \stdClass) {
                continue; // a property that only the region has
            }
            foreach (ConfigValues::props($item) as $key => $value) {
                if ($key === 'property_name' || !ConfigValues::has($byName[$name], $key)) {
                    continue;
                }
                $this->walk(
                    $byName[$name]->{$key},
                    $value,
                    "{$path}[$i].$key",
                    "datamodel.meta[].layer_info_properties[].$key",
                    $layer,
                    $out
                );
            }
        }
    }

    /**
     * Objects are compared key by key; a list or a value that is not the same is one override.
     *
     * @param list<array<string, mixed>> $out
     */
    private function walk(mixed $generic, mixed $region, string $path, string $field, ?string $layer, array &$out): void
    {
        if ($generic instanceof \stdClass && $region instanceof \stdClass) {
            foreach (ConfigValues::props($region) as $key => $value) {
                if (ConfigValues::has($generic, $key)) {
                    $this->walk(
                        $generic->{$key},
                        $value,
                        "$path.$key",
                        $field . '.' . (ctype_digit((string)$key) ? '#' : $key),
                        $layer,
                        $out
                    );
                }
            }
            return;
        }
        if (json_encode($generic) !== json_encode($region)) {
            $out[] = ['path' => $path, 'field' => $field, 'layer' => $layer, 'generic' => $generic, 'region' => $region];
        }
    }
}
