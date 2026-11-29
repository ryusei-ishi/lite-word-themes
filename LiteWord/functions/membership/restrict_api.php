<?php
if ( !defined( 'ABSPATH' ) ) exit;
/* ===============================================================
 * LiteWord   ― 会員限定表示機能（ページ以外の経路）
 *
 * restrict_front.php は「ページとして開いたとき」しか止めていない。
 * 同じ本文が REST API と RSS からはログインなしで読めていたので、ここで塞ぐ。
 *   ① REST API  … /wp/v2/posts・/wp/v2/pages（単体・一覧・_embed）の content と excerpt を空にする（SEO プラグインが足す説明文の項目は外す）
 *   ② RSS/Atom … content:encoded・description（抜粋）を空にする
 *   ③ メディア  … /wp/v2/media の一覧から、会員限定の記事に添付されたものを外す
 *   ④ SEO プラグインの道 … プラグインが別に持つ、誰でも呼べる道で、見る権限の無い人には記事の情報を返さない
 *
 * 判定はページ表示と同じ lw_membership_can_view_post()（roles.php）。
 * 題名と URL は今までどおり出す（一覧から外すかは別の判断・2026-08-12 に見送り）。
 * =============================================================== */

/**
 * REST で本文を返してよいか
 *
 * 🚨 ブロックエディタは REST（context=edit）で本文を読み書きする。
 *    その投稿を編集できる人まで空にすると、編集画面で本文が消えて保存で上書きされる。
 *    だから「見る権限」に加えて「編集できる人」も通す。
 *
 * ⚠️ REST はノンス（X-WP-Nonce）が無いリクエストを未ログインとして扱う。
 *    一覧ブロックの JS は fetch にノンスを付けていないので、会員が見ても未ログインと同じ結果になる。
 *
 * @param WP_Post $post
 * @return bool
 */
function lw_membership_rest_can_read( $post ) {
	return lw_membership_can_view_post( $post ) || current_user_can( 'edit_post', $post->ID );
}

/* ---------- ① REST API ---------- */
add_filter( 'rest_prepare_post', 'lw_membership_rest_hide_content', 10, 2 );
add_filter( 'rest_prepare_page', 'lw_membership_rest_hide_content', 10, 2 );
function lw_membership_rest_hide_content( $response, $post ) {

	if ( ! ( $response instanceof WP_REST_Response ) || lw_membership_rest_can_read( $post ) ) {
		return $response;
	}

	$data = $response->get_data();
	foreach ( [ 'content', 'excerpt' ] as $field ) {
		if ( ! isset( $data[ $field ] ) || ! is_array( $data[ $field ] ) ) {
			continue;   // _fields で外されている
		}
		foreach ( [ 'rendered', 'raw' ] as $key ) {
			if ( isset( $data[ $field ][ $key ] ) ) {
				$data[ $field ][ $key ] = '';
			}
		}
	}

	/*
	 * SEO プラグインが足す項目にも説明文（本文の抜粋から作ったものも）が入るので、その項目ごと外す。
	 *   Yoast SEO … yoast_head・yoast_head_json
	 *   All in One SEO … aioseo_head・aioseo_head_json・aioseo_meta_data
	 *   Rank Math … rankMath（サイトエディターのときだけ足される）
	 * 題名と URL だけの項目（All in One SEO のパンくず aioseo_breadcrumb など）は、ほかと同じく残す。
	 * SEOPress は、この応答に項目を足さない（2026-11-29 に、それぞれの最新版で確かめた）。
	 */
	foreach ( [ 'yoast_head', 'yoast_head_json', 'aioseo_head', 'aioseo_head_json', 'aioseo_meta_data', 'rankMath' ] as $field ) {
		unset( $data[ $field ] );
	}
	$response->set_data( $data );

	return $response;
}

/* ---------- ② RSS / Atom / RDF ---------- */
add_filter( 'the_content_feed', 'lw_membership_feed_hide_text', 999 );
add_filter( 'the_excerpt_rss', 'lw_membership_feed_hide_text', 999 );
function lw_membership_feed_hide_text( $text ) {
	return lw_membership_can_view_post( get_post() ) ? $text : '';
}

