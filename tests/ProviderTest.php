<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use OpenAfricaMaps\Laravel\Facades\Oam;
use OpenAfricaMaps\Laravel\OamClient;
use OpenAfricaMaps\Laravel\OamServiceProvider;

final class ProviderTest extends TestCase
{
    public function test_laravel_finds_the_package(): void
    {
        $composer = json_decode((string) file_get_contents(__DIR__.'/../composer.json'), true);

        $this->assertSame([OamServiceProvider::class], $composer['extra']['laravel']['providers']);
        $this->assertSame(['Oam' => Oam::class], $composer['extra']['laravel']['aliases']);
    }

    public function test_the_client_is_shared_and_follows_the_config(): void
    {
        $this->assertSame($this->client(), Oam::getFacadeRoot());
        $this->assertSame('https://maps.example.org/v1', $this->client()->baseUrl);
        $this->assertSame(self::PUBLIC_KEY, $this->client()->publicKey);
    }

    public function test_the_defaults_are_those_of_the_typescript_sdk(): void
    {
        $config = require __DIR__.'/../config/openafricamaps.php';

        $this->assertSame(15, $config['timeout']);
        $this->assertSame(2, $config['max_retries']);
        $this->assertFalse($config['cache']['enabled']);
    }

    public function test_it_says_what_to_do_without_a_url(): void
    {
        config(['openafricamaps.url' => null]);
        $this->app->forgetInstance(OamClient::class);

        try {
            $this->client();
            $this->fail('An exception was expected.');
        } catch (\InvalidArgumentException|BindingResolutionException $e) {
            $this->assertStringContainsString('set OAM_URL in .env', $e->getMessage());
        }
    }

    public function test_the_public_url_is_the_url_unless_given(): void
    {
        foreach ([null, '', ' '] as $empty) {
            config(['openafricamaps.public_url' => $empty]);
            $this->app->forgetInstance(OamClient::class);
            $this->assertSame('https://maps.example.org/v1', $this->client()->publicBaseUrl);
        }

        config(['openafricamaps.public_url' => 'maps.example.org']);
        $this->app->forgetInstance(OamClient::class);
        $this->expectExceptionMessage('set OAM_PUBLIC_URL in .env');
        $this->client();
    }

    public function test_the_config_the_views_and_the_script_can_be_published(): void
    {
        foreach (['openafricamaps-config' => 1, 'openafricamaps-views' => 1, 'openafricamaps-assets' => 1] as $tag => $count) {
            $paths = ServiceProvider::pathsToPublish(OamServiceProvider::class, $tag);
            $this->assertCount($count, $paths);
            $this->assertTrue(File::exists((string) array_key_first($paths)));
        }
    }
}
