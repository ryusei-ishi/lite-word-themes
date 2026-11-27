<?php
if ( !defined( 'ABSPATH' ) ) exit;
/**
 * カスタマイザーのヘッダー・フッターの欄に、見本（プレビュー）が使った「はじめの値」を映す（2026-11-27・決定#3899）。
 *
 * 前は、欄がテンプレートのはじめの値を知らないので、開いたとき
 *  - 丸の選択肢のどれにも印が無い（アクションボタンは「未選択」に印）
 *  - つまみが真ん中（50）にあり、横に数字が無い。少し動かすと、ロゴが 30px から 51px に跳ぶ
 *  - 文字の欄が空（見本には「ご予約はこちら」などが出ている）
 * だった（issue-log/2026-11-27-wizard-step6-header-detail-findings.md の 2・3・4 と、step8 の 6）。
 *
 * はじめの値は、テンプレート（templates/header|footer/ptn_N/index.php）と表側の関数にしか無く、
 * どれも Lw_theme_mod_set( 鍵, はじめの値 )（functions/index.php）を通る。そこで:
 *  - 見本: Lw_theme_mod_set() が、保存された値が無くて「はじめの値」を使った鍵を書き留める。
 *          見本ができたら、書き留めたものを欄の側へ送る（lw-default-values）
 *  - 欄  : 保存された値の無い欄にだけ、はじめの値を映す（丸に印・つまみの位置・文字の欄の薄い字）。
 *          欄の値（setting）は変えないので、さわっていない欄は「公開」しても保存されない
 *  - つまみ: 横に今の値の数字と「はじめの値に戻す」を出す。押すと、その欄の値を空にする（＝はじめの値に戻る）
 * 対象は、ヘッダー・フッターの各パターンの設定だけ（header_ptn_N_set_*・footer_ptn_N_set_*）。
 * 効くのは、見本に出ているパターンの欄だけ（ほかのパターンは、はじめの値が分からないので今のまま）。
 * ロゴ部分の出し分け（customize_set() の show_when）も、ここの lw_customizer_effective_value() で今の値を決める。
 */

/** 対象の鍵か（ヘッダー・フッターの各パターンの設定） */
function lw_customizer_default_values_is_target( $key ) {
    return is_string( $key ) && preg_match( '/^(header|footer)_ptn_[0-9]+_set_/', $key ) === 1;
}

/**
 * 見本が使った、はじめの値を書き留める・読む。
 * $key を渡すと書き留め（同じ鍵を2回読むときは、はじめに読んだ値を残す）、渡さないと全部を返す。
 */
function lw_customizer_default_values( $key = null, $df = null ) {
    static $map = [];
    if ( $key === null ) {
        return $map;
    }
    if ( lw_customizer_default_values_is_target( $key ) && is_scalar( $df ) && ! array_key_exists( $key, $map ) ) {
        $map[ $key ] = (string) $df;
    }
    return $map;
}

/**
 * 欄の出し分けに使う「今の値」。保存された値（見本では、左の欄で変えた値も）が無ければ、見本が使ったはじめの値。
 * どちらも分からないときは null（出し分けは、分からないときは出す）。空の判定は Lw_theme_mod_set() と同じ
 */
function lw_customizer_effective_value( $key ) {
    $set = get_theme_mod( $key );
    if ( esc_attr( $set ) ) {
        return (string) $set;
    }
    $map = lw_customizer_default_values();
    return array_key_exists( $key, $map ) ? $map[ $key ] : null;
}

