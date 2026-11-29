<?php
if ( !defined( 'ABSPATH' ) ) exit;

// 閲覧権限の取得・判定（管理画面／フロントの両方で使う）
get_template_part('./functions/membership/roles');

// 会員限定ページの一時停止（サービス開始前など）。判定は roles.php の lw_check_view_permission() から呼ばれる
get_template_part('./functions/membership/pause');

// 会員登録（ショートコード [lw_member_register]）。中で管理画面／フロントを分けている
get_template_part('./functions/membership/register/index');

// 会員を管理画面から締め出す（管理バーを消す＋wp-adminを開かせない）
// ⚠️ 管理バーはフロント・締め出しは管理画面で効くので、is_admin() の外で読み込む
get_template_part('./functions/membership/lock_admin');

// 会員限定の記事に入れた写真・PDF のファイルを守る（既定 OFF・保存の検知が管理画面／REST の両方で要る）
get_template_part('./functions/membership/protect_files/index');

// 会員用のログアウト（会員限定ページの中＋メニュー・既定 OFF）。中で管理画面／フロントを分けている
get_template_part('./functions/membership/logout/index');

if(is_admin()){
    get_template_part('./functions/membership/restrict_admin');
    // カテゴリー単位の設定（カテゴリー編集画面・一覧の列）
    get_template_part('./functions/membership/restrict_category');
    // 権限（ロール）の名前変更・追加・削除（ユーザーメニュー内）
    get_template_part('./functions/membership/roles_admin/index');
}else{
    get_template_part('./functions/membership/restrict_front');
    // REST API・RSS・メディア一覧からの本文の流出止め（ページ以外の経路）
    get_template_part('./functions/membership/restrict_api');
    // 標準のブロック（最新の投稿・クエリーループの本文と抜粋・block-renderer）からの本文の流出止め（restrict_api の関数を使う）
    get_template_part('./functions/membership/restrict_blocks');
    // ログイン画面の差し替えとログイン失敗時の処理（wp-login.php でも読み込まれる）
    get_template_part('./functions/membership/login_handler');
    // 止めた画面で、外の SEO プラグインに記事の説明文を出させない（login_handler の lw_membership_block() から呼ぶ）
    get_template_part('./functions/membership/blocked_seo');
}
