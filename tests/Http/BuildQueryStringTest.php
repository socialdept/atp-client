<?php

namespace SocialDept\AtpClient\Tests\Http;

use PHPUnit\Framework\TestCase;
use SocialDept\AtpClient\Http\HasHttp;

/**
 * Array parameters were sent PHP-style (`others[0]=...`), which XRPC servers ignore, so calls such as
 * app.bsky.graph.getRelationships and app.bsky.actor.getProfiles silently returned nothing.
 */
class BuildQueryStringTest extends TestCase
{
    private function harness(): object
    {
        return new class () {
            use HasHttp;

            /**
             * @param  array<string, mixed>  $params
             */
            public function build(array $params): string
            {
                return $this->buildQueryString($params);
            }
        };
    }

    public function test_repeats_the_key_for_each_array_value(): void
    {
        $this->assertSame(
            'actor=did%3Aplc%3Aa&others=did%3Aplc%3Ab&others=did%3Aplc%3Ac',
            $this->harness()->build(['actor' => 'did:plc:a', 'others' => ['did:plc:b', 'did:plc:c']]),
        );
    }

    public function test_keeps_booleans_as_literal_strings(): void
    {
        $this->assertSame('reverse=false&limit=50', $this->harness()->build(['reverse' => false, 'limit' => 50]));
    }

    public function test_an_empty_array_sends_nothing(): void
    {
        $this->assertSame('actor=x', $this->harness()->build(['actor' => 'x', 'others' => []]));
    }
}
