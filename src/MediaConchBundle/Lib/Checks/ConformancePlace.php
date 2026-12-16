<?php

namespace MediaConchBundle\Lib\Checks;

/**
 * Place of a conformance message in a report: the specification its text names and the element it is about.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class ConformancePlace
{
    /**
     * Place of a requirement in its specification (HTML), e.g. "clause 5.4 Title" or "Table 22 Title", linked to the
     * section for an RFC (each section of an RFC has an anchor on the IETF site).
     */
    private function clause($requirement)
    {
        $html = htmlspecialchars(trim((preg_match('/^[0-9A-Z][0-9.]*$/', $requirement[1]) ? 'clause ' : '').$requirement[1].' '.$requirement[2]));
        $rfc = [];
        if (preg_match('/^RFC_(\d+)$/', $requirement[0], $rfc) && preg_match('/^\d+(\.\d+)*$/', $requirement[1])) {
            return '<a href="//datatracker.ietf.org/doc/html/rfc'.$rfc[1].'#section-'.$requirement[1].'">'.$html.'</a>';
        }

        return $html;
    }

    /**
     * Requirements as [ [ where (HTML), [ text (HTML) ] ] ]; $editions is specification => usual edition, $link gives the
     * link (HTML) to a specification.
     */
    public function items($requirements, $editions, $link)
    {
        $items = [];
        foreach ($requirements as $requirement) {
            $edition = isset($requirement[4]) ? $requirement[4] : (isset($editions[$requirement[0]]) ? $editions[$requirement[0]] : '');
            $where = [ $link($requirement[0]), '' !== $edition ? 'edition '.htmlspecialchars($edition) : '', $this->clause($requirement) ];
            $items[] = [ implode(', ', array_filter($where, 'strlen')), [ htmlspecialchars($requirement[3]) ] ];
        }

        return $items;
    }

    /**
     * Requirements of one specification, for its tab: the specification ($link, HTML) and its usual edition are written
     * once, before the requirements, each one having then only its place and its edition when it is another one.
     */
    public function tabItems($requirements, $editions, $link)
    {
        $specId = $requirements[0][0];
        $items = [ [ null, [ $link.(isset($editions[$specId]) ? ', edition '.htmlspecialchars($editions[$specId]) : '') ] ] ];
        foreach ($requirements as $requirement) {
            $where = [ $this->clause($requirement), isset($requirement[4]) ? 'edition '.htmlspecialchars($requirement[4]) : '' ];
            $items[] = [ implode(', ', array_filter($where, 'strlen')) ?: 'General', [ htmlspecialchars($requirement[3]) ] ];
        }

        return $items;
    }

    /**
     * Blocks of the page of a message with the elements of the specifications the message is about
     * ([ [ specification (HTML), [ elements (HTML) ] ] ], from the former checks): they are put with the requirements of
     * their specification, in a block of their own only when the message has no requirement.
     */
    public function withElements($blocks, $elements)
    {
        if (empty($elements)) {
            return $blocks;
        }
        $index = array_search('Requirements of the specifications', array_column($blocks, 0), true);
        if (false === $index) {
            $blocks[] = [ 'Elements of the specifications', $elements ];

            return $blocks;
        }
        foreach ($elements as $element) {
            $blocks[$index][1][] = [ $element[0].', elements the message is about', $element[1] ];
            if (!empty($blocks[$index][2])) {
                // Tab of the specification, the name is the identifier of the link without "_"
                $name = preg_match('~Specs/([^"/]+)"~', $element[0], $match) ? str_replace('_', ' ', $match[1]) : strip_tags($element[0]);
                $head = isset($blocks[$index][2][$name]) ? [] : [ [ null, [ $element[0] ] ] ];
                $blocks[$index][2][$name] = array_merge(isset($blocks[$index][2][$name]) ? $blocks[$index][2][$name] : [], $head, [ [ 'Elements the message is about', $element[1] ] ]);
            }
        }

        return $blocks;
    }

    /**
     * Requirements grouped by name of specification, in the order of the list, when they are worth it: more than 5 requirements
     * from more than 1 specification; else [].
     */
    public function bySpec($requirements)
    {
        $bySpec = [];
        foreach ($requirements as $requirement) {
            $bySpec[str_replace('_', ' ', $requirement[0])][] = $requirement;
        }

        return count($requirements) > 5 && count($bySpec) > 1 ? $bySpec : [];
    }

    /**
     * Specification adding the constraint a message of a report is about, named in its text
     * ("... (additional constraint from EBU Tech 3393)"), else null: [ name in the text, [ specifications ] ];
     * $constraints is beginning of the name in the text => specifications, the longest beginning is used
     * (e.g. "SMPTE ST 2067-21" and not "SMPTE ST 2067-2").
     */
    public function constraintSpecs($text, $constraints)
    {
        if (!preg_match('/additional constraint from ([^,)]+)/', (string) $text, $match)) {
            return null;
        }
        $found = null;
        foreach (array_keys($constraints) as $name) {
            if (0 === strpos($match[1], $name) && (null === $found || strlen($name) > strlen($found))) {
                $found = $name;
            }
        }

        return null === $found ? null : [ trim($match[1]), $constraints[$found] ];
    }

    /**
     * Whether a requirement is about a profile named as in MediaInfo (e.g. "ARD_ZDF_HDF-02b"): the requirements of
     * the ARD/ZDF profiles start with the profiles they are about, e.g. "HDF02 and HDF03 profiles: ...",
     * "XDF-01: ...", "HDF and SDF profiles: ...", nothing named meaning all the profiles.
     */
    public function isAboutProfile($requirement, $profile)
    {
        $scope = strstr($requirement[3], ':', true);
        if (!preg_match('/_([A-Z]DF)-?(\d\d)/', $profile, $wanted) || false === $scope) {
            return true;
        }
        // "ARD/ZDF" and the prefix of the names are not profiles
        if (!preg_match_all('/\b([A-Z]DF)(\d\d)?/', str_replace([ 'ARD_ZDF_', 'ARD/ZDF', '-' ], '', $scope), $names, PREG_SET_ORDER)) {
            return true;
        }
        foreach ($names as $name) {
            if ($name[1] === $wanted[1] && (!isset($name[2]) || $name[2] === $wanted[2])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Requirements and specifications of a message of a report ([ requirements, specifications ]). The same message is
     * used for the constraints of several specifications: only the ones of the specifications adding the constraint
     * named in the text are kept (the requirements about the profile named for a profile, e.g. of ARD/ZDF), else the
     * ones of the specifications only adding constraints ($rules['constraintsOnly'], e.g. profiles) are not kept.
     */
    public function references($requirements, $specs, $text, $path, $rules)
    {
        $constraint = $this->constraintSpecs($text, $rules['constraints']);
        $keep = function ($specId) use ($constraint, $rules) {
            return null !== $constraint ? in_array($specId, $constraint[1], true) : !in_array($specId, $rules['constraintsOnly'], true);
        };
        $kept = array_values(array_filter($requirements, function ($requirement) use ($keep, $constraint) {
            return $keep($requirement[0]) && (null === $constraint || $this->isAboutProfile($requirement, $constraint[0]));
        }));
        $kept = [ $this->requirements($kept, $path), array_values(array_filter($specs, $keep)) ];
        if (null !== $constraint && empty($kept[0])) {
            $kept = $this->unknownConstraint($requirements, $specs, $path, $rules, $constraint[1]);
        }

        return !empty($kept[0]) || !empty($kept[1]) ? $kept : [ $requirements, $specs ];
    }

    /**
     * No requirement known for the constraint named in the text: the specification alone for a profile, else the
     * requirements of the other specifications with the specifications of the constraint.
     */
    private function unknownConstraint($requirements, $specs, $path, $rules, $constraintSpecs)
    {
        if (in_array($constraintSpecs[0], $rules['constraintsOnly'], true)) {
            return [ [], [ $constraintSpecs[0] ] ];
        }
        $kept = $this->references($requirements, $specs, null, $path, $rules);

        return [ $kept[0], array_values(array_unique(array_merge($kept[1], $constraintSpecs))) ];
    }

    /**
     * Requirements about the place of a message of a report. A generic message (e.g. an attribute is not present) has a
     * requirement per element, with the element and the names it is about: only the ones about an element and a name of
     * the place of the message are kept, the requirements without element being kept when there is none of them.
     */
    public function requirements($requirements, $path)
    {
        // Place without the positions, e.g. "audioObject0/importance" or "audioBlockFormat12"
        $keys = [];
        foreach ($path as $key) {
            foreach (explode('/', $key) as $part) {
                $keys[] = preg_replace('/\d+$/', '', $part);
            }
        }
        $about = function ($requirement) use ($keys) {
            return isset($requirement[6]) && !empty(array_intersect($requirement[6], $keys));
        };
        $exact = array_values(array_filter($requirements, function ($requirement) use ($keys, $about) {
            return $about($requirement) && in_array($requirement[5], $keys, true);
        }));
        if (!empty($exact)) {
            return $exact;
        }
        $named = array_values(array_filter($requirements, $about));

        return !empty($named) ? $named : array_values(array_filter($requirements, function ($requirement) {
            return !isset($requirement[5]);
        }));
    }
}
