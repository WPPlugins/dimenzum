<?php
/**
 * Plugin Name:       Dimenzum AR experiences
 * Plugin URI:        https://dimenzum.com/
 * Description:       Embed Dimenzum AR experiences: a "Try it in AR" button or an inline player. Block, shortcode and WooCommerce product button. Connects to your Dimenzum account in one click.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            Michael Šubák
 * Author URI:        https://michael.subak.sk
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dimenzum
 *
 * Doplnok vkladá skript embed.js z domény prehrávača Dimenzum (vlastnej alebo klientovej).
 * Nič neposiela ani neukladá o návštevníkoch; zážitok beží v iframe na doméne prehrávača.
 * Prepojenie so štúdiom: správca klikne na Prepojiť, štúdio vráti jednorazový kód a doplnok ho zo servera vymení za kľúč.
 * Kľúč smie len čítať zoznam zverejnených projektov a ukladá sa bez automatického načítania (autoload vypnutý).
 */

if (!defined('ABSPATH')) {
	exit;
}

// Len balík zo štúdia: priložené preklady (balík pre wordpress.org ich nemá, preklady tam dodáva translate.wordpress.org)
if (is_readable(__DIR__ . '/bundled-translations.php')) {
	require __DIR__ . '/bundled-translations.php';
}

const DIMENZUM_VERSION = '1.1.0';
const DIMENZUM_OPTION = 'dimenzum_settings';
const DIMENZUM_CONNECTION = 'dimenzum_connection';
const DIMENZUM_PROJECTS_CACHE = 'dimenzum_projects';
const DIMENZUM_DEFAULT_PLAYER = 'https://play.dimenzum.com';

/** Nastavenia s predvolenými hodnotami. */
function dimenzum_settings(): array {
	$s = get_option(DIMENZUM_OPTION, array());
	return wp_parse_args(is_array($s) ? $s : array(), array(
		'origin' => '',
		'label'  => '',
		'color'  => '',
		'woo'    => 1,
	));
}

/** Identifikátor projektu z adresy zážitku (…/p/slug) alebo priamo slug. */
function dimenzum_slug(string $value): string {
	$value = strtolower(trim($value));
	if (preg_match('~/p/([a-z0-9][a-z0-9-]{1,63})/?(?:[?#].*)?$~', $value, $m)) {
		return $m[1];
	}
	return preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $value) ? $value : '';
}

/**
 * Adresa prehrávača. Bez vlastnej domény (tá patrí do balíkov Business a vyšších) sa používa prehrávač Dimenzum.
 * Pri vývoji sa dá prepísať konštantou DIMENZUM_PLAYER_URL.
 */
function dimenzum_default_player(): string {
	$url = defined('DIMENZUM_PLAYER_URL') ? untrailingslashit((string) DIMENZUM_PLAYER_URL) : DIMENZUM_DEFAULT_PLAYER;
	return dimenzum_origin_ok($url) ? $url : DIMENZUM_DEFAULT_PLAYER;
}

function dimenzum_origin(): string {
	$origin = untrailingslashit((string) dimenzum_settings()['origin']);
	return dimenzum_origin_ok($origin) ? $origin : dimenzum_default_player();
}

/** Adresa skriptu embed.js z prehrávača, ktorý sa pre tento web používa. */
function dimenzum_script_url(): string {
	return dimenzum_origin() . '/embed.js';
}

/** Len https (a pri vývoji http://localhost). */
function dimenzum_origin_ok(string $origin): bool {
	return (bool) preg_match('~^(https://[a-z0-9.-]+(:\d+)?|http://(localhost|127\.0\.0\.1)(:\d+)?)$~i', $origin);
}

add_action('init', function () {
	wp_register_script('dimenzum-embed', dimenzum_script_url(), array(), DIMENZUM_VERSION, array('in_footer' => true, 'strategy' => 'async'));
	add_shortcode('dimenzum', 'dimenzum_shortcode');
	register_block_type(__DIR__ . '/block', array('render_callback' => 'dimenzum_render_block'));
	wp_set_script_translations('dimenzum-experience-editor-script', 'dimenzum');
});

