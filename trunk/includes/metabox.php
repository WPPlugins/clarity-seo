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
 * Metabox callback
 *
 * @param WP_Post $post Current post object.
 */
function clarity_seo_metabox_callback( $post ) {
    wp_nonce_field( 'clarity_seo_save_meta', 'clarity_seo_nonce' );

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
            'exclude'     => array( $post->ID ),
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
        <label for="clarity_seo_meta_title"><?php esc_html_e( 'Meta Title:', 'clarity-seo' ); ?></label><br>
        <input type="text" id="clarity_seo_meta_title" name="clarity_seo_meta_title" value="<?php echo esc_attr( $meta_title ); ?>" style="width: 100%;">
        <small><?php printf( esc_html__( '%d characters', 'clarity-seo' ), strlen( $meta_title ) ); ?></small>
    </p>

    <p>
        <label for="clarity_seo_meta_description"><?php esc_html_e( 'Meta Description:', 'clarity-seo' ); ?></label><br>
        <textarea id="clarity_seo_meta_description" name="clarity_seo_meta_description" style="width: 100%;" rows="3"><?php echo esc_textarea( $meta_description ); ?></textarea>
        <small><?php printf( esc_html__( '%d characters (recommended: 120-160)', 'clarity-seo' ), strlen( $meta_description ) ); ?></small>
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
    <div id="clarity-serp-preview" style="background:#fff;border:1px solid #dadce0;border-radius:8px;padding:12px 14px;margin:8px 0 12px;">
        <p style="margin:0 0 2px;font-size:11px;color:#4d5156;font-family:Arial,sans-serif;line-height:1.3;">
            <?php echo esc_html( $preview_domain . $preview_path ); ?>
        </p>
        <p id="clarity-serp-title" style="margin:0 0 3px;font-size:15px;color:#1a0dab;font-family:Arial,sans-serif;line-height:1.3;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <?php echo esc_html( mb_strimwidth( $preview_title, 0, 60, '...' ) ); ?>
        </p>
        <p id="clarity-serp-desc" style="margin:0;font-size:12px;color:#4d5156;font-family:Arial,sans-serif;line-height:1.45;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
            <?php echo esc_html( mb_strimwidth( $preview_desc, 0, 160, '...' ) ); ?>
        </p>
    </div>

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
