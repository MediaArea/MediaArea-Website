<?php

namespace MediaConchBundle\Tests\Lib;

use MediaConchBundle\Lib\Checks\Conformance;
use MediaConchBundle\Lib\Checks\Specs;
use PHPUnit\Framework\TestCase;

class ConformanceTest extends TestCase
{
    protected function setUp()
    {
        // The database of checks emits notices and warnings, ignored in production
        $this->iniSet('error_reporting', E_ALL & ~E_NOTICE & ~E_WARNING);
    }

    public function testCatalog()
    {
        $identifiers = (new Conformance())->identifiers();

        $this->assertGreaterThan(1000, count($identifiers));
        $this->assertEquals([
            'severity' => 'Error',
            'field' => 'MXF PrimerPack',
            'text' => 'Header Metadata does not start with the Primer Pack',
            'section' => 'MXF (headers and ADM profile crosscheck)',
        ], (new Conformance())->get('Mxf_PrimerPack_WrongPosition'));
        $this->assertNull((new Conformance())->get('Mxf_Unknown_Missing'));
        $this->assertNull((new Conformance())->get(null));
        $this->assertArrayHasKey('Mxf', (new Conformance())->formats());
        $this->assertEquals('MXF', (new Conformance())->formatName('Mxf'));
    }

    /**
     * Each message has a format with a name, a severity, and only known specifications and QC.EBU.IO items.
     */
    public function testRules()
    {
        $specs = (new Specs())->getSpecs();
        $formats = (new Conformance())->formats();
        foreach ((new Conformance())->identifiers() as $identifier) {
            $message = (new Conformance())->get($identifier);
            $format = (new Conformance())->formatOf($identifier);

            $this->assertArrayHasKey($format, $formats);
            $this->assertContains($message['severity'], [ 'Error', 'Warning', 'Info' ]);
            foreach ((new Conformance())->specs($identifier) as $specId) {
                $this->assertArrayHasKey($specId, $specs, $identifier.': unknown specification');
            }
            foreach ((new Conformance())->ebu($identifier) as $itemId) {
                $this->assertNotNull((new Conformance())->ebuItem($itemId), $identifier.': unknown QC.EBU.IO item');
            }
        }

        $this->assertEquals([ 'SMPTE_ST_377-1', 'SMPTE_ST_377-4', 'SMPTE_ST_377-41' ], (new Conformance())->specs('Mxf_MCAContent_NotExpected'));
        $this->assertEquals([ '0020W', '0063W', '0151W' ], (new Conformance())->ebu('Mxf_PartitionPackKAGSize_NotConstant'));
        // ADM: the count items are about the elements of the whole document, not about the references inside an element
        $counts = [ '0181F', '0182F', '0183F', '0184F', '0185F', '0186F', '0187F', '0229F' ];
        $this->assertEquals($counts, (new Conformance())->ebu('Adm_ElementCount_MoreThanMaximum'));
        $this->assertEquals($counts, (new Conformance())->ebu('Adm_ElementCount_LessThanMinimum'));
        $this->assertEquals([], (new Conformance())->ebu('Adm_audioTrackUIDRefCount_NotPermitted'));
        $this->assertEquals([], (new Conformance())->ebu('Adm_ElementCount_MoreThan8'));
        // ADM: signaling of the profiles only
        $this->assertEquals([ '0180F' ], (new Conformance())->ebu('Adm_profile_NotPermitted'));
        $this->assertEquals([], (new Conformance())->ebu('Adm_typeLabel_NotPermittedInProfileTypes'));
        // SMPTE ST 337 data bursts are not the AES3 interface
        $this->assertEquals([ '0006F' ], (new Conformance())->ebu('SmpteSt0337_Pf_Wrong'));
    }

    /**
     * Item MediaInfo reports a message in: the one of the message, fixed or from the value of an argument, else the one of its place.
     */
    public function testEbuReport()
    {
        $conformance = new Conformance();
        $this->assertEquals('0198F', $conformance->ebuReport('Adm_version_NotPermitted'));
        $this->assertNull($conformance->ebuReport('Adm_ElementCount_MoreThanMaximum'));
        $this->assertEquals('0185F', $conformance->ebuReport('Adm_ElementCount_MoreThanMaximum', [ 'name' => 'audioChannelFormat' ]));
        $this->assertNull($conformance->ebuReport('Adm_ElementCount_MoreThanMaximum', [ 'name' => 'audioContentLabel' ]));
        $this->assertNull($conformance->ebuReport('Adm_typeLabel_NotPermittedInProfileTypes'));

        $this->assertEquals('0020W', $conformance->ebuPlace('General', 'MXF'));
        $this->assertEquals('0405W', $conformance->ebuPlace('General', 'IMF OPL'));
        $this->assertEquals('0006F', $conformance->ebuPlace('Audio', 'PCM'));
        $this->assertEquals('0020W', $conformance->ebuPlace('Other', 'SMPTE TC'));
        $this->assertNull($conformance->ebuPlace(null));

        $this->assertEquals([ 'name' => 'audioObject' ], $conformance->arguments('Adm_ElementCount_MoreThanMaximum', 'audioObject element count is not permitted (actual 127, expected <=123)'));
        $this->assertEquals(
            [ 'name' => 'audioObject' ],
            $conformance->arguments('Adm_ElementCount_MoreThanMaximum', 'Some Profile: audioObject element count is not permitted (actual 127)')
        );
        $this->assertEquals('NotConstant', (new Conformance())->problem('Mxf_PartitionPackKAGSize_NotConstant'));
        $this->assertEquals('Missing', (new Conformance())->problem('Mxf_PartitionPack_MissingInFooterPartition'));
    }

