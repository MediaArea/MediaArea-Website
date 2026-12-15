<?php

namespace MediaConchBundle\Lib\Checks;

/**
 * Catalog of the conformance messages of MediaInfoLib (Resources/data/ConformanceList.php, generated), with the specifications,
 * the QC.EBU.IO items and the documentation from the rules of Resources/data/ConformanceRules.php.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.TooManyMethods)
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
class Conformance
{
    private static $list;
    private static $rules;
    private static $ebuItems;
    private static $requirements;
    private static $matchers;
    private static $cache = [];

    private function load()
    {
        if (null === self::$list) {
            self::$list = require __DIR__.'/../../Resources/data/ConformanceList.php';
            self::$rules = require __DIR__.'/../../Resources/data/ConformanceRules.php';
            self::$ebuItems = require __DIR__.'/../../Resources/data/QcEbuIoItems.php';
            self::$requirements = require __DIR__.'/../../Resources/data/ConformanceRequirements.php';
        }
    }

    /**
     * @return array|null [ 'severity', 'field', 'text', 'section' ] of a message
     */
    public function get($identifier)
    {
        $this->load();
        if (!is_string($identifier) || !isset(self::$list['messages'][$identifier])) {
            return null;
        }
        $message = self::$list['messages'][$identifier];

        return [
            'severity' => $message[0],
            'field' => $message[1],
            'text' => $message[2],
            'section' => self::$list['sections'][$message[3]],
        ];
    }

    public function identifiers()
    {
        $this->load();

        return array_keys(self::$list['messages']);
    }

    /**
     * Format of a message, the first part of its identifier, e.g. "Mxf".
     */
    public function formatOf($identifier)
    {
        return (string) strstr($identifier, '_', true);
    }

    public function formatName($format)
    {
        $this->load();

        return isset(self::$rules['formats'][$format]) ? self::$rules['formats'][$format][0] : $format;
    }

    /**
     * @return array Format => count of messages, in the order of the catalog
     */
    public function formats()
    {
        $formats = [];
        foreach ($this->identifiers() as $identifier) {
            $format = $this->formatOf($identifier);
            $formats[$format] = isset($formats[$format]) ? $formats[$format] + 1 : 1;
        }

        return $formats;
    }

    /**
     * QC.EBU.IO item: [ name, definition ].
     */
    public function ebuItem($itemId)
    {
        $this->load();

        return isset(self::$ebuItems[$itemId]) ? self::$ebuItems[$itemId] : null;
    }

    /**
     * QC.EBU.IO items used by at least one message.
     */
    public function ebuItemsUsed()
    {
        if (!isset(self::$cache['ebuItemsUsed'])) {
            $used = [];
            foreach ($this->identifiers() as $identifier) {
                foreach ($this->ebu($identifier) as $itemId) {
                    $used[$itemId] = true;
                }
            }
            ksort($used);
            self::$cache['ebuItemsUsed'] = array_keys($used);
        }

        return self::$cache['ebuItemsUsed'];
    }

    /**
     * Template of a text or of a field as HTML, arguments shown as "(name)".
     */
    public function html($template)
    {
        $html = htmlspecialchars(str_replace([ '[?', '{{', '}}' ], [ '', "\x01", "\x02" ], $template));
        $html = preg_replace('/\{(\w+)(?::[^}]*)?\}/', '<code>($1)</code>', $html);
        $html = preg_replace('/\](?![^<]*<\/code>)/', '', $html);

        return str_replace([ "\x01", "\x02" ], [ '{', '}' ], $html);
    }

    /**
     * Sentence of a message as HTML, without its details.
     */
    public function sentenceHtml($identifier)
    {
        $message = $this->get($identifier);

        return $this->html(explode('|', $message['text'])[0]);
    }

    private function subject($identifier)
    {
        $message = self::$list['messages'][$identifier];

        return $identifier.' | '.$message[1].' | '.$message[2].' | '.self::$list['sections'][$message[3]];
    }

    private function fromRules($identifier, $index, $rules, $names)
    {
        $this->load();
        $format = $this->formatOf($identifier);
        $values = isset(self::$rules['formats'][$format]) ? self::$rules['formats'][$format][$index] : [];
        $subject = $this->subject($identifier);
        foreach (self::$rules[$rules] as $rule) {
            if (preg_match($rule[0], $subject)) {
                $values = array_merge($values, $rule[1]);
            }
        }
        foreach ($names as $pattern => $value) {
            if (preg_match($pattern, self::$list['messages'][$identifier][2])) {
                $values[] = $value;
            }
        }

        return array_values(array_unique($values));
    }

    /**
     * Specifications of a message, as identifiers of Specs.php.
     */
    public function specs($identifier)
    {
        $this->load();
        $specs = $this->fromRules($identifier, 1, 'specs', self::$rules['specNames']);
        foreach ($this->requirements($identifier) as $requirement) {
            $specs[] = $requirement[0];
        }

        return array_values(array_unique($specs));
    }

    /**
     * Identifiers of the sponsors of the check behind a message; "Anonymous" when there is none.
     */
    public function sponsors($identifier)
    {
        $this->load();
        $subject = $this->subject($identifier);
        $sponsors = [];
        foreach (self::$rules['sponsors'] as $sponsorId => $sponsor) {
            $matches = in_array($identifier, $sponsor[3], true);
            foreach ($sponsor[2] as $rule) {
                $matches = $matches || preg_match($rule, $subject);
            }
            if ($matches) {
                $sponsors[] = $sponsorId;
            }
        }

        return $sponsors ?: [ 'Anonymous' ];
    }

    /**
     * Name of a sponsor, null when unknown.
     */
    public function sponsorName($sponsorId)
    {
        $this->load();
        if ('Anonymous' === $sponsorId) {
            return $sponsorId;
        }

        return isset(self::$rules['sponsors'][$sponsorId]) ? self::$rules['sponsors'][$sponsorId][0] : null;
    }

    /**
     * Links to the pages of the sponsors, with the count of messages they sponsored.
     */
    public function listSponsors()
    {
        $this->load();
        $counts = array_fill_keys(array_merge(array_keys(self::$rules['sponsors']), [ 'Anonymous' ]), 0);
        foreach ($this->identifiers() as $identifier) {
            foreach ($this->sponsors($identifier) as $sponsorId) {
                ++$counts[$sponsorId];
            }
        }
        $lines = [];
        foreach ($counts as $sponsorId => $count) {
            $lines[] = '<a href="ChecksSponsors/'.$sponsorId.'">'.htmlspecialchars($this->sponsorName($sponsorId)).'</a>: '.$count.' conformance message'.($count > 1 ? 's' : '');
        }

        return [ [ 'List of sponsors of the conformance messages', [ [ null, $lines ] ] ] ];
    }

    /**
     * Page of a sponsor: name, website and the messages it sponsored, per format; null when unknown.
     */
    public function listSponsorInfo($sponsorId)
    {
        $name = $this->sponsorName($sponsorId);
        if (null === $name) {
            return null;
        }
        $data = [ [ 'Name of this sponsor', [ [ null, [ htmlspecialchars($name) ] ] ] ] ];
        if ('Anonymous' === $sponsorId) {
            $data[] = [ 'About', [ [ null, [ 'Checks without a named sponsor.' ] ] ] ];
        } else {
            $website = self::$rules['sponsors'][$sponsorId][1];
            $data[] = [ 'Website', [ [ null, [ '<a href="'.$website.'">'.htmlspecialchars(ltrim($website, '/')).'</a>' ] ] ] ];
        }
        $groups = [];
        foreach ($this->identifiers() as $identifier) {
            if (in_array($sponsorId, $this->sponsors($identifier), true)) {
                $groups[$this->formatOf($identifier)][] = $this->messageLink($identifier, '../');
            }
        }
        $items = [];
        foreach ($groups as $format => $lines) {
            $items[] = [ '<a href="../Checks/'.$format.'">'.htmlspecialchars($this->formatName($format)).'</a> ('.count($lines).')', $lines ];
        }
        $data[] = [ 'List of sponsored conformance messages', $items ];

        return $data;
    }

    /**
     * Requirements of the specifications a message is about:
     * [ [ specification, clause, title of the clause, text, edition when not the usual one ] ].
     * The text is a summary of the requirement, not a quote.
     */
    public function requirements($identifier)
    {
        $this->load();

        return isset(self::$requirements['requirements'][$identifier]) ? self::$requirements['requirements'][$identifier] : [];
    }

    /**
     * Requirements of a message as [ [ where (HTML), [ text (HTML) ] ] ].
     */
    private function requirementItems($identifier, $urlPrefix, $requirements = null)
    {
        $this->load();

        return (new ConformancePlace())->items(null === $requirements ? $this->requirements($identifier) : $requirements, self::$requirements['editions'], function ($specId) use ($urlPrefix) {
            return $this->specLink($specId, $urlPrefix);
        });
    }

    /**
     * Requirements of a message per specification, as [ name of the specification => requirementItems() ], when the list
     * is long and from several specifications (shown as tabs), else [].
     */
    private function requirementTabs($identifier, $urlPrefix)
    {
        $this->load();

        return array_map(function ($requirements) use ($urlPrefix) {
            return (new ConformancePlace())->tabItems($requirements, self::$requirements['editions'], $this->specLink($requirements[0][0], $urlPrefix));
        }, (new ConformancePlace())->bySpec($this->requirements($identifier)));
    }

    /**
     * Requirements and specifications of a message for the analysis of a report. The same message is used for the constraints
     * of several specifications: with the text of the report, only the specification adding the constraint is kept when the
     * text names it, else the specifications adding constraints (e.g. profiles) are not kept.
     */
    private function specReferences($identifier, $urlPrefix, $text, $path)
    {
        $this->load();
        $place = new ConformancePlace();
        $constraint = $place->constraintSpec($text, self::$rules['constraints']);
        $additional = array_values(self::$rules['constraints']);
        $keep = function ($specId) use ($constraint, $additional) {
            return null !== $constraint ? $specId === $constraint : !in_array($specId, $additional, true);
        };
        $requirements = $this->requirements($identifier);
        $specs = array_values(array_diff($this->specs($identifier), array_column($requirements, 0)));
        if (null !== $text) {
            $kept = [ array_values(array_filter($requirements, function ($requirement) use ($keep) {
                return $keep($requirement[0]);
            })), array_values(array_filter($specs, $keep)) ];
            $kept[0] = $place->requirements($kept[0], $path);
            if (null !== $constraint && empty($kept[0])) {
                // No requirement known for this specification: the specification alone
                $kept[1] = [ $constraint ];
            }
            if (!empty($kept[0]) || !empty($kept[1])) {
                list($requirements, $specs) = $kept;
            }
        }
        $references = $this->requirementItems($identifier, $urlPrefix, $requirements);
        foreach ($specs as $specId) {
            $references[] = [ $this->specLink($specId, $urlPrefix), [] ];
        }

        return $references;
    }

    /**
     * Lines about the QC.EBU.IO item MediaInfo reports a message in, for the page of the message.
     */
    private function ebuReportItems($identifier)
    {
        $lines = [];
        $isFixed = false;
        foreach ($this->ebuReportLines($identifier) as list($itemId, $argument, $value)) {
            $isFixed = $isFixed || '' === $argument;
            $lines[] = ('' === $argument ? '' : 'When <code>('.htmlspecialchars($argument).')</code> is '.htmlspecialchars($value).': ').$this->ebuLink($itemId, '../');
        }
        if (!$isFixed) {
            $places = [];
            foreach ($this->ebuPlaceNames() as $itemId => $names) {
                $places[] = $this->ebuLink($itemId, '../').' ('.htmlspecialchars($names).')';
            }
            $lines[] = (empty($lines) ? 'Item' : 'Else, item').' of the place of the message: '.implode(', ', $places);
        }

        return $lines;
    }

    /**
     * QC.EBU.IO items of a message.
     */
    public function ebu($identifier)
    {
        $items = $this->fromRules($identifier, 2, 'ebu', []);
        foreach ($this->ebuReportLines($identifier) as $line) {
            if (!in_array($line[0], $items, true)) {
                $items[] = $line[0];
            }
        }

        return $items;
    }

    /**
     * QC.EBU.IO items a message is related to, without the items MediaInfo reports it in.
     */
    public function ebuRelated($identifier)
    {
        return array_values(array_diff($this->fromRules($identifier, 2, 'ebu', []), array_column($this->ebuReportLines($identifier), 0)));
    }

    /**
     * QC.EBU.IO items MediaInfo reports a message in, from its EBU QC output: [ [ item, argument or '', value ] ],
     * nothing when it is the item of the place of the message.
     */
    public function ebuReportLines($identifier)
    {
        $this->load();

        return isset(self::$list['ebuMessages'][$identifier]) ? self::$list['ebuMessages'][$identifier] : [];
    }

    /**
     * QC.EBU.IO item MediaInfo reports a message in, with the values of its arguments when they are known;
     * null when it is the item of the place of the message.
     */
    public function ebuReport($identifier, $arguments = [])
    {
        foreach ($this->ebuReportLines($identifier) as list($itemId, $argument, $value)) {
            if ('' === $argument || (isset($arguments[$argument]) && $arguments[$argument] === $value)) {
                return $itemId;
            }
        }

        return null;
    }

    /**
     * QC.EBU.IO item of the place of a message: kind of the stream it is in (e.g. "Audio") and format of this stream.
     */
    public function ebuPlace($streamKind, $format = '')
    {
        $this->load();
        // Messages of the other and menu streams (e.g. time codes) are in the item of the file
        $streamKind = in_array($streamKind, [ 'Other', 'Menu' ], true) ? 'General' : $streamKind;
        foreach (self::$list['ebuPlaces'] as list($placeKind, $placeFormat, $itemId)) {
            if ($placeKind === $streamKind && ('' === $placeFormat || $placeFormat === $format)) {
                return $itemId;
            }
        }

        return null;
    }

    /**
     * Places of each QC.EBU.IO item of place, as text: [ item => "file, video streams..." ].
     */
    private function ebuPlaceNames()
    {
        $this->load();
        $kinds = [ 'General' => 'file', 'Video' => 'video streams', 'Audio' => 'audio streams', 'Text' => 'text streams', 'Image' => 'image streams' ];
        $names = [];
        foreach (self::$list['ebuPlaces'] as list($placeKind, $placeFormat, $itemId)) {
            $names[$itemId][] = '' !== $placeFormat ? $placeFormat : (isset($kinds[$placeKind]) ? $kinds[$placeKind] : $placeKind);
        }

        return array_map(function ($list) {
            return implode(', ', $list);
        }, $names);
    }

    /**
     * Values of the arguments of the sentence of a message, from a text of a report: [ name => value ].
     */
    public function arguments($identifier, $text)
    {
        $message = $this->get($identifier);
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
     * Problem of a message, e.g. "Missing", from the last part of its identifier.
     */
    public function problem($identifier)
    {
        $this->load();
        $last = substr(strrchr($identifier, '_'), 1);
        $found = null;
        foreach (array_keys(self::$rules['problems']) as $problem) {
            if (0 === strpos($last, $problem) && strlen($problem) > strlen($found)) {
                $found = $problem;
            }
        }

        return $found;
    }

    /**
     * Regular expression matching the texts made from a template, and the count of its literal characters.
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    private function matcher($template)
    {
        $sentence = explode('|', $template)[0];
        $names = [];
        $regex = '';
        $literal = 0;
        $optional = 0;
        $length = strlen($sentence);
        for ($pos = 0; $pos < $length; ++$pos) {
            $two = substr($sentence, $pos, 2);
            if ('{{' === $two || '}}' === $two) {
                $regex .= preg_quote($two[0], '/');
                ++$pos;
                ++$literal;
            } elseif ('{' === $sentence[$pos]) {
                $end = strpos($sentence, '}', $pos);
                if (false === $end) {
                    return null;
                }
                $regex .= '(.+?)';
                $names[] = explode(':', substr($sentence, $pos + 1, $end - $pos - 1))[0];
                $pos = $end;
            } elseif ('[?' === $two) {
                $regex .= '(?:';
                ++$optional;
                ++$pos;
            } elseif (']' === $sentence[$pos] && $optional) {
                $regex .= ')?';
                --$optional;
            } else {
                $regex .= preg_quote($sentence[$pos], '/');
                ++$literal;
            }
        }

        // A short sentence starting with an argument matches about any text, it needs the field of the message too
        return [ '/^'.$regex.'(?: \(.*)?$/s', $literal, '{' === $sentence[0] && '{{' !== substr($sentence, 0, 2), $names ];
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
     * count of characters of the fixed beginnings of the details of the template found in the details of the text.
     */
    private function detailScore($template, $text)
    {
        $score = 0;
        $pos = strpos($text, ' (');
        $details = false === $pos ? '' : substr($text, $pos);
        foreach (array_slice(explode('|', $template), 1) as $detail) {
            $fixed = str_replace(': ', ' ', explode('{', $detail)[0]);
            // A detail without argument is the whole detail of the text, "expected <=1" is not in "expected <=118"
            $end = false === strpos($detail, '{') ? '(?=[,)])' : '';
            if ('' !== $fixed && preg_match('/[(,] ?'.preg_quote($fixed, '/').$end.'/', $details)) {
                $score += strlen($fixed);
            }
        }

        return $score;
    }

    /**
     * Identifier of the message a text of a report comes from.
     *
     * @param string $text Text of the message, with or without its details and its context
     * @param array  $path    Elements the message is in, e.g. [ 'MXF', 'PartitionPack', 'KAGSize' ]
     * @param array  $formats Formats of the stream the message is in, e.g. [ 'ADM', 'PCM', 'MXF' ]
     * @param string|null $severity Severity of the message in the report (Error, Warning or Info), if known
     *
     * @return string|null
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public function match($text, $path = [], $formats = [], $severity = null)
    {
        $this->load();
        if (null === self::$matchers) {
            self::$matchers = [];
            foreach (self::$list['messages'] as $identifier => $message) {
                $matcher = $this->matcher($message[2]);
                if ($matcher && $matcher[1] >= 8) {
                    self::$matchers[$identifier] = $matcher;
                }
            }
        }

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
            foreach (self::$matchers as $identifier => $matcher) {
                if (!preg_match($matcher[0], $candidate)) {
                    continue;
                }
                // The sentence with the most fixed text is the most specific one, then the hints tell apart the same sentences
                $score = [
                    $matcher[1],
                    $this->fieldScore(self::$list['messages'][$identifier][1], $path),
                    (int) (self::$list['messages'][$identifier][0] === $severity),
                    (int) in_array($this->formatName($this->formatOf($identifier)), (array) $formats, true),
                    $this->detailScore(self::$list['messages'][$identifier][2], $candidate),
                ];
                if ($matcher[2] && $score[1] <= 0 && !$score[3] && $matcher[1] < 20) {
                    continue;
                }
                if (null === $bestScore || $score > $bestScore) {
                    $best = $identifier;
                    $bestScore = $score;
                }
            }
        }

        return $best;
    }

    private function specLink($specId, $urlPrefix)
    {
        $specs = (new Specs())->getSpecs();
        $name = str_replace('_', ' ', $specId);
        if (!isset($specs[$specId])) {
            return $name;
        }

        return '<a href="'.$urlPrefix.'Specs/'.$specId.'">'.$name.'</a>'.($specs[$specId]->shortName ? ' ('.$specs[$specId]->shortName.')' : '');
    }

    /**
     * Identifier of a QC.EBU.IO item from the name its page had before the pages were named by identifier, else null.
     */
    public function ebuKeyFromOldName($name)
    {
        $old = [ 'Audio_Coding_Syntax' => '0006F', 'Audio_Sample_Rate' => '0013X' ];

        return isset($old[$name]) ? $old[$name] : null;
    }

    private function ebuLink($itemId, $urlPrefix)
    {
        $item = $this->ebuItem($itemId);

        return '<a href="'.$urlPrefix.'Specs/QC.EBU.IO/'.$itemId.'">'.$itemId.($item ? ' '.htmlspecialchars($item[0]) : '').'</a>';
    }

    private function messageLink($identifier, $urlPrefix)
    {
        return '<a href="'.$urlPrefix.'Checks/'.$identifier.'">'.$this->sentenceHtml($identifier).'</a>';
    }

    /**
     * Block of the list of checks: formats with their count of messages.
     */
    public function listFormats()
    {
        $list = [];
        foreach ($this->formats() as $format => $count) {
            $list[] = '<a href="Checks/'.$format.'">'.htmlspecialchars($this->formatName($format)).'</a>: '.$count.' conformance message'.($count > 1 ? 's' : '');
        }

        return [ 'List of formats with conformance messages of MediaInfo', [ [ null, $list ] ] ];
    }

    /**
     * Page of a format: its messages, by section of the catalog.
     */
    public function listFormatInfo($format)
    {
        $formats = $this->formats();
        if (!is_string($format) || !isset($formats[$format])) {
            return null;
        }

        $data = [ [ 'Name of this format', [ [ null, [ htmlspecialchars($this->formatName($format)).' conformance messages' ] ] ] ] ];
        $sections = [];
        foreach ($this->identifiers() as $identifier) {
            if ($this->formatOf($identifier) !== $format) {
                continue;
            }
            $message = $this->get($identifier);
            $sections[$message['section']][] = '<span class="checks-severity checks-severity-'.strtolower($message['severity']).'">'.$message['severity'].'</span>'.$this->messageLink($identifier, '../');
        }
        foreach ($sections as $section => $lines) {
            $data[] = [ 'List of conformance messages: '.htmlspecialchars($section), [ [ null, $lines ] ] ];
        }

        return $data;
    }

    /**
     * Page of a message.
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public function listMessageInfo($identifier)
    {
        $message = $this->get($identifier);
        if (!$message) {
            return null;
        }
        $format = $this->formatOf($identifier);
        $parts = explode('|', $message['text']);

        $data = [ [ 'Name of this message', [ [ null, [ $identifier ] ] ] ] ];
        $data[] = [ 'Description of the issue', [ [ null, [ $this->html($parts[0]) ] ] ] ];

        // Details shown after the sentence
        $details = [];
        foreach (array_slice($parts, 1) as $detail) {
            $details[] = $this->html($detail);
        }
        if (!empty($details)) {
            $data[] = [ 'Details given with the message', [ [ null, $details ] ] ];
        }

        // What the specifications require
        $requirements = $this->requirementItems($identifier, '../');
        if (!empty($requirements)) {
            $data[] = [ 'Requirements of the specifications', $requirements, $this->requirementTabs($identifier, '../') ];
        }

        // Documentation, from the problem and the severity; the generic meaning of the problem only without requirement
        $problem = $this->problem($identifier);
        $explanation = [];
        if ($problem && empty($requirements)) {
            $explanation[] = self::$rules['problems'][$problem][0];
        }
        $explanation[] = self::$rules['severities'][$message['severity']];
        $data[] = [ 'Explanation', [ [ null, $explanation ] ] ];
        // The action of the check of the former database is more precise than the one of the kind of problem
        $actions = $this->legacyActions($identifier) ?: ($problem ? [ [ null, [ self::$rules['problems'][$problem][1] ] ] ] : []);
        if (!empty($actions)) {
            $data[] = [ 'Possible solution/action', $actions ];
        }

        // Specifications, the ones not already in the requirements
        $specs = [];
        foreach (array_diff($this->specs($identifier), array_column($this->requirements($identifier), 0)) as $specId) {
            $specs[] = $this->specLink($specId, '../');
        }
        if (!empty($specs)) {
            $data[] = [ empty($requirements) ? 'Specifications' : 'Other specifications', [ [ null, $specs ] ] ];
        }

        $sponsors = [];
        foreach ($this->sponsors($identifier) as $sponsorId) {
            $sponsors[] = '<a href="../ChecksSponsors/'.$sponsorId.'">'.htmlspecialchars($this->sponsorName($sponsorId)).'</a>';
        }
        $data[] = [ 'Sponsored by', [ [ null, $sponsors ] ] ];
        $data[] = [ 'Severity', [ [ null, [ '<a href="../Severities/'.$message['severity'].'">'.$message['severity'].'</a>' ] ] ] ];
        $data[] = [ 'Format', [ [ null, [ '<a href="'.$format.'">'.htmlspecialchars($this->formatName($format)).'</a>' ] ] ] ];

        // Where the message is in a MediaInfo report
        $field = [];
        foreach (explode(' ', $message['field']) as $subField) {
            if ('' !== $subField) {
                $field[] = $this->html($subField);
            }
        }
        if (!empty($field)) {
            $data[] = [ 'Field in the MediaInfo report', [ [ null, [ '<code>'.implode('</code> / <code>', $field).'</code>' ] ] ] ];
        }

        // QC.EBU.IO
        $items = [];
        foreach ($this->ebuRelated($identifier) as $itemId) {
            $items[] = $this->ebuLink($itemId, '../');
        }
        $data = (new ConformancePlace())->withElements($data, $this->legacyElements($identifier, '../'));

        // Item MediaInfo reports the message in (same list as its EBU QC output)
        $data[] = [ 'QC.EBU.IO Test Item in the EBU QC report of MediaInfo', [ [ null, $this->ebuReportItems($identifier) ] ] ];
        if (!empty($items)) {
            // Items the message is related to, most of them compare a value to a value expected by the user, which the message does not do
            $data[] = [ 'Related QC.EBU.IO Test Items', [ [ null, $items ] ] ];
        }

        // Other messages with the same subject
        $subject = substr($identifier, 0, strrpos($identifier, '_') + 1);
        $others = [];
        foreach ($this->identifiers() as $other) {
            if ($other !== $identifier && 0 === strpos($other, $subject) && false === strpos(substr($other, strlen($subject)), '_')) {
                $others[] = $this->messageLink($other, '../');
            }
        }
        if (!empty($others)) {
            $data[] = [ 'List of other messages about the same subject', [ [ null, $others ] ] ];
        }

        return $data;
    }

    /**
     * Messages of a specification, as links.
     */
    public function specMessages($specId, $urlPrefix)
    {
        $lines = [];
        foreach ($this->identifiers() as $identifier) {
            if (in_array($specId, $this->specs($identifier), true)) {
                $lines[] = $this->messageLink($identifier, $urlPrefix);
            }
        }

        return $lines;
    }

    /**
     * Messages of the catalog checking the same thing as a check of the former database (/Checks/<number>),
     * the first one being the page the former page is redirected to.
     */
    public function legacyIdentifiers($checkId)
    {
        $this->load();
        $identifiers = isset(self::$rules['legacy'][$checkId]) ? self::$rules['legacy'][$checkId] : [];

        return array_values(array_filter($identifiers, function ($identifier) {
            return isset(self::$list['messages'][$identifier]);
        }));
    }

    /**
     * Messages of the catalog for checks of the former database, as links without duplicate.
     */
    public function legacyLinks($checkIds, $urlPrefix)
    {
        $lines = [];
        foreach ($checkIds as $checkId) {
            foreach ($this->legacyIdentifiers($checkId) as $identifier) {
                $lines[$identifier] = $this->messageLink($identifier, $urlPrefix);
            }
        }

        return array_values($lines);
    }

    /**
     * Actions of the checks of the former database for a message: [ [ specification, [ actions ] ] ].
     * Only from the checks about this message alone (the action of a generic check does not fit each of its messages),
     * and not for ADM, whose former actions were the same sentence for all the checks.
     */
    private function legacyActions($identifier)
    {
        $this->load();
        $actions = [];
        foreach ('Adm' === $this->formatOf($identifier) ? [] : self::$rules['legacy'] as $checkId => $identifiers) {
            foreach ([ $identifier ] === $identifiers ? (new Checks())->getCheckActions($checkId) : [] as list($specId, $action)) {
                $actions[$specId ? str_replace('_', ' ', $specId) : ''][$action] = true;
            }
        }
        $items = [];
        foreach ($actions as $spec => $texts) {
            $items[] = [ '' === $spec ? null : $spec, array_keys($texts) ];
        }

        return $items;
    }

    /**
     * Elements and fields of the specifications a message is about, from the checks of the former database, as links:
     * block for the page of the message, nothing without element.
     */
    private function legacyElements($identifier, $urlPrefix)
    {
        $this->load();
        // The references of the former checks are in the file of the Checks class
        class_exists(Checks::class);
        $lines = [];
        foreach (self::$rules['legacy'] as $checkId => $identifiers) {
            if (in_array($identifier, $identifiers, true)) {
                foreach (get_references($checkId, $urlPrefix) as $reference) {
                    $lines[$reference[0]] = array_values(array_unique(array_merge(isset($lines[$reference[0]]) ? $lines[$reference[0]] : [], $reference[1])));
                }
            }
        }
        $items = [];
        foreach ($lines as $spec => $elements) {
            $items[] = [ $spec, $elements ];
        }

        return $items;
    }

    /**
     * Messages of a QC.EBU.IO item, as links.
     */
    public function ebuMessages($itemId, $urlPrefix)
    {
        $lines = [];
        foreach ($this->identifiers() as $identifier) {
            if (in_array($itemId, $this->ebu($identifier), true)) {
                $lines[] = $this->messageLink($identifier, $urlPrefix);
            }
        }

        return $lines;
    }

    /**
     * Messages for which no QC.EBU.IO item was found, as links, by format: [ [ format, [ links ] ] ].
     */
    public function ebuMissingMessages($urlPrefix)
    {
        $groups = [];
        foreach ($this->identifiers() as $identifier) {
            if (empty($this->ebu($identifier))) {
                $groups[$this->formatOf($identifier)][] = $this->messageLink($identifier, $urlPrefix);
            }
        }
        $items = [];
        foreach ($groups as $format => $lines) {
            $items[] = [ '<a href="'.$urlPrefix.'Checks/'.$format.'">'.htmlspecialchars($this->formatName($format)).'</a> ('.count($lines).')', $lines ];
        }

        return $items;
    }

    /**
     * Formats having messages of a severity, with their count.
     */
    public function severityFormats($severityId, $urlPrefix)
    {
        $counts = [];
        foreach ($this->identifiers() as $identifier) {
            if (self::$list['messages'][$identifier][0] === $severityId) {
                $format = $this->formatOf($identifier);
                $counts[$format] = isset($counts[$format]) ? $counts[$format] + 1 : 1;
            }
        }
        $lines = [];
        foreach ($counts as $format => $count) {
            $lines[] = '<a href="'.$urlPrefix.'Checks/'.$format.'">'.htmlspecialchars($this->formatName($format)).'</a>: '.$count.' conformance message'.($count > 1 ? 's' : '');
        }

        return $lines;
    }

    /**
     * References of a message for the analysis of a report: specifications, QC.EBU.IO items, link to its page.
     * With the text of the message and the kind and format of its stream, the QC.EBU.IO item MediaInfo reports it in is given.
     */
    public function references($identifier, $urlPrefix = '', $text = null, $streamKind = null, $format = '', $path = [])
    {
        $references = $this->specReferences($identifier, $urlPrefix, $text, $path);
        // Item MediaInfo reports the message in: the one of the message, with the values of its text, else the one of its place
        $reportItem = $this->ebuReport($identifier, null === $text ? [] : $this->arguments($identifier, $text));
        $reportItem = null !== $reportItem || null === $streamKind ? $reportItem : $this->ebuPlace($streamKind, $format);
        if (null !== $reportItem) {
            $references[] = [ 'QC.EBU.IO, item in the EBU QC report of MediaInfo', [ $this->ebuLink($reportItem, $urlPrefix) ] ];
        }
        $items = [];
        foreach (array_diff($this->ebuRelated($identifier), [ $reportItem ]) as $itemId) {
            $items[] = $this->ebuLink($itemId, $urlPrefix);
        }
        if (!empty($items)) {
            $references[] = [ 'QC.EBU.IO, related items', $items ];
        }
        $references[] = [ null, [ '<a href="'.$urlPrefix.'Checks/'.$identifier.'">More information...</a>' ] ];

        return $references;
    }
}
