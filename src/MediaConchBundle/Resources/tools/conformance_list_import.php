<?php

/*
 * Import of the catalog of the conformance messages of MediaInfoLib.
 *
 * Usage:
 *   php src/MediaConchBundle/Resources/tools/conformance_list_import.php path/to/MediaInfo_Conformance_List.h path/to/MediaInfo_Conformance_EbuQc.h
 *
 * It reads the CONFORMANCE_MESSAGE(Identifier, Level, Field, Text) lines of the file and writes
 * src/MediaConchBundle/Resources/data/ConformanceList.php, to run again for each release of MediaInfoLib.
 * It also reads the EBUQC_PLACE(Stream, Format, Item) and EBUQC_MESSAGE(Identifier, Item, Argument, Value) lines
 * of the second file: the QC.EBU.IO item MediaInfo reports each message in, the same list as its EBU QC output.
 * And its EBUQC_RELATED_FORMAT(Format, Item), EBUQC_RELATED(Identifier, Item) and EBUQC_RELATED_ARG(Identifier, Item,
 * Argument, Value) lines, if any: the QC.EBU.IO items related to all the messages of a format (the beginning of the
 * identifier, before the first "_"), to a message, or to a message when its argument Argument has the value Value (the
 * line is not imported if the message has no such argument, so the import fails).
 * The hand-written part (specifications, documentation) is in ConformanceRules.php, in the data directory.
 */

if ($argc < 3 || !is_readable($argv[1]) || !is_readable($argv[2])) {
    fwrite(STDERR, "Usage: php conformance_list_import.php path/to/MediaInfo_Conformance_List.h path/to/MediaInfo_Conformance_EbuQc.h\n");
    exit(1);
}

/**
 * Value of a C string literal, or of several adjacent ones.
 */
function c_string_value($literals)
{
    $value = '';
    preg_match_all('/"((?:[^"\\\\]|\\\\.)*)"/s', $literals, $matches);
    foreach ($matches[1] as $literal) {
        // Escape sequences of C (\", \\, \n...)
        $value .= stripcslashes($literal);
    }

    return $value;
}

/**
 * Whether a message (imported line) has an argument: "{name}" or "{name:format}" in its field or its text.
 */
function has_argument($message, $argument)
{
    return '' !== $argument && 1 === preg_match('/\{'.preg_quote($argument, '/').'[}:]/', $message[1].' '.$message[2]);
}

$levels = [ 'Conformance_Error' => 'Error', 'Conformance_Warning' => 'Warning', 'Conformance_Information' => 'Info' ];
$string = '(?:"(?:[^"\\\\]|\\\\.)*"\s*)+';
$pattern = '/^CONFORMANCE_MESSAGE(?:_ALWAYS)?\(\s*(\w+)\s*,\s*(\w+)\s*,\s*('.$string.'),\s*('.$string.')\)\s*$/';

$sections = [];
$messages = [];
$expected = 0;
$previous = '';
foreach (preg_split('/\r?\n/', file_get_contents($argv[1])) as $line) {
    if (preg_match('/^\/\/ (\S.*)$/', $line, $match) && preg_match('/^\/\/\*+$/', $previous)) {
        // Title of a block of messages, between 2 lines of stars
        // Without the name of the source file some titles have, e.g. "Dolby Vision (File_DolbyVisionMetadata.cpp)"
        $sections[] = trim(preg_replace('/\s*\(\w+\.(cpp|h)\)$/', '', trim($match[1])));
    }
    $previous = $line;
    if (0 !== strpos($line, 'CONFORMANCE_MESSAGE')) {
        continue;
    }
    ++$expected;
    if (!preg_match($pattern, $line, $match) || !isset($levels[$match[2]]) || isset($messages[$match[1]])) {
        fwrite(STDERR, 'Not imported: '.$line."\n");
        continue;
    }
    $messages[$match[1]] = [ $levels[$match[2]], c_string_value($match[3]), c_string_value($match[4]), count($sections) - 1 ];
}

if (count($messages) !== $expected) {
    fwrite(STDERR, sprintf("%d of %d messages imported\n", count($messages), $expected));
    exit(1);
}