/* ---------- ③ メディアの一覧 ---------- */
/**
 * 会員限定の記事に添付されたメディアを /wp/v2/media の一覧から外す
 *
 * ⚠️ 外すのは「一覧」だけ。/wp/v2/media/<ID> の単体は今までどおり開ける（2026-09-16 Ryuichi 判断）。
 *    /wp-content/uploads/ のファイルそのものは、カスタマイザー「会員限定の記事の写真・PDF を守る」を
 *    ON にしたときだけ守る（protect_files/。サーバーによっては機能しない）。
 * ⚠️ 「添付」＝その記事の編集画面でアップロードしたもの（post_parent）。
 *    メディアライブラリから直接入れて記事に貼っただけの画像は、どの記事にも属さないので外れない。
 */
add_filter( 'rest_attachment_query', 'lw_membership_rest_hide_attachments' );
function lw_membership_rest_hide_attachments( $args ) {
	global $wpdb;

	// 管理者は常にすべて見られる（lw_check_view_permission() と同じ）
	if ( current_user_can( 'administrator' ) ) {
		return $args;
	}

	/*
	 * 🚨 添付を持つ記事を全部読んで1件ずつ判定すると、記事の多いサイトでこの一覧を開くたびに重くなる
	 *    （未ログインでも叩ける）。先に SQL で「制限がかかりうる記事」だけに絞ってから、正確な判定をする。
	 *    絞り込みの条件は「投稿自身に権限がある」か「制限のあるカテゴリーに入っている」。
	 *    例外（誰でも閲覧できる）の記事も候補に入るが、そこは下の判定で通すので漏れも取りこぼしも出ない。
	 */
	$restricted_cats = lw_membership_restricted_category_ids();
	$conditions      = [
		"EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = '_lw_allowed_roles' AND m.meta_value NOT IN ( '', 'a:0:{}' ) )",
	];
	if ( $restricted_cats ) {
		$conditions[] = "EXISTS ( SELECT 1 FROM {$wpdb->term_relationships} tr"
			. " INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id"
			. " WHERE tr.object_id = p.ID AND tt.taxonomy = 'category' AND tt.term_id IN ( " . implode( ',', array_map( 'intval', $restricted_cats ) ) . ' ) )';
	}

	$parent_ids = array_map( 'intval', $wpdb->get_col(
		"SELECT DISTINCT a.post_parent FROM {$wpdb->posts} a"
		. " INNER JOIN {$wpdb->posts} p ON p.ID = a.post_parent AND p.post_type IN ( 'post', 'page' )"
		. " WHERE a.post_type = 'attachment' AND a.post_parent > 0 AND ( " . implode( ' OR ', $conditions ) . ' )'
	) );
	if ( ! $parent_ids ) {
		return $args;
	}
	_prime_post_caches( $parent_ids, true, true );   // 候補だけ。1件ずつメタとタームを読みに行かない

	$hidden = [];
	foreach ( $parent_ids as $parent_id ) {
		$parent = get_post( (int) $parent_id );
		if ( $parent && ! lw_membership_rest_can_read( $parent ) ) {
			$hidden[] = $parent->ID;
		}
	}

	if ( $hidden ) {
		$current                     = isset( $args['post_parent__not_in'] ) ? (array) $args['post_parent__not_in'] : [];
		$args['post_parent__not_in'] = array_merge( $current, $hidden );
	}

	return $args;
}

