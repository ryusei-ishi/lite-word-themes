<?php
if (!defined('ABSPATH')) exit;
// インプット用関数
function customize_set($items, $set, $sec = "", $wp_customize = "") {
    if (is_customize_preview()) {
        foreach ($items as $controls) {
            foreach ($controls as $control) {
                // コントロールID
                $set_in      = $set . '_' . $control[1];
                $label       = !empty($control[2]) ? $control[2] : "";
                $description = !empty($control[3]) ? $control[3] : "";
                // 出し分け（'show_when' => [ 同じ区切りの欄の名前 => 出すときの値の並び ]）。無い欄は今までどおり、いつも出す
                $active_callback = lw_customize_show_when_callback( $set, isset( $control['show_when'] ) ? $control['show_when'] : null );
                $callback_args   = $active_callback ? [ 'active_callback' => $active_callback ] : [];

                // ----------------------------------------
                // 共通の Setting を追加（必要なら sanitize_callback を入れる）
                // ----------------------------------------
                $wp_customize->add_setting( $set_in );

                // ----------------------------------------
                // Control の種類ごとに分岐
                // ----------------------------------------
                switch ( $control[0] ) {
                    /* ───────── テキスト系・標準HTML5入力タイプ ───────── */
                    case 'text':
                    case 'textarea':
                    case 'select':
                    case 'icon_select':
                    case 'radio':
                    case 'range':
                    case 'date':
                    case 'email':
                    case 'tel':
                    case 'search':
                    case 'password':
                    case 'url':
                    case 'number':
                    case 'time':
                        $control_type = $control[0];
                        $choices      = isset( $control[4] ) ? $control[4] : [];

                        // number と range の場合は追加の属性を設定可能
                        $input_attrs = [];
                        if ( in_array( $control_type, ['number', 'range'] ) ) {
                            // 第5引数に min, 第6引数に max, 第7引数に step を設定可能
                            if ( isset( $control[5] ) ) $input_attrs['min'] = $control[5];
                            if ( isset( $control[6] ) ) $input_attrs['max'] = $control[6];
                            if ( isset( $control[7] ) ) $input_attrs['step'] = $control[7];
                        }

                        // icon_select は素の select と同じ WP_Customize_Control
                        // （WPコアは select に input_attrs を出力しないため、クラス名では渡せない）。
                        // IDを登録しておき、JS側は #customize-control-<ID> を目印に絵付き
                        // ポップアップを着せ替える。
                        if ( $control_type === 'icon_select' ) {
                            $control_type = 'select';
                            lw_icon_picker_control_ids( $set_in );
                            lw_icon_picker_used_keys( array_keys( $choices ) );
                        }

                        add_custom_control(
                            $wp_customize,
                            $set_in,
                            $sec,
                            $label,
                            $description,
                            $control_type,
                            $choices,
                            $input_attrs,
                            $active_callback
                        );
                        break;

                    /* ───────── 画像アップロード ───────── */
                    case 'img':
                        $wp_customize->add_control(
                            new WP_Customize_Image_Control(
                                $wp_customize,
                                $set_in,
                                [
                                    'section'     => $sec,
                                    'settings'    => $set_in,
                                    'label'       => $label,
                                    'description' => $description,
                                ] + $callback_args
                            )
                        );
                        break;

                    /* ───────── カラーピッカー ───────── */
                    case 'color':
                        $wp_customize->add_control(
                            new WP_Customize_Color_Control(
                                $wp_customize,
                                $set_in,
                                [
                                    'section'     => $sec,
                                    'settings'    => $set_in,
                                    'label'       => $label,
                                    'description' => $description,
                                ] + $callback_args
                            )
                        );
                        break;

                    /* ───────── コードエディタ ───────── */
                    case 'code':
                        $wp_customize->add_control(
                            new WP_Customize_Code_Editor_Control(
                                $wp_customize,
                                $set_in,
                                [
                                    'section'     => $sec,
                                    'settings'    => $set_in,
                                    'label'       => $label,
                                    'description' => $description,
                                ]
                            )
                        );
                        break;
                }
            }
        }
    }
}


function add_custom_control($wp_customize, $set_in, $sec, $label, $description, $type, $choices = [], $input_attrs = [], $active_callback = null) {
    $control_settings = [
        'section' => $sec,
        'settings' => $set_in,
        'label' => $label,
        'description' => $description,
        'type' => $type,
    ];

    // 出し分け（customize_set() の 'show_when'）があるときだけ付ける
    if (is_callable($active_callback)) {
        $control_settings['active_callback'] = $active_callback;
    }

    // choicesが必要なタイプの場合のみ追加
    if (!empty($choices)) {
        $control_settings['choices'] = $choices;
    }

    // input_attrsが設定されている場合は追加（number, rangeなど用）
    if (!empty($input_attrs)) {
        $control_settings['input_attrs'] = $input_attrs;
    }

    $wp_customize->add_control(new WP_Customize_Control($wp_customize, $set_in, $control_settings));
}

// customize_set() の欄に付ける出し分け（2026-11-27・決定#3899）。
// $show_when は [ 同じ区切りの欄の名前 => 出すときの値の並び ]。今の値（保存された値か、見本が使ったはじめの値。
// lw_customizer_effective_value()・customizer/default_values.php）が並びに無いときは出さない。今の値が分からないときは出す（前と同じ）
function lw_customize_show_when_callback($set, $show_when) {
    if (empty($show_when) || !is_array($show_when)) {
        return null;
    }
    return function () use ($set, $show_when) {
        if (!function_exists('lw_customizer_effective_value')) {
            return true;
        }
        foreach ($show_when as $suffix => $allowed) {
            $value = lw_customizer_effective_value($set . '_' . $suffix);
            if ($value === null) {
                continue;
            }
            if (!in_array($value, (array) $allowed, true)) {
                return false;
            }
        }
        return true;
    };
}
//最大幅
function ctm_max_width_arr() {
    $options = [];
    $number = 1440;
    $options = $options + array("" => "未選択"); 
    $options = $options + array("100%" => "横幅100%");
    // 既存のループでピクセル単位のmax-widthを追加
    for ($i = 0; $i < 100; $i++) { 
        $options = $options + array("$number"."px" => $number."px"); 
        $number = $number - 8;
    }
    return $options;
}
// カスタマイザーselect_arr
function ctm_switch_array($df_text="未選択"){
    return [
        "" => "$df_text",
        "on" => "ON",
        "off" => "OFF",
    ];
}

function ctm_switch_array_2(){
    return [
        "on" => "表示する",
        "off" => "表示しない",
    ];
}
//シンプルにパターンのみ
function lw_ptn_arr($df_text="未選択", $max=2){
    $ptn_arr = [
        "" => "$df_text",
    ];
    $ptn_arr["none"] = "非表示";
    for ($i=1; $i <= $max; $i++) { 
        $ptn_arr["ptn_{$i}"] = "パターン{$i}";
    }
    return $ptn_arr;
}

//ヘッダー
/**
 * プレミアム限定のヘッダーのパターン（キー → 選択肢の表示）。ここが唯一の一覧（2026-11-07・パターン7から）。
 * 選択肢・表示・カスタマイザーの設定欄・初期設定ウィザードは pattern_registry.php の関数を通してここを読む。
 * 注意: 選択肢から隠すだけでは足りない（ウィザードの保存や固定ページのメタからも入る）。表示するときにも確かめる。
 */
function lw_header_premium_pattern_labels() {
    return [
        'ptn_7' => 'ヘッダーパターン7（浮遊カプセル）',
        'ptn_8' => 'ヘッダーパターン8（ショップ・検索とカート）',
        'ptn_9' => 'ヘッダーパターン9（受付案内と予約）',
        'ptn_10' => 'ヘッダーパターン10（斜めカットCTA）',
    ];
}
// プレミアム（有料・14日試用を含む）かどうか
function lw_header_has_premium() {
    return defined('LW_HAS_SUBSCRIPTION') && LW_HAS_SUBSCRIPTION === true;
}
/**
 * 表示してよいヘッダーのパターンを返す。
 * プレミアム限定のパターンが選ばれていても、契約が無ければパターン1にする（ヘッダーを消さない）。
 * templates/header/index.php と functions/css_js_set/front.php の両方から呼ぶ（テンプレートと CSS をそろえるため）。
 */
function lw_header_renderable_ptn($ptn) {
    return lw_part_renderable_ptn('header', $ptn);
}
// 選択肢はテンプレートのフォルダから作る（pattern_registry.php。ヘッダー4は特定テンプレート・プレミアム限定は契約があるときだけ）
function header_ptn_arr() {
    return lw_part_ptn_arr('header', 'ヘッダー');
}
function drawer_ptn_arr(){
    $drawer_ptn_arr = [
        '' => '未選択',
        'ptn_1' => 'ドロワーパターン1（デフォルト）',
        'none' => '非表示',
    ];
    return $drawer_ptn_arr;
}
// 選択肢はテンプレートのフォルダから作る（pattern_registry.php。フッター3は特定テンプレートだけ）
function footer_ptn_arr() {
    return lw_part_ptn_arr('footer', 'フッター');
}

/**
 * 追従CTAのパターンの一覧（2026-11-07）。名前・プレミアム限定か・説明を、ここ1か所に書く。
 * 新しいパターンは、ここに1つ足せば次の全部に効く（ほかの場所に番号を書き足さない）:
 *  - 選択肢 follow_bottom_cta_arr()（カスタマイザー・固定ページの「追従CTA設定」・【LW】追従CTA ウィジェット）
 *  - 表示してよいかの確かめ lw_follow_bottom_cta_is_renderable()（プレミアム限定は、契約が無いと何も出さない）
 *  - カスタマイザーの各パターンの設定欄の読み込み lw_customizer_load_follow_bottom_cta_settings()
 *  - 設定欄の「完成イメージ」の題と説明 lw_follow_bottom_cta_preview_meta()（画像は functions/customizer/follow_bottom_cta/preview/ptn_N.png）
 * 選択肢の名前は「追従CTAパターンN（name）」になる。並びはこの表の順。
 * 🚨 premium を true にし忘れると、契約の無いサイトでも選べて表示される（課金を通らない）。新しいパターンは true が既定。
 */
function lw_follow_bottom_cta_patterns(){
    return [
        'ptn_1' => [
            'name'    => 'シンプル型',
            'premium' => false,
            'desc'    => '中央に並んだボタン1〜2個だけのシンプルな追従バー。業種を選ばず使える基本形。',
        ],
        'ptn_2' => [
            'name'    => '士業・クリニック型',
            'premium' => false,
            'desc'    => 'ロゴ・特徴バッジ・電話番号・ボタンを並べた横長バー（スマホは2つのタブ風ボタン）。実績や強みを一緒に見せたい士業・クリニック向け。',
        ],
        'ptn_3' => [
            'name'    => 'ミニマル・フローティングピル型',
            'premium' => true,
            'desc'    => '「オンラインで相談受付中」のような一言＋丸いボタンだけの控えめな1個だけのフローティングボタン。常時出しても邪魔になりにくい。',
        ],
        'ptn_4' => [
            'name'    => '価格訴求・EC型',
            'premium' => true,
            'desc'    => '「¥980/月・今なら初月無料」のような価格情報＋申込ボタン。料金プランやEC商品の購入導線向け。',
        ],
        'ptn_5' => [
            'name'    => '営業時間・受付状況型',
            'premium' => true,
            'desc'    => '「只今受付中」などの受付状況・営業時間＋電話・LINEボタン。実店舗への即時問い合わせ向け。',
        ],
        'ptn_6' => [
            'name'    => '期間限定・キャンペーン訴求型',
            'premium' => true,
            'desc'    => '「今だけ・初回限定50%OFF」のような期間限定の訴求＋詳細ボタン。キャンペーン告知向け。',
        ],
        'ptn_7' => [
            'name'    => 'チャット風フローティング展開型',
            'premium' => true,
            'desc'    => '右下のチャット風ボタン。クリックで開閉する。問い合わせのハードルを下げたいサイト向け。',
        ],
        'ptn_8' => [
            'name'    => '左右2分割・振り分け型',
            'premium' => true,
            'desc'    => '画面下を2色で左右に分け、「はじめての方／在校生の方」のように訪問者を属性で振り分ける。会員制サイト・スクール向け。',
        ],
        'ptn_9' => [
            'name'    => '読了率連動・スクロールバー型',
            'premium' => true,
            'desc'    => 'スクロール量に応じて進捗バーが伸びる＋「続きが気になる方へ」ボタン。読了率の高いコラム・オウンドメディア向け。',
        ],
        'ptn_10' => [
            'name'    => '信頼・実績訴求型',
            'premium' => true,
            'desc'    => '星評価やレビュー数・利用者数などの実績＋ボタン。信頼を数字で見せたいサイト向け。',
        ],
        'ptn_11' => [
            'name'    => 'フォーム埋め込み・リード獲得型',
            'premium' => true,
            'desc'    => 'メールアドレス入力欄がその場にあり、送信するとお知らせメール通知＋管理画面の一覧に記録される。資料請求・メルマガ登録の獲得向け（プレミアム限定）。',
        ],
        'ptn_12' => [
            'name'    => 'アコーディオン開閉・多チャンネル型',
            'premium' => true,
            'desc'    => '「お問い合わせ方法を見る」で開閉し、電話・LINE・メールなど複数の問い合わせ手段をまとめて表示。窓口を複数持つサイト向け。',
        ],
    ];
}
// 選択肢の名前（例: 追従CTAパターン3（ミニマル・フローティングピル型））。表に無いパターンは空
function lw_follow_bottom_cta_pattern_label($ptn){
    $patterns = lw_follow_bottom_cta_patterns();
    if(!isset($patterns[$ptn])){
        return '';
    }
    return '追従CTAパターン' . substr($ptn, 4) . '（' . $patterns[$ptn]['name'] . '）';
}
// プレミアム限定のパターン（キー → 選択肢の名前）。表の premium から作る
function lw_follow_bottom_cta_premium_pattern_labels(){
    $labels = [];
    foreach(lw_follow_bottom_cta_patterns() as $ptn => $pattern){
        if(!empty($pattern['premium'])){
            $labels[$ptn] = lw_follow_bottom_cta_pattern_label($ptn);
        }
    }
    return $labels;
}
function lw_follow_bottom_cta_premium_ptns(){
    return array_keys(lw_follow_bottom_cta_premium_pattern_labels());
}
// 選択肢（未選択・表の順のパターン・非表示）。プレミアム限定のパターンは契約があるときだけ並べる
function follow_bottom_cta_arr(){
    $has_premium = defined('LW_HAS_SUBSCRIPTION') && LW_HAS_SUBSCRIPTION === true;
    $follow_bottom_cta_arr = [
        '' => '未選択',
    ];
    foreach(lw_follow_bottom_cta_patterns() as $ptn => $pattern){
        if(!empty($pattern['premium']) && !$has_premium){
            continue;
        }
        $follow_bottom_cta_arr[$ptn] = lw_follow_bottom_cta_pattern_label($ptn);
    }
    $follow_bottom_cta_arr['none'] = '非表示';
    return $follow_bottom_cta_arr;
}
// カスタマイザーの各パターンの設定欄（functions/customizer/follow_bottom_cta/ptn_N_set.php）を、表の順に読む。
// 契約が無いサイトでも、プレミアム限定のパターンの設定欄は読む（2026-11-07 より前と同じ動き。選択肢には出ない）
function lw_customizer_load_follow_bottom_cta_settings(){
    foreach(array_keys(lw_follow_bottom_cta_patterns()) as $ptn){
        get_template_part("./functions/customizer/follow_bottom_cta/{$ptn}_set");
    }
}
/**
 * 追従CTAのパターンを解決する（サイト全体設定→投稿タイプ別設定→固定ページ個別上書きの順）。
 * templates/follow_bottom_cta/index.php と 追従CTAウィジェット（functions/widget/item/follow_bottom_cta.php）の
 * 両方から呼ばれる共通処理（2026-09-04・ウィジェット追加時に index.php から抽出）。
 */
