<?php
/**
 * EduBlock PRO Child — rpbush.com functions
 *
 * Implements the Warm German Dark direction (see DESIGN.md at the project
 * root). Keep this file lean: theme tokens live in theme.json, layout lives
 * in parts/*.html, presentation lives in style.css. Only PHP-required logic
 * goes here.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Per-feature theme includes. Keep this list short and intentional — each
 * include is scoped to a register or a single integration. Includes guard
 * their own hooks; loading order does not matter unless documented.
 */
require_once __DIR__ . '/inc/schema-tourist-attraction.php';

/**
 * Enqueue parent + child stylesheets, plus Inter Variable + JetBrains Mono
 * from Google Fonts. Bumping CHILD_VERSION busts browser caches.
 */
add_action( 'wp_enqueue_scripts', function () {
    $child_version = '1.5.68';

    wp_enqueue_style(
        'edublock-pro-parent',
        get_template_directory_uri() . '/style.css',
        array(),
        wp_get_theme( get_template() )->get( 'Version' )
    );
    wp_enqueue_style(
        'edublock-pro-child',
        get_stylesheet_uri(),
        array( 'edublock-pro-parent' ),
        $child_version
    );

    wp_enqueue_style(
        'rp-fonts',
        'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap',
        array(),
        null
    );
}, 20 );

/**
 * Misconceptions accordion — loaded only on single posts.
 *
 * The JS rewrites .rp-misconception-list items into <details>/<summary>
 * accordions so readers can scan myth statements collapsed and expand the
 * correction on demand. Loaded in the footer (in_footer: true) so DOM is
 * ready when the script runs, without needing a DOMContentLoaded listener
 * overhead.
 */
add_action( 'wp_enqueue_scripts', function () use ( &$child_version ) {
    if ( ! is_single() ) {
        return;
    }
    wp_enqueue_script(
        'rp-misconceptions',
        get_stylesheet_directory_uri() . '/assets/js/rp-misconceptions.js',
        array(),
        $child_version,
        true // in_footer
    );
}, 20 );

/**
 * Justified-row gallery layout — loaded only on single posts.
 *
 * Replaces the v1.5.40 CSS-columns masonry approach for .rp-visit-gallery.
 * Greedy row-packing algorithm: every row gets a uniform ~260px height,
 * image widths vary by natural aspect ratio. Handles mixed portrait/landscape
 * without portrait images dominating columns.
 *
 * Strategy: defer (layout-only, not render-blocking). Runs after images load
 * and re-runs on window resize (debounced 150ms). Mobile (< 600px) handled
 * by CSS alone — no JS layout applied.
 */
add_action( 'wp_enqueue_scripts', function () use ( &$child_version ) {
    if ( ! is_single() ) {
        return;
    }
    // v1.5.45: rp-justified-gallery.js no longer enqueued — .rp-visit-gallery
    // switched to CSS 2-column grid (style.css ~line 3308). The JS file is
    // kept on disk for possible future re-use on other gallery patterns.
    wp_enqueue_script(
        'rp-lightbox-captions',
        get_stylesheet_directory_uri() . '/assets/js/rp-lightbox-captions.js',
        array(),
        $child_version,
        array( 'strategy' => 'defer', 'in_footer' => true )
    );
}, 20 );

/**
 * Preconnect to fonts.googleapis.com / fonts.gstatic.com so the font CSS
 * downloads in parallel with the page HTML rather than chained after it.
 *
 * The previous SVG favicon link was retired in v1.5.3 — the new logo is
 * a painterly raster composite (painted disk + dry-brush ridge), so an
 * SVG wrapper would just embed the same raster with no DPR benefit.
 * site_icon (PNG) handles favicons at every size.
 */
add_action( 'wp_head', function () {
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}, 1 );

/**
 * Footer scripts:
 *   1. Dynamic copyright year — updates #rp-year span on load.
 *   2. Sticky-header scroll-shadow — toggles .is-scrolled on .site-header
 *      after the page scrolls past 8px. Pure JS, no jQuery, ~200B minified.
 */
