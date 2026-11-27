<?php
if ( !defined( 'ABSPATH' ) ) exit;
// css,jsの読み込み
wp_enqueue_style('archive_fv_ptn_2_style', get_template_directory_uri() . '/templates/archive/fv/ptn_2/style.min.css', array(), css_version(), 'all');
$fv_data = LwTitlePut();
$bg_img = $fv_data["thumbnail"];
if(empty($bg_img)){
    $bg_img = Lw_theme_mod_set("archive_page_layout_fv_df_image");
}
//フロントページ以外の場合のみパンくずを表示
if (is_front_page()){
    $this_page_class = "front_page";
}else{
    $this_page_class = "";
}
// 見出しの書体: 本文の書体（font_body）を保存していれば、その書体。保存していなければ明朝（今までの姿）。
// font_body の値は書体の名前（gothic など）なので、Lw_font_family_switch() で CSS に変える
// （2026-11-27 まで名前をそのまま font-family に入れていて、保存したサイトでは見出しがブラウザの標準の書体になっていた）。
// Lw_theme_mod_set() で別の初めの値を付けて読むと、本文の書体の読み（初めの値 gothic・css_js_set/index.php）と
// 1回めの結果を取り合うので、保存された値をそのまま読む
$fv_title_font = get_theme_mod("font_body", "");
$fv_title_font = (is_string($fv_title_font) && $fv_title_font !== "" && function_exists("Lw_font_family_switch"))
    ? Lw_font_family_switch($fv_title_font)
    : "var(--font-family-mincho)";
?>
<section id="archive_fv_ptn_2" class="archive_fv_ptn_2 <?=$this_page_class?>" itemscope itemtype="http://schema.org/WebPage">
    <div class="archive_fv_ptn_2_inner">
        <h1 class="title <?=$this_page_class?>" itemprop="headline"><?php echo esc_html($fv_data["title"]); ?></h1>
        <?php if (is_category() && !empty($fv_data["category_description"])) : ?>
            <p itemprop="description"><?=$fv_data["category_description"]?></p>
        <?php elseif (is_404()) : ?>
            <p itemprop="description">申し訳ありませんが、お探しのページは見つかりませんでした。</p>
        <?php elseif (is_search()) : ?>
            <p itemprop="description"><?php echo get_search_query(); ?> の検索結果です。</p>
        <?php elseif (!empty($fv_data["catchphrase"])) : ?>
            <p itemprop="description"><?php echo wp_kses_post($fv_data["catchphrase"]); ?></p>
        <?php elseif (!empty($fv_data["page_sub_title"])) : ?>
            <p itemprop="description"><?php echo wp_kses_post($fv_data["page_sub_title"]); ?></p>
        <?php endif; ?>
        <div class="bg_img lazyload"  data-bg="<?php echo esc_url($bg_img); ?>" itemprop="image"></div>
    </div>
    <?php 
    //フロントページ以外の場合のみパンくずを表示
    if ($this_page_class !== "front_page"){
        get_template_part('templates/breadcrumbs/index'); 
    }
    ?>
</section>
<style>
    .archive_fv_ptn_2 .archive_fv_ptn_2_inner{
        color: <?=Lw_theme_mod_set("archive_page_layout_fv_df_text_color", "#fff")?>;
    }
    .archive_fv_ptn_2 h1.title{
        font-family: <?=$fv_title_font?>;
    }
    .archive_fv_ptn_2 .archive_fv_ptn_2_inner .bg_img{
        background-color: <?=Lw_theme_mod_set("archive_page_layout_fv_df_bg_color", "var(--color-main)")?>;
    }
    .archive_fv_ptn_2 .archive_fv_ptn_2_inner .bg_img::after{
        <?php
            $filter_color = Lw_theme_mod_set("archive_page_layout_fv_df_image_filter_color", "#000000");
            if($filter_color == "#939393"){
                $filter_color = "#000000";
            }
            if(!empty($bg_img)){
                echo "background:{$filter_color};";
            }
        ?>
        opacity: <?=Lw_theme_mod_set("archive_page_layout_fv_df_image_filter_op", "30")?>%;
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const bgImg = document.querySelector('.archive_fv_ptn_2 .bg_img.lazyload');
        if (!bgImg) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const bgUrl = bgImg.getAttribute('data-bg');
                    if (bgUrl) {
                        bgImg.style.backgroundImage = `url(${bgUrl})`;
                        observer.unobserve(bgImg); // 一度読み込んだら監視を解除
                    }
                }
            });
        });

        observer.observe(bgImg);
    });
</script>
