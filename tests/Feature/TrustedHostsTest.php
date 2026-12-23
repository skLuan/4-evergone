<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Staging se sirve desde una carpeta del public_html de otro sitio (ADR-0022), así que el servidor
 * también llega a él con el host de ese sitio. Laravel desactiva TrustHosts en pruebas; aquí se fuerza.
 */
class TrustedHostsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(TrustHosts::class, fn ($app) => new class($app) extends TrustHosts
        {
            protected function shouldSpecifyTrustedHosts(): bool
            {
                return true;
            }
        });
    }

    protected function tearDown(): void
    {
        // Symfony guarda los hosts en estado estático: sin limpiarlos, las demás pruebas reciben 400.
        Request::setTrustedHosts([]);

        parent::tearDown();
    }

    #[DataProvider('hosts')]
    public function test_app_only_answers_on_its_own_domain(string $appUrl, string $requestUrl, int $status): void
    {
        config(['app.url' => $appUrl]);

        $this->get($requestUrl.'/up')->assertStatus($status);
    }

    /** @return array<string, array{string, string, int}> */
    public static function hosts(): array
    {
        return [
            'staging on its subdomain' => ['https://4-evergone.host.test', 'https://4-evergone.host.test', 200],
            'staging through the parent site' => ['https://4-evergone.host.test', 'https://host.test', 400],
            'production with www' => ['https://www.example.test', 'https://www.example.test', 200],
            'production without www' => ['https://www.example.test', 'https://example.test', 200],
            'foreign host' => ['https://www.example.test', 'https://example.test.evil.test', 400],
        ];
    }
}
