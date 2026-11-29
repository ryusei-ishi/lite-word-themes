<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- 共通関数 ---------- */
require_once __DIR__ . '/functions.php';

/* ---------- CSS ---------- */
wp_enqueue_style(
	'lw_seo_bulk_edit',
	get_template_directory_uri() . '/functions/seo/css/lw_seo_bulk_edit.css',
	[],
	css_version(),
	'all'
);

/* ---------- 保存の前に ID を整える（2026-11-28 ステップ16 の指摘 5） ----------
 * 日本語入力のまま打った全角の英数字・記号（Ｇ－ や Ｇー）を半角に、空白を取ってから、下の Lw_theme_mod_text() が保存する。
 * 保存そのものと、保存してよいかの確かめ（settings_save_guard.php）は Lw_theme_mod_text() が行う */
$lw_analysis_saved  = false;
$lw_analysis_posted = [];
if ( lw_settings_save_allowed() ) {
	foreach ( [ 'seo_set_google_analytics_id', 'seo_set_gtm_id' ] as $lw_analysis_key ) {
		$lw_analysis_val = lw_settings_posted_string( $lw_analysis_key );
		if ( null === $lw_analysis_val ) {
			continue;
		}
		$lw_analysis_val = mb_convert_kana( $lw_analysis_val, 'as', 'UTF-8' );
		$lw_analysis_val = str_replace( [ 'ー', '−', '‐', '―' ], '-', $lw_analysis_val );
		$lw_analysis_val = preg_replace( '/\s+/u', '', $lw_analysis_val );
		$_POST[ $lw_analysis_key ]             = wp_slash( $lw_analysis_val );
		$lw_analysis_posted[ $lw_analysis_key ] = $lw_analysis_val;
	}
	$lw_analysis_saved = isset( $lw_analysis_posted['seo_set_google_analytics_id'] );
}

/* ---------- 保存した ID の形を見る（G- / GTM- で始まらないと、表に効かないタグが出る） ---------- */
if ( ! function_exists( 'lw_analysis_id_hint' ) ) {
	function lw_analysis_id_hint( $mod_name, $pattern, $message ) {
		$val = (string) get_theme_mod( $mod_name, '' );
		if ( '' !== $val && ! preg_match( $pattern, $val ) ) {
			echo '<p class="lw-seo-field-error">' . esc_html( $message ) . '</p>';
		}
	}
}
?>

<div class="none_plugin_message"></div>

<!-- =======================================================
     アクセス解析設定
     ======================================================= -->
<div class="lw_seo_base_setting">
	<div class="lw-page-title-with-help">
		<?php // 押した名前（ダッシュボード・左のメニュー「アクセス解析設定」）とそろえた。2026-11-28 まで「アクセス解析」（ステップ16 の指摘 7） ?>
		<h1>アクセス解析設定</h1>
		<?php lw_voice_help_button( 'lw-analysis-guide' ); ?>
	</div>
	<?php lw_voice_help_text( 'lw-analysis-guide', lw_get_analysis_guide_text() ); ?>
    <div class="lw_seo_base_setting_form_in">
        <form method="post">
            <h2>Google関係</h2>
            <?php
            // 保存したあとの知らせ（ステップ13 の Lw SEO基本設定と同じ形・2026-11-28 ステップ16 の指摘 2）。
            // この画面にも .none_plugin_message があるので、WordPress の .notice は使わない（assets/css/admin.css が隠す）
            if ( $lw_analysis_saved ) :
            ?>
                <div class="lw-seo-saved-notice" role="status"><p>設定を保存しました。</p></div>
                <?php if ( '' !== ( $lw_analysis_posted['seo_set_google_analytics_id'] ?? '' ) && '' !== ( $lw_analysis_posted['seo_set_gtm_id'] ?? '' ) ) : // 指摘 8 ?>
                    <div class="lw-seo-saved-notice is-warn" role="status"><p>アナリティクス ID とタグマネージャー ID の両方に入っています。二重に数えることがあるので、はじめての方はアナリティクス ID だけにしてください。</p></div>
                <?php endif; ?>
            <?php endif; ?>

            <h3>アナリティクス ID</h3>
            <?php Lw_theme_mod_text( 'seo_set_google_analytics_id' ); ?>
            <?php lw_analysis_id_hint( 'seo_set_google_analytics_id', '/^G-[A-Z0-9]+$/', '測定ID は G- で始まります。Googleアナリティクスの「データストリーム」の画面で確かめてください。' ); ?>
            <p class="description">例）G-XXXXXXXXXX</p>
            <h3>タグマネージャー ID</h3>
            <?php Lw_theme_mod_text( 'seo_set_gtm_id' ); ?>
            <?php lw_analysis_id_hint( 'seo_set_gtm_id', '/^GTM-[A-Z0-9]+$/', 'タグマネージャー ID は GTM- で始まります。' ); ?>
            <p class="description">例）GTM-XXXXXXX</p>
            <h3>ログインしている場合</h3>
            <?php
            // 2026-11-28 まで、問い「管理者・編集者はアクセス解析を無効にしますか？」に選択肢「有効にする／無効にする」で向きがねじれ、
            // はじめは「未選択」なのに実際は数えていた（google.php の lw_should_track() は off のときだけ数えない）。
            // 保存する値（on・off）は変えない。保存していないときは今の動き（on＝数える）を選んだ形で出す（ステップ16 の指摘 1）
            ?>
            <p>ログインしている管理者・編集者のアクセスも数えますか？</p>
            <?php Lw_theme_mod_select( 'seo_set_admin_switch', [
                'off' => '数えない（おすすめ）',
                'on'  => '数える',
            ], 'on', '', 'lw-seo-select', false ); ?>


            <br><br><input type="submit" value="保存" class="button">
        </form>
    </div>