/* ---------- ④ SEO プラグインが別に持つ、誰でも呼べる道 ---------- */
/**
 * SEO プラグインが別に持つ、ログインなしで呼べる道（URL か ID を渡すと、その記事の説明文などを返す）で、
 * 見る権限の無い人には記事の情報を返さない。判定は ① と同じ lw_membership_rest_can_read()。
 *   Yoast SEO … /yoast/v1/get_head?url=
 *   Rank Math … /rankmath/v1/getHead?url=（「ヘッドレス CMS のサポート」を ON にしたときだけある道）
 *   SEOPress  … /seopress/v1/posts/<ID>・/seopress/v1/posts/by-url?url=
 * All in One SEO の道はログインが要るので、ここには無い（2026-11-29 に、それぞれの最新版で確かめた）。
 *
 * 🚨 説明文のフィルター（wpseo_metadesc など）で消す形にはしない。プラグインごと・版ごとに説明文の出どころ
 *    （og・twitter・構造化データ・保存した値をそのまま返すものなど）が多く、1つ見落とすと読めてしまう。
 *    SEOPress は応答を自分で出して終わる（wp_send_json）ので、応答ができたあと（rest_post_dispatch）では手を入れられない。
 *    だから、WordPress が道を決めたあと・その道の処理が動く前（rest_request_before_callbacks）に、相手の記事を見て止める。
 * プラグインが入っていないサイトでは、この道が無いのでここまで来ない。会員限定でない記事と、見られる人の応答は変えない。
 */
add_filter( 'rest_request_before_callbacks', 'lw_membership_rest_guard_seo_routes', 10, 3 );
function lw_membership_rest_guard_seo_routes( $response, $handler, $request ) {

	if ( is_wp_error( $response ) || ! ( $request instanceof WP_REST_Request ) ) {
		return $response;
	}

	// WordPress は道の名前を大文字・小文字を区別せずに選ぶので、ここも区別しない
	$route = untrailingslashit( (string) $request->get_route() );
	if ( preg_match( '#^/seopress/v1/posts/(\d+)$#i', $route, $m ) ) {
		$ids = [ (int) $m[1] ];
	} elseif ( preg_match( '#^/(yoast/v1/get_head|rankmath/v1/gethead|seopress/v1/posts/by-url)$#i', $route ) ) {
		$ids = lw_membership_rest_seo_target_ids( $request );
	} else {
		return $response;
	}

	foreach ( array_unique( array_filter( $ids ) ) as $id ) {
		$post = get_post( $id );
		if ( $post && in_array( $post->post_type, [ 'post', 'page' ], true ) && ! lw_membership_rest_can_read( $post ) ) {
			return new WP_Error(
				'lw_membership_restricted',
				'この記事は、見る権限のある人にだけ表示します。',
				[ 'status' => rest_authorization_required_code() ]
			);
		}
	}

	return $response;
}

/**
 * URL を渡す道で、プラグインが説明しうる記事の ID
 *
 * URL の道（パーマリンク・?p= など）を url_to_postid() で読むのに加えて、記事を選ぶ値（p・page_id・name・pagename）を
 * URL の中と、要求そのものからも拾う。Rank Math は WordPress の読み方（wp()）で記事を選ぶので、要求に付いた ?p= なども効く。
 * 多めに拾っても、止めるのは見る権限の無い会員限定の記事だけなので困らない。
 *
 * @param WP_REST_Request $request
 * @return int[]
 */
function lw_membership_rest_seo_target_ids( $request ) {

	$ids    = [];
	$groups = [ $request->get_query_params(), $request->get_body_params() ];

	$url = $request->get_param( 'url' );
	if ( is_scalar( $url ) && (string) $url !== '' ) {
		$ids[] = url_to_postid( (string) $url );
		parse_str( (string) wp_parse_url( (string) $url, PHP_URL_QUERY ), $url_vars );
		$groups[] = $url_vars;
	}

	foreach ( $groups as $vars ) {
		$vars = (array) $vars;
		foreach ( [ 'p', 'page_id' ] as $key ) {
			if ( isset( $vars[ $key ] ) && is_scalar( $vars[ $key ] ) ) {
				$ids[] = absint( $vars[ $key ] );
			}
		}
		foreach ( [ 'name' => 'post', 'pagename' => 'page' ] as $key => $type ) {
			if ( isset( $vars[ $key ] ) && is_scalar( $vars[ $key ] ) && (string) $vars[ $key ] !== '' ) {
				$found = get_page_by_path( (string) $vars[ $key ], OBJECT, $type );
				if ( $found ) {
					$ids[] = (int) $found->ID;
				}
			}
		}
	}

	return $ids;
}
