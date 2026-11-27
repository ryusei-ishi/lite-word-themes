/**
 * ブロックエディターで「@」のあとにユーザーの一覧を出さない（2026-11-27）
 *
 * WordPress 本体は、本文で「@」を打つと、サイトのユーザー名の一覧（users の補完）を出す。
 * LiteWord を使うのは1人で作るサイトが多く、本文でユーザーを呼ぶ使い道は無い。
 * メールアドレス（info@example.com）の後ろにカーソルが来たときにも一覧が出て、文の上に重なっていた
 * （設定ガイド第13話・ステップ12 のひな形の窓口で見つかった）。
 *
 * 外すのは users の補完だけ。「/」でブロックを探す補完などは、そのまま残す。
 * 本体は同じフックに優先度 10 で users の補完を足すので、それより後（20）で外す。
 */
(function () {
	if (typeof wp === 'undefined' || !wp.hooks || typeof wp.hooks.addFilter !== 'function') {
		return;
	}
	wp.hooks.addFilter(
		'editor.Autocomplete.completers',
		'liteword/no-user-mentions',
		function (completers) {
			if (!Array.isArray(completers)) {
				return completers;
			}
			return completers.filter(function (completer) {
				return !completer || completer.name !== 'users';
			});
		},
		20
	);
})();
