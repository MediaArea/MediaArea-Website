<?php

namespace MediaConchBundle\Tests\Controller;

use MediaConchBundle\Lib\Checks\Checks;
use MediaConchBundle\Lib\Checks\Conformance;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

class ChecksControllerTest extends WebTestCase
{
    private $errorReporting;

    protected function setUp(): void
    {
        // The database of checks emits notices and warnings, ignored in production
        $this->errorReporting = error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
    }

    protected function tearDown(): void
    {
        error_reporting($this->errorReporting);

        parent::tearDown();
    }

    #[DataProvider('pageProvider')]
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

    public static function pageProvider()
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
            ['/ChecksSponsors/PREFORMA', 'PREFORMA project', ['Sponsors']],
            ['/ChecksSponsors/Anonymous', 'Anonymous', ['Sponsors']],
            // Conformance messages of MediaInfo
            ['/Checks/Mxf', 'MXF conformance messages', ['Checks']],
            // Heading of a message: its sentence, with "<" and ">" and with the arguments shown as "(name)"
            ['/Checks/Mxf_PrimerPack_WrongPosition', 'Header Metadata does not start with the Primer Pack', ['Checks']],
            ['/Checks/Mxf_bxmlRIFFChunk_NotPermitted', '<bxml> RIFF Chunk referenced by the Sound Track is not permitted', ['Checks']],
            ['/Checks/Usac_drcSetEffect_MissingInAllDRC', '(name) is not present in any DRC', ['Checks']],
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
        $this->assertStringContainsString('0013X Audio Sample Rate', $crawler->filter('body')->text());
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

