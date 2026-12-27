<?php
if ( !defined( 'ABSPATH' ) ) exit;
/**
 * カスタマイザーの設定を読む（保存された値が空なら $df を返す）。
 *
 * 🚨 同じキーを、違う初めの値（$df）で読まない。
 *    控え（wp_cache）は「初めの値を当てはめたあとの結果」をキーだけの名前で覚えるので、
 *    公開のページでは、同じ表示の中の2回めの読みに1回めの結果が返る（カスタマイザーの見本は控えを使わないので、見本と公開がずれる）。
 *    2026-11-27 に、フッターのパターン3・4 と下層ページの最初の画面のパターン2（font_body）で、この食い違いを直した。
 *    初めの値が場所ごとに違ってよいときは、ここを使わず get_theme_mod() で保存された値を読み、その場で初めの値を当てる。
 */
function Lw_theme_mod_set($key,$df=""){//カスタマイザー出力用関数
    // カスタマイザープレビュー中はキャッシュをスキップ
    if (is_customize_preview()) {
        $set = get_theme_mod($key);
        // 保存された値が無くて、はじめの値を使ったときは書き留める（カスタマイザーの欄に映す・customizer/default_values.php）
        if (!esc_attr($set) && function_exists('lw_customizer_default_values')) {
            lw_customizer_default_values($key, $df);
        }
        return esc_attr($set) ? $set : $df;
    }

    // オブジェクトキャッシュを使用してパフォーマンスを向上
    $cache_key = 'lw_theme_mod_' . $key;
    $cache_group = 'lw_theme_mods';

    $cached_value = wp_cache_get($cache_key, $cache_group);
    if ($cached_value !== false) {
        return $cached_value;
    }

    $set = get_theme_mod($key);
    $result = esc_attr($set) ? $set : $df;

    // キャッシュに保存（1時間）
    wp_cache_set($cache_key, $result, $cache_group, 3600);

    return $result;
}

/**
 * カスタマイザーを保存したときにキャッシュを捨てる。
 *
 * 🚨 キーを1つずつ並べる方式では追いつかない。
 *    Lw_theme_mod_set() が実際に使うキーは248種あり、しかも
 *    "{$set_id}_logo_text" のように実行時に組み立てるものが多い（＝先に列挙できない）。
 *    2026-09-02 に数えたところ、下の一覧に載っていたのは29種だけで、
 *    残り219種は保存しても最大1時間ふるいまま返っていた。
 *    （Redis などの永続オブジェクトキャッシュを入れているサイトでだけ起きる。
 *     素の WordPress はリクエストごとに消えるので手元では気づけない）
 *    → まずグループごと消す。対応していない環境だけ下の一覧で落とす。
 */
function lw_clear_theme_mods_cache() {
    if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
        wp_cache_flush_group( 'lw_theme_mods' );
        lw_clear_css_transients();
        return;
    }

    // グループごと消せない環境向けの保険（代表的なキーだけ）
    $common_theme_mod_keys = [
        'color_main', 'color_sub', 'color_accent',
        'color_background', 'color_text',
        'color_page_bg_pc', 'color_page_bg_sp',
        'color_content_bg_pc', 'color_content_bg_sp',
        'color_1', 'color_2', 'color_3',
        'page_post_layout_max_width_clm_1',
        'font_body', 'font_body_weight',
        'font_page', 'font_page_weight',
        'font_single', 'font_single_weight',
        'font_page_size_pc', 'font_page_size_tb', 'font_page_size_sp',
        'font_single_size_pc', 'font_single_size_tb', 'font_single_size_sp',
        'lw_extensions_seo_functions_switch',
        'lw_extensions_mail_form_switch_all',
        'lw_extensions_comment_functions_switch',
        'notification_paid_features',
        // ヘッダー・フッターのパターン（ダッシュボードの小窓で保存したときも、ここを通る）
        'header_set_ptn_df', 'footer_set_ptn_df',
        // 会員限定ページ設定（Lw_theme_mod_set() で読むものだけ。一時停止・ログアウト・写真 PDF を守るは get_theme_mod() で直接読む）
        'lw_membership_login_ptn', 'lw_membership_keep_post_fv', 'lw_membership_lock_admin',
        'lw_membership_register_switch', 'lw_membership_register_page', 'lw_membership_register_ptn',
        'lw_membership_register_role', 'lw_membership_register_name', 'lw_membership_register_login',
        'lw_membership_register_profile', 'lw_membership_register_consent', 'lw_membership_register_consent_text',
        'lw_pr_notice_switch', 'lw_pr_notice_text', 'lw_pr_notice_ptn',
        'lw_pr_notice_bg_color', 'lw_pr_notice_text_color', 'lw_pr_notice_align'
    ];

    foreach ($common_theme_mod_keys as $key) {
        wp_cache_delete('lw_theme_mod_' . $key, 'lw_theme_mods');
    }

    // CSS変数とフォント設定のトランジェントキャッシュを削除
    lw_clear_css_transients();
}
add_action('customize_save_after', 'lw_clear_theme_mods_cache');

