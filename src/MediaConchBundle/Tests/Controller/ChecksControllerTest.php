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
            ['/Sponsors', 'Sponsors', []],
            ['/Sponsors/Oesterreichische_Mediathek', 'Österreichische Mediathek', ['Sponsors']],
            ['/Sponsors/Anonymous', 'Anonymous', ['Sponsors']],
            // Conformance messages of MediaInfo
            ['/Checks/Mxf', 'MXF conformance messages', ['Checks']],
            ['/Checks/Mxf_PrimerPack_WrongPosition', 'Mxf_PrimerPack_WrongPosition', ['Checks']],
            ['/Specs/SMPTE_ST_377-4', 'SMPTE ST 377-4 (MXF MCA)', ['Specifications']],
            ['/Specs/QC.EBU.IO/0020W', '0020W Wrapper Format Structure', ['Specifications', 'QC.EBU.IO']],
        ];
    }

    public function testConformanceMessage()
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/Checks/Mxf_MCAContent_NotExpected');
        $titles = $crawler->filter('h2.checks-title')->each(function ($node) {
            return $node->text();
        });

        $this->assertContains('Description of the issue', $titles);
        $this->assertContains('Explanation', $titles);
        $this->assertContains('Requirements of the specifications', $titles);
        $this->assertContains('Other specifications', $titles);
        $this->assertContains('QC.EBU.IO Test Item in the EBU QC report of MediaInfo', $titles);
        $this->assertContains('Related QC.EBU.IO Test Items', $titles);
        $this->assertContains('MCAContent is not in the controlled vocabulary', $crawler->filter('section.checks-item')->first()->text());
        $this->assertEquals(1, $crawler->filter('a[href="../Specs/SMPTE_ST_377-4"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="../Specs/QC.EBU.IO/0160W"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="../Severities/Warning"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="Mxf"]')->count());
    }

    public function testConformanceMessageRequirements()
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/Checks/DcpAm_ChunkList_WrongChunkCount');
        $titles = $crawler->filter('h2.checks-title')->each(function ($node) {
            return $node->text();
        });

        $this->assertContains('Requirements of the specifications', $titles);
        $this->assertContains('edition 2014, clause 6.4 ChunkList', $crawler->filter('.checks-group-title')->first()->text());
        $this->assertContains('exactly one Chunk', $crawler->filter('.checks-group .checks-line')->first()->text());
        $this->assertEquals(1, $crawler->filter('a[href="../Specs/SMPTE_ST_429-9"]')->count());

        // Without requirement, the generic explanation
        $crawler = $client->request('GET', '/Checks/General_Messages_MoreThanLimit');
        $titles = $crawler->filter('h2.checks-title')->each(function ($node) {
            return $node->text();
        });
        $this->assertNotContains('Requirements of the specifications', $titles);
        $this->assertContains('Explanation', $titles);

        $crawler = $client->request('GET', '/Specs/QC.EBU.IO');
        $this->assertContains('List of conformance messages without QC.EBU.IO item found', $crawler->filter('h2.checks-title')->last()->text());
    }

    public function testConformanceLists()
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/Checks');
        $this->assertEquals(1, $crawler->filter('a[href="Checks/Mxf"]')->count());

        $crawler = $client->request('GET', '/Checks/Mxf');
        $this->assertEquals(1, $crawler->filter('a[href="../Checks/Mxf_PrimerPack_WrongPosition"]')->count());
        $this->assertGreaterThan(0, $crawler->filter('.checks-severity-warning')->count());

        $crawler = $client->request('GET', '/Specs/QC.EBU.IO/0151W');
        $this->assertEquals(1, $crawler->filter('a[href="../../Checks/Mxf_PartitionPackKAGSize_NotConstant"]')->count());

        $crawler = $client->request('GET', '/Severities/Warning');
        $this->assertEquals(1, $crawler->filter('a[href="../Checks/Mxf"]')->count());
    }

    /**
     * @dataProvider notFoundProvider
     */
    public function testNotFound($url)
    {
        $client = static::createClient();
        $client->request('GET', $url);

        $this->assertEquals(404, $client->getResponse()->getStatusCode());
    }

    public function notFoundProvider()
    {
        return [
            ['/Checks/9999'],
            ['/Checks/Unknown'],
            ['/Checks/Mxf_Unknown_Missing'],
            ['/Specs/QC.EBU.IO/9999Z'],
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
