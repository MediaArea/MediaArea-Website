<?php

namespace MediaConchBundle\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ChecksControllerTest extends WebTestCase
{
    protected function setUp()
    {
        // The database of checks emits notices and warnings, ignored in production
        $this->iniSet('error_reporting', E_ALL & ~E_NOTICE & ~E_WARNING);
    }

    /**
     * @dataProvider pageProvider
     */
    public function testPage($url, $heading, $breadcrumb)
    {
        $client = static::createClient();
        $crawler = $client->request('GET', $url);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals($heading, $crawler->filter('h1.checks-heading')->text());
        $this->assertEquals($breadcrumb, $crawler->filter('ol.checks-breadcrumb li')->each(function ($node) {
            return trim($node->text());
        }));
        $this->assertGreaterThan(0, $crawler->filter('section.checks-item')->count());
    }

    public function pageProvider()
    {
        return [
            ['/Checks', 'Checks', []],
            ['/Checks/65', 'Check #65', ['Checks']],
            ['/Specs', 'Specifications', []],
            ['/Specs/ITU-R_BS.2076', 'ITU-R BS.2076 (ADM)', ['Specifications']],
            ['/Specs/ITU-R_BS.2076/audioContent/dialogue', 'dialogue', ['Specifications', 'ITU-R BS.2076', 'audioContent']],
            ['/Groups', 'Groups', []],
            ['/Groups/Crosscheck', 'Crosscheck', ['Groups']],
            ['/Severities', 'Severities', []],
            ['/Severities/Info', 'Info', ['Severities']],
        ];
    }

    public function testChecksListHasNoEmptyCheck()
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/Checks');

        $this->assertEquals(0, $crawler->filter('a[href="Checks/0"]')->count());
        $this->assertEquals('1', $crawler->filter('.checks-id')->first()->text());
    }
}
