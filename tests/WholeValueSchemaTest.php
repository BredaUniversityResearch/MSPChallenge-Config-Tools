<?php

namespace MspChallenge\ConfigTools\Tests;

use MspChallenge\ConfigTools\Split\WholeValueSchema;
use PHPUnit\Framework\TestCase;

final class WholeValueSchemaTest extends TestCase
{
    public function testTheMarkedValueIsAWholeValue(): void
    {
        $schema = WholeValueSchema::fromJson(<<<'JSON'
            {"properties": {"datamodel": {"properties": {"meta": {"items": {"properties": {
                "layer_type": {"x-as-whole": true, "patternProperties": {"[0-9]+": {"type": "object"}}},
                "layer_tags": {"items": {"type": "string"}}
            }}}}}}}
            JSON);

        $this->assertTrue($schema->isWhole(['datamodel', 'meta', '*', 'layer_type']));
        $this->assertTrue($schema->isWhole(['datamodel', 'meta', 'Any_Layer', 'layer_type']));
        $this->assertFalse($schema->isWhole(['datamodel', 'meta', '*', 'layer_type', '0']), 'what is inside is not the unit');
        $this->assertFalse($schema->isWhole(['datamodel', 'meta', '*', 'layer_tags']));
        $this->assertFalse($schema->isWhole(['datamodel', 'meta', '*']));
        $this->assertFalse(WholeValueSchema::none()->isWhole(['datamodel', 'meta', '*', 'layer_type']));
    }

    public function testTheSchemaOfTheToolsMarksLayerType(): void
    {
        $this->assertTrue(WholeValueSchema::bundled()->isWhole(['datamodel', 'meta', '*', 'layer_type']));
    }
}
