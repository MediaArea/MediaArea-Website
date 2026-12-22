<?php

namespace MediaConchBundle\Lib\Checks;

use MediaConchBundle\Lib\Checks\Checks;

class Spec
{
    public $latest;
    public $shortName;
    public $longName;
    public $paywall;
    public $website;
    public $abstract;
    public $elements;
    public $flags;
    
    public function __construct($latest = null, $shortName = null, $longName = null, $paywall = null, $website = null, $abstract = null, $elements = null, $flags = null)
    {
        $this->latest = $latest;
        $this->shortName = $shortName;
        $this->longName = $longName;
        $this->paywall = $paywall;
        $this->website = $website;
        $this->abstract = $abstract;
        $this->elements = $elements;
        $this->flags = $flags;
    }
}

class Element
{
    public $description;
    public $fields;
    public $deepLink;
    
    public function __construct($description = null, $fields = null, $deepLink = null)
    {
        $this->description = $description;
        $this->fields = $fields;
        $this->deepLink = $deepLink;
    }
}

class Field
{
    public $description;
    
    public function __construct($description = null)
    {
        $this->description = $description;
    }
}

//
$GLOBALS['dbSpecs'] =
[
    'ETSI_TS_102_114' => new Spec(
        ' 1.6.1',
        'DTS / DTS-HD',
        'DTS Coherent Acoustics; Core and Extensions with Additional Profiles',
        false,
        '//www.etsi.org/standards#page=1&search=102%20114&etsiNumber=1&content=0',
        'The present document describes the key components of the DTS Coherent Acoustics technology which is known in the market as DTS-HD™. Prior editions of the present document added Annexes describing stream encapsulations of the bitstreams defined herein for MPEG-2 Transport Stream (based on ISO/IEC 13818-1) and ISO Based Media Files (using ISO/IEC 14496-12 [5]). This edition has been extended with two new Annexes that describe particular methods of network distribution of the defined bitstreams using MPEG-DASH (ISO/IEC 23009-1 [3]) and MPEG-CMAF (ISO/IEC 23000-19 [4]).',
        [
            'CoreFrameHeader' => new Element(
                null,
                [
                    'SFREQ' => new Field(
                        'Core Audio Sampling Frequency [...] sample rate according to Table 4.1'
                    ),
                ]
            ),
        ]
    ),
    'ETSI_TS_102_366' => new Spec(
        ' 1.4.1',
        'AC-3 / E-AC-3',
        'Digital Audio Compression (AC-3, Enhanced AC-3) Standard',
        false,
        '//www.etsi.org/standards#page=1&search=102%20366&etsiNumber=1&content=0',
        'The present document specifies two coded representations of audio information, and specifies the decoding process for each coded representation. Informative information on the encoding process is included. The coded representations specified herein are suitable for use in digital audio transmission and storage applications. The coded representations may convey multiple full bandwidth audio signals, along with a low frequency enhancement signal. A wide range of encoded bit-rates is supported by the present document.',
        [
            'syncframe/syncinfo' => new Element(
                null,
                [
                    'fscod' => new Field(
                        'sampling frequency code [...] sample rate according to Table 4.1'
                    ),
                ]
            ),
            'syncframe/bsi' => new Element(
                null,
                [
                    'fscod' => new Field(
                        'sampling frequency code [...] sample rate according to Table E.1.2'
                    ),
                ]
            ),
            'AC3SpecificBox' => new Element(
                null,
                [
                    'fscod' => new Field(
                        'sampling frequency code [...] same meaning and shall be set to the same value as the fscod field in the AC-3 bitstream'
                    ),
                ]
            ),
            'EC3SpecificBox' => new Element(
                null,
                [
                    'fscod' => new Field(
                        'sampling frequency code [...] same meaning and shall be set to the same value as the fscod field in the independent substream'
                    ),
                ]
            ),
        ]
    ),
    'ISO_IEC_14496-1' => new Spec(
        ':2019',
        'MPEG-4 Systems',
        'Information technology — Coding of audio-visual objects — Part 1: Systems',
        true,
        '//www.iso.org/standard/55688.html',
        'This document specifies system level functionalities for the communication of interactive audio-visual scenes, i.e. the coded representation of information related to the management of data streams (synchronization, identification, description and association of stream content).',
        [
            'moov/iods' => new Element(
                'This object contains an Object Descriptor or an Initial Object Descriptor'
            ),
            'InitialObjectDescriptor' => new Element(
                'The InitialObjectDescriptor is a variation of the ObjectDescriptor specified in the previous subclause that allows to signal profile and level information for the content referred by it. It shall be used to gain initial access to ISO/IEC 14496 content',
                [
                    'audioProfileLevelIndication' => new Field(
                        'an indication as defined in Table 5 of the audio profile and level required to process the content associated with this InitialObjectDescriptor'
                    ),
                ]
            ),
        ]
    ),
    'ISO_IEC_14496-3' => new Spec(
        ':2019',
        'MPEG-4 Audio',
        'Information technology — Coding of audio-visual objects — Part 3: Audio',
        true,
        '//www.iso.org/standard/76383.html',
        'This document integrates many different types of audio coding: natural sound with synthetic sound, low bitrate delivery with high-quality delivery, speech with music, complex soundtracks with simple ones, and traditional content with interactive and virtual-reality content. This document standardizes individually sophisticated coding tools to provide a novel, flexible framework for audio synchronization, mixing, and downloaded post-production.<br>This document does not group a single application such as real-time telephony or high-quality audio compression. Rather, it applies to every application requiring the use of advanced sound compression, synthesis, manipulation, or playback. This document specifies the state-of-the-art coding tools in several domains. As the tools it defines are integrated with the rest of the ISO/IEC 14496 series, exciting new possibilities for object-based audio coding, interactive presentation, dynamic soundtracks, and other sorts of new media, are enabled.',
        [
            'AudioSpecificConfig' => new Element(
                null,
                [
                    'audioObjectType' => new Field(
                    ),
                    'channelConfiguration' => new Field(
                        'audio output channel configuration (in case of PS, this is the output channel configuration without PS)'
                    ),
                    'extensionChannelConfiguration' => new Field(
                        'audio output channel configuration (in case of PS)'
                    ),
                    'extensionSamplingFrequency' => new Field(
                        'The sampling frequency used for this audio object (in case of SBR)'
                    ),
                    'samplingFrequency' => new Field(
                        'The sampling frequency used for this audio object (in case of SBR, this is the sampling frequency without SBR)'
                    ),
                ]
            ),
        ]
    ),
    'ISO_IEC_14496-12' => new Spec(
        ':2022',
        'MPEG-4 ISO base media file format',
        'Information technology — Coding of audio-visual objects — Part 12: ISO base media file format',
        true,
        '//www.iso.org/standard/83102.html',
        'This document specifies the ISO base media file format, which is a general format forming the basis for a number of other more specific file formats. This format contains the timing, structure, and media information for timed sequences of media data, such as audio-visual presentations.',
        [
            'moof/traf/trun' => new Element(
                'Track Fragment Run'
            ),
            'moof/traf/sbgp' => new Element(
                'Sample to Group',
                [
                    'group_description_index' => new Field(
                        'gives the index of the sample group entry which describes the samples in this group'
                    ),
                ]
            ),
            'moof/traf/sgpd_prol' => new Element(
                'Sample Group Description [...] AudioPreRoll',
                [
                    'roll_distance' => new Field(
                        'gives the number of samples that must be decoded in order for a sample to be decoded correctly'
                    ),
                ]
            ),
            'moov/trak/mdia/minf/stbl/sbgp' => new Element(
                'Sample to Group',
                [
                    'group_description_index' => new Field(
                        'gives the index of the sample group entry which describes the samples in this group'
                    ),
                ]
            ),
            'moov/trak/mdia/minf/stbl/sgpd_prol' => new Element(
                'Sample Group Description [...] AudioPreRoll',
                [
                    'roll_distance' => new Field(
                        'gives the number of samples that must be decoded in order for a sample to be decoded correctly'
                    ),
                ]
            ),
            'moov/trak/mdia/minf/stbl/stss' => new Element(
                'Sync Sample',
                [
                    'sample_number' => new Field(
                        'marking of the sync samples within the stream [...] If the sync sample box is not present, every sample is a sync sample'
                    ),
                ]
            ),
            'moov/trak/mdia/minf/stbl/stts' => new Element(
                'Decoding Time to Sample',
                [
                    'sample_count' => new Field(
                        'an integer that counts the number of consecutive samples that have the given duration'
                    ),
                ]
            ),
            'moov/trak/tkhd' => new Element(
                'Track Header',
                [
                    'track_ID' => new Field(
                        'an integer that uniquely identifies this track over the entire life‐time of this presentation'
                    ),
                ]
            ),
            'AudioSampleEntry' => new Element(
                null,
                [
                    'samplerate' => new Field(
                        'default samplerate of media'
                    ),
                ]
            ),
        ]
    ),
    'ISO_IEC_23003-3' => new Spec(
        ':2020',
        'USAC',
        'Information technology — MPEG audio technologies — Part 3: Unified speech and audio coding',
        'true',
        null,
        'Unified Speech and Audio Coding (USAC) is an audio codec for speech, music and mixed content, from low to medium bitrates, combining tools of speech coding and of transform audio coding. The document defines its bitstream syntax and decoding process, its configuration, the AudioPreRoll() element for the frames decodable independently, and its profiles and levels.',
        [
            'AudioPreRoll' => new Element(
                'Syntax of AudioPreRoll()',
                [
                    'auLen' => new Field(
                        'AU length in bytes'
                    ),
                    'configLen' => new Field(
                        'Size of the configuration syntax element in bytes'
                    ),
                    'numPreRollFrames' => new Field(
                        'The number of pre-roll access units (AUs) transmitted as audio pre-roll data'
                    ),
                ]
            ),
            'UsacConfig' => new Element(
                null,
                [
                    'bsOutputChannelPos' => new Field(
                        'describes loudspeaker positions which are associated to a given channel'
                    ),
                    'channelConfigurationIndex' => new Field(
                        'determines the channel configuration [...] Channel configurations, meaning of channelConfigurationIndex, mapping of channel elements to loudspeaker positions'
                    ),
                    'coreCoderFrameLength' => new Field(
                        'Frame length of core-coder, i.e., number of valid samples output by FD/LPD coredecoder'
                    ),
                    'coreSbrFrameLengthIndex' => new Field(
                        'determines the output frame length of the decoder, the sbrRatio and the sbrRatioIndex respectively, as well as the coreCoderFrameLength (ccfl) and the value of numSlots which is used in Mps212'
                    ),
                    'numOutChannels' => new Field(
                        'determines the number of audio channels for which a specific loudspeaker position shall be associated'
                    ),
                    'usacSamplingFrequency' => new Field(
                        'Output sampling frequency'
                    ),
                    'usacSamplingFrequencyIndex' => new Field(
                        'determines the sampling frequency of the audio signal after decoding'
                    ),
                ]
            ),
            'UsacConfig/UsacDecoderConfig' => new Element(
                'This element contains all further information required by the decoder to interpret the bitstream. In particular the SBR resampling ratio is signalled here and the structure of the bitstream is defined here by explicitly stating the number of elements and their order in the bitstream',
                [
                    'usacElementType' => new Field(
                        'Defines the USAC channel element type of the element'
                    ),
                ]
            ),
            'UsacConfig/UsacDecoderConfig/UsacChannelPairElementConfig' => new Element(
                'contains core coder related configuration data'
            ),
            'UsacConfig/UsacDecoderConfig/UsacExtElementConfig' => new Element(
                'This element configuration can be used for configuring any kind of existing or future extensions to the codec',
                [
                    'usacExtElementConfigLength' => new Field(
                        'Signals the length of the extension configuration in bytes'
                    ),
                    'usacExtElementDefaultLengthPresent' => new Field(
                        'signals whether a usacExtElementDefaultLength is conveyed in the UsacExtElementConfig()'
                    ),
                    'usacExtElementPayloadFrag' => new Field(
                        'indicates whether the payload of this extension element may be fragmented and send as several segments in consecutive USAC frames'
                    ),
                ]
            ),
            'UsacConfig/UsacDecoderConfig/UsacLfeElementConfig' => new Element(
            ),
            'UsacConfig/UsacDecoderConfig/UsacSingleChannelElementConfig' => new Element(
                'contains all information needed for configuring the decoder to decode one single channel'
            ),
            'UsacConfigExtension' => new Element(
                null,
                [
                    'fill_byte' => new Field(
                        'Octet of bits which may be used to pad the bitstream with bits that carry no information'
                    ),
                ]
            ),
            'UsacExtElement' => new Element(
                null,
                [
                    'usacExtElementPresent' => new Field(
                    ),
                    'usacExtElementUseDefaultLength' => new Field(
                        'Indicates whether the length of the extension element corresponds to usacExtElementDefaultLength'
                    ),
                ]
            ),
            'UsacFrame' => new Element(
                'Syntax of UsacFrame()',
                [
                    'usacIndependencyFlag' => new Field(
                        'Meaning of usacIndependencyFlag'
                    ),
                ]
            ),
            'UsacChannelPairElement' => new Element(
                'Syntactic element of the bitstream payload containing data for a pair of channels'
            ),
            'UsacLfeElement' => new Element(
                'Syntactic element that contains a low sampling frequency enhancement channel'
            ),
            'UsacSbrData' => new Element(
            ),
            'UsacSingleChannelElement' => new Element(
                'Syntactic element of the bitstream containing coded data for a single audio channel'
            ),
            'drcInstructions' => new Element(
            ),
            'loudnessInfoSet' => new Element(
            ),
        ]
    ),
    'ISO_IEC_23003-4' => new Spec(
        ':2020',
        'DRC',
        'Information technology — MPEG audio technologies — Part 4: Dynamic range control',
        'true',
        '//www.iso.org/standard/75930.html',
        'This document specifies technology for loudness and dynamic range control. It is applicable to most MPEG audio technologies. It offers flexible solutions to efficiently support the widespread demand for technologies such as loudness normalization and dynamic range compression for various playback scenarios.',
        [
            'drcInstructions' => new Element(
                null,
                [
                    'drcSetEffect' => new Field(
                        'Declares the effect of the DRC'
                    ),
                ]
            ),
            'loudnessInfo' => new Element(
                null,
                [
                    'methodDefinition' => new Field(
                    ),
                    'measurementSystem' => new Field(
                    ),
                ]
            ),
            'loudnessInfoSet' => new Element(
                null,
                [
                    'loudnessInfoCount' => new Field(
                        'Number of loudnessInfo() blocks'
                    ),
                ]
            ),
            'uniDrcConfig' => new Element(
                null,
                [
                    'baseChannelCount' => new Field(
                        'Number of channels in the base layout / original audio input'
                    ),
                    'bsSampleRate' => new Field(
                        'Audio sample rate in [Hz]'
                    ),
                    'downmixInstructionsCount' => new Field(
                        'Number of downmixInstructions() [...] blocks'
                    ),
                    'drcCoefficientsUniDrcCount' => new Field(
                        'Number of drcCoefficients blocks'
                    ),
                    'drcInstructionsUniDrcCount' => new Field(
                        'Number of drcInstructions blocks'
                    ),
                ]
            ),
        ]
    ),
    'SMPTE_ST_377-1' => new Spec(
        ':2019',
        'MXF',
        'Material Exchange Format (MXF) — File Format Specification',
        true,
        '//ieeexplore.ieee.org/document/8984681',
        'This document defines the data structure of the Material Exchange Format (MXF) for the interchange of audio-visual material. It defines the data structure for network transport and may be used on storage media. This document does not define internal storage formats for MXF compliant devices. — The document defines all the components of the MXF file specification including all those in the File Header, File Body and File Footer. It defines the application of Partitions in the file that provide valuable features such as the ability for an MXF file to serve many application requirements and recovery of partially received files. The document also defines key features of the file structure including the Partition Packs, the Structural Metadata, the Primer Pack, the Random Index Pack and Index Tables. — The document does not define either the Essence Container or the Descriptive Metadata. Instead, it defines the requirements for these components to be added as a plug-in to an MXF file.',
        [
            'Generic_Sound_Essence_Descriptor' => new Element(
                null,
                [
                    'Audio_sampling_rate' => new Field(
                        'Sampling rate of the audio Essence'
                    ),
                ]
            ),
        ],
        1
    ),
    'QC.EBU.IO' => new Spec(
        null,
        null,
        'EBU Quality Control test definitions',
        false,
        '//qc.ebu.io',
        'QC.EBU.IO basically is a database of definitions of Quality Control tests for audio-visual material. It also hosts reference and example test material (audio and/or video sequences).<br><br>The tests are used by media companies to verify content, for example when exchanging material with other parties, or when migrating archives.<br><br>The QC.EBU.IO collection functions as an industry reference and helps ensure different QC tool implementations give comparable results for the same Tests. This is important, as providers and users of audiovisual material may not use the same QC product. It also helps educate media staff on what can go wrong with material/what errors to look for.<br><br>Besides hosting the collection of existing QC Test Definitions, QC.EBU.IO is also used as an authoring tool to create new QC Test definitions. This is a collaborative effort, taking place in the EBU QC Group.',
        [],
        1
    ),
    'ITU-R_BS.2076' => new Spec(
        "-2",
        "ADM",
        'Audio Definition Model',
        false,
        '//www.itu.int/rec/R-REC-BS.2076',
        'This Recommendation describes the structure of a metadata model that allows the format and content of audio files to be reliably described. This model, called the Audio Definition Model (ADM), specifies how XML metadata can be generated to provide the definitions of tracks in an audio file',
        [
            'audioProgramme' => new Element(
                'An audioProgramme element refers to a set of one or more audioContents that are combined to create a full audio programme',
                [
                    'audioProgrammeID' => new Field(
                        '(Attribute) ID of the programme'
                    ),
                    'audioProgrammeName' => new Field(
                        '(Attribute) Name of the programme'
                    ),
                    'audioProgrammeLanguage' => new Field(
                        '(Attribute) Language of the dialogue content contained in this programme'
                    ),
                    'start' => new Field(
                        '(Attribute) Start time for the programme'
                    ),
                    'end' => new Field(
                        '(Attribute) End time for the programme'
                    ),
                    'typeLabel' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'typeDefinition' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'typeLink' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'typeLanguage' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'formatLabel' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'formatDefinition' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'formatLink' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'formatLanguage' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'maxDuckingDepth' => new Field(
                        '(Attribute) Indicates the maximum amount of automatic ducking allowed for every audioObject in the programme'
                    ),
                    'audioProgrammeLabel' => new Field(
                        'Definition of audioProgramme label'
                    ),
                    'audioContentIDRef' => new Field(
                        'Reference to content'
                    ),
                    'loudnessMetadata' => new Field(
                        'The audio could be corrected or normalized by numerous means, relating to loudness algorithm, regional recommended practice followed, and by what correction type'
                    ),
                    'integratedLoudness' => new Field(
                        '(loudnessMetadata) Integrated loudness value'
                    ),
                    'audioProgrammeReferenceScreen' => new Field(
                        'Specification of a reference/ production/monitoring screen size for the audioProgramme,'
                    ),
                    'authoringInformation' => new Field(
                        ''
                    ),
                    'referenceLayout' => new Field(
                        '(authoringInformation) (Attribute) The reference layout describes the loudspeaker layout for which the content of the audioProgramme was originally produced for'
                    ),
                    'audioPackFormatIDRef' => new Field(
                        '(authoringInformation) Reference to an audioPackFormat used as the reference layout during production'
                    ),
                    'alternativeValueSetIDRef' => new Field(
                        'Reference to an alternativeValueSet within an audioObject'
                    ),
                ]
            ),
            'audioContent' => new Element(
                'An audioContent element describes the content of one component of a programme (e.g. background music), and refers to audioObjects to tie the content to its format. This element includes loudness metadata',
                [
                    'audioContentID' => new Field(
                        '(Attribute) ID of the content'
                    ),
                    'audioContentName' => new Field(
                        '(Attribute) Name of the content'
                    ),
                    'audioContentLanguage' => new Field(
                        '(Attribute) Language of the content'
                    ),
                    'typeLabel' => new Field(
                        '(Attribute) (Only in buggy files)'
                    ),
                    'audioContentLabel' => new Field(
                        'Definition of an audioContent label'
                    ),
                    'audioObjectIDRef' => new Field(
                        'Reference to audioObject'
                    ),
                    'loudnessMetadata' => new Field(
                        'Loudness'
                    ),
                    'dialogue' => new Field(
                        'If the audio is not dialogue set a value of 0; if it contains only dialogue set a value of 1; if it contains both then set a value of 2.'
                    ),
                    'alternativeValueSetIDRef' => new Field(
                        'Reference to an alternativeValueSet within an audioObject'
                    ),
                ]
            ),
            'audioObject' => new Element(
                'An audioObject establishes the relationship between the content, the format via audio packs, and the assets using the track UIDs',
                [
                    'audioObjectID' => new Field(
                        '(Attribute) ID of the object'
                    ),
                    'audioObjectName' => new Field(
                        '(Attribute) Name of the object'
                    ),
                    'start' => new Field(
                        '(Attribute) Start time for the object, relative to the start of the audioProgramme'
                    ),
                    'startTime' => new Field(
                        '(Attribute) (only in legacy files)'
                    ),
                    'duration' => new Field(
                        '(Attribute)  Duration of object'
                    ),
                    'dialogue' => new Field(
                        '(Attribute) If the audio is not dialogue set a value of 0; if it contains only dialogue a value of 1; if it contains both then a value of 2.'
                    ),
                    'importance' => new Field(
                        '(Attribute) Importance of an object'
                    ),
                    'interact' => new Field(
                        '(Attribute) Set to 1 if a user can interact with the object, 0 if not'
                    ),
                    'disableDucking' => new Field(
                        '(Attribute) Set to 1 to disallow automatic ducking of object, 0 to allow ducking'
                    ),
                    'typeLabel' => new Field(
                        '(Attribute) (Only in buggy files)'
                    ),
                    'audioPackFormatIDRef' => new Field(
                        'Reference to an audioPackFormat for format description'
                    ),
                    'audioObjectIDRef' => new Field(
                        'Reference to another audioObject'
                    ),
                    'audioObjectLabel' => new Field(
                        'Definition of audioObject label'
                    ),
                    'audioComplementaryObjectGroupLabel' => new Field(
                        'Definition of a label for a group of complementary audioObjects'
                    ),
                    'audioComplementaryObjectIDRef' => new Field(
                        'Reference to another audioObject that is complementary to the object, e.g. to describe mutually exclusive languages'
                    ),
                    'audioTrackUIDRef' => new Field(
                        'Reference to an audioTrackUID'
                    ),
                    'audioObjectInteraction' => new Field(
                        'Specification of possible user interaction with the object'
                    ),
                    'gain' => new Field(
                        'Definition of a gain value to be applied to all audio samples referenced by the audioObject'
                    ),
                    'headLocked' => new Field(
                        'Indicates if the perceived location of the audio element is locked to the head or not locked'
                    ),
                    'positionOffset' => new Field(
                        'Apply an offset to all elements in the audioObjects'
                    ),
                    'mute' => new Field(
                        'Status of the audioObject to play back or not.'
                    ),
                    'alternativeValueSet' => new Field(
                        'An alternative set of parameters that will be used if the alternativeValueSetID is referenced by an audioProgramme or audioContent element'
                    ),
                ]
            ),
            'audioPackFormat' => new Element(
                'The audioPackFormat groups together one or more audioChannelFormats that belong together',
                [
                    'audioPackFormatID' => new Field(
                        '(Attribute) ID for the pack'
                    ),
                    'audioPackFormatName' => new Field(
                        '(Attribute) Name for the pack'
                    ),
                    'typeLabel' => new Field(
                        '(Attribute) Descriptor of the type of channel'
                    ),
                    'typeDefinition' => new Field(
                        '(Attribute) Description of the type of channel'
                    ),
                    'typeLink' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'typeLanguage' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'importance' => new Field(
                        '(Attribute) Importance of a pack'
                    ),
                    'audioChannelFormatIDRef' => new Field(
                        'Reference to an audioChannelFormat'
                    ),
                    'audioPackFormatIDRef' => new Field(
                        'Reference to an audioPackFormat'
                    ),
                    'absoluteDistance' => new Field(
                        'Absolute distance'
                    ),
                    'encodePackFormatIDRef' => new Field(
                        '(Matrix) Reference to an encoding matrix audioPackFormat from a decoding matrix'
                    ),
                    'decodePackFormatIDRef' => new Field(
                        '(Matrix) Reference to a decoding matrix audioPackFormat from an encoding matrix'
                    ),
                    'inputPackFormatIDRef' => new Field(
                        '(Matrix) Reference to a channel-based (DirectSpeakers) input audioPackFormat'
                    ),
                    'outputPackFormatIDRef' => new Field(
                        '(Matrix) Reference to a channel-based (DirectSpeakers) matrix decoded audioPackFormat'
                    ),
                    'normalization' => new Field(
                        '(HOA) Indicates the normalization scheme of the HOA content (N3D, SN3D, FuMa)'
                    ),
                    'nfcRefDist' => new Field(
                        '(HOA) Indicates the reference distance of the loudspeaker setup for near-field compensation (NFC)'
                    ),
                    'screenRef' => new Field(
                        '(HOA) Indicates whether the content is screen-related or not'
                    ),
                ]
            ),
            'audioChannelFormat' => new Element(
                'An audioChannelFormat represents a single sequence of audio samples on which some action may be performed, such as movement of an object, which is rendered in a scene. It is sub-divided in the time domain into one or more audioBlockFormats',
                [
                    'audioChannelFormatID' => new Field(
                        '(Attribute) ID of the channel'
                    ),
                    'audioChannelFormatName' => new Field(
                        '(Attribute) Name of the channel'
                    ),
                    'typeLabel' => new Field(
                        '(Attribute) Descriptor of the type of channel'
                    ),
                    'typeDefinition' => new Field(
                        '(Attribute) Description of the type of channel'
                    ),
                    'typeLink' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'typeLanguage' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'frequency' => new Field(
                        'frequency'
                    ),
                ]
            ),
            'audioChannelFormat/audioBlockFormat' => new Element(
                'An audioBlockFormat represents a single sequence of audioChannelFormat samples with fixed parameters, including position, within a specified time interval',
                [
                    'audioBlockFormatID' => new Field(
                        '(Attribute) ID for block'
                    ),
                    'rtime' => new Field(
                        '(Attribute) Start time of block'
                    ),
                    'duration' => new Field(
                        '(Attribute) Duration of block'
                    ),
                    'lstart' => new Field(
                        '(Attribute) '
                    ),
                    'lduration' => new Field(
                        '(Attribute) (S-ADM) Duration of block in the S-ADM metadata frame'
                    ),
                    'initializeBlock' => new Field(
                        '(Attribute) (S-ADM) If the initializeBlock is set to ‘1’, it indicates the audioBlockFormat of ‘AB_xxxxyyyy_00000000’ is used to specify initial values of all elements for the first audio block in the frame'
                    ),
                    'gain' => new Field(
                        'Definition of a gain value to be applied to all audio samples corresponding to the audioBlockFormat'
                    ),
                    'importance' => new Field(
                        'Importance of the audioChannelFormat, defined for the duration of the current audioBlockFormat'
                    ),
                    'headLocked' => new Field(
                        'Indicates if the perceived location of the audio element is locked to the head or not locked'
                    ),
                    'headphoneVirtualise' => new Field(
                        'Specifies whether the object should be virtualised using a headphone virtualiser or not'
                    ),
                    'speakerLabel' => new Field(
                        'A reference to the label of the speaker position'
                    ),
                    'position' => new Field(
                        'Exact location of sound'
                    ),
                    'outputChannelFormatIDRef' => new Field(
                        '(Matrix) For defining a decoding or direct matrix, this is the output audioChannelFormat that defines the channel being decoded to'
                    ),
                    'outputChannelIDRef,' => new Field(
                        '(Only in legacy files)'
                    ),
                    'jumpPosition' => new Field(
                        '(Matrix, Objects) If jumpPosition is set to 1 the position will change instantly from the previous block’s position. If set to 0 then interpolation of the position will take the entire length of the block'
                    ),
                    'matrix' => new Field(
                        '(Matrix) Matrix'
                    ),
                    'coefficient' => new Field(
                        '(Matrix) Multiplication factor of another channel'
                    ),
                    'width' => new Field(
                        '(Objects) horizontal extent'
                    ),
                    'depth' => new Field(
                        '(Objects) vertical extent'
                    ),
                    'height' => new Field(
                        '(Objects) distance extent'
                    ),
                    'cartesian' => new Field(
                        'Specifies coordinate system'
                    ),
                    'diffuse' => new Field(
                        'Describes the diffuseness of an audioObject (if it is diffuse or direct sound)'
                    ),
                    'channelLock' => new Field(
                        'If set to 1 a renderer can lock the object to the nearest channel or speaker, rather than normal rendering'
                    ),
                    'objectDivergence' => new Field(
                        'Adjusts the balance between the object’s specified position and two other positions specified by the azimuthRange value'
                    ),
                    'zoneExclusion' => new Field(
                        'Indicates which speaker/room zones the object should not be rendered through'
                    ),
                    'equation' => new Field(
                        '(HOA) An equation to describe the HOA component'
                    ),
                    'order' => new Field(
                        '(HOA) Order of the HOA component'
                    ),
                    'degree' => new Field(
                        '(HOA) Degree of the HOA component'
                    ),
                    'normalization' => new Field(
                        '(HOA) Indicates the normalization scheme of the HOA component (N3D, SN3D, FuMa)'
                    ),
                    'nfcRefDist' => new Field(
                        '(HOA) Indicates the reference distance of the loudspeaker setup for near-field compensation (NFC)'
                    ),
                    'screenRef' => new Field(
                        '(Objects, HOA) Indicates whether the object is screen-related or not'
                    ),
                ]
            ),
            'audioTrackUID' => new Element(
                'The audioTrackUID uniquely identifies a track or asset within a file or recording of an audio scene',
                [
                    'UID' => new Field(
                        '(Attribute) The actual UID value'
                    ),
                    'sampleRate' => new Field(
                        '(Attribute) Sample rate of track'
                    ),
                    'bitDepth' => new Field(
                        '(Attribute) Bit-depth of track'
                    ),
                    'typeLabel' => new Field(
                        '(Attribute) (Only in buggy files)'
                    ),
                    'audioMXFLookUp' => new Field(
                        'MXF sub-elements'
                    ),
                    'audioTrackFormatIDRef' => new Field(
                        'Reference to an audioTrackFormat description'
                    ),
                    'audioChannelFormatIDRef' => new Field(
                        'Reference to an audioChannelFormat description'
                    ),
                    'audioPackFormatIDRef' => new Field(
                        'Reference to an audioPackFormat description'
                    ),
                ]
            ),
            'audioTrackFormat' => new Element(
                'The audioTrackFormat element corresponds to a single set of samples or data in a single track in a storage medium',
                [
                    'audioTrackFormatID' => new Field(
                        '(Attribute) ID for track'
                    ),
                    'audioTrackFormatName' => new Field(
                        '(Attribute) Name for track'
                    ),
                    'typeLabel' => new Field(
                        '(Attribute) (Only in buggy files)'
                    ),
                    'typeDefinition' => new Field(
                        '(Attribute) (Only in buggy files)'
                    ),
                    'formatLabel' => new Field(
                        '(Attribute) Descriptor of the format'
                    ),
                    'formatDefinition' => new Field(
                        '(Attribute) Description of the format'
                    ),
                    'formatLink' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'formatLanguage' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'audioStreamFormatIDRef' => new Field(
                        'Reference to an audioStreamFormat'
                    ),
                ]
            ),
            'audioStreamFormat' => new Element(
                'A stream is a combination of tracks (or one track) required to render a channel, object, HOA component or pack',
                [
                    'audioStreamFormatID' => new Field(
                        '(Attribute) ID for the stream'
                    ),
                    'audioStreamFormatName' => new Field(
                        '(Attribute) Name of the stream'
                    ),
                    'typeLabel' => new Field(
                        '(Attribute) (Only in buggy files)'
                    ),
                    'typeDefinition' => new Field(
                        '(Attribute) (Only in buggy files)'
                    ),
                    'formatLabel' => new Field(
                        '(Attribute) Descriptor of the format'
                    ),
                    'formatDefinition' => new Field(
                        '(Attribute) Description of the format'
                    ),
                    'formatLink' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'formatLanguage' => new Field(
                        '(Attribute) (Unused)'
                    ),
                    'audioChannelFormatIDRef' => new Field(
                        'Reference to audioChannelFormat'
                    ),
                    'audioPackFormatIDRef' => new Field(
                        'Reference to audioPackFormat'
                    ),
                    'audioTrackFormatIDRef' => new Field(
                        'Reference to audioTrackFormat'
                    ),
                ]
            ),
        ],
        1
    ),
    'Dolby_Atmos_Master_ADM_Profile' => new Spec(
        " v1.1",
        null,
        null,
        false,
        '//professionalsupport.dolby.com/s/article/Dolby-Atmos-ADM-Profile-specification',
        'This documentation specifies a required subset of ADM to define a Dolby Atmos master ADM profile. The profile is intended to support easier use and implementation of ADM and ensure interoperability among ADM-capable systems ingesting or outputting Dolby Atmos content. Check <a href="./ITU-R_BS.2076">ITU-R BS.2076 (ADM)</a> page for the list of checked elements.',
        [
        ],
        1
    ),
];

