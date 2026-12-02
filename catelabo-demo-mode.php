<?php
/**
 * Plugin Name: Catelabo Demo Mode
 * Description: デモサイト専用の3層明示(上部常時バー+フッター注記/CF7送信無効化/noindex,nofollow)と、SNSアイコンのデモ表示(リンク無効)、管理者だけに出る色とフォントペアを試すパネル(レター・グロウ)。デモ環境でのみ有効化すること。仕様正本: product/docs/demosite_design_v1_0.md ⑥
 * Version: 1.3.0
 * Author: Mew Works (Catelabo)
 * Author URI: https://catelabo.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * catelabo-baseテーマ本体には一切手を入れない前提の単一ファイルプラグイン。
 * 有効化するだけで動作し、削除・無効化すれば痕跡なく元に戻る。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =========================================================
 * 設定(文言・リンク先)— 仕様正本 demosite_design_v1_0.md ⑥ の確定文言
 * ======================================================= */
const CATELABO_DEMO_NOTICE_TEXT = 'このサイトはキャテラボの制作デモです(架空のキャッテリーです)';
const CATELABO_DEMO_LINK_URL    = 'https://catelabo.com/service/?utm_source=demo&utm_medium=bar'; // catelabo.com公開済み(2026-10-06)。デモ上部バーからサービスページへ(product/docs/catelabo.com_CTA導線設計_v1.1.md §5)
const CATELABO_DEMO_LINK_LABEL  = '料金・サービスを見る →';
const CATELABO_DEMO_FORM_TEXT   = 'デモサイトのため送信されません';
const CATELABO_DEMO_SNS_TEXT    = 'デモサイトのため、SNSへのリンクは無効です';
const CATELABO_DEMO_SNS_HREF    = '#catelabo-demo-sns';

/** デモで並べるSNS(キャッテリーがよく使う組み合わせ)。キーは catelabo-base の catelabo_sns_services() に合わせる */
function catelabo_demo_sns_shown() {
	return apply_filters( 'catelabo_demo_sns_shown', array( 'instagram', 'youtube', 'tiktok', 'line' ) );
}

/** リンク先・ラベルは他案件デモで流用する際、テーマ側の functions.php から上書き可能 */
function catelabo_demo_link_url() {
	return apply_filters( 'catelabo_demo_link_url', CATELABO_DEMO_LINK_URL );
}
function catelabo_demo_link_label() {
	return apply_filters( 'catelabo_demo_link_label', CATELABO_DEMO_LINK_LABEL );
}

/* =========================================================
 * 層1: 上部32px常時バー + フッター同文
 * ネイビー #2C4770 + 白文字。警告色は使わない静かなデザイン。
 * ======================================================= */

/** バー/フッター共通のスタイル(フロントのみ) */
function catelabo_demo_styles() {
	?>
	<style id="catelabo-demo-mode-css">
		.catelabo-demo-bar{
			box-sizing:border-box;
			min-height:32px;
			display:flex;
			align-items:center;
			justify-content:center;
			flex-wrap:wrap;
			gap:.25em 1em;
			padding:6px 16px;
			background:#2C4770;
			color:#fff;
			font-size:12px;
			line-height:1.5;
			text-align:center;
			letter-spacing:.02em;
		}
		.catelabo-demo-bar a{
			color:#fff;
			text-decoration:underline;
			text-underline-offset:2px;
		}
		.catelabo-demo-bar a:hover{
			opacity:.8;
		}
		/* 文言の区切り。1行に入らないときは「(」の前で折り返す */
		.catelabo-demo-bar__part{
			display:inline-block;
		}
	</style>
	<?php
}
add_action( 'wp_head', 'catelabo_demo_styles' );

/**
 * 告知文のHTML。「(」の前で区切り、各部分を折り返さない塊にする。
 * 横に入りきらないとき、「(架空のキャッテリーです)」の途中で改行されるのを防ぐ。
 */
function catelabo_demo_notice_html() {
	$parts = preg_split( '/(?=\()/u', CATELABO_DEMO_NOTICE_TEXT, -1, PREG_SPLIT_NO_EMPTY );
	$html  = '';
	foreach ( $parts as $part ) {
		$html .= '<span class="catelabo-demo-bar__part">' . esc_html( $part ) . '</span>';
	}
	return $html;
}

/** バー本体のマークアップ */
function catelabo_demo_bar_markup() {
	$url = catelabo_demo_link_url();
	if ( empty( $url ) ) {
		printf(
			'<div class="catelabo-demo-bar" role="note"><span>%s</span></div>',
			catelabo_demo_notice_html() // 中で esc_html 済み
		);
		return;
	}
	printf(
		'<div class="catelabo-demo-bar" role="note"><span>%s</span><a href="%s">%s</a></div>',
		catelabo_demo_notice_html(), // 中で esc_html 済み
		esc_url( $url ),
		esc_html( catelabo_demo_link_label() )
	);
}

/** wp_body_open が呼ばれたかのフラグ(古いテーマ向けフォールバック用) */
function catelabo_demo_top_bar() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	catelabo_demo_bar_markup();
}
add_action( 'wp_body_open', 'catelabo_demo_top_bar' );

