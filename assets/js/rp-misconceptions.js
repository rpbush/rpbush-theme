/**
 * rp-misconceptions.js — progressive enhancement for .rp-misconception-list
 *
 * Rewrites each .rp-misconception-item <li> into a <details>/<summary>
 * accordion so readers can scan the myth statements (collapsed) and expand
 * only the corrections they care about.
 *
 * No-JS fallback: the original <ul><li> structure stays in the DOM while
 * this script loads; if JS is blocked the existing side-by-side grid CSS
 * renders all items fully expanded — acceptable and readable.
 *
 * Runs after DOMContentLoaded (enqueued in footer via functions.php).
 * Only loaded on single posts (is_single() check server-side).
 */
(function () {
    'use strict';

    /**
     * Enhance a single .rp-misconception-list element.
     * @param {HTMLUListElement} list
     */
    function enhanceList(list) {
        var items = list.querySelectorAll('li.rp-misconception-item');
        if (!items.length) { return; }

        items.forEach(function (li) {
            var wrongEl = li.querySelector('.rp-misconception-wrong');
            var rightEl = li.querySelector('.rp-misconception-right');
            if (!wrongEl || !rightEl) { return; } // malformed item — skip

            // Build <details> wrapper
            var details = document.createElement('details');
            details.className = 'rp-misconception-details';

            // Build <summary> from the wrong-belief div
            var summary = document.createElement('summary');
            summary.className = 'rp-misconception-wrong';

            // Add toggle indicator span (styled via CSS ::before)
            var toggle = document.createElement('span');
            toggle.className = 'rp-misconception-toggle';
            toggle.setAttribute('aria-hidden', 'true');
            summary.appendChild(toggle);

            // Move wrong-belief text nodes into summary
            // (cloneNode so we don't disturb event handlers if any)
            var wrongContents = wrongEl.cloneNode(true);
            // Transfer child nodes from the cloned wrongEl into summary
            while (wrongContents.firstChild) {
                summary.appendChild(wrongContents.firstChild);
            }

            // Build correction div
            var correction = document.createElement('div');
            correction.className = 'rp-misconception-right';
            var rightContents = rightEl.cloneNode(true);
            while (rightContents.firstChild) {
                correction.appendChild(rightContents.firstChild);
            }

            details.appendChild(summary);
            details.appendChild(correction);

            // Replace the original <li> with the <details> element.
            // The parent is the <ul>; we insert before then remove after.
            list.insertBefore(details, li);
            list.removeChild(li);
        });

        // The list is now a mix of <details> elements (no longer <li>).
        // Swap the container tag from <ul> to a <div> so it's valid HTML.
        var div = document.createElement('div');
        div.className = list.className; // preserves rp-misconception-list
        while (list.firstChild) {
            div.appendChild(list.firstChild);
        }
        list.parentNode.replaceChild(div, list);
    }

    // Run on all misconception lists on the page.
    document.querySelectorAll('ul.rp-misconception-list').forEach(enhanceList);

})();
