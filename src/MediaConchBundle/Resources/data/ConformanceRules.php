<?php

// Hand-written rules for the conformance messages of ConformanceList.php (generated from MediaInfoLib):
// formats, specifications, QC.EBU.IO items and documentation. The catalog has no link to a specification, they come
// from the rules below. The QC.EBU.IO item MediaInfo reports a message in comes from MediaInfoLib (ConformanceList.php);
// the items of the rules below are the items a message is related to, for documentation.
//
// A rule is [ regular expression, values ]; the expression is tested on "<identifier> | <field> | <text>"
// of a message, all the matching rules are used.

return [
    // Format (prefix of the identifiers) => [ name, specifications, QC.EBU.IO items ]
    'formats' => [
        'General' => [ 'All supported formats', [], [] ],
        'Mxf' => [ 'MXF', [ 'SMPTE_ST_377-1' ], [ '0020W' ] ],
        'DcpAm' => [ 'IMF and DCP Asset Map', [ 'SMPTE_ST_429-9', 'SMPTE_ST_2067-2' ], [ '0402W' ] ],
        'DcpPkl' => [ 'IMF and DCP Packing List', [ 'SMPTE_ST_429-8', 'SMPTE_ST_2067-2' ], [ '0404W' ] ],
        'DcpCpl' => [ 'IMF and DCP Composition Playlist, IMF Output Profile List', [], [] ],
        'Adm' => [ 'ADM', [ 'ITU-R_BS.2076' ], [] ],
        'Usac' => [ 'USAC', [ 'ISO_IEC_23003-3' ], [ '0006F' ] ],
        'Aac' => [ 'AAC', [ 'ISO_IEC_14496-3' ], [ '0006F' ] ],
        'Ac3' => [ 'AC-3', [ 'ETSI_TS_102_366' ], [ '0006F' ] ],
        'Mpega' => [ 'MPEG Audio', [], [ '0006F' ] ],
        'DtsUhd' => [ 'DTS-UHD', [], [ '0006F' ] ],
        'SmpteSt0337' => [ 'SMPTE ST 337', [ 'SMPTE_ST_337' ], [ '0006F' ] ],
        'Pcm' => [ 'PCM', [], [] ],
        'DolbyVision' => [ 'Dolby Vision', [], [] ],
        'Ffv1' => [ 'FFV1', [ 'RFC_9043' ], [ '0036F' ] ],
        'Avc' => [ 'AVC', [], [ '0036F' ] ],
        'Hevc' => [ 'HEVC', [], [ '0036F' ] ],
        'Av2' => [ 'AV2', [], [ '0036F' ] ],
        'Dirac' => [ 'Dirac', [ 'SMPTE_ST_2042-1' ], [ '0036F' ] ],
        'Jpeg' => [ 'JPEG', [], [ '0036F' ] ],
        'T35' => [ 'ITU-T T.35', [ 'ITU-T_T.35' ], [] ],
        'Mpeg4' => [ 'MPEG-4', [ 'ISO_IEC_14496-12' ], [ '0020W' ] ],
        'Mk' => [ 'Matroska', [ 'RFC_9559' ], [ '0020W' ] ],
        'Riff' => [ 'RIFF', [], [ '0020W' ] ],
        'Gxf' => [ 'GXF', [ 'SMPTE_ST_360' ], [ '0020W' ] ],
        'Nsv' => [ 'NSV', [], [ '0020W' ] ],
        'Dat' => [ 'DAT', [], [] ],
        'Tags' => [ 'Tags', [], [] ],
    ],

    // Specifications named in the text of a message, e.g. "... of SMPTE ST 377-41": text => specification
    'specNames' => [
        '/SMPTE ST 377-41\b/' => 'SMPTE_ST_377-41',
        '/SMPTE ST 377-42\b/' => 'SMPTE_ST_377-42',
        '/SMPTE ST 377-4\b/' => 'SMPTE_ST_377-4',
        '/SMPTE ST 377-1\b/' => 'SMPTE_ST_377-1',
        '/SMPTE ST 379-2\b/' => 'SMPTE_ST_379-2',
        '/SMPTE ST 337\b/' => 'SMPTE_ST_337',
        '/SMPTE ST 12-1\b/' => 'SMPTE_ST_12-1',
        '/SMPTE ST 2067-204\b/' => 'SMPTE_ST_2067-204',
        '/SMPTE ST 2067-21\b/' => 'SMPTE_ST_2067-21',
        '/SMPTE ST 2067-2\b/' => 'SMPTE_ST_2067-2',
        '/SMPTE ST 2131\b|_ST2131\b/' => 'SMPTE_ST_2131',
        '/ISO\/IEC 23003-3\b/' => 'ISO_IEC_23003-3',
        '/ISO\/IEC 15444-15\b/' => 'ISO_IEC_15444-15',
        '/ISO\/IEC 15444-1\b/' => 'ISO_IEC_15444-1',
        '/ITU-R BS\.2094\b/' => 'ITU-R_BS.2094',
        '/ITU-R BS\.2051\b/' => 'ITU-R_BS.2051',
        '/ITU-T T\.35\b/' => 'ITU-T_T.35',
        '/RFC ?5646\b/' => 'RFC_5646',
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
        [ '/^Adm_.*\| ADM \(EBU Tech 3392 and EBU Tech 3393 profiles\)$/', [ 'EBU_Tech_3392', 'EBU_Tech_3393' ] ],
    ],

    // QC.EBU.IO items from the subject of a message, in addition to the ones of the format
    'ebu' => [
        // MXF structure
        [ '/^Mxf_\w+ \| MXF KLV /', [ '0011W' ] ],
        [ '/^Mxf_\w+ \| MXF PartitionPack/', [ '0063W' ] ],
        [ '/^Mxf_\w*KAGSize/', [ '0151W' ] ],
        [ '/^Mxf_\w+ \| MXF RandomIndexPack/', [ '0118W' ] ],
        [ '/^Mxf_\w+ \| MXF IndexTableSegment|^Mxf_Index(Table|Entry|Segment)/', [ '0064W' ] ],
        [ '/^Mxf_\w*IndexEditRate/', [ '0201W' ] ],
        [ '/^Mxf_\w+ \| MXF OperationalPattern|^Mxf_OperationalPattern/', [ '0025W' ] ],
        [ '/^Mxf_\w+ \| MXF MCA |^Mxf_\w*ChannelAssignment/', [ '0160W' ] ],
        [ '/^Mxf_\w*RFC5646|^Mxf_\w*SpokenLanguage/', [ '0094W' ] ],
        [ '/^Mxf_\w*EssenceContainer/', [ '0212W' ] ],
        [ '/^Mxf_\w*(File|Picture|Sound|Data|CDCI|RGBA|Wave|AES3|VBI|ANC|Essence)\w*Descriptor/', [ '0157W' ] ],
        [ '/^Mxf_\w*(PackageUID|UMID)/', [ '0058W' ] ],
        [ '/^Mxf_\w*SystemItem/', [ '0152W' ] ],
        [ '/^Mxf_\w*(Timecode|TimeCode)/', [ '0026W' ] ],
        [ '/^Mxf_(Track)?EditRate/', [ '0211W' ] ],
        [ '/^Mxf_\w*MaterialPackage/', [ '0029W' ] ],
        [ '/^Mxf_\w*SourcePackage/', [ '0030W' ] ],
        [ '/^Mxf_\w*(DescriptiveMetadata|DMS)/', [ '0097W' ] ],
        [ '/^Mxf_\w+ \| Crosscheck AdmProfile|^Mxf_\w*AdmProfile/', [ '0180W' ] ],
        // MXF essence descriptors
        [ '/^Mxf_QuantizationBits/', [ '0003W' ] ],
        [ '/^Mxf_(Audio)?SamplingRate/', [ '0013W' ] ],
        [ '/^Mxf_ChannelCount/', [ '0004W' ] ],
        [ '/^Mxf_FrameLayout/', [ '0214W' ] ],
        [ '/^Mxf_TransferCharacteristic/', [ '0215W' ] ],
        [ '/^Mxf_(ColorPrimaries|CodingEquations)/', [ '0083W' ] ],
        [ '/^Mxf_AspectRatio/', [ '0069W' ] ],
        [ '/^Mxf_Stored(Width|Height)/', [ '0070W' ] ],
        [ '/^Mxf_Sampled(Width|Height)/', [ '0163W' ] ],
        [ '/^Mxf_Display(Width|Height)/', [ '0043W' ] ],
        [ '/^Mxf_VideoLineMap/', [ '0159W' ] ],
        [ '/^Mxf_ComponentDepth/', [ '0032W' ] ],
        [ '/^Mxf_HorizontalSubsampling/', [ '0222W' ] ],
        [ '/^Mxf_VerticalSubsampling/', [ '0223W' ] ],
        [ '/^Mxf_BlackRefLevel/', [ '0219W' ] ],
        [ '/^Mxf_WhiteRefLevel/', [ '0220W' ] ],
        [ '/^Mxf_ColorRange/', [ '0221W' ] ],
        [ '/^Mxf_ColorSiting/', [ '0217W' ] ],
        [ '/^Mxf_PaddingBits/', [ '0218W' ] ],
        [ '/^Mxf_ImageStartOffset/', [ '0216W' ] ],
        [ '/^Mxf_ImageEndOffset/', [ '0237W' ] ],
        [ '/^Mxf_SignalStandard/', [ '0162W' ] ],
        [ '/^Mxf_BlockAlign/', [ '0234W' ] ],
        [ '/^Mxf_AvgBps/', [ '0235W' ] ],
        [ '/^Mxf_ChannelStatusMode/', [ '0236W' ] ],
        [ '/^Mxf_FixedChannelStatusData/', [ '0146W' ] ],
        [ '/^Mxf_SoundEssenceCoding/', [ '0230W' ] ],
        [ '/^Mxf_PictureEssenceCoding/', [ '0105W' ] ],
        [ '/^Mxf_\w*(Jp2k|VideoBitstream|VideoPicTimingSEI)/', [ '0036F' ] ],
        // IMF and DCP
        [ '/^DcpCpl_\w+ \| CPL\b/', [ '0405W' ] ],
        [ '/^DcpCpl_ApplicationIdentification/', [ '0443W', '0408W' ] ],
        [ '/^DcpCpl_EssenceDescriptor/', [ '0409W' ] ],
        [ '/^DcpCpl_EditRate/', [ '0447W' ] ],
        [ '/^DcpCpl_ContentTitle/', [ '0435W' ] ],
        [ '/^DcpCpl_ContentOriginator/', [ '0436W' ] ],
        [ '/^DcpCpl_ContentKind/', [ '0439W' ] ],
        [ '/^DcpCpl_Issuer/', [ '0438W' ] ],
        [ '/^DcpCpl_Creator/', [ '0434W' ] ],
        [ '/^DcpCpl_LocaleList/', [ '0440W' ] ],
        [ '/^DcpPkl_\w*Hash/', [ '0418W' ] ],
        [ '/^DcpPkl_\w*Size/', [ '0417W' ] ],
        [ '/^Dcp(Pkl|Cpl)_\w*MismatchAssetMap/', [ '0410X' ] ],
        // ADM
        // ADM Profile & Level (0180F) and the ADM element counts (0181F to 0187F, 0229F) come from MediaInfoLib (ConformanceList.php)
        // Other formats
        [ '/^Gxf_\w+ \| TimeAddress/', [ '0026W' ] ],
    ],

    // Documentation from the problem of a message (last part of the identifier): [ meaning, possible action ]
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
            'Adm_metadataSegment_NotPermittedSeveral', 'Adm_Item_Missing', 'Adm_Version_NotPermitted',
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
            'Adm_numIDs_LessThanAudioTrackUIDCount', 'Adm_AttributeValue_NotPermitted',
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
            // Synchronization, malformed bitstreams and sizes of the boxes, elements and files
            [ '/^General_(Synchronization|ElementSize|FileSize|Bitstream)_/' ],
            [],
        ],
    ],

    // Severities: what the level of a message means
    'severities' => [
        'Error' => 'A requirement of the specification ("shall") is not met.',
        'Warning' => 'A recommendation of the specification ("should") is not met, or the content is suspicious.',
        'Info' => 'Useful for the check but not a problem by itself.',
    ],
];