function lw_resolve_follow_bottom_cta_ptn(){
    $ptn_switch = Lw_theme_mod_set("follow_bottom_cta_set_ptn_df","none");
    // 🚨 固定ページ個別上書き(投稿メタ)は「そのページ・その投稿を見ているとき」だけ参照する。
    //    is_page()/is_single() の外（検索結果・アーカイブ・404等）で参照すると、
    //    メインクエリ先頭の投稿がたまたま個別設定を持つページだった場合に、
    //    無関係なページの設定が漏れて適用されてしまう（2026-09-04レビューで発見）。
    if(is_page()){
        $ptn_switch = Lw_theme_mod_set("follow_bottom_cta_set_ptn_page", $ptn_switch);
        $ptn_switch = Lw_put_text("follow_bottom_cta_ptn", $ptn_switch);
    }
    else if(is_single()){
        $ptn_switch = Lw_theme_mod_set("follow_bottom_cta_set_ptn_post", $ptn_switch);
        $ptn_switch = Lw_put_text("follow_bottom_cta_ptn", $ptn_switch);
    }
    else if(is_archive()){
        $ptn_switch = Lw_theme_mod_set("follow_bottom_cta_set_ptn_archive", $ptn_switch);
    }
    return $ptn_switch;
}
/**
 * 追従CTAのパターンが実際に描画してよい値かどうかを判定する。
 * 🚨 follow_bottom_cta_ptn は固定ページ個別設定の投稿メタ経由でも書き込める
 *    （functions/custom_post/page.php、sanitize_text_field() のみで中身は未検証）ため、
 *    既知のパターン名以外を get_template_part() に渡すとパストラバーサルの入力になり得る
 *    （2026-09-04セキュリティレビューで指摘）。ここで一元的にホワイトリスト検証する。
 *
 * @param string $ptn
 * @return bool
 */
function lw_follow_bottom_cta_is_renderable($ptn){
    if(empty($ptn) || $ptn === "none"){
        return false;
    }
    if(in_array($ptn, lw_follow_bottom_cta_premium_ptns(), true) && !(defined('LW_HAS_SUBSCRIPTION') && LW_HAS_SUBSCRIPTION === true)){
        return false;
    }
    $known_ptns = array_diff(array_keys(follow_bottom_cta_arr()), ['', 'none']);
    if(!in_array($ptn, $known_ptns, true)){
        return false;
    }
    return true;
}
/**
 * 追従CTAを1リクエストにつき最大1回だけ描画する。
 * 🚨 サイト全体設定・固定ページ個別設定・追従CTAウィジェットなど、複数の指定経路が
 *    同時に有効でも .follow_bottom_cta が重複して出ないようにするガード（static変数）。
 *    scroll連動の表示切替スクリプトは querySelector（単数）で1つ目しか拾わないため、
 *    2つ以上出すと片方が永久に opacity:0 のまま残る事故になる。
 * 描画できない値（none・空・プレミアム限定パターンでサブスク無効・未知の値）のときは
 * 何もしない（false を返す）。
 *
 * @param string $ptn follow_bottom_cta_arr() のキー（例: "ptn_5", "none"）
 * @return bool 実際に描画したら true
 */
function lw_render_follow_bottom_cta_once($ptn){
    static $rendered = false;
    if($rendered || !lw_follow_bottom_cta_is_renderable($ptn)){
        return false;
    }
    get_template_part("./templates/follow_bottom_cta/{$ptn}/index");
    ?>
    <script>
    'use strict';
    {
        // ページのスクロールイベント
        window.addEventListener('scroll', () => {
            const followCta = document.querySelector('.follow_bottom_cta');
            if (!followCta) return; // .follow_bottom_ctaが存在しない場合は処理を終了

            const scrollY = window.scrollY; // 現在のスクロール位置
            const scrollHeight = document.documentElement.scrollHeight; // ページ全体の高さ
            const clientHeight = document.documentElement.clientHeight; // ウィンドウの高さ

            // トップから200px下で .true を付与
            if (scrollY > 200) {
                followCta.classList.add('true');
            } else {
                followCta.classList.remove('true');
            }

            // 一番下から100px以内で .true を削除
            if (scrollY + clientHeight >= scrollHeight - 100) {
                followCta.classList.remove('true');
            }
        });
    }
    </script>
    <?php
    $rendered = true;
    return true;
}

/* ==========================================================
 * サイドの追従SNSリンク（画面の左右中央に張り付くSNSフォローバー）
 * ------------------------------------------------------------
 * 追従CTA（follow_bottom_cta_*）と同じ設計。全パターンがプレミア限定
 * （2026-09-04 Ryuichi指示）なので follow_bottom_cta_arr() と違い、
 * 無料の下地パターンは無い＝非サブスクでは「非表示」以外選べない。
 * ======================================================= */
function lw_side_follow_sns_premium_pattern_labels(){
    return [
        'ptn_1' => 'サイドSNSパターン1（シンプル型）',
        'ptn_2' => 'サイドSNSパターン2（ラベル付き型）',
        'ptn_3' => 'サイドSNSパターン3（タブ展開型）',
        'ptn_4' => 'サイドSNSパターン4（フローティングボタン型）',
    ];
}
function lw_side_follow_sns_premium_ptns(){
    return array_keys(lw_side_follow_sns_premium_pattern_labels());
}
function side_follow_sns_arr(){
    $arr = [
        '' => '未選択',
    ];
    if (defined('LW_HAS_SUBSCRIPTION') && LW_HAS_SUBSCRIPTION === true) {
        $arr += lw_side_follow_sns_premium_pattern_labels();
    }
    $arr['none'] = '非表示';
    return $arr;
}
function lw_side_follow_sns_is_renderable($ptn){
    if(empty($ptn) || $ptn === "none"){
        return false;
    }
    if(in_array($ptn, lw_side_follow_sns_premium_ptns(), true) && !(defined('LW_HAS_SUBSCRIPTION') && LW_HAS_SUBSCRIPTION === true)){
        return false;
    }
    $known_ptns = array_diff(array_keys(side_follow_sns_arr()), ['', 'none']);
    if(!in_array($ptn, $known_ptns, true)){
        return false;
    }
    return true;
}
/**
 * サイド追従SNSリンクのアイコン+リンク一覧を描画する共通処理。
 * ctm_sns_icon_set_custom_arr() がカスタマイザーに登録するのと同じキー
 * （{$set_id}_sns_{i}_icon / _link / _switch）を読む。アイコン未選択・
 * リンク未入力の枠は描画しない（死んだリンクを出さないため）。
 *
 * @param string $set_id        例: "side_follow_sns_ptn_1_set"
 * @param int    $number_of_items
 * @param bool   $show_label    true でアイコンの下に短いラベルを添える（ラベル付き型用）
 */
function lw_side_follow_sns_render_icons($set_id, $number_of_items, $show_label = false){
    if(Lw_theme_mod_set("{$set_id}_sns_switch", "on") === "off"){
        return;
    }
    $labels = lw_side_follow_sns_short_labels();
    for ($i = 1; $i <= $number_of_items; $i++) {
        $icon = Lw_theme_mod_set("{$set_id}_sns_{$i}_icon", "");
        $link = Lw_theme_mod_set("{$set_id}_sns_{$i}_link", "");
        if(empty($icon) || $icon === "none" || empty($link)){
            continue;
        }
        // 行き先はフッターの SNS と同じ形にする（lw_sns_link_href()・2.7.1）。前は esc_url() だけで、
        // メールの印にメールアドレスだけを入れると「http://info@…」になって開かず、line:// などは空の行き先になっていた。
        // 出せない行き先（javascript: など）の印は、行き先が無いのと同じなので出さない
        $href = lw_sns_link_href($icon, $link);
        if($href === ""){
            continue;
        }
        ?>
        <li>
            <a href="<?=$href?>" <?=new_tab()?>>
                <?php get_template_part('assets/image/icon/'.$icon); ?>
                <?php if($show_label && !empty($labels[$icon])): ?>
                <span class="side_follow_sns__label"><?=esc_html($labels[$icon])?></span>
                <?php endif; ?>
            </a>
        </li>
        <?php
    }
}
/**
 * サイド追従SNSリンクを1リクエストにつき最大1回だけ描画する
 * （lw_render_follow_bottom_cta_once() と同じ二重描画ガード）。
 */
function lw_render_side_follow_sns_once(){
    static $rendered = false;
    $ptn = Lw_theme_mod_set("side_follow_sns_set_ptn_df", "none");
    if($rendered || !lw_side_follow_sns_is_renderable($ptn)){
        return false;
    }
    wp_enqueue_style('side_follow_sns_common_style', get_template_directory_uri() . '/templates/side_follow_sns/common.css', array(), css_version(), 'all');
    get_template_part("./templates/side_follow_sns/{$ptn}/index");
    $rendered = true;
    return true;
}

function ctm_heading_arr(){
    $heading_arr = [
        '' => '未指定',
        'normal' => '通常',
        'color_main' => 'メインカラー',
        'bold' => '太字',
        'underline' => '下線',
        'underline_short' => '短い下線',
        'underline_dotted' => '下線（点線）',
        'underline_dashed' => '下線（破線）',
        'underline_double' => '下線（二重線）',
        'left_line_thick' => '左線（太い）',
        'left_line_thin' => '左線（細い）',
        'border' => '囲み線',
        'border_round' => '囲み線（角丸）',
        'border_dashed' => '囲み破線',
        'border_dashed_round' => '囲み破線（角丸）',
        'border_double' => '囲み二重線',
        'border_double_round' => '囲み二重線（角丸）',
        'top_bottom_line' => '上下線',
        'top_bottom_line_dotted' => '上下線（点線）',
        'top_bottom_line_dashed' => '上下線（破線）',
        'top_bottom_line_double' => '上下線（二重線）',
        'bg_color' => '背景色',
        'bg_color_mini' => '背景色（小）',
        'bg_color_transparency' => '背景色（透過）',
        'bg_color_transparency_left_line_thick' => '背景色（透過）+ 左線（太い）',
        'left_square_s' => '左角四角（小）',
        'left_square_l' => '左角四角（大）',
    ];
    return $heading_arr;
}
function ctm_sns_icon_arr(){
    $sns_icon_arr = [
        '' => '未選択',
        'none' => '表示しない',
        'note' => 'note',
        'threads' => 'Threads',
        'facebook' => 'facebook',
        'x' => 'x（旧Twitter）',
        'instagram' => 'instagram',
        'line' => 'line',
        'youtube' => 'youtube',
        'mail' => 'mail',
        'linkedin' => 'LinkedIn',
        'pinterest' => 'Pinterest',
        'pocket' => 'Pocket',
        'tumblr' => 'Tumblr',
        'reddit' => 'Reddit',
        'telegram' => 'Telegram',
        'whatsapp' => 'WhatsApp',
        'mastodon' => 'Mastodon',
        'tiktok' => 'TikTok',
        'hatena' => 'はてなブックマーク',
    ];
    return $sns_icon_arr;
}
/**
 * サイド追従SNSリンク用の短いラベル（アイコンの下に添える表示名）。
 * キーは ctm_sns_icon_arr() の選択肢と一致させる（ラベル型パターンで使用）。
 */
