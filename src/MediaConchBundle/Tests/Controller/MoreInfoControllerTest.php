<?php

namespace MediaConchBundle\Tests\Controller;

use MediaConchBundle\Lib\Checks\Checks;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class MoreInfoControllerTest extends WebTestCase
{
    const REPORT = '{"media":{"track":[{"Format":"MXF","extra":{"ConformanceErrors":{"MXF":{"ADMSoundfieldGroupLabelSubDescriptor":'
        .'"RIFF Chunk with ADM metadata is not referenced by an ADMSoundfieldGroupLabelSubDescriptor (Stream ID 10)"}}}}]}}';

    // Form of current MediaInfo reports, with lists of objects and repeated messages
    const CURRENT_REPORT = '{"media":{"track":[{"Format":"MXF"},{"@type":"Audio","ID":"2001","Format":"PCM","extra":{"ConformanceErrors":[{'
        .'"audioProgramme":[{"@id":"APR_1001","loudnessMetadata":[{"loudnessRange":"loudnessRange element is present"}]},'
        .'{"@id":"APR_1002","loudnessMetadata":[{"loudnessRange":"loudnessRange element is present"}]}],'
        .'"MXF":[{"ADMChannelMapping":[{"ADMAudioTrackChannelFormatID":"ADMAudioTrackChannelFormatID of ATU_00000001 is not formatted"}]}]'
        .'}]}}]}}';

    protected function setUp()
    {
        // The analysis of the reports emits notices and warnings, ignored in production
        $this->iniSet('error_reporting', E_ALL & ~E_NOTICE & ~E_WARNING);
    }

    private static function compress($report)
    {
        return rtrim(strtr(base64_encode(gzdeflate($report)), '+/', '-_'), '=');
    }

    public function testPlainReport()
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/MoreInfo', ['mi' => self::REPORT]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals('MXF/ADMSoundfieldGroupLabelSubDescriptor', $crawler->filter('#moreinfo-items h2')->first()->text());
        $this->assertEquals('origin', $client->getResponse()->headers->get('Referrer-Policy'));
    }

    public function testCompressedReport()
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/MoreInfo', ['miz' => self::compress(self::REPORT)]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals('MXF/ADMSoundfieldGroupLabelSubDescriptor', $crawler->filter('#moreinfo-items h2')->first()->text());
    }

    public function testPostedReport()
    {
        $client = static::createClient();

        foreach (['mi' => self::REPORT, 'miz' => self::compress(self::REPORT)] as $name => $value) {
            $crawler = $client->request('POST', '/MoreInfo', [$name => $value]);

            $this->assertEquals(200, $client->getResponse()->getStatusCode());
            // Only the results, to be inserted in the page
            $this->assertEquals(0, $crawler->filter('#main-navbar')->count());
            $this->assertEquals('MXF/ADMSoundfieldGroupLabelSubDescriptor', $crawler->filter('h2')->first()->text());
        }
    }

    public function testReportInFragment()
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/MoreInfo');

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(0, $crawler->filter('#moreinfo-items h2')->count());
        $this->assertContains('window.location.hash', $client->getResponse()->getContent());
    }

    public function testInvalidCompressedReport()
    {
        $client = static::createClient();
        $client->request('GET', '/MoreInfo', ['miz' => 'not-deflate']);

        $this->assertEquals(400, $client->getResponse()->getStatusCode());
    }

    public function testCurrentReport()
    {
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => self::CURRENT_REPORT]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals([
            'audioProgramme/loudnessMetadata/loudnessRange',
            'MXF/ADMChannelMapping/ADMAudioTrackChannelFormatID',
        ], $crawler->filter('h2')->each(function ($node) {
            return $node->text();
        }));
        // Repeated messages are shown once
        $group = $crawler->filter('section.moreinfo-group')->first();
        $this->assertEquals(1, $group->filter('li.moreinfo-row')->count());
        $this->assertEquals('Error', $group->filter('.moreinfo-severity')->text());
        $this->assertEquals('loudnessRange element is present', $group->filter('.moreinfo-message')->text());
        // Locations are kept with the results, not shown for the moment
        $this->assertEquals(0, $crawler->filter('.moreinfo-location')->count());
        $groups = (new Checks())->analyzeMediaInfoReport(self::CURRENT_REPORT);
        $this->assertEquals([
            'Audio #1 (2001) audioProgramme #1 (APR_1001) loudnessMetadata #1',
            'Audio #1 (2001) audioProgramme #2 (APR_1002) loudnessMetadata #1',
        ], $groups[0]['rows'][0]['locations']);
        $this->assertEquals([ 'Audio #1 (2001) MXF #1 ADMChannelMapping #1' ], $groups[1]['rows'][0]['locations']);
    }

    public function testEmptyReport()
    {
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => '{"media":{"track":[{"Format":"MXF"}]}}']);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertContains('No conformance message', $crawler->filter('.moreinfo-status')->text());
    }

    public function testReportTextIsEscaped()
    {
        $report = '{"media":{"track":[{"Format":"MXF","extra":{"ConformanceErrors":'
            .'{"<b>MXF</b>":{"<i>Element</i>":"<img src=x onerror=alert(1)> \"quoted\""}}}}]}}';
        $client = static::createClient();
        $client->request('GET', '/MoreInfo', ['mi' => $report]);
        $content = $client->getResponse()->getContent();

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertNotContains('<img src=x', $content);
        $this->assertNotContains('<b>MXF</b>', $content);
        $this->assertContains('&lt;b&gt;MXF&lt;/b&gt;/&lt;i&gt;Element&lt;/i&gt;', $content);
        $this->assertContains('&lt;img src=x onerror=alert(1)&gt; &quot;quoted&quot;', $content);
    }
}
