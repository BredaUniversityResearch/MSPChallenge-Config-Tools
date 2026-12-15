<?php

namespace MspChallenge\ConfigTools\Tests;

use MspChallenge\ConfigTools\Merge\ConfigOverrides;

/**
 * app:config:overrides: the paths a region overrides of its parent.
 */
class ConfigOverridesCommandTest extends ConfigCommandTestCase
{
    protected string $defaultFormat = 'json';

    public function testItListsTheFieldsThatTheRegionsOverride(): void
    {
        $this->writeOriginals();
        $this->assertSame(
            0,
            $this->execute('app:config:split', ['--apply' => true, '--skip-validation' => true])->getStatusCode()
        );

        $tester = $this->execute('app:config:overrides');

        $this->assertSame(0, $tester->getStatusCode(), $tester->getDisplay());
        $data = self::documentOf($tester)['data'];
        $this->assertCount(6, $data['results']);
        $fields = array_column($data['fields'], 'field');
        $this->assertSame($fields, array_values(array_unique($fields)));
        foreach ($data['results'] as $result) {
            $this->assertSame($result['count'], count($result['overrides']));
            foreach ($result['overrides'] as $override) {
                $this->assertStringStartsWith('datamodel.', $override['path']);
                $this->assertContains($override['field'], $fields);
                $this->assertNotSame(json_encode($override['generic']), json_encode($override['region']));
            }
        }
    }

    public function testOnlyValuesThatTheParentHasAreOverrides(): void
    {
        $pool = json_decode((string)json_encode([
            'datamodel' => [
                'dependencies' => ['a' => 1],
                'meta' => [[
                    'msp_config_generic_name' => 'L',
                    'layer_short' => 'x',
                    'layer_info_properties' => [['property_name' => 'id', 'enabled' => 1, 'editable' => 0]],
                ]],
            ],
        ]));
        $region = json_decode((string)json_encode([
            'datamodel' => [
                'edition_name' => 'only the region has this',
                'dependencies' => ['a' => 2],
                'meta' => [
                    [
                        'msp_config_generic_name' => 'L',
                        'layer_name' => 'region only',
                        'layer_short' => 'y',
                        'layer_info_properties' => [
                            ['property_name' => 'id', 'enabled' => 0, 'editable' => 0],
                            ['property_name' => 'new', 'enabled' => 1],
                        ],
                    ],
                    ['layer_name' => 'a layer of the region only', 'layer_short' => 'z'],
                ],
            ],
        ]));

        $paths = array_column(new ConfigOverrides()->of($pool, $region), 'path');

        $this->assertSame([
            'datamodel.dependencies.a',
            'datamodel.meta[0].layer_short',
            'datamodel.meta[0].layer_info_properties[0].enabled',
        ], $paths);
    }
}