/** フッター注記 + wp_body_open未対応テーマ向けフォールバック */
function catelabo_demo_footer_notice() {
	// フッターにも同文(リンク付き)
	catelabo_demo_bar_markup();

	// テーマが wp_body_open を呼んでいない場合のみ、バーをbody先頭へ移動する保険
	if ( ! did_action( 'wp_body_open' ) ) {
		catelabo_demo_bar_markup();
		?>
		<script id="catelabo-demo-mode-fallback">
			(function () {
				var bars = document.querySelectorAll('.catelabo-demo-bar');
				if (bars.length > 1) {
					document.body.prepend(bars[bars.length - 1]);
				}
			})();
		</script>
		<?php
	}
}
add_action( 'wp_footer', 'catelabo_demo_footer_notice', 5 );

/* =========================================================
 * 層2: フォーム送信無効化(Contact Form 7)
 * UIは通常どおり。送信押下でメッセージ表示のみ、メール発信なし。
 * ======================================================= */

// メール送信を全フォームでスキップ(CF7が「送信成功」として扱う)
add_filter( 'wpcf7_skip_mail', '__return_true' );

// 成功メッセージをデモ用文言に差し替え
function catelabo_demo_cf7_message( $message, $status ) {
	if ( 'mail_sent_ok' === $status ) {
		return CATELABO_DEMO_FORM_TEXT;
	}
	return $message;
}
add_filter( 'wpcf7_display_message', 'catelabo_demo_cf7_message', 10, 2 );

// Flamingo等が入っていても受信メッセージを保存しない(保険)
add_filter( 'wpcf7_flamingo_submit_if', '__return_empty_array' );

/* =========================================================
 * 層3: noindex, nofollow
 * 検索流入を遮断。到達経路はDM・Instagram・料金ページのリンクのみ。
 * ======================================================= */

// metaタグ(WP5.7+ の wp_robots API)
function catelabo_demo_robots( $robots ) {
	$robots['noindex']  = true;
	$robots['nofollow'] = true;
	unset( $robots['max-image-preview'] ); // noindex時は不要
	return $robots;
}
add_filter( 'wp_robots', 'catelabo_demo_robots' );

