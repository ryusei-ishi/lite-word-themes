<?php
if ( !defined( 'ABSPATH' ) ) exit;
/**
 * フッターの各パターンの設定（footer_ptn_N_sec）を開いている間、見本（プレビュー）をフッターの所まで送る（2026-11-27）。
 *
 * 前は、ダッシュボードのステップ8（フッター詳細設定）から開いても、見本はページの上のほうのままで、
 * フッターは自分で下まで動かさないと見えなかった。値を変えると見本は読み直されるが、WordPress は
 * 送りの位置（px）を前のまま戻すので、文や印を足してフッターが伸びると、足した所が画面の下にはみ出していた。
 *
 * 流れ（保存される設定には触らない）:
 *  - 左の欄（コントロール）: フッターの設定を開いたときと、見本が「用意できた」（lw-preview-ready）と
 *    知らせてきたときに、フッターの設定を開いていれば、見本へ「フッターまで送る」（lw-scroll-to-footer）と知らせる
 *  - 見本（プレビュー）: 読み直されるたびに「用意できた」と知らせ、「フッターまで送る」を受け取ったら送る
 */

// 左の欄（コントロール）の側
add_action( 'customize_controls_print_footer_scripts', 'lw_customizer_footer_preview_scroll_controls_script' );
function lw_customizer_footer_preview_scroll_controls_script() {
    $section_ids = [];
    foreach ( lw_part_numbered_patterns( 'footer' ) as $ptn ) {
        $section_ids[] = "footer_{$ptn}_sec";
    }
    ?>
    <script>
    (function(){
        if ( ! window.wp || ! wp.customize ) { return; }
        var api = wp.customize;
        var SECTION_IDS = <?php echo wp_json_encode( $section_ids ); ?>;
        api.bind( 'ready', function() {
            function isFooterSectionOpen() {
                return SECTION_IDS.some( function( id ) {
                    var section = api.section( id );
                    return !! ( section && section.expanded() );
                } );
            }
            function sendScroll() {
                if ( isFooterSectionOpen() ) {
                    api.previewer.send( 'lw-scroll-to-footer' );
                }
            }
            SECTION_IDS.forEach( function( id ) {
                // そのサイトで選べないパターンの設定（区切り）は作られないので、できたものだけにつなぐ
                api.section( id, function( section ) {
                    section.expanded.bind( function( isExpanded ) {
                        if ( isExpanded ) { sendScroll(); }
                    } );
                } );
            } );
            api.previewer.bind( 'lw-preview-ready', sendScroll );
        } );
    })();
    </script>
    <?php
}

// 見本（プレビュー）の側。WordPress の customize-preview.js のすぐあとに読ませる
add_action( 'customize_preview_init', 'lw_customizer_footer_preview_scroll_preview_script' );
function lw_customizer_footer_preview_scroll_preview_script() {
    $js = <<<'JS'
(function(){
    if ( ! window.wp || ! wp.customize ) { return; }
    var api = wp.customize;
    api.bind( 'preview-ready', function() {
        function scrollToFooter() {
            var footer = document.querySelector( 'footer.lw_footer_main' );
            if ( ! footer ) { return; }
            var viewport = window.innerHeight || document.documentElement.clientHeight;
            var rect = footer.getBoundingClientRect();
            var top = rect.top + window.pageYOffset;
            // フッターが画面に収まるときは、フッターのいちばん下を画面の下に合わせる（コピーライトまで見える）。
            // 収まらないときは、フッターのいちばん上を画面の上に合わせる
            var target = Math.max( 0, Math.round( rect.height <= viewport ? top + rect.height - viewport : top ) );
            try {
                window.scrollTo( { top: target, left: 0, behavior: 'instant' } );
            } catch ( e ) {
                window.scrollTo( 0, target );
            }
        }
        api.preview.bind( 'lw-scroll-to-footer', function() {
            scrollToFooter();
            // 画像などの読み込みでページの高さが変わることがあるので、読み込みが終わったらもう一度合わせる
            if ( document.readyState !== 'complete' ) {
                window.addEventListener( 'load', scrollToFooter, { once: true } );
            }
        } );
        // 左の欄が、読み直した見本に切り替えたあと（active）に「用意できた」と知らせる。
        // WordPress が前の送りの位置を戻したあとなので、ここから送り直せる
        api.preview.bind( 'active', function() {
            api.preview.send( 'lw-preview-ready' );
        } );
    } );
})();
JS;
    wp_add_inline_script( 'customize-preview', $js );
}