</div>

<!-- ====================================
     初心者向けガイド（formの外に配置）
     ==================================== -->
<div class="lw_seo_base_setting">
    <div class="lw-guide-section">
        <?php lw_guide_header( 'アクセス解析ガイド（初心者向け）', 'chart-area' ); ?>

        <div class="lw-guide-content">
            <!-- イントロダクション -->
            <div class="lw-guide-intro">
                <p>
                    <strong>アクセス解析とは？</strong><br>
                    アクセス解析は、あなたのウェブサイトに「誰が」「いつ」「どこから」「どのページを」訪問したかを記録・分析するためのツールです。
                    これにより、サイトの人気ページ、訪問者の行動パターン、効果的な集客方法などを把握することができます。
                    Googleが提供する無料のアクセス解析ツールを使うことで、初心者でも簡単にサイトの分析を始められます。
                </p>
            </div>

            <!-- Googleアナリティクス -->
            <?php lw_guide_item( 'Googleアナリティクス ID', 'guide-analytics', function() { ?>
                    <p>
                        <strong>Googleアナリティクス</strong>は、Googleが提供する世界で最も使われているアクセス解析ツールです。
                        完全無料で利用でき、以下のような情報を詳しく把握できます。
                    </p>
                    <ul>
                        <li><strong>訪問者数：</strong>サイトに何人が訪れたか</li>
                        <li><strong>ページビュー：</strong>どのページが何回見られたか</li>
                        <li><strong>滞在時間：</strong>訪問者がどれくらいサイトに滞在したか</li>
                        <li><strong>流入元：</strong>Google検索、SNS、他サイトなど、どこから来たか</li>
                        <li><strong>デバイス：</strong>パソコン、スマホ、タブレットの割合</li>
                        <li><strong>地域：</strong>訪問者がどの地域からアクセスしているか</li>
                    </ul>
                    <div class="lw-guide-example">
                        <div class="lw-guide-example-label">IDの形式</div>
                        <?php // 旧ユニバーサルアナリティクス（UA-）の行は外した。Google が計測を終えている（2026-11-28 ステップ16 の指摘 6） ?>
                        <code>G-XXXXXXXXXX</code>（GA4の場合）
                    </div>
                    <p style="margin-top: 12px;">
                        <strong>設定手順：</strong><br>
                        1. <a href="https://analytics.google.com/" target="_blank" rel="noopener">Googleアナリティクス</a>にアクセスしてGoogleアカウントでログイン<br>
                        2. 「管理」→「プロパティを作成」でサイトを登録<br>
                        3. 発行された「測定ID」（G-XXXXXXXXXXの形式）をこの欄に入力
                    </p>
            <?php }, 'chart-bar' ); ?>

            <!-- Googleタグマネージャー -->
            <?php lw_guide_item( 'Googleタグマネージャー ID', 'guide-gtm', function() { ?>
                    <p>
                        <strong>Googleタグマネージャー（GTM）</strong>は、サイトに様々な「タグ」を簡単に管理・設置できるツールです。
                        タグとは、アクセス解析や広告トラッキングなどのためにサイトに埋め込む小さなコードのことです。
                    </p>
                    <p>
                        <strong>GTMを使うメリット：</strong>
                    </p>
                    <ul>
                        <li><strong>一元管理：</strong>アナリティクス、広告タグ、ヒートマップツールなど、複数のタグを一箇所で管理</li>
                        <li><strong>簡単設定：</strong>HTMLを直接編集せずに、ブラウザ上でタグの追加・削除が可能</li>
                        <li><strong>高度な計測：</strong>ボタンクリック、スクロール、フォーム送信などの行動を詳細に追跡</li>
                        <li><strong>サイト軽量化：</strong>タグを効率的に読み込むため、サイトの表示速度を維持</li>
                    </ul>
                    <div class="lw-guide-example">
                        <div class="lw-guide-example-label">IDの形式</div>
                        <code>GTM-XXXXXXX</code>
                    </div>
                    <p style="margin-top: 12px;">
                        <strong>初心者へのアドバイス：</strong><br>
                        まずはGoogleアナリティクスのみ設定すれば十分です。
                        GTMは、複数のツールを導入したい場合や、より詳細な計測をしたい場合に検討してください。
                    </p>
            <?php }, 'tag' ); ?>

            <!-- 管理者除外設定 -->
            <?php lw_guide_item( '管理者・編集者の除外設定', 'guide-admin-switch', function() { ?>
                    <p>
                        この設定は、サイト管理者や編集者がログインしている状態でサイトを見たときに、
                        そのアクセスをカウントするかどうかを選択できます。
                    </p>
                    <p>
                        <?php // 上の欄の選択肢「数えない（おすすめ）／数える」と同じ言葉にそろえた（2026-11-28 ステップ16 の指摘 1） ?>
                        <strong>「数えない」をおすすめする理由：</strong>
                    </p>
                    <ul>
                        <li><strong>正確なデータ：</strong>自分自身のアクセスが含まれないため、実際の訪問者数を正確に把握できます</li>
                        <li><strong>ノイズ除去：</strong>記事の編集確認やデザインチェックなどのアクセスが除外されます</li>
                        <li><strong>分析精度向上：</strong>純粋なユーザー行動のみを分析できます</li>
                    </ul>
                    <div class="lw-guide-example">
                        <div class="lw-guide-example-label">設定の選び方</div>
                        <strong>数えない（おすすめ）：</strong>管理者・編集者のアクセスは数えない<br>
                        <strong>数える：</strong>全てのアクセスを数える（テスト時など）
                    </div>
            <?php }, 'admin-users' ); ?>

            <!-- FAQ -->
            <?php lw_guide_item( 'よくある質問', 'guide-faq', function() { ?>
                <div class="lw-guide-faq">
                    <div class="lw-guide-faq-item">
                    <div class="lw-guide-faq-q">アナリティクスとタグマネージャー、両方設定する必要がありますか？</div>
                    <div class="lw-guide-faq-a">
                        <div class="lw-guide-faq-a-content">
                            いいえ、両方設定する必要はありません。
                            <ul>
                                <li><strong>初心者の方：</strong>Googleアナリティクス IDのみ設定すれば、基本的なアクセス解析は十分できます</li>
                                <li><strong>中級者以上：</strong>タグマネージャーを使う場合は、アナリティクスのタグもGTM経由で設定するのが一般的です。その場合、ここではGTM IDのみ設定します</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="lw-guide-faq-item">
                    <div class="lw-guide-faq-q">設定後、すぐにデータが見れますか？</div>
                    <div class="lw-guide-faq-a">
                        <div class="lw-guide-faq-a-content">
                            Googleアナリティクスの「リアルタイム」レポートでは、設定直後から訪問者を確認できます。
                            ただし、詳細なレポートデータは24〜48時間後から表示されます。
                            まずは自分でサイトを訪問して、リアルタイムレポートでカウントされるか確認してみましょう。
                            <?php // おすすめの「数えない」のままログインして開くと数えられず、設定を間違えたと思いやすい（2026-11-28 ステップ16 の指摘 4） ?>
                            管理者・編集者のアクセスを「数えない」にしているときは、ログインしていないブラウザ（シークレットウィンドウ・スマホなど）で開いて確かめてください。
                        </div>
                    </div>
                </div>

                <div class="lw-guide-faq-item">
                    <div class="lw-guide-faq-q">IDはどこで確認できますか？</div>
                    <div class="lw-guide-faq-a">
                        <div class="lw-guide-faq-a-content">
                            <strong>Googleアナリティクス：</strong>
                            アナリティクスにログイン → 左下の「管理」（歯車アイコン）→ プロパティ列の「データストリーム」→ 該当のストリームをクリック → 「測定ID」
                            <br><br>
                            <strong>Googleタグマネージャー：</strong>
                            タグマネージャーにログイン → コンテナ名の右側に表示されている「GTM-XXXXXXX」
                        </div>
                    </div>
                </div>

                <div class="lw-guide-faq-item">
                    <div class="lw-guide-faq-q">アクセス解析でプライバシーの問題はありますか？</div>
                    <div class="lw-guide-faq-a">
                        <div class="lw-guide-faq-a-content">
                            Googleアナリティクスは個人を特定する情報は収集しませんが、EU圏のユーザーがいる場合はGDPR対応のCookie同意バナーの設置が推奨されます。
                            <?php // 2.7.0 までは「明記しておくと良いでしょう」だけで、プライバシーポリシーのページ（ダッシュボードのステップ12）につながっていなかった ?>
                            Googleアナリティクスを使うときは、プライバシーポリシーに使っていることを書きます（Googleの決まり）。ダッシュボードのステップ12で作ったページに書き足してください。
                        </div>
                    </div>
                </div>
            <?php }, 'editor-help' ); ?>

            <!-- 注意事項 -->
            <div class="lw-guide-notice">
                <div class="lw-guide-notice-title">
                    <span class="dashicons dashicons-warning"></span>
                    設定時の注意点
                </div>
                <p>
                    ・IDを入力する際は、余分なスペースが入らないようご注意ください<br>
                    ・設定を変更したら必ず「保存」ボタンをクリックしてください<br>
                    ・アナリティクスとタグマネージャーの両方でアナリティクスタグを設定すると、二重計測になる可能性があります
                </p>
            </div>
        </div>
    </div>
</div>
