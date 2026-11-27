<?php
if ( !defined( 'ABSPATH' ) ) exit;
/**
 * スマホの三本線の中のボタンが、ヘッダーのボタンを引き継ぐ（2026-11-27・決定#3911）
 *
 * 幅 1080px 以下では、ヘッダーのボタン（ご予約はこちら 等）がメニューの段ごと隠れ、スマホのお客さんからは見えなかった。
 * 三本線のボタン（カスタマイザー「デザイン設定 - ドロワー」→「パターン１の設定」の「アクションボタン」）が
 * 「はじめの設定のまま」のときは、そのページのヘッダーのボタンと同じ文字・行き先のボタンを三本線の中に出す。
 *  - ヘッダーのボタンが出ていて、行き先が空・「#」でないときだけ（押しても動かないボタンを三本線の中に増やさない）
 *  - パターン9・10 は、スマホの幅でもヘッダーにボタンが出るので引き継がない
 *  - 三本線のボタンを「表示」「非表示」にしたサイトは、今までどおりその設定のとおり
 * ヘッダーは三本線より先に作られる（index.php・page.php・single.php・member-login.php）。
 * ヘッダーのボタンを出す Lw_cta_btn_1_set()（functions.php）が、そのページで使った値を lw_header_cta_remember() に書き留める。
 */

// ヘッダーのボタンの、そのページで使った値を書き留める。引数なしで呼ぶと、書き留めた値（無ければ null）を返す
function lw_header_cta_remember( $value = null ) {
    static $remembered = null;
    if ( is_array( $value ) ) {
        $remembered = $value;
    }
    return $remembered;
}

// 三本線のボタンに使う文字と行き先。引き継がないときは null（三本線のボタンの設定のとおりに出す）
function lw_drawer_cta_from_header() {
    // 三本線のボタンを「表示」「非表示」にしてあるときは引き継がない。空は「はじめの設定のまま」
    // （Lw_theme_mod_set() は空の値をはじめの値に置き換えて控えるので、保存された値をそのまま見る）
    $drawer_switch = get_theme_mod( 'drawer_ptn_1_set_cta_btn_switch', '' );
    if ( !empty( $drawer_switch ) ) {
        return null;
    }
    $header = lw_header_cta_remember();
    if ( empty( $header ) || ( $header['switch'] ?? '' ) !== 'on' ) {
        return null;
    }
    // スマホの幅でもヘッダーにボタンが出るパターン（templates/header/ptn_9・ptn_10）
    if ( in_array( $header['ptn'] ?? '', [ 'ptn_9', 'ptn_10' ], true ) ) {
        return null;
    }
    $text = trim( (string) ( $header['text'] ?? '' ) );
    $link = trim( (string) ( $header['link'] ?? '' ) );
    if ( $text === '' || $link === '' || $link === '#' ) {
        return null;
    }
    $link = esc_url( $link );
    if ( $link === '' ) {
        return null;
    }
    // 文字はヘッダーと同じく、保存された値のまま出す（<br> などもヘッダーと同じに効く）
    return [
        'text' => $text,
        'link' => $link,
    ];
}
