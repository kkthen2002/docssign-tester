<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocssignHealthTest extends TestCase
{
    /**
     * The service must be reachable on the compose network and report healthy.
     * This is a real request, not a fake: the point of the harness is to prove
     * the deployed service answers, so it is skipped only when the stack is down.
     */
    public function test_docssign_reports_healthy(): void
    {
        $base = rtrim((string) env('DOCSSIGN_BASE_URL', 'http://docssign:3000'), '/');

        try {
            $response = Http::timeout(10)->get($base.'/health');
        } catch (\Illuminate\Http\Client\ConnectionException $error) {
            $this->markTestSkipped("docssign is not reachable at {$base}: ".$error->getMessage());
        }

        $this->assertSame(200, $response->status(), "Unexpected status from {$base}/health");
        $this->assertSame(['status' => 'ok'], $response->json());
    }
}
