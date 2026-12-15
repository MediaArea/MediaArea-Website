<?php

namespace MediaConchBundle\Tests\Controller;

use MediaConchBundle\Lib\Checks\Checks;
use MediaConchBundle\Lib\Checks\Conformance;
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
            ['/Specs', 'Specifications', []],
            ['/Specs/ITU-R_BS.2076', 'ITU-R BS.2076 (ADM)', ['Specifications']],
            ['/Specs/ITU-R_BS.2076/audioContent/dialogue', 'dialogue', ['Specifications', 'ITU-R BS.2076', 'audioContent']],
            ['/Groups', 'Groups', []],
            ['/Groups/Crosscheck', 'Crosscheck', ['Groups']],
            ['/Severities', 'Severities', []],
            ['/Severities/Info', 'Info', ['Severities']],
            ['/ChecksSponsors', 'Sponsors', []],
            ['/ChecksSponsors/Oesterreichische_Mediathek', 'Österreichische Mediathek', ['Sponsors']],
            ['/ChecksSponsors/Anonymous', 'Anonymous', ['Sponsors']],
            // Conformance messages of MediaInfo
            ['/Checks/Mxf', 'MXF conformance messages', ['Checks']],
            ['/Checks/Mxf_PrimerPack_WrongPosition', 'Mxf_PrimerPack_WrongPosition', ['Checks']],
            ['/Specs/SMPTE_ST_377-4', 'SMPTE ST 377-4 (MXF MCA)', ['Specifications']],
            ['/Specs/QC.EBU.IO/0020W', '0020W Wrapper Format Structure', ['Specifications', 'QC.EBU.IO']],
        ];
    }

    /**
     * The pages of the QC.EBU.IO items are named by the identifier of the item, the 2 pages formerly named by the name of the item are redirected.
     */
    public function testQcEbuIoItemFormerName()
    {
        $client = static::createClient();
        $client->request('GET', '/Specs/QC.EBU.IO/Audio_Sample_Rate');
        $this->assertEquals(301, $client->getResponse()->getStatusCode());
        $this->assertStringEndsWith('/Specs/QC.EBU.IO/0013X', $client->getResponse()->headers->get('Location'));

        $crawler = $client->request('GET', '/Specs/QC.EBU.IO/0013X');
        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertContains('0013X Audio Sample Rate', $crawler->filter('body')->text());
        $this->assertGreaterThan(0, $crawler->filter('a[href^="../../Checks/"]')->count());

        $crawler = $client->request('GET', '/Specs/QC.EBU.IO');
        $this->assertEquals(1, $crawler->filter('a[href="QC.EBU.IO/0013X"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="QC.EBU.IO/0006F"]')->count());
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
        // A short list of requirements has no tab
        $this->assertEquals(0, $crawler->filter('div.checks-tabs')->count());
        $this->assertEquals(1, $crawler->filter('a[href="../Specs/QC.EBU.IO/0160W"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="../Severities/Warning"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="Mxf"]')->count());
    }

    public function testRequirementTabs()
    {
        $client = static::createClient();
        // A long list of requirements from several specifications: a tab per specification
        $crawler = $client->request('GET', '/Checks/Adm_Attribute_Missing');
        $tabs = $crawler->filter('div.checks-tabs > label.checks-tab');
        $this->assertGreaterThan(3, $tabs->count());
        $this->assertContains('ITU-R BS.2076', $tabs->first()->text());
        $this->assertEquals($tabs->count(), $crawler->filter('div.checks-tabs > div.checks-pane')->count());
        $this->assertEquals(1, $crawler->filter('div.checks-tabs > input[checked]')->count());
        $this->assertContains('EBU Tech 3393', $tabs->eq(3)->text());
        $pane = $crawler->filter('div.checks-tabs > div.checks-pane')->eq(3);
        $this->assertContains('Table 22 audioObject attribute requirements', $pane->text());
        $this->assertNotContains('BS.2168', $pane->text());
        // The specification is written once in its tab, and the elements of the former checks are with its requirements
        $this->assertEquals(1, $pane->filter('a[href="../Specs/EBU_Tech_3393"]')->count());
        $first = $crawler->filter('div.checks-tabs > div.checks-pane')->first();
        $this->assertEquals(1, $first->filter('a[href="../Specs/ITU-R_BS.2076"]')->count());
        $this->assertContains('Elements the message is about', $first->text());
        $this->assertNotContains('Elements of the specifications', $crawler->filter('body')->text());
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

    /**
     * The checks of the former database have no page of their own: their address is redirected to the message of the catalog
     * checking the same thing, and they are listed as this message.
     */
    public function testFormerChecks()
    {
        $client = static::createClient();
        $client->request('GET', '/Checks/65');
        $this->assertEquals(301, $client->getResponse()->getStatusCode());
        $this->assertStringEndsWith('/Checks/Adm_Element_Missing', $client->getResponse()->headers->get('Location'));

        // All the former checks have a message of the catalog
        $conformance = new Conformance();
        $rules = require __DIR__.'/../../Resources/data/ConformanceRules.php';
        new Checks();
        foreach ($GLOBALS['dbChecks'] as $checkId => $check) {
            if ($check) {
                $this->assertArrayHasKey($checkId, $rules['legacy']);
                $this->assertCount(count($rules['legacy'][$checkId]), $conformance->legacyIdentifiers($checkId), 'Check '.$checkId);
            }
        }

        $crawler = $client->request('GET', '/Checks');
        $this->assertEquals(0, $crawler->filter('a[href^="Checks/6"]')->count());

        // One list of messages on the page of an element of a specification, and the elements on the page of the message
        $crawler = $client->request('GET', '/Specs/ITU-R_BS.2076/audioContent/dialogue');
        $titles = $crawler->filter('h2.checks-title')->each(function ($node) {
            return $node->text();
        });
        $this->assertContains('List of conformance messages involving this field', $titles);
        $this->assertNotContains('List of checks involving this field', $titles);
        $this->assertGreaterThan(0, $crawler->filter('a[href^="../../../Checks/Adm_"]')->count());

        $crawler = $client->request('GET', '/Checks/Usac_auLen_NotPermitted0');
        $this->assertEquals(1, $crawler->filter('a[href="../Specs/ISO_IEC_23003-3/AudioPreRoll/auLen"]')->count());
        // The action of the former check is kept
        $this->assertContains('Fix the encoder in order to correctly fill auLen', $crawler->filter('body')->text());
    }
}
