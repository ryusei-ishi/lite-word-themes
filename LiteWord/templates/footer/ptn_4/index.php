<?php if ( !defined( 'ABSPATH' ) ) exit; ?>
<?php lw_footer_ptn_style_link("ptn_4"); // このパターンの CSS（版の印つき・pattern_registry.php） ?>
<footer class="lw_footer_main footer_ptn_4">
    <?php
        // footer_widget_area_all は常に表示
        if ( is_active_sidebar( 'footer_widget_area_all' ) ) :
            echo '<aside class="footer_widget_area_all" style="background-color: #fff;">';
            dynamic_sidebar( 'footer_widget_area_all' );
            echo '</aside>';
        endif;
        // 他のフッターウィジェットは設定に従う
        $widget_switch = Lw_theme_mod_set("footer_ptn_4_set_widget_switch", "off");
        if($widget_switch === "on") get_template_part( 'templates/footer/widget' );
    ?>
    <div class="inner">
        <div class="left">
            <div class="logo">
                <?php Lw_logo_set(
                    [
                        "location" => "footer",
                        "ptn" => "ptn_4",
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
                $logo_bottom_text = Lw_theme_mod_set("footer_ptn_4_set_logo_bottom_text", "");
                if(!empty($logo_bottom_text)):
            ?>
            <div class="text_in">
                <?=brSt($logo_bottom_text)?>
            </div>
            <?php endif; ?>
        </div>
        <div class="right">
            <nav class="footer_nav" aria-label="フッターナビゲーション" itemscope itemtype="http://schema.org/SiteNavigationElement">
                <?php lw_footer_menu("ptn_4");?>
            </nav>

        </div>
    </div>
    <?php Lw_copyright_1_set([
        "location" => "footer",
        "ptn" => "ptn_4",
        "color_text" => Lw_theme_mod_set("footer_ptn_4_set_color_text_all", "#fff"),
        "background_color" => Lw_theme_mod_set("footer_ptn_4_set_color_bg_all", "var(--color-main)"),
    ])?>
</footer>
<?php
    // 色の初めの値は、上のコピーライトと同じ（面＝メインカラー・字＝白）にそろえる（2026-11-27）。
    // 前は、ここだけ初めの値が違った（面 #fff・字 #000）。Lw_theme_mod_set() は同じ鍵の2回めに1回めの結果を返すので、
    // 公開のページはメインカラーの面・白い字で出ていて、控えを使わないカスタマイザーの見本だけが白い面・黒い字になっていた。
    // 公開中の姿を正にした（Ryuichi 2026-11-27）。公開のページの見た目は変わらない
?>
<style>
    .footer_ptn_4{
        background-color: <?=Lw_theme_mod_set("footer_ptn_4_set_color_bg_all", "var(--color-main)")?>;
    }
    .footer_ptn_4 .logo a .text,
    .footer_ptn_4 .inner .right .footer_nav > ul li a,
    .footer_ptn_4 .inner .left .text_in,
    .footer_ptn_4 .inner .left .text_in a
    .footer_ptn_4 .copyright p{
        color: <?=Lw_theme_mod_set("footer_ptn_4_set_color_text_all", "#fff")?>;
    }
</style>