<?php
if ( !defined( 'ABSPATH' ) ) exit;
/* ===============================================================
 * LiteWord   ― 会員限定表示機能（カテゴリー単位・管理画面）
 *
 * 投稿・固定ページ単位の設定は restrict_admin.php。
 * こちらはカテゴリーに設定して、そのカテゴリーの投稿とカテゴリー一覧ページを
 * まとめて守る。保存先は term meta の `_lw_allowed_roles`
 * （post meta と同じキー名だがテーブルが別なので衝突しない）。
 *
 * 判定そのものは roles.php ／ フロントの適用は restrict_front.php。
 * =============================================================== */

/**
 * ① カテゴリー編集画面に「観覧権限」欄を追加
 *
 * ⚠️ 新規追加フォーム（category_add_form_fields）には出さない。
 *    既存のカテゴリー設定（レイアウト・SEO 等）も編集画面だけに出しており、
 *    そちらに合わせている。作成後に編集画面から設定する。
 */
add_action( 'category_edit_form_fields', 'lw_add_category_view_role_field' );
function lw_add_category_view_role_field( $term ) {

	$saved     = lw_get_term_allowed_roles( $term->term_id );
	$mode      = lw_get_term_role_mode( $term->term_id );
	$inherited = lw_get_inherited_term_setting( $term->term_id );
	$roles     = wp_roles()->roles;

	/* 「親を継ぐ」を選ぶと実際どうなるかを、その場で文章にして見せる */
	if ( ! $inherited ) {
		$inherit_note = '上に親カテゴリーが無いので、この場合は全員が見られます。';
	} elseif ( empty( $inherited['roles'] ) ) {
		$parent = get_term( $inherited['term_id'], 'category' );
		$inherit_note = sprintf(
			'いま継いでいるのは「%s」の<strong>制限しない</strong>設定です。全員が見られます。',
			esc_html( $parent && ! is_wp_error( $parent ) ? $parent->name : '親カテゴリー' )
		);
	} else {
		$parent = get_term( $inherited['term_id'], 'category' );
		$all    = wp_roles()->roles;
		$names  = array_map( function ( $key ) use ( $all ) {
			return esc_html( translate_user_role( $all[ $key ]['name'] ?? $key ) );
		}, $inherited['roles'] );
		$inherit_note = sprintf(
			'いま継いでいるのは「%s」の設定です（<strong>%s</strong>だけ閲覧可）。',
			esc_html( $parent && ! is_wp_error( $parent ) ? $parent->name : '親カテゴリー' ),
			implode( '・', $names )
		);
	}

	wp_nonce_field( 'lw_category_view_role_save', 'lw_category_view_role_nonce' );
	?>
	<tr class="form-field">
		<th scope="row"><label>観覧権限</label></th>
		<td>
			<p class="description" style="margin:0 0 10px;">
				このカテゴリーの<strong>投稿</strong>と<strong>カテゴリー一覧ページ</strong>に効きます。<br>
				投稿側の「観覧権限」が設定されている場合は、<strong>そちらが優先</strong>されます。
			</p>

			<label style="display:block;margin-bottom:6px;">
				<input type="radio" name="lw_category_role_mode" value="inherit" <?php checked( $mode, 'inherit' ); ?>>
				<strong>親カテゴリーに従う</strong>（既定）
			</label>
			<p class="description" style="margin:-2px 0 10px 24px;"><?php echo wp_kses_post( $inherit_note ); ?></p>

			<label style="display:block;margin-bottom:6px;">
				<input type="radio" name="lw_category_role_mode" value="public" <?php checked( $mode, 'public' ); ?>>
				<strong>制限しない</strong>（全員が見られる）
			</label>
			<p class="description" style="margin:-2px 0 10px 24px;">
				親カテゴリーが会員限定でも、<strong>ここだけは公開</strong>にできます。
			</p>

			<label style="display:block;margin-bottom:6px;">
				<input type="radio" name="lw_category_role_mode" value="custom" <?php checked( $mode, 'custom' ); ?>>
				<strong>指定した権限だけ</strong>
			</label>
			<div style="margin:0 0 4px 24px;">
				<?php foreach ( $roles as $role_key => $role_data ) : ?>
					<label style="display:block;margin-bottom:4px;">
						<input type="checkbox" name="lw_category_allowed_roles[]" value="<?php echo esc_attr( $role_key ); ?>"
							<?php checked( in_array( $role_key, $saved, true ) ); ?>>
						<?php echo esc_html( translate_user_role( $role_data['name'] ) ); ?>
					</label>
				<?php endforeach; ?>
				<p class="description" style="margin:4px 0 0;">
					1つもチェックしないまま保存すると「親カテゴリーに従う」に戻ります。
				</p>
			</div>
		</td>
	</tr>

	<!-- ▼ 適用範囲 -->
	<tr class="form-field">
		<th scope="row"><label for="lw_category_restrict_scope">観覧権限の適用範囲</label></th>
		<td>
			<?php $scope = lw_get_term_restrict_scope( $term->term_id ); ?>
			<select name="lw_category_restrict_scope" id="lw_category_restrict_scope">
				<option value="both"    <?php selected( $scope, 'both' );    ?>>投稿とカテゴリー一覧の両方（既定）</option>
				<option value="single"  <?php selected( $scope, 'single' );  ?>>投稿だけ（カテゴリー一覧は誰でも見られる）</option>
				<option value="archive" <?php selected( $scope, 'archive' ); ?>>カテゴリー一覧だけ（投稿は誰でも見られる）</option>
			</select>
			<p class="description">
				上の「観覧権限」をどこに効かせるかです。<br>
				「投稿だけ」にすると、記事の一覧（カテゴリーページ）は誰でも見られて、記事を開くとログインが必要になります。
			</p>
		</td>
	</tr>
	<?php
}

