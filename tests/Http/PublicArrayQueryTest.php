<?php

namespace SocialDept\AtpClient\Tests\Http;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;
use SocialDept\AtpClient\AtpClientServiceProvider;
use SocialDept\AtpClient\Facades\Atp;

class PublicArrayQueryTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [AtpClientServiceProvider::class];
    }

    public function test_a_public_get_repeats_array_parameters(): void
    {
        Http::fake(['*' => Http::response(['actor' => 'did:plc:a', 'relationships' => []])]);

        Atp::public()->bsky->graph->getRelationships('did:plc:a', ['did:plc:b', 'did:plc:c']);

        Http::assertSent(fn (Request $request) => str_ends_with(
            $request->url(),
            '/xrpc/app.bsky.graph.getRelationships?actor=did%3Aplc%3Aa&others=did%3Aplc%3Ab&others=did%3Aplc%3Ac',
        ));
    }
}
