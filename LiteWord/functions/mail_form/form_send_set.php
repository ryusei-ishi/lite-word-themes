<?php
if (!defined('ABSPATH')) exit;
/**
 * 1) フォームセットのIDを決定
 */
$form_set_no = sanitize_text_field($args);
?>
<div class="none_plugin_message"></div>
<div class="lw_mail_form_wrap reset bg_color">
    <?=lw_mail_set_header("お問い合わせフォーム $form_set_no 「受信メール設定」")?>
    <?=lw_mail_set_tab_menu($form_set_no)?>
    <?php
        // 空のままにしたときに使われる値（mail-ajax.php の管理者用メールと同じ。空のときどうなるかを、欄の下に書くため・2026-11-27）
        $lw_send_site_name = get_bloginfo('name');
        $lw_send_host      = wp_parse_url(home_url(), PHP_URL_HOST);
    ?>
    <div class="lw_mail_send_set">
        <form action="" method="post">
            <dl>
                <dt>件名</dt>
                <dd>
                    <?=Lw_opt_text("form_send_set_{$form_set_no}_subject")?>
                    <p>メールの件名として設定され、受信者が受け取る際に表示されます。<br>例）「ホームページからお問い合わせがありました！」
                        <br>空のときは「<?= esc_html($lw_send_site_name) ?>のホームページからお問い合わせがありました。」になります。
                    </p>
                </dd>
                <dt>送信先メールアドレス</dt>
                <dd>
                    <?=Lw_opt_text("form_send_set_{$form_set_no}_to_mail")?>
                    <p>
                        メールを送る相手（受信者）のメールアドレスを指定します。<br>
                        カンマ区切りで複数のメールアドレスを設定できます。
                        <br>例）info@<?= parse_url(home_url(), PHP_URL_HOST) ?>,sales@<?= parse_url(home_url(), PHP_URL_HOST) ?>
                        <br>空のときは、WordPress の「設定」→「一般」の管理者メールアドレス（<?= esc_html(get_option('admin_email')) ?>）に届きます。
                    </p>
                </dd>
                <dt>送信元の会社名またはお名前</dt>
                <dd>
                    <?=Lw_opt_text("form_send_set_{$form_set_no}_from_name")?>
                    <p>
                        送信者の名前または会社名として、受信者に表示されます。
                        <br>例）<?= get_bloginfo('name') ?>担当者
                        <br>空のときは、サイトのタイトル（<?= esc_html($lw_send_site_name) ?>）になります。
                    </p>
                </dd>
                <dt>送信元メールアドレス</dt>
                <dd>
                    <?=Lw_opt_text("form_send_set_{$form_set_no}_from_mail")?>
                    <p>
                        送信者のメールアドレスとして設定され、受信者が返信する際の宛先になります。<br>
                        例）info@<?= parse_url(home_url(), PHP_URL_HOST) ?>
                        <br>空のときは「wordpress@<?= esc_html($lw_send_host) ?>」になります。
                    </p>
                </dd>
                <input style="grid-column: span 2;" type="submit" value="変更内容を保存する" class="Lw_mail_setting_form_submit">
            </dl>
        </form>
    </div>
</div>