/**
 * ② 保存処理
 *
 * ⚠️ nonce が無ければ何もせずに戻る。
 *    `edited_category` はクイック編集からも発火するが、そちらのフォームには
 *    この nonce もチェックボックスも無い。ここで抜けないと
 *    「クイック編集で名前を直しただけで閲覧権限が全部消える」ことになる。
 */
add_action( 'edited_category', 'lw_save_category_view_role' );
function lw_save_category_view_role( $term_id ) {

	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	if ( ! isset( $_POST['lw_category_view_role_nonce'] ) ||
	     ! wp_verify_nonce( $_POST['lw_category_view_role_nonce'], 'lw_category_view_role_save' ) ) {
		return;
	}

	$mode = isset( $_POST['lw_category_role_mode'] ) ? sanitize_key( $_POST['lw_category_role_mode'] ) : 'inherit';
	if ( ! in_array( $mode, [ 'inherit', 'public', 'custom' ], true ) ) {
		$mode = 'inherit';
	}

	$roles = ( isset( $_POST['lw_category_allowed_roles'] ) && is_array( $_POST['lw_category_allowed_roles'] ) )
		? array_values( array_filter( array_map( 'sanitize_key', $_POST['lw_category_allowed_roles'] ) ) )
		: [];

	// 「指定した権限だけ」を選んだのに1つもチェックが無い＝指定できていないので、親に従う扱いに戻す
	if ( $mode === 'custom' && empty( $roles ) ) {
		$mode = 'inherit';
	}

	if ( $mode === 'custom' ) {
		update_term_meta( $term_id, '_lw_allowed_roles', $roles );
		update_term_meta( $term_id, '_lw_role_mode', 'custom' );

	} elseif ( $mode === 'public' ) {
		// 親が会員限定でも、このカテゴリーは全員が見られる
		delete_term_meta( $term_id, '_lw_allowed_roles' );
		update_term_meta( $term_id, '_lw_role_mode', 'public' );

	} else {
		// 既定（親に従う）はメタを持たない
		delete_term_meta( $term_id, '_lw_allowed_roles' );
		delete_term_meta( $term_id, '_lw_role_mode' );
	}

	// 適用範囲（既定の both のときはメタを持たない）
	$scope = isset( $_POST['lw_category_restrict_scope'] ) ? sanitize_key( $_POST['lw_category_restrict_scope'] ) : 'both';
	if ( in_array( $scope, [ 'single', 'archive' ], true ) ) {
		update_term_meta( $term_id, '_lw_restrict_scope', $scope );
	} else {
		delete_term_meta( $term_id, '_lw_restrict_scope' );
	}

	// このカテゴリーに属する投稿のキャッシュもまとめて無効化する
	lw_bump_allowed_roles_cache_version();

	// LiteWord Cache が保存したページも全部消す（このカテゴリーの投稿・一覧を、前の設定のまま返さない）
	lw_membership_clear_lw_cache();
}