// Specifications of the conformance messages of ConformanceList.php, without list of elements:
// identifier => [ short name, full name, website ]
foreach ([
    'SMPTE_ST_12-1' => [ 'Time code', 'SMPTE Time and Control Code — Time and Control Code', '//pub.smpte.org/doc/st12-1/' ],
    'SMPTE_ST_336' => [ 'KLV', 'Data Encoding Protocol using Key-Length-Value', '//pub.smpte.org/doc/st336/' ],
    'SMPTE_ST_337' => [ 'Non-PCM audio and data in AES3', 'Format for Non-PCM Audio and Data in an AES3 Serial Digital Audio Interface', '//pub.smpte.org/doc/st337/' ],
    'SMPTE_ST_360' => [ 'GXF', 'General Exchange Format', '//pub.smpte.org/doc/st360/' ],
    'SMPTE_ST_377-4' => [ 'MXF MCA', 'Material Exchange Format (MXF) — MXF Multichannel Audio Labeling Framework', '//pub.smpte.org/doc/st377-4/' ],
    'SMPTE_ST_377-41' => [ 'MXF MCA content property values', 'Material Exchange Format (MXF) — MXF Multichannel Audio Controlled Vocabulary: Content Property Values', '//pub.smpte.org/doc/st377-41/' ],
    'SMPTE_ST_377-42' => [ 'MXF MCA labels', 'Material Exchange Format (MXF) — MCA Label Controlled Vocabulary', '//pub.smpte.org/doc/st377-42/' ],
    'SMPTE_ST_379-2' => [ 'MXF Generic Container', 'Material Exchange Format (MXF) — MXF Constrained Generic Container', '//pub.smpte.org/doc/st379-2/' ],
    'SMPTE_ST_390' => [ 'MXF OP-Atom', 'Material Exchange Format (MXF) — Specialized Operational Pattern "OP-Atom" (Simplified Representation of a Single Item)', '//pub.smpte.org/doc/st390/' ],
    'SMPTE_ST_410' => [ 'MXF Generic Stream Partition', 'Material Exchange Format — Generic Stream Partition', '//pub.smpte.org/doc/st410/' ],
    'SMPTE_ST_429-7' => [ 'DCP CPL', 'D-Cinema Packaging — Composition Playlist', '//pub.smpte.org/doc/st429-7/' ],
    'SMPTE_ST_429-8' => [ 'DCP PKL', 'D-Cinema Packaging — Packing List', '//pub.smpte.org/doc/st429-8/' ],
    'SMPTE_ST_429-9' => [ 'DCP Asset Map', 'D-Cinema Packaging — Asset Mapping and File Segmentation', '//pub.smpte.org/doc/st429-9/' ],
    'SMPTE_ST_2042-1' => [ 'VC-2', 'VC-2 Compression — VC-2 Video Compression', '//pub.smpte.org/doc/st2042-1/' ],
    'SMPTE_ST_2067-2' => [ 'IMF Core Constraints', 'Interoperable Master Format (IMF) — Core Constraints', '//pub.smpte.org/doc/st2067-2/' ],
    'SMPTE_ST_2067-3' => [ 'IMF CPL', 'Interoperable Master Format (IMF) — Composition Playlist', '//pub.smpte.org/doc/st2067-3/' ],
    'SMPTE_ST_2067-21' => [ 'IMF Application #2E', 'Interoperable Master Format (IMF) — Application #2E', '//pub.smpte.org/doc/st2067-21/' ],
    'SMPTE_ST_2067-100' => [ 'IMF OPL', 'Interoperable Master Format (IMF) — Output Profile List', '//pub.smpte.org/doc/st2067-100/' ],
    'SMPTE_ST_2067-204' => [ 'IMF audio with ADM metadata', 'Interoperable Master Format (IMF) — Audio with ADM Metadata Plug-in', '//pub.smpte.org/doc/st2067-204/' ],
    'SMPTE_ST_2098-2' => [ 'IAB', 'Immersive Audio — Immersive Audio Bitstream Specification', '//pub.smpte.org/doc/st2098-2/' ],
    'SMPTE_ST_2127-1' => [ 'MGA in MXF', 'Metadata-Guided Audio (MGA) — Mapping Metadata-Guided Audio (MGA) signals into the MXF Constrained Generic Container', '//pub.smpte.org/doc/st2127-1/' ],
    'SMPTE_ST_2131' => [ 'ADM in MXF', 'Mapping Audio Definition Model (ADM) and other audio metadata RIFF Chunks to MXF', '//pub.smpte.org/doc/st2131/' ],
    'ISO_IEC_15444-1' => [ 'JPEG 2000', 'JPEG 2000 image coding system: Core coding system', '//www.itu.int/rec/T-REC-T.800' ],
    'ISO_IEC_15444-15' => [ 'HTJ2K', 'JPEG 2000 image coding system: High-throughput JPEG 2000', '//www.itu.int/rec/T-REC-T.814' ],
    'ITU-R_BS.2051' => [ null, 'Advanced sound system for programme production', '//www.itu.int/rec/R-REC-BS.2051' ],
    'ITU-R_BS.2094' => [ null, 'Common definitions for the Audio Definition Model', '//www.itu.int/rec/R-REC-BS.2094' ],
    'ITU-R_BS.2168' => [ 'AdvSS emission profile', 'Audio definition model and serial representation of audio definition model profile for advanced sound systems emission', '//www.itu.int/rec/R-REC-BS.2168' ],
    'ITU-T_T.35' => [ null, 'Procedure for the allocation of ITU-T defined codes for non-standard facilities', '//www.itu.int/rec/T-REC-T.35' ],
    'RFC_5646' => [ 'Language tags', 'Tags for Identifying Languages', '//datatracker.ietf.org/doc/html/rfc5646' ],
    'RFC_8794' => [ 'EBML', 'Extensible Binary Meta Language', '//datatracker.ietf.org/doc/html/rfc8794' ],
    'RFC_9043' => [ 'FFV1', 'FFV1 Video Coding Format Versions 0, 1, and 3', '//datatracker.ietf.org/doc/html/rfc9043' ],
    'RFC_9559' => [ 'Matroska', 'Matroska Media Container Format Specification', '//datatracker.ietf.org/doc/html/rfc9559' ],
    'EBU_Tech_3392' => [ null, 'ADM Broadcast Production Profile', '//tech.ebu.ch/publications/tech3392' ],
    'EBU_Tech_3393' => [ null, 'EBU Audio Definition Model Production Profile', '//tech.ebu.ch/publications/tech3393' ],
    // Specifications cited by the requirements of ConformanceRequirements.php
    'SMPTE_ST_338' => [ 'Data types of non-PCM audio and data in AES3', 'Format for Non-PCM Audio and Data in AES3 — Data Types', '//pub.smpte.org/doc/st338/' ],
    'SMPTE_ST_340' => [ 'AC-3 and E-AC-3 in AES3', 'Format for Non-PCM Audio and Data in AES3 — ATSC A/52 Digital Audio Compression Standard for AC-3 and Enhanced AC-3 Data Types', '//pub.smpte.org/doc/st340/' ],
    'SMPTE_ST_378' => [ 'MXF OP1a', 'Material Exchange Format (MXF) — Operational pattern 1A (Single Item, Single Package)', '//pub.smpte.org/doc/st378/' ],
    'SMPTE_ST_382' => [ 'AES3 and BWF in MXF', 'Material Exchange Format — Mapping AES3 and Broadcast Wave Audio into the MXF Generic Container', '//pub.smpte.org/doc/st382/' ],
    'SMPTE_ST_422' => [ 'JPEG 2000 in MXF', 'Material Exchange Format — Mapping JPEG 2000 Codestreams into the MXF Generic Container', '//pub.smpte.org/doc/st422/' ],
    'SMPTE_ST_429-5' => [ 'DCP Timed Text Track File', 'D-Cinema Packaging — Timed Text Track File', '//pub.smpte.org/doc/st429-5/' ],
    'SMPTE_ST_2065-4' => [ 'ACES image container', 'ACES Image Container File Layout', '//pub.smpte.org/doc/st2065-4/' ],
    'SMPTE_ST_2065-5' => [ 'ACES in MXF', 'Material Exchange Format — Mapping ACES Image Sequences into the MXF Generic Container', '//pub.smpte.org/doc/st2065-5/' ],
    'SMPTE_ST_2067-5' => [ 'IMF Essence Component', 'Interoperable Master Format — Essence Component', '//pub.smpte.org/doc/st2067-5/' ],
    'SMPTE_ST_2067-50' => [ 'IMF Application #5 ACES', 'Interoperable Master Format — Application #5 ACES', '//pub.smpte.org/doc/st2067-50/' ],
    'SMPTE_ST_2067-201' => [ 'IMF IAB plug-in', 'Interoperable Master Format — Immersive Audio Bitstream Level 0 Plug-in', '//pub.smpte.org/doc/st2067-201/' ],
    'SMPTE_ST_2067-202' => [ 'IMF ISXD plug-in', 'Interoperable Master Format — Isochronous Stream of XML Documents (ISXD) Plug-in', '//pub.smpte.org/doc/st2067-202/' ],
    'SMPTE_ST_2067-203' => [ 'IMF S-ADM plug-in', 'Interoperable Master Format — Audio with Frame-based S-ADM Metadata Plug-in', '//pub.smpte.org/doc/st2067-203/' ],
    'SMPTE_ST_2127-10' => [ 'MGA with S-ADM in MXF', 'Mapping Metadata-Guided Audio (MGA) signals with S-ADM Metadata into the MXF Constrained Generic Container', '//pub.smpte.org/doc/st2127-10/' ],
    'SMPTE_ST_326' => [ 'SDTI-CP', 'SDTI Content Package Format (SDTI-CP)', '//pub.smpte.org/doc/st326/' ],
    'SMPTE_ST_385' => [ 'SDTI-CP in MXF', 'Material Exchange Format (MXF) — Mapping SDTI-CP Essence and Metadata into the MXF Generic Container', '//pub.smpte.org/doc/st385/' ],
    'SMPTE_ST_2001-1' => [ 'Reg-XML', 'XML Representation of SMPTE Registered Data (Reg-XML) — Mapping Rules', '//pub.smpte.org/doc/st2001-1/' ],
    'SMPTE_RDD_56' => [ null, 'Track File for JPEG 2000 Codestreams with Time Synchronous Metadata', '//pub.smpte.org/doc/rdd56/' ],
    'TIFF_6.0' => [ 'TIFF', 'TIFF Revision 6.0', null ],
    'ETSI_TS_103_491' => [ 'DTS-UHD', 'DTS-UHD Audio Format; Delivery of Channels, Objects and Ambisonic Sound Fields', null ],
    'Nullsoft_NSV_Format' => [ 'NSV', 'Nullsoft Video (NSV) Format 2.1 Specification', null ],
    'ISO_IEC_15948' => [ 'PNG', 'Portable Network Graphics (PNG): Functional specification', '//www.w3.org/TR/2003/REC-PNG-20031110/' ],
    'ITU-T_H.265' => [ 'HEVC', 'High efficiency video coding', '//www.itu.int/rec/T-REC-H.265' ],
    'AOM_AV2_ISOBMFF' => [ 'AV2 in ISO base media', 'AV2 Codec ISO Media File Format Binding', '//aomediacodec.github.io/av2-isobmff/' ],
    'ITU-T_H.222.0' => [ 'MPEG-2 Systems', 'Generic coding of moving pictures and associated audio information: Systems', '//www.itu.int/rec/T-REC-H.222.0' ],
    'ITU-T_T.81' => [ 'JPEG', 'Digital compression and coding of continuous-tone still images — Requirements and guidelines', '//www.itu.int/rec/T-REC-T.81' ],
    'ISO_IEC_13818-7' => [ 'MPEG-2 AAC', 'Generic coding of moving pictures and associated audio information — Part 7: Advanced Audio Coding (AAC)', null ],
    'ISO_IEC_23008-3' => [ 'MPEG-H 3D Audio', 'High efficiency coding and media delivery in heterogeneous environments — Part 3: 3D audio', null ],
    'SMPTE_ST_421' => [ 'VC-1', 'VC-1 Compressed Video Bitstream Format and Decoding Process', '//pub.smpte.org/doc/st421/' ],
    'SMPTE_ST_2019-1' => [ 'VC-3', 'VC-3 Picture Compression and Data Stream Format', '//pub.smpte.org/doc/st2019-1/' ],
    'SMPTE_RDD_36' => [ 'ProRes', 'Apple ProRes Bitstream Syntax and Decoding Process', '//pub.smpte.org/doc/rdd36/' ],
    'SMPTE_ST_268-1' => [ 'DPX', 'File Format for Digital Moving-Picture Exchange (DPX)', '//pub.smpte.org/doc/st268-1/' ],
    'IBM_Microsoft_RIFF_1.0' => [ 'RIFF', 'Multimedia Programming Interface and Data Specifications 1.0', null ],
    'OpenDML_AVI_1.02' => [ 'OpenDML AVI', 'OpenDML AVI File Format Extensions', null ],
    'Sony_Wave64' => [ 'Wave64', 'Sony Wave64', null ],
    'Apple_AIFF_1.3' => [ 'AIFF', 'Audio Interchange File Format', null ],
    'Philips_DSDIFF_1.5' => [ 'DSDIFF', 'Direct Stream Digital Interchange File Format', null ],
    'Sony_DSF_1.01' => [ 'DSF', 'DSF File Format Specification', null ],
    'Apple_QuickTime_File_Format' => [ 'QuickTime', 'QuickTime File Format', null ],
    'Adobe_Flash_Video_File_Format_10.1' => [ 'FLV', 'Adobe Flash Video File Format Specification', null ],
    'Dolby_TrueHD_High-Level_Bitstream_Description' => [ 'TrueHD', 'Dolby TrueHD (MLP) high-level bitstream description', null ],
    'Dolby_Vision_Metadata_Levels' => [ 'Dolby Vision XML', 'Dolby Vision Metadata (levels of metadata)', '//professionalsupport.dolby.com/s/article/Dolby-Vision-Metadata-Levels' ],
    'Dolby_E_ADM_Profile' => [ 'Dolby E ADM profile', 'Dolby E ADM and S-ADM Profile for emission', null ],
    'Dolby_E_ADM_Profile_Guide' => [ 'Dolby E ADM profile guide', 'Dolby E ADM and S-ADM Profile for emission, Implementation Guide', null ],
    'SMPTE_RDD_6' => [ 'Dolby E metadata', 'Description and Guide to the Use of the Dolby E Audio Metadata Serial Bitstream', '//pub.smpte.org/doc/rdd6/' ],
    'Harris_NEXIO_LXF' => [ 'LXF', 'NEXIO Video Server File System', null ],
    'SMPTE_RP_2027' => [ 'AVC-Intra', 'AVC Intra-Frame Coding Specification for SSM Card Applications', '//pub.smpte.org/doc/rp2027/' ],
    'ISO_IEC_11172-3' => [ 'MPEG-1 Audio', 'Coding of moving pictures and associated audio for digital storage media at up to about 1,5 Mbit/s — Part 3: Audio', null ],
    'ISO_IEC_13818-3' => [ 'MPEG-2 Audio', 'Generic coding of moving pictures and associated audio information — Part 3: Audio', null ],
    'Dolby_Metadata_Guide' => [ null, 'A Guide to Dolby Metadata', null ],
    'ISO_IEC_14496-15' => [ 'AVC file format', 'Coding of audio-visual objects — Part 15: Advanced Video Coding (AVC) file format', null ],
    'ISO_IEC_23008-12' => [ 'HEIF', 'High efficiency coding and media delivery in heterogeneous environments — Part 12: Image File Format', null ],
    'ITU-R_BS.2088' => [ 'BW64', 'Long-form file format for the international exchange of audio programme materials with metadata', '//www.itu.int/rec/R-REC-BS.2088' ],
    'ITU-R_BS.2125' => [ 'S-ADM', 'A serial representation of the Audio Definition Model', '//www.itu.int/rec/R-REC-BS.2125' ],
    'ETSI_TS_103_572' => [ null, 'HDR Signalling and Carriage of Dynamic Metadata for Colour Volume Transform; Application #1', null ],
    'Dolby_Vision_Profiles_and_Levels' => [ null, 'Dolby Vision Profiles and Levels Specification', '//ott.dolby.com/OnDelKits/Dolby_Vision_Online_Delivery_Kit/v2/Documentation/Specs/Visio_Profiles/help_files/index.html' ],
    'Dolby_Vision_Streams_Within_ISOBMFF' => [ null, 'Dolby Vision Streams Within the ISO Base Media File Format Specification', '//ott.dolby.com/OnDelKits/Dolby_Vision_Online_Delivery_Kit/v2/Documentation/Specs/Vision_ISOBMFF/help_files/index.html' ],
    'NSV_Format' => [ 'NSV', 'Description of the Nullsoft Video (NSV) Format', null ],
    'ARD_ZDF_HDF01a' => [ null, 'ARD/ZDF MXF Profile with XDCAM HD422, 1080i/25 and 8 mono AES3 audio tracks', null ],
    'ARD_ZDF_HDF02a' => [ null, 'ARD/ZDF MXF Profile with AVC-I 100, 1080i/25 and 8 mono AES3 audio tracks', null ],
    'ARD_ZDF_SDF01' => [ null, 'ARD/ZDF MXF Profile with D10, 576i/25 and one 8-channel AES3 audio track', null ],
    'ARD_ZDF_SDF02' => [ null, 'ARD/ZDF MXF Profile with DVbased50, 576i/25 and 8 mono AES3 audio tracks', null ],
    'ARD_ZDF_XDF-01' => [ null, 'ARD/ZDF MXF Profile for XAVC Long GOP 50 Mbit/s @ 1080p50', null ],
    'ARD_ZDF_XDF-02' => [ null, 'ARD/ZDF MXF Profile for XAVC Intra (Class 300 CBG) 500 Mbit/s @ 2160p50', null ],
] as $specId => $spec) {
    $GLOBALS['dbSpecs'][$specId] = new Spec(null, $spec[0], $spec[1], false, $spec[2], null, []);
}