add_action( 'wp_footer', function () {
    ?>
    <script>
        (function () {
            var yr = document.getElementById('rp-year');
            if (yr) { yr.textContent = new Date().getFullYear(); }

            var hdr = document.querySelector('.site-header');
            if (hdr) {
                var update = function () {
                    if (window.scrollY > 8) {
                        hdr.classList.add('is-scrolled');
                    } else {
                        hdr.classList.remove('is-scrolled');
                    }
                };
                update();
                window.addEventListener('scroll', update, { passive: true });
            }
        })();
    </script>
    <?php
}, 99 );

/**
 * Seasonal-edition dynamic block (edublock-pro-child/edition).
 *
 * Loads the active edition's editorial body from parts/editions/<slug>.html
 * based on the rp_active_edition wp_option value (default:
 * spring-2026-heimat-kmc). Use in templates/home.html as:
 *
 *   <!-- wp:edublock-pro-child/edition /-->
 *
 * Each edition lives as a complete, source-controlled file in
 * parts/editions/<slug>.html; old editions are preserved for git history and
 * possible future archive surfacing at /editions/<slug>/.
 *
 * Swap editions via:
 *   docker exec -u www-data rp-fpm wp --path=/var/www/html option update \
 *     rp_active_edition <new-slug>
 *
 * See memory: project_rpbush_homepage_ia_seasonal_long_scroll
 */
add_action( 'init', function () {
    register_block_type( 'edublock-pro-child/edition', array(
        'render_callback' => function () {
            $slug = (string) get_option( 'rp_active_edition', 'spring-2026-heimat-kmc' );
            $slug = preg_replace( '/[^a-z0-9-]/', '', strtolower( $slug ) );
            if ( '' === $slug ) {
                return '';
            }
            $file = get_stylesheet_directory() . '/parts/editions/' . $slug . '.html';
            if ( ! file_exists( $file ) ) {
                return '<!-- edublock-pro-child/edition: missing file for slug ' . esc_html( $slug ) . ' -->';
            }
            return do_blocks( (string) file_get_contents( $file ) );
        },
    ) );
} );

/**
 * Auto Table of Contents — generated from the rendered post H2/H3 headings.
 *
 * Only runs on singular posts (not pages, archives, feeds). Only injects when
 * the post has ≥ 3 H2 elements. The filter runs at priority 20, after most
 * content filters, so it sees the fully-rendered block HTML.
 *
 * What it does:
 *   1. Strip any empty wp:rank-math/toc-block (headings:[]) — those render as
 *      a bare "Table of Contents" H2 with no list body; our auto-ToC replaces
 *      them. If a Rank Math ToC block has real headings we leave it alone.
 *   2. Parse every H2 and H3 in the content. Build a slug-based ID from the
 *      plain-text content of each heading (same algorithm as Rank Math, so
 *      existing Rank Math anchor links stay compatible).
 *   3. Inject id="..." attributes onto the headings in-place so anchor links
 *      actually work.
 *   4. Prepend a <details> disclosure ToC before the first non-cover-block
 *      paragraph. Collapsed by default; JS in the footer keeps state in
 *      sessionStorage so repeat visitors don't see it collapse again.
 *
 * Collision handling: if two headings slugify to the same value, a numeric
 * suffix (-2, -3, …) is appended — same as WordPress's built-in behavior.
 *
 * @param string $content The post content HTML.
 * @return string Modified content with injected heading IDs and ToC.
 */
