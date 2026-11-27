<?php if ( !defined( 'ABSPATH' ) ) exit; ?>
<?php lw_footer_ptn_style_link("ptn_3"); // このパターンの CSS（版の印つき・pattern_registry.php） ?>
<footer class="lw_footer_main footer_ptn_3">
    <?php
        // footer_widget_area_all は常に表示
        if ( is_active_sidebar( 'footer_widget_area_all' ) ) :
            echo '<aside class="footer_widget_area_all" style="background-color: #fff;">';
            dynamic_sidebar( 'footer_widget_area_all' );
            echo '</aside>';
        endif;
        // 他のフッターウィジェットは設定に従う
        $widget_switch = Lw_theme_mod_set("footer_ptn_3_set_widget_switch", "off");
        if($widget_switch === "on") get_template_part( 'templates/footer/widget' );
    ?>
    <div class="inner">
        <div class="left">
            <div class="logo">
                <?php Lw_logo_set(
                    [
                        "location" => "footer",
                        "ptn" => "ptn_3",
                        "df_logo_switch" => "logo_text",
                        "df_logo_text_color" => "#000",
                        "df_logo_text_font" => "mincho",
                        "df_logo_text_size_pc" => "48",
                        "df_logo_text_size_tb" => "40",
                        "df_logo_text_size_sp" => "36",
                        "df_logo_img_size_pc" => "40",
                        "df_logo_img_size_tb" => "32",
                        "df_logo_img_size_sp" => "28",
                    ]
                ); ?>
            </div>
            <?php
                $logo_bottom_text = Lw_theme_mod_set("footer_ptn_3_set_logo_bottom_text", "");
                if(!empty($logo_bottom_text)):
            ?>
            <div class="text_in">
                <?=brSt($logo_bottom_text)?>
            </div>
            <?php endif; ?>
        </div>
        <div class="right">
            <nav class="footer_nav" aria-label="フッターナビゲーション" itemscope itemtype="http://schema.org/SiteNavigationElement">
                <?php lw_footer_menu("ptn_3");?>
                <ul class="sub">
                    <?php
                        for ($i=1; $i <= 3; $i++) :
                            $text = Lw_theme_mod_set("footer_ptn_3_set_sub_menu_item_{$i}_text", "");
                            $url = Lw_theme_mod_set("footer_ptn_3_set_sub_menu_item_{$i}_url", "");
                            if(!empty($text)):
                    ?>
                            <li><a href="<?=$url?>"><?=$text?></a></li>
                    <?php endif;endfor; ?>
                </ul>
            </nav>

        </div>
    </div>
    <?php
        // 全体の文字色の初めの値は #000（下の <style> と同じ）。
        // ここだけ #C6C6C6 で読んでいたので、Lw_theme_mod_set() が覚えた #C6C6C6 が <style> にも使われ、
        // 公開のページでは白い面に薄い灰色の字（比 1.7：1）になっていた（2026-11-27・決定#3940）
    ?>
    <?php Lw_copyright_1_set([
        "location" => "footer",
        "ptn" => "ptn_3",
        "color_text" => Lw_theme_mod_set("footer_ptn_3_set_color_text_all", "#000"),
    ])?>
</footer>
<style>
    .footer_ptn_3{
        background-color: <?=Lw_theme_mod_set("footer_ptn_3_set_color_bg_all", "#fff")?>;
    }
    .footer_ptn_3 .logo a .text,
    .footer_ptn_3 .inner .right .footer_nav > ul li a,
    .footer_ptn_3 .inner .left .text_in,
    .footer_ptn_3 .inner .left .text_in a,
    .footer_ptn_3 .copyright p{
        color: <?=Lw_theme_mod_set("footer_ptn_3_set_color_text_all", "#000")?>;
    }
</style>