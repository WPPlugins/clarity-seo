<?php
/**
 * Clarity SEO Dual-Score Engine
 *
 * Computes TWO complementary 0-100 scores per post/page:
 *   1. SEO Score        — classic on-page SEO signals (meta, keywords, links, images).
 *   2. AI Search Score  — readiness for ChatGPT/Claude/Gemini/Perplexity citation
 *                         (schema, structure, citations, plain language, AI-friendly headings).
 *
 * Each score returns a numeric value and a detailed checklist of pass/fail items
 * so users see exactly WHAT to fix to raise the score.
 *
 * @package Clarity_SEO
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Safe UTF-8 helpers that gracefully fall back when mbstring is absent.
 */
function clarity_seo_strlen( $str ) {
    $str = (string) $str;
    return function_exists( 'mb_strlen' ) ? mb_strlen( $str ) : strlen( $str );
}
function clarity_seo_stripos( $haystack, $needle ) {
    $haystack = (string) $haystack;
    $needle   = (string) $needle;
    if ( '' === $needle ) {
        return false;
    }
    return function_exists( 'mb_stripos' ) ? mb_stripos( $haystack, $needle ) : stripos( $haystack, $needle );
}
function clarity_seo_substr( $str, $start, $len ) {
    $str = (string) $str;
    return function_exists( 'mb_substr' ) ? mb_substr( $str, $start, $len ) : substr( $str, $start, $len );
}

/**
 * KSES allowlist for inline SVG score donuts (wp_kses_post strips <svg>/<circle>/<text>).
 */
function clarity_seo_svg_kses() {
    return array(
        'div'    => array( 'style' => true, 'class' => true ),
        'svg'    => array( 'width' => true, 'height' => true, 'viewbox' => true, 'style' => true, 'aria-hidden' => true ),
        'circle' => array( 'cx' => true, 'cy' => true, 'r' => true, 'stroke' => true, 'stroke-width' => true, 'fill' => true, 'stroke-dasharray' => true, 'stroke-dashoffset' => true, 'stroke-linecap' => true, 'style' => true ),
        'text'   => array( 'x' => true, 'y' => true, 'text-anchor' => true, 'font-size' => true, 'font-weight' => true, 'fill' => true, 'style' => true ),
    );
}

/**
 * Calculate classic on-page SEO score for a post.
 * Returns array with 'score' (0-100) and 'checks' (array of {label, passed, weight}).
 */
