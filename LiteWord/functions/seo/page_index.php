<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Voice Guide helper functions */
require_once __DIR__ . '/functions.php';

/*--------------------------------------------------------------
 * 定数
 *------------------------------------------------------------*/
const LW_SEO_MENU_SLUG = 'lw_seo_settings_menu_page_individual_set';   // メニュー slug


/*--------------------------------------------------------------
 * 1) Walker クラス（投稿行チェックボックス）
 *------------------------------------------------------------*/
if ( ! class_exists( 'LW_Bulk_Edit_Category_Walker' ) ) :
class LW_Bulk_Edit_Category_Walker extends Walker_Category {
	protected int $post_id;
	public function __construct( int $post_id ) { $this->post_id = $post_id; }
	public function start_el( &$o, $cat, $depth = 0, $args = [], $id = 0 ) {
		$checked = in_array( $cat->term_id, $args['selected_cats'] ?? [], true ) ? ' checked' : '';
		$o .= sprintf(
			'<label style="display:block;margin-left:%1$dpx;margin-bottom:3px;">' .
				'<input type="checkbox" name="post_category[%2$d][]" value="%3$d"%4$s> %5$s' .
			'</label>',
			$depth * 16, $this->post_id, $cat->term_id, $checked, esc_html( $cat->name )
		);
	}
	public function start_lvl( &$o,$d=0,$a=[] ){}
	public function end_lvl(   &$o,$d=0,$a=[] ){}
	public function end_el(    &$o,$c,$d=0,$a=[] ){}
}
endif;



/*--------------------------------------------------------------
 * 2) カテゴリー + 投稿タイトル ツリー生成
 *------------------------------------------------------------*/
function lw_build_category_tree(
	array  $cats,
	bool   $show_posts,
	int    $current_cat,
	string $sort_param,
	int    $depth = 0
) : string {

	$html = '<ul class="lw-cat-level-' . $depth . '">';

	foreach ( $cats as $cat ) {

		$li_class = 'cat-level-' . $depth;
		if ( $cat->term_id === $current_cat ) $li_class .= ' current-cat';

		$url = add_query_arg(
			[
				'page'       => LW_SEO_MENU_SLUG,
				'type'       => 'post',
				'cat'        => $cat->term_id,
				'sort'       => $sort_param,
				'show_posts' => $show_posts ? '1' : '0'
			],
			admin_url( 'admin.php' )
		);

		$html .= '<li class="' . esc_attr( $li_class ) . '"><a href="' . esc_url( $url ) . '">' .
		         esc_html( $cat->name ) . ' (' . $cat->count . ')</a>';

		/* ── 投稿タイトル（※子カテゴリの記事は含めない） ── */
		if ( $show_posts ) {
			// パフォーマンス最適化：100件に制限
			$posts = get_posts( [
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'orderby'        => 'title',
				'order'          => 'ASC',
				'tax_query'      => [
					[
						'taxonomy'         => 'category',
						'field'            => 'term_id',
						'terms'            => $cat->term_id,
						'include_children' => false,
					],
				],
			] );

			if ( $posts ) {
				$html .= '<ul class="lw-cat-level-' . ( $depth + 1 ) . ' post-titles">';
				foreach ( $posts as $p_id ) {
					$html .= '<li class="cat-post-title cat-level-' . ( $depth + 1 ) . '">' .
					         '<a href="' . esc_url( get_permalink( $p_id ) ) . '" target="_blank" rel="noopener noreferrer">' .
					         esc_html( get_the_title( $p_id ) ) . '</a></li>';
				}
				// 100件以上ある場合の通知
				if ( count( $posts ) === 100 ) {
					$html .= '<li class="cat-post-title cat-level-' . ( $depth + 1 ) . ' more-items">...（最初の100件のみ表示）</li>';
				}
				$html .= '</ul>';
			}
		}

		/* 子カテゴリ再帰 */
		$children = get_categories( [
			'hide_empty' => 0,
			'parent'     => $cat->term_id,
			'orderby'    => 'term_order',
			'order'      => 'ASC',
		] );
		if ( $children ) {
			$html .= lw_build_category_tree( $children, $show_posts, $current_cat, $sort_param, $depth + 1 );
		}

		$html .= '</li>';
	}
	return $html . '</ul>';
}



/*--------------------------------------------------------------
 * 2') 固定ページ階層ツリー生成（子を持たないページはリンクなし）
 *------------------------------------------------------------*/