    public function testRequirements()
    {
        $data = require __DIR__.'/../../Resources/data/ConformanceRequirements.php';
        $specs = (new Specs())->getSpecs();
        foreach ($data['requirements'] as $identifier => $requirements) {
            $this->assertNotNull((new Conformance())->get($identifier), $identifier.': unknown message');
            $this->assertNotEmpty($requirements, $identifier);
            foreach ($requirements as $requirement) {
                $this->assertArrayHasKey($requirement[0], $specs, $identifier.': unknown specification');
                $this->assertNotEmpty($requirement[3], $identifier);
            }
        }
        foreach (array_keys($data['editions']) as $specId) {
            $this->assertArrayHasKey($specId, $specs);
        }

        $requirements = (new Conformance())->requirements('DcpAm_ChunkList_WrongChunkCount');
        $this->assertEquals([ 'SMPTE_ST_429-9', '6.4', 'ChunkList' ], array_slice($requirements[0], 0, 3));
        $this->assertContains('SMPTE_ST_429-9', (new Conformance())->specs('DcpAm_ChunkList_WrongChunkCount'));
        $this->assertEquals([], (new Conformance())->requirements('General_Messages_MoreThanLimit'));
    }

    public function testSponsors()
    {
        $conformance = new Conformance();
        $this->assertEquals([ 'Dolby' ], $conformance->sponsors('Adm_AdvSSEmissionProfile_Missing'));
        $this->assertEquals([ 'EBU' ], $conformance->sponsors('Adm_audioObject_NotPermittedBothReferences'));
        $this->assertEquals([ 'Oesterreichische_Mediathek' ], $conformance->sponsors('General_Synchronization_Lost'));
        $this->assertEquals([ 'Oesterreichische_Mediathek' ], $conformance->sponsors('General_Bitstream_Malformed'));
        $this->assertEquals([ 'Anonymous' ], $conformance->sponsors('DcpAm_VolumeCount_Wrong'));
        $this->assertEquals('Österreichische Mediathek', $conformance->sponsorName('Oesterreichische_Mediathek'));
        $this->assertNull($conformance->listSponsorInfo('Unknown'));
        // Every message is on the page of a sponsor
        $count = 0;
        foreach ([ 'Dolby', 'EBU', 'Oesterreichische_Mediathek', 'Anonymous' ] as $sponsorId) {
            foreach ($conformance->listSponsorInfo($sponsorId)[2][1] as $group) {
                $count += count($group[1]);
            }
        }
        $this->assertGreaterThanOrEqual(1334, $count);
    }

    public function testHtml()
    {
        $this->assertEquals('<code>(name)</code> is &lt;= <code>(max)</code>', (new Conformance())->html('{name} is <= {max:04X}'));
        $this->assertEquals('count: <code>(count)</code> <code>(count_percent)</code>%', (new Conformance())->html('count: {count}[? {count_percent}%]'));
    }

    /**
     * A text made from the template of a message is found again, with or without the context added by MediaInfo.
     */
    public function testMatch()
    {
        $found = 0;
        foreach ((new Conformance())->identifiers() as $identifier) {
            $message = (new Conformance())->get($identifier);
            $sentence = explode('|', $message['text'])[0];
            $text = preg_replace('/\{(\w+)(?::[^}]*)?\}/', 'X1', str_replace([ '[?', ']' ], '', $sentence)).' (actual 1, expected 2)';
            $path = explode(' ', preg_replace('/\{\w+\}/', 'X1', $message['field']));
            $formats = [ (new Conformance())->formatName((new Conformance())->formatOf($identifier)) ];
            $match = (new Conformance())->match($text, $path, $formats);
            if ($match && explode('|', (new Conformance())->get($match)['text'])[0] === $sentence) {
                ++$found;
                $this->assertEquals($match, (new Conformance())->match('Some Profile: '.$text.' (additional constraint from Some Specification) (ID 2)', $path, $formats), $identifier);
            }
        }
        // Some messages have a sentence too close to another one, or only arguments
        $this->assertGreaterThan(0.97 * count((new Conformance())->identifiers()), $found);

        $this->assertEquals('Adm_cartesian_Missing', (new Conformance())->match('cartesian element is not present', [ 'cartesian' ], [ 'ADM', 'PCM' ]));
        $this->assertNull((new Conformance())->match('Something unknown is missing here', [ 'Unknown' ], [ 'PCM' ]));
    }
}