// QC.EBU.IO items, known by their identifier (Resources/data/QcEbuIoItems.php, imported from qc.ebu.io)
foreach (require __DIR__.'/../../Resources/data/QcEbuIoItems.php' as $itemId => $item) {
    $GLOBALS['dbSpecs']['QC.EBU.IO']->elements[$itemId] = new Element(htmlspecialchars($item[1]), null, $itemId);
}
ksort($GLOBALS['dbSpecs']['QC.EBU.IO']->elements);

/**
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.UndefinedVariable)
 */
class Specs
{
    /**
     * Families of the specifications, a tab each in the list of the specifications: name => pattern of the identifiers,
     * in the order of the tabs; the other specifications are in the last tab, "Other"
     */
    const FAMILIES = [
        'ARD/ZDF' => '/^ARD_ZDF_/',
        'Dolby' => '/^Dolby_/',
        'EBU' => '/^(EBU_|QC\.EBU\.IO$)/',
        'ETSI' => '/^ETSI_/',
        'IETF' => '/^RFC_/',
        'ISO/IEC' => '/^ISO_IEC_/',
        'ITU' => '/^ITU-[RT]_/',
        'SMPTE' => '/^SMPTE_/',
    ];

    public static function listSpecs()
    {
        global $dbSpecs;

        // In alphabetical order, the numbers by their value (e.g. ISO/IEC 14496-3 before ISO/IEC 14496-12), with a tab per family
        $specIds = array_keys($dbSpecs);
        natcasesort($specIds);
        $list = [];
        $tabs = array_fill_keys(array_keys(self::FAMILIES), []) + [ 'Other' => [] ];
        foreach ($specIds as $specId) {
            // Named by the short name, else by the full name (e.g. the ARD/ZDF profiles)
            $name = $dbSpecs[$specId]->shortName ?: $dbSpecs[$specId]->longName;
            $line = '<a href="Specs/' . $specId . '">' . str_replace('_', ' ', $specId) . '</a>' . ($name ? (': ' . $name) : '');
            $list[] = $line;
            $family = 'Other';
            foreach (self::FAMILIES as $name => $pattern) {
                if (preg_match($pattern, $specId)) {
                    $family = $name;
                    break;
                }
            }
            $tabs[$family][] = $line;
        }
        $tabs = array_map(function ($lines) {
            return [ [ null, $lines ] ];
        }, array_filter($tabs));

        return [ [ 'List of specifications with at least 1 test supported', [ [ null, $list ] ], $tabs ] ];
    }

