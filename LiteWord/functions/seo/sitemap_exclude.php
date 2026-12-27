<?php
/**
 * LiteWord SEO - サイトマップから外す種類の設定（プレミアム）
 *
 * WordPress 標準のサイトマップから、投稿タイプ・投稿フォーマット・パスワード保護のページを外す。
 * 初期値はどれも「外さない」。前の画面で保存した値（lw_sitemap_settings の exclude）は使わない。
 * あちらは初期値が「パスワード保護を外す」だったので、読むと更新しただけでサイトマップの中身が変わる。
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class LW_Sitemap_Exclude {

    const OPTION_KEY = 'lw_sitemap_exclude';

    public static function init() {
        add_filter( 'wp_sitemaps_post_types', [ __CLASS__, 'filter_post_types' ] );
        add_filter( 'wp_sitemaps_posts_query_args', [ __CLASS__, 'filter_posts_query' ], 10, 2 );
        add_filter( 'wp_sitemaps_taxonomies_query_args', [ __CLASS__, 'filter_format_terms' ], 10, 2 );
    }

    public static function get_settings() {
        $settings = get_option( self::OPTION_KEY, [] );
        return wp_parse_args( is_array( $settings ) ? $settings : [], [
            'post_types'   => [],
            'post_formats' => [],
            'password'     => false,
        ] );
    }

    /**
     * 画面で選べる投稿タイプ（名前 => 表示名）。マイパーツはもともと載らないので出さない
     */
    public static function get_post_type_choices() {
        $choices = [];
        foreach ( get_post_types( [ 'public' => true, '_builtin' => false ], 'objects' ) as $name => $object ) {
            if ( $name !== 'lw_my_parts' ) {
                $choices[ $name ] = $object->labels->name;
            }
        }
        return $choices;
    }

    /**
     * 画面で選べる投稿フォーマット（子テーマなどが対応させているときだけ）
     */
    public static function get_post_format_choices() {
        $support = get_theme_support( 'post-formats' );
        $formats = is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ? $support[0] : [];
        return array_intersect_key( get_post_format_strings(), array_flip( $formats ) );
    }

    public static function save( $raw ) {
        $raw  = is_array( $raw ) ? wp_unslash( $raw ) : [];
        $pick = function ( $key, $choices ) use ( $raw ) {
            $values = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? array_filter( $raw[ $key ], 'is_string' ) : [];
            return array_values( array_intersect( $values, array_keys( $choices ) ) );
        };

        update_option( self::OPTION_KEY, [
            'post_types'   => $pick( 'post_types', self::get_post_type_choices() ),
            'post_formats' => $pick( 'post_formats', self::get_post_format_choices() ),
            'password'     => ! empty( $raw['password'] ),
        ] );
    }

    public static function filter_post_types( $post_types ) {
        return array_diff_key( $post_types, array_flip( self::get_settings()['post_types'] ) );
    }

    public static function filter_posts_query( $args, $post_type ) {
        $settings = self::get_settings();

        if ( $settings['password'] ) {
            $args['has_password'] = false;
        }

        if ( $settings['post_formats'] && is_object_in_taxonomy( $post_type, 'post_format' ) ) {
            $args['tax_query']   = isset( $args['tax_query'] ) ? (array) $args['tax_query'] : [];
            $args['tax_query'][] = [
                'taxonomy' => 'post_format',
                'field'    => 'slug',
                'terms'    => self::get_format_slugs( $settings['post_formats'] ),
                'operator' => 'NOT IN',
            ];
        }

        return $args;
    }

    /**
     * 外した投稿フォーマットの一覧ページも載せない
     */
    public static function filter_format_terms( $args, $taxonomy ) {
        $formats = self::get_settings()['post_formats'];
        if ( $taxonomy !== 'post_format' || ! $formats ) {
            return $args;
        }

        $term_ids = get_terms( [
            'taxonomy'   => 'post_format',
            'slug'       => self::get_format_slugs( $formats ),
            'fields'     => 'ids',
            'hide_empty' => false,
        ] );
        if ( ! is_wp_error( $term_ids ) && $term_ids ) {
            $args['exclude'] = array_merge( (array) ( $args['exclude'] ?? [] ), $term_ids );
        }

        return $args;
    }

    private static function get_format_slugs( $formats ) {
        return array_map( function ( $format ) {
            return 'post-format-' . $format;
        }, $formats );
    }
}

LW_Sitemap_Exclude::init();
