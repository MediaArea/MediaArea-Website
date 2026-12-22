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

    private $errorReporting;

    protected function setUp(): void
    {
        // The analysis of the reports emits notices and warnings, ignored in production
        $this->errorReporting = error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
    }

    protected function tearDown(): void
    {
        error_reporting($this->errorReporting);

        parent::tearDown();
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
        $this->assertStringContainsString('window.location.hash', $client->getResponse()->getContent());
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
        $this->assertStringContainsString('No conformance message', $crawler->filter('.moreinfo-status')->text());
    }

    public function testReportTextIsEscaped()
    {
        $report = '{"media":{"track":[{"Format":"MXF","extra":{"ConformanceErrors":'
            .'{"<b>MXF</b>":{"<i>Element</i>":"<img src=x onerror=alert(1)> \"quoted\""}}}}]}}';
        $client = static::createClient();
        $client->request('GET', '/MoreInfo', ['mi' => $report]);
        $content = $client->getResponse()->getContent();

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertStringNotContainsString('<img src=x', $content);
        $this->assertStringNotContainsString('<b>MXF</b>', $content);
        $this->assertStringContainsString('&lt;b&gt;MXF&lt;/b&gt;/&lt;i&gt;Element&lt;/i&gt;', $content);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt; &quot;quoted&quot;', $content);
    }

    /**
     * A message of the catalog of MediaInfo is found from its text.
     */
    public function testCatalogMessageFromText()
    {
        $report = '{"media":{"track":[{"Format":"MXF","extra":{"ConformanceWarnings":[{"MXF":[{"MCA":[{"MCAContent":'
            .'"MCAContent is not in the controlled vocabulary (actual ABC) (ID 2)"}]}]}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals('Warning', $crawler->filter('.moreinfo-severity')->text());
        $this->assertEquals(1, $crawler->filter('a[href="Checks/Mxf_MCAContent_NotExpected"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="Specs/SMPTE_ST_377-4"]')->count());
    }

    /**
     * Messages of elements in elements are all shown, whatever the depth, with the same form of heading.
     */
    public function testNestedElements()
    {
        $report = '{"media":{"track":[{"Format":"Matroska","extra":{"ConformanceErrors":[{"_0x8538067_":[{'
            .'"GeneralCompliance":"Element size is not permitted (actual 440870241, expected <=131036, offset 0x24)","_0xF43B675_":[{'
            .'"GeneralCompliance":"Element size is not permitted (actual 59207, expected <=6986, offset 0x1E4B6)","_0x20_":[{'
            .'"GeneralCompliance":"Element size is not permitted (actual 14344, expected <=6978, offset 0x1E4BE)","_0x21_":[{'
            .'"GeneralCompliance":"Element size is not permitted (actual 14341, expected <=6975, offset 0x1E4C1)"}]}]}]}],'
            .'"Matroska":[{"GeneralCompliance":"File size is less than expected size (actual 131072, expected >=440870277, offset 0x24)"}]}],'
            .'"ConformanceWarnings":[{"GeneralCompliance":"File name extension is not expected for this file format (actual ac3, expected one of mkv mk3d mka mks)"}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals([
            '(General compliance) _0x8538067_',
            '(General compliance) _0x8538067_/_0xF43B675_',
            '(General compliance) _0x8538067_/_0xF43B675_/_0x20_',
            '(General compliance) _0x8538067_/_0xF43B675_/_0x20_/_0x21_',
            '(General compliance) Matroska',
            '(General compliance)',
        ], $crawler->filter('h2')->each(function ($node) {
            return trim($node->text());
        }));
        $this->assertEquals(4, $crawler->filter('a[href="Checks/General_ElementSize_MoreThanPermitted"]')->count());
        // Messages with the same sentence are told apart by their details
        $this->assertEquals(1, $crawler->filter('a[href="Checks/General_FileSize_LessThanMinimum"]')->count());
        $this->assertEquals(1, $crawler->filter('a[href="Checks/General_FileExtension_NotExpected"]')->count());
    }

    /**
     * Crosscheck messages of the catalog start with arguments: they are found with the group and the severity of the report.
     */
    public function testCrosscheckMessageOfTheCatalog()
    {
        $report = '{"media":{"track":[{"Format":"MPEG Audio","extra":{"ConformanceErrors":[{"Crosscheck":[{"ID3v1_":[{'
            .'"Track_Position":"ID3v1 Track/Position does not match ID3v2 Track/Position (actual 1, expected 2)",'
            .'"Genre":"ID3v1 Genre does not match ID3v2 Genre (actual \\"Blues\\", expected \\"xxxx\\")"}]}]}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(2, $crawler->filter('h2')->count());
        $this->assertEquals(2, $crawler->filter('a[href="Checks/Tags_Value_Mismatch"]')->count());
    }

    /**
     * " / " separates the messages of a field, but not inside a quoted value.
     */
    public function testSlashInQuotedValue()
    {
        $message = 'ID3v2 Comment does not match FLAC Comment (actual "Track 1", expected "EAC 0.9beta5 / FLAC 1.1.0 q6")';
        $report = json_encode(['media' => ['track' => [['Format' => 'FLAC', 'extra' => ['ConformanceErrors' => [['Crosscheck' => [['ID3v2_' => [[
            'Comment' => $message.' / ID3v2 Genre does not match FLAC Genre (actual "A", expected "B")',
        ]]]]]]]]]]]);
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals([ $message, 'ID3v2 Genre does not match FLAC Genre (actual "A", expected "B")' ], $crawler->filter('.moreinfo-message')->each(function ($node) {
            return $node->text();
        }));
        $this->assertEquals(1, $crawler->filter('a[href="Checks/Tags_Value_Mismatch"]')->count());
    }

    /**
     * "[...]", added by MediaInfo when the messages of a field reach its limit, is not a message.
     */
    public function testLimitMarker()
    {
        $report = '{"media":{"track":[{"Format":"PCM","extra":{"Metadata_Format":"ADM, Version 1","ConformanceWarnings":[{"audioChannelFormat":[{"audioBlockFormat":[{'
            .'"GeneralCompliance":"color element is not part of the specifications / color element is not part of the specifications / [...]"}]}]}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(1, $crawler->filter('section.moreinfo-group')->count());
        $this->assertEquals([ 'color element is not part of the specifications' ], $crawler->filter('.moreinfo-message')->each(function ($node) {
            return $node->text();
        }));
        $this->assertEquals(1, $crawler->filter('.moreinfo-limited')->count());
    }

    /**
     * A text in the list of an element is a message about the element itself, and the same sentence
     * is the one of different messages, found with the place of the message and its details.
     */
    public function testMessagesOfTheElementItself()
    {
        $report = '{"media":{"track":[{"Format":"ADM"},{"Format":"ADM","extra":{"Metadata_Format":"S-ADM, Version 1 / ADM, Version 3","ConformanceErrors":[{'
            .'"frameHeader":["frameHeader subelement count is not permitted (actual 2, expected <=1)",{"frameFormat":"frameFormat element is not present"}],'
            .'"profile":[{"profileName":"profileName attribute is not present"}],'
            .'"audioObject":["audioObject pointing to audioChannelFormat@typeDefinition==\\"Objects\\" element count is not permitted (actual 126, expected <=118)",'
            .'{"GeneralCompliance":"audioObject element count is not permitted (actual 127, expected <=123)"}]}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(5, $crawler->filter('.moreinfo-message')->count());
        foreach ([ 'Adm_SubelementCount_MoreThan1', 'Adm_Element_Missing', 'Adm_Attribute_Missing', 'Adm_ObjectsAudioObjectCount_MoreThan118', 'Adm_ElementCount_MoreThanMaximum' ] as $identifier) {
            $this->assertEquals(1, $crawler->filter('a[href="Checks/'.$identifier.'"]')->count(), $identifier);
        }
        $this->assertEquals('(General compliance) frameHeader', trim($crawler->filter('h2')->first()->text()));
    }

    /**
     * The QC.EBU.IO item MediaInfo reports a message in is the one of the message, from the values of its text,
     * else the one of the stream the message is in, known from "@type".
     */
    public function testEbuReportItem()
    {
        $report = '{"media":{"track":[{"@type":"General","Format":"Wave"},{"@type":"Audio","Format":"PCM","extra":{"Metadata_Format":"ADM, Version 0","ConformanceErrors":[{'
            .'"audioObject":[{"GeneralCompliance":"audioObject element count is not permitted (actual 127, expected <=123)"}],'
            .'"audioTrack":[{"audioTrackUIDIDRef":"audioTrackUIDIDRef value does not match the audioTrackUIDID attribute of any audioTrackUID element (actual \\"ATU_00000081\\")"}]}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $groups = $crawler->filter('section.moreinfo-group');
        $this->assertEquals(2, $groups->count());
        // Count of the audioObject elements of the document, then item of the audio stream
        $this->assertEquals(1, $groups->eq(0)->filter('a[href="Specs/QC.EBU.IO/0183F"]')->count());
        $this->assertEquals(0, $groups->eq(0)->filter('a[href="Specs/QC.EBU.IO/0006F"]')->count());
        $this->assertEquals(1, $groups->eq(1)->filter('a[href="Specs/QC.EBU.IO/0006F"]')->count());
        $this->assertStringContainsString('item in the EBU QC report of MediaInfo', $groups->eq(1)->text());
    }

    /**
     * The same message is used for the constraints of several specifications: the references are the ones of the specification
     * named in the text, else not the ones of the specifications adding constraints.
     */
    public function testAdditionalConstraint()
    {
        $report = '{"media":{"track":[{"Format":"Wave"},{"Format":"PCM","extra":{"Metadata_Format":"ADM, Version 3","ConformanceErrors":[{'
            .'"audioObject":[{"importance":"importance attribute is not present (additional constraint from EBU Tech 3393)"}],'
            .'"audioTrackUID":[{"audioPackFormatIDRef":"audioPackFormatIDRef element is not present (additional constraint from Dolby E Profile for emission v1.2)"}],'
            .'"audioContent":[{"audioContentID":"audioContentID attribute is not present"}],'
            .'"tagGroup":[{"audioProgrammeIDRef":"Some text not in the catalog (additional constraint from EBU Tech 3393)"}]}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $groups = $crawler->filter('section.moreinfo-group');
        $this->assertEquals(4, $groups->count());
        // A message not in the catalog has no reference
        $this->assertEquals(0, $groups->eq(3)->filter('a')->count());
        $this->assertEquals(1, $groups->eq(0)->filter('a[href="Specs/EBU_Tech_3393"]')->count());
        $this->assertEquals(0, $groups->eq(0)->filter('a[href="Specs/ITU-R_BS.2076"], a[href="Specs/Dolby_E_ADM_Profile"]')->count());
        // Only the requirement of the specification about this element and this attribute
        $this->assertStringContainsString('Table 22 audioObject attribute requirements', $groups->eq(0)->text());
        $this->assertStringContainsString('importance and interact are required', $groups->eq(0)->text());
        $this->assertStringNotContainsString('audioProgramme attribute requirements', $groups->eq(0)->text());
        $this->assertStringContainsString('audioTrackUID sub-element requirements', $groups->eq(1)->text());
        $this->assertEquals(1, $groups->eq(1)->filter('a[href="Specs/Dolby_E_ADM_Profile"]')->count());
        $this->assertGreaterThan(0, $groups->eq(1)->filter('a[href="Specs/Dolby_E_ADM_Profile"]')->count());
        $this->assertEquals(0, $groups->eq(1)->filter('a[href="Specs/ITU-R_BS.2076"], a[href="Specs/EBU_Tech_3393"]')->count());
        $this->assertGreaterThan(0, $groups->eq(2)->filter('a[href="Specs/ITU-R_BS.2076"]')->count());
        $this->assertEquals(0, $groups->eq(2)->filter('a[href="Specs/Dolby_E_ADM_Profile"], a[href="Specs/EBU_Tech_3393"]')->count());
    }

    public function testUnknownMessageHasNoReference()
    {
        $report = '{"media":{"track":[{"Format":"PCM","extra":{"ConformanceErrors":[{"Unknown":"Something unknown is missing here"}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals('Something unknown is missing here', $crawler->filter('.moreinfo-message')->text());
        $this->assertEquals(0, $crawler->filter('a')->count());
    }

    /**
     * Structured output of MediaInfo (Conformance_Output=Structured): each message is an object with its identifier, its text
     * and the values of its arguments, used instead of the search of the message from its text.
     */
    public function testStructuredReport()
    {
        $report = '{"media":{"track":[{"@type":"General","Format":"MXF","extra":{"ConformanceWarnings":[{"MXF":[{"MCA":[{"MCAContent":['
            .'{"id":"Mxf_MCAContent_NotExpected","text":"MCAContent is not in the controlled vocabulary (actual \\"ABC\\")","actual":"ABC","args":{"actual":"ABC"},"stream_id":"2","location":[{"offset":"0x100"}]}'
            .']}]}]}]}},{"@type":"Audio","Format":"PCM","extra":{"Metadata_Format":"ADM, Version 2","ConformanceErrors":[{"audioChannelFormat":['
            .'{"id":"Adm_ElementCount_MoreThanMaximum","text":"audioChannelFormat element count is not permitted (actual 130, expected <=128)","actual":"130","expected":"<=128",'
            .'"args":{"name":"audioChannelFormat","actual":"130","expected":"128"},"additional_constraint":"EBU Tech 3392"},'
            .'{"audioBlockFormat":[{"id":"Adm_Messages_MoreThanLimit","text":"[...]","additional_constraint":"EBU Tech 3392"}]}]}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        // The members of a message are not elements
        $headings = $crawler->filter('h2')->each(function ($node) {
            return trim($node->text());
        });
        $this->assertEquals([ 'MXF/MCA/MCAContent', '(General compliance) audioChannelFormat' ], array_slice($headings, 0, 2));
        $this->assertEquals([ 'MCAContent is not in the controlled vocabulary (actual "ABC", ID 2)', 'audioChannelFormat element count is not permitted (actual 130, expected <=128, additional constraint from EBU Tech 3392)' ], $crawler->filter('.moreinfo-message')->each(function ($node) {
            return $node->text();
        }));
        $this->assertEquals(1, $crawler->filter('a[href="Checks/Mxf_MCAContent_NotExpected"]')->count());
        $groups = $crawler->filter('section.moreinfo-group');
        // Item of the message from the value of its argument, specification of the constraint
        $this->assertEquals(1, $groups->eq(1)->filter('a[href="Checks/Adm_ElementCount_MoreThanMaximum"]')->count());
        $this->assertEquals(1, $groups->eq(1)->filter('a[href="Specs/QC.EBU.IO/0185F"]')->count());
        $this->assertGreaterThan(0, $groups->eq(1)->filter('a[href="Specs/EBU_Tech_3392"]')->count());
        $this->assertEquals(0, $groups->eq(1)->filter('a[href="Specs/EBU_Tech_3393"]')->count());
        // The limit marker is not a message
        $this->assertEquals(1, $crawler->filter('.moreinfo-limited')->count());
    }

    /**
     * Markers of the limit of messages with details and of a stream.
     */
    public function testLimitMarkers()
    {
        $report = '{"media":{"track":[{"@type":"Audio","Format":"PCM","extra":{"Metadata_Format":"ADM, Version 1","ConformanceErrors":[{"audioObject":[{'
            .'"importance":"importance attribute is not present (additional constraint from EBU Tech 3393) / [...] (additional constraint from EBU Tech 3393)"}]}],'
            .'"ConformanceWarnings":[{"GeneralCompliance":"[More conformance errors...]"}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals([ 'importance attribute is not present (additional constraint from EBU Tech 3393)' ], $crawler->filter('.moreinfo-message')->each(function ($node) {
            return $node->text();
        }));
        $this->assertEquals([ 'More messages of this element are not in the report (limit of messages of MediaInfo reached).', 'More messages of this stream are not in the report (limit of messages of MediaInfo reached).' ], $crawler->filter('.moreinfo-limited')->each(function ($node) {
            return trim($node->text());
        }));
        $this->assertEquals(0, $crawler->filter('a[href="Checks/General_Messages_MoreThanLimit"], a[href="Checks/Adm_Messages_MoreThanLimit"]')->count());
    }

    /**
     * Markers of the limit of messages of the warnings and of the infos of a stream, MediaInfo having a marker per level.
     */
    public function testLimitMarkersOfLevels()
    {
        $report = '{"media":{"track":[{"@type":"Video","Format":"AVC","extra":{'
            .'"ConformanceWarnings":[{"GeneralCompliance":"[More conformance warnings...]"}],'
            .'"ConformanceInfos":[{"GeneralCompliance":"[More conformance infos...]"}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(0, $crawler->filter('.moreinfo-message')->count());
        $this->assertEquals([ 'More messages of this stream are not in the report (limit of messages of MediaInfo reached).' ], $crawler->filter('.moreinfo-limited')->each(function ($node) {
            return trim($node->text());
        }));
        $this->assertEquals(0, $crawler->filter('a[href="Checks/General_Messages_MoreThanLimitWarning"], a[href="Checks/General_Messages_MoreThanLimitInformation"]')->count());
    }

    /**
     * QC.EBU.IO item of the place: the messages of the other streams are in the item of the file, the ADM items are only for
     * an audio stream with ADM metadata.
     */
    public function testEbuPlaceOfTheStream()
    {
        $report = '{"media":{"track":[{"@type":"General","Format":"IMF CPL"},{"@type":"Other","Format":"SMPTE TC","extra":{"ConformanceErrors":[{'
            .'"GeneralCompliance":"Bitstream synchronization is lost (byte count 10, 1%)"}]}},{"@type":"Audio","Format":"PCM","extra":{"ConformanceErrors":[{'
            .'"audioObject":[{"GeneralCompliance":"audioObject element count is not permitted (actual 127, expected <=123)"}]}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $groups = $crawler->filter('section.moreinfo-group');
        $this->assertEquals(2, $groups->count());
        $this->assertEquals(1, $groups->eq(0)->filter('a[href="Specs/QC.EBU.IO/0405W"]')->count());
        $this->assertEquals(0, $groups->eq(0)->filter('a[href="Specs/QC.EBU.IO/0020W"]')->count());
        $this->assertEquals(1, $groups->eq(1)->filter('a[href="Specs/QC.EBU.IO/0006F"]')->count());
        $this->assertEquals(0, $groups->eq(1)->filter('a[href="Specs/QC.EBU.IO/0183F"]')->count());
    }

    /**
     * Constraints of IMF (with the ones of the track files) and of the ARD/ZDF profiles, named as in MediaInfo.
     */
    public function testImfAndArdZdfConstraints()
    {
        $report = '{"media":{"track":[{"@type":"General","Format":"MXF","extra":{"ConformanceErrors":[{"MXF":[{"MxfProfile":'
            .'"Header Partition is not present (additional constraint from SMPTE ST 2067-21) / KAG size is wrong (actual 512, expected 1, additional constraint from ARD_ZDF_HDF-02b)"}]}]}}]}}';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $groups = $crawler->filter('section.moreinfo-group');
        $this->assertEquals(2, $groups->count());
        $this->assertEquals(1, $groups->eq(0)->filter('a[href="Checks/Mxf_HeaderPartition_Missing"]')->count());
        $this->assertGreaterThan(0, $groups->eq(0)->filter('a[href="Specs/SMPTE_ST_2067-5"]')->count());
        $this->assertEquals(0, $groups->eq(0)->filter('a[href="Specs/ARD_ZDF_HDF01a"]')->count());
        $this->assertStringContainsString('HDF02, HDF03 and SDF02 profiles', $groups->eq(1)->text());
        $this->assertStringNotContainsString('HDF01, SDF01 and XDF profiles', $groups->eq(1)->text());
        $this->assertStringNotContainsString('IMF Essence Component', $groups->eq(1)->text());
    }

    /**
     * A report of several files.
     */
    public function testSeveralFiles()
    {
        $file = '{"media":{"track":[{"@type":"General","Format":"MXF","extra":{"ConformanceErrors":[{"MXF":[{"MCA":[{"MCAContent":"MCAContent is not in the controlled vocabulary (actual %s)"}]}]}]}}]}}';
        $report = '['.sprintf($file, 'A').','.sprintf($file, 'B').']';
        $client = static::createClient();
        $crawler = $client->request('POST', '/MoreInfo', ['mi' => $report]);

        $this->assertEquals(2, $crawler->filter('.moreinfo-message')->count());
    }
}
