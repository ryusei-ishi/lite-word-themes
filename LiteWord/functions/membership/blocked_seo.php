<?php
if ( !defined( 'ABSPATH' ) ) exit;
/* ===============================================================
 * LiteWord   ― 会員限定ページを止めた画面で、外の SEO プラグインに記事の説明文を出させない
 *
 * login_handler.php の lw_membership_block() は、ログイン画面・閲覧できない画面・停止中の画面に差し替えるとき、
 * LiteWord 自身の SEO（lw_output_seo_meta_tags）と構造化データ（output_json_dl）を止めている。
 * 外の SEO プラグインも同じ画面の wp_head に、その記事の説明文（meta description・og:description・
 * twitter:description・構造化データの description）を出すので、ここで止める。
 * 説明文を入れていない記事でも、本文から作った説明文が出るプラグインがある。
 *
 * 止め方は、それぞれのプラグインが用意している公式のフィルターで、説明文の項目だけを空にする。
 * プラグインの <head> の出力を丸ごと止める形にはしない（題名・canonical・robots の noindex まで消えるため）。
 * 空にした項目は、どのプラグインも出力しない（出力の前に空かどうかを見ている）。
 *
 * 呼ぶのは lw_membership_block() で止めると決めたときだけ（その要求の中だけで効く）。
 * 公開の記事・見られる人の画面では呼ばれない。プラグインが入っていなければ何も足さない。
 * =============================================================== */

/**
 * 止めた画面で、外の SEO プラグインの説明文を空にする
 */
function lw_membership_hide_seo_plugin_meta() {

	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	// Yoast SEO
	if ( defined( 'WPSEO_VERSION' ) ) {
		add_filter( 'wpseo_metadesc', '__return_empty_string', 999 );
		add_filter( 'wpseo_opengraph_desc', '__return_empty_string', 999 );
		add_filter( 'wpseo_twitter_description', '__return_empty_string', 999 );
		add_filter( 'wpseo_schema_graph', 'lw_membership_strip_schema_text', 999 );
	}

	// All in One SEO
	if ( defined( 'AIOSEO_VERSION' ) ) {
		add_filter( 'aioseo_description', '__return_empty_string', 999 );
		add_filter( 'aioseo_facebook_tags', 'lw_membership_strip_social_description', 999 );
		add_filter( 'aioseo_twitter_tags', 'lw_membership_strip_social_description', 999 );
		add_filter( 'aioseo_schema_output', 'lw_membership_strip_schema_text', 999 );
	}

	// Rank Math
	if ( defined( 'RANK_MATH_VERSION' ) ) {
		add_filter( 'rank_math/frontend/description', '__return_empty_string', 999 );
		add_filter( 'rank_math/opengraph/facebook/og_description', '__return_empty_string', 999 );
		add_filter( 'rank_math/opengraph/twitter/twitter_description', '__return_empty_string', 999 );
		add_filter( 'rank_math/schema/validated_data', 'lw_membership_strip_schema_text', 999 );
	}

	// SEOPress
	if ( defined( 'SEOPRESS_VERSION' ) ) {
		add_filter( 'seopress_titles_desc', '__return_empty_string', 999 );
		add_filter( 'seopress_social_og_desc', '__return_empty_string', 999 );
		add_filter( 'seopress_social_twitter_card_desc', '__return_empty_string', 999 );
	}
}

/**
 * SNS 用のタグの一覧から、説明文のタグを外す（All in One SEO の og:description・twitter:description）
 *
 * @param array $tags タグ名 => 中身
 * @return array
 */
function lw_membership_strip_social_description( $tags ) {
	if ( is_array( $tags ) ) {
		unset( $tags['og:description'], $tags['twitter:description'] );
	}
	return $tags;
}

/**
 * 構造化データから、説明文と本文の項目（description・articleBody）を外す（入れ子の中も）
 *
 * @param mixed $data 構造化データ（配列）
 * @return mixed
 */
function lw_membership_strip_schema_text( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	unset( $data['description'], $data['articleBody'] );
	foreach ( $data as $key => $value ) {
		if ( is_array( $value ) ) {
			$data[ $key ] = lw_membership_strip_schema_text( $value );
		}
	}
	return $data;
}
