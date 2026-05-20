<?php
/**
 * SEO Metabox for Gutenberg editor
 *
 * @package Clarity_SEO
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register metabox for all public post types
 */
function clarity_seo_add_metabox() {
    $post_types = array( 'page', 'post' );

    if ( post_type_exists( 'product' ) ) {
        $post_types[] = 'product';
    }

    /**
     * Filter the post types that get the Clarity SEO metabox.
     *
     * @param array $post_types Array of post type slugs.
     */
    $post_types = apply_filters( 'clarity_seo_metabox_post_types', $post_types );

    add_meta_box(
        'clarity_seo_metabox',
        __( 'Clarity SEO Settings', 'clarity-seo' ),
        'clarity_seo_metabox_callback',
        $post_types,
        'side',
        'high'
    );
}
add_action( 'add_meta_boxes', 'clarity_seo_add_metabox' );

/**
 * When the editor is opened with #clarity-seo-metabox (or ?clarity_focus=1),
 * scroll to + briefly pulse the Clarity SEO panel so users see exactly which
 * box to fill in. Closes the audit → fix loop visually.
 */
function clarity_seo_metabox_autoopen_script() {
    $screen = get_current_screen();
    if ( ! $screen || ! in_array( $screen->base, array( 'post' ), true ) ) return;
    ?>
    <style>
        @keyframes clarity-pulse {
            0%   { box-shadow: 0 0 0 0 rgba(99,102,241,0.55); }
            70%  { box-shadow: 0 0 0 12px rgba(99,102,241,0); }
            100% { box-shadow: 0 0 0 0 rgba(99,102,241,0); }
        }
        #clarity_seo_metabox.clarity-pulse { animation: clarity-pulse 1.4s ease-out 3; border: 1px solid #6366F1 !important; border-radius: 8px !important; }
    </style>
    <script>
    (function(){
        function focusClarityBox(){
            var box = document.getElementById('clarity_seo_metabox');
            if (!box) return;
            box.scrollIntoView({behavior:'smooth', block:'center'});
            box.classList.add('clarity-pulse');
            setTimeout(function(){ box.classList.remove('clarity-pulse'); }, 4500);
        }
        var hash = (location.hash || '').toLowerCase();
        var q = new URLSearchParams(location.search);
        var wants = hash === '#clarity-seo-metabox' || q.get('clarity_focus') === '1';
        if (!wants) return;
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', focusClarityBox);
        } else {
            setTimeout(focusClarityBox, 250);
        }
    })();
    </script>
    <?php
}
add_action( 'admin_head-post.php',     'clarity_seo_metabox_autoopen_script' );
add_action( 'admin_head-post-new.php', 'clarity_seo_metabox_autoopen_script' );

/**
 * Metabox callback
 *
 * @param WP_Post $post Current post object.
 */
