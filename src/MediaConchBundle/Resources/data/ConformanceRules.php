<?php

// Hand-written rules for the conformance messages of ConformanceList.php (generated from MediaInfoLib):
// formats, specifications and documentation. The catalog has no link to a specification, they come from the rules
// below. The QC.EBU.IO items all come from MediaInfoLib (ConformanceList.php): the item MediaInfo reports a message in
// and the items a message is related to; a change of them is to do there, not here.
//
// A rule is [ regular expression, values ]; the expression is tested on "<identifier> | <field> | <text>"
// of a message, all the matching rules are used.

return [
    // Format (prefix of the identifiers) => [ name, specifications ]
    'formats' => [
        'General' => [ 'All supported formats', [] ],
        'Mxf' => [ 'MXF', [ 'SMPTE_ST_377-1' ] ],
        'DcpAm' => [ 'IMF and DCP Asset Map', [ 'SMPTE_ST_429-9', 'SMPTE_ST_2067-2' ] ],
        'DcpPkl' => [ 'IMF and DCP Packing List', [ 'SMPTE_ST_429-8', 'SMPTE_ST_2067-2' ] ],
        'DcpCpl' => [ 'IMF and DCP Composition Playlist, IMF Output Profile List', [] ],
        'Adm' => [ 'ADM', [ 'ITU-R_BS.2076' ] ],
        'Usac' => [ 'USAC', [ 'ISO_IEC_23003-3' ] ],
        'Aac' => [ 'AAC', [ 'ISO_IEC_14496-3' ] ],
        'Ac3' => [ 'AC-3', [ 'ETSI_TS_102_366' ] ],
        'Mpega' => [ 'MPEG Audio', [] ],
        'DtsUhd' => [ 'DTS-UHD', [] ],
        'SmpteSt0337' => [ 'SMPTE ST 337', [ 'SMPTE_ST_337' ] ],
        'Pcm' => [ 'PCM', [] ],
        'DolbyVision' => [ 'Dolby Vision', [] ],
        'Ffv1' => [ 'FFV1', [ 'RFC_9043' ] ],
        'Avc' => [ 'AVC', [] ],
        'Hevc' => [ 'HEVC', [] ],
        'Av2' => [ 'AV2', [] ],
        'Dirac' => [ 'Dirac', [ 'SMPTE_ST_2042-1' ] ],
        'Jpeg' => [ 'JPEG', [] ],
        'T35' => [ 'ITU-T T.35', [ 'ITU-T_T.35' ] ],
        'Mpeg4' => [ 'MPEG-4', [ 'ISO_IEC_14496-12' ] ],
        'Mk' => [ 'Matroska', [ 'RFC_9559' ] ],
        'Riff' => [ 'RIFF', [] ],
        'Gxf' => [ 'GXF', [ 'SMPTE_ST_360' ] ],
        'Nsv' => [ 'NSV', [] ],
        'Dat' => [ 'DAT', [] ],
        'Tags' => [ 'Tags', [] ],
    ],

    // Specifications named in the text of a message, e.g. "... of SMPTE ST 377-41": text => specification
    'specNames' => [
        '/SMPTE ST 377-41\b/' => 'SMPTE_ST_377-41',
        '/SMPTE ST 377-42\b/' => 'SMPTE_ST_377-42',
        '/SMPTE ST 377-4\b/' => 'SMPTE_ST_377-4',
        '/SMPTE ST 12-1\b/' => 'SMPTE_ST_12-1',
        '/SMPTE ST 2067-21\b/' => 'SMPTE_ST_2067-21',
        '/SMPTE ST 2067-2\b/' => 'SMPTE_ST_2067-2',
        '/SMPTE ST 2131\b|_ST2131\b/' => 'SMPTE_ST_2131',
        '/ISO\/IEC 15444-15\b/' => 'ISO_IEC_15444-15',
        '/ISO\/IEC 15444-1\b/' => 'ISO_IEC_15444-1',
        '/ITU-R BS\.2094\b/' => 'ITU-R_BS.2094',
        '/ITU-R BS\.2051\b/' => 'ITU-R_BS.2051',
        '/AdvSS ?Emission/' => 'ITU-R_BS.2168',
    ],

    // Specifications from the subject of a message
    'specs' => [
        [ '/^Mxf_\w+ \| MXF MCA /', [ 'SMPTE_ST_377-4' ] ],
        [ '/^Mxf_\w+ \| MXF OperationalPattern OPAtom/', [ 'SMPTE_ST_390' ] ],
        [ '/^Mxf_\w+ \| MXF KLV /', [ 'SMPTE_ST_336' ] ],
        [ '/^Mxf_\w+ \| MXF GenericStream/', [ 'SMPTE_ST_410' ] ],
        [ '/^Mxf_\w+ \| MXF (RIFFChunk|ADM_CHNA|ADMChannelMapping|ADMAudioMetadata)/', [ 'SMPTE_ST_2131' ] ],
        [ '/^Mxf_\w+ \| MXF ADMSoundfieldGroupLabelSubDescriptor/', [ 'SMPTE_ST_2067-204' ] ],
        [ '/^Mxf_\w*IAB/', [ 'SMPTE_ST_2098-2' ] ],
        [ '/^Mxf_\w*MGA/', [ 'SMPTE_ST_2127-1' ] ],
        [ '/^Mxf_\w*Jp2k/', [ 'ISO_IEC_15444-1' ] ],
        [ '/^DcpCpl_\w+ \| CPL\b/', [ 'SMPTE_ST_429-7', 'SMPTE_ST_2067-3' ] ],
        [ '/^DcpCpl_\w+ \| OPL\b/', [ 'SMPTE_ST_2067-100' ] ],
        [ '/^Usac_\w+ \| (loudnessInfo|uniDrc|drcInstructions)/', [ 'ISO_IEC_23003-4' ] ],
        [ '/^Mk_\w+ \| EBML\b/', [ 'RFC_8794' ] ],
        [ '/^Mxf_RFC5646/', [ 'RFC_5646' ] ],
        // Levels of the Dolby Vision metadata compared with the video (e.g. Level 6 MaxCLL and MaxFALL, Level 254 CM version)
        [ '/^DolbyVision_Metadata\w*_MismatchVideo /', [ 'Dolby_Vision_Metadata_Levels' ] ],
        // Generic ADM messages (about any element or attribute at any place: the field is a path and the sentence starts with
        // the name, both arguments; and the count of the elements of a type): the same message is used for the constraints of
        // ITU-R BS.2076 and of each profile, the report names the profile adding the constraint
        [ '/^Adm_(\w+ \| \{path\}[^|]* \| \{name\} |ElementCount_(MoreThanMaximum|LessThanMinimum|MoreThanMaximumWithoutCommonDefinitions) )/', [ 'ITU-R_BS.2168', 'EBU_Tech_3392', 'EBU_Tech_3393', 'Dolby_E_ADM_Profile', 'Dolby_Atmos_Master_ADM_Profile' ] ],
    ],

    // Specifications of a group of messages, only for a message having no requirement from one of them: e.g. the messages of
    // the section of the EBU profiles are each checked for one of the profiles or for both, as their requirements say
    'specsWithoutRequirement' => [
        [ '/^Adm_.*\| ADM \(EBU Tech 3392 and EBU Tech 3393 profiles\)$/', [ 'EBU_Tech_3392', 'EBU_Tech_3393' ] ],
    ],

    // Documentation from the problem of a message (last part of the identifier, the longest problem starting it as whole
    // words, e.g. "MissingIn" for "MissingInHeaderPartition"): [ meaning, possible action ]
    'problems' => [
        'Missing' => [
            'An item required by the specification, or needed to read the content, is not in the file.',
            'Fix the tool which created the file so it writes this item, then create the file again.',
        ],
        'Present' => [
            'An item which shall not or should not be there is in the file.',
            'Fix the tool which created the file so it does not write this item, then create the file again.',
        ],
        'Empty' => [
            'The item is in the file but has no content, a content is expected.',
            'Fix the tool which created the file so it fills this item, then create the file again.',
        ],
        'NotPermitted' => [
            'The value or the item is not one of those the specification permits there.',
            'Fix the tool which created the file so it uses a permitted value, then create the file again.',
        ],
        'Reserved' => [
            'The value is reserved by the specification: either the file is wrong, or it uses a version of the specification more recent than the one known by the checker.',
            'Check the version of the specification the file is made for, and update the checker if the value is defined in a more recent version; else fix the tool which created the file.',
        ],
        'Forbidden' => [
            'The value is explicitly forbidden by the specification.',
            'Fix the tool which created the file so it does not use this value, then create the file again.',
        ],
        'Malformed' => [
            'The item can not be read as the specification describes it: its syntax, its size or its content is wrong, or the file is truncated or corrupted.',
            'Check the file is complete (transfer, storage), else fix the tool which created the file, then create the file again.',
        ],
        'Mismatch' => [
            'Two values which shall be coherent are different, e.g. a value in the container and the same value in the content, or two items describing the same thing.',
            'Find which of the two values is the right one, fix the tool which wrote the other one, then create the file again.',
        ],
        'NotConstant' => [
            'A value which shall be the same in all the items, or during the whole stream, changes.',
            'Fix the tool which created the file so the value is kept the same, then create the file again.',
        ],
        'MoreThan' => [
            'A value, a size or a count is over the limit of the specification, or over what the file can contain.',
            'Fix the tool which created the file so the limit is met, then create the file again.',
        ],
        'LessThan' => [
            'A value, a size or a count is under the minimum of the specification, or under what is needed, e.g. a truncated file.',
            'Check the file is complete (transfer, storage), else fix the tool which created the file, then create the file again.',
        ],
        'Duplicate' => [
            'An item which shall be there once is there several times, or a value which shall be unique is used several times.',
            'Fix the tool which created the file so the item or the value is unique, then create the file again.',
        ],
        'NotReferenced' => [
            'The item is in the file but nothing refers to it, so it is not used.',
            'Fix the tool which created the file so it writes the reference or does not write the item, then create the file again.',
        ],
        'NotExpected' => [
            'The value or the item is not what is expected there, e.g. not in a controlled vocabulary or not in this version of the specification.',
            'Check the value is intended, else fix the tool which created the file, then create the file again.',
        ],
        'NotSupported' => [
            'The checker does not support this part of the specification, so the checks of this part are not done.',
            'Nothing is known to be wrong in the file; update the checker if a more recent version supports this part.',
        ],
        'NotRecommended' => [
            'The file does not follow a recommendation of the specification, it may not work with all the implementations.',
            'Follow the recommendation when creating the file, for a better interoperability.',
        ],
        'NotParsed' => [
            'A part of the file is not read by the checker, so the checks of this part are not done.',
            'Nothing is known to be wrong in this part; see the other messages for the reason, if any.',
        ],
        'Lost' => [
            'The checker does not find the next item where it shall be: data is missing, corrupted or not part of the format.',
            'Check the file is complete (transfer, storage), else create the file again.',
        ],
        'Wrong' => [
            'The value or the item is not the one the specification requires there.',
            'Fix the tool which created the file so it writes the required value, then create the file again.',
        ],
        // Problems about the place of an item, more precise than the problem they start with (e.g. the item may be in the
        // file, but somewhere else)
        'MissingIn' => [
            'An item which the specification requires or recommends in a given place is not there: it is not present at all, or it is somewhere else.',
            'Fix the tool which created the file so it writes this item where the specification requires or recommends it, then create the file again.',
        ],
        'MissingAt' => [
            'An item which the specification requires or recommends in a given place is not there: it is not present at all, or it is somewhere else.',
            'Fix the tool which created the file so it writes this item where the specification requires or recommends it, then create the file again.',
        ],
        'PresentIn' => [
            'An item is in a place where it shall not or should not be.',
            'Fix the tool which created the file so it does not write this item there, then create the file again.',
        ],
        'WrongLocation' => [
            'An item is not where the specification requires it (e.g. it is in another part of the file or in another order), or it is also somewhere else.',
            'Fix the tool which created the file so it writes this item at the place the specification requires, and only at the places it permits, then create the file again.',
        ],
        'WrongPosition' => [
            'An item is not where the specification requires it (e.g. it is in another part of the file or in another order), or it is also somewhere else.',
            'Fix the tool which created the file so it writes this item at the place the specification requires, and only at the places it permits, then create the file again.',
        ],
    ],

    // Sponsors of the development of the checks:
    // identifier in the URL => [ name, website, rules on the subject of a message, messages ];
    // a message without sponsor is shown as sponsored by "Anonymous"
    'sponsors' => [
        'Dolby' => [
            'Dolby',
            '//www.dolby.com',
            [],
            // ADM: Dolby E profile and AdvSS Emission profile
            [
            'Adm_AttributeNumber_Malformed', 'Adm_AttributeNumber_NotPermitted',
            'Adm_AttributeNumber_NotPermittedRange', 'Adm_ElementNumber_Malformed', 'Adm_ElementNumber_NotPermitted',
            'Adm_ElementNumber_NotPermittedRange', 'Adm_ElementNumber_NotPermittedList',
            'Adm_ElementValue_NotRecommendedLength', 'Adm_integratedLoudness_Missing', 'Adm_ProgrammeName_Malformed',
            'Adm_ContentName_Malformed', 'Adm_audioObjectIDRefwwww_MismatchAudioContentID',
            'Adm_ObjectName_Malformed', 'Adm_AttributeValue_MismatchFrameFormatStart', 'Adm_AttributeValue_WrongNot0',
            'Adm_AttributeValue_NotPermittedDuration', 'Adm_AttributeValue_MismatchPreviousBlock',
            'Adm_cartesian_NotConstant', 'Adm_gain_NotPermitted', 'Adm_gainAttribute_NotPermitted',
            'Adm_coefficient_Duplicate', 'Adm_AttributeValue_MismatchFrameFormatEnd', 'Adm_profile_Duplicate',
            'Adm_ElementValueLength_MoreThan32', 'Adm_numIDs_MismatchNumTracks', 'Adm_profileLevel_MoreThan2',
            'Adm_profile_NotPermitted', 'Adm_profileName_NotPermitted', 'Adm_profileLevel_NotPermitted',
            'Adm_profile_MissingInFrameHeader', 'Adm_profile_MissingInAudioFormatExtended',
            'Adm_AdvSSEmissionProfile_Missing', 'Adm_ElementCount_LessThanMinimum',
            'Adm_audioTrackUIDRefCount_NotPermitted', 'Adm_audioTrackCount_NotPermitted',
            'Adm_metadataSegmentKind_NotPermittedSeveral', 'Adm_ElementCount_MoreThan8',
            'Adm_metadataSegment_NotPermittedSeveral', 'Adm_Item_Missing', 'Adm_version_NotPermitted',
            'Adm_audioProgrammeElementCount_MoreThanMaximum', 'Adm_audioProgrammeIDwwww_NotPermitted',
            'Adm_audioContentElementCount_MoreThanMaximum', 'Adm_audioObjectElementCount_MoreThanMaximum',
            'Adm_positionOffset_NotPermittedNotTopLevel', 'Adm_alternativeValueSet_NotPermittedNotTopLevel',
            'Adm_audioObjectIDwwww_NotPermitted', 'Adm_coefficient_MissingInInputPackFormat',
            'Adm_outputChannelFormatIDRef_MissingInOutputPackFormat', 'Adm_outputPackFormatIDRef_DuplicateOfInput',
            'Adm_inputPackFormatIDRef_NotPermitted', 'Adm_outputPackFormatIDRef_NotPermitted',
            'Adm_audioPackFormat_NotReferenced', 'Adm_audioChannelFormatIDRefCount_MoreThan24',
            'Adm_audioChannelFormat_NotPermittedReferenceCount', 'Adm_audioTrackUID_NotPermittedUseCount',
            'Adm_audioChannelFormatIDRefyyyy_NotPermittedEither', 'Adm_audioPackFormatIDRefyyyy_NotPermittedEither',
            'Adm_UIDvvvvvvvv_NotPermittedDolbyE', 'Adm_audioChannelFormatIDRefyyyy_NotPermitted',
            'Adm_audioChannelFormatIDRefxxxx_NotPermitted', 'Adm_audioPackFormatIDRefyyyy_NotPermitted',
            'Adm_audioPackFormatIDRefxxxx_NotPermitted',
            'Adm_numIDs_MoreThanAudioTrackUIDCount', 'Adm_AttributeValue_NotPermitted',
            'Adm_ElementValue_NotPermitted',
            ],
        ],
        'EBU' => [
            'EBU',
            '//tech.ebu.ch',
            [ '/^Adm_.*\\| ADM \\(EBU Tech 3392 and EBU Tech 3393 profiles\\)$/' ],
            [],
        ],
        'Oesterreichische_Mediathek' => [
            'Österreichische Mediathek',
            '//www.mediathek.at',
            [
                // Basic detection of potentially corrupted files: synchronization (lost in MPEG-PS, MPEG-TS and MPEG
                // Audio), malformed bitstreams, sizes of the boxes, elements and files, values more than what their
                // element can contain, durations less than expected
                '/^General_(Synchronization|ElementSize|ElementValue|FileSize|Duration|Bitstream)_/',
                // AVC/H.264 and AAC in MP4/MOV, HEVC in MP4, AVI/WAV, MPEG-PS, MPEG-TS, raw MPEG Audio including MP3
                // (MPEG-PS and MPEG-TS have no message of their own yet: their checks are the ones of synchronization
                // and file size above)
                '/^(Avc|Aac|Mpeg4|Hevc|Riff|MpegPs|MpegTs|Mpega)_/',
            ],
            [],
        ],
        'PREFORMA' => [
            'PREFORMA project',
            '//cordis.europa.eu/project/id/619568',
            // Matroska, FFV1 and FLAC
            [ '/^(Mk|Ffv1|Flac)_/' ],
            [],
        ],
    ],

    // Severities: what the level of a message means
    // Checks of the former database (/Checks/<number>) => messages of the catalog checking the same thing, the first one
    // is the page the former page is redirected to. The former checks had one generic sentence for several messages
    'legacy' => [
        1 => [ 'Usac_usacIndependencyFlag_MismatchStssSbgp' ],
        2 => [ 'Usac_usacIndependencyFlag_Wrong0InAudioPreRoll' ],
        3 => [ 'Aac_AudioSampleEntrySamplerate_MismatchSamplingFrequency' ],
        4 => [ 'Usac_usacIndependencyFlag_MismatchStssSbgp' ],
        5 => [ 'Usac_samplingFrequency_MismatchUsacSamplingFrequency', 'Usac_samplingFrequency_MismatchUsacSamplingFrequencyIndex', 'Usac_SampleDuration_Mismatch' ],
        6 => [ 'Usac_AudioPreRoll_MissingWithoutSbgp' ],
        7 => [ 'Usac_auLen_NotPermitted0' ],
        8 => [ 'Usac_configLen_NotRecommended0' ],
        9 => [ 'Usac_Bitstream_Malformed' ],
        10 => [ 'Usac_ExtraBytes_Present' ],
        11 => [ 'Usac_ExtraZeroBytes_Present' ],
        12 => [ 'Usac_AudioPreRoll_NotPermittedInAudioPreRoll' ],
        13 => [ 'Usac_numPreRollFrames_MoreThanRecommended', 'Usac_numPreRollFrames_MoreThanRecommendedSbr', 'Usac_numPreRollFrames_MoreThanRecommendedNoSbr', 'Usac_numPreRollFrames_LessThanRecommendedHarmonicSbr', 'Usac_numPreRollFrames_LessThanRecommendedSbr', 'Usac_numPreRollFrames_LessThanRecommendedNoSbr' ],
        14 => [ 'Usac_usacIndependencyFlag_MismatchStssSbgp' ],
        15 => [ 'Usac_usacIndependencyFlag_MismatchStss' ],
        16 => [ 'Usac_usacIndependencyFlag_MismatchSbgp' ],
        17 => [ 'Usac_usacIndependencyFlag_Wrong0InFirstFrame' ],
        18 => [ 'Usac_AudioPreRoll_MissingInFirstFrame' ],
        19 => [ 'Usac_AudioPreRoll_PresentWithoutStss' ],
        20 => [ 'Usac_AudioPreRoll_PresentWithSbgp' ],
        21 => [ 'Usac_AudioPreRoll_MissingWithStss' ],
        22 => [ 'Usac_AudioPreRoll_MissingWithoutSbgp' ],
        23 => [ 'Usac_AudioPreRollUsacExtElementConfigLength_Wrong' ],
        24 => [ 'Usac_AudioPreRollUsacExtElementDefaultLengthPresent_Wrong' ],
        25 => [ 'Usac_AudioPreRollUsacExtElementPayloadFrag_Wrong' ],
        26 => [ 'Usac_AudioPreRoll_WrongPosition' ],
        27 => [ 'Usac_AudioPreRollUsacExtElementUseDefaultLength_Wrong' ],
        28 => [ 'Usac_numPreRollFrames_MoreThanRequired' ],
        29 => [ 'Usac_roll_distance_Wrong' ],
        30 => [ 'Usac_numPreRollFrames_MoreThanRequired' ],
        31 => [ 'Usac_ProfileLevel_NotPermittedSamplingFrequency', 'Usac_ProfileLevel_NotPermittedNumOutChannels', 'Usac_ProfileLevel_NotPermittedChannelConfigurationIndex', 'Aac_ProfileLevel_NotPermittedAudioObjectType', 'Aac_objectTypeIndication_NotPermittedAudioObjectType' ],
        32 => [ 'Usac_channelConfigurationIndex_MismatchElementOrder' ],
        33 => [ 'Usac_channelConfiguration_MismatchChannelConfigurationIndex', 'Usac_channelConfigurationIndex_MismatchChannelMapping' ],
        34 => [ 'Usac_channelConfigurationIndex_Reserved', 'Usac_usacSamplingFrequencyIndex_Reserved', 'Usac_coreSbrFrameLengthIndex_Reserved', 'Usac_AudioSpecificConfigCoreSbrFrameLengthIndex_Reserved' ],
        35 => [ 'Usac_usacSamplingFrequency_NotRecommended' ],
        36 => [ 'Usac_channelConfigurationIndex_NotRecommendedOtherIndex' ],
        37 => [ 'Usac_numOutChannels_MismatchBaseChannelCount', 'Usac_usacSamplingFrequency_MismatchBsSampleRate' ],
        38 => [ 'Usac_loudnessInfo_DuplicateNotRecommended' ],
        39 => [ 'Usac_loudnessInfoSet_NotRecommendedMixOfVersions' ],
        40 => [ 'Usac_loudnessInfoCount_NotPermitted0' ],
        41 => [ 'Usac_loudnessInfoSet_Missing' ],
        42 => [ 'Usac_drcSetEffect_MissingInAllDRC' ],
        44 => [ 'Usac_UsacExtElementConfig_DuplicateNotRecommended', 'Usac_loudnessInfoSet_DuplicateNotRecommended' ],
        45 => [ 'Usac_UsacSbrData_Malformed', 'Usac_arithDataLev_Malformed', 'Usac_acSpectralData_Malformed', 'Usac_EnvelopeReshapeHuff_Malformed' ],
        46 => [ 'Usac_methodDefinition_DuplicateNotRecommended' ],
        47 => [ 'Usac_measurementSystem_Reserved', 'Usac_measurementSystem_ReservedNamed' ],
        48 => [ 'Usac_DefaultLoudnessInfoLoudness_Missing' ],
        49 => [ 'Usac_uniDrcConfigVersion0_NotPermitted' ],
        50 => [ 'Usac_numOutChannels_MismatchElementSequence' ],
        51 => [ 'Usac_numOutChannels_NotRecommendedElementSequence' ],
        52 => [ 'Usac_numOutChannels_NotRecommendedPartialCPE' ],
        53 => [ 'Usac_ProfileLevel_NotPermittedElementSequence' ],
        54 => [ 'Usac_UsacLfeElement_NotSupported' ],
        55 => [ 'Usac_fill_byte_NotExpected' ],
        56 => [ 'Usac_ProfileLevel_NotRecommendedChannelLayout' ],
        57 => [ 'Usac_channelConfigurationIndex_NotRecommended0' ],
        58 => [ 'Usac_bsOutputChannelPos_Duplicate' ],
        59 => [ 'Mpeg4_track_ID_Duplicate' ],
        60 => [ 'Usac_sbgp_MissingForIndependentFrame' ],
        61 => [ 'Adm_Attribute_NotExpected' ],
        62 => [ 'Adm_Element_NotExpected' ],
        63 => [ 'Adm_Attribute_Missing' ],
        64 => [ 'Adm_Attribute_Present' ],
        65 => [ 'Adm_Element_Missing' ],
        66 => [ 'Adm_Element_Present' ],
        67 => [ 'Adm_frequency_NotRecommended' ],
        68 => [ 'Adm_SubelementCount_MoreThanMaximum', 'Adm_SubelementCount_LessThanMinimum', 'Adm_SubelementCount_MoreThan1' ],
        69 => [ 'Adm_ElementValue_NotPermitted', 'Adm_AttributeValue_NotPermitted' ],
        70 => [ 'Adm_ElementCount_MoreThanMaximum', 'Adm_ElementCount_LessThanMinimum' ],
        71 => [ 'Adm_IDRef_Mismatch' ],
        72 => [ 'Adm_ID_Duplicate' ],
        73 => [ 'Adm_IDyyyy_MismatchLabel', 'Adm_IDyyyy_MismatchDefinition' ],
        74 => [ 'Adm_audioBlockFormatIDyyyyxxxx_Mismatch' ],
        75 => [ 'Adm_IDRefyyyyxxxx_MismatchID' ],
        76 => [ 'Adm_IDRefyyyyxxxx_MismatchID' ],
        77 => [ 'Adm_AttributeValue_Malformed', 'Adm_ID_MalformedForm' ],
        78 => [ 'Adm_Label_NotExpected', 'Adm_Definition_NotExpected' ],
        79 => [ 'Adm_Label_MismatchDefinition', 'Adm_Definition_MismatchLabel' ],
        80 => [ 'Adm_AttributeValue_NotPermitted', 'Adm_AttributeValue_NotPermittedExpected' ],
        81 => [ 'Adm_audioChannelFormatIDRefOrder_NotPermitted' ],
        82 => [ 'Adm_AttributeValue_NotRecommendedLength' ],
        83 => [ 'Adm_Attribute_Empty' ],
        84 => [ 'Adm_Attribute_Empty' ],
        85 => [ 'Adm_positionXYZ_MismatchSpeakerLabel' ],
        86 => [ 'Adm_widthHeightDepth_MissingOne' ],
        87 => [ 'Adm_widthHeightDepth_Mismatch' ],
    ],
    // Specifications adding a constraint, named in the text of a message of a report ("additional constraint from <name>",
    // the name may be followed by a version), as MediaInfoLib writes them: beginning of the name => specifications, the first
    // one being the specification named (the longest beginning is used)
    'constraints' => [
        // ADM profiles (File_Adm.cpp)
        'Dolby Atmos Master ADM Profile' => [ 'Dolby_Atmos_Master_ADM_Profile' ],
        'AdvSS Emission' => [ 'ITU-R_BS.2168' ],
        'Dolby E Profile for emission' => [ 'Dolby_E_ADM_Profile' ],
        'EBU Tech 3392' => [ 'EBU_Tech_3392' ],
        'EBU Tech 3393' => [ 'EBU_Tech_3393' ],
        // IMF (File_Mxf.cpp, File_DcpCpl.cpp): the checks of the core constraints, of an application and of a plug-in
        // include the ones of the track files of SMPTE ST 2067-5
        'SMPTE ST 2067-2' => [ 'SMPTE_ST_2067-2', 'SMPTE_ST_2067-5' ],
        'SMPTE ST 2067-5' => [ 'SMPTE_ST_2067-5' ],
        'SMPTE ST 2067-21' => [ 'SMPTE_ST_2067-21', 'SMPTE_ST_2067-5' ],
        'SMPTE ST 2067-50' => [ 'SMPTE_ST_2067-50', 'SMPTE_ST_2067-5' ],
        'SMPTE ST 2067-201' => [ 'SMPTE_ST_2067-201', 'SMPTE_ST_2067-5' ],
        'SMPTE ST 2067-202' => [ 'SMPTE_ST_2067-202', 'SMPTE_ST_2067-5' ],
        'SMPTE ST 2067-203' => [ 'SMPTE_ST_2067-203', 'SMPTE_ST_2067-5' ],
        'SMPTE ST 2067-204' => [ 'SMPTE_ST_2067-204', 'SMPTE_ST_2067-5' ],
        // ARD/ZDF profiles (File_Mxf.cpp, e.g. "ARD_ZDF_HDF-01a"): a requirement may be about several profiles, it is filed
        // under one of them and names the profiles it is about (only the ones about the profile named are kept); the
        // profiles HDF-03a and HDF-03b have no document of their own here, their requirements are with HDF-02
        'ARD_ZDF_HDF-01' => [ 'ARD_ZDF_HDF01a', 'ARD_ZDF_HDF02a', 'ARD_ZDF_SDF01', 'ARD_ZDF_SDF02', 'ARD_ZDF_XDF-01', 'ARD_ZDF_XDF-02' ],
        'ARD_ZDF_HDF-02' => [ 'ARD_ZDF_HDF02a', 'ARD_ZDF_HDF01a', 'ARD_ZDF_SDF01', 'ARD_ZDF_SDF02', 'ARD_ZDF_XDF-01', 'ARD_ZDF_XDF-02' ],
        'ARD_ZDF_HDF-03' => [ 'ARD_ZDF_HDF02a', 'ARD_ZDF_HDF01a', 'ARD_ZDF_SDF01', 'ARD_ZDF_SDF02', 'ARD_ZDF_XDF-01', 'ARD_ZDF_XDF-02' ],
        'ARD_ZDF_SDF-01' => [ 'ARD_ZDF_SDF01', 'ARD_ZDF_HDF01a', 'ARD_ZDF_HDF02a', 'ARD_ZDF_SDF02', 'ARD_ZDF_XDF-01', 'ARD_ZDF_XDF-02' ],
        'ARD_ZDF_SDF-02' => [ 'ARD_ZDF_SDF02', 'ARD_ZDF_HDF01a', 'ARD_ZDF_HDF02a', 'ARD_ZDF_SDF01', 'ARD_ZDF_XDF-01', 'ARD_ZDF_XDF-02' ],
        'ARD_ZDF_XDF-01' => [ 'ARD_ZDF_XDF-01', 'ARD_ZDF_HDF01a', 'ARD_ZDF_HDF02a', 'ARD_ZDF_SDF01', 'ARD_ZDF_SDF02', 'ARD_ZDF_XDF-02' ],
        'ARD_ZDF_XDF-02' => [ 'ARD_ZDF_XDF-02', 'ARD_ZDF_HDF01a', 'ARD_ZDF_HDF02a', 'ARD_ZDF_SDF01', 'ARD_ZDF_SDF02', 'ARD_ZDF_XDF-01' ],
    ],
    // Specifications only adding constraints (profiles, applications), not used for a message of a report whose text does
    // not name them; without requirement for the constraint named, the specification is shown alone
    'constraintsOnly' => [
        'Dolby_Atmos_Master_ADM_Profile', 'ITU-R_BS.2168', 'Dolby_E_ADM_Profile', 'EBU_Tech_3392', 'EBU_Tech_3393',
        'SMPTE_ST_2067-21', 'SMPTE_ST_2067-50', 'SMPTE_ST_2067-201', 'SMPTE_ST_2067-202', 'SMPTE_ST_2067-203', 'SMPTE_ST_2067-204',
        'ARD_ZDF_HDF01a', 'ARD_ZDF_HDF02a', 'ARD_ZDF_SDF01', 'ARD_ZDF_SDF02', 'ARD_ZDF_XDF-01', 'ARD_ZDF_XDF-02',
    ],
    'severities' => [
        'Error' => 'A requirement of the specification ("shall") is not met.',
        'Warning' => 'A recommendation of the specification ("should") is not met, or the content is suspicious.',
        'Info' => 'Useful for the check but not a problem by itself.',
    ],
];