add_filter( 'the_content', function ( $content ) {
    // Only single posts, only in the main loop (not widgets / excerpts).
    if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    // --- Step 1: Strip empty Rank Math ToC blocks ----------------------------
    // The block renders as a div.wp-block-rank-math-toc-block containing only
    // H2 elements (no <ol>/<ul> — the headings array was never populated
    // because wp-cli bypassed the editor save hook). We strip it entirely so
    // our auto-ToC doesn't produce a duplicate. If a Rank Math ToC block has
    // an actual <ol> or <ul> (headings array populated), we leave it alone.
    $content = preg_replace(
        '/<div[^>]*class="[^"]*wp-block-rank-math-toc-block[^"]*"[^>]*>(?:(?!<[ou]l).)*?<\/div>/is',
        '',
        $content
    );

    // --- Step 2: Parse H2/H3 headings ----------------------------------------
    $heading_pattern = '/<(h[23])(\s[^>]*)?>(.+?)<\/h[23]>/is';
    if ( ! preg_match_all( $heading_pattern, $content, $matches, PREG_SET_ORDER ) ) {
        return $content;
    }

    // Filter to just H2 for the threshold check.
    $h2_count = 0;
    foreach ( $matches as $m ) {
        if ( strtolower( $m[1] ) === 'h2' ) {
            $h2_count++;
        }
    }
    if ( $h2_count < 3 ) {
        return $content;
    }

    // --- Step 3: Build slug IDs + inject them into headings ------------------
    $seen_slugs = array();
    $toc_items  = array(); // [level, id, text]

    foreach ( $matches as &$m ) {
        $level     = strtolower( $m[1] );
        $inner_html = $m[3];
        $plain_text = wp_strip_all_tags( $inner_html );
        $plain_text = html_entity_decode( $plain_text, ENT_QUOTES, 'UTF-8' );

        // Slugify: lowercase, replace whitespace with hyphen, remove non-alphanum
        // except hyphens, collapse multiple hyphens, trim.
        $slug = strtolower( $plain_text );
        $slug = preg_replace( '/[\s\x{00A0}]+/u', '-', $slug );
        $slug = preg_replace( '/[^\w\-]/u', '', $slug );
        $slug = preg_replace( '/-{2,}/', '-', $slug );
        $slug = trim( $slug, '-' );
        if ( empty( $slug ) ) {
            $slug = $level;
        }

        // Collision dedup
        $base  = $slug;
        $count = 1;
        while ( isset( $seen_slugs[ $slug ] ) ) {
            $count++;
            $slug = $base . '-' . $count;
        }
        $seen_slugs[ $slug ] = true;

        $m['_id']    = $slug;
        $m['_level'] = $level;
        $m['_text']  = $plain_text;
        $toc_items[] = array( $level, $slug, $plain_text );
    }
    unset( $m );

    // Inject id attributes onto headings in content (replace each match once).
    // We walk in reverse order of position so str_replace offsets stay valid.
    // Simpler: replace full matched strings with id-bearing versions.
    foreach ( $matches as $m ) {
        $old_tag = $m[0];
        $level   = $m[1];
        $attrs   = $m[2]; // may be empty or contain existing attributes
        $inner   = $m[3];
        $id      = $m['_id'];

        // Don't double-inject if an id is already set.
        if ( strpos( $attrs, 'id=' ) !== false || strpos( $old_tag, ' id=' ) !== false ) {
            continue;
        }

        $new_tag = '<' . $level . ' id="' . esc_attr( $id ) . '"' . $attrs . '>' . $inner . '</' . $level . '>';

        // Replace only first occurrence to avoid clobbering identical headings
        // (which would have different IDs already deduplicated above).
        $pos = strpos( $content, $old_tag );
        if ( $pos !== false ) {
            $content = substr_replace( $content, $new_tag, $pos, strlen( $old_tag ) );
        }
    }

    // --- Step 4: Build the ToC HTML ------------------------------------------
    $toc_inner = '';
    $prev_level = 'h2';
    $open_ul    = false;

    foreach ( $toc_items as $item ) {
        list( $level, $id, $text ) = $item;

        if ( $level === 'h2' ) {
            // Close any open sub-list before writing top-level item
            if ( $open_ul ) {
                $toc_inner .= '</ul>';
                $open_ul = false;
            }
            $toc_inner .= '<li class="rp-toc-item rp-toc-h2"><a href="#' . esc_attr( $id ) . '">' . esc_html( $text ) . '</a>';
            // Peek if next is h3: handled by opening ul below. Close li now.
            $toc_inner .= '</li>';
        } else {
            // H3: nest inside the previous H2 li
            // Remove the last </li> and start a nested <ul> instead
            if ( ! $open_ul ) {
                // Walk back and replace the last </li> with a nested list opener
                $last_li_pos = strrpos( $toc_inner, '</li>' );
                if ( $last_li_pos !== false ) {
                    $toc_inner = substr( $toc_inner, 0, $last_li_pos ) . '<ul class="rp-toc-sublist">';
                    $open_ul   = true;
                }
            }
            $toc_inner .= '<li class="rp-toc-item rp-toc-h3"><a href="#' . esc_attr( $id ) . '">' . esc_html( $text ) . '</a></li>';
        }
        $prev_level = $level;
    }
    if ( $open_ul ) {
        $toc_inner .= '</ul></li>';
    }

    $toc_html = '<details class="rp-toc" id="rp-toc">'
        . '<summary class="rp-toc-toggle">'
        . '<span class="rp-toc-label">Contents</span>'
        . '<span class="rp-toc-count">' . count( $toc_items ) . ' sections</span>'
        . '</summary>'
        . '<nav class="rp-toc-nav" aria-label="Table of contents">'
        . '<ol class="rp-toc-list">' . $toc_inner . '</ol>'
        . '</nav>'
        . '</details>';

    // --- Step 5: Inject ToC after first non-cover paragraph ------------------
    // The cover block (wp:cover) comes first. We want the ToC after the first
    // actual paragraph that follows, so it doesn't interrupt the cover lede.
    // Strategy: find the closing </p> tag after any wp:cover block ends, i.e.,
    // the first </p> that comes after the close of the cover block markup.
    // Fallback: prepend before the first H2.

    // Find position: after second </p> tag (cover intro + first body paragraph)
    $para_count  = 0;
    $target_pos  = false;
    $offset      = 0;
    $max_scan    = min( strlen( $content ), 4000 ); // only scan the top of the post

    while ( $offset < $max_scan ) {
        $pos = strpos( $content, '</p>', $offset );
        if ( $pos === false ) {
            break;
        }
        $para_count++;
        $offset = $pos + 4;
        if ( $para_count >= 2 ) {
            $target_pos = $offset;
            break;
        }
    }

    if ( $target_pos !== false ) {
        $content = substr( $content, 0, $target_pos ) . "\n" . $toc_html . "\n" . substr( $content, $target_pos );
    } else {
        // Fallback: prepend before the first H2
        $first_h2 = strpos( $content, '<h2' );
        if ( $first_h2 !== false ) {
            $content = substr( $content, 0, $first_h2 ) . $toc_html . "\n" . substr( $content, $first_h2 );
        } else {
            // Last resort: prepend to content
            $content = $toc_html . "\n" . $content;
        }
    }

    return $content;
}, 20 );