function clarity_seo_calc_seo_score( $post_id ) {
    $post  = get_post( $post_id );
    if ( ! $post ) { return array( 'score' => 0, 'checks' => array() ); }

    $title          = (string) get_post_meta( $post_id, '_clarity_seo_meta_title', true );
    $desc           = (string) get_post_meta( $post_id, '_clarity_seo_meta_description', true );
    $focus_keywords = (string) get_post_meta( $post_id, '_clarity_seo_focus_keywords', true );
    $content        = (string) $post->post_content;
    $plain          = wp_strip_all_tags( $content );
    $word_count     = str_word_count( $plain );

    // Use first focus keyword for keyword-density / placement checks.
    $first_kw = '';
    if ( $focus_keywords ) {
        $parts = array_map( 'trim', explode( ',', $focus_keywords ) );
        $first_kw = strtolower( reset( $parts ) );
    }

    $checks = array();

    $checks[] = array(
        'label'  => __( 'Meta title set (30-60 chars)', 'clarity-seo' ),
        'passed' => ( $title !== '' && clarity_seo_strlen( $title ) >= 30 && clarity_seo_strlen( $title ) <= 60 ),
        'weight' => 15,
        'fix'    => __( 'Write a meta title between 30 and 60 characters.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Meta description set (120-160 chars)', 'clarity-seo' ),
        'passed' => ( $desc !== '' && clarity_seo_strlen( $desc ) >= 120 && clarity_seo_strlen( $desc ) <= 160 ),
        'weight' => 15,
        'fix'    => __( 'Write a meta description between 120 and 160 characters.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Focus keyword set', 'clarity-seo' ),
        'passed' => $first_kw !== '',
        'weight' => 10,
        'fix'    => __( 'Add at least one focus keyword.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Focus keyword in meta title', 'clarity-seo' ),
        'passed' => $first_kw && clarity_seo_stripos( $title, $first_kw ) !== false,
        'weight' => 10,
        'fix'    => __( 'Include your focus keyword in the meta title.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Focus keyword in first 100 words', 'clarity-seo' ),
        'passed' => $first_kw && clarity_seo_stripos( clarity_seo_substr( $plain, 0, 700 ), $first_kw ) !== false,
        'weight' => 10,
        'fix'    => __( 'Use your focus keyword early in the post body.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'At least 300 words of content', 'clarity-seo' ),
        'passed' => $word_count >= 300,
        'weight' => 10,
        'fix'    => __( 'Expand the post to at least 300 words.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'At least one internal link', 'clarity-seo' ),
        'passed' => preg_match( '#<a\s[^>]*href=["\']' . preg_quote( home_url(), '#' ) . '#i', $content ),
        'weight' => 10,
        'fix'    => __( 'Add at least one link to another page on your site.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'At least one image with alt text', 'clarity-seo' ),
        'passed' => preg_match( '#<img[^>]*\salt=["\'][^"\']+["\']#i', $content ),
        'weight' => 10,
        'fix'    => __( 'Add an image with descriptive alt text.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Open Graph image set', 'clarity-seo' ),
        'passed' => (bool) ( get_post_meta( $post_id, '_clarity_seo_og_image', true ) || has_post_thumbnail( $post_id ) ),
        'weight' => 10,
        'fix'    => __( 'Set a featured image or OG image.', 'clarity-seo' ),
    );

    $score = 0;
    foreach ( $checks as $c ) {
        if ( $c['passed'] ) { $score += $c['weight']; }
    }

    return array( 'score' => min( 100, $score ), 'checks' => $checks );
}


/**
 * Calculate AI Search Score (0-100) for a post — readiness for ChatGPT/Claude/Gemini
 * citation. This is Clarity's unique differentiator vs Yoast/Rank Math which only
 * grade for Google blue links.
 */
function clarity_seo_calc_ai_score( $post_id ) {
    $post = get_post( $post_id );
    if ( ! $post ) { return array( 'score' => 0, 'checks' => array() ); }

    $content       = (string) $post->post_content;
    $plain         = wp_strip_all_tags( $content );
    $word_count    = str_word_count( $plain );
    $h2_count      = preg_match_all( '#<h2[^>]*>#i', $content );
    $h3_count      = preg_match_all( '#<h3[^>]*>#i', $content );
    $question_h    = preg_match_all( '#<h[23][^>]*>[^<]*\?#i', $content );
    $site_host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );
    $ext_link_cnt  = preg_match_all( '#<a\s[^>]*href=["\']https?://(?!' . preg_quote( $site_host, '#' ) . ')[^"\']+#i', $content );
    $list_count    = preg_match_all( '#<(ul|ol)[^>]*>#i', $content );
    $excerpt       = get_post_meta( $post_id, '_clarity_seo_meta_description', true );

    $checks = array();

    $checks[] = array(
        'label'  => __( 'Schema.org markup enabled for this post', 'clarity-seo' ),
        'passed' => 'disabled' !== get_post_meta( $post_id, '_clarity_seo_schema_disabled', true ),
        'weight' => 15,
        'fix'    => __( 'Enable Schema.org markup in the Clarity SEO metabox.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Plain-English summary (meta description)', 'clarity-seo' ),
        'passed' => $excerpt && clarity_seo_strlen( $excerpt ) >= 100,
        'weight' => 15,
        'fix'    => __( 'Write a meta description ≥ 100 chars — this is what LLMs quote.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Question-style heading (FAQ-extractable by LLMs)', 'clarity-seo' ),
        'passed' => $question_h >= 1,
        'weight' => 10,
        'fix'    => __( 'Add at least one H2 or H3 that asks a question. Example: "How does X work?"', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Structured content (3+ H2 sections)', 'clarity-seo' ),
        'passed' => $h2_count >= 3,
        'weight' => 10,
        'fix'    => __( 'Add at least 3 H2 headings — LLMs use structure to navigate content.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Lists or steps (LLM-friendly format)', 'clarity-seo' ),
        'passed' => $list_count >= 1,
        'weight' => 10,
        'fix'    => __( 'Use at least one bulleted or numbered list — LLMs extract these as answers.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'External source / citation (builds trust)', 'clarity-seo' ),
        'passed' => $ext_link_cnt >= 1,
        'weight' => 10,
        'fix'    => __( 'Link to at least one external authoritative source — LLMs weight citation graph.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Length 800-2,500 words (LLM extraction sweet spot)', 'clarity-seo' ),
        'passed' => $word_count >= 800 && $word_count <= 2500,
        'weight' => 10,
        'fix'    => __( 'LLMs prefer 800-2,500 word posts. Current: ', 'clarity-seo' ) . $word_count,
    );

    $checks[] = array(
        'label'  => __( 'Author byline (E-E-A-T signal)', 'clarity-seo' ),
        'passed' => $post->post_author > 0,
        'weight' => 10,
        'fix'    => __( 'Assign an author with a filled bio.', 'clarity-seo' ),
    );

    $checks[] = array(
        'label'  => __( 'Updated within last 12 months (recency signal)', 'clarity-seo' ),
        'passed' => ( time() - get_post_modified_time( 'U', false, $post_id ) ) < ( 365 * DAY_IN_SECONDS ),
        'weight' => 10,
        'fix'    => __( 'Refresh / re-publish the post. LLMs prefer recent sources.', 'clarity-seo' ),
    );

    $score = 0;
    foreach ( $checks as $c ) {
        if ( $c['passed'] ) { $score += $c['weight']; }
    }

    return array( 'score' => min( 100, $score ), 'checks' => $checks );
}

/**
 * Render the dual-score block for the Gutenberg/Classic editor metabox.
 * Shows both scores as donut progress + checklist of items to fix.
 */
function clarity_seo_render_dual_score( $post_id ) {
    $seo = clarity_seo_calc_seo_score( $post_id );
    $ai  = clarity_seo_calc_ai_score( $post_id );

    $render_donut = function( $score, $label, $color ) {
        $r = 28; $circ = 2 * M_PI * $r;
        $offset = $circ * ( 1 - ( $score / 100 ) );
        ob_start(); ?>
        <div style="display:inline-block;text-align:center;width:96px;vertical-align:top;">
            <svg width="72" height="72" viewBox="0 0 72 72" style="transform:rotate(-90deg);">
                <circle cx="36" cy="36" r="28" stroke="#E5E7EB" stroke-width="6" fill="none"/>
                <circle cx="36" cy="36" r="28" stroke="<?php echo esc_attr( $color ); ?>" stroke-width="6" fill="none"
                        stroke-dasharray="<?php echo esc_attr( $circ ); ?>"
                        stroke-dashoffset="<?php echo esc_attr( $offset ); ?>"
                        stroke-linecap="round" style="transition:stroke-dashoffset 0.5s;"/>
                <text x="36" y="40" text-anchor="middle" font-size="20" font-weight="800" fill="#0F2030" style="transform:rotate(90deg);transform-origin:36px 36px;"><?php echo (int) $score; ?></text>
            </svg>
            <div style="font-size:11px;font-weight:600;color:#475569;margin-top:2px;letter-spacing:0.5px;text-transform:uppercase;"><?php echo esc_html( $label ); ?></div>
        </div>
        <?php
        return ob_get_clean();
    };

    $color_for = function( $score ) {
        if ( $score >= 80 ) { return '#10B981'; }
        if ( $score >= 50 ) { return '#F59E0B'; }
        return '#EF4444';
    };

    ?>
    <div class="clarity-seo-score-block" style="background:linear-gradient(135deg,#EEF2FF,#FFFFFF);border:1px solid #C7D2FE;border-radius:10px;padding:14px 16px;margin:14px 0;">
        <div style="display:flex;gap:24px;align-items:center;flex-wrap:wrap;">
            <?php echo wp_kses( $render_donut( $seo['score'], __( 'SEO Score', 'clarity-seo' ), $color_for( $seo['score'] ) ), clarity_seo_svg_kses() ); ?>
            <?php echo wp_kses( $render_donut( $ai['score'], __( 'AI Search Score', 'clarity-seo' ), $color_for( $ai['score'] ) ), clarity_seo_svg_kses() ); ?>
            <div style="flex:1;min-width:180px;">
                <p style="margin:0 0 6px;font-weight:700;color:#0F2030;font-size:13px;"><?php esc_html_e( 'Click an unchecked item below to see what to fix.', 'clarity-seo' ); ?></p>
                <p style="margin:0;font-size:11px;color:#6B7280;"><?php esc_html_e( 'SEO = Google blue links · AI Search = ChatGPT/Claude/Gemini citation readiness', 'clarity-seo' ); ?></p>
            </div>
        </div>

        <details style="margin-top:14px;border-top:1px solid #E0E7FF;padding-top:10px;">
            <summary style="cursor:pointer;font-weight:600;color:#6366F1;font-size:13px;"><?php
                $passed_seo = count( array_filter( $seo['checks'], function( $c ){ return $c['passed']; } ) );
                $passed_ai  = count( array_filter( $ai['checks'], function( $c ){ return $c['passed']; } ) );
                printf(
                    /* translators: 1: passed SEO, 2: total SEO, 3: passed AI, 4: total AI */
                    esc_html__( 'Checklist (SEO: %1$d/%2$d · AI Search: %3$d/%4$d)', 'clarity-seo' ),
                    $passed_seo, count( $seo['checks'] ),
                    $passed_ai,  count( $ai['checks'] )
                );
            ?></summary>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:12px;font-size:12px;">
                <div>
                    <div style="font-weight:700;color:#0F2030;margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px;font-size:10px;"><?php esc_html_e( 'SEO Checks', 'clarity-seo' ); ?></div>
                    <?php foreach ( $seo['checks'] as $c ) : ?>
                        <div style="margin:4px 0;color:<?php echo $c['passed'] ? '#10B981' : '#6B7280'; ?>;" title="<?php echo esc_attr( $c['fix'] ); ?>">
                            <?php echo $c['passed'] ? '✓' : '○'; ?> <?php echo esc_html( $c['label'] ); ?>
                            <?php if ( ! $c['passed'] ) : ?>
                                <div style="font-size:11px;color:#9CA3AF;margin-left:18px;line-height:1.4;"><?php echo esc_html( $c['fix'] ); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div>
                    <div style="font-weight:700;color:#0F2030;margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px;font-size:10px;"><?php esc_html_e( 'AI Search Checks', 'clarity-seo' ); ?></div>
                    <?php foreach ( $ai['checks'] as $c ) : ?>
                        <div style="margin:4px 0;color:<?php echo $c['passed'] ? '#10B981' : '#6B7280'; ?>;" title="<?php echo esc_attr( $c['fix'] ); ?>">
                            <?php echo $c['passed'] ? '✓' : '○'; ?> <?php echo esc_html( $c['label'] ); ?>
                            <?php if ( ! $c['passed'] ) : ?>
                                <div style="font-size:11px;color:#9CA3AF;margin-left:18px;line-height:1.4;"><?php echo esc_html( $c['fix'] ); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </details>
    </div>
    <?php
}
