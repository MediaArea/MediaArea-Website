<?php

namespace DVRescueBundle\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class DefaultControllerTest extends WebTestCase
{
    public function testIndex()
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/DVRescue');

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals('DVRescue', $crawler->filter('h1')->text());
        $this->assertEquals('DVRescue', trim($crawler->filter('#main-navbar ul.nav li.active a')->text()));
    }

    /**
     * A system without a download page of its own gets the link to the downloads.
     */
    public function testIndexWithoutDownloadPageOfTheSystem()
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/DVRescue', [], [], [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (X11; U; Linux x86_64; en-US) Gecko/20101209 Red Hat/3.6-2.el5 Firefox/3.6.13',
        ]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals('/DVRescue/Download', $crawler->filter('a.btn-dl')->attr('href'));
    }

    public function testLicense()
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/DVRescue/License');

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
    }

    public function testMan()
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/DVRescue/man');

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
    }
}