// CSS変数とフォント設定のトランジェントキャッシュを削除する関数
function lw_clear_css_transients() {
    global $wpdb;

    // lw_css_vars_* と lw_font_sets_* のトランジェントを削除
    $wpdb->query(
        "DELETE FROM {$wpdb->options}
         WHERE option_name LIKE '_transient_lw_css_vars_%'
            OR option_name LIKE '_transient_timeout_lw_css_vars_%'
            OR option_name LIKE '_transient_lw_font_sets_%'
            OR option_name LIKE '_transient_timeout_lw_font_sets_%'"
    );
}

if ( ! defined( 'LW_EXPANSION_BASE' ) ) {
	define( 'LW_EXPANSION_BASE', (bool) get_option( 'lw_expansion_base_functions' ) );
}
//membership
if(LW_EXPANSION_BASE){
    get_template_part('./functions/membership/index');
}
function lw_premium_info_link(){
    return  "https://lite-word.com/yuryo-plan/";
}
get_template_part('./functions/template_redirect');//redirect
get_template_part('./functions/wp_base_set');//WordPress基本設定
get_template_part('./functions/lw_template_management/index');
get_template_part('./functions/menu');//ナビゲーションメニュー
get_template_part('./functions/widget/index');//ウィジェット
get_template_part('./functions/disable-emoji');//絵文字を有効にする
get_template_part('./functions/user_data/index');//ユーザー設定
get_template_part('./functions/settings_save_guard');//設定画面の保存の確かめ（nonce と権限。Lw_theme_mod_* / Lw_opt_* が使う）
get_template_part('./functions/customizer/index');//カスタマイザー
get_template_part('./functions/css_js_set/index');//CSSとJS読み込み
get_template_part('./functions/title_put');//fvタイトルなどの情報取得
get_template_part('./functions/lazy_loading');//画像の遅延読み込み
get_template_part('./functions/lw_premium_login/setup');//ショップURL設定
get_template_part('./functions/lw_premium_login/popup');//ショップログインポップアップ
// PHP が古いときの警告（ログインの処理は is_admin() が false なので、is_admin() の外で読む必要がある）
get_template_part('./functions/php_version_notice/index');
// AIシステム（REST APIを使用するため、is_admin()の外で読み込む必要がある）
get_template_part('./functions/lw_ai_system/index');
// AIチャットサポート（ダッシュボードポップアップ + REST APIプロキシ）
get_template_part('./functions/lw_ai_chat/index');
// カテゴリーの色（REST APIにカテゴリー色を乗せるため、is_admin()の外で読み込む必要がある）
get_template_part('./functions/category_set/category_color');