function lw_side_follow_sns_short_labels(){
    return [
        'note' => 'note', 'threads' => 'Threads', 'facebook' => 'Facebook', 'x' => 'X',
        'instagram' => 'Instagram', 'line' => 'LINE', 'youtube' => 'YouTube', 'mail' => 'Mail',
        'linkedin' => 'LinkedIn', 'pinterest' => 'Pinterest', 'pocket' => 'Pocket',
        'tumblr' => 'Tumblr', 'reddit' => 'Reddit', 'telegram' => 'Telegram',
        'whatsapp' => 'WhatsApp', 'mastodon' => 'Mastodon', 'tiktok' => 'TikTok', 'hatena' => 'はてな',
    ];
}
function ctm_cta_icon_arr(){
    $sns_icon_arr = [
        '' => '未選択',
        'none' => '表示しない',
        'mail' => 'mail',
        'tel' => 'tel',
        'pc' => 'pc',
        'download_1' => 'ダウンロード',
        'facebook' => 'facebook',
        'x' => 'x（旧Twitter）',
        'instagram' => 'Instagram',
        'line' => 'LINE',
        'youtube' => 'YouTube',
        'doctor' => '医者',
        'user' => 'ユーザー',
        'map' => 'マップ・アクセス',
        'turn-up'=>'アップ',
        'coins'=>'コイン',
        'comment'=>'コメント 01',
        'comments'=>'コメント 02',
        'comment-dots'=>'コメント 03',
        'message'=>'コメント 04',
        'home' => 'ホーム',
        'mobile' => 'スマホ',
        'alert' => 'お知らせ（ベル）',
        'copy' => 'コピー',
        'tooth' => '歯科（歯）',
        'note' => 'note',
        'threads' => 'Threads',
        'linkedin' => 'LinkedIn',
        'pinterest' => 'Pinterest',
        'pocket' => 'Pocket',
        'tumblr' => 'Tumblr',
        'reddit' => 'Reddit',
        'telegram' => 'Telegram',
        'whatsapp' => 'WhatsApp',
        'mastodon' => 'Mastodon',
        'tiktok' => 'TikTok',
        'hatena' => 'はてなブックマーク',
        'cart-shopping' => 'ショッピングカート',
        'bag-shopping' => 'ショッピングバッグ',
        'tags' => 'タグ',
        'gift' => 'プレゼント',
        'credit-card' => 'クレジットカード',
        'money-bill-wave' => 'お金',
        'receipt' => 'レシート',
        'store' => '店舗',
        'percent' => '割引・パーセント',
        'clock' => '時計',
        'calendar' => 'カレンダー',
        'calendar-days' => '日程',
        'calendar-check' => '予定確認',
        'hourglass-half' => '砂時計',
        'stopwatch' => 'ストップウォッチ',
        'business-time' => '営業時間',
        'location-dot' => '位置情報',
        'compass' => 'コンパス',
        'route' => 'ルート',
        'car' => '車',
        'car-side' => '車（横）',
        'bus' => 'バス',
        'train' => '電車',
        'plane' => '飛行機',
        'plane-departure' => '出発',
        'ship' => '船',
        'bicycle' => '自転車',
        'motorcycle' => 'バイク',
        'truck' => 'トラック',
        'taxi' => 'タクシー',
        'headset' => 'ヘッドセット',
        'video' => '動画',
        'microphone' => 'マイク',
        'share-nodes' => 'シェア',
        'paper-plane' => '送信',
        'inbox' => '受信箱',
        'rss' => 'RSS',
        'bullhorn' => 'お知らせ・拡声器',
        'mug-hot' => 'ホットドリンク',
        'utensils' => '食事',
        'pizza-slice' => 'ピザ',
        'cake-candles' => 'ケーキ',
        'wine-glass' => 'ワイン',
        'bread-slice' => 'パン',
        'ice-cream' => 'アイスクリーム',
        'apple-whole' => 'りんご',
        'carrot' => '野菜',
        'heart-pulse' => '健康・脈拍',
        'stethoscope' => '聴診器',
        'pills' => '薬',
        'spa' => 'スパ',
        'hand-holding-medical' => '医療サポート',
        'sun' => '太陽',
        'cloud' => '雲',
        'snowflake' => '雪',
        'leaf' => '葉っぱ',
        'tree' => '木',
        'mountain' => '山',
        'water' => '水',
        'fire' => '炎',
        'seedling' => '芽生え',
        'futbol' => 'サッカー',
        'dumbbell' => 'ダンベル',
        'music' => '音楽',
        'camera' => 'カメラ',
        'book' => '本',
        'book-open' => '開いた本',
        'paintbrush' => '絵筆',
        'gamepad' => 'ゲーム',
        'palette' => 'パレット',
        'film' => '映画',
        'laptop' => 'パソコン',
        'gear' => '設定・歯車',
        'wrench' => 'レンチ',
        'screwdriver-wrench' => '工具',
        'code' => 'コード',
        'database' => 'データベース',
        'wifi' => 'Wi-Fi',
        'server' => 'サーバー',
        'robot' => 'ロボット',
        'thumbs-up' => 'いいね',
        'face-smile' => '笑顔',
        'medal' => 'メダル',
        'trophy' => 'トロフィー',
        'award' => '表彰',
        'certificate' => '認定証',
        'crown' => '王冠',
        'star' => '星',
        'heart' => 'ハート',
        'lightbulb' => 'ひらめき',
        'lock' => '鍵（ロック）',
        'shield' => '安全・保護',
        'key' => '鍵',
        'user-shield' => 'セキュリティ',
        'file' => 'ファイル',
        'folder' => 'フォルダ',
        'print' => '印刷',
        'clipboard' => 'クリップボード',
        'pen' => 'ペン',
        'pen-to-square' => '編集',
        'signature' => 'サイン',
        'building' => 'ビル',
        'warehouse' => '倉庫',
        'school' => '学校',
        'hospital' => '病院',
        'church' => '教会',
        'industry' => '工場',
        'gem' => '宝石',
        'globe' => '地球',
        'paw' => '肉球',
        'recycle' => 'リサイクル',
        'umbrella' => '傘',
        'anchor' => '錨',
        'circle-check' => 'チェック',
        'circle-info' => '情報',
        'triangle-exclamation' => '注意',
        'circle-question' => '質問',
        'flag' => '旗',
        'bookmark' => 'ブックマーク',
        'magnifying-glass' => '検索',
        'filter' => '絞り込み',
        'list' => 'リスト',
        'thumbtack' => 'ピン留め',
        'users' => 'グループ・複数人',
        'child' => 'こども',
        'person-walking' => '歩く人',
        'handshake' => '握手',
        'people-group' => 'グループ',
        'chart-line' => 'グラフ（折れ線）',
        'chart-pie' => 'グラフ（円）',
        'piggy-bank' => '貯金箱',
        'sack-dollar' => '資金',
        'bolt' => 'スピード・雷',
        'box' => '荷物・箱',
        'truck-fast' => '配送',
        'shirt' => 'アパレル',
        'dog' => '犬',
        'cat' => '猫',
        'fish' => '魚',
        'couch' => 'ソファ・家具',
        'bath' => 'お風呂',
        'scissors' => 'はさみ・カット',
        'glasses' => 'メガネ',
        'gauge' => 'メーター・速度',
        'rocket' => 'ロケット・スタートアップ',
        'puzzle-piece' => 'パズル',
        'graduation-cap' => '卒業・教育',
        'chalkboard' => '黒板・講義',
        'microscope' => '顕微鏡',
        'flask' => '実験・研究',
        'brain' => '脳・知能',
        'syringe' => '注射',
        'wheelchair' => '車椅子',
        'hand-holding-heart' => '思いやり・支援',
        'language' => '言語・多言語',
        'earth-americas' => '地球（世界）',
    ];
    return $sns_icon_arr;
}
function ctm_tel_icon_arr(){
    $sns_icon_arr = [
        '' => '未選択',
        'none' => '表示しない',
        'tel' => 'tel 1',
        'tel_2' => 'tel 2',
        'tel_3' => 'tel 3',
        'tel_4' => 'tel 4',
        'tel_5' => 'tel 5',
        'tel_6' => 'tel 6',
        'tel_7' => 'tel 7',
        'tel_8' => 'tel 8',
       
    ];
    return $sns_icon_arr;
}
/**
 * SNSアイコンのセレクト用配列
 * 必要そうなサービスをすべて網羅し、ラベルも日本語で統一
 */
function ctm_sns_share_icon_arr() {
	$sns_icon_arr = [
        '' => '未選択',
        'none' => '表示しない',
		// 主要SNS
		'facebook'  => 'Facebook',
		'x'         => 'X（旧Twitter）',
		'line'      => 'LINE',
		
		// 情報収集・共有サービス
		'pocket'    => 'Pocket',
		'hatena'    => 'はてなブックマーク',
		'linkedin'  => 'LinkedIn',
		'reddit'    => 'Reddit',
		'pinterest' => 'Pinterest',
		'tumblr'    => 'Tumblr',
		
		// メッセンジャー系
		'telegram'  => 'Telegram',
		'whatsapp'  => 'WhatsApp',
		'mastodon'  => 'Mastodon',

		// ユーティリティ
		'mail'     => 'Email',
		'copy'      => 'URLコピー',
	];
	return $sns_icon_arr;
}

/**
 * type: 'icon_select' で登録されたコントロールの setting ID を集める
 * レジストリ。customize_set() が登録のたびに追記し、JS側はこの一覧を
 * 目印に #customize-control-<ID> から<select>を見つけて装飾する。
 */
function lw_icon_picker_control_ids( $add = null ) {
    static $ids = [];
    if ( $add !== null ) {
        $ids[] = $add;
    }
    return $ids;
}

/**
 * type: 'icon_select' の choices に実際に登場したキーを集めるレジストリ。
 * SVGの読み込みをこのキーだけに絞ることで、アイコンの種類が増えても
 * 「フォルダに存在するだけで、どの選択肢からも使われていないファイル」を
 * 無駄に読み込まない。
 */
function lw_icon_picker_used_keys( $keys = null ) {
    static $used = [];
    if ( $keys !== null ) {
        foreach ( $keys as $key ) {
            if ( $key !== '' ) {
                $used[ $key ] = true;
            }
        }
    }
    return array_keys( $used );
}

/**
 * 「アイコン」選択欄の絵付きポップアップ用：実際に選択肢として使われている
 * キーぶんだけ assets/image/icon/{key}.php を読み込み、key => SVGマークアップ
 * の連想配列にする。ファイルの中身はSVGタグのみ（PHPロジックは無い）。
 */
function lw_icon_picker_svg_map() {
    static $map = null;
    if ( $map !== null ) return $map;
    $map = [];
    $dir = get_template_directory() . '/assets/image/icon/';
    foreach ( lw_icon_picker_used_keys() as $key ) {
        $file = $dir . $key . '.php';
        if ( ! file_exists( $file ) ) continue;
        $svg = file_get_contents( $file );
        if ( $svg !== false && strpos( $svg, '<svg' ) !== false ) {
            $map[ $key ] = $svg;
        }
    }
    return $map;
}

/**
 * customize_set() で type: 'icon_select' として登録された<select>を、
 * 画面中央のポップアップ（絵付きグリッド）で選べるように装飾する。
 * 素のWP_Customize_Control(select)はそのまま残し、見た目だけJSで着せ替える
 * ので、保存データ・front-end表示・他の一般プルダウンには一切影響しない。
 */