// QC.EBU.IO items of the EBU QC output of MediaInfo
$places = [];
$items = [];
$relatedFormats = [];
$related = [];
$relatedArguments = [];
$expected = 0;
foreach (preg_split('/\r?\n/', file_get_contents($argv[2])) as $line) {
    if (0 !== strpos($line, 'EBUQC_')) {
        continue;
    }
    ++$expected;
    if (preg_match('/^EBUQC_PLACE\(\s*(\w+)\s*,\s*("[^"]*")\s*,\s*("[^"]*")\s*\)/', $line, $match)) {
        $places[] = [ $match[1], c_string_value($match[2]), c_string_value($match[3]) ];
    } elseif (preg_match('/^EBUQC_MESSAGE\(\s*(\w+)\s*,\s*("[^"]*")\s*,\s*("[^"]*")\s*,\s*("[^"]*")\s*\)/', $line, $match) && isset($messages[$match[1]])) {
        $items[$match[1]][] = [ c_string_value($match[2]), c_string_value($match[3]), c_string_value($match[4]) ];
    } elseif (preg_match('/^EBUQC_RELATED_FORMAT\(\s*("[^"]*")\s*,\s*("[^"]*")\s*\)/', $line, $match)) {
        // The line may end with a comment (name of the item)
        $relatedFormats[c_string_value($match[1])][] = c_string_value($match[2]);
    } elseif (preg_match('/^EBUQC_RELATED\(\s*(\w+)\s*,\s*("[^"]*")\s*\)/', $line, $match) && isset($messages[$match[1]])) {
        $related[$match[1]][] = c_string_value($match[2]);
    } elseif (preg_match('/^EBUQC_RELATED_ARG\(\s*(\w+)\s*,\s*("[^"]*")\s*,\s*("[^"]*")\s*,\s*("[^"]*")\s*\)/', $line, $match) && isset($messages[$match[1]])
        && has_argument($messages[$match[1]], c_string_value($match[3])) && '' !== c_string_value($match[4])) {
        $relatedArguments[$match[1]][] = [ c_string_value($match[2]), c_string_value($match[3]), c_string_value($match[4]) ];
    } else {
        fwrite(STDERR, 'Not imported: '.$line."\n");
    }
}
$imported = count($places) + array_sum(array_map('count', $items)) + array_sum(array_map('count', $relatedFormats)) + array_sum(array_map('count', $related)) + array_sum(array_map('count', $relatedArguments));
if ($imported !== $expected || empty($places)) {
    fwrite(STDERR, "QC.EBU.IO items not all imported\n");
    exit(1);
}

$output = "<?php\n\n// Generated by Resources/tools/conformance_list_import.php from MediaInfo_Conformance_List.h and MediaInfo_Conformance_EbuQc.h of MediaInfoLib, do not edit\n";
$output .= "// 'messages': identifier => [ severity, field, text, index of the section ]\n";
$output .= "// 'ebuPlaces': [ kind of stream, format of the stream or '' for any, QC.EBU.IO item ], the first matching line is used\n";
$output .= "// 'ebuMessages': identifier => [ [ QC.EBU.IO item, argument or '' for all, value of the argument ] ], else the item of the place\n";
$output .= "// 'ebuRelatedFormats': format (beginning of the identifier, before the first \"_\") => [ QC.EBU.IO items related to all its messages ]\n";
$output .= "// 'ebuRelated': identifier => [ QC.EBU.IO items related to the message ]\n";
$output .= "// 'ebuRelatedArguments': identifier => [ [ QC.EBU.IO item, argument, value ] ], related to the message when its argument has this value\n\n";
$output .= "return [\n    'sections' => [\n";
foreach ($sections as $section) {
    $output .= '        '.var_export($section, true).",\n";
}
$output .= "    ],\n    'messages' => [\n";
foreach ($messages as $identifier => $message) {
    $output .= sprintf("        %s => [ %s, %s, %s, %d ],\n", var_export($identifier, true), var_export($message[0], true), var_export($message[1], true), var_export($message[2], true), $message[3]);
}
$output .= "    ],\n    'ebuPlaces' => [\n";
foreach ($places as $place) {
    $output .= sprintf("        [ %s, %s, %s ],\n", var_export($place[0], true), var_export($place[1], true), var_export($place[2], true));
}
$output .= "    ],\n    'ebuMessages' => [\n";
foreach ($items as $identifier => $lines) {
    $output .= sprintf("        %s => [\n", var_export($identifier, true));
    foreach ($lines as $item) {
        $output .= sprintf("            [ %s, %s, %s ],\n", var_export($item[0], true), var_export($item[1], true), var_export($item[2], true));
    }
    $output .= "        ],\n";
}
foreach ([ 'ebuRelatedFormats' => $relatedFormats, 'ebuRelated' => $related ] as $key => $lists) {
    $output .= "    ],\n    '".$key."' => [\n";
    foreach ($lists as $name => $list) {
        $output .= sprintf("        %s => [ %s ],\n", var_export((string) $name, true), implode(', ', array_map(function ($item) {
            return var_export($item, true);
        }, $list)));
    }
}
$output .= "    ],\n    'ebuRelatedArguments' => [\n";
foreach ($relatedArguments as $identifier => $lines) {
    $output .= sprintf("        %s => [\n", var_export($identifier, true));
    foreach ($lines as $item) {
        $output .= sprintf("            [ %s, %s, %s ],\n", var_export($item[0], true), var_export($item[1], true), var_export($item[2], true));
    }
    $output .= "        ],\n";
}
$output .= "    ],\n];\n";

$target = dirname(__DIR__).'/data/ConformanceList.php';
file_put_contents($target, $output);
printf("%d messages in %d sections, QC.EBU.IO items of %d places and %d messages (%d lines), related items of %d formats and %d messages (%d lines) and of %d messages for a value of an argument (%d lines) written to %s\n", count($messages), count($sections), count($places), count($items), array_sum(array_map('count', $items)), count($relatedFormats), count($related), array_sum(array_map('count', $related)), count($relatedArguments), array_sum(array_map('count', $relatedArguments)), $target);
