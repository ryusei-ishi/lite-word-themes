<?php
if (!defined('ABSPATH')) exit;

/**
 * コメント機能の完全無効化
 *
 * カスタマイザーで「投稿下のコメント機能」がOFFの場合に読み込まれる。
 * フロントエンドの表示だけでなく、API経由のコメント投稿も防ぐ。
 *
 * 止めるのは「表に出すとき」と「届いたとき」だけ。保存される値（投稿ごとの「コメント・ピンバックを受け付けるか」、
 * 設定の「ディスカッション」の値）は、読むときも書くときも変えない。止めている間に新しく作った投稿も、
 * 設定どおりの値で保存される。スイッチを ON にする・テーマを替えると、そのまま元に戻る。
 */

/**
 * 1. 全投稿のコメント受付を閉じる
 *    wp-comments-post.php から送られたコメントも、WordPress が DB に入れる前に comments_open() を見て断る。
 *    トラックバックとピンバックは pings_open() を見て断る
 */
add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);

/**
 * 2. 既存コメントを非表示にする
 */
add_filter('comments_array', '__return_empty_array', 10, 2);

/**
 * 3. REST API: コメントエンドポイントを無効化。ログインしていない人のコメントも受け付けない
 */
add_filter('rest_endpoints', 'lw_disable_comments_rest_endpoint');
function lw_disable_comments_rest_endpoint($endpoints) {
    unset($endpoints['/wp/v2/comments']);
    unset($endpoints['/wp/v2/comments/(?P<id>[\\d]+)']);
    return $endpoints;
}
add_filter('rest_allow_anonymous_comments', '__return_false');

/**
 * 4. XML-RPC: コメント・ピンバックのメソッドを無効化
 *    （XML-RPC そのものは止めない。アプリなどの連携が使うため）
 */
add_filter('xmlrpc_methods', 'lw_disable_comments_xmlrpc');
function lw_disable_comments_xmlrpc($methods) {
    unset($methods['wp.newComment']);
    unset($methods['wp.getCommentCount']);
    unset($methods['wp.getComment']);
    unset($methods['wp.getComments']);
    unset($methods['wp.deleteComment']);
    unset($methods['wp.editComment']);
    unset($methods['wp.getCommentStatusList']);
    unset($methods['pingback.ping']);
    unset($methods['pingback.extensions.getPingbacks']);
    return $methods;
}

/**
 * 5. ピンバックの宛先を知らせない（X-Pingback のヘッダーと、bloginfo('pingback_url') で出す <link rel="pingback">）
 */
add_filter('wp_headers', 'lw_disable_comments_pingback_header');
function lw_disable_comments_pingback_header($headers) {
    unset($headers['X-Pingback']);
    return $headers;
}
add_filter('bloginfo_url', 'lw_disable_comments_pingback_url', 10, 2);
function lw_disable_comments_pingback_url($output, $show) {
    return $show === 'pingback_url' ? '' : $output;
}

/**
 * 6. 通知のメールを止める
 *    （プラグインなどが別の道でコメントを入れても、管理者・投稿者に「新しいコメント」「承認待ち」のメールを出さない。
 *      設定の「メールで通知する」の値は変えず、送る直前のフィルターで止める）
 */
add_filter('notify_moderator', '__return_false');
add_filter('notify_post_author', '__return_false');

/**
 * 7. コメントのフィードを出さない（/comments/feed/・投稿ごとの …/feed/ は 404。<head> にもリンクを出さない）
 */
add_filter('feed_links_show_comments_feed', '__return_false');
add_action('template_redirect', 'lw_disable_comments_feed', 1);
function lw_disable_comments_feed() {
    if (is_comment_feed()) {
        wp_die('コメントのフィードはありません。', 'コメント無効', ['response' => 404]);
    }
}

/**
 * 8. 管理画面: コメントメニューを非表示
 */
add_action('admin_menu', 'lw_disable_comments_admin_menu', 999);
function lw_disable_comments_admin_menu() {
    remove_menu_page('edit-comments.php');
}

/**
 * 9. 管理バー: コメントアイコンを非表示
 */
add_action('wp_before_admin_bar_render', 'lw_disable_comments_admin_bar');
function lw_disable_comments_admin_bar() {
    global $wp_admin_bar;
    $wp_admin_bar->remove_menu('comments');
}

/**
 * 10. ダッシュボード: コメントウィジェットを削除
 */
add_action('wp_dashboard_setup', 'lw_disable_comments_dashboard');
function lw_disable_comments_dashboard() {
    remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
}

/**
 * 11. 編集画面の「ディスカッション」を出さない（受け付けないので、開いたつもりで開かない欄を残さない）
 *     見えなくするだけで、投稿の種類の「comments」の対応や、保存される値には触らない
 *     （対応を外すと、新しい投稿が「受け付けない」で保存されるため）。
 */
// ブロックエディター: 右の欄の「ディスカッション」の行
add_action('enqueue_block_editor_assets', 'lw_disable_comments_editor_panel');
function lw_disable_comments_editor_panel() {
    wp_add_inline_script(
        'wp-edit-post',
        '( function () { try { wp.data.dispatch( "core/editor" ).removeEditorPanel( "discussion-panel" ); } catch ( e ) {} } )();'
    );
}
// クラシックエディター: 「ディスカッション」の箱は、見えなくするだけにする。箱を外すと欄が送られず、
// 保存のたびに WordPress が「受け付けない」で保存する（_wp_translate_postdata()）。「コメント」「トラックバック送信」の箱は外す
add_action('add_meta_boxes', 'lw_disable_comments_meta_boxes', 100, 1);
function lw_disable_comments_meta_boxes($post_type) {
    remove_meta_box('commentsdiv', $post_type, 'normal');
    remove_meta_box('trackbacksdiv', $post_type, 'normal');
}
add_action('admin_head-post.php', 'lw_disable_comments_status_box_css');
add_action('admin_head-post-new.php', 'lw_disable_comments_status_box_css');
function lw_disable_comments_status_box_css() {
    echo '<style>#commentstatusdiv,label[for="commentstatusdiv-hide"]{display:none!important}</style>' . "\n";
}
