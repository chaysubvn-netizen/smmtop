<?php

namespace Tests\Unit;

use App\Support\DomainResolver;
use Tests\TestCase;

class DomainResolverTest extends TestCase
{
    public function test_it_normalizes_domains_urls_ports_and_www(): void
    {
        $this->assertSame('example.com', DomainResolver::normalize('https://WWW.Example.com:8443/path'));
        $this->assertSame('127.0.0.1', DomainResolver::normalize('127.0.0.1:8000'));
    }

    public function test_it_maps_main_site_aliases_to_the_canonical_domain(): void
    {
        config()->set('domains.main_site', 'primary.test');
        config()->set('domains.main_site_aliases', 'second.test, www.third.test');

        $this->assertTrue(DomainResolver::isMainDomain('SECOND.TEST'));
        $this->assertTrue(DomainResolver::isMainDomain('https://www.third.test/path'));
        $this->assertSame('primary.test', DomainResolver::siteDomain('second.test:8080'));
        $this->assertSame('child.test', DomainResolver::siteDomain('child.test'));
    }
}
