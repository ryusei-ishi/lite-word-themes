<?php
if (!defined('ABSPATH')) exit;
$form_set_no = sanitize_text_field($args);
?>
<div class="none_plugin_message"></div>
<div class="lw_mail_form_wrap reset bg_color">
    <?=lw_mail_set_header("お問い合わせフォーム $form_set_no 「同意チェックや規約、プライバシーポリシーなどの設定」")?>
    <?=lw_mail_set_tab_menu($form_set_no)?>
    <div class="lw_mail_send_set">
        <form action="" method="post">
            <dl>
                <dt>表示 / 非表示</dt>
                <dd>
                    <?php // まだ保存していないときは、効いている値（非表示）を選んだ形で出す（2026-11-27 までは「未選択」と出ていた） ?>
                    <?=Lw_opt_select("form_consent_set_{$form_set_no}_switch",[
                        'on' => '表示',
                        'off' => '非表示'
                    ], "未選択", "", "off")?>
                    <p>送信ボタンの上に同意チェックを表示する場合は「表示」を選択してください。</p>
                </dd>
                <dt>タイプの選択</dt>
                <dd>
                    <?php // まだ保存していないときは、効いている値（URL）を選んだ形で出す。form_put.php は type_text 以外を URL と同じに出している ?>
                    <?=Lw_opt_select("form_consent_set_{$form_set_no}_type",[
                        'type_url' => 'URLで規約ページのリンク先を指定',
                        'type_text' => '送信ボタンの上に文章の表示'
                    ], "未選択", "", "type_url")?>
                </dd>
                <dt>URL</dt>
                <dd>
                    <?=Lw_opt_text("form_consent_set_{$form_set_no}_url")?>
                    <p>例）<?=esc_html(lw_mail_form_default_consent_url())?></p>
                    <p>空のときは、WordPress の「設定 → プライバシー」で選んだ公開中のページへつながります（無いときは <?=esc_html(home_url())?>/privacy-policy）。</p>
                <dt>ラベルテキスト</dt>
                <dd>
                    <?=Lw_opt_text("form_consent_set_{$form_set_no}_label")?>
                    <p>例）「利用規約」、「プライバシーポリシー」など</p>
                </dd>
                <dd style="grid-column: span 2;">
                    <p>下の欄は、「タイプの選択」で「送信ボタンの上に文章の表示」を選んだときに使います（URL のときは使いません）。</p>
                    <?=Lw_opt_editor("form_consent_set_{$form_set_no}_p",[
                        'media_buttons' => false,  // メディアアップロードボタンの有無
                        'teeny' => false,         // 簡易エディタモード（falseでフル機能）
                        'quicktags' => true,      // クイックタグの有無
                        'editor_height' => 300,    // エディタの高さ
                        'tinymce' => [
                            'block_formats' => '見出し2=h2; 見出し3=h3; 見出し4=h4; 段落=p;', // H3, H4, P のみ使用可能にする
                        ]
                    ])?>
                </dd>
                <input style="grid-column: span 2;" type="submit" value="変更内容を保存する" class="Lw_mail_setting_form_submit">
            </dl>
        </form>
    </div>
</div>