/**
 * ToC sessionStorage — remembers open/closed state across page loads.
 * Runs in footer at low priority so it doesn't interfere with other scripts.
 * ~200B of inline JS — not worth a separate file.
 */
add_action( 'wp_footer', function () {
    if ( ! is_singular( 'post' ) ) {
        return;
    }
    ?>
    <script>
    (function () {
        var toc = document.getElementById('rp-toc');
        if (!toc) { return; }
        var KEY = 'rp_toc_open';
        // Restore prior state
        if (sessionStorage.getItem(KEY) === '1') {
            toc.setAttribute('open', '');
        }
        toc.addEventListener('toggle', function () {
            sessionStorage.setItem(KEY, toc.open ? '1' : '0');
        });
    })();
    </script>
    <?php
}, 98 );

/**
 * Fallback featured image: when a post has no _thumbnail_id set, the
 * generic Pfalz landscape placeholder (attachment 23) renders instead.
 * Filter applies to the_post_thumbnail and post_thumbnail_html only —
 * does NOT actually set _thumbnail_id meta (so the user editing the post
 * still sees no featured image in the editor).
 */
add_filter( 'post_thumbnail_html', function ( $html, $post_id, $thumbnail_id ) {
    if ( ! empty( $html ) ) {
        return $html;
    }
    $fallback_id = 23;
    if ( ! get_post( $fallback_id ) ) {
        return $html;
    }
    return wp_get_attachment_image( $fallback_id, 'large', false, array(
        'class' => 'rp-fallback-thumb',
        'alt'   => 'Atmospheric Pfalz/Eifel landscape — fallback featured image',
    ) );
}, 10, 3 );

