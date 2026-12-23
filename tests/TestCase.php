<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Middleware\TrustHosts;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Laravel solo lo omite con APP_ENV=testing, y hay pruebas que simulan staging o producción.
        // Symfony guarda los hosts en estado estático y afectaría a las siguientes. Lo prueba TrustedHostsTest.
        $this->withoutMiddleware(TrustHosts::class);
    }
}