/**
 * HTML značka, ktorú embed.js premení na tlačidlo alebo prehrávač. Všetky hodnoty sú escapované.
 *
 * @param array $a project, mode (button|inline), label, height, color, lang
 */
function dimenzum_markup(array $a): string {
	$slug = dimenzum_slug((string) ($a['project'] ?? ''));
	if (!$slug) {
		return current_user_can('edit_posts') ? '<p><em>' . esc_html__('Dimenzum: enter the project identifier or link.', 'dimenzum') . '</em></p>' : '';
	}
	wp_enqueue_script('dimenzum-embed');
	$s      = dimenzum_settings();
	$mode   = ($a['mode'] ?? '') === 'inline' ? 'inline' : 'button';
	$label  = (string) ($a['label'] ?? '') !== '' ? (string) $a['label'] : (string) $s['label'];
	$color  = (string) ($a['color'] ?? '') !== '' ? (string) $a['color'] : (string) $s['color'];
	$height = max(300, min(1200, (int) ($a['height'] ?? 600)));
	$attrs  = array(
		'data-dimenzum' => $slug,
		'data-mode'   => $mode,
		'class'       => 'dimenzum-embed',
	);
	if ($label !== '') {
		$attrs['data-label'] = mb_substr($label, 0, 60);
	}
	if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
		$attrs['data-color'] = $color;
	}
	if ($mode === 'inline') {
		$attrs['data-height'] = (string) $height;
	}
	if (!empty($a['lang']) && in_array($a['lang'], array('sk', 'cs', 'en'), true)) {
		$attrs['data-lang'] = $a['lang'];
	}
	$html = '';
	foreach ($attrs as $k => $v) {
		$html .= ' ' . $k . '="' . esc_attr($v) . '"';
	}
	// Bez JavaScriptu aspoň odkaz na zážitok
	$href = esc_url(dimenzum_origin() . '/p/' . $slug);
	$text = esc_html($label !== '' ? $label : __('Try it in AR', 'dimenzum'));
	return '<div' . $html . '><a href="' . $href . '" target="_blank" rel="noopener">' . $text . '</a></div>';
}

/** [dimenzum project="slug" mode="button|inline" label="Vyskúšať v AR" height="600" color="#0e6973"] */
function dimenzum_shortcode($atts): string {
	$a = shortcode_atts(array('project' => '', 'mode' => 'button', 'label' => '', 'height' => '600', 'color' => '', 'lang' => ''), $atts, 'dimenzum');
	return dimenzum_markup($a);
}

function dimenzum_render_block(array $attributes): string {
	return dimenzum_markup($attributes);
}

// ---------- Prepojenie so štúdiom ----------

/** Adresa štúdia. Pri vývoji sa dá prepísať konštantou DIMENZUM_STUDIO_URL vo wp-config.php. */
function dimenzum_studio_url(): string {
	$url = defined('DIMENZUM_STUDIO_URL') ? (string) DIMENZUM_STUDIO_URL : 'https://studio.dimenzum.com';
	$url = untrailingslashit((string) apply_filters('dimenzum_studio_url', $url));
	return dimenzum_origin_ok($url) ? $url : 'https://studio.dimenzum.com';
}

/** Údaje o pripojení (kľúč, organizácia) alebo prázdne pole. */
function dimenzum_connection(): array {
	$c = get_option(DIMENZUM_CONNECTION, array());
	return is_array($c) && !empty($c['key']) ? $c : array();
}

function dimenzum_settings_url(array $args = array()): string {
	$url = admin_url('options-general.php?page=dimenzum');
	return $args ? add_query_arg($args, $url) : $url;
}

/** Pôvod (schéma, doména, port) administrácie tohto webu; štúdio podľa neho overí návrat. */
function dimenzum_site_origin(): string {
	$p = wp_parse_url(admin_url());
	return $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . (int) $p['port'] : '');
}