function lw_build_page_tree(
	array  $pages,
	int    $current_parent,
	string $sort_param,
	int    $depth = 0,
	array  $children_cache = []
) : string {

	// 最初の呼び出し時に、全ページの子を一括取得してキャッシュ（再帰のときは $children_cache にこの表が入ってくる）
	// 2026-11-28 まで「depth が 0 のとき」だけ作っていたが、呼び出しは depth 1 から始まるので一度も作られず、
	// どのページも「子が無い」扱いだった。そのため名前を「常にリンク付き」にしてあり、
	// 子の無いページを押すと 0 件の画面になった（ステップ14 の指摘 4）
	static $page_children_map = null;
	if ( empty( $children_cache ) ) {
		$page_children_map = [];
		$all_pages = get_pages( [ 'sort_column' => 'menu_order,post_title' ] );
		foreach ( $all_pages as $p ) {
			if ( $p->post_parent > 0 ) {
				if ( ! isset( $page_children_map[ $p->post_parent ] ) ) {
					$page_children_map[ $p->post_parent ] = [];
				}
				$page_children_map[ $p->post_parent ][] = $p;
			}
		}
	}

	$html = '<ul class="lw-page-level-' . $depth . '">';

	foreach ( $pages as $page ) {

		$li_class = 'page-level-' . $depth;
		if ( $page->ID === $current_parent ) {
			$li_class .= ' current-page';
		}

		/* ---------- 子ページの有無を判定（キャッシュを使用） ---------- */
		$children = $page_children_map[ $page->ID ] ?? [];
		$has_children = ! empty( $children );

		/* ---------- タイトル部分（子を持つページだけリンク。押すと、そのページの下のページにしぼる） ---------- */
		if ( $has_children ) {
			$url = add_query_arg(
				[
					'page'   => LW_SEO_MENU_SLUG,
					'type'   => 'page',
					'parent' => $page->ID,
					'sort'   => $sort_param,
				],
				admin_url( 'admin.php' )
			);
			$title_html = '<a href="' . esc_url( $url ) . '">' . esc_html( $page->post_title ) . '</a>';
		} else {
			$title_html = '<span class="lw-page-tree-leaf">' . esc_html( $page->post_title ) . '</span>';
		}

		/* ---------- リスト出力 ---------- */
		$html .= '<li class="' . esc_attr( $li_class ) . '">' . $title_html;

		// 子のページは、下の再帰で木の中に並ぶ。2026-11-28 まで、子の題を表のページへのリンクとしても並べる作り
		// （投稿タイトル表示と同じパターン）があったが、上の不具合で一度も出ておらず、出すと同じ名前が2回並ぶので外した

		/* 再帰（子を持つ場合のみ） */
		if ( $has_children ) {
			$html .= lw_build_page_tree( $children, $current_parent, $sort_param, $depth + 1, $page_children_map );
		}

		$html .= '</li>';
	}

	return $html . '</ul>';
}



/*--------------------------------------------------------------
 * 3) 画面描画 & 保存処理
 *------------------------------------------------------------*/