        // The sentence of the message is the heading of the page, the identifier is only in the URL
        $this->assertEquals('MCAContent is not in the controlled vocabulary', $crawler->filter('h1.checks-heading')->text());
        $this->assertEquals('MCAContent is not in the controlled vocabulary - MediaConch', $crawler->filter('title')->text());
        $this->assertStringNotContainsString('Mxf_MCAContent_NotExpected', $crawler->filter('div.checks-page')->text());
        $this->assertNotContains('Description of the issue', $titles);
        $this->assertContains('Explanation', $titles);
        $this->assertContains('Requirements of the specifications', $titles);
        $this->assertContains('Other specifications', $titles);
        $this->assertContains('QC.EBU.IO Test Item in the EBU QC report of MediaInfo', $titles);
        $this->assertContains('Related QC.EBU.IO Test Items', $titles);
        $this->assertEquals(1, $crawler->filter('a[href="../Specs/SMPTE_ST_377-4"]')->count());
        // A short list of requirements has no tab
        $this->assertEquals(0, $crawler->filter('div.checks-tabs')->count());
        $this->assertEquals(1, $crawler->filter('a[href="../Specs/QC.EBU.IO/0160W"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="../Severities/Warning"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="Mxf"]')->count());
    }

    /**
     * Item of the place of a message without item of its own: only the places of its format, e.g. not the items of the DCP
     * and IMF files for an MXF message of the ARD ZDF profiles.
     */
    public function testConformanceMessagePlace()
    {
        $block = function ($crawler) {
            return $crawler->filter('section.checks-item')->reduce(function ($node) {
                return 'QC.EBU.IO Test Item in the EBU QC report of MediaInfo' === $node->filter('h2.checks-title')->text();
            });
        };
        $client = static::createClient();
        $crawler = $client->request('GET', '/Checks/Mxf_EssenceIndexTable_MissingInHeaderPartition');
        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(1, $block($crawler)->count());
        $this->assertEquals(1, $block($crawler)->filter('a[href="../Specs/QC.EBU.IO/0020W"]')->count());
        foreach ([ '0405W', '0404W', '0402W', '0036F', '0006F', '0072F' ] as $itemId) {
            $this->assertEquals(0, $block($crawler)->filter('a[href="../Specs/QC.EBU.IO/'.$itemId.'"]')->count(), $itemId);
        }
        $this->assertEquals(1, $block($crawler)->filter('a[href="../Specs/QC.EBU.IO"]')->count());
        $this->assertStringContainsString('0020W Wrapper Format Structure (the file), like most of the messages of this format.', $block($crawler)->text());

        // Related items: MediaInfo does not cite the item of a place when it reports the message in it
        $lines = function ($crawler, $title) {
            return $crawler->filter('section.checks-item')->reduce(function ($node) use ($title) {
                return $title === $node->filter('h2.checks-title')->text();
            })->filter('div.checks-line')->each(function ($node) {
                return trim($node->text());
            });
        };
        $related = $lines($crawler, 'Related QC.EBU.IO Test Items');
        $this->assertContains('0020W Wrapper Format Structure, item of a place, cited only when MediaInfo reports the message in another item', $related);
        $this->assertContains('0064W Index Table Location', $related);
        $this->assertStringContainsString('Apart from the items of a place, most of them compare a value with a value expected by the user.', $related[0]);
        // The item may be in the file but somewhere else
        $this->assertEquals([ 'Fix the tool which created the file so it writes this item where the specification requires or recommends it, then create the file again.' ], $lines($crawler, 'Possible solution/action'));

        $crawler = $client->request('GET', '/Checks/DcpCpl_EditRate_MismatchMainImage');
        $this->assertEquals(1, $block($crawler)->filter('a[href="../Specs/QC.EBU.IO/0405W"]')->count());
        $this->assertEquals(0, $block($crawler)->filter('a[href="../Specs/QC.EBU.IO/0020W"]')->count());

        // Only the item of a place as related item: no item compares a value with a value expected by the user
        $crawler = $client->request('GET', '/Checks/DcpCpl_Id_MismatchAssetMap');
        $related = $lines($crawler, 'Related QC.EBU.IO Test Items');
        $this->assertEquals('0405W CPL Validation, item of a place, cited only when MediaInfo reports the message in another item', end($related));
        $this->assertStringNotContainsString('expected by the user', $related[0]);
    }

    public function testRequirementTabs()
    {
        $client = static::createClient();
        // A long list of requirements from several specifications: a tab per specification
        $crawler = $client->request('GET', '/Checks/Adm_Attribute_Missing');
        $tabs = $crawler->filter('div.checks-tabs > label.checks-tab');
        $this->assertGreaterThan(3, $tabs->count());
        $this->assertStringContainsString('ITU-R BS.2076', $tabs->first()->text());
        $this->assertEquals($tabs->count(), $crawler->filter('div.checks-tabs > div.checks-pane')->count());
        $this->assertEquals(1, $crawler->filter('div.checks-tabs > input[checked]')->count());
        $this->assertStringContainsString('EBU Tech 3393', $tabs->eq(3)->text());
        $pane = $crawler->filter('div.checks-tabs > div.checks-pane')->eq(3);
        $this->assertStringContainsString('Table 22 audioObject attribute requirements', $pane->text());
        $this->assertStringNotContainsString('BS.2168', $pane->text());
        // The specification is written once in its tab, and the elements of the former checks are with its requirements
        $this->assertEquals(1, $pane->filter('a[href="../Specs/EBU_Tech_3393"]')->count());
        $first = $crawler->filter('div.checks-tabs > div.checks-pane')->first();
        $this->assertEquals(1, $first->filter('a[href="../Specs/ITU-R_BS.2076"]')->count());
        $this->assertStringContainsString('Elements the message is about', $first->text());
        $this->assertStringNotContainsString('Elements of the specifications', $crawler->filter('body')->text());
        // A tab has the identifier of its specification, for a link to it (e.g. Checks/Adm_Attribute_Missing#EBU_Tech_3393)
        $this->assertEquals('ITU-R_BS.2076', $crawler->filter('div.checks-tabs > span.checks-tab-anchor')->first()->attr('id'));
        $this->assertStringContainsString('EBU Tech 3393', $crawler->filter('div.checks-tabs > label[for="checks-tab-EBU_Tech_3393"]')->text());
    }

    public function testTabAnchors()
    {
        // The name of a tab in the address is its name with underscores for its spaces and slashes, unique in the page:
        // not the name for a tab of the same name in another block; it is the identifier of the target of the links to the
        // tab, before the radio button and its label
        static::bootKernel();
        $html = static::getContainer()->get('twig')->render('@MediaConch/Default/checksItems.html.twig', ['items' => [
            ['List of A', [], ['ISO/IEC' => [[null, ['a']]], 'EBU Tech 3393' => [[null, ['b']]]]],
            ['List of B', [], ['ISO/IEC' => [[null, ['c']]]]],
        ]]);
        $crawler = new Crawler($html);
        $anchors = ['ISO_IEC', 'EBU_Tech_3393', 'checks-tabs-2-1'];
        $this->assertEquals($anchors, $crawler->filter('span.checks-tab-anchor')->each(function ($node) {
            return $node->attr('id');
        }));
        $inputs = array_map(function ($anchor) {
            return 'checks-tab-'.$anchor;
        }, $anchors);
        $this->assertEquals($inputs, $crawler->filter('span.checks-tab-anchor + input.checks-tab-input')->each(function ($node) {
            return $node->attr('id');
        }));
        $this->assertEquals($inputs, $crawler->filter('input.checks-tab-input + label.checks-tab')->each(function ($node) {
            return $node->attr('for');
        }));
    }

    public function testSpecsTabs()
    {
        $client = static::createClient();
        // The specifications in a tab per family, in alphabetical order with the numbers by their value
        $crawler = $client->request('GET', '/Specs');
        $tabs = $crawler->filter('div.checks-tabs > label.checks-tab');
        $names = $tabs->each(function ($node) {
            return preg_replace('/\s+\d+$/', '', trim($node->text()));
        });
        $this->assertEquals(['ARD/ZDF', 'Dolby', 'EBU', 'ETSI', 'IETF', 'ISO/IEC', 'ITU', 'SMPTE', 'Other'], $names);
        // A tab has its name in the address, with underscores for the slashes, for a link to it (e.g. Specs#EBU), and the
        // script of the page shows the tab named in the address
        $anchors = $crawler->filter('div.checks-tabs > span.checks-tab-anchor')->each(function ($node) {
            return $node->attr('id');
        });
        $this->assertEquals(['ARD_ZDF', 'Dolby', 'EBU', 'ETSI', 'IETF', 'ISO_IEC', 'ITU', 'SMPTE', 'Other'], $anchors);
        $ids = $crawler->filter('div.checks-tabs > input.checks-tab-input')->each(function ($node) {
            return $node->attr('id');
        });
        $this->assertEquals(array_map(function ($anchor) {
            return 'checks-tab-'.$anchor;
        }, $anchors), $ids);
        $this->assertEquals($ids, $tabs->each(function ($node) {
            return $node->attr('for');
        }));
        $this->assertEquals(1, $crawler->filter('script')->reduce(function ($node) {
            return false !== strpos($node->text(), 'checks-tab-input');
        })->count());
        $panes = $crawler->filter('div.checks-tabs > div.checks-pane');
        $this->assertEquals($tabs->count(), $panes->count());
        $this->assertEquals(1, $crawler->filter('div.checks-tabs > input[checked]')->count());
        // The count of a tab is its number of specifications
        $panes->each(function ($pane, $i) use ($tabs) {
            $this->assertEquals($pane->filter('a[href^="Specs/"]')->count(), (int) $tabs->eq($i)->filter('span.checks-tab-count')->text());
        });
        $pane = function ($name) use ($names, $panes) {
            return $panes->eq(array_search($name, $names, true));
        };
        $iso = $pane('ISO/IEC')->text();
        $this->assertLessThan(strpos($iso, 'ISO IEC 14496-12'), strpos($iso, 'ISO IEC 14496-3'));
        $smpte = $pane('SMPTE')->text();
        $this->assertLessThan(strpos($smpte, 'SMPTE ST 326'), strpos($smpte, 'SMPTE ST 12-1'));
        $this->assertLessThan(strpos($smpte, 'SMPTE ST 2001-1'), strpos($smpte, 'SMPTE ST 326'));
        $this->assertEquals(1, $pane('Dolby')->filter('a[href="Specs/Dolby_Vision_Metadata_Levels"]')->count());
        $this->assertEquals(1, $pane('ARD/ZDF')->filter('a[href="Specs/ARD_ZDF_HDF01a"]')->count());
        $this->assertEquals(1, $pane('Other')->filter('a[href="Specs/Apple_QuickTime_File_Format"]')->count());
        $this->assertEquals(0, $pane('Other')->filter('a[href^="Specs/Dolby_"], a[href^="Specs/ARD_ZDF_"], a[href^="Specs/SMPTE_"]')->count());
        // Each specification is named after its identifier, by its short name else by its full name, never by a
        // description; the identifier of Dolby Atmos Master ADM Profile is its name
        $lines = $panes->filter('div.checks-line')->each(function ($line) {
            return trim($line->text());
        });
        $this->assertEquals(['Dolby Atmos Master ADM Profile'], array_values(array_filter($lines, function ($line) {
            return strpos($line, ': ') === false;
        })));
        $this->assertContains('SMPTE ST 377-4: MXF MCA', $lines);
        $this->assertContains('ARD ZDF HDF01a: ARD/ZDF MXF Profile with XDCAM HD422, 1080i/25 and 8 mono AES3 audio tracks', $lines);
        $this->assertContains('QC.EBU.IO: EBU Quality Control test definitions', $lines);
    }

    public function testConformanceMessageRequirements()
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/Checks/DcpAm_ChunkList_WrongChunkCount');
        $titles = $crawler->filter('h2.checks-title')->each(function ($node) {
            return $node->text();
        });

        $this->assertContains('Requirements of the specifications', $titles);
        $this->assertStringContainsString('edition 2014, clause 6.4 ChunkList', $crawler->filter('.checks-group-title')->first()->text());
        $this->assertStringContainsString('exactly one Chunk', $crawler->filter('.checks-group .checks-line')->first()->text());
        $this->assertEquals(1, $crawler->filter('a[href="../Specs/SMPTE_ST_429-9"]')->count());

        // Without requirement, the generic explanation
        $crawler = $client->request('GET', '/Checks/General_Messages_MoreThanLimit');
        $titles = $crawler->filter('h2.checks-title')->each(function ($node) {
            return $node->text();
        });
        $this->assertNotContains('Requirements of the specifications', $titles);
        $this->assertContains('Explanation', $titles);

        $crawler = $client->request('GET', '/Specs/QC.EBU.IO');
        $this->assertStringContainsString('List of conformance messages having no item of their own and no related item', $crawler->filter('h2.checks-title')->last()->text());
        // The items of the places are explained and listed
        $this->assertStringContainsString('The messages of the other and menu streams', $crawler->filter('body')->text());
        $this->assertEquals(1, $crawler->filter('a[href="QC.EBU.IO/0072F"]')->count());
    }

    /**
     * Page of a QC.EBU.IO item: how MediaInfo uses it, the messages reported in it apart from the related ones.
     */
    public function testQcEbuIoItemPage()
    {
        $titles = function ($crawler) {
            return $crawler->filter('h2.checks-title')->each(function ($node) {
                return $node->text();
            });
        };
        $client = static::createClient();
        // Messages only citing the item in their "RelatedItems" detail
        $crawler = $client->request('GET', '/Specs/QC.EBU.IO/0151W');
        $this->assertNotContains('List of conformance messages MediaInfo reports in this item', $titles($crawler));
        $this->assertContains('List of conformance messages related to this item', $titles($crawler));
        $this->assertEquals(1, $crawler->filter('a[href="../../Checks/Mxf_KAGSize_Wrong"]')->count());

        // ADM item: a check or a report of the value read, for an audio stream with ADM metadata
        $crawler = $client->request('GET', '/Specs/QC.EBU.IO/0198F');
        $this->assertContains('Use of this item by MediaInfo', $titles($crawler));
        $this->assertContains('List of conformance messages MediaInfo reports in this item', $titles($crawler));
        $this->assertStringContainsString('audio stream with ADM metadata', $crawler->filter('body')->text());
        $this->assertEquals(1, $crawler->filter('a[href="../../Checks/Adm_version_NotPermitted"]')->count());

        // Item of a place: its messages are the ones without item of their own, listed with the list of the items
        $crawler = $client->request('GET', '/Specs/QC.EBU.IO/0020W');
        $this->assertContains('Use of this item by MediaInfo', $titles($crawler));
        $this->assertGreaterThan(0, $crawler->filter('section.checks-item a[href="../../Specs/QC.EBU.IO"]')->count());
        // The item of the place of a file also has the messages of its other and menu streams, not the item of a stream
        $crawler = $client->request('GET', '/Specs/QC.EBU.IO/0405W');
        $this->assertStringContainsString('with the messages of their other and menu streams', $crawler->filter('body')->text());
        $crawler = $client->request('GET', '/Specs/QC.EBU.IO/0036F');
        $this->assertStringContainsString('MediaInfo reports in this item the messages of the video streams', $crawler->filter('body')->text());
        $this->assertStringNotContainsString('with the messages of their other and menu streams', $crawler->filter('body')->text());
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

    #[DataProvider('notFoundProvider')]
    public function testNotFound($url)
    {
        $client = static::createClient();
        $client->request('GET', $url);

        $this->assertEquals(404, $client->getResponse()->getStatusCode());
    }

    public static function notFoundProvider()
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
        $this->assertStringContainsString('Fix the encoder in order to correctly fill auLen', $crawler->filter('body')->text());
    }
}