    public static function listSpecInfo($specId)
    {
        global $dbSpecs;
        
        $spec = $dbSpecs[$specId];
        if (!$spec) {
            return null;
        }

        // Short name
        $data [] = [ 'Short name of the specification', [ [ null, [ str_replace('_', ' ', $specId) . ($spec->shortName ? (' (' . $spec->shortName . ')') : '') ] ] ] ] ;
        
        // Full name
        if ($spec->longName || $spec->latest || $spec->website) {
            $details = '';
            if ($spec->longName) {
                if (!empty($details)) {
                    $details .= '<br>';
                }
                $details .= $spec->longName . '.';
            }
            if ($spec->latest) {
                if (!empty($details)) {
                    $details .= '<br>';
                }
                $details .= 'Latest known version is ' . str_replace('_', ' ', $specId) . $spec->latest . '.';
            }
            if ($spec->website) {
                if (!empty($details)) {
                    $details .= '<br>';
                }
                $details .= 'You can <a href="' . $spec->website . '">' . ($spec->paywall ? 'buy' : 'read') . ' this specification</a>.';
            }
            $data [] = [ 'Full name of the specification', [ [ null, [ $details ] ] ] ] ;
        }
        
        // Abstract
        if ($spec->abstract) {
            $data [] = [ 'Abstract', [ [ null, [ $spec->abstract ] ] ] ] ;
        }
        
        // Elements
        $elementsList = [];
        $qcEbuIoUsed = $specId == "QC.EBU.IO" ? (new ConformanceEbu())->itemsUsed() : [];
        foreach ($spec->elements as $element => $details) {
            $name = $element;
            if ($spec->flags & 1) {
                $name = str_replace('_', ' ', $element);
            }
            if ($specId == "QC.EBU.IO") {
                // Item listed if a conformance message uses it
                if (!in_array((string) $element, $qcEbuIoUsed, true)) {
                    continue;
                }
                $name = $element . ' ' . htmlspecialchars((new ConformanceEbu())->item($element)[0]);
            }
            $elementsList[] = '<a href="' . $specId . '/' . $element . '">' . $name . '</a>';
        }
        if (!empty($elementsList)) {
            $data [] = [ 'List of elements with at least one conformance message', [ [ null, $elementsList ] ] ] ;
        }
       
        // Conformance messages of MediaInfo, with the ones of the checks of the former database
        $messages = array_values(array_unique(array_merge((new Conformance())->specMessages($specId, '../'), (new Checks)->getSpecChecks($specId))));
        if (!empty($messages)) {
            $data [] = [ 'List of conformance messages involving this specification', [ [ null, $messages ] ] ];
        }
        if ($specId == "QC.EBU.IO") {
            $placeOnly = (new ConformanceEbu())->placeOnlyMessages('../');
            if (!empty($placeOnly)) {
                $data [] = [ 'List of conformance messages having no item of their own and no related item', $placeOnly ];
            }
        }

        return $data;
    }

