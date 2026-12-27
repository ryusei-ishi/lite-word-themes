<?php
/**
 * LiteWord SEO - 除外の選び直しの案内（サイトマップ設定の画面の上）
 *
 * 除外設定とタグの noindex は、前の画面で選んだ内容を引き継がない（sitemap_exclude.php の説明を参照）。
 * 前に選んでいたサイトにだけ、選んでいた項目の名前を出す。読むだけで、設定は変えない。
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class LW_Sitemap_Exclude_Notice {

    const CLOSED_KEY = 'lw_sitemap_exclude_notice_closed';
    const MAX_NAMES  = 5;

    public static function close() {
        update_option( self::CLOSED_KEY, 1, false );
    }

    /**
     * 前に選んでいて、まだ選び直していない項目の名前
     */
    public static function get_items() {
        $old     = get_option( LW_Sitemap_Settings::OPTION_KEY, [] );
        $old     = is_array( $old ) && isset( $old['exclude'] ) && is_array( $old['exclude'] ) ? $old['exclude'] : [];
        $current = LW_Sitemap_Exclude::get_settings();
        $items   = [];

        if ( ! empty( $old['exclude_password'] ) && ! $current['password'] ) {
            $items[] = 'パスワード保護';
        }

        $groups = [
            'post_types'   => [ '投稿タイプ', LW_Sitemap_Exclude::get_post_type_choices() ],
            'post_formats' => [ '投稿フォーマット', LW_Sitemap_Exclude::get_post_format_choices() ],
        ];
        foreach ( $groups as $key => list( $label, $choices ) ) {
            $picked  = isset( $old[ $key ] ) && is_array( $old[ $key ] ) ? array_filter( $old[ $key ], 'is_string' ) : [];
            $names   = array_intersect_key( $choices, array_flip( array_diff( $picked, $current[ $key ] ) ) );
            $items[] = self::join_names( $label, $names );
        }

        $items[] = self::join_names( 'タグ', self::get_old_tag_names() );

        return array_values( array_filter( $items ) );
    }

    private static function get_old_tag_names() {
        $names = get_terms( [
            'taxonomy'   => 'post_tag',
            'hide_empty' => false,
            'fields'     => 'names',
            'meta_query' => [
                [ 'key' => 'term_noindex', 'value' => 'noindex' ],
                [ 'key' => 'lw_tag_noindex', 'compare' => 'NOT EXISTS' ],
            ],
        ] );
        return is_wp_error( $names ) ? [] : $names;
    }

    private static function join_names( $label, $names ) {
        if ( ! $names ) {
            return '';
        }
        $rest = count( $names ) - self::MAX_NAMES;
        $text = $label . '「' . implode( '」「', array_slice( $names, 0, self::MAX_NAMES ) ) . '」';
        return $rest > 0 ? $text . "ほか{$rest}件" : $text;
    }

    public static function render() {
        if ( get_option( self::CLOSED_KEY ) ) {
            return;
        }
        $items = self::get_items();
        if ( ! $items ) {
            return;
        }
        ?>
        <div class="lw-seo-saved-notice is-warn">
            <p><strong>除外の設定を、もう一度選んでください。</strong>前に選んだ内容は引き継いでいません。</p>
            <p>前の設定: <?php echo esc_html( implode( '／', $items ) ); ?></p>
            <p>種類は「除外設定」、タグは「インデックス制御」の「タグ」で選べます。</p>
            <form method="post" action="" style="margin-top: 10px;">
                <?php wp_nonce_field( 'lw_close_exclude_notice', 'lw_close_exclude_notice_nonce' ); ?>
                <input type="submit" class="button" value="この案内を閉じる" />
            </form>
        </div>
        <?php
    }
}
