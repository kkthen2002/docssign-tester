<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocssignV1ContractTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();

        $this->base = rtrim((string) env('DOCSSIGN_BASE_URL', 'http://docssign:3000'), '/');
    }

    /**
     * The v1 document endpoints are authenticated with Sanctum bearer tokens.
     * Without one, the contract says authentication fails before anything else
     * happens, including the existence check for a document id, so all of these
     * must answer 401 rather than 200, 404 or a 5xx.
     */
    public function test_v1_document_endpoints_require_authentication(): void
    {
        $endpoints = [
            ['POST', '/api/v1/documents'],
            ['GET', '/api/v1/documents'],
            ['GET', '/api/v1/documents/999999'],
        ];

        foreach ($endpoints as [$method, $path]) {
            $response = $this->request($method, $path);

            $this->assertSame(
                401,
                $response->status(),
                $this->unexpectedStatusMessage($method, $path, 401, $response)
            );
        }
    }

    /**
     * An unknown v1 route must be a 404. A 500 would mean the service exposes
     * the v1 surface but cannot route or render a miss cleanly, which the
     * contract forbids.
     */
    public function test_v1_unknown_route_is_not_found(): void
    {
        $response = $this->request('GET', '/api/v1/does-not-exist');

        $this->assertSame(
            404,
            $response->status(),
            $this->unexpectedStatusMessage('GET', '/api/v1/does-not-exist', 404, $response).' A missing v1 route must be a 404, never a 5xx.'
        );
    }

    /**
     * Real HTTP against the deployed service, matching DocssignHealthTest: skip
     * with a clear message only when the stack is unreachable. Ask for JSON so
     * this exercises the API error path a bearer-token client sees rather than
     * the web redirect path.
     */
    private function request(string $method, string $path): Response
    {
        try {
            return Http::timeout(10)
                ->withHeaders(['Accept' => 'application/json'])
                ->send($method, $this->base.$path);
        } catch (ConnectionException $error) {
            $this->markTestSkipped("docssign is not reachable at {$this->base}: ".$error->getMessage());
        }
    }

    private function unexpectedStatusMessage(string $method, string $path, int $expected, Response $response): string
    {
        $body = trim($response->body());

        if (strlen($body) > 300) {
            $body = substr($body, 0, 300).'…';
        }

        return sprintf(
            'Expected %s %s%s to return %d, got %d. Body: %s',
            $method,
            $this->base,
            $path,
            $expected,
            $response->status(),
            $body === '' ? '(empty)' : $body
        );
    }
}
