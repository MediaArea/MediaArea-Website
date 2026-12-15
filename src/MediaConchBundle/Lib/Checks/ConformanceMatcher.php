<?php

namespace MediaConchBundle\Lib\Checks;

/**
 * Message of the catalog of MediaInfoLib a text of a report comes from, and the values of its arguments. MediaInfo writes
 * a message as "<sentence> (<detail>, <detail>)", a detail being "<label> <value>" (from "label: {value}" in the catalog)
 * or a value; a detail whose argument is not known is not written; details about the place (e.g. "offset 0x3E8"), the
 * specification adding the constraint ("additional constraint from ...") and the stream ("ID 2") may be added.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class ConformanceMatcher
{
    private static $matchers;

    /**
     * Regular expression of a part of a template, the arguments being "(.+?)": [ regex, count of literal characters outside
     * the optional parts, count of all the literal characters, names of the arguments ], null if the template is malformed.
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    private function parse($template)
    {
        $names = [];
        $regex = '';
        $literals = [ 0, 0 ];
        $optional = 0;
        $length = strlen($template);
        for ($pos = 0; $pos < $length; ++$pos) {
            $two = substr($template, $pos, 2);
            if ('{{' === $two || '}}' === $two) {
                $regex .= preg_quote($two[0], '/');
                ++$pos;
                $literals = [ $literals[0] + ($optional ? 0 : 1), $literals[1] + 1 ];
            } elseif ('{' === $template[$pos]) {
                $end = strpos($template, '}', $pos);
                if (false === $end) {
                    return null;
                }
                $regex .= '(.+?)';
                $names[] = explode(':', substr($template, $pos + 1, $end - $pos - 1))[0];
                $pos = $end;
            } elseif ('[?' === $two) {
                $regex .= '(?:';
                ++$optional;
                ++$pos;
            } elseif (']' === $template[$pos] && $optional) {
                $regex .= ')?';
                --$optional;
            } else {
                $regex .= preg_quote($template[$pos], '/');
                $literals = [ $literals[0] + ($optional ? 0 : 1), $literals[1] + 1 ];
            }
        }

        return [ $regex, $literals[0], $literals[1], $names ];
    }

    /**
     * Regular expression matching the texts made from a template (the details are captured), the count of its literal
     * characters outside the optional parts, whether it starts with an argument, the names of its arguments, the count of
     * all its literal characters.
     */
    private function matcher($template)
    {
        $sentence = explode('|', $template)[0];
        $parsed = $this->parse($sentence);
        if (null === $parsed || '' === $sentence) {
            return null;
        }

        // A short sentence starting with an argument matches about any text, it needs the field of the message too
        return [ '/^'.$parsed[0].'(?: \((.*))?$/s', $parsed[1], '{' === $sentence[0] && '{{' !== substr($sentence, 0, 2), $parsed[3], $parsed[2] ];
    }

    private function matchers()
    {
        if (null === self::$matchers) {
            self::$matchers = [];
            foreach ((new Conformance())->catalog('messages') as $identifier => $message) {
                $matcher = $this->matcher($message[2]);
                if ($matcher && $matcher[4] >= 8) {
                    self::$matchers[$identifier] = $matcher;
                }
            }
        }

        return self::$matchers;
    }

    /**
     * Values of the arguments of the sentence of a message, from a text of a report: [ name => value ].
     */
    public function arguments($identifier, $text)
    {
        $message = (new Conformance())->get($identifier);
        $matcher = $message ? $this->matcher($message['text']) : null;
        // The text may start with the "<specification>: " context, tried without it first
        $pos = strpos($text, ': ');
        $values = [];
        if (!$matcher || !((false !== $pos && preg_match($matcher[0], substr($text, $pos + 2), $values)) || preg_match($matcher[0], $text, $values))) {
            return [];
        }
        $arguments = [];
        foreach ($matcher[3] as $index => $name) {
            if (!isset($arguments[$name]) && isset($values[$index + 1])) {
                $arguments[$name] = $values[$index + 1];
            }
        }

        return $arguments;
    }

    /**
     * Part of a field made of a name followed by an argument, e.g. "zoneExclusion{k}": an element of the path starts with the name.
     */
    private function fieldNameScore($part, $path)
    {
        $prefix = explode('{', $part)[0];
        if ($prefix === $part || strlen($prefix) < 3) {
            return 0;
        }
        foreach ($path as $pathKey) {
            if (0 === strpos($pathKey, $prefix)) {
                return 1;
            }
        }

        return -1;
    }

    /**
     * Part of a field without argument: it is an element of the path, the last one for the last part.
     */
    private function fieldPartScore($part, $isLast, $path)
    {
        if ('' === $part || false !== strpos($part, '{')) {
            return 0;
        }
        $pathLast = end($path);
        $isGeneral = 'GeneralCompliance' === $part && in_array($pathLast, [ 'General', 'Coherency' ], true);
        if ($isLast && ($part === $pathLast || $isGeneral)) {
            return 2;
        }

        return (int) in_array($part, $path, true);
    }

    private function fieldScore($field, $path)
    {
        $parts = explode(' ', $field);
        // Without "{path}", the field has one part per element of the path
        $score = false === strpos($field, '{path}') && count(array_filter($parts, 'strlen')) !== count($path) ? -1 : 0;
        $last = count($parts) - 1;
        foreach ($parts as $index => $part) {
            $score += $this->fieldNameScore($part, $path) + $this->fieldPartScore($part, $index === $last, $path);
        }

        return $score;
    }

    /**
     * Messages with the same sentence differ by their details, e.g. "expected: >={expected}" is "expected >=2" in a text:
     * count of the literal characters of the details of the template found in the details of the text, less the ones of the
     * details not found (a detail without argument is always written, "expected <=1" is not "expected <=118";
     * "actual: {actual} Package" is not "actual 3 Packages").
     */
    private function detailScore($template, $details)
    {
        $score = 0;
        foreach (array_slice(explode('|', $template), 1) as $detail) {
            // "label: value" is written "label value"
            $parsed = $this->parse(preg_replace('/^([\w ]+): /', '$1 ', $detail));
            if (null === $parsed || 0 === $parsed[2]) {
                continue;
            }
            $found = preg_match('/(?:^|, )'.$parsed[0].'(?=, |\)|$)/s', (string) $details);
            $score += $found ? $parsed[2] : -$parsed[2];
        }

        return $score;
    }

    /**
     * Messages with the same sentence, field and severity differ by their subject, e.g. "ADMSoundfieldGroupLabel" in
     * "Mxf_ADMSoundfieldGroupLabelItem_Missing": the longest beginning of the subject which is the beginning of a word of the
     * values of the arguments, from 3 characters (a shorter one is by chance). The fixed text is not used: a word of the
     * sentence (e.g. "element") is in the texts of all the messages having this sentence, whatever their subject.
     */
    private function subjectScore($identifier, $text)
    {
        $parts = explode('_', $identifier);
        $subject = strtolower(isset($parts[1]) ? $parts[1] : '');
        $best = 0;
        foreach (preg_split('/[^A-Za-z0-9]+/', strtolower($text)) as $word) {
            $length = min(strlen($word), strlen($subject));
            $common = 0;
            while ($common < $length && $word[$common] === $subject[$common]) {
                ++$common;
            }
            $best = max($best, $common);
        }

        return $best >= 3 ? $best : 0;
    }

    /**
     * Score of a message of the catalog for a text it matches, compared in this order: the sentence with the most fixed text
     * is the most specific one, then the hints tell apart the same sentences; null if the message is not a possible one.
     */
    private function score($identifier, $matcher, $values, $hints)
    {
        $message = (new Conformance())->catalog('messages')[$identifier];
        // Count of the literal characters of the sentence in the text: the ones of the optional parts present count
        $details = count($matcher[3]) + 1;
        $literals = strlen($values[0]) - (isset($values[$details]) ? strlen($values[$details]) + 2 : 0) - strlen(implode('', array_slice($values, 1, $details - 1)));
        $score = [
            $literals,
            $this->fieldScore($message[1], $hints[0]),
            (int) ($message[0] === $hints[2]),
            (int) in_array((new Conformance())->formatName((new Conformance())->formatOf($identifier)), (array) $hints[1], true),
            $this->detailScore($message[2], isset($values[count($matcher[3]) + 1]) ? $values[count($matcher[3]) + 1] : ''),
            $this->subjectScore($identifier, implode(' ', array_slice($values, 1, $details - 1))),
        ];
        if ($matcher[2] && $score[1] <= 0 && !$score[3] && $matcher[4] < 20) {
            return null;
        }

        return $score;
    }

    /**
     * Identifier of the message a text of a report comes from.
     *
     * @param string      $text     Text of the message, with or without its details and its context
     * @param array       $path     Elements the message is in, e.g. [ 'MXF', 'PartitionPack', 'KAGSize' ]
     * @param array       $formats  Formats of the stream the message is in, e.g. [ 'ADM', 'PCM', 'MXF' ]
     * @param string|null $severity Severity of the message in the report (Error, Warning or Info), if known
     *
     * @return string|null
     */
    public function match($text, $path = [], $formats = [], $severity = null)
    {
        // The text may start with the "<specification>: " context: with and without it, the best match is kept
        // (a template starting with an argument also matches the text with its context)
        $texts = [ $text ];
        $pos = strpos($text, ': ');
        if (false !== $pos) {
            $texts[] = substr($text, $pos + 2);
        }
        $best = null;
        $bestScore = null;
        foreach ($texts as $candidate) {
            foreach ($this->matchers() as $identifier => $matcher) {
                $values = [];
                $score = preg_match($matcher[0], $candidate, $values) ? $this->score($identifier, $matcher, $values, [ $path, $formats, $severity ]) : null;
                if (null !== $score && (null === $bestScore || $score > $bestScore)) {
                    $best = $identifier;
                    $bestScore = $score;
                }
            }
        }

        return $best;
    }
}