function clarity_seo_metabox_callback( $post ) {
    wp_nonce_field( 'clarity_seo_save_meta', 'clarity_seo_nonce' );

    // v2.9.0 — Render dual SEO + AI Search score block at top of metabox.
    if ( function_exists( 'clarity_seo_render_dual_score' ) ) {
        clarity_seo_render_dual_score( $post->ID );
    }

    $meta_title       = get_post_meta( $post->ID, '_clarity_seo_meta_title', true );
    $meta_description = get_post_meta( $post->ID, '_clarity_seo_meta_description', true );
    $meta_keywords    = get_post_meta( $post->ID, '_clarity_seo_meta_keywords', true );
    $og_image         = get_post_meta( $post->ID, '_clarity_seo_og_image', true );
    $schema_service   = get_post_meta( $post->ID, '_clarity_seo_service', true );
    $focus_keywords   = get_post_meta( $post->ID, '_clarity_seo_focus_keywords', true );
    $schema_type      = get_post_meta( $post->ID, '_clarity_seo_type', true ) ?: 'WebPage';
    $disable_schema   = get_post_meta( $post->ID, '_clarity_seo_disable', true );
    $noindex          = get_post_meta( $post->ID, '_clarity_seo_noindex', true );

    // Readability score (Flesch-Kincaid)
    $content   = wp_strip_all_tags( $post->post_content );
    $words     = str_word_count( $content );
    $sentences = preg_match_all( '/[.!?]+/', $content ) ?: 1;
    preg_match_all( '/[aeiouy]+/i', $content, $syllable_matches );
    $syllables = count( $syllable_matches[0] );

    $readability = 0;
    if ( $words > 0 && $syllables > 0 ) {
        $asl         = $words / $sentences;
        $asw         = $syllables / $words;
        $readability = max( 0, 206.835 - ( 1.015 * $asl ) - ( 84.6 * $asw ) );
    }
    $readability_score = round( $readability );
    $readability_tip   = $readability_score < 60
        ? __( 'Improve: Shorten sentences, use common words.', 'clarity-seo' )
        : __( 'Good: Easy to read.', 'clarity-seo' );

    // Focus keywords density
    $keyword_density = 0;
    if ( ! empty( $focus_keywords ) && $words > 0 ) {
        $keyword_density = round( ( substr_count( strtolower( $content ), strtolower( $focus_keywords ) ) / $words ) * 100, 1 );
    }

    if ( $keyword_density > 2.5 ) {
        $density_tip = __( 'High — consider reducing.', 'clarity-seo' );
    } elseif ( $keyword_density < 0.5 ) {
        $density_tip = __( 'Low — add more naturally.', 'clarity-seo' );
    } else {
        $density_tip = __( 'Optimal.', 'clarity-seo' );
    }

    // SEO Score
    $seo_score = 0;
    if ( ! empty( $meta_title ) ) {
        $seo_score += 20;
    }
    if ( ! empty( $meta_description ) ) {
        $seo_score += 20;
    }
    if ( ! empty( $meta_keywords ) ) {
        $seo_score += 20;
    }
    if ( $keyword_density >= 0.5 && $keyword_density <= 2.5 ) {
        $seo_score += 20;
    }
    if ( $readability_score >= 60 ) {
        $seo_score += 20;
    }

    // Internal linking suggestions
    $linking_suggestions = array();
    if ( ! empty( $focus_keywords ) ) {
        $related_posts = get_posts( array(
            's'           => $focus_keywords,
            'numberposts' => 5,
            'post_status' => 'publish',
            'exclude'     => array( $post->ID ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- intentional, scoped admin call
        ) );

        $count = 0;
        foreach ( $related_posts as $related ) {
            if ( $count >= 3 ) {
                break;
            }
            $linking_suggestions[] = '<a href="' . esc_url( get_permalink( $related->ID ) ) . '" target="_blank">' . esc_html( $related->post_title ) . '</a>';
            $count++;
        }
    }
    ?>

    <p>
        <label for="clarity_seo_meta_title" style="font-weight:600;"><?php esc_html_e( 'Meta Title', 'clarity-seo' ); ?></label>
        <input type="text" id="clarity_seo_meta_title" name="clarity_seo_meta_title" value="<?php echo esc_attr( $meta_title ); ?>" style="width: 100%;margin-top:4px;" maxlength="200" data-clarity-counter="title" data-good-min="30" data-good-max="60">
        <small id="clarity-title-counter" style="display:flex;justify-content:space-between;color:#6B7280;font-size:11px;margin-top:4px;">
            <span class="clarity-counter-text"><?php echo (int) strlen( $meta_title ); ?> <?php esc_html_e( 'characters', 'clarity-seo' ); ?></span>
            <span class="clarity-counter-hint"><?php esc_html_e( 'sweet spot: 30–60', 'clarity-seo' ); ?></span>
        </small>
    </p>

    <p>
        <label for="clarity_seo_meta_description" style="font-weight:600;"><?php esc_html_e( 'Meta Description', 'clarity-seo' ); ?></label>
        <textarea id="clarity_seo_meta_description" name="clarity_seo_meta_description" style="width: 100%;margin-top:4px;" rows="3" maxlength="300" data-clarity-counter="desc" data-good-min="120" data-good-max="160"><?php echo esc_textarea( $meta_description ); ?></textarea>
        <small id="clarity-desc-counter" style="display:flex;justify-content:space-between;color:#6B7280;font-size:11px;margin-top:4px;">
            <span class="clarity-counter-text"><?php echo (int) strlen( $meta_description ); ?> <?php esc_html_e( 'characters', 'clarity-seo' ); ?></span>
            <span class="clarity-counter-hint"><?php esc_html_e( 'sweet spot: 120–160', 'clarity-seo' ); ?></span>
        </small>
    </p>

    <!-- SERP Preview -->
    <?php
    $preview_title = $meta_title;
    if ( empty( $preview_title ) ) {
        $preview_title = get_the_title( $post->ID ) . ' - ' . get_bloginfo( 'name' );
    }
    $preview_desc = $meta_description;
    if ( empty( $preview_desc ) ) {
        $preview_desc = wp_trim_words( get_the_excerpt( $post->ID ), 25, '...' );
        if ( empty( $preview_desc ) && ! empty( $post->post_content ) ) {
            $preview_desc = wp_trim_words( wp_strip_all_tags( $post->post_content ), 25, '...' );
        }
    }
    $preview_url    = get_permalink( $post->ID );
    $preview_domain = wp_parse_url( $preview_url, PHP_URL_HOST );
    $preview_path   = wp_parse_url( $preview_url, PHP_URL_PATH );
    if ( empty( $preview_desc ) ) {
        $preview_desc = __( 'Add a meta description to see a preview here.', 'clarity-seo' );
    }
    ?>
    <div id="clarity-serp-wrap" style="margin:10px 0 14px;"
         data-fallback-title="<?php echo esc_attr( get_the_title( $post->ID ) . ' - ' . get_bloginfo( 'name' ) ); ?>"
         data-fallback-desc="<?php echo esc_attr( wp_trim_words( wp_strip_all_tags( $post->post_content ?: get_the_excerpt( $post->ID ) ), 28, '...' ) ); ?>"
         data-url-domain="<?php echo esc_attr( $preview_domain ); ?>"
         data-url-path="<?php echo esc_attr( $preview_path ); ?>"
         data-focus-kw="<?php echo esc_attr( $focus_keywords ); ?>">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
            <strong style="font-size:11px;letter-spacing:0.5px;text-transform:uppercase;color:#6B7280;"><?php esc_html_e( 'Google preview', 'clarity-seo' ); ?></strong>
            <span class="clarity-serp-toggle" style="display:inline-flex;background:#F3F4F6;border-radius:6px;padding:2px;font-size:11px;">
                <button type="button" data-serp-mode="desktop" class="is-active" style="border:0;background:#FFFFFF;padding:3px 10px;border-radius:4px;font-weight:600;cursor:pointer;color:#0F0820;box-shadow:0 1px 2px rgba(0,0,0,0.06);"><?php esc_html_e( 'Desktop', 'clarity-seo' ); ?></button>
                <button type="button" data-serp-mode="mobile" style="border:0;background:transparent;padding:3px 10px;border-radius:4px;font-weight:500;cursor:pointer;color:#6B7280;"><?php esc_html_e( 'Mobile', 'clarity-seo' ); ?></button>
            </span>
        </div>
        <div id="clarity-serp-preview" data-serp-mode="desktop" style="background:#fff;border:1px solid #dadce0;border-radius:8px;padding:12px 14px;">
            <p style="margin:0 0 2px;font-size:12px;color:#4d5156;font-family:arial,sans-serif;line-height:1.3;">
                <span id="clarity-serp-url"><?php echo esc_html( $preview_domain . $preview_path ); ?></span>
            </p>
            <h3 id="clarity-serp-title" style="margin:2px 0 4px;font-size:20px;font-weight:400;color:#1a0dab;font-family:arial,sans-serif;line-height:1.3;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;overflow:hidden;cursor:pointer;">
                <?php echo esc_html( $preview_title ); ?>
            </h3>
            <p id="clarity-serp-desc" style="margin:0;font-size:14px;color:#4d5156;font-family:arial,sans-serif;line-height:1.55;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                <?php echo esc_html( $preview_desc ); ?>
            </p>
        </div>
    </div>
    <script>
    (function(){
        var wrap = document.getElementById('clarity-serp-wrap');
        if (!wrap) return;
        var titleField = document.getElementById('clarity_seo_meta_title');
        var descField  = document.getElementById('clarity_seo_meta_description');
        var serpTitle  = document.getElementById('clarity-serp-title');
        var serpDesc   = document.getElementById('clarity-serp-desc');
        var serpBox    = document.getElementById('clarity-serp-preview');
        var titleCt    = document.querySelector('#clarity-title-counter .clarity-counter-text');
        var descCt     = document.querySelector('#clarity-desc-counter .clarity-counter-text');

        function escape(s){ return (s||'').replace(/[&<>]/g, function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;'}[c];}); }
        function highlight(text, kw){
            if (!kw || !text) return escape(text);
            var rx = new RegExp('('+kw.replace(/[.*+?^${}()|[\\]\\\\]/g,'\\\\$&')+')','ig');
            return escape(text).replace(rx, '<b>$1</b>');
        }
        function updatePreview(){
            var fkw = wrap.dataset.focusKw || '';
            var t = (titleField.value || wrap.dataset.fallbackTitle || '').trim();
            var d = (descField.value || wrap.dataset.fallbackDesc || '').trim();
            // Google typically truncates around 580px wide on desktop; ~60 chars is the safe rule.
            serpTitle.innerHTML = highlight(t, fkw);
            serpDesc.innerHTML  = highlight(d, fkw);
        }
        function updateCounter(el, counter, goodMin, goodMax){
            var len = el.value.length;
            counter.textContent = len + ' characters';
            var c = '#6B7280';
            if (len === 0) c = '#9CA3AF';
            else if (len < goodMin) c = '#D97706';
            else if (len > goodMax) c = '#EF4444';
            else c = '#10B981';
            counter.parentElement.style.color = c;
        }
        function onInput(){
            updatePreview();
            updateCounter(titleField, titleCt, parseInt(titleField.dataset.goodMin,10), parseInt(titleField.dataset.goodMax,10));
            updateCounter(descField,  descCt,  parseInt(descField.dataset.goodMin,10),  parseInt(descField.dataset.goodMax,10));
        }
        titleField.addEventListener('input', onInput);
        descField.addEventListener('input', onInput);
        onInput();

        // Desktop / mobile toggle
        wrap.querySelectorAll('.clarity-serp-toggle button').forEach(function(btn){
            btn.addEventListener('click', function(){
                var mode = btn.dataset.serpMode;
                wrap.querySelectorAll('.clarity-serp-toggle button').forEach(function(b){
                    var on = b===btn;
                    b.classList.toggle('is-active', on);
                    b.style.background = on ? '#FFFFFF' : 'transparent';
                    b.style.color = on ? '#0F0820' : '#6B7280';
                    b.style.fontWeight = on ? '600' : '500';
                    b.style.boxShadow = on ? '0 1px 2px rgba(0,0,0,0.06)' : 'none';
                });
                serpBox.style.maxWidth = mode==='mobile' ? '380px' : '100%';
                serpBox.style.padding  = mode==='mobile' ? '10px 12px' : '12px 14px';
                serpTitle.style.fontSize = mode==='mobile' ? '17px' : '20px';
                serpDesc.style.fontSize  = mode==='mobile' ? '13px' : '14px';
            });
        });
    })();
    </script>

    <p>
        <label for="clarity_seo_meta_keywords"><?php esc_html_e( 'Meta Keywords:', 'clarity-seo' ); ?></label><br>
        <input type="text" id="clarity_seo_meta_keywords" name="clarity_seo_meta_keywords" value="<?php echo esc_attr( $meta_keywords ); ?>" style="width: 100%;">
    </p>

    <p>
        <label for="clarity_seo_focus_keywords"><?php esc_html_e( 'Focus Keywords:', 'clarity-seo' ); ?></label><br>
        <input type="text" id="clarity_seo_focus_keywords" name="clarity_seo_focus_keywords" value="<?php echo esc_attr( $focus_keywords ); ?>" style="width: 100%;" placeholder="<?php esc_attr_e( 'primary keyword', 'clarity-seo' ); ?>">
    </p>

    <p>
        <label for="clarity_seo_og_image"><?php esc_html_e( 'OG Image URL:', 'clarity-seo' ); ?></label><br>
        <input type="text" id="clarity_seo_og_image" name="clarity_seo_og_image" value="<?php echo esc_url( $og_image ); ?>" style="width: 100%;">
    </p>

    <p>
        <label for="clarity_seo_service"><?php esc_html_e( 'Service Schema Description:', 'clarity-seo' ); ?></label><br>
        <textarea id="clarity_seo_service" name="clarity_seo_service" style="width: 100%;"><?php echo esc_textarea( $schema_service ); ?></textarea>
    </p>

    <p>
        <label for="clarity_seo_type"><?php esc_html_e( 'Schema Type:', 'clarity-seo' ); ?></label><br>
        <input type="text" id="clarity_seo_type" name="clarity_seo_type" value="<?php echo esc_attr( $schema_type ); ?>" style="width: 100%;" placeholder="WebPage,Article,Product,...">
    </p>

    <p>
        <label>
            <input type="checkbox" name="clarity_seo_disable" value="1" <?php checked( $disable_schema, 1 ); ?>>
            <?php esc_html_e( 'Disable Schema on this Post', 'clarity-seo' ); ?>
        </label>
    </p>

    <p>
        <label>
            <input type="checkbox" name="clarity_seo_noindex" value="1" <?php checked( $noindex, 1 ); ?>>
            <?php esc_html_e( 'Noindex / Nofollow this Post', 'clarity-seo' ); ?>
        </label>
    </p>

    <hr>
    <p>
        <strong><?php esc_html_e( 'Readability Score:', 'clarity-seo' ); ?></strong>
        <?php echo esc_html( $readability_score ); ?>/100
        <br><small><?php echo esc_html( $readability_tip ); ?></small>
    </p>

    <p>
        <strong><?php esc_html_e( 'Keyword Density:', 'clarity-seo' ); ?></strong>
        <?php echo esc_html( $keyword_density ); ?>%
        <br><small><?php echo esc_html( $density_tip ); ?></small>
    </p>

    <p>
        <strong><?php esc_html_e( 'SEO Score:', 'clarity-seo' ); ?></strong>
        <?php echo esc_html( $seo_score ); ?>/100
    </p>

    <hr>
    <p><strong><?php esc_html_e( 'Internal Linking Suggestions:', 'clarity-seo' ); ?></strong></p>
    <?php if ( ! empty( $linking_suggestions ) ) : ?>
        <ul>
            <?php foreach ( $linking_suggestions as $suggestion ) : ?>
                <li><?php echo wp_kses_post( $suggestion ); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else : ?>
        <p><small><?php esc_html_e( 'No suggestions — Add focus keywords to see related posts.', 'clarity-seo' ); ?></small></p>
    <?php endif; ?>

    <div id="clarity-seo-trends"></div>

    <script>
    (function(){
        var titleInput = document.getElementById('clarity_seo_meta_title');
        var descInput = document.getElementById('clarity_seo_meta_description');
        var serpTitle = document.getElementById('clarity-serp-title');
        var serpDesc = document.getElementById('clarity-serp-desc');

        if (!titleInput || !descInput || !serpTitle || !serpDesc) return;

        var defaultTitle = <?php echo wp_json_encode( get_the_title( $post->ID ) . ' - ' . get_bloginfo( 'name' ) ); ?>;
        var defaultDesc = <?php echo wp_json_encode( $preview_desc ); ?>;

        function truncate(str, max) {
            return str.length > max ? str.substring(0, max) + '...' : str;
        }

        function updatePreview() {
            var t = titleInput.value || defaultTitle;
            var d = descInput.value || defaultDesc;
            serpTitle.textContent = truncate(t, 60);
            serpDesc.textContent = truncate(d, 160);

            // Update character counters
            var titleSmall = titleInput.parentNode.querySelector('small');
            var descSmall = descInput.parentNode.querySelector('small');
            if (titleSmall) {
                var tLen = titleInput.value.length;
                titleSmall.textContent = tLen + ' <?php echo esc_js( __( 'characters', 'clarity-seo' ) ); ?>';
                titleSmall.style.color = (tLen > 60 || (tLen > 0 && tLen < 30)) ? '#dc3232' : '';
            }
            if (descSmall) {
                var dLen = descInput.value.length;
                descSmall.textContent = dLen + ' <?php echo esc_js( __( 'characters (recommended: 120-160)', 'clarity-seo' ) ); ?>';
                descSmall.style.color = (dLen > 160 || (dLen > 0 && dLen < 70)) ? '#dc3232' : '';
            }
        }

        titleInput.addEventListener('input', updatePreview);
        descInput.addEventListener('input', updatePreview);
    })();
    </script>
    <?php
}

/**
 * Save metabox data
 *
 * @param int $post_id Post ID.
 */
function clarity_seo_save_meta( $post_id ) {
    if ( ! isset( $_POST['clarity_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['clarity_seo_nonce'] ) ), 'clarity_seo_save_meta' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $text_fields = array(
        'clarity_seo_meta_title',
        'clarity_seo_meta_keywords',
        'clarity_seo_og_image',
        'clarity_seo_focus_keywords',
        'clarity_seo_type',
    );

    $textarea_fields = array(
        'clarity_seo_meta_description',
        'clarity_seo_service',
    );

    $checkbox_fields = array(
        'clarity_seo_disable',
        'clarity_seo_noindex',
    );

    foreach ( $text_fields as $field ) {
        if ( isset( $_POST[ $field ] ) ) {
            update_post_meta( $post_id, '_' . $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
        }
    }

    foreach ( $textarea_fields as $field ) {
        if ( isset( $_POST[ $field ] ) ) {
            update_post_meta( $post_id, '_' . $field, sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) );
        }
    }

    foreach ( $checkbox_fields as $field ) {
        if ( isset( $_POST[ $field ] ) ) {
            update_post_meta( $post_id, '_' . $field, 1 );
        } else {
            delete_post_meta( $post_id, '_' . $field );
        }
    }
}
add_action( 'save_post', 'clarity_seo_save_meta' );

/**
 * Calculate SEO score for a post
 *
 * @param int $post_id Post ID.
 * @return int SEO score 0-100.
 */
function clarity_seo_calculate_score( $post_id ) {
    $score = 0;

    if ( get_post_meta( $post_id, '_clarity_seo_meta_title', true ) ) {
        $score += 20;
    }
    if ( get_post_meta( $post_id, '_clarity_seo_meta_description', true ) ) {
        $score += 20;
    }
    if ( get_post_meta( $post_id, '_clarity_seo_meta_keywords', true ) ) {
        $score += 20;
    }

    // Keyword density
    $focus    = get_post_meta( $post_id, '_clarity_seo_focus_keywords', true );
    $post_obj = get_post( $post_id );
    if ( $focus && $post_obj ) {
        $content = wp_strip_all_tags( $post_obj->post_content );
        $words   = str_word_count( $content );
        if ( $words > 0 ) {
            $density = ( substr_count( strtolower( $content ), strtolower( $focus ) ) / $words ) * 100;
            if ( $density >= 0.5 && $density <= 2.5 ) {
                $score += 20;
            }
        }
    }

    // Readability
    if ( $post_obj ) {
        $content   = wp_strip_all_tags( $post_obj->post_content );
        $words     = str_word_count( $content );
        $sentences = preg_match_all( '/[.!?]+/', $content ) ?: 1;
        preg_match_all( '/[aeiouy]+/i', $content, $syl );
        $syllables = count( $syl[0] );
        if ( $words > 0 && $syllables > 0 ) {
            $readability = 206.835 - ( 1.015 * ( $words / $sentences ) ) - ( 84.6 * ( $syllables / $words ) );
            if ( $readability >= 60 ) {
                $score += 20;
            }
        }
    }

    return $score;
}

/**
 * Add SEO Score column to post/page list tables
 *
 * @param array $columns Existing columns.
 * @return array Modified columns.
 */
function clarity_seo_add_score_column( $columns ) {
    $columns['clarity_seo_score'] = __( 'SEO', 'clarity-seo' );
    return $columns;
}
add_filter( 'manage_posts_columns', 'clarity_seo_add_score_column' );
add_filter( 'manage_pages_columns', 'clarity_seo_add_score_column' );

/**
 * Render SEO Score column content
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 */
function clarity_seo_render_score_column( $column, $post_id ) {
    if ( 'clarity_seo_score' !== $column ) {
        return;
    }

    $score = clarity_seo_calculate_score( $post_id );

    if ( $score >= 70 ) {
        $color = '#00a32a';
        $bg    = '#edfaef';
    } elseif ( $score >= 40 ) {
        $color = '#dba617';
        $bg    = '#fef8e7';
    } else {
        $color = '#d63638';
        $bg    = '#fcecec';
    }

    printf(
        '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-weight:600;font-size:12px;color:%s;background:%s;">%d</span>',
        esc_attr( $color ),
        esc_attr( $bg ),
        $score
    );
}
add_action( 'manage_posts_custom_column', 'clarity_seo_render_score_column', 10, 2 );
add_action( 'manage_pages_custom_column', 'clarity_seo_render_score_column', 10, 2 );

/**
 * Set SEO column width
 */
function clarity_seo_score_column_style() {
    $screen = get_current_screen();
    if ( $screen && 'edit' === $screen->base ) {
        echo '<style>.column-clarity_seo_score{width:55px;text-align:center;}</style>';
    }
}
add_action( 'admin_head', 'clarity_seo_score_column_style' );
