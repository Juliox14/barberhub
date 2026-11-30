<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class BrandConfigurationTest extends TestCase
{
    public function test_brand_defaults_keep_persistent_identifiers_stable(): void
    {
        $this->assertSame('Barvel', config('app.name'));
        $this->assertSame('barberhub-session', config('session.cookie'));
        $this->assertSame('barberhub-cache-', config('cache.prefix'));
        $this->assertSame('barberhub-database-', config('database.redis.options.prefix'));
        $this->assertSame('Barvel', config('mail.from.name'));
        $this->assertSame('Barvel', config('logging.channels.slack.username'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_brand_and_persistent_identifiers_respect_explicit_environment_overrides(): void
    {
        $overrides = [
            'APP_NAME' => 'Configured Brand',
            'SESSION_COOKIE' => 'existing-session',
            'CACHE_PREFIX' => 'existing-cache-',
            'REDIS_PREFIX' => 'existing-redis-',
            'MAIL_FROM_NAME' => 'Configured Mail',
            'LOG_SLACK_USERNAME' => 'Configured Operations',
        ];

        foreach ($overrides as $name => $value) {
            putenv($name.'='.$value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }

        $this->refreshApplication();

        $this->assertSame('Configured Brand', config('app.name'));
        $this->assertSame('existing-session', config('session.cookie'));
        $this->assertSame('existing-cache-', config('cache.prefix'));
        $this->assertSame('existing-redis-', config('database.redis.options.prefix'));
        $this->assertSame('Configured Mail', config('mail.from.name'));
        $this->assertSame('Configured Operations', config('logging.channels.slack.username'));
    }
}