function dimenzum_site_can_connect(): bool {
	return dimenzum_origin_ok(dimenzum_site_origin());
}

/** Volanie API štúdia s kľúčom. Vracia dekódované telo alebo reťazec s kódom chyby. */
function dimenzum_api(string $method, string $path, array $key_header = array(), ?array $body = null) {
	$args = array(
		'method'      => $method,
		'timeout'     => 12,
		'redirection' => 0,
		'headers'     => array_merge(array('Accept' => 'application/json'), $key_header),
	);
	if ($body !== null) {
		$args['headers']['Content-Type'] = 'application/json';
		$args['body']                    = wp_json_encode($body);
	}
	// Adresa štúdia je pevná alebo ju nastavil správca, preto stačí wp_remote_request (funguje aj s lokálnym štúdiom)
	$res = wp_remote_request(dimenzum_studio_url() . $path, $args);
	if (is_wp_error($res)) {
		return 'network';
	}
	$status = (int) wp_remote_retrieve_response_code($res);
	if ($status === 401) {
		return 'unauthorized';
	}
	$data = json_decode((string) wp_remote_retrieve_body($res), true);
	if ($status < 200 || $status >= 300 || !is_array($data)) {
		return 'error';
	}
	return $data;
}

/** Zoznam zverejnených projektov zo štúdia (minútová cache). Vracia pole projektov alebo reťazec s kódom chyby. */
function dimenzum_projects(bool $refresh = false) {
	$conn = dimenzum_connection();
	if (!$conn) {
		return 'not_connected';
	}
	if (!$refresh) {
		$cached = get_transient(DIMENZUM_PROJECTS_CACHE);
		if (is_array($cached)) {
			return $cached;
		}
	}
	$data = dimenzum_api('GET', '/api/connect/projects', array('Authorization' => 'Bearer ' . $conn['key']));
	if (!is_array($data) || !isset($data['projects']) || !is_array($data['projects'])) {
		return is_string($data) ? $data : 'error';
	}
	$list = array();
	foreach ($data['projects'] as $p) {
		$slug = is_array($p) && isset($p['slug']) ? dimenzum_slug((string) $p['slug']) : '';
		if ($slug) {
			$list[$slug] = mb_substr(sanitize_text_field((string) ($p['name'] ?? $slug)), 0, 120);
		}
	}
	set_transient(DIMENZUM_PROJECTS_CACHE, $list, MINUTE_IN_SECONDS);
	if (!empty($data['origin']) && is_string($data['origin'])) {
		dimenzum_adopt_origin($data['origin']);
	}
	return $list;
}

/**
 * Adresa prehrávača podľa štúdia: vlastná doména klienta (Business a vyššie), inak prehrávač Dimenzum.
 * Prehrávač Dimenzum sa neukladá, použije sa predvolená adresa; mení sa len keď sa hodnota líši.
 */
function dimenzum_adopt_origin(string $origin): void {
	$origin = untrailingslashit($origin);
	if (!dimenzum_origin_ok($origin)) {
		return;
	}
	if ($origin === dimenzum_default_player() || $origin === DIMENZUM_DEFAULT_PLAYER) {
		$origin = '';
	}
	$s = dimenzum_settings();
	if ($s['origin'] !== $origin) {
		$s['origin'] = $origin;
		update_option(DIMENZUM_OPTION, $s);
	}
}

/**
 * Zoznam projektov pre blok v editore (REST /wp-json/dimenzum/v1/projects). Vidí ho len ten, kto smie upravovať obsah.
 * Bez prepojenia alebo pri chybe vráti prázdny zoznam a editor ukáže pole na vloženie odkazu.
 */
add_action('rest_api_init', function () {
	register_rest_route('dimenzum/v1', '/projects', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can('edit_posts');
		},
		'callback'            => function () {
			$projects = dimenzum_projects();
			$out      = array();
			if (is_array($projects)) {
				foreach ($projects as $slug => $name) {
					$out[] = array('slug' => (string) $slug, 'name' => (string) $name);
				}
			}
			return rest_ensure_response(array('connected' => (bool) dimenzum_connection(), 'projects' => $out));
		},
	));
});

