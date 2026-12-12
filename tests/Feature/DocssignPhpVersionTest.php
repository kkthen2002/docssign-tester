<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocssignPhpVersionTest extends TestCase
{
    /**
     * The PHP fix level for CVE-2026-109618 and CVE-2026-109619. The service
     * may run any release at or above this floor, so the test parses the
     * reported version instead of pinning an exact patch.
     */
    private const MINIMUM_PATCHED_VERSION = '8.4.27';

    /**
     * The deployed service must run a patched PHP runtime. X-Powered-By is the
     * version signal the stack exposes, so read it from a real request against
     * the service rather than trusting the image reference. A missing header is
     * a failure: the runtime cannot be verified. The test is skipped only when
     * the stack is down, matching the other acceptance tests.
     */
    public function test_docssign_runs_a_patched_php(): void
    {
        $base = rtrim((string) env('DOCSSIGN_BASE_URL', 'http://docssign:3000'), '/');

        try {
            $response = Http::timeout(10)->get($base.'/health');
        } catch (ConnectionException $error) {
            $this->markTestSkipped("docssign is not reachable at {$base}: ".$error->getMessage());
        }

        $poweredBy = trim((string) $response->header('X-Powered-By'));

        $this->assertNotSame(
            '',
            $poweredBy,
            "docssign did not send an X-Powered-By header from {$base}/health, so the PHP version it runs cannot be verified."
        );

        $this->assertSame(
            1,
            preg_match('~PHP/(\d+\.\d+\.\d+)~i', $poweredBy, $matches),
            "docssign sent X-Powered-By: \"{$poweredBy}\" from {$base}/health, which does not report a PHP version (expected something like PHP/8.4.27)."
        );

        $version = $matches[1];

        $this->assertTrue(
            version_compare($version, self::MINIMUM_PATCHED_VERSION, '>='),
            "docssign runs PHP {$version}, which is below the patched PHP ".self::MINIMUM_PATCHED_VERSION.' (CVE-2026-109618, CVE-2026-109619) required by the deployment.'
        );
    }
}