function lw_seo_bulk_edit_page() {

	$base_admin = admin_url( 'admin.php?page=' . LW_SEO_MENU_SLUG );

	/* ---------- CSS ---------- */
	wp_enqueue_style(
		'lw_seo_bulk_edit',
		get_template_directory_uri().'/functions/seo/css/lw_seo_bulk_edit.css',
		[],
		css_version(),
		'all'
	);

	/* ---------- URL パラメータ ---------- */
	$type_param    = $_GET['type'] ?? '';   // '', 'post', 'page'
	$current_type  = $type_param === 'page' ? 'page' : ( $type_param === 'post' ? 'post' : '' );
	$cat_filter    = isset( $_GET['cat']    ) ? intval( $_GET['cat']    ) : 0;
	$parent_filter = isset( $_GET['parent'] ) ? intval( $_GET['parent'] ) : 0;
	$sort_param    = $_GET['sort'] ?? 'date_desc';
	$show_posts    = isset( $_GET['show_posts'] ) && $_GET['show_posts'] === '1';

	/* ---------- ページタイトル ----------
	 * 左のメニューとブラウザのタブの名前「ページ毎の設定」にそろえた。2026-11-28 までは「SEO 一括編集」で、
	 * ダッシュボードの「各ページSEO設定」と合わせて、同じ画面の名前が3つあった（ステップ14 の指摘 7） */
	$page_title = 'ページ毎の設定';
	if ( $current_type === 'page' && $parent_filter ) {
		$page_title = 'ページ毎の設定（『' . get_the_title( $parent_filter ) . '』の下のページ）';
	} elseif ( $current_type === 'post' && $cat_filter ) {
		$page_title = 'ページ毎の設定（カテゴリー『' . get_cat_name( $cat_filter ) . '』）';
	}

	/* ---------- 並び替え定義 ---------- */
	$sort_opts = [
		'date_desc' => ['orderby'=>'date',  'order'=>'DESC','label'=>'投稿日 新→旧'],
		'date_asc'  => ['orderby'=>'date',  'order'=>'ASC', 'label'=>'投稿日 旧→新'],
		'name_asc'  => ['orderby'=>'title', 'order'=>'ASC', 'label'=>'タイトル A→Z'],
		'name_desc' => ['orderby'=>'title', 'order'=>'DESC','label'=>'タイトル Z→A'],
	];
	if ( ! isset( $sort_opts[$sort_param] ) ) $sort_param = 'date_desc';
	$orderby = $sort_opts[$sort_param]['orderby'];
	$order   = $sort_opts[$sort_param]['order'];



	/* ---------- 投稿カテゴリーツリー ---------- */
	$root_cats = get_categories([
		'hide_empty' => 0,
		'parent'     => 0,
		'orderby'    => 'term_order',
		'order'      => 'ASC',
	]);

	$total_posts_all = (int) wp_count_posts( 'post' )->publish;

	$cat_list  = '<ul class="lw-cat-level-0">';
	$cat_list .= '<li'.( $cat_filter === 0 ? ' class="current-cat"' : '' ).'><a href="'.
	             esc_url( add_query_arg( ['type'=>'post','sort'=>$sort_param,'show_posts'=>$show_posts?'1':'0'], $base_admin ) ).
	             '">全件 ('.$total_posts_all.')</a></li>';
	$cat_list .= lw_build_category_tree( $root_cats, $show_posts, $cat_filter, $sort_param, 1 );
	$cat_list .= '</ul>';

	$toggle_url   = esc_url( add_query_arg( ['type'=>'post','sort'=>$sort_param,'cat'=>$cat_filter?:null,'show_posts'=>$show_posts?'0':'1'], $base_admin ) );
	$toggle_label = $show_posts ? '投稿タイトルを隠す' : '投稿タイトルを表示';



	/* ---------- 固定ページ階層ツリー ---------- */
	$root_pages = get_pages([
		'parent'      => 0,
		'sort_column' => 'menu_order,post_title',
		'sort_order'  => 'ASC',
	]);

	$page_list  = '<ul class="lw-page-level-0">';
	$page_list .= '<li'.( $parent_filter === 0 ? ' class="current-page"' : '' ).'><a href="'.
	              esc_url( add_query_arg( ['type'=>'page','sort'=>$sort_param], $base_admin ) ).
	              '">全件</a></li>';
	$page_list .= lw_build_page_tree( $root_pages, $parent_filter, $sort_param, 1 );
	$page_list .= '</ul>';



	/*──────────────────────────────────────────
	 * (1) 変更分のみ保存
	 *──────────────────────────────────────────*/
	if ( $current_type && isset( $_POST['lw_seo_save'] ) && check_admin_referer( 'lw_seo_bulk_edit' ) ) {

		/* 2026-11-28 まで、触っていない行まで全部書き換えていた（ステップ14 の指摘 1）。
		 * 公開日時の欄は秒を持たないので毎回「変わった」になり、更新日時が今になって一覧の並びも変わった。
		 * 日本語のスラッグ（大文字と小文字の %XX）・noindex（空と follow）・\ の付いた文字も、毎回「変わった」と見ていた。
		 * いまは「画面に出した値」と「送られてきた値」を比べて、変えた欄があるときだけ書き換える。 */
		foreach ( (array) $_POST['post_title'] as $post_id => $title_new_raw ) {

			$post_id  = (int) $post_id;
			$post_old = get_post( $post_id );
			if ( ! $post_old ) {
				continue;
			}

			/* 変更チェック（画面に出した値と比べる。出した値は下の一覧の出力と同じ作り方） */
			$slug_raw    = trim( $_POST['post_slug'][$post_id] ?? '' );
			$status_raw  = sanitize_key( $_POST['post_status'][$post_id] ?? $post_old->post_status );
			$date_raw    = trim( $_POST['post_date'][$post_id] ?? '' );
			$date_shown  = date( 'Y-m-d\TH:i', strtotime( $post_old->post_date ) );
			// 選べる状態は、一覧の選ぶ欄と同じ4つと、いまの状態（予約など）だけ
			$status_ok   = in_array( $status_raw, [ 'publish', 'draft', 'pending', 'private', $post_old->post_status ], true );

			$title_changed  = wp_unslash( (string) $title_new_raw ) !== $post_old->post_title;
			$slug_changed   = wp_unslash( $slug_raw ) !== urldecode( $post_old->post_name );
			$status_changed = $status_ok && $status_raw !== $post_old->post_status;
			$date_changed   = $date_raw !== '' && $date_raw !== $date_shown;

			if ( $title_changed || $slug_changed || $status_changed || $date_changed ) {
				// 変えた欄だけ渡す（渡さない欄は、wp_update_post() が元の値を使う）
				$post_update = [ 'ID' => $post_id ];
				if ( $title_changed )  $post_update['post_title']  = sanitize_text_field( $title_new_raw );
				if ( $slug_changed )   $post_update['post_name']   = rawurlencode( $slug_raw );
				if ( $status_changed ) $post_update['post_status'] = $status_raw;
				if ( $date_changed ) {
					$post_update['post_date'] = date( 'Y-m-d H:i:s', strtotime( $date_raw ) );
					// 世界時の日時（post_date_gmt）も一緒に渡す（2.7.1）。渡さないと wp_update_post() は前の値を使うので、
					// 公開日時を変えても世界時のほうが古いまま残り、世界時を使う所（フィードの日時・予約投稿を公開する時刻・
					// 先の日時にしたら予約にするかの判断）が、前の日時のままだった。
					// 下書きなど日付がまだ決まっていない状態（世界時が 0000-00-00 00:00:00）は、今までどおり渡さない
					if ( '0000-00-00 00:00:00' !== $post_old->post_date_gmt ) {
						$post_update['post_date_gmt'] = get_gmt_from_date( $post_update['post_date'] );
					}
				}
				wp_update_post( $post_update );
			}

			/* カテゴリー差分 */
			if ( $post_old->post_type === 'post' ) {
				$cats_new = isset( $_POST['post_category'][$post_id] )
					? array_map( 'intval', (array) $_POST['post_category'][$post_id] ) : [];
				$cats_old = wp_get_post_categories( $post_id );
				sort( $cats_new ); sort( $cats_old );
				if ( $cats_new !== $cats_old ) {
					wp_set_post_categories( $post_id, $cats_new );
				}
			}

			/* アイキャッチ差分 */
			$feat_new = intval( $_POST['feat_image_id'][$post_id] ?? 0 );
			$feat_old = get_post_thumbnail_id( $post_id );
			if ( $feat_new !== $feat_old ) {
				$feat_new ? set_post_thumbnail( $post_id, $feat_new ) : delete_post_thumbnail( $post_id );
			}

			/* メタ差分 */
			foreach ( [ 'seo_title', 'seo_description', 'seo_noindex', 'seo_og_image', 'seo_301_redirect_url' ] as $meta_key ) {
				if ( ! isset( $_POST[$meta_key][$post_id] ) ) continue;

				$new_val = $meta_key === 'seo_description'
					? sanitize_textarea_field( $_POST[$meta_key][$post_id] )
					: sanitize_text_field( $_POST[$meta_key][$post_id] );
				$old_val = get_post_meta( $post_id, $meta_key, true );

				if ( $meta_key === 'seo_noindex' ) {
					$new_val = $new_val === 'noindex' ? 'noindex' : 'follow';
					// 保存していない（空）と follow は同じ（表は noindex のときだけ出す）。空を follow で書かない
					if ( $new_val === ( $old_val === 'noindex' ? 'noindex' : 'follow' ) ) {
						continue;
					}
				} elseif ( wp_unslash( $new_val ) === (string) $old_val ) {
					continue; // 送られてくる値には \ が付いているので、外してから比べる
				}

				$new_val !== '' ? update_post_meta( $post_id, $meta_key, $new_val )
				                : delete_post_meta( $post_id, $meta_key );
			}
		}
		echo '<div class="updated notice is-dismissible"><p>変更されたデータのみ保存しました。</p></div>';
	}



	/*──────────────────────────────────────────
	 * (2) 初期画面（投稿タイプ未選択）
	 *──────────────────────────────────────────*/
	if ( ! $current_type ) : ?>
		<div class="none_plugin_message"></div>
		<div class="lw-seo-type-select">
			<div class="lw-seo-type-header">
				<span class="dashicons dashicons-edit-page"></span>
				<h1><?php echo esc_html( $page_title ); ?></h1>
				<?php lw_voice_help_button( 'lw-seo-bulk-guide' ); ?>
			</div>
			<p class="lw-seo-type-desc">編集したい投稿タイプを選択してください。</p>
			<?php lw_voice_help_text( 'lw-seo-bulk-guide', lw_get_seo_bulk_guide_text() ); ?>

			<div class="lw-seo-type-cards">
				<a class="lw-seo-type-card" href="<?php echo esc_url( add_query_arg(['type'=>'post','sort'=>$sort_param,'show_posts'=>$show_posts?'1':'0'], $base_admin) ); ?>">
					<div class="lw-seo-type-icon">
						<span class="dashicons dashicons-admin-post"></span>
					</div>
					<div class="lw-seo-type-info">
						<span class="lw-seo-type-title">投稿</span>
						<span class="lw-seo-type-count"><?php echo number_format( $total_posts_all ); ?> 件</span>
					</div>
					<span class="lw-seo-type-arrow dashicons dashicons-arrow-right-alt2"></span>
				</a>

				<a class="lw-seo-type-card" href="<?php echo esc_url( add_query_arg(['type'=>'page','sort'=>$sort_param], $base_admin) ); ?>">
					<div class="lw-seo-type-icon lw-seo-type-icon-page">
						<span class="dashicons dashicons-admin-page"></span>
					</div>
					<div class="lw-seo-type-info">
						<span class="lw-seo-type-title">固定ページ</span>
						<span class="lw-seo-type-count"><?php echo number_format( wp_count_posts('page')->publish ); ?> 件</span>
					</div>
					<span class="lw-seo-type-arrow dashicons dashicons-arrow-right-alt2"></span>
				</a>
			</div>
		</div>

		<style>
		.lw-seo-type-select {
			max-width: 600px;
			margin: 40px auto;
			padding: 0 20px;
		}
		.lw-seo-type-header {
			display: flex;
			align-items: center;
			gap: 16px;
			margin-bottom: 12px;
		}
		.lw-seo-type-header > .dashicons {
			display: flex;
			align-items: center;
			justify-content: center;
			width: 56px;
			height: 56px;
			background: linear-gradient(135deg, #2b72b5 0%, #3d8fd1 100%);
			border-radius: 14px;
			color: #fff;
			font-size: 28px;
			box-shadow: 0 4px 15px rgba(43, 114, 181, 0.3);
		}
		.lw-seo-type-header h1 {
			margin: 0;
			font-size: 28px;
			font-weight: 700;
			color: #1e3a5f;
		}
		.lw-seo-type-desc {
			margin: 0 0 24px;
			font-size: 15px;
			color: #64748b;
		}
		.lw-seo-type-cards {
			display: flex;
			flex-direction: column;
			gap: 16px;
		}
		.lw-seo-type-card {
			display: flex;
			align-items: center;
			gap: 20px;
			padding: 24px;
			background: #fff;
			border: 2px solid #e2e8f0;
			border-radius: 16px;
			text-decoration: none;
			transition: all 0.25s ease;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
		}
		.lw-seo-type-card:hover {
			border-color: #2b72b5;
			box-shadow: 0 8px 24px rgba(43, 114, 181, 0.15);
			transform: translateY(-2px);
		}
		.lw-seo-type-icon {
			display: flex;
			align-items: center;
			justify-content: center;
			width: 64px;
			height: 64px;
			background: linear-gradient(135deg, #f0f7ff 0%, #e0efff 100%);
			border-radius: 14px;
			flex-shrink: 0;
			transition: all 0.25s ease;
		}
		.lw-seo-type-icon .dashicons {
			font-size: 32px;
			width: 32px;
			height: 32px;
			color: #2b72b5;
		}
		.lw-seo-type-card:hover .lw-seo-type-icon {
			background: linear-gradient(135deg, #2b72b5 0%, #3d8fd1 100%);
		}
		.lw-seo-type-card:hover .lw-seo-type-icon .dashicons {
			color: #fff;
		}
		.lw-seo-type-icon-page {
			background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
		}
		.lw-seo-type-icon-page .dashicons {
			color: #16a34a;
		}
		.lw-seo-type-card:hover .lw-seo-type-icon-page {
			background: linear-gradient(135deg, #16a34a 0%, #22c55e 100%);
		}
		.lw-seo-type-info {
			flex: 1;
			display: flex;
			flex-direction: column;
			gap: 4px;
		}
		.lw-seo-type-title {
			font-size: 18px;
			font-weight: 600;
			color: #1e293b;
		}
		.lw-seo-type-count {
			font-size: 14px;
			color: #64748b;
		}
		.lw-seo-type-arrow {
			font-size: 24px;
			width: 24px;
			height: 24px;
			color: #cbd5e1;
			transition: all 0.25s ease;
		}
		.lw-seo-type-card:hover .lw-seo-type-arrow {
			color: #2b72b5;
			transform: translateX(4px);
		}
		@media (max-width: 600px) {
			.lw-seo-type-select {
				margin: 20px auto;
			}
			.lw-seo-type-header h1 {
				font-size: 22px;
			}
			.lw-seo-type-card {
				padding: 18px;
				gap: 16px;
			}
			.lw-seo-type-icon {
				width: 52px;
				height: 52px;
			}
			.lw-seo-type-icon .dashicons {
				font-size: 26px;
				width: 26px;
				height: 26px;
			}
		}
		</style>
		<?php return;
	endif;



	/*──────────────────────────────────────────
	 * (3) 一覧取得
	 *──────────────────────────────────────────*/
	$per_page = 100;
	$paged    = max( 1, intval( $_GET['paged'] ?? 1 ) );
	$offset   = ( $paged - 1 ) * $per_page;

	$query_args = [
		'post_type'      => $current_type ?: 'post',
		'posts_per_page' => $per_page,
		'offset'         => $offset,
		'post_status'    => 'any',
		'orderby'        => $orderby,
		'order'          => $order,
	];
	if ( $current_type === 'post' && $cat_filter ) {
		$query_args['cat'] = $cat_filter;
	} elseif ( $current_type === 'page' && $parent_filter ) {
		$query_args['post_parent'] = $parent_filter;
	}

	// 件数は一覧と同じ数え方（下書き・非公開・レビュー待ち・予約も入れる）。
	// 2026-11-28 までは、しぼっていないとき公開だけを数えていて、下書きがあると件数と行の数が合わなかった（ステップ14 の指摘 8）
	$list_query  = new WP_Query( array_merge( $query_args, [ 'suppress_filters' => true, 'ignore_sticky_posts' => true ] ) );
	$posts       = $list_query->posts;
	$total_posts = (int) $list_query->found_posts;
	$total_pages = ceil( $total_posts / $per_page );

	$status_lbl = [
		'publish' => '公開',
		'draft'   => '下書き',
		'pending' => 'レビュー待ち',
		'private' => '非公開',
	];

	/* ---------- ソートリンク ---------- */
	$sort_links = '';
	foreach ( $sort_opts as $key => $opt ) {
		$url_params = ['type'=>$current_type,'sort'=>$key];
		if ( $current_type === 'post' ) {
			$url_params['cat'] = $cat_filter ?: null;
			$url_params['show_posts'] = $show_posts ? '1' : '0';
		} elseif ( $current_type === 'page' ) {
			$url_params['parent'] = $parent_filter ?: null;
		}
		$url   = add_query_arg( $url_params, $base_admin );
		$class = $key === $sort_param ? ' class="current-sort"' : '';
		$sort_links .= '<a'.$class.' href="'.esc_url($url).'">'.$opt['label'].'</a> | ';
	}
	$sort_links = rtrim( $sort_links, ' | ' );



	/*──────────────────────────────────────────
	 * (4) 一覧出力
	 *──────────────────────────────────────────*/ ?>
	<div class="lw-seo-bulk-wrap">
		<!-- ページヘッダー -->
		<div class="lw-seo-bulk-header">
			<div class="lw-seo-bulk-header-left">
				<span class="dashicons dashicons-<?php echo $current_type === 'post' ? 'admin-post' : 'admin-page'; ?>"></span>
				<div class="lw-seo-bulk-header-text">
					<h1><?php echo esc_html( $page_title ); ?></h1>
					<span class="lw-seo-bulk-count"><?php echo number_format( $total_posts ); ?> 件</span>
					<p class="lw-seo-bulk-lead">各ページの SEO の設定を、一覧でまとめて書けます。</p>
				</div>
				<?php lw_voice_help_button( 'lw-seo-bulk-guide-list' ); ?>
			</div>
		</div>
		<?php lw_voice_help_text( 'lw-seo-bulk-guide-list', lw_get_seo_bulk_guide_text() ); ?>

		<!-- フィルターバー -->
		<div class="lw-seo-filter-bar">
			<!-- 投稿タイプ切替 -->
			<div class="lw-seo-filter-group">
				<span class="lw-seo-filter-label">表示</span>
				<div class="lw-seo-filter-tabs">
					<a href="<?php echo esc_url( add_query_arg(['type'=>'post','cat'=>null,'sort'=>$sort_param,'show_posts'=>$show_posts?'1':'0'], $base_admin) ); ?>" class="lw-seo-filter-tab <?php echo $current_type==='post'?'active':''; ?>">
						<span class="dashicons dashicons-admin-post"></span> 投稿
					</a>
					<a href="<?php echo esc_url( add_query_arg(['type'=>'page','parent'=>null,'sort'=>$sort_param], $base_admin) ); ?>" class="lw-seo-filter-tab <?php echo $current_type==='page'?'active':''; ?>">
						<span class="dashicons dashicons-admin-page"></span> 固定ページ
					</a>
				</div>
			</div>

			<!-- 並び替え -->
			<div class="lw-seo-filter-group">
				<span class="lw-seo-filter-label">並び替え</span>
				<div class="lw-seo-sort-tabs">
					<?php foreach ( $sort_opts as $key => $opt ) :
						$url_params = ['type'=>$current_type,'sort'=>$key];
						if ( $current_type === 'post' ) {
							$url_params['cat'] = $cat_filter ?: null;
							$url_params['show_posts'] = $show_posts ? '1' : '0';
						} elseif ( $current_type === 'page' ) {
							$url_params['parent'] = $parent_filter ?: null;
						}
						$url = add_query_arg( $url_params, $base_admin );
					?>
						<a href="<?php echo esc_url($url); ?>" class="lw-seo-sort-tab <?php echo $key === $sort_param ? 'active' : ''; ?>"><?php echo esc_html($opt['label']); ?></a>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<!-- カテゴリー/階層フィルター -->
		<?php if ( $current_type === 'post' ) : ?>
			<div class="lw-seo-category-filter">
				<div class="lw-seo-category-header">
					<span class="dashicons dashicons-category"></span>
					<span class="lw-seo-category-title">カテゴリー</span>
					<a href="<?php echo $toggle_url; ?>" class="lw-seo-toggle-posts"><?php echo esc_html( $toggle_label ); ?></a>
				</div>
				<div class="lw-cat-list_wrap reset"><?php echo $cat_list; ?></div>
			</div>
		<?php else : ?>
			<div class="lw-seo-category-filter">
				<div class="lw-seo-category-header">
					<span class="dashicons dashicons-admin-page"></span>
					<span class="lw-seo-category-title">ページ階層</span>
				</div>
				<div class="lw-cat-list_wrap reset"><?php echo $page_list; ?></div>
			</div>
		<?php endif; ?>

		<?php // 説明文の欄の書き方（ステップ13 の Lw SEO基本設定と同じ言い方・2026-11-28 ステップ14 の指摘 3） ?>
		<p class="lw-seo-bulk-note">メタディスクリプションは、検索結果で、ページの題の下に出ることがある説明文です。80〜120文字くらいで書きます。</p>

		<form method="post">
			<?php wp_nonce_field( 'lw_seo_bulk_edit' ); ?>

			<?php
			// トップページにしている固定ページ。説明文・noindex・OGP画像は head_put.php がフロントページの設定（Lw SEO基本設定）を使うので、
			// この行の欄は書けない形にする。SEOタイトルだけは行の値が効く（今の動きのまま・2026-11-28 ステップ14 の指摘 2・決定#3978）
			$front_page_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
			?>

			<?php foreach ( $posts as $post ) :
				$permalink = get_permalink( $post->ID );
				$edit_url  = get_edit_post_link( $post->ID );
				$seo_title = get_post_meta( $post->ID, 'seo_title',       true );
				$seo_desc  = get_post_meta( $post->ID, 'seo_description', true );
				$seo_noidx = get_post_meta( $post->ID, 'seo_noindex',     true ) ?: 'follow';
				$ogp_url   = get_post_meta( $post->ID, 'seo_og_image',    true );
				$seo_301   = get_post_meta( $post->ID, 'seo_301_redirect_url', true );

				$feat_id  = get_post_thumbnail_id( $post->ID );
				$feat_url = $feat_id ? wp_get_attachment_image_url( $feat_id, 'thumbnail' ) : '';

				$post_date_local = date( 'Y-m-d\TH:i', strtotime( $post->post_date ) );

				$cat_html = '';
				if ( $post->post_type === 'post' ) {
					$cat_html = ( new LW_Bulk_Edit_Category_Walker( $post->ID ) )
						->walk( get_categories([ 'hide_empty'=>0,'orderby'=>'term_order','order'=>'ASC' ]), 0, ['selected_cats' => wp_get_post_categories( $post->ID )] );
				}

				$slug_disp   = urldecode( $post->post_name );
				$ogp_target  = 'seo_og_image_' . $post->ID;
				$feat_target = 'feat_image_'   . $post->ID;
				$is_front    = $front_page_id && $post->ID === $front_page_id;
				$front_lock  = $is_front ? ' disabled' : '';
				$front_cls   = $is_front ? ' class="is-front-locked"' : '';
				// 字数は下の JS と同じ数え方（改行と続いた空白は1つの空白）
				$desc_count  = mb_strlen( trim( preg_replace( '/[\r\n\t ]+/u', ' ', (string) $seo_desc ) ) );
			?>
				<div class="lw_seo_page_item_wrap">
					<?php if ( $is_front ) : ?>
						<p class="lw-seo-front-note">このページはトップページです。説明文・noindex・OGP画像は「Lw SEO基本設定」のフロントページの設定が使われます。SEOタイトルを書くと、そちらの題より優先されます。<a href="<?php echo esc_url( admin_url( 'admin.php?page=lw_seo_settings_menu_management' ) ); ?>" target="_blank" rel="noopener noreferrer">「Lw SEO基本設定」を開く</a></p>
					<?php endif; ?>
					<div class="lw_seo_page_item">
						<div class="column main">
							<div><label><a href="<?=$edit_url?>" target="_blank" rel="noopener noreferrer">タイトル</a></label><input name="post_title[<?php echo $post->ID; ?>]" value="<?php echo esc_attr($post->post_title); ?>"></div>
							<div><label>SEOタイトル</label><input name="seo_title[<?php echo $post->ID; ?>]" value="<?php echo esc_attr($seo_title); ?>"></div>
							<div<?php echo $front_cls; ?>>
								<label>メタディスクリプション</label>
								<?php // 120字が隠れずに入る高さ（2行だと80字台で1行目が上に隠れた・2026-11-28 ステップ14 の指摘 3） ?>
								<div class="lw-seo-desc-field">
									<textarea name="seo_description[<?php echo $post->ID; ?>]" rows="4"<?php echo $front_lock; ?>><?php echo esc_textarea($seo_desc); ?></textarea>
									<?php if ( ! $is_front ) : ?>
										<p class="lw-seo-char-count"><span class="lw-seo-char-count-num" data-count-for="seo_description[<?php echo $post->ID; ?>]"><?php echo (int) $desc_count; ?></span>文字（目安は80〜120文字）</p>
									<?php endif; ?>
								</div>
							</div>
							<div>
								<label>301リダイレクト元</label>
								<input name="seo_301_redirect_url[<?php echo $post->ID; ?>]" value="<?php echo esc_attr($seo_301); ?>" placeholder="/old-page や https://example.com/old">
							</div>
						</div>

						<div class="column sub">
							<div><label>スラッグ</label><input name="post_slug[<?php echo $post->ID; ?>]" value="<?php echo esc_attr($slug_disp); ?>"></div>
							<div><label>公開日時</label><input type="datetime-local" name="post_date[<?php echo $post->ID; ?>]" value="<?php echo esc_attr($post_date_local); ?>"></div>
							<div><label>公開ステータス</label>
								<select name="post_status[<?php echo $post->ID; ?>]">
									<?php
									// 4つに無い状態（予約など）は、その状態のまま選んでおく。
									// 2026-11-28 まで、どれも選ばれず先頭の「公開」が送られていた（ステップ14 の指摘 1）
									if ( ! isset( $status_lbl[ $post->post_status ] ) ) {
										$st_obj = get_post_status_object( $post->post_status );
										printf( '<option value="%1$s" selected>%2$s</option>', esc_attr( $post->post_status ), esc_html( $st_obj ? $st_obj->label : $post->post_status ) );
									}
									foreach ( $status_lbl as $k=>$lbl ) {
										printf( '<option value="%1$s"%2$s>%3$s</option>', $k, selected( $post->post_status, $k, false ), $lbl );
									} ?>
								</select>
							</div>
							<div<?php echo $front_cls; ?>><label>noindex設定</label>
								<?php // 札は日本語（値は今のまま。表は noindex のときだけ「検索に出さない」の印を出す・2026-11-28 ステップ14 の指摘 6） ?>
								<select name="seo_noindex[<?php echo $post->ID; ?>]"<?php echo $front_lock; ?>>
									<option value="follow"  <?php selected( $seo_noidx, 'follow' ); ?>>検索に出す（そのまま）</option>
									<option value="noindex" <?php selected( $seo_noidx, 'noindex' ); ?>>検索に出さない（noindex）</option>
								</select>
							</div>
						</div>

						<?php if ( $post->post_type === 'post' ) : ?>
							<div class="column"><div><label>カテゴリー</label><div class="lw_post_cat_wrap"><?php echo $cat_html; ?></div></div></div>
						<?php endif; ?>

						<div class="column">
							<div><label>アイキャッチ</label>
								<div class="costom_post_media_select">
									<input type="hidden" id="<?php echo $feat_target; ?>_url" value="<?php echo esc_attr($feat_url); ?>">
									<input type="hidden" id="<?php echo $feat_target; ?>_id" name="feat_image_id[<?php echo $post->ID; ?>]" value="<?php echo esc_attr($feat_id); ?>">

									<div id="<?php echo $feat_target; ?>_preview" class="preview_on">
										<?php echo $feat_url ? '<img src="'.esc_url($feat_url).'" loading="lazy">' : '<div class="no_image"></div>'; ?>
									</div>

									<button type="button" class="button add_upload_media"
											data-targetid="<?php echo $feat_target; ?>"
											data-title="アイキャッチを選択"
											data-library="image"
											data-frame="select"
											data-button="選択"
											data-multiple="false"
											data-preview="true">画像を選択</button>
									<button type="button" class="button remove_upload_media"
											data-targetid="<?php echo $feat_target; ?>">削除</button>
								</div>
							</div>
						</div>

						<div class="column">
							<div<?php echo $front_cls; ?>><label>OGP画像</label>
								<div class="costom_post_media_select">
									<input type="hidden" id="<?php echo $ogp_target; ?>_url" name="seo_og_image[<?php echo $post->ID; ?>]" value="<?php echo esc_attr($ogp_url); ?>"<?php echo $front_lock; ?>>
									<input type="hidden" id="<?php echo $ogp_target; ?>_id" value="">

									<div id="<?php echo $ogp_target; ?>_preview">
										<?php echo $ogp_url ? '<img src="'.esc_url($ogp_url).'" loading="lazy">' : '<div class="no_image"></div>'; ?>
									</div>

									<button type="button" class="button add_upload_media"
											data-targetid="<?php echo $ogp_target; ?>"
											data-title="OGP画像を選択"
											data-library="image"
											data-frame="select"
											data-button="選択"
											data-multiple="false"
											data-preview="true"<?php echo $front_lock; ?>>画像を選択</button>
									<button type="button" class="button remove_upload_media"
											data-targetid="<?php echo $ogp_target; ?>"<?php echo $front_lock; ?>>削除</button>
								</div>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>

			<div class="lw_seo_page_submit_wrap">
				<?php submit_button( '変更内容を保存する', 'lw_seo_save', 'lw_seo_save', false ); ?>
			</div>

			<?php if ( $total_pages > 1 ) :
				$page_base_args = [
					'page'  => LW_SEO_MENU_SLUG,
					'type'  => $current_type,
					'sort'  => $sort_param,
					'paged' => '%#%',
				];
				if ( $current_type === 'post' ) {
					$page_base_args['cat']        = $cat_filter ?: null;
					$page_base_args['show_posts'] = $show_posts ? '1' : '0';
				} elseif ( $current_type === 'page' ) {
					$page_base_args['parent'] = $parent_filter ?: null;
				}
				$page_base = add_query_arg( $page_base_args, admin_url( 'admin.php' ) );
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo paginate_links([
					'base'      => $page_base,
					'format'    => '',
					'current'   => $paged,
					'total'     => $total_pages,
					'prev_text' => '«',
					'next_text' => '»',
				]);
				echo '</div></div>';
			endif; ?>
		</form>
	</div>

	<style>
	/* ====================================
	   SEO一括編集 - モダンヘッダー＋横スクロール一覧
	   ==================================== */
	.lw-seo-bulk-wrap {
		max-width: 100%;
		padding: 20px;
		box-sizing: border-box;
	}

	/* ページヘッダー */
	.lw-seo-bulk-header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		margin-bottom: 24px;
		flex-wrap: wrap;
		gap: 16px;
	}
	.lw-seo-bulk-header-left {
		display: flex;
		align-items: center;
		gap: 16px;
	}
	.lw-seo-bulk-header-left > .dashicons {
		display: flex;
		align-items: center;
		justify-content: center;
		width: 56px;
		height: 56px;
		background: linear-gradient(135deg, #2b72b5 0%, #3d8fd1 100%);
		border-radius: 14px;
		color: #fff;
		font-size: 28px;
		box-shadow: 0 4px 15px rgba(43, 114, 181, 0.3);
	}
	.lw-seo-bulk-header-text h1 {
		margin: 0;
		font-size: 24px;
		font-weight: 700;
		color: #1e3a5f;
	}
	.lw-seo-bulk-count {
		font-size: 14px;
		line-height: 1.8;
		color: #64748b;
	}

	/* フィルターバー */
	.lw-seo-filter-bar {
		display: flex;
		flex-wrap: wrap;
		gap: 24px;
		margin-bottom: 20px;
		padding: 20px;
		background: #fff;
		border-radius: 12px;
		box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
	}
	.lw-seo-filter-group {
		display: flex;
		align-items: center;
		gap: 12px;
	}
	.lw-seo-filter-label {
		font-size: 13px;
		font-weight: 600;
		color: #64748b;
	}
	.lw-seo-filter-tabs {
		display: flex;
		gap: 8px;
	}
	.lw-seo-filter-tab {
		display: inline-flex;
		align-items: center;
		gap: 6px;
		padding: 10px 16px;
		background: #f1f5f9;
		border-radius: 8px;
		font-size: 13px;
		font-weight: 500;
		color: #475569;
		text-decoration: none;
		transition: all 0.2s ease;
	}
	.lw-seo-filter-tab .dashicons {
		font-size: 16px;
		width: 16px;
		height: 16px;
	}
	.lw-seo-filter-tab:hover {
		background: #e2e8f0;
		color: #1e293b;
	}
	.lw-seo-filter-tab.active {
		background: linear-gradient(135deg, #2b72b5 0%, #3d8fd1 100%);
		color: #fff;
		box-shadow: 0 2px 8px rgba(43, 114, 181, 0.3);
	}
	.lw-seo-sort-tabs {
		display: flex;
		gap: 4px;
	}
	.lw-seo-sort-tab {
		padding: 8px 12px;
		background: transparent;
		border-radius: 6px;
		font-size: 12px;
		color: #64748b;
		text-decoration: none;
		transition: all 0.2s ease;
	}
	.lw-seo-sort-tab:hover {
		background: #f1f5f9;
		color: #1e293b;
	}
	.lw-seo-sort-tab.active {
		background: #1e3a5f;
		color: #fff;
	}

	/* カテゴリーフィルター */
	.lw-seo-category-filter {
		margin-bottom: 20px;
		background: #fff;
		border-radius: 12px;
		box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
		overflow: hidden;
	}
	.lw-seo-category-header {
		display: flex;
		align-items: center;
		gap: 10px;
		padding: 16px 20px;
		background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
		border-bottom: 1px solid #e2e8f0;
	}
	.lw-seo-category-header .dashicons {
		font-size: 18px;
		width: 18px;
		height: 18px;
		color: #2b72b5;
	}
	.lw-seo-category-title {
		font-size: 14px;
		font-weight: 600;
		color: #1e3a5f;
		flex: 1;
	}
	.lw-seo-toggle-posts {
		font-size: 12px;
		color: #2b72b5;
		text-decoration: none;
	}
	.lw-seo-toggle-posts:hover {
		text-decoration: underline;
	}
	.lw-seo-category-filter .lw-cat-list_wrap {
		margin: 0;
		padding: 16px 20px;
		max-height: 250px;
		border-radius: 0;
		box-shadow: none;
	}

	/* 2026-11-28 ステップ14 の指摘 2・3・4・6・7 */
	.lw-seo-bulk-lead {
		margin: 2px 0 0;
		font-size: 13px;
		color: #475569;
	}
	.lw-seo-bulk-note {
		margin: 0 0 16px;
		font-size: 13px;
		line-height: 1.7;
		color: #475569;
	}
	.lw-page-tree-leaf {
		color: #50575e;
	}
	.lw_seo_page_item_wrap .lw-seo-front-note {
		margin: 0 0 12px;
		padding: 10px 14px;
		background: #fff8e5;
		border-left: 4px solid #ffb900;
		border-radius: 4px;
		font-size: 13px;
		line-height: 1.7;
		color: #1e3a5f;
	}
	.lw_seo_page_item_wrap .lw-seo-front-note a {
		margin-left: 8px;
		white-space: nowrap;
	}
	.lw_seo_page_item_wrap .is-front-locked {
		opacity: 0.5;
	}
	.lw_seo_page_item_wrap .lw-seo-char-count {
		margin: 4px 0 0;
		font-size: 12px;
		color: #64748b;
		text-align: right;
	}
	/* 日本語の札が切れない幅（ほかの選ぶ欄は 154px のまま） */
	.lw_seo_page_item_wrap .lw_seo_page_item .column.sub select[name^="seo_noindex"] {
		width: 200px !important;
	}
	</style>
	<script>
	/* 説明文の字数（ステップ13 の Lw SEO基本設定と同じ数え方。改行と続いた空白は1つの空白として数える・2026-11-28 ステップ14 の指摘 3） */
	document.querySelectorAll('.lw-seo-char-count-num[data-count-for]').forEach(function (num) {
		var field = document.querySelector('textarea[name="' + num.getAttribute('data-count-for') + '"]');
		if (!field) return;
		var count = function () {
			num.textContent = Array.from(field.value.replace(/[\r\n\t ]+/g, ' ').trim()).length;
		};
		field.addEventListener('input', count);
		count();
	});
	</script>
<?php
}

lw_seo_bulk_edit_page();