/** Správca klikol na Prepojiť: presmerovanie do štúdia na schválenie. */
add_action('admin_post_dimenzum_connect', function () {
	if (!current_user_can('manage_options')) {
		wp_die(esc_html__('You do not have permission to do this.', 'dimenzum'), 403);
	}
	check_admin_referer('dimenzum_connect');
	if (!dimenzum_site_can_connect()) {
		wp_safe_redirect(dimenzum_settings_url(array('dimenzum_notice' => 'https')));
		exit;
	}
	$state = wp_generate_password(32, false, false);
	set_transient('dimenzum_state_' . get_current_user_id(), $state, 10 * MINUTE_IN_SECONDS);
	$url = dimenzum_studio_url() . '/connect/wordpress?' . http_build_query(array(
		'site'  => dimenzum_site_origin(),
		'ret'   => dimenzum_settings_url(),
		'state' => $state,
	), '', '&', PHP_QUERY_RFC3986);
	// Cieľ je pevne daná adresa štúdia, preto wp_redirect a nie wp_safe_redirect
	wp_redirect($url); // phpcs:ignore WordPress.Security.SafeRedirect
	exit;
});

/** Návrat zo štúdia: overí stav a vymení jednorazový kód za kľúč. */
add_action('admin_init', function () {
	// phpcs:disable WordPress.Security.NonceVerification -- overuje sa stav (state) uložený pre prihláseného správcu
	if (!isset($_GET['page']) || $_GET['page'] !== 'dimenzum' || !(isset($_GET['dimenzum_code']) || isset($_GET['dimenzum_error']))) {
		return;
	}
	if (!current_user_can('manage_options')) {
		return;
	}
	$state_key = 'dimenzum_state_' . get_current_user_id();
	$expected  = get_transient($state_key);
	$given     = isset($_GET['dimenzum_state']) ? sanitize_text_field(wp_unslash($_GET['dimenzum_state'])) : '';
	$code      = isset($_GET['dimenzum_code']) ? sanitize_text_field(wp_unslash($_GET['dimenzum_code'])) : '';
	// phpcs:enable
	delete_transient($state_key);
	if (!is_string($expected) || $expected === '' || !hash_equals($expected, $given)) {
		wp_safe_redirect(dimenzum_settings_url(array('dimenzum_notice' => 'expired')));
		exit;
	}
	if ($code === '') {
		wp_safe_redirect(dimenzum_settings_url(array('dimenzum_notice' => 'denied')));
		exit;
	}
	$res = dimenzum_api('POST', '/api/connect/exchange', array(), array('code' => $code, 'site' => dimenzum_site_origin()));
	if (!is_array($res) || empty($res['key']) || !is_string($res['key'])) {
		wp_safe_redirect(dimenzum_settings_url(array('dimenzum_notice' => 'failed')));
		exit;
	}
	update_option(DIMENZUM_CONNECTION, array(
		'key'  => $res['key'],
		'org'  => mb_substr(sanitize_text_field((string) ($res['org']['name'] ?? '')), 0, 120),
		'slug' => sanitize_title((string) ($res['org']['slug'] ?? '')),
		'at'   => time(),
	), false);
	delete_transient(DIMENZUM_PROJECTS_CACHE);
	if (!empty($res['origin']) && is_string($res['origin'])) {
		dimenzum_adopt_origin($res['origin']);
	}
	wp_safe_redirect(dimenzum_settings_url(array('dimenzum_notice' => 'connected')));
	exit;
});

