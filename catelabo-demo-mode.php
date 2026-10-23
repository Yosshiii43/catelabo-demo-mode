<?php
/**
 * Plugin Name: Catelabo Demo Mode
 * Description: デモサイト専用の3層明示(上部常時バー+フッター注記/CF7送信無効化/noindex,nofollow)と、SNSアイコンのデモ表示(リンク無効)、管理者だけに出る色とフォントペアを試すパネル。デモ環境でのみ有効化すること。仕様正本: product/docs/demosite_design_v1_0.md ⑥
 * Version: 1.2.0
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
 * 層5: 色とフォントペアをその場で試すパネル(管理者のみ・standard-01のみ)
 * ビデオ通話でお客様にデザインを選んでいただくとき、ビルドもカスタマイザーも
 * 使わずに、その場で色(--skin-main/--skin-accent/--skin-base)とフォントペアを
 * 切り替えて見せるための道具。サイトの設定(データベース)には何も書き込まない。
 * 選んだ値はブラウザを閉じるまで sessionStorage に覚え、ページを移っても続く。
 * 訪問者・顧客アカウントには表示しない。
 * ======================================================= */

/** パネルを出すかどうか */
function catelabo_demo_try_enabled() {
	if ( is_admin() || is_customize_preview() ) {
		return false;
	}
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		return false;
	}
	if ( ! function_exists( 'catelabo_base_current_skin' ) || 'standard-01' !== catelabo_base_current_skin() ) {
		return false;
	}
	return true;
}

/** フォントペアごとの Google Fonts のURL(テーマの登録を正本として読む) */
function catelabo_demo_try_pair_fonts() {
	if ( ! function_exists( 'catelabo_base_skins' ) ) {
		return array();
	}
	$skins = catelabo_base_skins();
	return isset( $skins['standard-01']['pair_fonts'] ) ? $skins['standard-01']['pair_fonts'] : array();
}

function catelabo_demo_try_panel() {
	if ( ! catelabo_demo_try_enabled() ) {
		return;
	}
	$pair_fonts = catelabo_demo_try_pair_fonts();
	$labels     = array(
		'classic' => 'classic',
		'modern'  => 'modern',
		'soft'    => 'soft',
	);
	?>
<style id="catelabo-demo-try-css">
.cdt{position:fixed;left:16px;bottom:16px;z-index:100000;font:13px/1.6 -apple-system,BlinkMacSystemFont,"Hiragino Kaku Gothic ProN","Noto Sans JP",sans-serif;color:#222;letter-spacing:0}
.cdt *{box-sizing:border-box;font:inherit;letter-spacing:0}
.cdt__toggle{border:0;border-radius:999px;padding:8px 16px;background:#2C4770;color:#fff;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.2)}
.cdt__toggle:focus-visible,.cdt button:focus-visible,.cdt input:focus-visible{outline:2px solid #2C4770;outline-offset:2px}
.cdt__panel{width:288px;margin-bottom:10px;padding:16px;border-radius:10px;background:#fff;box-shadow:0 10px 32px rgba(0,0,0,.22);display:grid;gap:12px}
.cdt__panel[hidden]{display:none}
.cdt__head{display:flex;justify-content:space-between;align-items:center;font-weight:700}
.cdt__close{border:0;background:none;font-size:18px;line-height:1;cursor:pointer;color:#666;padding:4px}
.cdt__row{display:grid;grid-template-columns:64px 40px 1fr;gap:8px;align-items:center}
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
</style>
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
	const KEY = 'catelaboDemoTry';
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
add_action( 'wp_footer', 'catelabo_demo_try_panel', 30 );
