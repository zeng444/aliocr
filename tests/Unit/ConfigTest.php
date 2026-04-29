<?php

namespace Qwen\ImageOcr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Qwen\ImageOcr\Config;

class ConfigTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $config = new Config('sk-test-key');

        $this->assertSame('sk-test-key', $config->getApiKey());
        $this->assertSame(Config::DEFAULT_BASE_URL, $config->getBaseUrl());
        $this->assertSame(Config::DEFAULT_MODEL, $config->getModel());
        $this->assertSame(Config::DEFAULT_TIMEOUT, $config->getTimeout());
    }

    public function testCustomOptions(): void
    {
        $config = new Config('sk-test-key', [
            'base_url' => 'https://custom.api.com/v1',
            'model'    => 'qwen-vl-max',
            'timeout'  => 120,
        ]);

        $this->assertSame('https://custom.api.com/v1', $config->getBaseUrl());
        $this->assertSame('qwen-vl-max', $config->getModel());
        $this->assertSame(120, $config->getTimeout());
    }

    public function testTrailingSlashStrippedFromBaseUrl(): void
    {
        $config = new Config('sk-test-key', [
            'base_url' => 'https://custom.api.com/v1/',
        ]);

        $this->assertSame('https://custom.api.com/v1', $config->getBaseUrl());
    }

    public function testEmptyApiKeyThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Config('');
    }
}