// 見本（プレビュー）の側。ヘッダーとフッターを出したあとの wp_footer の 21番
// （WordPress が customize-preview.js と見本の設定を出す 20番のあと）で、書き留めたものを欄の側へ送る
add_action( 'wp_footer', 'lw_customizer_default_values_preview_script', 21 );
function lw_customizer_default_values_preview_script() {
    if ( ! is_customize_preview() ) {
        return;
    }
    $map = lw_customizer_default_values();
    ?>
    <script>
    (function(){
        if ( ! window.wp || ! wp.customize ) { return; }
        var api = wp.customize;
        var DEFAULTS = <?php echo wp_json_encode( (object) $map, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
        function hook() {
            // 左の欄が、読み直した見本に切り替えたあと（active）に送る（footer/preview_scroll.php と同じ合図）
            api.preview.bind( 'active', function() {
                api.preview.send( 'lw-default-values', DEFAULTS );
            } );
        }
        if ( api.preview ) { hook(); } else { api.bind( 'preview-ready', hook ); }
    })();
    </script>
    <?php
}

// 左の欄（コントロール）の側
add_action( 'customize_controls_print_footer_scripts', 'lw_customizer_default_values_controls_script' );
function lw_customizer_default_values_controls_script() {
    ?>
    <style>
    .lw-range-meta { display: flex; align-items: center; gap: 12px; margin-top: 4px; }
    .lw-range-meta .lw-range-value { min-width: 2.5em; font-variant-numeric: tabular-nums; }
    .lw-range-meta .lw-range-reset[hidden] { display: none; }
    </style>
    <script>
    (function( $ ){
        if ( ! window.wp || ! wp.customize ) { return; }
        var api = wp.customize;
        var TARGET = /^(header|footer)_ptn_[0-9]+_set_/;
        // 行き先の欄。はじめの値が空か「#」のときは、メールアドレスと取り違えないように形の例を薄い字で出す
        var LINK = /_(cta_btn_link|information_bar_url)$/;
        var defaults = {};

        function has( id ) { return Object.prototype.hasOwnProperty.call( defaults, id ); }
        // Lw_theme_mod_set() と同じく、空と「0」は、はじめの値を使う
        function isUnset( v ) { return v === '' || v === null || v === undefined || v === false || v === 0 || v === '0'; }

        // 丸: 保存された値が無く、さわってもいない欄だけ、はじめの値の丸に印を付ける（欄の値は変えない）
        function applyRadio( control ) {
            if ( ! has( control.id ) || ! isUnset( control.setting.get() ) || control.setting._dirty ) { return; }
            var df = defaults[ control.id ];
            var match = control.container.find( 'input[type="radio"]' ).filter( function() { return this.value === df; } );
            if ( match.length ) { match.prop( 'checked', true ); }
        }

        // 文字の欄: 空のときに、見本に出ている文字を薄い字（placeholder）で見せる
        function applyText( control ) {
            var field = control.container.find( 'input[type="text"], input[type="url"], textarea' ).first();
            if ( ! field.length ) { return; }
            var df = has( control.id ) ? defaults[ control.id ] : '';
            var hint = ( df !== '' && df !== '#' ) ? df : ( LINK.test( control.id ) ? 'https://…' : '' );
            if ( hint ) { field.attr( 'placeholder', hint ); }
        }

        // つまみ: 横に今の値の数字と「はじめの値に戻す」。保存された値が無いときは、はじめの値の位置に置く（見せるだけ）
        function updateRange( control ) {
            var input = control.container.find( 'input[type="range"]' ).first();
            var meta = control.container.find( '.lw-range-meta' );
            if ( ! input.length || ! meta.length ) { return; }
            var value = control.setting.get();
            var shown = '';
            if ( isUnset( value ) ) {
                if ( has( control.id ) && defaults[ control.id ] !== '' ) {
                    shown = defaults[ control.id ];
                    input.val( shown );
                }
            } else {
                shown = String( value );
            }
            meta.find( '.lw-range-value' ).text( shown );
            meta.find( '.lw-range-reset' ).prop( 'hidden', isUnset( value ) );
        }
        function enhanceRange( control ) {
            var input = control.container.find( 'input[type="range"]' ).first();
            if ( ! input.length ) { return; }
            if ( ! control.container.find( '.lw-range-meta' ).length ) {
                var meta = $( '<div class="lw-range-meta"><span class="lw-range-value"></span><button type="button" class="button-link lw-range-reset">はじめの値に戻す</button></div>' );
                input.after( meta );
                meta.find( '.lw-range-reset' ).on( 'click', function() {
                    control.setting.set( '' );
                } );
                input.on( 'input change', function() { updateRange( control ); } );
                control.setting.bind( function() { updateRange( control ); } );
            }
            updateRange( control );
        }

        function apply( control ) {
            if ( ! control.setting ) { return; }
            var type = control.params && control.params.type;
            if ( type === 'radio' ) {
                applyRadio( control );
            } else if ( type === 'range' ) {
                enhanceRange( control );
            } else if ( type === 'text' || type === 'url' || type === 'textarea' ) {
                applyText( control );
            }
        }
        function applyWhenReady( control ) {
            if ( ! TARGET.test( control.id ) ) { return; }
            control.deferred.embedded.done( function() {
                // WordPress が入力欄と値をつなぎ終えてから映す
                setTimeout( function() { apply( control ); }, 0 );
            } );
        }

        api.bind( 'ready', function() {
            api.control.each( applyWhenReady );
            api.previewer.bind( 'lw-default-values', function( map ) {
                defaults = ( map && typeof map === 'object' ) ? map : {};
                api.control.each( applyWhenReady );
            } );
        } );
    })( jQuery );
    </script>
    <?php
}