if(is_admin()){
    get_template_part('./functions/noscript_message');//JSを利用していない場合のメッセージ
    // get_template_part('./functions/lw_setting/index');//ページテンプレセッティング関係
    get_template_part('./functions/category_set/category_edit');//カテゴリーの編集画面
    get_template_part('./functions/category_set/category_common_edit');//カテゴリー共通設定
    get_template_part('./functions/dashboard_top/index');//ダッシュボートTOPのページの見た目など
    get_template_part('./functions/manual/index');//マニュアルページ
}
// テーマアップデート: 管理画面に加え WP-CLI（wp theme update）でも更新フックを登録する。
// is_admin() は WP-CLI で false のため、これを外に出さないと `wp theme update` が更新を検知できない。
if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
    get_template_part('./functions/theme_update');//テーマアップデート
}
// リンク一覧・リンク切れチェック（管理画面のみ／プレミアム限定。可否は lw_link_list_can_use()）
if ( is_admin() ) {
    get_template_part('./functions/lw_broken_link_check/index');
}
// マークダウンを貼って記事にする（投稿・固定ページの編集画面のみ）
if ( is_admin() ) {
    get_template_part('./functions/lw_markdown_paste/index');
}
$notification_paid_features = Lw_theme_mod_set("notification_paid_features", "on");
if($notification_paid_features == "on"){
    get_template_part('./functions/lw_template_management/lw_check_trial_popup');//無料体験
}
//SEO
$lw_seo_functions = Lw_theme_mod_set("lw_extensions_seo_functions_switch", "off");
if($lw_seo_functions === "on" && LW_EXPANSION_BASE){
    get_template_part('./functions/301_redirect');
    get_template_part('./functions/seo/index');
    get_template_part('./functions/seo/head_put');
    
    // クラスファイルは常に読み込む（cronやAPI経由でも必要）
    require_once get_template_directory() . '/functions/seo/sitemap_control_functions.php';
    if(defined( 'LW_HAS_SUBSCRIPTION' ) && LW_HAS_SUBSCRIPTION === true){
        require_once get_template_directory() . '/functions/seo/sitemap_settings_class.php';
        require_once get_template_directory() . '/functions/seo/sitemap_exclude.php';
        
        // Ajax処理はwp_ajax_アクションで自動的に管理画面のみで実行される
        require_once get_template_directory() . '/functions/seo/sitemap_ajax_hooks.php';
    }
}
get_template_part('./functions/seo/google');//Google アクセス解析系
get_template_part('./functions/seo/affiliate_click');//広告リンクのクリック計測
if(defined( 'LW_HAS_SUBSCRIPTION' ) && LW_HAS_SUBSCRIPTION === true){
    get_template_part('./functions/json-ld/index');//JSON-LD（管理画面でもプレビュー表示のため読み込む）
}
//mail_form
$mail_form_switch_all = Lw_theme_mod_set("lw_extensions_mail_form_switch_all", "on");
if($mail_form_switch_all === "on"){
    get_template_part('./functions/mail_form/index');
}
//追従CTA(ptn_11)のメール登録受付。mail_formのON/OFFに関係なく通知メールが届くよう独立させている
get_template_part('./functions/follow_bottom_cta_lead/index');
$lw_comment_functions = Lw_theme_mod_set("lw_extensions_comment_functions_switch", "off");
if($lw_comment_functions === "on" && LW_EXPANSION_BASE){
    get_template_part('./functions/comment/index');//コメント機能
} else {
    get_template_part('./functions/comment/disable');//コメント完全無効化（REST API・XML-RPC含む）
}
get_template_part('./functions/custom_post/index');//カスタム投稿タイプ系
get_template_part('./functions/front_page_setting');//フロントページ設定API
get_template_part('./functions/save_template');//テンプレートの保存
get_template_part('./functions/share_buttons');//シェアボタン
get_template_part('./functions/breadcrumb');//パンくずリスト
get_template_part('./functions/lw_my_parts/index');//LWマイパーツ
get_template_part('./functions/lw_page_template_insert/index');//LWページテンプレート挿入
get_template_part('./functions/custom_bloc_insert_system/index');//custom_bloc_insert_system
get_template_part('./functions/page-setting-wizard/index');//page-setting-wizard
get_template_part('./functions/code_page/index');//コーディング専用 完全白紙のページ
get_template_part('./functions/lw_block_link_resolver/index');//ブロックのリンク先を固定ページID・カテゴリーIDから引き直す