    public static function listElementInfo($specId, $elementId, $urlPrefix)
    {
        global $dbSpecs;
        
        $spec = $dbSpecs[$specId];
        if (!$spec) {
            return null;
        }
        $element = $spec->elements[$elementId];
        if (!$element) {
            return null;
        }

        // Short name
        $shortName = $elementId;
        if ($spec->flags & 1) {
            $shortName = str_replace('_', ' ', $shortName);
        }
        if ($specId == "QC.EBU.IO" && (new ConformanceEbu())->item($element->deepLink)) {
            // Text, not HTML: it is the heading of the page
            $shortName = $element->deepLink . ' ' . (new ConformanceEbu())->item($element->deepLink)[0];
        }
        $data [] = [ 'Name of this element', [ [ null, [ $shortName ] ] ] ] ;

        // Description
        if ($element->description) {
            $data [] = [ 'Description', [ [ null, [ $element->description ] ] ] ] ;
        }

        // Source
        if ($specId =="QC.EBU.IO") {
            $source[] = '<br><a href="' . $spec->website . '/items/' . $element->deepLink . '/">Read more about this card on EBU website...</a>';
        }
        $data [] = [ 'Source', [ [ '<a href="' . $urlPrefix . 'Specs/' . $specId . '">' . str_replace('_', ' ', $specId) . '</a>' . ($spec->shortName ? (' (' . $spec->shortName .')') : ''), $source ] ] ];
       
        // Fields
        foreach ($element->fields as $fieldId => $field) {
            $fieldsList[] = '<a href="' . end(explode('/', $elementId)) . '/' . $fieldId . '">' . $fieldId . '</a>' . ($field ? (': ' . $field->description) : '');
        }
        if (!empty($fieldsList)) {
            $data [] = [ 'List of fields with at least one conformance message', [ [ null, $fieldsList ] ] ] ;
        }

        // Conformance messages of MediaInfo: reported in or related to a QC.EBU.IO item, or the ones of the checks of the former database
        if ($specId == "QC.EBU.IO") {
            return array_merge($data, (new ConformanceEbu())->itemBlocks($element->deepLink, $urlPrefix));
        }
        $messages = (new Checks)->getSpecElementChecks($specId, $elementId, $urlPrefix);
        if (!empty($messages)) {
            $data [] = [ 'List of conformance messages involving this element', [ [ null, $messages ] ] ];
        }
        
        return $data;
    }