/** Odpojenie: štúdio dostane žiadosť na odvolanie kľúča, ale web sa odpojí aj vtedy, keď štúdio neodpovie. */
add_action('admin_post_dimenzum_disconnect', function () {
	if (!current_user_can('manage_options')) {
		wp_die(esc_html__('You do not have permission to do this.', 'dimenzum'), 403);
	}
	check_admin_referer('dimenzum_disconnect');
	$conn = dimenzum_connection();
	if ($conn) {
		dimenzum_api('POST', '/api/connect/disconnect', array('Authorization' => 'Bearer ' . $conn['key']), array());
	}
	delete_option(DIMENZUM_CONNECTION);
	delete_transient(DIMENZUM_PROJECTS_CACHE);
	wp_safe_redirect(dimenzum_settings_url(array('dimenzum_notice' => 'disconnected')));
	exit;
});

add_action('admin_post_dimenzum_refresh', function () {
	if (!current_user_can('manage_options')) {
		wp_die(esc_html__('You do not have permission to do this.', 'dimenzum'), 403);
	}
	check_admin_referer('dimenzum_refresh');
	delete_transient(DIMENZUM_PROJECTS_CACHE);
	$r = dimenzum_projects(true);
	wp_safe_redirect(dimenzum_settings_url(array('dimenzum_notice' => is_array($r) ? 'refreshed' : ($r === 'unauthorized' ? 'revoked' : 'list_failed'))));
	exit;
});

// ---------- WooCommerce: tlačidlo pri produkte ----------

// Doplnok sa objednávok nedotýka, takže je zlučiteľný s vysokovýkonným úložiskom objednávok (HPOS)
add_action('before_woocommerce_init', function () {
	if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
	}
});


add_action('woocommerce_product_options_general_product_data', function () {
	$projects = dimenzum_projects();
	if (is_array($projects)) {
		$current = (string) get_post_meta(get_the_ID(), '_dimenzum_project', true);
		$options = array('' => __('No project', 'dimenzum'));
		// Uložený projekt, ktorý v zozname už nie je, ostane vybraný, aby sa pri uložení produktu nestratil
		if ($current !== '' && !isset($projects[$current])) {
			/* translators: %s: project identifier */
			$options[$current] = sprintf(__('%s (not published or unknown)', 'dimenzum'), $current);
		}
		foreach ($projects as $slug => $name) {
			$options[$slug] = $name . ' (' . $slug . ')';
		}
		woocommerce_wp_select(array(
			'id'          => '_dimenzum_project',
			'label'       => __('Dimenzum project', 'dimenzum'),
			'options'     => $options,
			'desc_tip'    => true,
			'description' => __('Choose the project from Dimenzum Studio. A "Try it in AR" button appears on the product page.', 'dimenzum'),
		));
		return;
	}
	$description = __('Project identifier or the experience link from Dimenzum Studio. A "Try it in AR" button appears on the product page.', 'dimenzum');
	if ($projects === 'not_connected' && current_user_can('manage_options')) {
		$description .= ' ' . sprintf(
			/* translators: %s: link to the settings page */
			__('Connect the site in %s to choose from a list.', 'dimenzum'),
			'<a href="' . esc_url(dimenzum_settings_url()) . '">' . esc_html__('Settings › Dimenzum', 'dimenzum') . '</a>'
		);
	}
	woocommerce_wp_text_input(array(
		'id'          => '_dimenzum_project',
		'label'       => __('Dimenzum project', 'dimenzum'),
		'placeholder' => 'okuliare-leto',
		'desc_tip'    => false,
		'description' => wp_kses($description, array('a' => array('href' => array()))),
	));
});

add_action('woocommerce_process_product_meta', function ($post_id) {
	if (!current_user_can('edit_product', $post_id)) {
		return;
	}
	// Nonce produktu vytvára a pri ukladaní overuje WooCommerce, tu ho overíme znova, aby bolo spracovanie formulára chránené aj samostatne
	if (!isset($_POST['woocommerce_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'])), 'woocommerce_save_data')) {
		return;
	}
	$value = isset($_POST['_dimenzum_project']) ? dimenzum_slug(sanitize_text_field(wp_unslash($_POST['_dimenzum_project']))) : '';
	if ($value) {
		update_post_meta($post_id, '_dimenzum_project', $value);
	} else {
		delete_post_meta($post_id, '_dimenzum_project');
	}
});

