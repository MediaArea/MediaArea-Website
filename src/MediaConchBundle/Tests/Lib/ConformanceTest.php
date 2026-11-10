<?php

namespace MediaConchBundle\Tests\Lib;

use MediaConchBundle\Lib\Checks\Checks;
use MediaConchBundle\Lib\Checks\Conformance;
use MediaConchBundle\Lib\Checks\ConformanceEbu;
use MediaConchBundle\Lib\Checks\ConformanceMatcher;
use MediaConchBundle\Lib\Checks\ConformancePlace;
use MediaConchBundle\Lib\Checks\Specs;
use PHPUnit\Framework\TestCase;

class ConformanceTest extends TestCase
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
            foreach ((new ConformanceEbu())->items($identifier) as $itemId) {
                $this->assertNotNull((new ConformanceEbu())->item($itemId), $identifier.': unknown QC.EBU.IO item');
            }
        }

        $this->assertEquals([ 'SMPTE_ST_377-1', 'SMPTE_ST_377-4', 'SMPTE_ST_377-41' ], (new Conformance())->specs('Mxf_MCAContent_NotExpected'));
        $this->assertEquals([ '0020W', '0151W' ], (new ConformanceEbu())->items('Mxf_PartitionPackKAGSize_NotConstant'));
        // ADM: the count items are about the elements of the whole document, not about the references inside an element
        $counts = [ '0181F', '0182F', '0183F', '0184F', '0185F', '0186F', '0187F', '0229F' ];
        $this->assertEquals($counts, (new ConformanceEbu())->items('Adm_ElementCount_MoreThanMaximum'));
        $this->assertEquals($counts, (new ConformanceEbu())->items('Adm_ElementCount_LessThanMinimum'));
        $this->assertEquals([], (new ConformanceEbu())->items('Adm_audioTrackUIDRefCount_NotPermitted'));
        $this->assertEquals([], (new ConformanceEbu())->items('Adm_ElementCount_MoreThan8'));
        // ADM: signaling of the profiles only
        $this->assertEquals([ '0180F' ], (new ConformanceEbu())->items('Adm_profile_NotPermitted'));
        $this->assertEquals([], (new ConformanceEbu())->items('Adm_typeLabel_NotPermittedInProfileTypes'));
        // SMPTE ST 337 data bursts are not the AES3 interface
        $this->assertEquals([ '0006F' ], (new ConformanceEbu())->items('SmpteSt0337_Pf_Wrong'));
    }

    /**
     * Item MediaInfo reports a message in: the one of the message, fixed or from the value of an argument, else the one of its place.
     */
    public function testEbuReport()
    {
        $conformance = new ConformanceEbu();
        $this->assertEquals('0198F', $conformance->report('Adm_version_NotPermitted'));
        // ADM items only for an audio stream with ADM metadata, else the item of the place
        $this->assertNull($conformance->report('Adm_version_NotPermitted', [], false));
        $this->assertNull($conformance->report('Adm_ElementCount_MoreThanMaximum'));
        $this->assertEquals('0185F', $conformance->report('Adm_ElementCount_MoreThanMaximum', [ 'name' => 'audioChannelFormat' ]));
        $this->assertNull($conformance->report('Adm_ElementCount_MoreThanMaximum', [ 'name' => 'audioContentLabel' ]));
        $this->assertNull($conformance->report('Adm_typeLabel_NotPermittedInProfileTypes'));

        $this->assertEquals('0020W', $conformance->place('General', 'MXF'));
        $this->assertEquals('0405W', $conformance->place('General', 'IMF OPL'));
        $this->assertEquals('0006F', $conformance->place('Audio', 'PCM'));
        $this->assertEquals('0405W', $conformance->place('Other', 'IMF CPL'));
        $this->assertNull($conformance->place(null));
        // Items of the places are used, the 0072F item is the one of the text streams only
        $this->assertContains('0072F', $conformance->itemsUsed());
        $this->assertContains('0020W', $conformance->itemsUsed());

        // Stream of the messages of a track: the other and menu streams have the format of the file
        class_exists(Checks::class);
        $general = json_decode('{"@type":"General","Format":"IMF CPL"}');
        $this->assertEquals([ 'kind' => 'Other', 'format' => 'IMF CPL', 'adm' => false ], \MediaConchBundle\Lib\Checks\conformance_track(json_decode('{"@type":"Other","Format":"SMPTE TC"}'), $general));
        $this->assertEquals([ 'kind' => 'Audio', 'format' => 'PCM', 'adm' => true ], \MediaConchBundle\Lib\Checks\conformance_track(json_decode('{"@type":"Audio","Format":"PCM","extra":{"Metadata_Format":"S-ADM, Version 1 / ADM, Version 3"}}'), $general));
        $this->assertEquals([ 'kind' => 'Audio', 'format' => 'PCM', 'adm' => false ], \MediaConchBundle\Lib\Checks\conformance_track(json_decode('{"@type":"Audio","Format":"PCM","extra":{"Metadata_Format":"S-ADM, Version 1"}}'), $general));
        $conformance = new ConformanceMatcher();

        $this->assertEquals([ 'name' => 'audioObject' ], $conformance->arguments('Adm_ElementCount_MoreThanMaximum', 'audioObject element count is not permitted (actual 127, expected <=123)'));
        $this->assertEquals(
            [ 'name' => 'audioObject' ],
            $conformance->arguments('Adm_ElementCount_MoreThanMaximum', 'Some Profile: audioObject element count is not permitted (actual 127)')
        );
        $this->assertEquals('NotConstant', (new Conformance())->problem('Mxf_PartitionPackKAGSize_NotConstant'));
        // The longest problem starting the last part of the identifier as whole words, e.g. about the place of an item
        $this->assertEquals('MissingIn', (new Conformance())->problem('Mxf_PartitionPack_MissingInFooterPartition'));
        $this->assertEquals('MissingAt', (new Conformance())->problem('Mxf_FooterPartition_MissingAtRandomIndexPackOffset'));
        $this->assertEquals('PresentIn', (new Conformance())->problem('Mxf_EssenceIndexTable_PresentInHeaderPartition'));
        $this->assertEquals('WrongPosition', (new Conformance())->problem('Mxf_PrimerPack_WrongPosition'));
        $this->assertEquals('Wrong', (new Conformance())->problem('Mxf_KAGSize_Wrong'));
        $this->assertEquals('Present', (new Conformance())->problem('Mxf_DisplayF2Offset_PresentWithProgressive'));
        $this->assertEquals('Missing', (new Conformance())->problem('Mxf_PartitionPack_MissingIndex'));
    }

    /**
     * Sentence of a message as text, the heading of its page: "<" and ">" kept, arguments shown as "(name)".
     */
    public function testSentenceText()
    {
        $conformance = new Conformance();
        $this->assertEquals('<bxml> RIFF Chunk referenced by the Sound Track is not permitted', $conformance->sentenceText('Mxf_bxmlRIFFChunk_NotPermitted'));
        $this->assertEquals('coordinate=="(coordinate)" element is not present', $conformance->sentenceText('Adm_coordinate_Missing'));
        $this->assertEquals('Video bitstream field (name) is not permitted', $conformance->sentenceText('Mxf_VideoBitstreamField_Wrong'));
        $this->assertEquals('[More conformance errors...]', $conformance->sentenceText('General_Messages_MoreThanLimit'));
    }

    /**
     * Item of the place of a message without item of its own, on its page: only the items of the places of its format
     * (the items related to all the messages of the format in MediaInfoLib), else the item of the stream it is in.
     */
    public function testEbuPlaces()
    {
        $ebu = new ConformanceEbu();
        $this->assertEquals([ '0020W' ], $ebu->formatPlaces('Mxf'));
        $this->assertEquals([ '0405W' ], $ebu->formatPlaces('DcpCpl'));
        $this->assertEquals([ '0006F' ], $ebu->formatPlaces('Usac'));
        // No place given for the messages of all formats
        $this->assertEquals([], $ebu->formatPlaces('General'));

        // An MXF message of the ARD ZDF profiles is not in the items of the DCP and IMF files nor of the streams
        $lines = implode("\n", $ebu->reportItems('Mxf_EssenceIndexTable_MissingInHeaderPartition'));
        $this->assertStringContainsString('QC.EBU.IO/0020W"', $lines);
        $this->assertStringContainsString('like most of the messages of this format', $lines);
        foreach ([ '0405W', '0404W', '0402W', '0036F', '0006F', '0072F' ] as $itemId) {
            $this->assertStringNotContainsString('QC.EBU.IO/'.$itemId.'"', $lines);
        }
        $lines = implode("\n", $ebu->reportItems('DcpCpl_EditRate_MismatchMainImage'));
        $this->assertStringContainsString('QC.EBU.IO/0405W"', $lines);
        $this->assertStringNotContainsString('QC.EBU.IO/0020W"', $lines);
        // Item of the message for some values of an argument, else the item of the stream (no place given for ADM)
        $lines = $ebu->reportItems('Adm_ElementCount_LessThanMinimum');
        $this->assertStringStartsWith('Else: the item of the stream MediaInfo puts the message in', end($lines));

        // MediaInfo does not cite a related item of a place when it reports the message in it
        $lines = $ebu->relatedLines('Mxf_EssenceIndexTable_MissingInHeaderPartition', '../');
        $this->assertStringEndsWith('Apart from the items of a place, most of them compare a value with a value expected by the user.', $lines[0]);
        $this->assertStringEndsWith(', item of a place, cited only when MediaInfo reports the message in another item', $lines[1]);
        $this->assertStringContainsString('QC.EBU.IO/0020W"', $lines[1]);
        $this->assertContains('<a href="../Specs/QC.EBU.IO/0064W">0064W Index Table Location</a>', $lines);
        // Only an item of a place: no item compares a value with a value expected by the user
        $lines = $ebu->relatedLines('DcpCpl_Id_MismatchAssetMap', '../');
        $this->assertStringEndsWith('in its EBU QC report.', $lines[0]);
        $this->assertCount(2, $lines);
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
        $this->assertContains('ITU-R_BS.2168', (new Conformance())->specs('Adm_numIDs_MoreThanAudioTrackUIDCount'));
        $this->assertContains('Dolby_E_ADM_Profile', (new Conformance())->specs('Adm_audioTrackCount_NotPermitted'));
        $this->assertEquals([], (new Conformance())->requirements('General_Messages_MoreThanLimit'));
    }

    public function testRequirementPlaces()
    {
        $link = function ($specId) {
            return $specId;
        };
        $items = (new ConformancePlace())->items([ [ 'RFC_9043', '4.2.1', 'version', 'Text' ], [ 'SMPTE_ST_429-9', '6.4', 'ChunkList', 'Text' ] ], [], $link);
        $this->assertEquals('RFC_9043, <a href="//datatracker.ietf.org/doc/html/rfc9043#section-4.2.1">clause 4.2.1 version</a>', $items[0][0]);
        $this->assertEquals('SMPTE_ST_429-9, clause 6.4 ChunkList', $items[1][0]);
    }

    public function testSponsors()
    {
        $conformance = new Conformance();
        $this->assertEquals([ 'Dolby' ], $conformance->sponsors('Adm_AdvSSEmissionProfile_Missing'));
        $this->assertEquals([ 'EBU' ], $conformance->sponsors('Adm_audioObject_NotPermittedBothReferences'));
        $this->assertEquals([ 'Oesterreichische_Mediathek' ], $conformance->sponsors('General_Synchronization_Lost'));
        $this->assertEquals([ 'Oesterreichische_Mediathek' ], $conformance->sponsors('General_Bitstream_Malformed'));
        $this->assertEquals([ 'Oesterreichische_Mediathek' ], $conformance->sponsors('General_ElementValue_MoreThanPermitted'));
        $this->assertEquals([ 'Oesterreichische_Mediathek' ], $conformance->sponsors('Avc_AVCProfileIndication_MismatchProfileIdc'));
        $this->assertEquals([ 'Oesterreichische_Mediathek' ], $conformance->sponsors('Mpega_PaddingBit_Wrong'));
        $this->assertEquals([ 'Anonymous' ], $conformance->sponsors('General_FileExtension_NotExpected'));
        $this->assertEquals([ 'Anonymous' ], $conformance->sponsors('Usac_Bitstream_Malformed'));
        $this->assertEquals([ 'PREFORMA' ], $conformance->sponsors('Ffv1_slice_crc_parity_Wrong'));
        $this->assertEquals([ 'PREFORMA' ], $conformance->sponsors('Mk_StringElement_NotPermittedCharacters'));
        $this->assertEquals([ 'Anonymous' ], $conformance->sponsors('DcpAm_VolumeCount_Wrong'));
        $this->assertEquals('Österreichische Mediathek', $conformance->sponsorName('Oesterreichische_Mediathek'));
        $this->assertEquals('PREFORMA project', $conformance->sponsorName('PREFORMA'));
        $this->assertNull($conformance->listSponsorInfo('Unknown'));
        // Every message is on the page of a sponsor
        $count = 0;
        foreach ([ 'Dolby', 'EBU', 'Oesterreichische_Mediathek', 'PREFORMA', 'Anonymous' ] as $sponsorId) {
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
        // Brackets which are not the marks of an optional part are text
        $this->assertEquals('expected: [1..<code>(levels_max)</code>]', (new Conformance())->html('expected: [1..{levels_max}]'));
        $this->assertEquals('[More conformance errors...]', (new Conformance())->html('[More conformance errors...]'));
    }

    /**
     * QC.EBU.IO items related to a message only for a value of an argument (EBUQC_RELATED_ARG of MediaInfoLib), e.g. the
     * item of the MXF property a generic message is about.
     */
    public function testEbuRelatedArguments()
    {
        $ebu = new ConformanceEbu();
        $this->assertContains('0032W', $ebu->items('Mxf_Property_Missing'));
        $this->assertNotContains('0032W', $ebu->related('Mxf_Property_Missing'));
        $this->assertContains('0032W', $ebu->related('Mxf_Property_Missing', [ 'name' => 'Component Depth' ]));
        $this->assertNotContains('0032W', $ebu->related('Mxf_Property_Missing', [ 'name' => 'Horizontal Subsampling' ]));
        $this->assertContains('0020W', $ebu->related('Mxf_Property_Missing', [ 'name' => 'Component Depth' ]));
        $this->assertStringContainsString('When <code>(name)</code> is Component Depth: <a href="../Specs/QC.EBU.IO/0032W">', implode("\n", $ebu->relatedWhen('Mxf_Property_Missing', '../')));
        $this->assertEquals([], $ebu->relatedWhen('Mxf_PartitionPackKAGSize_NotConstant', '../'));

        // Page of the item: the message with its condition
        $lines = implode("\n", array_merge(...array_column(array_merge(...array_column($ebu->itemBlocks('0032W', '../../'), 1)), 1)));
        $this->assertMatchesRegularExpression('~href="\.\./\.\./Checks/Mxf_Property_Missing">[^\n]*</a> \(when <code>\(name\)</code> is Component Depth\)~', $lines);

        // Analysis of a report: the item of the property named in the text of the message
        $references = json_encode((new Conformance())->references('Mxf_Property_Missing', '', [ 'text' => 'Component Depth is not present' ]));
        $this->assertStringContainsString('QC.EBU.IO\/0032W', $references);
        $references = json_encode((new Conformance())->references('Mxf_Property_Missing', '', [ 'text' => 'Black Ref Level is not present' ]));
        $this->assertStringNotContainsString('QC.EBU.IO\/0032W', $references);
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
            $match = (new ConformanceMatcher())->match($text, $path, $formats);
            if ($match && explode('|', (new Conformance())->get($match)['text'])[0] === $sentence) {
                ++$found;
                $this->assertEquals($match, (new ConformanceMatcher())->match('Some Profile: '.$text.' (additional constraint from Some Specification) (ID 2)', $path, $formats), $identifier);
            }
        }
        // Some messages have a sentence too close to another one, or only arguments
        $this->assertGreaterThan(0.97 * count((new Conformance())->identifiers()), $found);

        $this->assertEquals('Adm_cartesian_Missing', (new ConformanceMatcher())->match('cartesian element is not present', [ 'cartesian' ], [ 'ADM', 'PCM' ]));
        $this->assertNull((new ConformanceMatcher())->match('Something unknown is missing here', [ 'Unknown' ], [ 'PCM' ]));
    }

    /**
     * Messages with the same sentence are told apart by their details: the fixed ones, the text around an argument, the ones
     * not in the text; the optional parts of a sentence are not used for its specificity; then by the subject of the identifier.
     */
    public function testMatchDetails()
    {
        $matcher = new ConformanceMatcher();
        $general = [ [ 'GeneralCompliance' ], [ 'MXF' ], 'Error' ];
        $mxf = [ [ 'MXF', 'MxfProfile' ], [ 'MXF' ], 'Error' ];
        $packages = [ [ 'MXF', 'ContentStorage', 'Packages' ], [ 'MXF' ], 'Error' ];
        foreach ([
            [ 'General_FileSize_LessThanNeeded', 'File size is less than expected size (actual 1000, offset 0x3E8)', $general ],
            [ 'General_FileSize_LessThanExpected', 'File size is less than expected size (actual 1000, expected 2000, 50%)', $general ],
            [ 'General_FileSize_LessThanMinimum', 'File size is less than expected size (actual 1000, expected >=2000)', $general ],
            [ 'Mxf_IndexEntryArray_Missing', 'Index Entry Array is not present', $mxf ],
            [ 'Mxf_IndexEntryArray_MissingEmptyExpected', 'Index Entry Array is not present (expected present and empty)', $mxf ],
            [ 'Mxf_Jp2kCODSize_Mismatch', 'JPEG 2000 codestream: byte size of the COD marker segment is not the one of its content (actual 12, expected 14)', $mxf ],
            [ 'Mxf_Package_NotReferenced', 'Package is not referenced by a Content Storage (actual 1 Package)', $packages ],
            [ 'Mxf_Package_NotReferencedPackages', 'Package is not referenced by a Content Storage (actual 3 Packages)', $packages ],
            [ 'Mxf_ADMSoundfieldGroupLabelItem_Missing', 'MCATagName of ADMSoundfieldGroupLabelSubDescriptor 1 is not present', $mxf ],
            [ 'Mxf_MGASoundfieldGroupLabelItem_Missing', 'MCATagName of MGASoundfieldGroupLabelSubDescriptor 1 is not present', $mxf ],
        ] as list($identifier, $text, $hints)) {
            $this->assertEquals($identifier, $matcher->match($text, $hints[0], $hints[1], $hints[2]), $text);
        }
    }

    /**
     * The messages of the section of the EBU profiles have the profile of their requirements, both without requirement.
     */
    public function testSpecsWithoutRequirement()
    {
        $conformance = new Conformance();
        $ebu = [ 'EBU_Tech_3392', 'EBU_Tech_3393' ];
        $own = 0;
        foreach ($conformance->identifiers() as $identifier) {
            if (false === strpos($conformance->get($identifier)['section'], 'EBU Tech 3392 and EBU Tech 3393 profiles')) {
                continue;
            }
            $required = array_values(array_intersect($ebu, array_column($conformance->requirements($identifier), 0)));
            $specs = array_values(array_intersect($ebu, $conformance->specs($identifier)));
            // Both without requirement, else at least the ones of the requirements (other rules may add the other one)
            $this->assertEquals(empty($required) ? $ebu : $required, array_values(array_intersect($required ?: $ebu, $specs)), $identifier);
            $own += 1 === count($required) && $specs === $required ? 1 : 0;
        }
        $this->assertGreaterThan(50, $own);
        $this->assertNotContains('EBU_Tech_3392', $conformance->specs('Adm_LayerAudioProgramme_Missing'));
        $this->assertEquals($ebu, array_values(array_intersect($ebu, $conformance->specs('Adm_TimingAttribute_PresentInStaticChannelFormat'))));
        $this->assertEquals($ebu, array_values(array_intersect($ebu, $conformance->specs('Adm_TrackCount_NotRecommendedMoreThanMaximum'))));
        $this->assertContains('RFC_5646', $conformance->specs('Mxf_RFC5646SpokenLanguage_Missing'));
    }

    /**
     * Specifications adding the constraint named in the text of a message of a report, as MediaInfoLib writes them.
     */
    public function testConstraints()
    {
        $rules = require __DIR__.'/../../Resources/data/ConformanceRules.php';
        $place = new ConformancePlace();
        $this->assertEquals([ 'SMPTE ST 2067-21', [ 'SMPTE_ST_2067-21', 'SMPTE_ST_2067-5' ] ], $place->constraintSpecs('Text (actual 1, additional constraint from SMPTE ST 2067-21)', $rules['constraints']));
        $this->assertEquals([ 'SMPTE ST 2067-2', [ 'SMPTE_ST_2067-2', 'SMPTE_ST_2067-5' ] ], $place->constraintSpecs('Text (additional constraint from SMPTE ST 2067-2)', $rules['constraints']));
        $this->assertEquals('ARD_ZDF_HDF02a', $place->constraintSpecs('Text (additional constraint from ARD_ZDF_HDF-03b)', $rules['constraints'])[1][0]);
        $this->assertEquals([ 'Dolby_E_ADM_Profile' ], $place->constraintSpecs('Text (additional constraint from Dolby E Profile for emission v1.2)', $rules['constraints'])[1]);
        $this->assertNull($place->constraintSpecs('Text (additional constraint from Unknown)', $rules['constraints']));
        // Each specification is known, the ones only adding constraints too
        $specs = (new Specs())->getSpecs();
        foreach (array_merge($rules['constraintsOnly'], ...array_values($rules['constraints'])) as $specId) {
            $this->assertArrayHasKey($specId, $specs);
        }

        // ARD/ZDF: the requirements about the profile named
        foreach ([
            [ 'ARD_ZDF_HDF-02b', 'HDF01, SDF01 and XDF profiles: KAG Size is 512.', false ],
            [ 'ARD_ZDF_HDF-02b', 'HDF02, HDF03 and SDF02 profiles: KAG Size is 1.', true ],
            [ 'ARD_ZDF_HDF-03a', 'ARD_ZDF_HDF02a/b and HDF03a/b (AVC-I 100): Single Index Location is True.', true ],
            [ 'ARD_ZDF_XDF-01', 'XDF-01, Multiple Essence Location Style: one Index Table Segment per Body Partition.', true ],
            [ 'ARD_ZDF_XDF-01', 'XDF-02: no Body Partition.', false ],
            [ 'ARD_ZDF_SDF-02', 'HDF and SDF profiles: the Body Partitions contain no Header Metadata.', true ],
            [ 'ARD_ZDF_XDF-02', 'ARD/ZDF profiles: the Random Index Pack is present.', true ],
        ] as list($profile, $text, $expected)) {
            $this->assertEquals($expected, $place->isAboutProfile([ 'ARD_ZDF_HDF01a', '3.5', '', $text ], $profile), $profile.' '.$text);
        }
        $requirements = (new Conformance())->requirements('Mxf_KAGSize_Wrong');
        list($kept) = $place->references($requirements, [], 'KAG size is wrong (actual 512, expected 1, additional constraint from ARD_ZDF_HDF-02b)', [], $rules);
        $this->assertNotEmpty($kept);
        foreach ($kept as $requirement) {
            $this->assertStringNotContainsString('HDF01, SDF01 and XDF profiles', $requirement[3]);
        }
        // Without constraint, not the requirements of the profiles
        list($kept) = $place->references($requirements, [], 'KAG size is wrong (actual 512, expected 1)', [], $rules);
        $this->assertEmpty(array_intersect(array_column($kept, 0), $rules['constraintsOnly']));
    }

    /**
     * Markers of the limit of messages of MediaInfo, not messages.
     */
    public function testLimitMarkers()
    {
        class_exists(Checks::class);
        $this->assertEquals('element', \MediaConchBundle\Lib\Checks\conformance_limit('[...]'));
        $this->assertEquals('element', \MediaConchBundle\Lib\Checks\conformance_limit('[...] (additional constraint from EBU Tech 3392)'));
        $this->assertEquals('stream', \MediaConchBundle\Lib\Checks\conformance_limit('[More conformance errors...]'));
        $this->assertEquals('stream', \MediaConchBundle\Lib\Checks\conformance_limit('[More conformance warnings...]'));
        $this->assertEquals('stream', \MediaConchBundle\Lib\Checks\conformance_limit('[More conformance infos...]'));
        $this->assertNull(\MediaConchBundle\Lib\Checks\conformance_limit('[...] is not a marker'));
    }
}
