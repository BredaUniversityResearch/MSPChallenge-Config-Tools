<?php

namespace MspChallenge\ConfigTools\Merge;

use MspChallenge\ConfigTools\Split\ConfigSplitter;
use MspChallenge\ConfigTools\Split\ConfigValues;

/**
 * Brings a complete (legacy) config in the form a region config produces after merging, so the two can be
 * compared: CEL, SEL and MEL are moved into simulation_settings, layer_raster_filter_mode and layer_information
 * are removed from every layer (and layer_width and layer_height from layers that are not raster layers),
 * restriction map keys are rebuilt as startlayer|endlayer. The keys are put in the order of a final config
 * (ConfigOrder), so that a normalized config can be compared as text with a merged one.
 */
final class ConfigNormalizer
{
    public function normalize(\stdClass $config): \stdClass
    {
        $config = RegionConfigMerger::toSimulationSettings($config);
        $datamodel = $config->datamodel ?? null;
        if (!$datamodel instanceof \stdClass) {
            return $config;
        }
        foreach (is_array($datamodel->meta ?? null) ? $datamodel->meta : [] as $layer) {
            foreach (ConfigSplitter::removedLayerKeys($layer) as $key) {
                unset($layer->{$key});
            }
        }
        if (($datamodel->restrictions ?? null) instanceof \stdClass) {
            $datamodel->restrictions = LayerReferences::groupRestrictions(
                LayerReferences::flattenRestrictions($datamodel->restrictions)
            );
        }
        return ConfigOrder::config($config);
    }
}
