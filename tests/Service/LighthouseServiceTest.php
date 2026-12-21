<?php

namespace App\Tests\Service;

use App\Service\LighthouseService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Lighthouse lit toujours /robots.txt à la racine de l'origine : un site
 * servi dans un sous-répertoire est jugé sur le robots.txt de l'hôte (souvent
 * une page HTML) alors que le sien est valide.
 */
class LighthouseServiceTest extends TestCase
{
    public function testItResolvesTheRobotsTxtOfASiteInASubdirectory(): void
    {
        $service = new LighthouseService(new NullLogger());

        $this->assertSame(
            'https://terium.org/wordpress/cadoles/robots.txt',
            $this->robotsUrl($service, 'https://terium.org/wordpress/cadoles/', 'https://terium.org/wordpress/cadoles')
        );
    }

    public function testItFallsBackToTheOriginForARootSite(): void
    {
        $service = new LighthouseService(new NullLogger());

        $this->assertSame(
            'https://xolo.test/robots.txt',
            $this->robotsUrl($service, 'https://xolo.test/usage', 'https://xolo.test')
        );
    }

    public function testItKeepsThePortOfTheSite(): void
    {
        $service = new LighthouseService(new NullLogger());

        $this->assertSame(
            'https://192.168.10.225:3443/robots.txt',
            $this->robotsUrl($service, 'https://192.168.10.225:3443/usage', 'https://192.168.10.225:3443')
        );
    }

    private function robotsUrl(LighthouseService $service, string $url, string $siteRootUrl): ?string
    {
        $method = new \ReflectionMethod($service, 'robotsUrl');

        return $method->invoke($service, $url, $siteRootUrl);
    }
}
