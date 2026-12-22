<?php

namespace MediaConchBundle\Lib\Checks;

/**
 * Catalog of the conformance messages of MediaInfoLib (Resources/data/ConformanceList.php, generated), with the specifications
 * and the documentation from the rules of Resources/data/ConformanceRules.php. The QC.EBU.IO items are in ConformanceEbu,
 * the search of the message of a text of a report in ConformanceMatcher.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.TooManyMethods)
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
class Conformance
{
    private static $list;
    private static $rules;
    private static $requirements;

    private function load()
    {
        if (null === self::$list) {
            self::$list = require __DIR__.'/../../Resources/data/ConformanceList.php';
            self::$rules = require __DIR__.'/../../Resources/data/ConformanceRules.php';
            self::$requirements = require __DIR__.'/../../Resources/data/ConformanceRequirements.php';
        }
    }

    /**
     * Part of the catalog generated from MediaInfoLib, e.g. "messages" or "ebuPlaces" (see ConformanceList.php).
     */
    public function catalog($key)
    {
        $this->load();

        return self::$list[$key];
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
     * Template of a text or of a field as HTML, arguments shown as "(name)".
     */
    public function html($template)
    {
        // Optional part, from "[?" to the first "]" after it as in MediaInfoLib, shown without its marks; the other "[" and
        // "]" are text (e.g. "[More conformance errors...]")
        $template = preg_replace('/\[\?([^\]]*)\]/', '$1', $template);
        $html = htmlspecialchars(str_replace([ '{{', '}}' ], [ "\x01", "\x02" ], $template));
        $html = preg_replace('/\{(\w+)(?::[^}]*)?\}/', '<code>($1)</code>', $html);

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

    /**
     * Sentence of a message as text, without its details, arguments shown as "(name)": the heading of its page.
     */
    public function sentenceText($identifier)
    {
        // The HTML has no other tag than the ones of the arguments, its "<" and ">" are escaped
        return html_entity_decode(strip_tags($this->sentenceHtml($identifier)), ENT_QUOTES, 'UTF-8');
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
        $required = array_column($this->requirements($identifier), 0);
        // Specifications of a group of messages, only for a message having no requirement from one of them
        $subject = $this->subject($identifier);
        foreach (self::$rules['specsWithoutRequirement'] as $rule) {
            if (preg_match($rule[0], $subject) && empty(array_intersect($rule[1], $required))) {
                $specs = array_merge($specs, $rule[1]);
            }
        }

        return array_values(array_unique(array_merge($specs, $required)));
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
        // Text, not HTML: it is the heading of the page
        $data = [ [ 'Name of this sponsor', [ [ null, [ $name ] ] ] ] ];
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
     * of several specifications: with the text of the report, only the specifications adding the constraint are kept when the
     * text names it, else the specifications adding constraints (e.g. profiles) are not kept (see ConformancePlace::references()).
     */
    private function specReferences($identifier, $urlPrefix, $text, $path)
    {
        $this->load();
        $requirements = $this->requirements($identifier);
        $specs = array_values(array_diff($this->specs($identifier), array_column($requirements, 0)));
        if (null !== $text) {
            list($requirements, $specs) = (new ConformancePlace())->references($requirements, $specs, $text, $path, self::$rules);
        }
        $references = $this->requirementItems($identifier, $urlPrefix, $requirements);
        foreach ($specs as $specId) {
            $references[] = [ $this->specLink($specId, $urlPrefix), [] ];
        }

        return $references;
    }

    /**
     * Problem of a message, e.g. "Missing", from the last part of its identifier: the longest problem starting it as
     * whole words, e.g. "MissingIn" for "MissingInFooterPartition" but not for "MissingIndex".
     */
    public function problem($identifier)
    {
        $this->load();
        $last = substr(strrchr($identifier, '_'), 1);
        $found = null;
        foreach (array_keys(self::$rules['problems']) as $problem) {
            // Whole words: the problem is not followed by a lower case letter
            if (0 === strpos($last, $problem) && !ctype_lower((string) substr($last, strlen($problem), 1)) && strlen($problem) > strlen((string) $found)) {
                $found = $problem;
            }
        }

        return $found;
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

    public function messageLink($identifier, $urlPrefix)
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

        // Text, not HTML: it is the heading of the page
        $data = [ [ 'Name of this format', [ [ null, [ $this->formatName($format).' conformance messages' ] ] ] ] ];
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

        // Heading of the page: the sentence of the message (the identifier is in the URL)
        $data = [ [ 'Name of this message', [ [ null, [ $this->sentenceText($identifier) ] ] ] ] ];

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
        $ebu = new ConformanceEbu();
        $data = (new ConformancePlace())->withElements($data, $this->legacyElements($identifier, '../'));

        // Item MediaInfo reports the message in (same list as its EBU QC output)
        $data[] = [ 'QC.EBU.IO Test Item in the EBU QC report of MediaInfo', [ [ null, $ebu->reportItems($identifier) ] ] ];
        // Items the message is related to
        $related = $ebu->relatedLines($identifier, '../');
        if (!empty($related)) {
            $data[] = [ 'Related QC.EBU.IO Test Items', [ [ null, $related ] ] ];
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
     * $report is about the message in the report: 'text' (the specifications of the constraint it names), 'path' (the
     * elements it is in), 'args' (values of its arguments, from the text if not given), 'kind' and 'format' of its stream
     * (the QC.EBU.IO item of its place, see conformance_track()) and 'adm' (audio stream with ADM metadata).
     */
    public function references($identifier, $urlPrefix = '', $report = [])
    {
        $report += [ 'text' => null, 'path' => [], 'args' => null, 'kind' => null, 'format' => '', 'adm' => false ];
        $ebu = new ConformanceEbu();
        $references = $this->specReferences($identifier, $urlPrefix, $report['text'], $report['path']);
        // Item MediaInfo reports the message in: the one of the message, with the values of its text, else the one of its place
        $arguments = null !== $report['args'] || null === $report['text'] ? (array) $report['args'] : (new ConformanceMatcher())->arguments($identifier, $report['text']);
        $reportItem = $ebu->report($identifier, $arguments, null === $report['kind'] ? null : (bool) $report['adm']);
        $reportItem = null !== $reportItem || null === $report['kind'] ? $reportItem : $ebu->place($report['kind'], $report['format']);
        if (null !== $reportItem) {
            $references[] = [ 'QC.EBU.IO, item in the EBU QC report of MediaInfo', [ $ebu->link($reportItem, $urlPrefix) ] ];
        }
        $items = [];
        foreach (array_diff($ebu->related($identifier, $arguments), [ $reportItem ]) as $itemId) {
            $items[] = $ebu->link($itemId, $urlPrefix);
        }
        if (!empty($items)) {
            $references[] = [ 'QC.EBU.IO, related items', $items ];
        }
        $references[] = [ null, [ '<a href="'.$urlPrefix.'Checks/'.$identifier.'">More information...</a>' ] ];

        return $references;
    }
}