    public static function listFieldInfo($specId, $elementId, $fieldId, $urlPrefix)
    {
        global $dbSpecs;
        
        $spec = $dbSpecs[$specId];
        if (!$spec) {
            return null;
        }
        $element = $spec->elements[$elementId];
        if (!$element) {
            // Field does not exist, it may be a element with / in its name, let's try
            return (new Specs)->listElementInfo($specId, $elementId . '/' . $fieldId, $urlPrefix);
        }
        $field = $element->fields[$fieldId];
        if (!$field) {
            // Field does not exist, it may be a element with / in its name, let's try
            return (new Specs)->listElementInfo($specId, $elementId . '/' . $fieldId, $urlPrefix);
        }

        // Short name
        $shortName = $fieldId;
        if ($spec->flags & 1) {
            $shortName = str_replace('_', ' ', $shortName);
        }
        $data [] = [ 'Name of this field', [ [ null, [ $shortName ] ] ] ] ;

        // Description
        if ($field->description) {
            $data [] = [ 'Description', [ [ null, [ $field->description ] ] ] ] ;
        }
       
        // Source
        if ($specId =="QC.EBU.IO") {
            $source[] = '<br><a href="//qc.ebu.io/items/' . $fieldId . '">Read more about this card on EBU website...</a>';
        } else {
            $name = $elementId;
            if ($spec->flags & 1) {
                $name = str_replace('_', ' ', $elementId);
            }
            $source = [ '<a href="' . $urlPrefix . 'Specs/' . $specId . '/' . $elementId . '">' . $name . '</a>' ];
        }
        $data [] = [ 'Source', [ [ '<a href="' . $urlPrefix . 'Specs/' . $specId . '">' . str_replace('_', ' ', $specId) . '</a> (' . $spec->shortName . ')', $source ] ] ];
        
        // Checks
        $checks = (new Checks)->getSpecFieldChecks($specId, $elementId, $fieldId, $urlPrefix);
        if (!empty($checks)) {
            $data [] = [ 'List of conformance messages involving this field', [ [ null, $checks ] ] ];
        }

        return $data;
    }

    public static function getSpecs()
    {
        global $dbSpecs;
        return $dbSpecs;
    }
}