add_action('woocommerce_single_product_summary', function () {
	if (!dimenzum_settings()['woo']) {
		return;
	}
	$slug = get_post_meta(get_the_ID(), '_dimenzum_project', true);
	if ($slug) {
		echo '<div class="dimenzum-product">' . dimenzum_markup(array('project' => $slug)) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escapované v dimenzum_markup
	}
}, 35);

// ---------- Nastavenia ----------

add_action('admin_init', function () {
	register_setting('dimenzum', DIMENZUM_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => function ($in) {
			$in     = is_array($in) ? $in : array();
			$origin = esc_url_raw(trim((string) ($in['origin'] ?? '')), array('https', 'http'));
			$parts  = $origin ? wp_parse_url($origin) : null;
			$clean  = $parts && !empty($parts['host']) ? $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . (int) $parts['port'] : '') : '';
			return array(
				'origin' => dimenzum_origin_ok($clean) ? $clean : '',
				'label'  => mb_substr(sanitize_text_field((string) ($in['label'] ?? '')), 0, 60),
				'color'  => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($in['color'] ?? '')) ? $in['color'] : '',
				'woo'    => empty($in['woo']) ? 0 : 1,
			);
		},
	));
});

add_action('admin_menu', function () {
	add_options_page('Dimenzum', 'Dimenzum', 'manage_options', 'dimenzum', 'dimenzum_settings_page');
});

function dimenzum_notice_text(string $code): array {
	$map = array(
		'connected'    => array('success', __('The site is connected to Dimenzum.', 'dimenzum')),
		'refreshed'    => array('success', __('The project list was refreshed.', 'dimenzum')),
		'disconnected' => array('success', __('The site was disconnected.', 'dimenzum')),
		'denied'       => array('warning', __('The connection was cancelled.', 'dimenzum')),
		'expired'      => array('warning', __('The connection request has expired. Please start again.', 'dimenzum')),
		'failed'       => array('error', __('Connecting failed. Please try again.', 'dimenzum')),
		'revoked'      => array('error', __('The connection was revoked in Dimenzum Studio. Connect the site again.', 'dimenzum')),
		'list_failed'  => array('error', __('Could not load the project list. Please try again later.', 'dimenzum')),
		'https'        => array('error', __('Connecting requires a site address with HTTPS.', 'dimenzum')),
	);
	return $map[$code] ?? array();
}

