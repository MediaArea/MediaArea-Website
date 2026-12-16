<?php

namespace MediaConchBundle\Lib\Checks;

/**
 * QC.EBU.IO items of the conformance messages, all from MediaInfoLib (Resources/data/ConformanceList.php, generated from
 * MediaInfo_Conformance_EbuQc.h), used as in the EBU QC output of MediaInfo (Export_EbuQc.cpp): the item a message is
 * reported in (the one of the message, else the one of its place) and the items it is related to.
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
class ConformanceEbu
{
    // Items of the ADM metadata of an audio stream (Item_IsAdm() of Export_EbuQc.cpp): MediaInfo uses them only for an
    // audio stream with ADM metadata, the messages are in the item of their place else
    const ADM_ITEMS = [ '0180F', '0198F', '0181F', '0182F', '0183F', '0184F', '0185F', '0186F', '0187F', '0229F' ];

    private static $items;
    private static $cache = [];

    private function catalog($key)
    {
        return (new Conformance())->catalog($key);
    }

    /**
     * QC.EBU.IO item: [ name, definition ].
     */
    public function item($itemId)
    {
        if (null === self::$items) {
            self::$items = require __DIR__.'/../../Resources/data/QcEbuIoItems.php';
        }

        return isset(self::$items[$itemId]) ? self::$items[$itemId] : null;
    }

    /**
     * Identifier of a QC.EBU.IO item from the name its page had before the pages were named by identifier, else null.
     */
    public function keyFromOldName($name)
    {
        $old = [ 'Audio_Coding_Syntax' => '0006F', 'Audio_Sample_Rate' => '0013X' ];

        return isset($old[$name]) ? $old[$name] : null;
    }

    public function link($itemId, $urlPrefix)
    {
        $item = $this->item($itemId);

        return '<a href="'.$urlPrefix.'Specs/QC.EBU.IO/'.$itemId.'">'.$itemId.($item ? ' '.htmlspecialchars($item[0]) : '').'</a>';
    }

    /**
     * QC.EBU.IO items MediaInfo reports a message in, from its EBU QC output: [ [ item, argument or '', value ] ],
     * nothing when it is the item of the place of the message.
     */
    public function reportLines($identifier)
    {
        $lines = $this->catalog('ebuMessages');

        return isset($lines[$identifier]) ? $lines[$identifier] : [];
    }

    /**
     * QC.EBU.IO items related to a message in MediaInfoLib only when one of its arguments has a value (e.g. the name of
     * an MXF property): [ [ item, argument, value ] ].
     */
    public function relatedArgumentLines($identifier)
    {
        $lines = $this->catalog('ebuRelatedArguments');

        return isset($lines[$identifier]) ? $lines[$identifier] : [];
    }

    /**
     * QC.EBU.IO items related to a message in MediaInfoLib: the ones of its format, then the ones of the message, then,
     * with the values of its arguments when they are known, the ones for these values: the items of EbuQc_Related_Get(),
     * which lists the ones of the message and the ones for a value together, in the order of the lines of the header.
     * They are in the "RelatedItems" detail of the message in the EBU QC output of MediaInfo, without result.
     */
    public function linked($identifier, $arguments = [])
    {
        $formats = $this->catalog('ebuRelatedFormats');
        $messages = $this->catalog('ebuRelated');
        $format = (new Conformance())->formatOf($identifier);
        $items = array_merge(isset($formats[$format]) ? $formats[$format] : [], isset($messages[$identifier]) ? $messages[$identifier] : []);
        foreach ($this->relatedArgumentLines($identifier) as list($itemId, $argument, $value)) {
            if (isset($arguments[$argument]) && (string) $arguments[$argument] === $value) {
                $items[] = $itemId;
            }
        }

        return array_values(array_unique($items));
    }

    /**
     * QC.EBU.IO items of a message: the related ones, including the ones for a value of an argument, then the ones
     * MediaInfo reports it in.
     */
    public function items($identifier)
    {
        return array_values(array_unique(array_merge($this->linked($identifier), array_column($this->relatedArgumentLines($identifier), 0), array_column($this->reportLines($identifier), 0))));
    }

    /**
     * QC.EBU.IO items a message is related to, without the items MediaInfo reports it in; with the values of its
     * arguments, the ones for these values too.
     */
    public function related($identifier, $arguments = [])
    {
        return array_values(array_diff($this->linked($identifier, $arguments), array_column($this->reportLines($identifier), 0)));
    }

    /**
     * Condition on an argument (HTML), e.g. "<code>(name)</code> is Component Depth", several values separated by commas,
     * the last one by "or".
     */
    private function condition($argument, $values)
    {
        $values = array_map('htmlspecialchars', $values);
        $last = array_pop($values);

        return '<code>('.htmlspecialchars($argument).')</code> is '.(empty($values) ? '' : implode(', ', $values).' or ').$last;
    }

    /**
     * Values of an argument for which a message is related to each item: [ item => [ argument => [ values ] ] ].
     */
    private function relatedValues($identifier)
    {
        $values = [];
        foreach ($this->relatedArgumentLines($identifier) as list($itemId, $argument, $value)) {
            $values[$itemId][$argument][] = $value;
        }

        return $values;
    }

    /**
     * Lines about the QC.EBU.IO items a message is related to for a value of an argument, for the page of the message.
     */
    public function relatedWhen($identifier, $urlPrefix)
    {
        $lines = [];
        foreach ($this->relatedValues($identifier) as $itemId => $arguments) {
            foreach ($arguments as $argument => $values) {
                $lines[] = 'When '.$this->condition($argument, $values).': '.$this->link((string) $itemId, $urlPrefix);
            }
        }

        return $lines;
    }

    /**
     * QC.EBU.IO item MediaInfo reports a message in, with the values of its arguments when they are known and whether
     * its stream is an audio stream with ADM metadata, null when the stream is not known (Message_Item_Get() of
     * Export_EbuQc.cpp); null when it is the item of the place of the message.
     */
    public function report($identifier, $arguments = [], $adm = null)
    {
        $adm = null === $adm || $adm;
        foreach ($this->reportLines($identifier) as list($itemId, $argument, $value)) {
            if ('' === $argument || (isset($arguments[$argument]) && (string) $arguments[$argument] === $value)) {
                // The first line matching is used, an ADM item only for a stream with ADM metadata
                return $adm || !in_array($itemId, self::ADM_ITEMS, true) ? $itemId : null;
            }
        }

        return null;
    }

    /**
     * QC.EBU.IO item of the place of a message: kind of the stream it is in (e.g. "Audio") and format of this stream.
     * The messages of the other and menu streams (e.g. time codes) are in the item of the file, with the format of the file.
     */
    public function place($streamKind, $format = '')
    {
        $streamKind = in_array($streamKind, [ 'Other', 'Menu' ], true) ? 'General' : $streamKind;
        foreach ($this->catalog('ebuPlaces') as list($placeKind, $placeFormat, $itemId)) {
            if ($placeKind === $streamKind && ('' === $placeFormat || $placeFormat === $format)) {
                return $itemId;
            }
        }

        return null;
    }

    /**
     * QC.EBU.IO items of the places of the messages of a format (e.g. "Mxf"): the items MediaInfoLib relates to all the
     * messages of the format which are items of a place, MediaInfoLib saying that most of these messages are in them
     * (EBUQC_RELATED_FORMAT lines); none when it gives none (e.g. for the messages of all formats).
     */
    public function formatPlaces($format)
    {
        $formats = $this->catalog('ebuRelatedFormats');

        return array_values(array_intersect(isset($formats[$format]) ? $formats[$format] : [], array_column($this->catalog('ebuPlaces'), 2)));
    }

    /**
     * Places of each QC.EBU.IO item of place, as text: [ item => "DCP CPL files, IMF CPL files" ]; $file is the name of
     * the place of the General stream of the files of the formats without place of their own.
     */
    public function placeNames($file = 'files of the other formats')
    {
        $kinds = [ 'General' => $file, 'Video' => 'video streams', 'Audio' => 'audio streams', 'Text' => 'text streams', 'Image' => 'image streams' ];
        $names = [];
        foreach ($this->catalog('ebuPlaces') as list($placeKind, $placeFormat, $itemId)) {
            $name = isset($kinds[$placeKind]) ? $kinds[$placeKind] : $placeKind;
            $names[$itemId][] = '' === $placeFormat ? $name : $placeFormat.('General' === $placeKind ? ' files' : ' '.$name);
        }

        return array_map(function ($list) {
            return implode(', ', $list);
        }, $names);
    }

    /**
     * Sentence about the items of the places, HTML: all of them, or for a message of a format, only the items of the
     * places of this format when MediaInfoLib gives them (else the item depends only on the stream the message is in).
     */
    private function placesSentence($urlPrefix, $format = null)
    {
        $names = null === $format ? $this->placeNames() : $this->placeNames('the file');
        $itemIds = null === $format ? array_keys($names) : $this->formatPlaces($format);
        $places = [];
        foreach ($itemIds as $itemId) {
            $places[] = $this->link((string) $itemId, $urlPrefix).' ('.htmlspecialchars($names[$itemId]).')';
        }
        if (null === $format) {
            return 'Item of the place of the message: '.implode(', ', $places).'. The messages of the other and menu streams (e.g. time codes) are in the item of the file.';
        }
        $stream = 'the item of the stream the message is in (<a href="'.$urlPrefix.'Specs/QC.EBU.IO">items of the places</a>), the one of the file for the other and menu streams (e.g. time codes).';
        if (empty($places)) {
            return 'Item of the place of the message: '.$stream;
        }

        return 'Item of the place of the message: '.implode(', ', $places).' for most of the '.htmlspecialchars((new Conformance())->formatName($format)).' messages, else '.$stream;
    }

    /**
     * Lines about the QC.EBU.IO item MediaInfo reports a message in, for the page of the message.
     */
    public function reportItems($identifier)
    {
        $lines = [];
        $isFixed = false;
        foreach ($this->reportLines($identifier) as list($itemId, $argument, $value)) {
            $isAdm = in_array($itemId, self::ADM_ITEMS, true);
            $isFixed = $isFixed || ('' === $argument && !$isAdm);
            $when = '' === $argument ? '' : 'When '.$this->condition($argument, [ $value ]).': ';
            $lines[] = $when.$this->link($itemId, '../').($isAdm ? ', for an audio stream with ADM metadata' : '');
        }
        if (!$isFixed) {
            // Item of the place: only the items MediaInfoLib gives for the places of the format of the message, not the
            // items of all the places (e.g. of a DCP or IMF CPL for an MXF message)
            $lines[] = (empty($lines) ? '' : 'Else: ').$this->placesSentence('../', (new Conformance())->formatOf($identifier));
        }

        return $lines;
    }

    /**
     * QC.EBU.IO items used by at least one message, including the items of the places.
     */
    public function itemsUsed()
    {
        if (!isset(self::$cache['itemsUsed'])) {
            $used = array_fill_keys(array_column($this->catalog('ebuPlaces'), 2), true);
            foreach ((new Conformance())->identifiers() as $identifier) {
                $used += array_fill_keys($this->items($identifier), true);
            }
            ksort($used);
            self::$cache['itemsUsed'] = array_map('strval', array_keys($used));
        }

        return self::$cache['itemsUsed'];
    }

    /**
     * Messages MediaInfo reports in an item, as links, with the condition on an argument if any.
     */
    private function reportedMessages($itemId, $urlPrefix)
    {
        $lines = [];
        foreach ($this->catalog('ebuMessages') as $identifier => $reportLines) {
            foreach ($reportLines as list($lineItemId, $argument, $value)) {
                if ($lineItemId === $itemId) {
                    $when = '' === $argument ? '' : ' (when '.$this->condition($argument, [ $value ]).')';
                    $lines[] = (new Conformance())->messageLink($identifier, $urlPrefix).$when;
                }
            }
        }

        return $lines;
    }

    /**
     * Messages related to an item (not reported in it), as links, with the condition on an argument if any.
     */
    private function relatedMessages($itemId, $urlPrefix)
    {
        $lines = [];
        foreach ((new Conformance())->identifiers() as $identifier) {
            if (in_array($itemId, $this->related($identifier), true)) {
                $lines[] = (new Conformance())->messageLink($identifier, $urlPrefix);
            }
            $values = $this->relatedValues($identifier);
            foreach (isset($values[$itemId]) ? $values[$itemId] : [] as $argument => $list) {
                $lines[] = (new Conformance())->messageLink($identifier, $urlPrefix).' (when '.$this->condition($argument, $list).')';
            }
        }

        return $lines;
    }

    /**
     * What MediaInfo does with an item, HTML lines: item of a place, ADM item.
     */
    private function itemUse($itemId, $urlPrefix)
    {
        $lines = [];
        $names = $this->placeNames();
        if (isset($names[$itemId])) {
            $lines[] = 'MediaInfo reports in this item the messages of the '.htmlspecialchars($names[$itemId]).' which have no item of their own'
                .('0020W' === $itemId ? ', with the messages of their other and menu streams (e.g. time codes)' : '')
                .' (<a href="'.$urlPrefix.'Specs/QC.EBU.IO">list of the messages having no item of their own and no related item</a>).';
        }
        $adm = [
            '0198F' => 'for each audio stream with ADM metadata',
            '0180F' => 'for each audio stream with ADM metadata signaling a profile or having a message about the profiles',
            '0181F' => 'for each audio stream with ADM metadata having a message about this count or signaling a profile',
        ];
        if (in_array($itemId, self::ADM_ITEMS, true)) {
            $lines[] = 'MediaInfo outputs this item '.(isset($adm[$itemId]) ? $adm[$itemId] : 'for each audio stream with ADM metadata having a message about this count (a limit is not met)')
                .': as a check, with a result, when there is a message about it, else as a report (the value read, not checked).';
        }

        return $lines;
    }

    /**
     * Blocks of the page of an item about the conformance messages.
     */
    public function itemBlocks($itemId, $urlPrefix)
    {
        $blocks = [];
        $use = $this->itemUse($itemId, $urlPrefix);
        if (!empty($use)) {
            $blocks[] = [ 'Use of this item by MediaInfo', [ [ null, $use ] ] ];
        }
        $reported = $this->reportedMessages($itemId, $urlPrefix);
        if (!empty($reported)) {
            $blocks[] = [ 'List of conformance messages MediaInfo reports in this item', [ [ null, $reported ] ] ];
        }
        $related = $this->relatedMessages($itemId, $urlPrefix);
        if (!empty($related)) {
            $blocks[] = [ 'List of conformance messages related to this item', [ [ null, array_merge([ 'Messages about the same subject: MediaInfo cites this item in their "RelatedItems" detail, without result, unless it reports them in this item (e.g. when it is the item of their place).' ], $related) ] ] ];
        }

        return $blocks;
    }

    /**
     * Messages having no item of their own and no related item, by format: [ [ format, [ links ] ] ], with the sentence
     * about the items of the places first.
     */
    public function placeOnlyMessages($urlPrefix)
    {
        $groups = [];
        foreach ((new Conformance())->identifiers() as $identifier) {
            if (empty($this->items($identifier))) {
                $groups[(new Conformance())->formatOf($identifier)][] = (new Conformance())->messageLink($identifier, $urlPrefix);
            }
        }
        if (empty($groups)) {
            return [];
        }
        $items = [ [ null, [ 'MediaInfo reports these messages in the item of their place. '.$this->placesSentence($urlPrefix) ] ] ];
        foreach ($groups as $format => $lines) {
            $items[] = [ '<a href="'.$urlPrefix.'Checks/'.$format.'">'.htmlspecialchars((new Conformance())->formatName($format)).'</a> ('.count($lines).')', $lines ];
        }

        return $items;
    }
}
