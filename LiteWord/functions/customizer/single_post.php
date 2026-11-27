<?php
if ( !defined( 'ABSPATH' ) ) exit;
add_action( 'customize_register', 'single_post_custom' );
function single_post_custom( $wp_customize ) {
    
    // -----------------------
    // パネル_パーツスイッチ
    // -----------------------
    $panel = 'single_post';
    $wp_customize->add_panel(
        $panel, // パネルID
        array(
            'title'    => 'デザイン設定 - 投稿ページ',
            'priority' => 120,
        )
    );

    // -----------------------
    // カラム設定
    // -----------------------
    $set_ttl = 'カラム設定'; // セクションタイトル
    $sec = 'single_post_layout_clm_sec'; // セクションID
    $set = 'single_post_layout'; // 入力ID
    $wp_customize->add_section($sec, ['title' => $set_ttl, 'panel' => $panel]);

    // コントロール
    $items = [
        [
            ['radio', 'clm', '', 'カラム設定', ['clm_1' => '1カラム', '' => '2カラム（右サイドバー）','clm_2_left' => '2カラム（左サイドバー）']],
        ]
    ];
    customize_set($items, $set, $sec, $wp_customize);  

     // -----------------------
    // パンくずリスト
    // -----------------------
    $set_ttl = 'パンくずリスト設定'; // セクションタイトル
    $sec = 'single_post_breadcrumb_sec'; // セクションID
    $set = 'single_post_layout'; // 入力ID
    $wp_customize->add_section($sec, ['title' => $set_ttl, 'panel' => $panel]);

    // コントロール
    $items = [
        [
            ['radio', 'breadcrumb_ptn', '', 'パターンの選択', 
                [
                    ''=>'未選択',
                    'ptn_1'=>'パターン１', 
                    'ptn_2' => 'パターン２',
                    'none' => '非表示'
                ],
            ],
        ]
    ];
    customize_set($items, $set, $sec, $wp_customize);   

    // -----------------------
    // ファーストビュー
    // -----------------------
    $set_ttl = 'ファーストビュー設定'; // セクションタイトル
    $sec = 'single_post_layout_fv_sec'; // セクションID
    $set = 'single_post_layout'; // 入力ID
    $wp_customize->add_section($sec, ['title' => $set_ttl, 'panel' => $panel]);

    // コントロール
    $items = [
        [
            // パターン３は投稿ごとの設定（custom_post/post.php）では選べるのに、ここでは選べなかった（2026-11-27 に足した）
            ['radio', 'fv_ptn', '', 'FVパターンの選択', [''=>'パターン１', 'fv_ptn_2' => 'パターン２', 'fv_ptn_3' => 'パターン３', 'fv_ptn_short_code' => 'ショートコード']],
            // ↓「ショートコード」を選んだ時だけ出る入力欄。ラジオの直下に置きたいのでここで登録する。
            //   出し分け（active_callback）とJSは functions/customizer/single/ptn_short_code.php にある
            ['text', 'fv_ptn_short_code_put', '', 'ショートコードを入力してください'],
            ['radio', 'fv_category', '', 'カテゴリー', [''=>'表示', 'none' => '非表示']],
        ]
    ];
    customize_set($items, $set, $sec, $wp_customize);   

     // -----------------------
    // 投稿日時・更新日時
    // -----------------------
    $set_ttl = '投稿日時・更新日時'; // セクションタイトル
    $sec = 'single_post_layout_date_sec'; // セクションID
    $set = 'single_post_layout'; // 入力ID
    $wp_customize->add_section($sec, ['title' => $set_ttl, 'panel' => $panel]);

    // コントロール
    $items = [
        [
            ['radio', 'fv_date', '', '投稿日時', [''=>'表示する', 'none' => '非表示（見た目のみ）' , 'none_all' => '見た目も検索にも表示しない']],
            ['radio', 'fv_date_update', '', '更新日時', [''=>'表示する', 'none' => '非表示（見た目のみ）' , 'none_all' => '見た目も検索にも表示しない']],
            
        ]
    ];
    customize_set($items, $set, $sec, $wp_customize);   
    
    // -----------------------
    // 見出し
    // -----------------------
    $set_ttl = '見出し設定'; // セクションタイトル
    $sec = 'single_post_layout_heading_sec'; // セクションID
    $set = 'single_post_layout'; // 入力ID
    $wp_customize->add_section($sec, ['title' => $set_ttl, 'panel' => $panel]);
    // コントロール
    $items = [
        [
            ['select', 'heading_2', '■ 見出し2', 'デザインパターンの選択', ctm_heading_arr()],
            ['select', 'heading_3', '■ 見出し3', 'デザインパターンの選択', ctm_heading_arr()],
            ['select', 'heading_4', '■ 見出し4', 'デザインパターンの選択', ctm_heading_arr()],
          
        ]
    ];
    customize_set($items, $set, $sec, $wp_customize);   

    // -----------------------
    // 目次
    // -----------------------
    $set_ttl = '目次設定'; // セクションタイトル
    $sec = 'single_post_layout_toc_sec'; // セクションID
    $set = 'single_post_layout'; // 入力ID
    $wp_customize->add_section($sec, ['title' => $set_ttl, 'panel' => $panel]);
    // コントロール
    $items = [
        [
            ['radio', 'toc_switch', '表示設定', '', ctm_switch_array_2()],
            ['radio', 'toc_ptn', 'パターンの選択', '', [
                "ptn_1" => "パターン１",
                "ptn_2" => "パターン２",
            ]],
            ['radio', 'toc_conditions', '出現条件', '', [
                "heading_2" => "「見出し2」が2つ以上の時",
                "heading_3" => "「見出し2」が3つ以上の時",
                "heading_4" => "「見出し2」が4つ以上の時",
                "heading_5" => "「見出し2」が5つ以上の時",
                "heading_6" => "「見出し2」が6つ以上の時",
            ]],
            ['radio', 'toc_ttl_switch', '目次タイトル', '', ctm_switch_array_2()],
            ['text', 'toc_ttl_text', '', ''],
          
        ]
    ];
    customize_set($items, $set, $sec, $wp_customize);   

    // -----------------------
    // シェアボタンの設定
    // -----------------------
    $set_ttl = 'シェアボタンの設定'; // セクションタイトル
    $sec = 'single_post_layout_share_button_sec'; // セクションID
    $set = 'single_post_layout_share_button'; // 入力ID
    $wp_customize->add_section($sec, ['title' => $set_ttl, 'panel' => $panel]);
    // コントロール
    $items = [
        [
            ['radio', 'title_btm_switch', '','<h2 class="ctm_ttl_ptn_1">タイトル下（記事冒頭）</h2>',  ctm_switch_array_2()],
            ['icon_select', 'title_btm_sns_1', '','<h3 class="ctm_ttl_ptn_2">シェア先の選択</h3>',  ctm_sns_share_icon_arr()],
            ['icon_select', 'title_btm_sns_2', '','',  ctm_sns_share_icon_arr()],
            ['icon_select', 'title_btm_sns_3', '','',  ctm_sns_share_icon_arr()],
            ['icon_select', 'title_btm_sns_4', '','',  ctm_sns_share_icon_arr()],
            ['icon_select', 'title_btm_sns_5', '','',  ctm_sns_share_icon_arr()],
            ['radio', 'post_btm_switch', '','<br><br><h2 class="ctm_ttl_ptn_1">投稿下</h2>',  ctm_switch_array_2()],
            ['icon_select', 'post_btm_sns_1', '','<h3 class="ctm_ttl_ptn_2">シェア先の選択</h3>',  ctm_sns_share_icon_arr()],
            ['icon_select', 'post_btm_sns_2', '','',  ctm_sns_share_icon_arr()],
            ['icon_select', 'post_btm_sns_3', '','',  ctm_sns_share_icon_arr()],
            ['icon_select', 'post_btm_sns_4', '','',  ctm_sns_share_icon_arr()],
            ['icon_select', 'post_btm_sns_5', '','',  ctm_sns_share_icon_arr()],

        ]
    ];
    customize_set($items, $set, $sec, $wp_customize);

    // -----------------------
    // 関連記事（templates/post_list_related/1/）
    // -----------------------
    $set_ttl = '関連記事'; // セクションタイトル
    $sec = 'single_post_related_sec'; // セクションID
    $set = 'single_post_related'; // 入力ID
    $wp_customize->add_section($sec, ['title' => $set_ttl, 'panel' => $panel]);
    // コントロール
    // ⚠️ 空（未選択）＝サイト全体。設定を触っていないサイトの出方を変えないため、既定は今までの動きにしてある
    $items = [
        [
            ['radio', 'fill', '', '同じカテゴリーの記事が6件に足りないとき、どこから補うか<br><small>「同じ親カテゴリーの中だけ」は、記事のカテゴリーのいちばん上の親と、その下の子カテゴリーの記事から補います。</small>',
                [
                    ''       => 'サイト全体から補う',
                    'parent' => '同じ親カテゴリーの中だけ',
                    'none'   => '補わない',
                ],
            ],
        ]
    ];
    customize_set($items, $set, $sec, $wp_customize);
}