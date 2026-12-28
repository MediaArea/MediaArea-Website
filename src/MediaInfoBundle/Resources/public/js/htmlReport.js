/* HTML report of MediaInfo, for MediaInfoOnline and MediaBin.

   mediaInfoHtmlReport(report) gives the content of the report as nodes to insert in the page. What a report shows
   comes from the analyzed file, so only what MediaInfo writes in a report is kept, in a wide sense for the reports to
   come, and nothing which can run a script, load something or change the page around the report:
   - an element which is not in the list is removed with its content (script, style sheet, frame, form...),
   - an attribute which is not in the list is removed (events, style, id...),
   - a class which is not a class of a report is removed,
   - a picture is kept when it is data written in the report, as the covers are, or when it comes from a site of the
     list, as the cards of the EBU QC items do (option Conformance_EbuQcCards of MediaInfo), which is then asked for
     it without the address of the page,
   - a link is kept when it goes to a site of the same list, and opens in another tab.

   The report is read in a document of its own, where nothing is loaded and nothing runs, and its nodes are moved to
   the page without being written again as text.

   The style sheet of the report is not kept, its styles are in mediainfoonline.css: a new class of a report is to add
   here and there. */
var mediaInfoHtmlReport = (function () {
    var HTML_NAMESPACE = 'http://www.w3.org/1999/xhtml';
    var ELEMENTS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'br', 'hr', 'div', 'span', 'pre', 'code',
        'b', 'strong', 'i', 'em', 'u', 'small', 'sub', 'sup',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'table', 'caption', 'colgroup', 'col', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'img', 'a'
    ];
    var ATTRIBUTES = ['class', 'alt', 'title', 'lang', 'dir'];
    // Attributes of tables: the presentation of a report in the former format is written with them
    var NUMBERS = ['colspan', 'rowspan', 'span', 'border', 'cellpadding', 'cellspacing'];
    var SIZES = ['width', 'height'];
    var CLASSES = ['Prefix', 'cover-image', 'overlay-sheet', 'overlay-image', 'EbuQc', 'EbuQcCard'];
    var NUMBER = /^[0-9]{1,4}$/;
    var SIZE = /^[0-9]{1,4}%?$/;
    var PICTURE_DATA = /^data:(image\/(?!svg)[a-z0-9.+-]+)?;base64,[a-z0-9+\/=]*$/i;
    // Sites a picture of a report can come from and a link of a report can go to
    var SITES = ['qc.ebu.io'];

    var isOfASite = function(value) {
        var url;

        try {
            url = new URL(value);
        } catch (e) {
            return false;
        }

        return 'https:' === url.protocol && '' === url.username && '' === url.password && '' === url.port &&
            -1 !== SITES.indexOf(url.hostname);
    };

    // Value to keep for an attribute, null to remove it
    var attributeValue = function(element, name, value) {
        if ('src' === name && 'img' === element.localName) {
            return PICTURE_DATA.test(value) || isOfASite(value) ? value : null;
        }

        if ('href' === name && 'a' === element.localName) {
            return isOfASite(value) ? value : null;
        }

        if ('class' === name) {
            value = value.split(/\s+/).filter(function(name) {
                return -1 !== CLASSES.indexOf(name);
            }).join(' ');

            return value ? value : null;
        }

        if (-1 !== SIZES.indexOf(name)) {
            return SIZE.test(value) ? value : null;
        }

        if (-1 !== NUMBERS.indexOf(name)) {
            return NUMBER.test(value) ? value : null;
        }

        return -1 !== ATTRIBUTES.indexOf(name) ? value : null;
    };

    var clean = function(element) {
        if (HTML_NAMESPACE !== element.namespaceURI || -1 === ELEMENTS.indexOf(element.localName)) {
            if (element.parentNode) {
                element.parentNode.removeChild(element);
            }

            return;
        }

        Array.prototype.slice.call(element.attributes).forEach(function(attribute) {
            var value = attributeValue(element, attribute.name, attribute.value);

            if (null === value) {
                element.removeAttribute(attribute.name);
            } else if (value !== attribute.value) {
                element.setAttribute(attribute.name, value);
            }
        });

        if ('img' === element.localName) {
            if (!element.hasAttribute('src')) {
                // A picture which is neither data of the report nor from a site of the list shows nothing
                if (element.parentNode) {
                    element.parentNode.removeChild(element);
                }

                return;
            }

            element.setAttribute('referrerpolicy', 'no-referrer');
        }

        if ('a' === element.localName && element.hasAttribute('href')) {
            // The report stays in its tab, and the other site knows nothing of it
            element.setAttribute('target', '_blank');
            element.setAttribute('rel', 'noopener noreferrer');
        }

        // Report in the former format (the one of the MediaInfo of MediaBin): names and values on half of the width
        // each
        if ('td' === element.localName && '150' === element.getAttribute('width')) {
            element.setAttribute('width', '50%');
        }
        if ('td' === element.localName && '3' === element.getAttribute('colspan')) {
            element.removeAttribute('colspan');
        }
    };

    return function(report) {
        var body = new DOMParser().parseFromString(report, 'text/html').body;
        var nodes = document.createDocumentFragment();

        Array.prototype.slice.call(body.querySelectorAll('*')).forEach(clean);

        while (body.firstChild) {
            nodes.appendChild(body.firstChild);
        }

        return nodes;
    };
})();
