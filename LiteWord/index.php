<?php 
if ( !defined( 'ABSPATH' ) ) exit;
get_header(); 
get_template_part( "templates/loading_anime/index" );
get_template_part( 'templates/header/index' );
get_template_part('templates/drawer/index');
?>
<main>
    <?php get_template_part('templates/archive/fv/index'); ?>
    <?php
        // 会員用のログアウト（会員限定のカテゴリー一覧をログインして見ているときだけ・一覧の上）
        if ( function_exists( 'lw_membership_logout_box' ) ) {
            lw_membership_logout_box( 'top' );
        }
    ?>
    <?php get_template_part('templates/archive/cat_common_content/index'); ?>
    <?php get_template_part('templates/archive/body/index', null, array( 'position' => 'top' )); ?>
    <?php get_template_part('templates/archive/post_list/index'); ?>
    <?php
        // 会員用のログアウト（一覧の下）
        if ( function_exists( 'lw_membership_logout_box' ) ) {
            lw_membership_logout_box( 'bottom' );
        }
    ?>
    <?php
        // カテゴリーページ本文（カテゴリーの設定で「一覧の下」を選んだときだけ、ここに出る）
        // 「下」を選んだカテゴリーだけで呼ぶ（部品を子テーマで写している人の、ほかのページの読み込みを今までと同じにするため）
        if ( is_category() && get_term_meta( get_queried_object_id(), 'category_long_description_position', true ) === 'bottom' ) {
            get_template_part('templates/archive/body/index', null, array( 'position' => 'bottom' ));
        }
    ?>
</main>
<?php
    // category_bottom_widget_area_all は常に表示
    if ( is_active_sidebar( 'category_bottom_widget_area_all' ) ) :
        echo '<aside class="category_bottom_widget_area_all post_content" style="background-color: #fff;">';
        dynamic_sidebar( 'category_bottom_widget_area_all' );
        echo '</aside>';
    endif;
?>
<?php 
get_template_part( "templates/footer/index" );
get_template_part( "templates/return_top/index" );
Lw_theme_mod_set("body_set_after");
get_template_part( "templates/follow_bottom_cta/index" );
get_template_part( "templates/side_follow_sns/index" );
get_template_part( "templates/deadline_setting/index" );
get_template_part( "templates/creator_comment/index" );
$lw_custom_css = Lw_put_text("lw_custom_css","");
if( !empty($lw_custom_css) ) {
    // style 要素を閉じる文字列を無害にしてから出す（2026-11-02 再チェック R1）
    echo "<style>" . lw_css_for_style_tag($lw_custom_css) . "</style>";
}
get_footer(); 