// HTTPヘッダーでも遮断(フィード・添付など非HTML応答もカバー)
function catelabo_demo_robots_header() {
	if ( ! is_admin() && ! headers_sent() ) {
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
}
add_action( 'send_headers', 'catelabo_demo_robots_header' );

// XMLサイトマップも出さない
add_filter( 'wp_sitemaps_enabled', '__return_false' );


/* =========================================================
 * フォーム冒頭にデモ注記を常時表示と、送信完了メッセージの配色
 * ======================================================= */

/**
 * フォーム冒頭にデモ注記を常時表示（No.123）
 * 全項目を入力し終えてから「送信されません」と知らせるのを避け、
 * 入力前に伝える。バリデーション自体は動作証明として残す。
 */
add_filter( 'wpcf7_form_elements', function ( $elements ) {
	$notice = '<p class="catelabo-demo-formnotice">'
		. 'このフォームはデモサイトのため、送信は行われません。'
		. '入力とエラー表示の動作はそのままお試しいただけます。'
		. '</p>';
	return $notice . $elements;
} );

/**
 * デモ注記の配色と、送信完了メッセージの緑ボーダー是正（No.123）
 * CF7は送信スキップ時も内部ステータスが sent のため緑になる。
 * デモ明示バーと同じネイビーに揃え、システム由来の告知であることを示す。
 */
add_action( 'wp_head', function () {
	?>
<style>
.catelabo-demo-formnotice{margin:0 0 1.5rem;padding:.75rem 1rem;border-left:3px solid #2C4770;background:#F2F4F8;color:#2C4770;font-size:.875rem;line-height:1.7}
.wpcf7 form.sent .wpcf7-response-output{border-color:#2C4770;background:#F2F4F8;color:#2C4770}
</style>
	<?php
}, 20 );


/* =========================================================
 * 層4: SNSアイコンのデモ表示(リンク無効)
 * 架空のキャッテリーとして、キャッテリーがよく使うSNSを並べて見せる。
 * カスタマイザーの入力に関係なく、ここで決めたSNSだけを表示し、
 * どのアイコンも実在のアカウントへは移動させない(押すと案内文を表示)。
 * テーマには手を入れず theme_mod_ フィルターで差し替えるので、無効化すれば元に戻る。
 * ======================================================= */

function catelabo_demo_sns_filters() {
	if ( is_admin() || ! function_exists( 'catelabo_sns_services' ) ) {
		return;
	}
	$shown = catelabo_demo_sns_shown();
	foreach ( array_keys( catelabo_sns_services() ) as $key ) {
		$value = in_array( $key, $shown, true ) ? CATELABO_DEMO_SNS_HREF : '';
		add_filter(
			'theme_mod_catelabo_sns_' . $key,
			static function () use ( $value ) {
				return $value;
			}
		);
	}
}
add_action( 'wp', 'catelabo_demo_sns_filters' );

/** アイコンを押したら移動をやめ、案内文を短く表示する */
function catelabo_demo_sns_script() {
	?>
<style id="catelabo-demo-sns-css">
.catelabo-demo-sns-toast{position:fixed;left:50%;bottom:24px;z-index:99999;transform:translateX(-50%);max-width:calc(100% - 32px);box-sizing:border-box;padding:10px 16px;border-radius:6px;background:#2C4770;color:#fff;font-size:13px;line-height:1.6;text-align:center;opacity:0;pointer-events:none;transition:opacity .2s}
.catelabo-demo-sns-toast.is-shown{opacity:1}
@media (prefers-reduced-motion: reduce){.catelabo-demo-sns-toast{transition:none}}
</style>
<script id="catelabo-demo-sns-js">
(function () {
	var HREF = <?php echo wp_json_encode( CATELABO_DEMO_SNS_HREF ); ?>;
	var TEXT = <?php echo wp_json_encode( CATELABO_DEMO_SNS_TEXT ); ?>;
	var links = document.querySelectorAll('a[href="' + HREF + '"]');
	if (!links.length) { return; }
	var toast = document.createElement('div');
	toast.className = 'catelabo-demo-sns-toast';
	toast.setAttribute('role', 'status');
	toast.setAttribute('aria-live', 'polite');
	document.body.appendChild(toast);
	var timer;
	Array.prototype.forEach.call(links, function (a) {
		a.removeAttribute('target');
		a.addEventListener('click', function (e) {
			e.preventDefault();
			toast.textContent = TEXT;
			toast.classList.add('is-shown');
			clearTimeout(timer);
			timer = setTimeout(function () { toast.classList.remove('is-shown'); }, 3000);
		});
	});
})();
</script>
	<?php
}
add_action( 'wp_footer', 'catelabo_demo_sns_script', 20 );


/* =========================================================
 * 層5: 色とフォントペアをその場で試すパネル(管理者のみ・standard-01/standard-02)
 * ビデオ通話でお客様にデザインを選んでいただくとき、ビルドもカスタマイザーも
 * 使わずに、その場で色とフォントペアを切り替えて見せるための道具。
 * サイトの設定(データベース)には何も書き込まない。
 * 選んだ値はブラウザを閉じるまで sessionStorage に覚え、ページを移っても続く
 * (スキンごとに別に覚える)。訪問者・顧客アカウントには表示しない。
 *  ・standard-01(レター):色3つ(--skin-main/--skin-accent/--skin-base)とフォントペア
 *  ・standard-02(グロウ):お客様の1色と、にじみの2色。フォントは1組だけなので切り替えない
 * ======================================================= */

/** パネルを出すスキン */
const CATELABO_DEMO_TRY_SKINS = array( 'standard-01', 'standard-02' );

/** 今のスキン(パネルを出さないときは空文字) */
function catelabo_demo_try_skin() {
	if ( is_admin() || is_customize_preview() ) {
		return '';
	}
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	if ( ! function_exists( 'catelabo_base_current_skin' ) ) {
		return '';
	}
	$skin = catelabo_base_current_skin();
	return in_array( $skin, CATELABO_DEMO_TRY_SKINS, true ) ? $skin : '';
}

/** パネルを出すかどうか */
function catelabo_demo_try_enabled() {
	return '' !== catelabo_demo_try_skin();
}

/** フォントペアごとの Google Fonts のURL(テーマの登録を正本として読む) */
function catelabo_demo_try_pair_fonts() {
	if ( ! function_exists( 'catelabo_base_skins' ) ) {
		return array();
	}
	$skins = catelabo_base_skins();
	return isset( $skins['standard-01']['pair_fonts'] ) ? $skins['standard-01']['pair_fonts'] : array();
}

/** パネルの見た目(両スキン共通) */
function catelabo_demo_try_css() {
	?>
<style id="catelabo-demo-try-css">
.cdt{position:fixed;left:16px;bottom:16px;z-index:100000;font:13px/1.6 -apple-system,BlinkMacSystemFont,"Hiragino Kaku Gothic ProN","Noto Sans JP",sans-serif;color:#222;letter-spacing:0}
.cdt *{box-sizing:border-box;font:inherit;letter-spacing:0}
.cdt__toggle{border:0;border-radius:999px;padding:8px 16px;background:#2C4770;color:#fff;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.2)}
.cdt__toggle:focus-visible,.cdt button:focus-visible,.cdt input:focus-visible{outline:2px solid #2C4770;outline-offset:2px}
.cdt__panel{width:300px;margin-bottom:10px;padding:16px;border-radius:10px;background:#fff;box-shadow:0 10px 32px rgba(0,0,0,.22);display:grid;gap:12px}
.cdt__panel[hidden]{display:none}
.cdt__head{display:flex;justify-content:space-between;align-items:center;font-weight:700}
.cdt__close{border:0;background:none;font-size:18px;line-height:1;cursor:pointer;color:#666;padding:4px}
.cdt__row{display:grid;grid-template-columns:76px 40px 1fr;gap:8px;align-items:center}
.cdt__row input[type=color]{width:40px;height:32px;padding:0;border:1px solid #ccc;border-radius:4px;background:#fff;cursor:pointer}
.cdt__row input[type=text]{width:100%;height:32px;padding:0 8px;border:1px solid #ccc;border-radius:4px;font-family:ui-monospace,Menlo,monospace}
.cdt__row input[type=text][aria-invalid=true]{border-color:#B62430}
.cdt details{border-top:1px solid #eee;padding-top:8px}
.cdt summary{cursor:pointer;color:#555}
.cdt details .cdt__row{margin-top:8px}
.cdt__result{display:grid;gap:6px;border-top:1px solid #eee;padding-top:10px;color:#555}
.cdt__chip{display:grid;grid-template-columns:52px 1fr auto;align-items:center;gap:8px}
.cdt__chip i{display:inline-block;width:52px;height:26px;border-radius:4px;border:1px solid rgba(0,0,0,.08);font-style:normal;font-size:12px;font-weight:700;text-align:center;line-height:24px}
.cdt__chip--fill i{background:var(--skin-main);color:var(--std-cta-ink)}
.cdt__chip--text i{background:var(--skin-base);color:var(--color-primary)}
.cdt__ratio{font-family:ui-monospace,Menlo,monospace;font-size:12px;color:#333;white-space:nowrap}
.cdt__ratio.is-low{color:#B62430;font-weight:700}
.cdt__pairs{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
.cdt__pairs button,.cdt__reset{border:1px solid #ccc;border-radius:6px;background:#fff;padding:6px 0;cursor:pointer}
.cdt__pairs button[aria-pressed=true]{background:#2C4770;border-color:#2C4770;color:#fff}
.cdt__reset{width:100%;color:#555}
.cdt__check{display:flex;gap:6px;align-items:center;color:#555;cursor:pointer}
.cdt__check input{margin:0}
.cdt__note{margin:-4px 0 0;color:#555;font-size:12px}
.cdt__note code{font-family:ui-monospace,Menlo,monospace}
.cdt__match{width:100%;margin-top:8px;border:1px solid #ccc;border-radius:6px;background:#fff;padding:6px 0;cursor:pointer;color:#333}
.cdt__chip--ink i{background:var(--skin-base);color:var(--glw-ink)}
.cdt__chip--deep i{background:var(--skin-base);color:var(--glw-deep)}
.cdt__chip--mid i{background:var(--skin-base);color:var(--glw-mid)}
.cdt__warn{margin:0;padding:8px 10px;border-left:3px solid #B62430;background:#FBEFF0;color:#7A1820;font-size:12px}
.cdt__warn[hidden]{display:none}
.cdt__copy{width:100%;border:1px solid #2C4770;border-radius:6px;background:#fff;padding:6px 0;cursor:pointer;color:#2C4770}
.cdt__copied{min-height:1em;margin:-6px 0 0;color:#2C4770;font-size:12px;text-align:center}
</style>
	<?php
}

function catelabo_demo_try_panel() {
	$skin = catelabo_demo_try_skin();
	if ( '' === $skin ) {
		return;
	}
	catelabo_demo_try_css();
	if ( 'standard-02' === $skin ) {
		catelabo_demo_try_panel_glow();
		return;
	}
	catelabo_demo_try_panel_standard01();
}

/** standard-01(レター):色3つとフォントペア */
function catelabo_demo_try_panel_standard01() {
	$pair_fonts = catelabo_demo_try_pair_fonts();
	$labels     = array(
		'classic' => 'classic',
		'modern'  => 'modern',
		'soft'    => 'soft',
	);
	?>
<div class="cdt" id="catelabo-demo-try">
	<div class="cdt__panel" id="cdt-panel" hidden>
		<div class="cdt__head"><span>色とフォントを試す</span><button type="button" class="cdt__close" id="cdt-close" aria-label="閉じる">×</button></div>
		<div class="cdt__row"><label for="cdt-main-text">メイン</label><input type="color" id="cdt-main" aria-label="メインの色"><input type="text" id="cdt-main-text" inputmode="text" maxlength="7"></div>
		<details>
			<summary>アクセント・ベースの色</summary>
			<div class="cdt__row"><label for="cdt-accent-text">アクセント</label><input type="color" id="cdt-accent" aria-label="アクセントの色"><input type="text" id="cdt-accent-text" maxlength="7"></div>
			<div class="cdt__row"><label for="cdt-base-text">ベース</label><input type="color" id="cdt-base" aria-label="ベースの色"><input type="text" id="cdt-base-text" maxlength="7"></div>
		</details>
		<div class="cdt__result">
			<span class="cdt__chip cdt__chip--fill"><i id="cdt-fill">文字</i>ボタン・バッジ・お問い合わせの帯<span class="cdt__ratio" id="cdt-fill-ratio"></span></span>
			<span class="cdt__chip cdt__chip--text"><i id="cdt-text">文字</i>小さな文字・リンク<span class="cdt__ratio" id="cdt-text-ratio"></span></span>
		</div>
		<div>
			<div style="margin-bottom:6px;color:#555">フォントペア</div>
			<div class="cdt__pairs" role="group" aria-label="フォントペア">
				<?php foreach ( $labels as $key => $label ) : ?>
				<button type="button" data-pair="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
		<button type="button" class="cdt__reset" id="cdt-reset">デモの色とフォントに戻す</button>
	</div>
	<button type="button" class="cdt__toggle" id="cdt-toggle" aria-expanded="false" aria-controls="cdt-panel">色を試す</button>
</div>
<script id="catelabo-demo-try-js">
(function () {
	const PAIR_FONTS = <?php echo wp_json_encode( $pair_fonts ); ?>;
	const PAIRS = ['classic', 'modern', 'soft'];
	const KEY = 'catelaboDemoTry:standard-01';
	const body = document.body;
	const $ = (id) => document.getElementById(id);
	const toHex = (v) => {
		v = (v || '').trim();
		if (/^#[0-9a-f]{6}$/i.test(v)) { return v.toUpperCase(); }
		if (/^#[0-9a-f]{3}$/i.test(v)) { return ('#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3]).toUpperCase(); }
		return '';
	};
	const css = getComputedStyle(body);
	const DEFAULTS = {
		main: toHex(css.getPropertyValue('--skin-main')),
		accent: toHex(css.getPropertyValue('--skin-accent')),
		base: toHex(css.getPropertyValue('--skin-base')),
		pair: PAIRS.find((p) => body.classList.contains('pair-' + p)) || 'classic'
	};
	const load = () => { try { return JSON.parse(sessionStorage.getItem(KEY)) || {}; } catch (e) { return {}; } };
	const save = (s) => { try { sessionStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {} };
	let state = Object.assign({}, DEFAULTS, load());

	const ensureFont = (pair) => {
		const url = PAIR_FONTS[pair];
		if (!url || document.querySelector('link[data-cdt-pair="' + pair + '"]')) { return; }
		const link = document.createElement('link');
		link.rel = 'stylesheet';
		link.href = url;
		link.dataset.cdtPair = pair;
		document.head.appendChild(link);
	};
	const apply = () => {
		['main', 'accent', 'base'].forEach((k) => {
			if (state[k] && state[k] !== DEFAULTS[k]) { body.style.setProperty('--skin-' + k, state[k]); }
			else { body.style.removeProperty('--skin-' + k); }
			$('cdt-' + k).value = state[k] || DEFAULTS[k];
			$('cdt-' + k + '-text').value = state[k] || DEFAULTS[k];
			$('cdt-' + k + '-text').removeAttribute('aria-invalid');
		});
		if (state.pair !== DEFAULTS.pair) { ensureFont(state.pair); }
		PAIRS.forEach((p) => body.classList.toggle('pair-' + p, p === state.pair));
		document.querySelectorAll('.cdt__pairs button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.pair === state.pair)));
		save(state);
		showRatios();
	};

	/* 見本の文字と背景のコントラスト比（WCAG）。4.5未満なら赤字 */
	const cv = document.createElement('canvas');
	cv.width = cv.height = 1;
	const cx = cv.getContext('2d', { willReadFrequently: true });
	const rgb = (c) => { cx.clearRect(0, 0, 1, 1); cx.fillStyle = '#000'; cx.fillStyle = c; cx.fillRect(0, 0, 1, 1); return Array.from(cx.getImageData(0, 0, 1, 1).data).slice(0, 3); };
	const lum = (c) => { const [r, g, b] = rgb(c).map((v) => { v /= 255; return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
	const ratio = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
	const showRatio = (chipId, outId) => {
		const s = getComputedStyle($(chipId));
		const r = ratio(s.color, s.backgroundColor);
		const out = $(outId);
		out.textContent = r.toFixed(2) + ':1';
		out.classList.toggle('is-low', r < 4.5);
	};
	const showRatios = () => { showRatio('cdt-fill', 'cdt-fill-ratio'); showRatio('cdt-text', 'cdt-text-ratio'); };

	['main', 'accent', 'base'].forEach((k) => {
		$('cdt-' + k).addEventListener('input', (e) => { state[k] = toHex(e.target.value); apply(); });
		$('cdt-' + k + '-text').addEventListener('change', (e) => {
			const hex = toHex(e.target.value);
			if (!hex) { e.target.setAttribute('aria-invalid', 'true'); return; }
			state[k] = hex; apply();
		});
	});
	document.querySelectorAll('.cdt__pairs button').forEach((b) => b.addEventListener('click', () => { state.pair = b.dataset.pair; apply(); }));
	$('cdt-reset').addEventListener('click', () => { state = Object.assign({}, DEFAULTS); apply(); });
	const panel = $('cdt-panel'), toggle = $('cdt-toggle');
	const setOpen = (open) => { panel.hidden = !open; toggle.setAttribute('aria-expanded', String(open)); };
	toggle.addEventListener('click', () => setOpen(panel.hidden));
	$('cdt-close').addEventListener('click', () => { setOpen(false); toggle.focus(); });
	document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) { setOpen(false); toggle.focus(); } });
	apply();
})();
</script>
	<?php
}
/**
 * グロウ(standard-02)の、お客様の色から作る色の表。
 * テーマ assets/scss/skins/skin-standard-02.scss の glw-shade() の呼び出しと同じ数字にする。
 * テーマはビルドのときに Sass で計算して色の値で書き出すため、パネルでお客様の色を当てるときは、
 * 同じ計算を CSS の相対色(oklch(from …))でブラウザにさせる。
 * テーマの数字を変えてこの表を直し忘れると、パネルを開いたときに「ずれています」と出る。
 *  src   … もとにする色(main=お客様の色/sub-b=にじみの3色目)
 *  l     … 明るさ(固定)
 *  mul・max … 鮮やかさ=もとの鮮やかさ×mul(上限max)
 *  shift … 色合いを回す角度
 *  fix   … 鮮やかさを固定するときの値(null なら mul・max を使う)
 */
function catelabo_demo_try_glow_shades() {
	$rows = array(
		// name,          src,     l,     mul,  max,   shift, fix
		array( 'skin-base',      'main',  0.981, 0.12, 0.008, 0,  null ),
		array( 'glw-deep',       'main',  0.436, 1.75, 0.12,  0,  null ),
		array( 'glw-mid',        'main',  0.504, 2.25, 0.14,  0,  null ),
		array( 'glw-dot',        'main',  0.56,  2.5,  0.15,  0,  null ),
		array( 'glw-soft',       'main',  0.729, 1.7,  0.105, 0,  null ),
		array( 'glw-script',     'main',  0.78,  1.35, 0.085, 0,  null ),
		array( 'glw-pale',       'main',  0.931, 0.46, 0.03,  0,  null ),
		array( 'glw-scrim',      'main',  0.355, 1.13, 0.07,  0,  null ),
		array( 'glw-ink',        'main',  0.369, 0.48, 0.03,  0,  null ),
		array( 'glw-ink-sub',    'main',  0.432, 0.6,  0.036, 0,  null ),
		array( 'glw-gray-dot',   'main',  0.644, 0.54, 0.033, 0,  null ),
		array( 'glw-gray-bg',    'main',  0.948, 0.12, 0.007, 0,  null ),
		array( 'glw-talk',       'main',  0.48,  0,    0,     50, 0.083 ),
		array( 'glw-talk-dot',   'main',  0.619, 0,    0,     54, 0.143 ),
		array( 'glw-talk-bg',    'main',  0.945, 0,    0,     54, 0.026 ),
		array( 'glw-sub-b-soft', 'sub-b', 0.787, 1.8,  0.09,  0,  null ),
	);
	$keys = array( 'name', 'src', 'l', 'mul', 'max', 'shift', 'fix' );
	return array_map(
		static function ( $row ) use ( $keys ) {
			return array_combine( $keys, $row );
		},
		$rows
	);
}

/** standard-02(グロウ):お客様の1色と、にじみの2色 */
function catelabo_demo_try_panel_glow() {
	?>
<div class="cdt" id="catelabo-demo-try">
	<div class="cdt__panel" id="cdt-panel" hidden>
		<div class="cdt__head"><span>色を試す（グロウ）</span><button type="button" class="cdt__close" id="cdt-close" aria-label="閉じる">×</button></div>
		<p class="cdt__warn" id="cdt-warn" hidden></p>
		<div class="cdt__row"><label for="cdt-input-text">お客様の色</label><input type="color" id="cdt-input" aria-label="お客様の色"><input type="text" id="cdt-input-text" maxlength="7"></div>
		<label class="cdt__check"><input type="checkbox" id="cdt-pale" checked>淡くして当てる（にじみ用）</label>
		<p class="cdt__note" id="cdt-note"></p>
		<details>
			<summary>合わせる2色（にじみの1色目・3色目）</summary>
			<div class="cdt__row"><label for="cdt-sub-a-text">1色目</label><input type="color" id="cdt-sub-a" aria-label="にじみの1色目"><input type="text" id="cdt-sub-a-text" maxlength="7"></div>
			<div class="cdt__row"><label for="cdt-sub-b-text">3色目</label><input type="color" id="cdt-sub-b" aria-label="にじみの3色目"><input type="text" id="cdt-sub-b-text" maxlength="7"></div>
			<button type="button" class="cdt__match" id="cdt-match">お客様の色に合わせる（自動に戻す）</button>
		</details>
		<div class="cdt__result">
			<span class="cdt__chip cdt__chip--ink"><i id="cdt-ink">文字</i>本文<span class="cdt__ratio" id="cdt-ink-ratio"></span></span>
			<span class="cdt__chip cdt__chip--deep"><i id="cdt-deep">文字</i>見出し・ボタン・枠<span class="cdt__ratio" id="cdt-deep-ratio"></span></span>
			<span class="cdt__chip cdt__chip--mid"><i id="cdt-mid">文字</i>小さな文字<span class="cdt__ratio" id="cdt-mid-ratio"></span></span>
		</div>
		<button type="button" class="cdt__copy" id="cdt-copy">SCSSに入れる値をコピー</button>
		<p class="cdt__copied" id="cdt-copied" role="status" aria-live="polite"></p>
		<button type="button" class="cdt__reset" id="cdt-reset">デモの色に戻す</button>
	</div>
	<button type="button" class="cdt__toggle" id="cdt-toggle" aria-expanded="false" aria-controls="cdt-panel">色を試す</button>
</div>
<script id="catelabo-demo-try-js">
(function () {
	const SHADES = <?php echo wp_json_encode( catelabo_demo_try_glow_shades() ); ?>;
	const KEY = 'catelaboDemoTry:standard-02';
	/* 淡くする範囲（skin-standard-02.scss の設定ブロックの説明「L 0.82〜0.92」に合わせる） */
	const PALE = { lMin: 0.82, lMax: 0.92, cMax: 0.09 };
	/* 合わせる2色の自動：デモの3色（空色・ラベンダー・ピンク）の関係をそのまま当てる。
	 * 2色を手で変えるまでは、お客様の色を変えるたびに追いかける（subAuto）。手で変えたら固定 */
	const MATCH = { a: { dl: 0.023, cm: 0.78, dh: -46 }, b: { dl: 0.044, cm: 0.8, dh: 51 }, lMax: 0.93 };
	const body = document.body;
	const $ = (id) => document.getElementById(id);
	const toHex = (v) => {
		v = (v || '').trim();
		if (/^#[0-9a-f]{6}$/i.test(v)) { return v.toUpperCase(); }
		if (/^#[0-9a-f]{3}$/i.test(v)) { return ('#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3]).toUpperCase(); }
		return '';
	};

	/* ── OKLCH の計算（淡くする・自動で合わせる用）── */
	const toLin = (v) => (v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4));
	const toGam = (v) => (v <= 0.0031308 ? 12.92 * v : 1.055 * Math.pow(v, 1 / 2.4) - 0.055);
	const hexToOklch = (hex) => {
		const [r, g, b] = [1, 3, 5].map((i) => toLin(parseInt(hex.substr(i, 2), 16) / 255));
		const l = Math.cbrt(0.4122214708 * r + 0.5363325363 * g + 0.0514459929 * b);
		const m = Math.cbrt(0.2119034982 * r + 0.6806995451 * g + 0.1073969566 * b);
		const s = Math.cbrt(0.0883024619 * r + 0.2817188376 * g + 0.6299787005 * b);
		const L = 0.2104542553 * l + 0.7936177850 * m - 0.0040720468 * s;
		const A = 1.9779984951 * l - 2.4285922050 * m + 0.4505937099 * s;
		const B = 0.0259040371 * l + 0.7827717662 * m - 0.8086757660 * s;
		const C = Math.hypot(A, B);
		const H = C < 1e-4 ? 0 : (Math.atan2(B, A) * 180 / Math.PI + 360) % 360;
		return { L, C, H };
	};
	const oklchToLin = (L, C, H) => {
		const a = C * Math.cos(H * Math.PI / 180), b = C * Math.sin(H * Math.PI / 180);
		const l = Math.pow(L + 0.3963377774 * a + 0.2158037573 * b, 3);
		const m = Math.pow(L - 0.1055613458 * a - 0.0638541728 * b, 3);
		const s = Math.pow(L - 0.0894841775 * a - 1.2914855480 * b, 3);
		return [
			4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
			-1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
			-0.0041960863 * l - 0.7034186147 * m + 1.7076147010 * s
		];
	};
	const inGamut = (rgb) => rgb.every((v) => v >= -1e-4 && v <= 1 + 1e-4);
	/* 画面で出せない色は、色合いと明るさを保ったまま鮮やかさを下げて収める */
	const oklchToHex = (L, C, H) => {
		if (!inGamut(oklchToLin(L, C, H))) {
			let lo = 0, hi = C;
			for (let i = 0; i < 24; i++) { const mid = (lo + hi) / 2; if (inGamut(oklchToLin(L, mid, H))) { lo = mid; } else { hi = mid; } }
			C = lo;
		}
		return '#' + oklchToLin(L, C, H).map((v) => Math.round(Math.min(1, Math.max(0, toGam(v))) * 255).toString(16).padStart(2, '0')).join('').toUpperCase();
	};
	const paleOf = (hex) => {
		const o = hexToOklch(hex);
		if (o.L >= PALE.lMin && o.L <= PALE.lMax && o.C <= PALE.cMax) { return hex; }
		return oklchToHex(Math.min(PALE.lMax, Math.max(PALE.lMin, o.L)), Math.min(o.C, PALE.cMax), o.H);
	};
	const matchOf = (hex, k) => {
		const o = hexToOklch(hex), d = MATCH[k];
		return oklchToHex(Math.min(MATCH.lMax, o.L + d.dl), o.C * d.cm, (o.H + d.dh + 360) % 360);
	};

	/* ── お客様の色から作る色（テーマの glw-shade() と同じ計算を CSS の相対色で）── */
	const shadeExpr = (s, src) => {
		const c = (s.fix !== null) ? s.fix : 'min(calc(c * ' + s.mul + '), ' + s.max + ')';
		return 'oklch(from ' + src + ' ' + s.l + ' ' + c + ' calc(h + ' + s.shift + '))';
	};
	const srcVar = (s) => (s.src === 'sub-b' ? 'var(--glw-sub-b)' : 'var(--glw-main)');

	/* 色の文字列 → [r,g,b]（ブラウザに変換させる） */
	const cv = document.createElement('canvas');
	cv.width = cv.height = 1;
	const cx = cv.getContext('2d', { willReadFrequently: true });
	const rgb = (c) => { cx.clearRect(0, 0, 1, 1); cx.fillStyle = '#000'; cx.fillStyle = c; cx.fillRect(0, 0, 1, 1); return Array.from(cx.getImageData(0, 0, 1, 1).data).slice(0, 3); };

	const warn = (text) => { $('cdt-warn').textContent = text; $('cdt-warn').hidden = false; };
	if (!window.CSS || !CSS.supports('color', 'oklch(from red l c h)')) {
		warn('このブラウザは CSS の相対色に対応していないため、色を試せません。新しい Chrome で開いてください。');
	}

	const css = getComputedStyle(body);
	const DEFAULTS = {
		main: toHex(css.getPropertyValue('--glw-main')),
		subA: toHex(css.getPropertyValue('--glw-sub-a')),
		subB: toHex(css.getPropertyValue('--glw-sub-b'))
	};

	/* テーマ（ビルド済みの色）と、このパネルの計算がずれていないかを確かめる */
	(() => {
		const probe = document.createElement('span');
		probe.hidden = true;
		$('cdt-panel').appendChild(probe);
		const off = [];
		SHADES.forEach((s) => {
			const built = css.getPropertyValue('--' + s.name).trim();
			if (!built) { off.push(s.name); return; }
			probe.style.color = shadeExpr(s, s.src === 'sub-b' ? DEFAULTS.subB : DEFAULTS.main);
			const a = rgb(built), b = rgb(getComputedStyle(probe).color);
			if (a.some((v, i) => Math.abs(v - b[i]) > 2)) { off.push(s.name); }
		});
		probe.remove();
		if (off.length) {
			warn('テーマの色の計算と、このパネルの計算がずれています（' + off.join('、') + '）。skin-standard-02.scss の glw-shade() の数字に、プラグインの表を合わせてください。');
		}
	})();

	const load = () => { try { return JSON.parse(sessionStorage.getItem(KEY)) || {}; } catch (e) { return {}; } };
	const save = (s) => { try { sessionStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {} };
	const fresh = () => ({ input: DEFAULTS.main, pale: true, subAuto: true, subA: DEFAULTS.subA, subB: DEFAULTS.subB });
	let state = Object.assign(fresh(), load());
	const mainOf = () => (state.pale ? paleOf(state.input) : state.input);
	/* 当てる2色。自動のときは、デモの色ならデモの2色そのまま、それ以外はお客様の色から作る */
	const subsOf = (main) => {
		if (!state.subAuto) { return { a: state.subA, b: state.subB }; }
		if (main === DEFAULTS.main) { return { a: DEFAULTS.subA, b: DEFAULTS.subB }; }
		return { a: matchOf(main, 'a'), b: matchOf(main, 'b') };
	};

	const PROPS = ['glw-main', 'glw-sub-a', 'glw-sub-b'].concat(SHADES.map((s) => s.name));
	const apply = () => {
		const main = mainOf();
		const sub = subsOf(main);
		state.subA = sub.a;
		state.subB = sub.b;
		const isDemo = main === DEFAULTS.main && state.subA === DEFAULTS.subA && state.subB === DEFAULTS.subB;
		if (isDemo) {
			PROPS.forEach((p) => body.style.removeProperty('--' + p));
		} else {
			body.style.setProperty('--glw-main', main);
			body.style.setProperty('--glw-sub-a', state.subA);
			body.style.setProperty('--glw-sub-b', state.subB);
			SHADES.forEach((s) => body.style.setProperty('--' + s.name, shadeExpr(s, srcVar(s))));
		}
		[['input', state.input], ['sub-a', state.subA], ['sub-b', state.subB]].forEach(([k, v]) => {
			$('cdt-' + k).value = v;
			$('cdt-' + k + '-text').value = v;
			$('cdt-' + k + '-text').removeAttribute('aria-invalid');
		});
		$('cdt-pale').checked = state.pale;
		$('cdt-note').innerHTML = '当てている色 <code>' + main + '</code>' + (main !== state.input ? '（淡くしました）' : '')
			+ '<br>合わせる2色：' + (state.subAuto ? 'お客様の色に合わせて自動' : '手で決めた色');
		save(state);
		showRatios();
	};

	/* 見本の文字と地のコントラスト比（WCAG）。4.5未満なら赤字 */
	const lum = (c) => { const [r, g, b] = rgb(c).map((v) => toLin(v / 255)); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
	const ratio = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
	const showRatios = () => {
		['ink', 'deep', 'mid'].forEach((k) => {
			const s = getComputedStyle($('cdt-' + k));
			const r = ratio(s.color, s.backgroundColor);
			const out = $('cdt-' + k + '-ratio');
			out.textContent = r.toFixed(2) + ':1';
			out.classList.toggle('is-low', r < 4.5);
		});
	};

	const KEYS = { 'input': 'input', 'sub-a': 'subA', 'sub-b': 'subB' };
	Object.keys(KEYS).forEach((k) => {
		/* 2色を手で変えたら、自動をやめてその色に固定する */
		const set = (hex) => { state[KEYS[k]] = hex; if (k !== 'input') { state.subAuto = false; } apply(); };
		$('cdt-' + k).addEventListener('input', (e) => set(toHex(e.target.value)));
		$('cdt-' + k + '-text').addEventListener('change', (e) => {
			const hex = toHex(e.target.value);
			if (!hex) { e.target.setAttribute('aria-invalid', 'true'); return; }
			set(hex);
		});
	});
	$('cdt-pale').addEventListener('change', (e) => { state.pale = e.target.checked; apply(); });
	$('cdt-match').addEventListener('click', () => { state.subAuto = true; apply(); });
	$('cdt-reset').addEventListener('click', () => { state = fresh(); apply(); });

	/* SCSSの【設定ブロック】にそのまま貼れる3行 */
	$('cdt-copy').addEventListener('click', () => {
		const main = mainOf();
		const text = '$glw-main:  ' + main + ';' + (main !== state.input ? ' /* お客様の色 ' + state.input + ' を淡くした色 */' : '') + '\n'
			+ '$glw-sub-a: ' + state.subA + ';\n'
			+ '$glw-sub-b: ' + state.subB + ';\n';
		const done = (ok) => {
			$('cdt-copied').textContent = ok ? 'コピーしました' : 'コピーできませんでした';
			setTimeout(() => { $('cdt-copied').textContent = ''; }, 2500);
		};
		const fallback = () => {
			const ta = document.createElement('textarea');
			ta.value = text;
			ta.setAttribute('readonly', '');
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild(ta);
			ta.select();
			let ok = false;
			try { ok = document.execCommand('copy'); } catch (e) {}
			ta.remove();
			done(ok);
		};
		/* Local は http のことが多く、そのときは navigator.clipboard が使えない */
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(() => done(true), fallback);
		} else {
			fallback();
		}
	});

	const panel = $('cdt-panel'), toggle = $('cdt-toggle');
	const setOpen = (open) => { panel.hidden = !open; toggle.setAttribute('aria-expanded', String(open)); };
	toggle.addEventListener('click', () => setOpen(panel.hidden));
	$('cdt-close').addEventListener('click', () => { setOpen(false); toggle.focus(); });
	document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) { setOpen(false); toggle.focus(); } });
	apply();
})();
</script>
	<?php
}

add_action( 'wp_footer', 'catelabo_demo_try_panel', 30 );
