<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/* ------------------------------------------------------------
 * カテゴリー長文説明を the_archive_description() に上書き
 * ------------------------------------------------------------ */
add_filter( 'get_the_archive_description', 'lw_filter_category_long_description', 20 );

/* この部品は一覧の上と下の2回読み込まれるので、関数は1回だけ作る */
if ( ! function_exists( 'lw_filter_category_long_description' ) ) {
	function lw_filter_category_long_description( $description ) {

		/* カテゴリーアーカイブ以外は処理しない */
		if ( ! is_category() ) {
			return $description;
		}

		$term_id      = get_queried_object_id();
		$long_content = get_term_meta( $term_id, 'category_long_description', true );

		if ( $long_content ) {
			// ブロック展開・ショートコード・自動 <p> 付与
			return apply_filters( 'the_content', $long_content );
		}

		// 未入力時は空文字だけ返す
		return '';
	}
}

/* ------------------------------------------------------------
 * 表示位置（カテゴリーの編集画面「カテゴリーページ本文の表示位置」）
 *  - index.php が一覧の上で 'top'、一覧の下で 'bottom' を渡して呼ぶ
 *  - 位置を渡さずに呼ばれたときは、今までどおり「上」として扱う
 *  - カテゴリーの設定が空（未設定）は「上」＝今までどおり
 * ------------------------------------------------------------ */
$lw_body_slot = ( isset( $args['position'] ) && $args['position'] === 'bottom' ) ? 'bottom' : 'top';

$lw_body_position = 'top';
if ( is_category() ) {
	$lw_saved_position = get_term_meta( get_queried_object_id(), 'category_long_description_position', true );
	if ( $lw_saved_position === 'bottom' ) {
		$lw_body_position = 'bottom';
	}
}

if ( $lw_body_slot !== $lw_body_position ) {
	return;
}

if ( have_posts() ) : ?>

    <?php
        /* --- 追加：長文説明を取得 --- */
        $desc = get_the_archive_description(); // 空なら ""

        if ( $desc ) : ?>
            <section class="archive_body post_style<?php echo $lw_body_position === 'bottom' ? ' archive_body_bottom' : ''; ?>">
                <div class="first_content"></div>
                    <?php echo $desc; // フィルター済み HTML ?>
                <div class="last_content"></div>
            </section>
        <?php endif; ?>
	<?php
endif;
?>