/**
 * LiteWord Cache（plugins/lw-cache）が保存したページを全部消す
 *
 * LiteWord Cache が保存したページは WordPress を通さずに返される（advanced-cache.php）。
 * 保存したページを消すきっかけは投稿の保存と削除だけなので、カテゴリーの観覧権限を変えたときは、ここで消す。
 * プラグインには外から呼べる「全部消す」関数が無い（管理画面のボタンの処理は、確認と画面の移動つき）。
 * LiteWord Cache が返すのはキャッシュのフォルダの中の index.html だけなので、それを全部消す。
 * 同じフォルダにほかのプラグインが置いたもの（CSS・JS など）と .htaccess は残す。
 * LiteWord Cache を有効にしていないサイトでは何もしない。
 */
function lw_membership_clear_lw_cache() {

	if ( ! defined( 'LW_CACHE_CACHE_DIR' ) ) {
		return;
	}

	$dir     = realpath( LW_CACHE_CACHE_DIR );
	$content = realpath( WP_CONTENT_DIR );
	// wp-content の中のフォルダのときだけ（ほかの場所の index.html は消さない）
	if ( ! $dir || ! $content || ! is_dir( $dir ) || strpos( $dir, $content . DIRECTORY_SEPARATOR ) !== 0 ) {
		return;
	}

	try {
		$files = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::LEAVES_ONLY,
			RecursiveIteratorIterator::CATCH_GET_CHILD   // 開けないフォルダは飛ばす
		);
		foreach ( $files as $file ) {
			if ( $file->getFilename() === 'index.html' && $file->isFile() && ! $file->isLink() ) {
				wp_delete_file( $file->getPathname() );
			}
		}
	} catch ( Exception $e ) {
		return;   // 消せなくても、カテゴリーの保存は止めない
	}
}

/* -------------------------------------------------- *
 * ③ カテゴリー一覧テーブルに「閲覧権限」列を追加
 * -------------------------------------------------- */

/** 列追加 */
add_filter( 'manage_edit-category_columns', 'lw_add_category_view_role_column' );
function lw_add_category_view_role_column( $columns ) {
	$columns['lw_view_roles'] = '閲覧権限';
	return $columns;
}

/** 列内容 */
add_filter( 'manage_category_custom_column', 'lw_render_category_view_role_column', 10, 3 );
function lw_render_category_view_role_column( $content, $column_name, $term_id ) {

	if ( $column_name !== 'lw_view_roles' ) {
		return $content;
	}

	$all_roles = wp_roles()->roles;
	$names_of  = function ( $keys ) use ( $all_roles ) {
		return implode( ', ', array_map( function ( $key ) use ( $all_roles ) {
			return esc_html( translate_user_role( $all_roles[ $key ]['name'] ?? $key ) );
		}, $keys ) );
	};

	$mode = lw_get_term_role_mode( $term_id );

	/* 親が会員限定でも、ここだけ公開しているケース */
	if ( $mode === 'public' ) {
		return '<span class="lw-role-label">制限しない</span>';
	}

	/* 親に従っているケース。何を継いでいるかまで出す */
	if ( $mode === 'inherit' ) {
		$inherited = lw_get_inherited_term_setting( $term_id );
		if ( ! $inherited || empty( $inherited['roles'] ) ) {
			return '<span class="lw-role-label">全員可</span>';
		}
		$parent = get_term( $inherited['term_id'], 'category' );
		return $names_of( $inherited['roles'] )
			. '<br><span style="color:#646970;">親「'
			. esc_html( $parent && ! is_wp_error( $parent ) ? $parent->name : '?' )
			. '」から継承</span>';
	}

	/* このカテゴリーで指定しているケース */
	$roles = lw_get_term_allowed_roles( $term_id );
	if ( empty( $roles ) ) {
		return '<span class="lw-role-label">全員可</span>';
	}

	$scope_label = [
		'both'    => '',
		'single'  => '<br><span style="color:#646970;">投稿だけ</span>',
		'archive' => '<br><span style="color:#646970;">一覧だけ</span>',
	];
	$scope = lw_get_term_restrict_scope( $term_id );

	return $names_of( $roles ) . ( $scope_label[ $scope ] ?? '' );
}