add_action( 'customize_controls_enqueue_scripts', 'lw_icon_picker_admin_assets' );
function lw_icon_picker_admin_assets() {
    $svg_json = str_replace( '</', '<\/', wp_json_encode( lw_icon_picker_svg_map() ) );
    $ids_json = wp_json_encode( lw_icon_picker_control_ids() );
    ?>
    <style>
    .lw-icon-select{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important;}
    .lw_icon_trigger{display:flex;align-items:center;gap:8px;width:100%;box-sizing:border-box;margin-top:6px;padding:6px 10px;background:#fff;border:1px solid #7e8993;border-radius:4px;cursor:pointer;text-align:left;font-size:13px;color:#2c3338;}
    .lw_icon_trigger:hover{border-color:#3582c4;}
    .lw_icon_trigger__glyph{width:20px;height:20px;flex:0 0 auto;display:flex;align-items:center;justify-content:center;color:#2c3338;}
    .lw_icon_trigger__glyph svg{width:18px;height:18px;fill:#2c3338;}
    .lw_icon_trigger__label{flex:1 1 auto;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .lw_icon_trigger__change{flex:0 0 auto;font-size:11px;color:#3582c4;}
    #lw_icon_picker_overlay{position:fixed;inset:0;z-index:999999;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,.55);padding:24px;box-sizing:border-box;}
    #lw_icon_picker_overlay.is_open{display:flex;}
    .lw_icon_picker__box{background:#fff;border-radius:8px;width:100%;max-width:640px;max-height:82vh;display:flex;flex-direction:column;box-shadow:0 8px 40px rgba(0,0,0,.3);}
    .lw_icon_picker__head{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #dcdcde;flex:0 0 auto;}
    .lw_icon_picker__head h3{margin:0;font-size:15px;}
    .lw_icon_picker__close{background:none;border:none;font-size:22px;line-height:1;cursor:pointer;color:#50575e;padding:4px 8px;}
    .lw_icon_picker__close:hover{color:#000;}
    .lw_icon_picker__search_wrap{padding:12px 18px;border-bottom:1px solid #dcdcde;flex:0 0 auto;}
    .lw_icon_picker__search{width:100%;box-sizing:border-box;padding:7px 10px;font-size:13px;border:1px solid #7e8993;border-radius:4px;}
    .lw_icon_picker__search:focus{border-color:#3582c4;outline:none;box-shadow:0 0 0 1px #3582c4;}
    .lw_icon_picker__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(84px,1fr));gap:8px;padding:16px;overflow-y:auto;}
    .lw_icon_picker__tile{display:flex;flex-direction:column;align-items:center;gap:6px;padding:10px 6px;border:1px solid #dcdcde;border-radius:6px;background:#fff;cursor:pointer;text-align:center;}
    .lw_icon_picker__tile:hover{border-color:#3582c4;background:#f0f6fc;}
    .lw_icon_picker__tile.is_selected{border-color:#3582c4;background:#e7f2fc;box-shadow:0 0 0 1px #3582c4;}
    .lw_icon_picker__tile.is_hidden{display:none;}
    .lw_icon_picker__tile .lw_icon_picker__glyph{width:28px;height:28px;display:flex;align-items:center;justify-content:center;color:#2c3338;}
    .lw_icon_picker__tile .lw_icon_picker__glyph svg{width:26px;height:26px;fill:#2c3338;}
    .lw_icon_picker__tile .lw_icon_picker__label{font-size:11px;color:#2c3338;line-height:1.3;word-break:break-word;}
    .lw_icon_picker__empty{padding:24px;text-align:center;color:#787c82;font-size:13px;display:none;}
    .lw_icon_picker__empty.is_visible{display:block;}
    </style>
    <script>
    (function(){
        var LW_ICON_SVGS = <?php echo $svg_json; ?>;
        var LW_ICON_CONTROL_IDS = <?php echo $ids_json; ?>;

        function escHtml(s){
            return String(s).replace(/[&<>"']/g, function(c){
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
            });
        }
        function glyphHtml(value){ return LW_ICON_SVGS[value] || ''; }
        function currentLabel(select){
            var opt = select.options[select.selectedIndex];
            return opt ? opt.textContent : '';
        }
        function ensureOverlay(){
            var overlay = document.getElementById('lw_icon_picker_overlay');
            if (overlay) return overlay;
            overlay = document.createElement('div');
            overlay.id = 'lw_icon_picker_overlay';
            overlay.innerHTML =
                '<div class="lw_icon_picker__box">' +
                    '<div class="lw_icon_picker__head"><h3>アイコンを選択</h3><button type="button" class="lw_icon_picker__close">&times;</button></div>' +
                    '<div class="lw_icon_picker__search_wrap"><input type="text" class="lw_icon_picker__search" placeholder="アイコンを検索…"></div>' +
                    '<div class="lw_icon_picker__grid"></div>' +
                    '<div class="lw_icon_picker__empty">一致するアイコンがありません</div>' +
                '</div>';
            document.body.appendChild(overlay);
            overlay.addEventListener('click', function(e){ if (e.target === overlay) closePicker(); });
            overlay.querySelector('.lw_icon_picker__close').addEventListener('click', closePicker);
            overlay.querySelector('.lw_icon_picker__search').addEventListener('input', function(e){
                filterTiles(overlay, e.target.value);
            });
            return overlay;
        }
        function closePicker(){
            var overlay = document.getElementById('lw_icon_picker_overlay');
            if (overlay) overlay.classList.remove('is_open');
        }
        function filterTiles(overlay, query){
            var q = query.trim().toLowerCase();
            var tiles = overlay.querySelectorAll('.lw_icon_picker__tile');
            var visibleCount = 0;
            tiles.forEach(function(tile){
                var hit = !q || tile.dataset.search.indexOf(q) !== -1;
                tile.classList.toggle('is_hidden', !hit);
                if (hit) visibleCount++;
            });
            overlay.querySelector('.lw_icon_picker__empty').classList.toggle('is_visible', visibleCount === 0);
        }
        function openPicker(select){
            var overlay = ensureOverlay();
            var grid = overlay.querySelector('.lw_icon_picker__grid');
            var search = overlay.querySelector('.lw_icon_picker__search');
            grid.innerHTML = '';
            Array.from(select.options).forEach(function(opt){
                var svg = glyphHtml(opt.value);
                var tile = document.createElement('button');
                tile.type = 'button';
                tile.className = 'lw_icon_picker__tile' + (opt.value === select.value ? ' is_selected' : '');
                tile.dataset.search = (opt.textContent + ' ' + opt.value).toLowerCase();
                tile.innerHTML =
                    '<span class="lw_icon_picker__glyph">' + svg + '</span>' +
                    '<span class="lw_icon_picker__label">' + escHtml(opt.textContent) + '</span>';
                tile.addEventListener('click', function(){
                    select.value = opt.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    closePicker();
                });
                grid.appendChild(tile);
            });
            search.value = '';
            filterTiles(overlay, '');
            overlay.classList.add('is_open');
            setTimeout(function(){ search.focus(); }, 0);
        }
        function buildTrigger(){
            var trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'lw_icon_trigger';
            trigger.innerHTML =
                '<span class="lw_icon_trigger__glyph"></span>' +
                '<span class="lw_icon_trigger__label"></span>' +
                '<span class="lw_icon_trigger__change">変更</span>';
            return trigger;
        }
        function refreshTrigger(select, trigger){
            trigger.querySelector('.lw_icon_trigger__glyph').innerHTML = glyphHtml(select.value);
            trigger.querySelector('.lw_icon_trigger__label').textContent = currentLabel(select) || '未選択';
        }
        function enhance(select){
            if (select.dataset.lwIconEnhanced) return;
            select.dataset.lwIconEnhanced = '1';
            select.classList.add('lw-icon-select');
            select.setAttribute('tabindex', '-1');
            // トリガーは<label>の外（次の兄弟）に置く。<select>が<label>に包まれている
            // 場合でも、ラベルクリックが隠れたselectへ転送されないようにするため。
            var label = select.closest('label') || select;
            var trigger = buildTrigger();
            label.insertAdjacentElement('afterend', trigger);
            refreshTrigger(select, trigger);
            trigger.addEventListener('click', function(){ openPicker(select); });
            select.addEventListener('change', function(){ refreshTrigger(select, trigger); });
        }
        function scan(){
            (LW_ICON_CONTROL_IDS || []).forEach(function(id){
                var container = document.getElementById('customize-control-' + id);
                var select = container ? container.querySelector('select') : null;
                if (select) enhance(select);
            });
        }

        document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closePicker(); });

        scan();
        // customize_controls_enqueue_scripts は<head>内で出力されるため、
        // このタイミングではdocument.bodyがまだ存在しない。documentElementなら
        // パース開始直後から存在するので、これを監視対象にする。
        new MutationObserver(function(){ scan(); })
            .observe(document.documentElement, { childList: true, subtree: true });
    })();
    </script>
    <?php
}

function ctm_font_family_arr(){
    // 日本語フォント（無料）
    $lw_font_ja_free = [
        '' => 'フォントの指定なし',
        'gothic' => 'ゴシック体（システムフォント）',
        'mincho' => '明朝体（システムフォント）',
        
        // ゴシック系
        'Noto Sans JP' => 'ゴシック | Noto Sans JP（一番おススメ）',
        'Zen Kaku Gothic New' => 'ゴシック | Zen Kaku Gothic New',
        'Sawarabi Gothic' => 'ゴシック | Sawarabi Gothic',
        'Murecho' => 'ゴシック | Murecho',
        'IBM Plex Sans JP' => 'ゴシック | IBM Plex Sans JP',
        'BIZ UDPGothic' => 'ゴシック | BIZ UDPGothic',
        
        // 明朝系
        'Noto Serif JP' => '明朝 | Noto Serif JP',
        'Sawarabi Mincho' => '明朝 | Sawarabi Mincho',
        
        // 丸ゴシック系
        'M PLUS Rounded 1c' => '丸ゴシック | M PLUS Rounded 1c',
        'Kosugi Maru' => '丸ゴシック | Kosugi Maru',
    ];
    
    // 日本語フォント（プレミアム）
    $lw_font_ja_premium = [];
    
    if(defined( 'LW_HAS_SUBSCRIPTION' ) && LW_HAS_SUBSCRIPTION === true){
        $lw_font_ja_premium = [
            // ゴシック系
            'Zen Maru Gothic' => '丸ゴシック | Zen Maru Gothic',
            'Dela Gothic One' => '太ゴシック | Dela Gothic One',
            'Zen Kaku Gothic Antique' => 'アンティークゴシック | Zen Kaku Gothic Antique',
            'DotGothic16' => 'ドットゴシック | DotGothic16',
            'RocknRoll One' => 'ポップゴシック | RocknRoll One',
            
            // 明朝系
            'Shippori Mincho' => '明朝 | Shippori Mincho',
            'Shippori Mincho B1' => '明朝 | Shippori Mincho B1',
            'Hina Mincho' => '明朝 | Hina Mincho',
            'Zen Old Mincho' => '古風明朝 | Zen Old Mincho',
            'Yuji Mai' => '筆明朝 | Yuji Mai',
            'Yuji Syuku' => '筆明朝 | Yuji Syuku',
            'Zen Kurenaido' => '装飾明朝 | Zen Kurenaido',
            'Zen Antique' => 'アンティーク明朝 | Zen Antique',
            'New Tegomin' => '教科書体 | New Tegomin',
            
            // デザイン系
            'WDXL Lubrifont JP N' => 'デザイン | WDXL Lubrifont JP N',
            'Kaisei Decol' => '装飾 | Kaisei Decol',
            'Potta One' => 'ポップ | Potta One',
            'Hachi Maru Pop' => 'ポップ | Hachi Maru Pop',
            'Rampart One' => '立体 | Rampart One',
            'Stick' => 'スティック | Stick',
            
            // 手書き風
            'Yusei Magic' => '手書き風 | Yusei Magic',
            'Klee One' => '手書き風 | Klee One',
            'Mochiy Pop P One' => '手書きポップ | Mochiy Pop P One',
        ];
    }
    
    // 英語フォント（無料）
    $lw_font_en_free = [
        // サンセリフ系
        'Roboto' => '英数字 | サンセリフ | Roboto',
        'Lato' => '英数字 | サンセリフ | Lato',
        'Montserrat' => '英数字 | サンセリフ | Montserrat',
        'Sora' => '英数字 | サンセリフ | Sora',
        'Josefin Sans' => '英数字 | サンセリフ | Josefin Sans',
        'Open Sans' => '英数字 | サンセリフ | Open Sans',
        'Raleway' => '英数字 | サンセリフ | Raleway',
        
        // デザイン系
        'Coming Soon' => '英数字 | 手書き風 | Coming Soon',
        'Lacquer' => '英数字 | 装飾 | Lacquer',
        'Abril Fatface' => '英数字 | ディスプレイ | Abril Fatface',
        
        // スクリプト系
        'Lavishly Yours' => '英数字 | 筆記体 | Lavishly Yours',
        'Sacramento' => '英数字 | 筆記体 | Sacramento',
        'Hurricane' => '英数字 | 筆記体 | Hurricane',
        'Dancing Script' => '英数字 | 筆記体 | Dancing Script',
    ];

    // 全フォントをマージ
    $font_family_arr = array_merge($lw_font_ja_free, $lw_font_ja_premium, $lw_font_en_free);
    
    // 種類別にソートする処理
    $sorted_fonts = [];
    $special_items = []; // システムフォントや特殊項目
    $categorized = [];    // カテゴリー別に分類
    
    foreach ($font_family_arr as $key => $value) {
        // 特殊項目（システムフォントや空値）は最初に配置
        if ($key === '' || strpos($value, '（システムフォント）') !== false) {
            $special_items[$key] = $value;
        } 
        // カテゴリー付きのフォント
        else if (strpos($value, '|') !== false) {
            $parts = explode('|', $value);
            $category = trim($parts[0]);
            $categorized[$category][$key] = $value;
        }
        // その他
        else {
            $categorized['その他'][$key] = $value;
        }
    }
    
    // カテゴリーの表示順序を定義
    $category_order = [
        // 日本語系
        'ゴシック', '明朝', '丸ゴシック', '太ゴシック', 
        'アンティークゴシック', 'ドットゴシック', 'ポップゴシック',
        '古風明朝', '筆明朝', '装飾明朝', 'アンティーク明朝', 
        '教科書体', 'デザイン', '装飾', 'ポップ', '立体', 
        'スティック', '手書き風', '手書きポップ',
        // 英語系
        '英数字',
        // その他
        'その他'
    ];
    
    // 順序に従って結果を構築
    $sorted_fonts = $special_items; // まずシステムフォントを追加
    
    foreach ($category_order as $category) {
        if (isset($categorized[$category])) {
            // 各カテゴリー内でアルファベット順にソート
            asort($categorized[$category]);
            $sorted_fonts = array_merge($sorted_fonts, $categorized[$category]);
        }
    }
    
    return $sorted_fonts;
}
//jsに配列を渡す
add_action('admin_enqueue_scripts', function() {
    // ⚠️ ?-> は PHP 8.0 以降の構文。このファイルは is_admin() の外から読み込まれるので、
    //    使うと PHP 7.4 のサイトでフロントごと parse error になる（style.css は 7.4 を宣言している）。
    $screen = get_current_screen();
    if ( ! $screen || ! $screen->is_block_editor() ) return;
    
    $fonts = ctm_font_family_arr();
    $options = [];
    foreach ($fonts as $value => $label) {
        $options[] = compact('label', 'value');
    }
    
    wp_localize_script('wp-blocks', 'lwFontSettings', [
        'fontFamilyOptions' => $options
    ]);
});
function ctm_font_weight_arr(){
    $font_weight_arr = [
        '' => 'フォントの太さ指定なし',
        '100' => '100',
        '200' => '200',
        '300' => '300',
        '400' => '400',
        '500' => '500',
        '600' => '600',
        '700' => '700',
        '800' => '800',
        '900' => '900',
    ];
    return $font_weight_arr;
}
function ctm_font_size_arr(){
    $font_size_arr = [
        '' => '指定なし',
        '12px' => '12px',
        '13px' => '13px',
        '14px' => '14px',
        '15px' => '15px',
        '16px' => '16px',
        '17px' => '17px',
        '18px' => '18px',
        '19px' => '19px',
        '20px' => '20px',
    ];
    return  $font_size_arr;
}
function ctm_menu_arr() {
    // 取得する配列を初期化
    $item_arr = [
        '' => '未選択',
    ];

    // 現在登録されているすべてのナビゲーションメニューを取得
    $menus = wp_get_nav_menus();

    // 取得したメニューをループして、スラッグとメニュー名の配列を生成
    foreach ( $menus as $menu ) {
        $item_arr[$menu->name] = $menu->name;
    }

    return $item_arr;
}
//ctm_header_follow_switch_arr
if(is_customize_preview()){
    function ctm_header_follow_switch_arr(){
        $item_arr = [
            ['radio', 'follow_switch','', '<h2 class="ctm_ttl_ptn_1">ヘッダー追従切替</h2>' , [
                'off' => '追従させない',
                'on' => '追従させる',
                'on_pc_menu_1' => '追従させる（PCの時はメニューのみ追従）',
            ]],
        ];
        return $item_arr;
    }
}
//information_bar_custom_arr
if(is_customize_preview()){
    function ctm_information_bar_custom_arr(){
        $logo_item = [
            ['radio', 'information_bar_switch','', '<h2 class="ctm_ttl_ptn_1">インフォメーションバー部分</h2>' , ctm_switch_array_2()],
            ['text', 'information_bar_text', '', '表示するテキスト'],
            ['text', 'information_bar_url', '', 'url（リンクにする場合）'],
            ['color', 'information_bar_bg_color', '', '背景色'],
            ['color', 'information_bar_text_color', '', 'テキスト色'],
            ['select', 'information_bar_font', '', 'フォントの指定' , ctm_font_family_arr()],

        ];
        return $logo_item;
    }
}
function lw_information_bar_put($item = []){
    // デフォルト値の設定
    $defaults = [
        "location" => "header",
        "ptn" => "ptn_1",
        "df_switch" => "on",
        "df_text" => get_bloginfo('description'),
        "df_text_color" => "#ffffff",
        "df_bg_color" => "var(--color-main)", // 2026-11-27: var(-color-main) の書き誤りを直した（ブラウザが捨てて CSS ファイルの同じ色が出ていたので、見た目は変わらない）
        "df_text_font" => "",
    ];
    // $item と $defaults をマージし、$item にないキーにはデフォルト値を使用
    $item = array_merge($defaults, $item);
    //代入
    $location = $item["location"];
    $ptn = $item["ptn"];
    $class = ".{$location}_{$ptn}";
    $set_id = "{$location}_{$ptn}_set";
    $df_text = Lw_theme_mod_set("{$set_id}_information_bar_text",$item["df_text"]);
    $df_switch = Lw_theme_mod_set("{$set_id}_information_bar_switch",$item["df_switch"]);
    $df_text_color = Lw_theme_mod_set("{$set_id}_information_bar_text_color",$item["df_text_color"]);
    $df_bg_color = Lw_theme_mod_set("{$set_id}_information_bar_bg_color",$item["df_bg_color"]);
    $df_text_font = Lw_theme_mod_set("{$set_id}_information_bar_font",$item["df_text_font"]);
    $url = Lw_theme_mod_set("{$set_id}_information_bar_url","");
    ?>
        <?php 
        if (!empty($df_text) && $df_switch !== "off"): 
            if(!empty($url)):?>
            <a href="<?=$url?>" class="lw_information_bar" itemprop="description" style="color:<?=$df_text_color?>; background:<?=$df_bg_color?>;">
                <p data-lw_font_set="<?=$df_text_font?>"><?=$df_text?></p>
            </a>
        <?php else: ?>
            <div class="lw_information_bar" itemprop="description" style="color:<?=$df_text_color?>; background:<?=$df_bg_color?>;">
                <p data-lw_font_set="<?=$df_text_font?>"><?=$df_text?></p>
            </div>
        <?php endif; endif;?>
    <?php
}
//logo_custom_arr
if(is_customize_preview()){
    // $location が "footer" のときだけ、「表示切替」の下に一言を足す（2026-11-27）。
    // フッターは面に色が付く（メインカラーなど）ので、ロゴ画像の色が近いと、とけて見えなくなる
    function ctm_logo_custom_arr($location = "header"){
        $logo_switch_note = $location === "footer"
            ? 'ロゴ画像は、フッターの面の色の上に出ます。見えにくいときは「テキスト」にするか、下の「画像表示の場合」でフッター用の画像を選びます。'
            : '';
        // 「表示切替」で選ばれているほうの欄だけを出す（2026-11-27・決定#3899）。前は、ロゴが画像のサイトでも
        // 「テキスト表示の場合」の欄が先に並び、同じ形のつまみを動かしてもロゴが変わらなかった（step6 の指摘 11）
        $when_text = ['show_when' => ['logo_switch' => ['logo_text']]];
        $when_img  = ['show_when' => ['logo_switch' => ['logo_img']]];
        $logo_item = [
            ['radio', 'logo_switch','', '<h2 class="ctm_ttl_ptn_1">ロゴ部分</h2><h3 class="ctm_ttl_ptn_2">表示切替</h3>'.$logo_switch_note , [
                'logo_img' => 'ロゴ画像',
                'logo_text' => 'テキスト',
                'none' => '非表示'
            ]],
            ['text', 'logo_text', '', '<h3 class="ctm_ttl_ptn_2" style="margin-top:-12px;">テキスト表示の場合</h3>テキストを入力'] + $when_text,
            ['color', 'logo_text_color', ''] + $when_text,
            ['select', 'logo_text_font', '', 'フォントの指定' , ctm_font_family_arr()] + $when_text,
            ['select', 'font_weight', '', 'フォントの太さ' , ctm_font_weight_arr()] + $when_text,
            ['range', 'logo_text_size_pc', '', '文字サイズ（パソコンの時）'] + $when_text,
            ['range', 'logo_text_size_tb', '', '文字サイズ（タブレットの時）'] + $when_text,
            ['range', 'logo_text_size_sp', '', '文字サイズ（スマホの時）'] + $when_text,
            ['img', 'logo_img',  '','<h3 class="ctm_ttl_ptn_2">画像表示の場合</h3>画像を選択。空のときは、ステップ2で入れたロゴが出ます'] + $when_img,
            ['range', 'logo_img_size_pc', '', '画像サイズ（パソコンの時）'] + $when_img,
            ['range', 'logo_img_size_tb', '', '画像サイズ（タブレットの時）'] + $when_img,
            ['range', 'logo_img_size_sp', '', '画像サイズ（スマホの時）'] + $when_img,
            ];
        return $logo_item;
    }
}
function Lw_logo_set($item = []) {
    // デフォルト値の設定
    $defaults = [
        "location" => "header",
        "ptn" => "ptn_2",
        "df_logo_switch" => "logo_img",
        "df_logo_text" => get_bloginfo('name'),
        "df_logo_text_color" => "#111",
        "df_logo_text_font" => "mincho",
        "df_font_weight" => "",
        "df_logo_text_size_pc" => "38",
        "df_logo_text_size_tb" => "34",
        "df_logo_text_size_sp" => "30",
        "df_logo_img" => "",
        "df_logo_img_size_pc" => "38",
        "df_logo_img_size_tb" => "34",
        "df_logo_img_size_sp" => "30",
    ];
    // $item と $defaults をマージし、$item にないキーにはデフォルト値を使用
    $item = array_merge($defaults, $item);

    //代入
    $location = $item["location"];
    $ptn = $item["ptn"];
    $class = ".{$location}_{$ptn}";
    $set_id = "{$location}_{$ptn}_set";
    $df_logo_switch = $item["df_logo_switch"];
    $df_logo_text = esc_attr($item["df_logo_text"]);
     // カスタムロゴのURLを取得
     $custom_logo_id = get_theme_mod('custom_logo');
     $logo_url = wp_get_attachment_image_url($custom_logo_id, 'full');
     $logo_url = Lw_theme_mod_set("{$set_id}_logo_img",$logo_url);
     //固定ページにロゴが設定されている場合
     $logo_page_text = Lw_put_text("logo_header_page_text");
     $logo_page_url = Lw_put_text("logo_header_page_img");
     if($location === "footer"){
        $logo_page_text = Lw_put_text("logo_footer_page_text",$logo_page_text);
        $logo_page_url = Lw_put_text("logo_footer_page_img", $logo_page_url);
  
     }
     if(!empty($logo_page_url)){
        $logo_url = $logo_page_url;
     }
     if(!empty($logo_page_text)){
        $df_logo_text = $logo_page_text;
     }
     $logo_page_img_size_pc = Lw_theme_mod_set("{$set_id}_logo_img_size_pc",$item["df_logo_img_size_pc"]);
     $logo_page_img_size_tb = Lw_theme_mod_set("{$set_id}_logo_img_size_tb",$item["df_logo_img_size_tb"]);
     $logo_page_img_size_sp = Lw_theme_mod_set("{$set_id}_logo_img_size_sp",$item["df_logo_img_size_sp"]);
     $logo_page_text_size_pc = Lw_theme_mod_set("{$set_id}_logo_text_size_pc",$item["df_logo_text_size_pc"]);
     $logo_page_text_size_tb = Lw_theme_mod_set("{$set_id}_logo_text_size_tb",$item["df_logo_text_size_tb"]);
     $logo_page_text_size_sp = Lw_theme_mod_set("{$set_id}_logo_text_size_sp",$item["df_logo_text_size_sp"]);
     if($location == "header"){
         if(!empty($logo_page_text) || !empty($logo_page_url)){
            $logo_page_img_size_pc = Lw_put_range("logo_header_page_size_pc");
            $logo_page_img_size_tb = Lw_put_range("logo_header_page_size_tb");
            $logo_page_img_size_sp = Lw_put_range("logo_header_page_size_sp");
            $logo_page_text_size_pc = Lw_put_range("logo_header_page_size_pc");
            $logo_page_text_size_tb = Lw_put_range("logo_header_page_size_tb");
            $logo_page_text_size_sp = Lw_put_range("logo_header_page_size_sp");
    
         }
         $font_family = Lw_put_text("logo_text_font_family",Lw_theme_mod_set("{$set_id}_logo_text_font", $item["df_logo_text_font"]));
         $font_weight = Lw_put_text("logo_text_font_weight",Lw_theme_mod_set("{$set_id}_font_weight", $item["df_font_weight"]));
     }else{
        if(!empty($logo_page_text) || !empty($logo_page_url)){
            $logo_page_img_size_pc = Lw_put_range("logo_footer_page_size_pc");
            $logo_page_img_size_tb = Lw_put_range("logo_footer_page_size_tb");
            $logo_page_img_size_sp = Lw_put_range("logo_footer_page_size_sp");
            $logo_page_text_size_pc = Lw_put_range("logo_footer_page_size_pc");
            $logo_page_text_size_tb = Lw_put_range("logo_footer_page_size_tb");
            $logo_page_text_size_sp = Lw_put_range("logo_footer_page_size_sp");
    
        }
        $font_family = Lw_put_text("logo_footer_text_font_family",Lw_theme_mod_set("{$set_id}_logo_text_font", $item["df_logo_text_font"]));
        $font_weight = Lw_put_text("logo_footer_text_font_weight",Lw_theme_mod_set("{$set_id}_font_weight", $item["df_font_weight"]));
     }
     $logo_switch = Lw_theme_mod_set("{$set_id}_logo_switch",$df_logo_switch);
     $logo_page_switch = Lw_put_text("logo_header_page_switch","");
     if($location === "footer"){
        $logo_page_switch = Lw_put_text("logo_footer_page_switch", $logo_page_switch);
     }
     if(!empty($logo_page_switch)){
        $logo_switch = $logo_page_switch;
     }
?>
<a href="<?=home_url()?>" itemprop="url">
    <?php 
    
    if($logo_switch === "logo_img" && !empty($logo_url)):
    ?>
        <img src="<?php echo esc_url($logo_url); ?>" alt="<?=$df_logo_text?>" itemprop="logo">
    <?php 
    elseif($logo_switch === "logo_text" || empty($logo_url)): ?>
        <span class="text fw-<?=esc_attr($font_weight)?>" data-lw_font_set="<?=esc_attr($font_family)?>">
            <?php
                if(!empty($logo_page_text)){
                    // 固定ページの設定のロゴの文字は、保存のときと同じ許可タグだけ通す（2026-11-02 再チェック R1）
                    echo wp_kses($logo_page_text, lw_logo_text_allowed_tags());
                }else{
                    echo Lw_theme_mod_set("{$set_id}_logo_text", $df_logo_text);
                }
            ?>
        </span>
    <?php endif; ?>
</a>
<style>
    <?php 
        if($logo_switch === "logo_img" && !empty($logo_url)): 
        // 画像の場合 ?>
    <?=$class?> .logo a img{
        height: <?=$logo_page_img_size_pc?>px;
    }
    @media (max-width: 1080px) {
        <?=$class?> .logo a img{
            height: <?=$logo_page_img_size_tb?>px;
        }   
    }
    @media (max-width: 500px) {
        <?=$class?> .logo a img{
            height: <?=$logo_page_img_size_sp?>px;
        }
    }
    <?php else: 
        //テキストの場合  ?>
    <?=$class?> .logo a .text{
        font-size: <?=$logo_page_text_size_pc?>px;
        color: <?=Lw_theme_mod_set("{$set_id}_logo_text_color",$item["df_logo_text_color"])?>;
    }
    @media (max-width: 1080px) {
        <?=$class?> .logo a .text{
            font-size: <?=$logo_page_text_size_tb?>px;
        }   
    }
    @media (max-width: 500px) {
        <?=$class?> .logo a .text{
            font-size: <?=$logo_page_text_size_sp?>px;
        }
    }
    <?php endif; ?>
</style>
<?php }
if (is_customize_preview()) {
    function ctm_header_menu_custom_arr($item_set = []) {
        $defaults = [
            "current" => "on",
        ];
        $item_set = array_merge($defaults, $item_set);  // 修正：スコープを関数内に変更
        $item = [];
        $item[] = ['select', 'menu_select', '', '<h2 class="ctm_ttl_ptn_1">メニュー部分</h2>メニューセレクト', ctm_menu_arr()];
        $item[] = ['select', 'menu_font', '', 'フォント', ctm_font_family_arr()];

        $item[] = ['color', 'menu_1st_layer_text_color', '', '<h3 class="ctm_ttl_ptn_2">第１階層目</h3>テキスト色'];
        if ($item_set["current"] === "on") {
            $item[] = ['color', 'menu_current_text_color', '', 'カレントテキスト色'];
            $item[] = ['color', 'menu_current_bg_color', '', 'カレント背景色'];
        }
        $item[] = ['color', 'menu_1st_layer_hover_text_color', '', '<b>カーソルを当てた時（hover時）の</b><br>テキスト色'];
        $item[] = ['color', 'menu_1st_layer_hover_bg_color', '', '背景色'];

        $item[] = ['color', 'menu_2st_layer_text_color', '', '<h3 class="ctm_ttl_ptn_2">第２階層目以降</h3>テキスト色'];
        $item[] = ['color', 'menu_2st_layer_bg_color', '', '背景色'];
        $item[] = ['color', 'menu_2st_layer_hover_text_color', '', '<b>カーソルを当てた時（hover時）の</b><br>テキスト色'];
        $item[] = ['color', 'menu_2st_layer_hover_bg_color', '', '背景色'];

        return $item;
    }
}
function Lw_header_menu_put($item = []){
    // デフォルト値の設定
    $defaults = [
        "location" => "header",
        "ptn" => "ptn_1",
        "df_menu_select" => "",
        "df_menu_font" => "",
        "df_menu_1st_layer_text_color" => "#000",
        "df_menu_current_text_color" => "#000",
        "df_menu_current_bg_color" => "var(--color-accent)",
        "df_menu_1st_layer_hover_text_color" => "#000",
        "df_menu_1st_layer_hover_bg_color" => "var(--color-yellow)",
        "df_menu_2st_layer_text_color" => "#fff",
        "df_menu_2st_layer_bg_color" => "var(--color-main)",
        "df_menu_2st_layer_hover_text_color" => "#ffffff",
        "df_menu_2st_layer_hover_bg_color" => "var(--color-accent)",
    ];
    // $item と $defaults をマージし、$item にないキーにはデフォルト値を使用
    $item = array_merge($defaults, $item);
    //代入
    $location = $item["location"];
    $ptn = $item["ptn"];
    $class = ".{$location}_{$ptn}";
    $set_id = "{$location}_{$ptn}_set";
    $menu_select = Lw_theme_mod_set("{$set_id}_menu_select",$item["df_menu_select"]);
    $menu_select = Lw_put_text("header_menu_select",$menu_select);
    $menu_font = Lw_theme_mod_set("{$set_id}_menu_font",$item["df_menu_font"]);
    $menu_1st_layer_text_color = Lw_theme_mod_set("{$set_id}_menu_1st_layer_text_color",$item["df_menu_1st_layer_text_color"]);
    $menu_current_text_color = Lw_theme_mod_set("{$set_id}_menu_current_text_color",$item["df_menu_current_text_color"]);
    $menu_current_bg_color = Lw_theme_mod_set("{$set_id}_menu_current_bg_color",$item["df_menu_current_bg_color"]);
    $menu_1st_layer_hover_text_color = Lw_theme_mod_set("{$set_id}_menu_1st_layer_hover_text_color",$item["df_menu_1st_layer_hover_text_color"]);
    $menu_1st_layer_hover_bg_color = Lw_theme_mod_set("{$set_id}_menu_1st_layer_hover_bg_color",$item["df_menu_1st_layer_hover_bg_color"]);
    $menu_2st_layer_text_color = Lw_theme_mod_set("{$set_id}_menu_2st_layer_text_color",$item["df_menu_2st_layer_text_color"]);
    $menu_2st_layer_bg_color = Lw_theme_mod_set("{$set_id}_menu_2st_layer_bg_color",$item["df_menu_2st_layer_bg_color"]);
    $menu_2st_layer_hover_text_color = Lw_theme_mod_set("{$set_id}_menu_2st_layer_hover_text_color",$item["df_menu_2st_layer_hover_text_color"]);
    $menu_2st_layer_hover_bg_color = Lw_theme_mod_set("{$set_id}_menu_2st_layer_hover_bg_color",$item["df_menu_2st_layer_hover_bg_color"]);
    // メニューの表示
    wp_nav_menu(
        array_filter(array(
            'menu' => !empty($menu_select) ? $menu_select : null, // `$menu_select` が設定されている場合のみ `menu` を指定
            'theme_location' => empty($menu_select) ? $location : null, // `$menu_select` が `null` の場合に `theme_location` を設定
            'container' => false, // `div` タグの生成を無効化
            'container_class' => '', // クラス名を無効化
            'fallback_cb' => false,
            'items_wrap' => '<ul data-lw_font_set="'.$menu_font.'" class="header_menu_pc">%3$s</ul>', // 自分で定義した `ul` タグを使用
            'lw_menu_area' => $location, // どのメニューかの目印（`menu` を選ぶと theme_location が空になるため。会員用のログアウトが使う）
        ))
    );
    
    ?>
        <style>
        
            <?=$class?> .header_menu_pc > li >a{
                color: <?=$menu_1st_layer_text_color?>;
            }
            /* 第１階層目の処理 */
            <?php 
            // 下線型（パターン2・3以外。新しいパターンは下線型が既定・lw_header_menu_hover_type()）
            if(lw_header_menu_hover_type($ptn) === "underline"):
            ?> 
                <?=$class?> .header_menu_pc >li >a:hover{
                    color: <?=$menu_1st_layer_hover_text_color?>;
                }
                <?=$class?> .header_menu_pc >li >a:hover::after{
                    background: <?=$menu_1st_layer_hover_bg_color?>;
                    <?php if($ptn === "ptn_6"):?>
                        background: var(--color-main);
                    <?php endif?>
                }
                <?=$class?> .header_menu_pc>li.current-menu-item>a{
                    color: <?=$menu_current_text_color?>;
                }
                <?=$class?> .header_menu_pc>li.current-menu-item>a::after{
                    background: <?=$menu_current_bg_color?>;
                }
            <?php endif; ?>
            <?php 
            // 塗り型（パターン2・3）
            if(lw_header_menu_hover_type($ptn) === "fill"):
            ?> 
                <?=$class?> .header_menu_pc>li.current-menu-item>a{
                    color: <?=$menu_current_text_color?>;
                    background: <?=$menu_current_bg_color?>;
                }
                <?=$class?> .header_menu_pc >li >a:hover{
                    color: <?=$menu_1st_layer_hover_text_color?>;
                    background: <?=$menu_1st_layer_hover_bg_color?>;
                }
                
            <?php endif; ?>
            /* 第２階層目以降の処理 */
            <?=$class?> .header_menu_pc li>ul{
                background: <?=$menu_2st_layer_bg_color?>;
            }
            <?=$class?> .header_menu_pc li>ul a{
                color: <?=$menu_2st_layer_text_color?>;
            }
            <?=$class?> .header_menu_pc li>ul a:hover{
                color: <?=$menu_2st_layer_hover_text_color?>;
                background: <?=$menu_2st_layer_hover_bg_color?>;
            }
        </style>
    <?php
}
function Lw_follow_menu_put($item = []){
    // デフォルト値の設定
    $defaults = [
        "location" => "header",
        "ptn" => "ptn_1",
        "df_menu_select" => "",
    ];
    // $item と $defaults をマージし、$item にないキーにはデフォルト値を使用
    $item = array_merge($defaults, $item);
    //代入
    $location = $item["location"];
    $ptn = $item["ptn"];
    $class = ".{$location}_{$ptn}";
    $set_id = "{$location}_{$ptn}_set";
    $menu_select = Lw_theme_mod_set("{$set_id}_menu_select",$item["df_menu_select"]);
    $follow_switch = Lw_theme_mod_set("{$set_id}_follow_switch","off");
    if($follow_switch === "on_pc_menu_1"){

        // メニューの表示
        echo "<nav class='lw_follow_menu ptn_1'>";
        wp_nav_menu(
            array_filter(array(
                'menu' => !empty($menu_select) ? $menu_select : null, // `$menu_select` が設定されている場合のみ `menu` を指定
                'theme_location' => empty($menu_select) ? $location : null, // `$menu_select` が `null` の場合に `theme_location` を設定
                'container' => false, // `div` タグの生成を無効化
                'container_class' => '', // クラス名を無効化
                'fallback_cb' => false,
                'items_wrap' => '<ul class="header_menu_pc">%3$s</ul>', // 自分で定義した `ul` タグを使用
                'lw_menu_area' => $location, // どのメニューかの目印（会員用のログアウトが使う）
            ))
        );
        echo "</nav>";
    }
    ?>
    <?php
}
if(is_customize_preview()){
    //電話番号
    function ctm_cta_tel_arr(){
        $cta_tel_item = [
            // 空の値の名前は、アクションボタンと同じ「はじめの設定のまま」（2026-11-27）
            ['radio', 'cta_tel_switch', '','<h2 class="ctm_ttl_ptn_1">電話CTA</h2>', ctm_switch_array("はじめの設定のまま")],
            ['text', 'cta_tel_number_text', '', '<h3 class="ctm_ttl_ptn_2">番号</h3>電話番号を半角でハイフンありで入力してください'],
            ['color', 'cta_tel_number_color', '', ''],
            ['select', 'cta_tel_number_font', '', '',ctm_font_family_arr()],
            ['select', 'cta_tel_number_font_weight', '', '',ctm_font_weight_arr()],
            ['text', 'cta_tel_sub_text', '', '<h3 class="ctm_ttl_ptn_2">補足テキスト</h3>※例：受付時間 9:00〜18:00'],
            ['color', 'cta_tel_sub_text_color', '', ''],
            ['select', 'cta_tel_sub_text_font', '', '',ctm_font_family_arr()],
            ['select', 'cta_tel_sub_text_font_weight', '', '',ctm_font_weight_arr()],
            ['icon_select', 'cta_tel_icon_select', '', '<h3 class="ctm_ttl_ptn_2">アイコン</h3>選択してください',ctm_tel_icon_arr()],
            ['color', 'cta_tel_icon_color', '', 'アイコンの色'],
           
        ];
        return $cta_tel_item;
    }
}
function Lw_cta_tel_set($item = []) {
    // デフォルト値の設定
    $defaults = [
        "location" => "header",
        "ptn" => "ptn_1",
        "class" => "",
        "switch" => "off",
        "number_text" => "03-1234-5678",
        "number_color" => "var(--color-main)",
        "number_font" => "",
        "number_font_weight" => "600",
        "sub_text" => "受付時間 9:00〜18:00",
        "sub_text_color" => "var(--color-black)",
        "sub_text_font" => "",
        "sub_text_font_weight" => "400",
        "icon_select" => "tel",
        "icon_color" => "var(--color-main)",
    ];
    $item = array_merge($defaults, $item);
    // 変数の設定
    $class = ".{$item['class']}";
    $switch = $item["switch"];
    $set_id = "{$item['location']}_{$item['ptn']}_set";
    // デフォルト値の代入
    $df_number_text = esc_html($item["number_text"]);
    $df_number_color = esc_attr($item["number_color"]);
    $df_number_font = esc_attr($item["number_font"]);
    $df_number_font_weight = esc_attr($item["number_font_weight"]);
    $df_sub_text = esc_html($item["sub_text"]);
    $df_sub_text_color = esc_attr($item["sub_text_color"]);
    $df_sub_text_font = esc_attr($item["sub_text_font"]);
    $df_sub_text_font_weight = esc_attr($item["sub_text_font_weight"]);
    $df_icon_select = esc_attr($item["icon_select"]);
    $df_icon_color = esc_attr($item["icon_color"]);
    // カスタマイザー設定の値を取得
    $cta_tel_switch = Lw_theme_mod_set("{$set_id}_cta_tel_switch", $switch);
    $cta_tel_number_text = Lw_theme_mod_set("{$set_id}_cta_tel_number_text", $df_number_text);
    $cta_tel_number_color = Lw_theme_mod_set("{$set_id}_cta_tel_number_color", $df_number_color);
    $cta_tel_number_font = Lw_theme_mod_set("{$set_id}_cta_tel_number_font", $df_number_font);
    $cta_tel_number_font_weight = Lw_theme_mod_set("{$set_id}_cta_tel_number_font_weight", $df_number_font_weight);
    $cta_tel_sub_text = Lw_theme_mod_set("{$set_id}_cta_tel_sub_text", $df_sub_text);
    $cta_tel_sub_text_color = Lw_theme_mod_set("{$set_id}_cta_tel_sub_text_color", $df_sub_text_color);
    $cta_tel_sub_text_font = Lw_theme_mod_set("{$set_id}_cta_tel_sub_text_font", $df_sub_text_font);
    $cta_tel_sub_text_font_weight = Lw_theme_mod_set("{$set_id}_cta_tel_sub_text_font_weight", $df_sub_text_font_weight);
    $cta_tel_icon_select = Lw_theme_mod_set("{$set_id}_cta_tel_icon_select", $df_icon_select);
    $cta_tel_icon_color = Lw_theme_mod_set("{$set_id}_cta_tel_icon_color", $df_icon_color);
    if ($cta_tel_switch == "on") :?>
        <div>
            <div class="cta_tel_set ptn_1">
                <a href="tel:<?=$cta_tel_number_text?>">
                    <div class="tel_in">
                        <?php if(!empty($cta_tel_icon_select) && $cta_tel_icon_select !== "none"): ?>
                            <div class="icon"><?php get_template_part("assets/image/icon/{$cta_tel_icon_select}") ?></div>
                        <?php endif; ?>
                        <div class="tel_number" data-lw_font_set="<?=$cta_tel_number_font?>"><?=$cta_tel_number_text?></div>
                    </div>
                    <div class="tel_sub_text" data-lw_font_set="<?=$cta_tel_sub_text_font?>"><?=$cta_tel_sub_text?></div>
                </a>
            </div>
            <style>
                .cta_tel_set.ptn_1 a .tel_in {
                    display: flex;
                    align-items: center;
                    font-size: 32px;
                }
                .cta_tel_set.ptn_1 a .tel_in .icon {
                    margin-right: 0.3em;
                    height: 0.95em;
                }
                .cta_tel_set.ptn_1 a .tel_in .icon svg {
                    height: 100%;
                    width: auto;
                    fill: <?=$cta_tel_icon_color?>;
                }
                .cta_tel_set.ptn_1 a .tel_in .tel_number {
                    color: <?=$cta_tel_number_color?>;
                    line-height: 1;
                    font-weight: <?=$cta_tel_number_font_weight?>;
                    white-space: nowrap;
                }
                .cta_tel_set.ptn_1 a .tel_sub_text {
                    color: <?=$cta_tel_sub_text_color?>;
                    font-weight: <?=$cta_tel_sub_text_font_weight?>;
                    white-space: nowrap;
                    margin-top: 0.2em;
                    line-height: 1.5;
                }
            </style>
        </div>
    <?php endif;

};
if(is_customize_preview()){
    //アクションボタン 1
    function ctm_cta_btn_1_arr(){
        $cta_btn_item = [
            // 空の値は「テンプレートのはじめの値を使う」（Lw_theme_mod_set()）。前の名前「未選択」では、ボタンが出ているのか分からなかった（2026-11-27）
            ['radio', 'cta_btn_switch', '','<h2 class="ctm_ttl_ptn_1">アクションボタン</h2>', ctm_switch_array("はじめの設定のまま")],
            ['text', 'cta_btn_text', '', 'テキスト'],
            ['text', 'cta_btn_link', '', 'リンク（URL）'],
            ['color', 'cta_btn_bg_color', '', '背景色'],
            ['color', 'cta_btn_text_color', '', 'テキスト色'],
            ['color', 'cta_btn_bd_color', '', '外枠の色'],
            ['range', 'cta_btn_bd_width', '', '外枠の太さ'],
            ['range', 'cta_btn_border_radius', '', '角丸の加減'],
            ['color', 'cta_btn_hover_bg_color', '', '<h3 class="ctm_ttl_ptn_2">マウスを当てた時の色</h3>背景色'],
            ['color', 'cta_btn_hover_text_color', '', 'テキスト色'],
            ['color', 'cta_btn_hover_bd_color', '', '外枠の色'],
        ];
        return $cta_btn_item;
    }
}
function Lw_cta_btn_1_set($item = []) {
    // デフォルト値の設定
    $defaults = [
        "location" => "header",
        "ptn" => "ptn_2",
        "class" => "",
        "df_cta_btn_switch" => "on",
        "df_cta_btn_text" => "ご予約はこちら",
        "df_cta_btn_link" => "#",
        "df_cta_btn_bg_color" => "var(--color-main)",
        "df_cta_btn_text_color" => "#ffffff",
        "df_cta_btn_bd_color" => "var(--color-main)",
        "df_cta_btn_bd_width" => "0",
        "df_cta_btn_border_radius" => "0",
        "df_cta_btn_hover_bg_color" => "",
        "df_cta_btn_hover_text_color" => "",
        "df_cta_btn_hover_bd_color" => "",
    ];
    
    // $item と $defaults をマージし、$item にないキーにはデフォルト値を使用
    $item = array_merge($defaults, $item);

    // 変数の設定
    $location = $item["location"];
    $ptn = $item["ptn"];
    $class = ".{$location}_{$ptn}";
    if(!empty($item["class"])){
        $class = ".".$item["class"];
    }
    $set_id = "{$location}_{$ptn}_set";
    
    // デフォルト値の代入
    $df_cta_btn_switch = $item["df_cta_btn_switch"];
    $df_cta_btn_text = esc_html($item["df_cta_btn_text"]);
    $df_cta_btn_link = esc_url($item["df_cta_btn_link"]);
    $df_cta_btn_bg_color = esc_attr($item["df_cta_btn_bg_color"]);
    $df_cta_btn_text_color = esc_attr($item["df_cta_btn_text_color"]);
    $df_cta_btn_bd_color = esc_attr($item["df_cta_btn_bd_color"]);
    $df_cta_btn_bd_width = esc_attr($item["df_cta_btn_bd_width"]);
    $df_cta_btn_border_radius = esc_attr($item["df_cta_btn_border_radius"]);
    $df_cta_btn_hover_bg_color = esc_attr($item["df_cta_btn_hover_bg_color"]);
    $df_cta_btn_hover_text_color = esc_attr($item["df_cta_btn_hover_text_color"]);
    $df_cta_btn_hover_bd_color = esc_attr($item["df_cta_btn_hover_bd_color"]);
    
    // カスタマイザー設定の値を取得
    $cta_btn_switch = Lw_theme_mod_set("{$set_id}_cta_btn_switch", $df_cta_btn_switch);
    $cta_btn_text = Lw_theme_mod_set("{$set_id}_cta_btn_text", $df_cta_btn_text);
    $cta_btn_link = Lw_theme_mod_set("{$set_id}_cta_btn_link", $df_cta_btn_link);
    $cta_btn_bg_color = Lw_theme_mod_set("{$set_id}_cta_btn_bg_color", $df_cta_btn_bg_color);
    $cta_btn_bg_color = Lw_put_color("header_page_cta_color_bg", "","",$cta_btn_bg_color);
    $cta_btn_text_color = Lw_theme_mod_set("{$set_id}_cta_btn_text_color", $df_cta_btn_text_color);
    $cta_btn_bd_color = Lw_theme_mod_set("{$set_id}_cta_btn_bd_color", $df_cta_btn_bd_color);
    $cta_btn_bd_width = Lw_theme_mod_set("{$set_id}_cta_btn_bd_width", $df_cta_btn_bd_width);
    $cta_btn_border_radius = Lw_theme_mod_set("{$set_id}_cta_btn_border_radius", $df_cta_btn_border_radius);
    $cta_btn_hover_bg_color = Lw_theme_mod_set("{$set_id}_cta_btn_hover_bg_color", $df_cta_btn_hover_bg_color);
    $cta_btn_hover_text_color = Lw_theme_mod_set("{$set_id}_cta_btn_hover_text_color", $df_cta_btn_hover_text_color);
    $cta_btn_hover_bd_color = Lw_theme_mod_set("{$set_id}_cta_btn_hover_bd_color", $df_cta_btn_hover_bd_color);

    // ヘッダーのボタンの値を書き留める（スマホの三本線の中が引き継ぐ・customizer/drawer/cta_from_header.php・決定#3911）
    if ($location === "header" && function_exists('lw_header_cta_remember')) {
        lw_header_cta_remember([
            "ptn" => $ptn,
            "switch" => $cta_btn_switch,
            "text" => $cta_btn_text,
            "link" => $cta_btn_link,
        ]);
    }
    // 三本線の中がヘッダーのボタンを引き継ぐときは、渡された文字と行き先で出す（色と形は三本線のボタンの設定のまま）
    if (!empty($item["from_header"]) && is_array($item["from_header"])) {
        $cta_btn_switch = "on";
        $cta_btn_text = $item["from_header"]["text"];
        $cta_btn_link = $item["from_header"]["link"];
    }

    // ボタンの表示設定
    if ($cta_btn_switch === "on"): ?>
        <a href="<?= $cta_btn_link ?>" class="cta_btn">
            <?= $cta_btn_text ?>
        </a>
        <style>
            <?=$class?> .cta_btn {
                color: <?= $cta_btn_text_color ?>;
                border-radius: <?= $cta_btn_border_radius ?>px;
            }
            <?=$class?> .cta_btn:after {
                background: <?= $cta_btn_bg_color ?>;
                border-radius: <?= $cta_btn_border_radius ?>px;
                border-style: solid;
                border-color: <?= $cta_btn_bd_color ?>;
                border-width: <?= $cta_btn_bd_width ?>px;
            }
            <?=$class?> .cta_btn:hover {
                color: <?= $cta_btn_hover_text_color ?>;
            }
            <?=$class?> .cta_btn:hover:after {
                border-color: <?= $cta_btn_hover_bd_color ?>;
                background: <?= $cta_btn_hover_bg_color ?>;
            }
        </style>
    <?php endif;
}
if (is_customize_preview()) {
    function ctm_drawer_menu_custom_arr($item_set = []) {
        $item = [];
        $item[] = ['select', 'menu_select', '', '<h2 class="ctm_ttl_ptn_1">メニュー部分</h2>メニューセレクト', ctm_menu_arr()];
        $item[] = ['select', 'menu_font', '', 'フォント', ctm_font_family_arr()];

        $item[] = ['color', 'menu_1st_layer_text_color', '', '<h3 class="ctm_ttl_ptn_2">第１階層目</h3>テキスト色'];
        $item[] = ['color', 'menu_1st_layer_bg_color', '', '背景色'];

        $item[] = ['color', 'menu_2st_layer_text_color', '', '<h3 class="ctm_ttl_ptn_2">第２階層目以降</h3>テキスト色'];
        $item[] = ['color', 'menu_2st_layer_bg_color', '', '背景色'];

        return $item;
    }
}
//ctm_sns_icon_set_custom_arr
if(is_customize_preview()){
    function ctm_sns_icon_set_custom_arr($set_arr = []){
        $defaults = [
            "number_of_items" => 3,
            "sns_bg_color_switch" => "on",
            "icon_color_switch" => "on",
            // フッター（パターン1・2）だけ "on" にする。印が「未選択」の欄にも、はじめの印
            // （lw_footer_sns_default_icon()）が出る作りのとき。サイド追従の SNS は、印を選んだ欄だけが
            // 出る（lw_side_follow_sns_render_icons()）ので "off" のまま
            "default_icon_switch" => "off",
        ];
        $set_arr = array_merge($defaults, $set_arr);

        $item = [];
        $item[] = ['radio', 'sns_switch','',  '<h2 class="ctm_ttl_ptn_1">SNS部分</h2>', ctm_switch_array_2()];
        if($set_arr["sns_bg_color_switch"] === "on"){
            $item[] =   ['color', 'sns_bg_color', '', '背景色'];
        }
        if($set_arr["icon_color_switch"] === "on"){
            $item[] = ['color', 'sns_icon_color', '', 'アイコン色'];
        }
        for ($i=1; $i <= $set_arr["number_of_items"]; $i++) {
            $icon_choices = ctm_sns_icon_arr();
            $link_label = 'リンク（URL）';
            if($set_arr["default_icon_switch"] === "on"){
                // 「未選択」のままでも出る印を、欄に書く（2026-11-27）。前は、印を選ばずに行き先だけを入れると
                // 選んでいない印（SNS 1＝facebook など）が出て、何が出るかが欄から分からなかった
                $df_icon = lw_footer_sns_default_icon($i);
                $icon_choices[''] = ($df_icon !== 'none' && isset($icon_choices[$df_icon]))
                    ? '未選択（'.$icon_choices[$df_icon].' の印）'
                    : '未選択（印は出ません）';
                $link_label = 'リンク（URL）。入れると、この印が表示されます';
            }
            $item[] = ['icon_select', 'sns_'.$i.'_icon', '', '<h3 class="ctm_ttl_ptn_2">SNS '.$i.'</h3>アイコンの選択' , $icon_choices];
            $item[] = ['text', 'sns_'.$i.'_link', '', $link_label];
        }
        return $item;
    }
}
// フッターの SNS（Lw_sns_icon_1_set()）で、印が「未選択」の欄に出す印。SNS 4 から先は出さない（none）。
// カスタマイザーの欄（ctm_sns_icon_set_custom_arr() の default_icon_switch）も、ここを見て「未選択（facebook の印）」と書く
function lw_footer_sns_default_icon($i) {
    $df_icons = [ 1 => "facebook", 2 => "line", 3 => "mail" ];
    return $df_icons[(int) $i] ?? "none";
}
// SNS の印の行き先を、href にそのまま出せる形にして返す（2026-11-27）。出せない行き先は空文字。
//  - メールの印に、メールアドレスだけ（info@example.com）を入れたときは mailto: を足す（前は、押しても開かなかった）
//  - esc_url() を通す（前は、入れた文字をそのまま href に出していた）。esc_url() は、知らない書き出しの
//    行き先を空にするので、SNS のアプリを開く書き出し（line:// など）は足して通す
function lw_sns_link_href($icon, $link) {
    $link = trim((string) $link);
    if($icon === "mail" && is_email($link)) {
        $link = "mailto:".$link;
    }
    $protocols = array_merge(wp_allowed_protocols(), ["line", "tg", "whatsapp", "fb-messenger", "skype", "viber"]);
    return esc_url($link, $protocols);
}
function Lw_sns_icon_1_set($set_arr = []) {
        // デフォルト値の設定
        $defaults = [
            "location" => "footer",
            "ptn" => "ptn_2",
            "sns_switch" => "on",
            "number_of_items" => "3",
            "sns_bg_color_switch" => "on",
            "sns_bg_color" => "var(--color-main)",
            "icon_color_switch" => "on",
            "icon_color" => "var(--color-main)",
        ];
        $set_arr = array_merge($defaults, $set_arr);
        //代入
        $location = $set_arr["location"];
        $ptn = $set_arr["ptn"];
        $class = ".{$location}_{$ptn}_set";
        $set_id = "{$location}_{$ptn}_set";
        $sns_switch = Lw_theme_mod_set("{$set_id}_sns_switch", $set_arr["sns_switch"]);
        if($sns_switch === "off") return;
        $number_of_items = $set_arr["number_of_items"];
        $sns_bg_color_switch = $set_arr["sns_bg_color_switch"];
        $sns_bg_color = Lw_theme_mod_set("{$set_id}_sns_bg_color", $set_arr["sns_bg_color"]);
        $icon_color_switch = $set_arr["icon_color_switch"];
        $icon_color = Lw_theme_mod_set("{$set_id}_sns_icon_color", $set_arr["icon_color"]);
        // 行き先（リンク）が入っている印だけを出す（2026-11-27）。
        // 前は、何も設定していなくても Facebook・LINE・メールの印を、行き先「#」のまま3つ出していた
        // （押すと、同じページが新しいタブで開く）。3つとも行き先が無ければ、印の段ごと出さない
        $sns_items = [];
        for ($i=1; $i <= $number_of_items; $i++) {
            $sns_icon = Lw_theme_mod_set("{$set_id}_sns_".$i."_icon", "");
            $sns_link = trim((string) Lw_theme_mod_set("{$set_id}_sns_".$i."_link", ""));
            if(empty($sns_icon)) {
                // 印が「未選択」の欄は、はじめの印（SNS 1＝facebook・2＝line・3＝mail・4 から先は出さない）
                $sns_icon = lw_footer_sns_default_icon($i);
            }
            if($sns_icon === "none") continue;
            if($sns_link === "" || $sns_link === "#") continue;
            // 行き先を href に出せる形にする（メールアドレスだけなら mailto: を足す・esc_url() を通す）。
            // 出せない行き先（javascript: など）の印は、行き先が無いのと同じなので出さない
            $sns_href = lw_sns_link_href($sns_icon, $sns_link);
            if($sns_href === "") continue;
            $sns_items[] = [ "icon" => $sns_icon, "href" => $sns_href ];
        }
        if(empty($sns_items)) return;
?>
    <nav class="sns_links <?=$set_id?>">
        <ul>
            <?php foreach ($sns_items as $sns_item) : // href は lw_sns_link_href() で esc_url() ずみ ?>
            <li>
                <a href="<?=$sns_item["href"]?>" <?=new_tab()?>>
                    <?php get_template_part('assets/image/icon/'.$sns_item["icon"]); ?>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <style>
        <?php 
        if($ptn === "ptn_1")://ptn_1の場合のhover時の処理
        ?> 
            <?=".".$set_id?>.sns_links ul{
                background-color: <?=$sns_bg_color?>;
            }
        <?php endif; ?>
        <?=".".$set_id?>.sns_links ul li a svg {
            fill : <?=$icon_color?>;
        }
    </style>
<?php
}
//ctm_copyright_custom_arr
if(is_customize_preview()){
    function ctm_copyright_custom_arr($set_arr = []){
        $defaults = [
            "number_of_items" => 3,
            "sns_bg_color_switch" => "on",
            "icon_color_switch" => "on",
        ];
        $set_arr = array_merge($defaults, $set_arr);

        $item = [];
        $item[] = ['radio', 'copy_switch','',  '<h2 class="ctm_ttl_ptn_1">コピーライト部分</h2>', ctm_switch_array_2()];
        $item[] = ['text', 'text','',  '表示テキスト'];
        $item[] = ['color', 'color_text', '', 'テキスト色'];
        $item[] = ['color', 'background_color', '', '背景色'];
        return $item;
    }
}
function Lw_copyright_1_set($set_arr = []) {
    // デフォルト値の設定
    $defaults = [
        "location" => "footer",
        "ptn" => "ptn_2",
        "copy_switch" => "on",
        "text" => get_bloginfo('name')." All Rights Reserved.",
        "color_text" => "#fff",
        "background_color" => "",
    ];
    $set_arr = array_merge($defaults, $set_arr);
    //代入
    $location = $set_arr["location"];
    $ptn = $set_arr["ptn"];
    $class = ".{$location}_{$ptn}_set";
    $set_id = "{$location}_{$ptn}_set";
    $copy_switch = Lw_theme_mod_set("{$set_id}_copy_switch", $set_arr["copy_switch"]);
    $text = Lw_theme_mod_set("{$set_id}_text", $set_arr["text"]);
    $color_text = Lw_theme_mod_set("{$set_id}_color_text", $set_arr["color_text"]);
    $background_color = Lw_theme_mod_set("{$set_id}_background_color", $set_arr["background_color"]);

    if($copy_switch === "on"):
    ?>
    <div class="copyright" style="background-color:<?=$background_color?>;">
        <p style="color:<?=$color_text?>;"><span>©</span><?= date('Y')?> <?=$text?></p>
    </div>
    <?php endif; ?>
<?php
}

/** ----------------------------------------------
 * カスタマイザーのページ以外で
 * カスタマイザーのデータを出し入れするための関数
* ------------------------------------------------- */
if(is_admin()){
    /*
     * 🚨 保存は lw_settings_save_allowed()（functions/settings_save_guard.php）を通ったときだけ。
     *    本物の設定画面の nonce と、管理者の権限を確かめる。2026-11-02 までは確かめておらず、
     *    罠のページから GTM の ID などを書き換えられた（なりすまし送信）。
     *    値を画面に出すときは必ずエスケープする（属性は esc_attr・textarea は esc_textarea）。
     */
    function Lw_theme_mod_text($mod_name = "", $input_type = "text", $df = "", $placeholder = "", $class = "", $rows = "10") {
        // 初期化
        $mod_val = Lw_theme_mod_set($mod_name, $df); // デフォルト値を指定

        // 更新された時の処理（本物の画面から・管理者のときだけ）
        if (isset($_POST[$mod_name]) && lw_settings_save_allowed()) {
            $posted = lw_settings_posted_string($mod_name);
            if ($posted !== null) {
                if ($input_type === 'url' || lw_settings_is_url_field($mod_name)) {
                    $mod_val = lw_settings_sanitize_url($posted);
                } elseif ($input_type === 'textarea') {
                    $mod_val = sanitize_textarea_field($posted);
                } else {
                    $mod_val = sanitize_text_field($posted);
                }
                // POST された値を $mod_name に保存 (テーマモディファイとして保存)
                set_theme_mod($mod_name, $mod_val);
                wp_cache_delete('lw_theme_mod_' . $mod_name, 'lw_theme_mods');
            }
        }

        $name_attr  = esc_attr($mod_name);
        $val_attr   = esc_attr($mod_val);
        $ph_attr    = esc_attr($placeholder);
        $class_attr = esc_attr($class);
        $rows_attr  = esc_attr($rows);

        lw_settings_nonce_field();

        // 入力タイプに応じたHTMLを出力
        switch ($input_type) {
            case 'text':
                echo "<input type='text' name='{$name_attr}' value='{$val_attr}' placeholder='{$ph_attr}' class='{$class_attr}'>";
                break;
            case 'textarea':
                echo "<textarea name='{$name_attr}' cols='30' rows='{$rows_attr}' placeholder='{$ph_attr}' class='{$class_attr}'>" . esc_textarea($mod_val) . "</textarea>";
                break;
            case 'color':
                echo "<input type='color' name='{$name_attr}' value='{$val_attr}' class='{$class_attr}'>";
                break;
            case 'number':
                echo "<input type='number' name='{$name_attr}' value='{$val_attr}' placeholder='{$ph_attr}' class='{$class_attr}'>";
                break;
            case 'email':
                echo "<input type='email' name='{$name_attr}' value='{$val_attr}' placeholder='{$ph_attr}' class='{$class_attr}'>";
                break;
            case 'tel':
                echo "<input type='tel' name='{$name_attr}' value='{$val_attr}' placeholder='{$ph_attr}' class='{$class_attr}'>";
                break;
            case 'url':
                echo "<input type='url' name='{$name_attr}' value='{$val_attr}' placeholder='{$ph_attr}' class='{$class_attr}'>";
                break;
            case 'password':
                echo "<input type='password' name='{$name_attr}' value='{$val_attr}' placeholder='{$ph_attr}' class='{$class_attr}'>";
                break;
            case 'hidden':
                echo "<input type='hidden' name='{$name_attr}' value='{$val_attr}' class='{$class_attr}'>";
                break;
            case 'range':
                if ($mod_val == "50") {
                    $val_attr = "";
                }
                echo "<input type='range' name='{$name_attr}' value='{$val_attr}' class='{$class_attr}'>";
                break;
        }
    }
    // $show_empty … 先頭に「未選択」（$placeholder）の行を出すか。false で出さない
    //   （アクセス解析設定の「ログインしている場合」は、未選択でも実際は「数える」で動いていた・2026-11-28 ステップ16 の指摘 1）
    function Lw_theme_mod_select($mod_name = "", $options = array(), $df = "", $placeholder = "", $class = "", $show_empty = true) {
        // 初期化
        $mod_val = Lw_theme_mod_set($mod_name, $df); // デフォルト値を指定
        $options = is_array($options) ? $options : array();

        // 更新された時の処理（本物の画面から・管理者のときだけ。選択肢にある値か「未選択」だけを受け付ける）
        if (isset($_POST[$mod_name]) && lw_settings_save_allowed()) {
            $posted = lw_settings_posted_string($mod_name);
            if ($posted !== null && ($posted === '' || array_key_exists($posted, $options))) {
                $mod_val = $posted;
                // POST された値を $mod_name に保存 (テーマモディファイとして保存)
                set_theme_mod($mod_name, $mod_val);
                wp_cache_delete('lw_theme_mod_' . $mod_name, 'lw_theme_mods');
            }
        }

        $selected = (string) $mod_val;

        lw_settings_nonce_field();

        // セレクトボックスを生成
        echo "<select name='" . esc_attr($mod_name) . "' class='" . esc_attr($class) . "' id='cus_pr_" . esc_attr($mod_name) . "'>";
        if ($show_empty) {
            if ($placeholder) {
                echo "<option value=''>" . esc_html($placeholder) . "</option>";
            } else {
                echo "<option value=''>未選択</option>";
            }
        }
        foreach ($options as $key => $option) {
            $sel = ($selected === (string) $key) ? ' selected' : '';
            echo "<option value='" . esc_attr($key) . "'{$sel}>" . esc_html($option) . "</option>";
        }
        echo "</select>";
    }
    function Lw_theme_mod_radio($mod_name = "", $options = array(), $df = "", $class = "") {
        // 初期化
        $mod_val = Lw_theme_mod_set($mod_name, $df); // デフォルト値を指定
        $options = is_array($options) ? $options : array();

        // 更新された時の処理（本物の画面から・管理者のときだけ。選択肢にある値だけを受け付ける）
        if (isset($_POST[$mod_name]) && lw_settings_save_allowed()) {
            $posted = lw_settings_posted_string($mod_name);
            if ($posted !== null && array_key_exists($posted, $options)) {
                $mod_val = $posted;
                // POST された値を $mod_name に保存 (テーマモディファイとして保存)
                set_theme_mod($mod_name, $mod_val);
                wp_cache_delete('lw_theme_mod_' . $mod_name, 'lw_theme_mods');
            }
        }

        lw_settings_nonce_field();

        // ラジオボタンの生成
        echo "<div class='Lw_radio-group " . esc_attr($class) . "' id='cus_pr_" . esc_attr($mod_name) . "'>";
        foreach ($options as $key => $option) {
            $checked = ((string) $mod_val === (string) $key) ? 'checked' : '';
            echo "<label>";
            echo "<input type='radio' name='" . esc_attr($mod_name) . "' value='" . esc_attr($key) . "' $checked>";
            echo esc_html($option);
            echo "</label>";
        }
        echo "</div>";
    }
    
    function Lw_theme_mod_media($mod_name = "", $class = "", $btn_text = "メディアの選択", $df = "") {
        // 初期化
        if (!is_admin()) {
            return;
        }
    
        $img_value = get_theme_mod($mod_name, $df); // 保存された値、またはデフォルト値を取得
    
        // 更新処理（本物の画面から・管理者のときだけ。http・https の URL だけを受け付ける）
        if (isset($_POST[$mod_name]) && lw_settings_save_allowed()) {
            $posted = lw_settings_posted_string($mod_name);
            if ($posted !== null) {
                $img_value = lw_settings_sanitize_url($posted);
                set_theme_mod($mod_name, $img_value);
                wp_cache_delete('lw_theme_mod_' . $mod_name, 'lw_theme_mods');
            }
        }

        if (empty($btn_text)) {
            $btn_text = "メディアの選択";
        }
        lw_settings_nonce_field();
        ?>
        <div class="costom_post_media_select">
            <?php 
            $uploade = $mod_name; 
            $uploade_url = "{$mod_name}_url"; 
            $uploade_id = "{$mod_name}_id"; 
            ?>
            <input type="hidden" name="<?php echo esc_attr($uploade); ?>" class="editor_input" id="<?php echo esc_attr($uploade_url); ?>" value="<?php echo esc_url($img_value); ?>"/>
            <input type="hidden" name="<?php echo esc_attr($uploade_id); ?>" id="<?php echo esc_attr($uploade_id); ?>" value=""/>
            
            <div class="preview_img" id="<?php echo esc_attr($uploade); ?>_past_preview">
            <?php if ($img_value): ?>
                <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $img_value)): ?>
                    <img loading="lazy" src="<?php echo esc_url($img_value); ?>" alt="Preview">
                <?php elseif (preg_match('/\.(mp4|webm|ogg)$/i', $img_value)): ?>
                    <video src="<?php echo esc_url($img_value); ?>" controls></video>
                <?php endif; ?>
            <?php endif; ?>
            </div>
            <div class="preview_img" id="<?php echo esc_attr($uploade); ?>_preview"></div>
            <div class="btn">
                <button
                    class="add_upload_media"
                    data-targetId="<?php echo esc_attr($uploade); ?>"
                    data-title="ファイルアップロード"
                    data-library=""
                    data-frame="select"
                    data-button="選択"
                    data-multiple="false"
                    data-preview="true"><?php echo esc_html($btn_text); ?></button>
                <button
                    class="remove_upload_media"
                    data-targetId="<?php echo esc_attr($uploade); ?>"
                    href="#">削除</button>
            </div>
        </div>
        <?php
    }
    
    
}

if (is_customize_preview()) {
    // フッターの各パターンの「ウィジェットエリア部分」。スイッチを「表示する」にしても、部品を置いていなければ
    // 何も出ない（templates/footer/widget.php）ので、どこに置いた部品の話かを一言で知らせる（2026-11-27）
    function ctm_footer_widget_custom_arr() {
        $item = [];
        $item[] = ['radio', 'widget_switch', '', '<h2 class="ctm_ttl_ptn_1" style="margin-top:-18px;">ウィジェットエリア部分</h2>「外観」→「ウィジェット」の「フッター（上・左／中央／右）」に置いた部品を、表示するかどうかです。置いていないときは、何も出ません。', ctm_switch_array_2()];
        return $item;
    }
    function ctm_footer_menu_custom_arr() {
        $item = [];
        $item[] = ['select', 'menu_select', '', '<h2 class="ctm_ttl_ptn_1">メニュー部分</h2>メニューセレクト', ctm_menu_arr()];
        return $item;
    }
}
function lw_footer_menu($ptn = "ptn_2") {
    $location = "footer";
    $footer_menu_id_select = Lw_theme_mod_set("footer_{$ptn}_set_menu_select");
    $footer_menu_id_select = Lw_put_text("footer_menu_select", $footer_menu_id_select);
    
    wp_nav_menu(
        array(
            'menu' => !empty($footer_menu_id_select) ? $footer_menu_id_select : null,
            'theme_location' => empty($footer_menu_id_select) ? $location : null,
            'container' => false,
            'fallback_cb' => false,
        )
    ); 
}