/**
 * Category-hero plumbing.
 *
 * On category archive pages the parent theme's archive.html renders
 * <wp:query-title /> followed by <wp:term-description />. We prepend the
 * hero image to the term description so it appears immediately under the
 * title with no template override needed (cleanest forward-compatibility
 * with parent theme updates).
 *
 * Wiring:
 *   - rpbush-image-curator sets `rpbush_category_hero` term meta to an
 *     attachment ID via `wp term meta update category <slug>
 *     rpbush_category_hero <id> --by=slug`.
 *   - This filter resolves the ID → <img> markup at render time and
 *     prepends it to the description.
 *   - CSS for .rp-category-hero lives in style.css.
 */
/**
 * Related-posts filter — scope the FSE Query block with queryId 99 in
 * single.html's related band to same-category posts, excluding the
 * current post.
 *
 * The block markup itself can't express "same category as current post"
 * (FSE Query taxQuery only takes hardcoded term IDs). This filter runs
 * just before the inner loop fires and rewrites the query vars at
 * runtime. Hooked at WP 6.1+ filter `query_loop_block_query_vars`.
 *
 * Behavior:
 *   - Outside single posts: leave query as-is (the block becomes a
 *     site-wide random-3 grid, which is what the template implies).
 *   - On a single post with at least one category: constrain to
 *     category__in + post__not_in (current post).
 *   - On a single post with no categories (Uncategorized only): leave
 *     query as-is so the band still has content.
 */
add_filter( 'query_loop_block_query_vars', function ( $query, $block ) {
    if ( ! is_singular( 'post' ) ) {
        return $query;
    }
    if ( ! isset( $block->context['queryId'] ) || (int) $block->context['queryId'] !== 99 ) {
        return $query;
    }
    $post_id = get_queried_object_id();

    // Always exclude the current post — readers shouldn't see "More from the
    // journal" then click back into the post they just read.
    $query['post__not_in'] = array( $post_id );

    $cats = wp_get_post_categories( $post_id, array( 'fields' => 'ids' ) );
    // Drop Uncategorized (term_id 1) so we don't pull every uncategorized post.
    $cats = array_values( array_filter( $cats, function ( $cid ) { return (int) $cid !== 1; } ) );
    if ( empty( $cats ) ) {
        return $query;
    }

    // Probe whether at least one same-category post exists (excluding current).
    // While the corpus is small (most categories have 1-2 posts at launch),
    // many single-post pages would otherwise render the no-results state.
    // Fall back to site-wide random when same-category yields zero.
    $same_cat = get_posts( array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'category__in'   => $cats,
        'post__not_in'   => array( $post_id ),
        'fields'         => 'ids',
        'numberposts'    => 1,
        'no_found_rows'  => true,
        'suppress_filters' => true,
    ) );
    if ( ! empty( $same_cat ) ) {
        $query['category__in'] = $cats;
    }
    return $query;
}, 10, 2 );

add_filter( 'term_description', function ( $description, $term_id = null, $taxonomy = null ) {
    if ( ! is_category() ) {
        return $description;
    }
    $term = get_queried_object();
    if ( ! $term instanceof WP_Term ) {
        return $description;
    }
    $hero_id = (int) get_term_meta( $term->term_id, 'rpbush_category_hero', true );
    if ( ! $hero_id || ! wp_attachment_is_image( $hero_id ) ) {
        return $description;
    }
    $img = wp_get_attachment_image( $hero_id, 'large', false, array(
        'class'   => 'rp-category-hero__img',
        'loading' => 'eager',
    ) );
    if ( ! $img ) {
        return $description;
    }
    $hero = '<figure class="rp-category-hero">' . $img . '</figure>';
    return $hero . $description;
}, 10, 3 );