//ショップURL
function lw_shop_url(){
    return  "https://shop.lite-word.com//user_login?my_home=".home_url();//本番用
}
//カスタムブロック
include( get_theme_file_path('/my-blocks/block-registration/register-wdl-block.php'));
get_template_part('./my-blocks/block-registration/block_category_set');
//jsにパスを通す
function rw_localize_theme_settings() {
    static $already_output = false;
    if ($already_output) {
        return;
    }
    $already_output = true;
    ?>
    <script>
        var MyThemeSettings = {
            themeUrl: '<?php echo esc_js(get_template_directory_uri()); ?>',
            homeUrl: '<?php echo esc_js(home_url()); ?>',
            theme_Url: '<?php echo esc_js(get_template_directory_uri()); ?>',
            home_Url: '<?php echo esc_js(home_url()); ?>',
        };
    </script>
    <?php
}
// フロントエンド用の設定を wp_head に渡す
add_action('wp_head', 'rw_localize_theme_settings');
// 管理画面用の設定を渡す
add_action('admin_head', 'rw_localize_theme_settings');
if(is_admin()){
    //カウントダウンタイマーのエディター用スクリプト
    get_template_part( "templates/deadline_setting/editor" );
    //管理画面の通知
    get_template_part('./functions/admin_notices/index');
}
//register_block_style
get_template_part('./functions/register_block_style/index');
//ブロッククリーンアップ（テーマ更新時に古いブロックを削除）
get_template_part('./functions/block_cleanup');
//その他関数
get_template_part('./functions/various_functions');
// ウーコマースのサポート宣言
add_action('after_setup_theme', 'woocommerce_support');
function woocommerce_support() {
  if (class_exists('WooCommerce')) {
    add_theme_support('woocommerce');
  }
}
//Mixed Contentエラーを防ぐ（httpsのページの場合のエラーです）-----------------------------------------------------
// ⚠️ 置換は「自サイトのホスト」に限定すること。本文中の http:// を無条件に置換すると、
//    HTTPS非対応の外部サイトへのリンクが必ず切れる（2026-08-21 修正）
function force_https_for_media($content) {
    if (!is_ssl() || !is_string($content) || strpos($content, 'http://') === false) {
        return $content;
    }
    $host = parse_url(home_url(), PHP_URL_HOST);
    if (empty($host)) {
        return $content;
    }
    $hosts = array($host);
    if (strpos($host, 'www.') === 0) {
        $hosts[] = substr($host, 4);   // www あり設定 → www なしの書き方も救う
    } else {
        $hosts[] = 'www.' . $host;     // www なし設定 → www ありの書き方も救う
    }
    foreach (array_unique($hosts) as $h) {
        $content = str_replace('http://' . $h, 'https://' . $h, $content);
    }
    return $content;
}
add_filter('the_content', 'force_https_for_media'); // 投稿やページのコンテンツに適用
add_filter('wp_get_attachment_url', 'force_https_for_media'); // メディアのURLにも適用
add_filter('widget_text', 'force_https_for_media'); // ウィジェット内のテキストにも適用

// テーマ切り替え後に指定のURLへリダイレクトする -----------------------------------------------------
function redirect_after_theme_switch_js() {
    // 現在のページがテーマ切り替え画面の場合にのみスクリプトを追加
    if (isset($_GET['activated']) && is_admin()) {
        ?>
        <script>
            // テーマ切り替え後に指定のURLへリダイレクト
            window.location.href = "<?php echo admin_url(); ?>";
        </script>
        <?php
    }
}
add_action('admin_notices', 'redirect_after_theme_switch_js');
