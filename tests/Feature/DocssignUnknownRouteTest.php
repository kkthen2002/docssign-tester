<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocssignUnknownRouteTest extends TestCase
{
    /**
     * The service must reject a route it does not know with a 404 rather than
     * letting it fall through to a 500 (or, worse, answer 200). This is a real
     * request against the deployed service, so it is skipped only when the
     * stack is down.
     */
    public function test_docssign_rejects_unknown_routes(): void
    {
        $base = rtrim((string) env('DOCSSIGN_BASE_URL', 'http://docssign:3000'), '/');

        try {
            $response = Http::timeout(10)->get($base.'/does-not-exist');
        } catch (ConnectionException $error) {
            $this->markTestSkipped("docssign is not reachable at {$base}: ".$error->getMessage());
        }

        $this->assertSame(404, $response->status(), "Unexpected status from {$base}/does-not-exist");
    }
}
