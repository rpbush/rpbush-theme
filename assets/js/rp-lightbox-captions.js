/**
 * rp-lightbox-captions.js — v1.5.42
 *
 * Bridges WP Core lightbox with .rp-visit-gallery figcaptions.
 *
 * WP Core lightbox renders captions inside the original <figure> but does NOT
 * carry them into the overlay (.wp-lightbox-overlay). This shim captures the
 * figcaption at click time and injects it into the overlay while it is active.
 *
 * Strategy:
 *   1. Bail early if no .rp-visit-gallery is on the page (non-day-trip-guide
 *      pages are unaffected).
 *   2. Intercept clicks on .lightbox-trigger buttons inside .rp-visit-gallery
 *      figures to capture the pending caption HTML.
 *   3. MutationObserver on <body> watches for .wp-lightbox-overlay gaining
 *      the "active" class — that is the only reliable open/close signal since
 *      the overlay is driven by WP Interactivity API state (not dialog[open]).
 *   4. On open: insert <div class="rp-lightbox-caption"> inside the overlay.
 *   5. On close: remove it.
 *
 * Scope: only fires when .rp-visit-gallery exists on the page (functions.php
 * enqueues this file conditionally, but this guard is a second belt).
 */
(function () {
  'use strict';

  // Belt-and-suspenders: bail if no visit gallery on this page.
  if (!document.querySelector('.rp-visit-gallery')) {
    return;
  }

  var pendingCaption = null; // captured HTML string from the last trigger click
  var captionEl = null;      // the injected DOM element, if any

  /**
   * Capture caption HTML when a lightbox trigger inside .rp-visit-gallery is
   * clicked. We use capture-phase (third argument true) so we run before WP
   * Core's own click handler on the same element.
   */
  document.addEventListener('click', function (e) {
    // Find the nearest .lightbox-trigger button ancestor/self.
    var trigger = e.target.closest('.rp-visit-gallery .lightbox-trigger');
    if (!trigger) {
      // Also accept clicks on the <img> itself (WP fires showLightbox on img).
      var img = e.target.closest('.rp-visit-gallery .wp-lightbox-container img');
      if (!img) {
        pendingCaption = null;
        return;
      }
      var fig = img.closest('figure.wp-block-image');
      pendingCaption = fig ? getCaptionHtml(fig) : null;
      return;
    }
    var fig = trigger.closest('figure.wp-block-image');
    pendingCaption = fig ? getCaptionHtml(fig) : null;
  }, true);

  /**
   * Extract figcaption HTML from a figure. Returns empty string if none.
   * We read from the original hidden figcaption still in DOM (display:none
   * via CSS, but the HTML and text content are preserved).
   */
  function getCaptionHtml(fig) {
    var cap = fig.querySelector('figcaption, .wp-element-caption');
    if (!cap) { return ''; }
    var text = cap.innerHTML.trim();
    return text;
  }

  /**
   * Inject or remove the caption element inside the overlay.
   */
  function injectCaption(overlay) {
    // Remove any stale caption first.
    removeCaption(overlay);
    if (!pendingCaption) { return; }
    var div = document.createElement('div');
    div.className = 'rp-lightbox-caption';
    div.innerHTML = pendingCaption;
    overlay.appendChild(div);
    captionEl = div;
  }

  function removeCaption(overlay) {
    var existing = overlay.querySelector('.rp-lightbox-caption');
    if (existing) {
      existing.parentNode.removeChild(existing);
    }
    captionEl = null;
  }

  /**
   * MutationObserver: watch for .wp-lightbox-overlay class changes.
   * "active" class is added when overlay opens, removed when it closes.
   * The overlay element itself always exists in the DOM (injected at page load
   * by WP Core lightbox); we just watch its class attribute.
   */
  function attachOverlayObserver() {
    var overlay = document.querySelector('.wp-lightbox-overlay');
    if (!overlay) { return; }

    var wasActive = overlay.classList.contains('active');

    var observer = new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        if (mutation.attributeName !== 'class') { return; }
        var isActive = overlay.classList.contains('active');
        if (isActive && !wasActive) {
          // Overlay just opened.
          injectCaption(overlay);
        } else if (!isActive && wasActive) {
          // Overlay just closed.
          removeCaption(overlay);
          pendingCaption = null;
        }
        wasActive = isActive;
      });
    });

    observer.observe(overlay, { attributes: true });
  }

  /**
   * The .wp-lightbox-overlay element is injected by WP Core into wp_footer,
   * so it may not exist when DOMContentLoaded fires (it is added after our
   * script's DOMContentLoaded if scripts load in footer order). We watch
   * <body> for it to be added, then re-attach a focused observer on the
   * overlay itself.
   */
  function init() {
    // Try direct attach first (overlay already in DOM).
    if (document.querySelector('.wp-lightbox-overlay')) {
      attachOverlayObserver();
      return;
    }

    // Fallback: watch body children for the overlay being added.
    var bodyObserver = new MutationObserver(function (mutations) {
      for (var i = 0; i < mutations.length; i++) {
        var added = mutations[i].addedNodes;
        for (var j = 0; j < added.length; j++) {
          var node = added[j];
          if (node.nodeType === 1 && (
            node.classList.contains('wp-lightbox-overlay') ||
            node.querySelector && node.querySelector('.wp-lightbox-overlay')
          )) {
            bodyObserver.disconnect();
            attachOverlayObserver();
            return;
          }
        }
      }
    });
    bodyObserver.observe(document.body, { childList: true, subtree: true });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