function dimenzum_settings_page(): void {
	if (!current_user_can('manage_options')) {
		return;
	}
	$s    = dimenzum_settings();
	$conn = dimenzum_connection();
	// phpcs:ignore WordPress.Security.NonceVerification -- len výber textu zo zoznamu, nič sa nemení
	$notice   = isset($_GET['dimenzum_notice']) ? dimenzum_notice_text(sanitize_key(wp_unslash($_GET['dimenzum_notice']))) : array();
	$projects = $conn ? dimenzum_projects() : null;
	$status   = is_array($projects) ? null : $projects;
	if ($status === 'unauthorized' && !$notice) {
		$notice = dimenzum_notice_text('revoked');
	}
	?>
	<div class="wrap">
		<h1>Dimenzum</h1>
		<?php if ($notice) : ?>
			<div class="notice notice-<?php echo esc_attr($notice[0]); ?> is-dismissible"><p><?php echo esc_html($notice[1]); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e('Embed AR experiences from Dimenzum Studio with the "Dimenzum AR" block, the [dimenzum project="…"] shortcode or the WooCommerce product field.', 'dimenzum'); ?></p>

		<div class="card" style="max-width:720px">
			<h2 style="margin-top:0"><?php esc_html_e('Connect your site to Dimenzum Studio', 'dimenzum'); ?></h2>
			<?php if ($conn && $status !== 'unauthorized') : ?>
				<p>
					<strong><?php echo esc_html(sprintf(
						/* translators: %s: organisation name in Dimenzum Studio */
						__('Connected to %s', 'dimenzum'),
						$conn['org'] !== '' ? $conn['org'] : 'Dimenzum'
					)); ?></strong>
					<?php if (is_array($projects)) : ?>
						<br><?php echo esc_html(sprintf(
							/* translators: %d: number of published projects */
							__('Published projects available: %d', 'dimenzum'),
							count($projects)
						)); ?>
					<?php elseif ($status) : ?>
						<br><span style="color:#b32d2e"><?php esc_html_e('Could not load the project list. Please try again later.', 'dimenzum'); ?></span>
					<?php endif; ?>
				</p>
				<div style="display:flex;gap:8px;flex-wrap:wrap">
					<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
						<input type="hidden" name="action" value="dimenzum_refresh">
						<?php wp_nonce_field('dimenzum_refresh'); ?>
						<?php submit_button(__('Refresh list', 'dimenzum'), 'secondary', 'submit', false); ?>
					</form>
					<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Disconnect this site from Dimenzum?', 'dimenzum')); ?>');">
						<input type="hidden" name="action" value="dimenzum_disconnect">
						<?php wp_nonce_field('dimenzum_disconnect'); ?>
						<?php submit_button(__('Disconnect', 'dimenzum'), 'secondary', 'submit', false); ?>
					</form>
				</div>
			<?php else : ?>
				<p><?php esc_html_e('One click connects this site to your Dimenzum account, so you can pick projects from a list on every product.', 'dimenzum'); ?></p>
				<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
					<input type="hidden" name="action" value="dimenzum_connect">
					<?php wp_nonce_field('dimenzum_connect'); ?>
					<?php submit_button(__('Connect with Dimenzum', 'dimenzum'), 'primary', 'submit', false, dimenzum_site_can_connect() ? array() : array('disabled' => 'disabled')); ?>
				</form>
				<?php if (!dimenzum_site_can_connect()) : ?>
					<p class="description"><?php esc_html_e('Connecting requires a site address with HTTPS.', 'dimenzum'); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<form method="post" action="options.php">
			<?php settings_fields('dimenzum'); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="dimenzum-origin"><?php esc_html_e('Player address', 'dimenzum'); ?></label></th>
					<td>
						<input id="dimenzum-origin" class="regular-text" type="url" name="<?php echo esc_attr(DIMENZUM_OPTION); ?>[origin]" value="<?php echo esc_attr($s['origin']); ?>" placeholder="<?php echo esc_attr(dimenzum_default_player()); ?>">
						<p class="description"><?php echo $conn
							? esc_html__('Set automatically: your own domain if your plan includes one, otherwise the Dimenzum player.', 'dimenzum')
							: esc_html__('Leave empty to use the Dimenzum player. Fill in only if you have your own domain for experiences (Business plan and higher).', 'dimenzum'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dimenzum-label"><?php esc_html_e('Default button text', 'dimenzum'); ?></label></th>
					<td><input id="dimenzum-label" class="regular-text" type="text" maxlength="60" name="<?php echo esc_attr(DIMENZUM_OPTION); ?>[label]" value="<?php echo esc_attr($s['label']); ?>" placeholder="<?php esc_attr_e('Try it in AR', 'dimenzum'); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="dimenzum-color"><?php esc_html_e('Button colour', 'dimenzum'); ?></label></th>
					<td><input id="dimenzum-color" type="text" pattern="#[0-9a-fA-F]{6}" name="<?php echo esc_attr(DIMENZUM_OPTION); ?>[color]" value="<?php echo esc_attr($s['color']); ?>" placeholder="#0e6973"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e('WooCommerce', 'dimenzum'); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr(DIMENZUM_OPTION); ?>[woo]" value="1" <?php checked($s['woo']); ?>> <?php esc_html_e('Show the button on product pages that have a Dimenzum project', 'dimenzum'); ?></label></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
	array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=dimenzum')) . '">' . esc_html__('Settings', 'dimenzum') . '</a>');
	return $links;
});
