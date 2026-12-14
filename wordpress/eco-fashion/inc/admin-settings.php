<?php
/**
 * Eco Fashion dashboard settings page (Boss): every theme setting in
 * one organised, modern, responsive UI inside wp-admin — the same
 * theme_mod keys the Customizer writes, so both UIs stay in sync
 * automatically. Schema + sanitizers are shared with the Customizer
 * (inc/customizer.php) so the two can never drift apart.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

/** Top-level Eco Fashion menu in the dashboard sidebar. */
function eco_fashion_admin_menu() {
	$hook = add_menu_page(
		__( 'Eco Fashion settings', 'eco-fashion' ),
		__( 'Eco Fashion', 'eco-fashion' ),
		'manage_options',
		'eco-fashion',
		'eco_fashion_admin_page',
		'dashicons-store',
		58
	);
	add_action( 'load-' . $hook, 'eco_fashion_admin_assets' );
}
add_action( 'admin_menu', 'eco_fashion_admin_menu' );

/** Assets only on our page: media picker + sortable + inline UI. */
function eco_fashion_admin_assets() {
	wp_enqueue_media();
	wp_enqueue_script( 'jquery-ui-sortable' );
	add_action( 'admin_enqueue_scripts', 'eco_fashion_admin_inline_assets' );
}

function eco_fashion_admin_inline_assets() {
	$accent = get_theme_mod( 'eco_accent', '#e11d48' );
	if ( ! sanitize_hex_color( $accent ) ) {
		$accent = '#e11d48';
	}
	$css = '
	.eco-admin{--eco-accent:' . $accent . ';max-width:1180px;margin:18px 20px 90px 2px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Inter,Roboto,sans-serif;color:#18181b}
	.eco-admin *{box-sizing:border-box}
	.eco-admin__head{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin:0 0 18px}
	.eco-admin__badge{width:44px;height:44px;border-radius:6px;background:#18181b;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px}
	.eco-admin__badge .dashicons{font-size:24px;width:24px;height:24px}
	.eco-admin h1{font-size:24px;font-weight:700;margin:0;line-height:1.15}
	.eco-admin__sub{color:#71717a;font-size:13px;margin:3px 0 0}
	.eco-admin__head-actions{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
	.eco-admin__btn{display:inline-flex;align-items:center;gap:6px;height:40px;padding:0 16px;border-radius:4px;border:1px solid #e4e4e7;background:#fff;color:#18181b;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer;transition:border-color .15s,background .15s}
	.eco-admin__btn:hover{border-color:#18181b;color:#18181b}
	.eco-admin__btn--primary{background:#18181b;border-color:#18181b;color:#fff}
	.eco-admin__btn--primary:hover{background:var(--eco-accent);border-color:var(--eco-accent);color:#fff}
	.eco-admin__search{position:relative;margin:0 0 16px;max-width:420px}
	.eco-admin__search input{width:100%;height:42px;border:1px solid #e4e4e7;border-radius:4px;padding:0 14px 0 38px;font-size:14px;background:#fff;box-shadow:none}
	.eco-admin__search input:focus{border-color:#18181b;outline:none;box-shadow:0 0 0 3px rgba(24,24,27,.08)}
	.eco-admin__search .dashicons{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#a1a1aa}
	.eco-admin__layout{display:grid;grid-template-columns:220px 1fr;gap:18px;align-items:start}
	.eco-admin__tabs{background:#fff;border:1px solid #e4e4e7;border-radius:6px;padding:6px;position:sticky;top:48px}
	.eco-admin__tab{display:flex;align-items:center;gap:9px;width:100%;text-align:left;border:0;background:none;padding:10px 12px;border-radius:4px;font-size:13.5px;font-weight:600;color:#52525b;cursor:pointer}
	.eco-admin__tab .dashicons{font-size:18px;width:18px;height:18px;color:#a1a1aa}
	.eco-admin__tab:hover{background:#fafafa;color:#18181b}
	.eco-admin__tab.is-on{background:#18181b;color:#fff}
	.eco-admin__tab.is-on .dashicons{color:var(--eco-accent)}
	.eco-admin__panel{display:none}
	.eco-admin__panel.is-on{display:block;animation:ecoFade .18s ease}
	@keyframes ecoFade{from{opacity:0;transform:translateY(3px)}to{opacity:1;transform:none}}
	.eco-admin__card{background:#fff;border:1px solid #e4e4e7;border-radius:6px;padding:22px;margin:0 0 16px}
	.eco-admin__card h2{font-size:17px;font-weight:700;margin:0}
	.eco-admin__desc{color:#71717a;font-size:13px;margin:5px 0 18px;line-height:1.55}
	.eco-admin__grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 20px}
	.eco-field{display:flex;flex-direction:column;gap:6px;min-width:0}
	.eco-field--wide{grid-column:1/-1}
	.eco-field label{font-size:13px;font-weight:600;color:#27272a}
	.eco-field input[type=text],.eco-field input[type=url],.eco-field input[type=email],.eco-field input[type=number],.eco-field select,.eco-field textarea{width:100%;min-height:42px;border:1px solid #e4e4e7;border-radius:4px;padding:9px 12px;font-size:14px;background:#fff;box-shadow:none;color:#18181b}
	.eco-field textarea{min-height:76px;resize:vertical}
	.eco-field input:focus,.eco-field select:focus,.eco-field textarea:focus{border-color:#18181b;outline:none;box-shadow:0 0 0 3px rgba(24,24,27,.08)}
	.eco-field--toggle{flex-direction:row;align-items:center;justify-content:space-between;gap:14px;border:1px solid #f0f0f2;border-radius:6px;padding:12px 14px;background:#fcfcfd}
	.eco-switch{position:relative;flex:none;width:44px;height:24px}
	.eco-switch input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer;z-index:2}
	.eco-switch span{position:absolute;inset:0;background:#d4d4d8;border-radius:99px;transition:background .18s}
	.eco-switch span:before{content:"";position:absolute;left:3px;top:3px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .18s;box-shadow:0 1px 3px rgba(0,0,0,.25)}
	.eco-switch input:checked+span{background:var(--eco-accent)}
	.eco-switch input:checked+span:before{transform:translateX(20px)}
	.eco-switch input:focus-visible+span{box-shadow:0 0 0 3px rgba(24,24,27,.15)}
	.eco-color{display:flex;gap:8px;align-items:center}
	.eco-color input[type=color]{width:46px;height:42px;border:1px solid #e4e4e7;border-radius:4px;padding:3px;background:#fff;cursor:pointer;flex:none}
	.eco-media{display:flex;gap:12px;align-items:center}
	.eco-media__preview{width:76px;height:56px;border:1px dashed #d4d4d8;border-radius:6px;background:#fafafa;display:flex;align-items:center;justify-content:center;overflow:hidden;flex:none;color:#a1a1aa;font-size:11px;text-align:center}
	.eco-media__preview img{width:100%;height:100%;object-fit:contain}
	.eco-sortable{list-style:none;margin:4px 0 0;padding:0;max-width:460px}
	.eco-sortable li{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #e4e4e7;border-radius:4px;padding:9px 12px;margin:0 0 6px;cursor:grab;font-weight:600;font-size:13.5px}
	.eco-sortable li.ui-sortable-helper{cursor:grabbing;box-shadow:0 8px 22px rgba(0,0,0,.14);border-color:#18181b}
	.eco-sortable .handle{color:#a1a1aa}
	.eco-sortable .mode{margin-left:auto;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#71717a;background:#f4f4f5;border-radius:99px;padding:3px 9px}
	.eco-sortable .move{border:1px solid #e4e4e7;background:#fafafa;border-radius:4px;width:28px;height:28px;cursor:pointer;line-height:1;flex:none}
	.eco-admin__savebar{position:fixed;left:160px;right:0;bottom:0;z-index:50;background:rgba(255,255,255,.92);backdrop-filter:blur(8px);border-top:1px solid #e4e4e7;padding:12px 24px;display:flex;align-items:center;gap:14px}
	.folded .eco-admin__savebar{left:36px}
	.eco-admin__savebar .hint{color:#71717a;font-size:12.5px}
	.eco-admin__notice{display:flex;gap:9px;align-items:center;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;border-radius:6px;padding:12px 16px;margin:0 0 16px;font-size:13.5px;font-weight:600}
	.eco-admin__empty{display:none;background:#fff;border:1px dashed #d4d4d8;border-radius:6px;padding:34px;text-align:center;color:#71717a}
	@media(max-width:900px){
		.eco-admin{margin:12px 12px 90px 0}
		.eco-admin__layout{grid-template-columns:1fr}
		.eco-admin__tabs{display:flex;overflow-x:auto;position:static;padding:5px;scrollbar-width:none}
		.eco-admin__tabs::-webkit-scrollbar{display:none}
		.eco-admin__tab{width:auto;white-space:nowrap;flex:none}
		.eco-admin__grid{grid-template-columns:1fr}
		.eco-admin__card{padding:16px}
		.eco-admin__savebar{left:0;padding:10px 14px}
		.eco-admin__savebar .hint{display:none}
		.eco-admin__search{max-width:none}
	}
	@media(prefers-reduced-motion:reduce){.eco-admin__panel.is-on{animation:none}}
	';
	wp_register_style( 'eco-fashion-admin', false, array(), ECO_FASHION_VERSION );
	wp_enqueue_style( 'eco-fashion-admin' );
	wp_add_inline_style( 'eco-fashion-admin', $css );

	$js = <<<'JS'
jQuery(function ($) {
	var $root = $('.eco-admin');
	// Tabs.
	$root.on('click', '.eco-admin__tab', function () {
		var id = $(this).data('tab');
		$root.find('.eco-admin__tab').removeClass('is-on').filter('[data-tab="' + id + '"]').addClass('is-on');
		$root.find('.eco-admin__panel').removeClass('is-on').filter('[data-panel="' + id + '"]').addClass('is-on');
		$root.find('input[name="eco_tab"]').val(id);
		if (history.replaceState) {
			var url = new URL(window.location.href);
			url.searchParams.set('tab', id.replace('eco_fashion_', ''));
			history.replaceState(null, '', url);
		}
	});
	// Search across every setting: matching fields stay, panels open.
	$root.on('input', '.eco-admin__search input', function () {
		var q = $.trim($(this).val().toLowerCase());
		var any = false;
		if (!q) {
			$root.find('.eco-field').show();
			$root.find('.eco-admin__empty').hide();
			$root.find('.eco-admin__tab.is-on').trigger('click');
			return;
		}
		$root.find('.eco-admin__panel').addClass('is-on');
		$root.find('.eco-field').each(function () {
			var hit = $(this).text().toLowerCase().indexOf(q) !== -1;
			$(this).toggle(hit);
			if (hit) { any = true; }
		});
		$root.find('.eco-admin__empty').toggle(!any);
	});
	// Colour picker <-> hex text.
	$root.on('input', '.eco-color input[type=color]', function () {
		$(this).siblings('input[type=text]').val($(this).val());
	});
	$root.on('input', '.eco-color input[type=text]', function () {
		var v = $(this).val();
		if (/^#[0-9a-fA-F]{6}$/.test(v)) { $(this).siblings('input[type=color]').val(v); }
	});
	// Media picker (hero image, icon, logo).
	$root.on('click', '.eco-media__choose', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.eco-media');
		var frame = wp.media({ title: 'Select image', multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			$wrap.find('input[type=hidden]').val($wrap.data('value') === 'id' ? att.id : att.url);
			$wrap.find('.eco-media__preview').html($('<img>').attr('src', att.url));
		});
		frame.open();
	});
	$root.on('click', '.eco-media__remove', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.eco-media');
		$wrap.find('input[type=hidden]').val('');
		$wrap.find('.eco-media__preview').text('No image');
	});
	// Drag & drop checkout field sequence.
	$root.find('.eco-sortable').each(function () {
		var $list = $(this);
		var $input = $list.siblings('input[type=hidden]');
		function sync() {
			$input.val($list.children('li').map(function () { return $(this).data('key'); }).get().join(','));
		}
		$list.sortable({ handle: '.handle', axis: 'y', update: sync });
		$list.on('click', '.move', function () {
			var $item = $(this).closest('li');
			if ('-1' === String($(this).data('dir'))) { $item.prev().before($item); } else { $item.next().after($item); }
			sync();
		});
	});
});
JS;
	wp_register_script( 'eco-fashion-admin', '', array( 'jquery', 'jquery-ui-sortable' ), ECO_FASHION_VERSION, true );
	wp_enqueue_script( 'eco-fashion-admin' );
	wp_add_inline_script( 'eco-fashion-admin', $js );
}

/** Section icons for the tab rail. */
function eco_fashion_admin_section_icons() {
	return array(
		'eco_fashion_design'          => 'dashicons-admin-customizer',
		'eco_fashion_hero'            => 'dashicons-cover-image',
		'eco_fashion_trust'           => 'dashicons-shield',
		'eco_fashion_recommendations' => 'dashicons-cart',
		'eco_fashion_footer'          => 'dashicons-editor-alignleft',
		'eco_fashion_home'            => 'dashicons-admin-home',
		'eco_fashion_shop'            => 'dashicons-grid-view',
		'eco_fashion_checkout'        => 'dashicons-yes-alt',
	);
}

/** Render one setting field. */
function eco_fashion_admin_field( $field, $choices ) {
	list( $key, $section, $label, $type, $default ) = $field;
	$value = get_theme_mod( $key, $default );
	$name  = 'eco_settings[' . $key . ']';
	$wide  = in_array( $type, array( 'textarea' ), true ) || 'eco_checkout_field_order' === $key;

	if ( 'checkbox' === $type ) {
		?>
		<div class="eco-field eco-field--toggle">
			<label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<span class="eco-switch">
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
				<input type="checkbox" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( (bool) $value ); ?>>
				<span></span>
			</span>
		</div>
		<?php
		return;
	}
	?>
	<div class="eco-field<?php echo $wide ? ' eco-field--wide' : ''; ?>">
		<label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
		<?php if ( 'eco_checkout_field_order' === $key ) : ?>
			<?php
			$labels = array(
				'phone' => __( 'Mobile', 'eco-fashion' ), 'name' => __( 'Name', 'eco-fashion' ),
				'address' => __( 'Full address', 'eco-fashion' ), 'district' => __( 'District', 'eco-fashion' ),
				'thana' => __( 'Thana / Upazila', 'eco-fashion' ), 'email' => __( 'Email', 'eco-fashion' ),
				'country' => __( 'Country / Region', 'eco-fashion' ), 'company' => __( 'Company', 'eco-fashion' ),
				'address2' => __( 'Address line 2', 'eco-fashion' ), 'city' => __( 'City', 'eco-fashion' ),
				'postcode' => __( 'Postcode', 'eco-fashion' ),
			);
			$order = array();
			foreach ( preg_split( '/[\s,]+/', strtolower( (string) $value ) ) as $part ) {
				if ( isset( $labels[ $part ] ) && ! in_array( $part, $order, true ) ) {
					$order[] = $part;
				}
			}
			foreach ( array_keys( $labels ) as $part ) {
				if ( ! in_array( $part, $order, true ) ) {
					$order[] = $part;
				}
			}
			?>
			<p class="eco-admin__desc" style="margin:0"><?php esc_html_e( 'Drag fields into your preferred order. Hidden fields stay in the list so their place is ready when you enable them. District + Thana sit side by side when they are next to each other.', 'eco-fashion' ); ?></p>
			<ul class="eco-sortable">
				<?php foreach ( $order as $part ) : ?>
					<?php $mode = 'country' === $part ? get_theme_mod( 'eco_checkout_country_mode', 'fixed_hide' ) : get_theme_mod( 'eco_co_field_' . $part, '' ); ?>
					<li data-key="<?php echo esc_attr( $part ); ?>">
						<span class="handle" aria-hidden="true">&#9776;</span>
						<?php echo esc_html( $labels[ $part ] ); ?>
						<?php if ( $mode ) : ?><span class="mode"><?php echo esc_html( 'fixed_hide' === $mode ? __( 'hidden', 'eco-fashion' ) : $mode ); ?></span><?php endif; ?>
						<button type="button" class="move" data-dir="-1" aria-label="<?php echo esc_attr( sprintf( __( 'Move %s up', 'eco-fashion' ), $labels[ $part ] ) ); ?>">&#8593;</button>
						<button type="button" class="move" data-dir="1" aria-label="<?php echo esc_attr( sprintf( __( 'Move %s down', 'eco-fashion' ), $labels[ $part ] ) ); ?>">&#8595;</button>
					</li>
				<?php endforeach; ?>
			</ul>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( implode( ',', $order ) ); ?>">
		<?php elseif ( 'select' === $type && isset( $choices[ $key ] ) ) : ?>
			<select id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>">
				<?php foreach ( $choices[ $key ] as $choice_value => $choice_label ) : ?>
					<option value="<?php echo esc_attr( $choice_value ); ?>" <?php selected( (string) $value, (string) $choice_value ); ?>><?php echo esc_html( $choice_label ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php elseif ( 'textarea' === $type ) : ?>
			<textarea id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( (string) $value ); ?></textarea>
		<?php elseif ( 'color' === $type ) : ?>
			<span class="eco-color">
				<input type="color" value="<?php echo esc_attr( sanitize_hex_color( (string) $value ) ? $value : '#e11d48' ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
				<input type="text" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
			</span>
		<?php elseif ( 'number' === $type ) : ?>
			<input type="number" min="1" max="12" step="1" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
		<?php else : ?>
			<input type="<?php echo esc_attr( in_array( $type, array( 'url', 'email' ), true ) ? $type : 'text' ); ?>" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
		<?php endif; ?>
	</div>
	<?php
}

/** Media-picker field (hero image / icon / logo). */
function eco_fashion_admin_media_field( $key, $label, $value, $preview_url, $value_type = 'url' ) {
	?>
	<div class="eco-field">
		<label><?php echo esc_html( $label ); ?></label>
		<div class="eco-media" data-value="<?php echo esc_attr( $value_type ); ?>">
			<span class="eco-media__preview">
				<?php if ( $preview_url ) : ?><img src="<?php echo esc_url( $preview_url ); ?>" alt=""><?php else : ?><?php esc_html_e( 'No image', 'eco-fashion' ); ?><?php endif; ?>
			</span>
			<input type="hidden" name="eco_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $value ); ?>">
			<button type="button" class="eco-admin__btn eco-media__choose"><?php esc_html_e( 'Choose image', 'eco-fashion' ); ?></button>
			<button type="button" class="eco-admin__btn eco-media__remove"><?php esc_html_e( 'Remove', 'eco-fashion' ); ?></button>
		</div>
	</div>
	<?php
}

/** The settings page. */
function eco_fashion_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$schema   = eco_fashion_settings_schema();
	$sections = $schema['sections'];
	$icons    = eco_fashion_admin_section_icons();
	$tab      = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab state.
	$active   = isset( $sections[ 'eco_fashion_' . $tab ] ) ? 'eco_fashion_' . $tab : 'eco_fashion_checkout';
	$by_section = array();
	foreach ( $schema['fields'] as $field ) {
		$by_section[ $field[1] ][] = $field;
	}
	?>
	<div class="eco-admin">
		<div class="eco-admin__head">
			<span class="eco-admin__badge"><span class="dashicons dashicons-store"></span></span>
			<div>
				<h1><?php esc_html_e( 'Eco Fashion settings', 'eco-fashion' ); ?></h1>
				<p class="eco-admin__sub"><?php esc_html_e( 'Every theme setting in one place. Saved here and in Appearance → Customize — both stay in sync.', 'eco-fashion' ); ?></p>
			</div>
			<div class="eco-admin__head-actions">
				<a class="eco-admin__btn" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View store', 'eco-fashion' ); ?></a>
				<a class="eco-admin__btn" href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>"><?php esc_html_e( 'Live preview (Customizer)', 'eco-fashion' ); ?></a>
			</div>
		</div>

		<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only. ?>
			<div class="eco-admin__notice"><span class="dashicons dashicons-yes-alt"></span><?php esc_html_e( 'Settings saved.', 'eco-fashion' ); ?></div>
		<?php endif; ?>

		<div class="eco-admin__search">
			<span class="dashicons dashicons-search"></span>
			<input type="search" placeholder="<?php esc_attr_e( 'Search settings…', 'eco-fashion' ); ?>" aria-label="<?php esc_attr_e( 'Search settings', 'eco-fashion' ); ?>">
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="eco_fashion_save_settings">
			<input type="hidden" name="eco_tab" value="<?php echo esc_attr( $active ); ?>">
			<?php wp_nonce_field( 'eco_fashion_save_settings' ); ?>
			<div class="eco-admin__layout">
				<nav class="eco-admin__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'eco-fashion' ); ?>">
					<?php foreach ( $sections as $section_id => $section ) : ?>
						<button type="button" class="eco-admin__tab<?php echo $section_id === $active ? ' is-on' : ''; ?>" data-tab="<?php echo esc_attr( $section_id ); ?>">
							<span class="dashicons <?php echo esc_attr( isset( $icons[ $section_id ] ) ? $icons[ $section_id ] : 'dashicons-admin-generic' ); ?>"></span>
							<?php echo esc_html( $section['title'] ); ?>
						</button>
					<?php endforeach; ?>
				</nav>
				<div>
					<?php foreach ( $sections as $section_id => $section ) : ?>
						<section class="eco-admin__panel<?php echo $section_id === $active ? ' is-on' : ''; ?>" data-panel="<?php echo esc_attr( $section_id ); ?>">
							<div class="eco-admin__card">
								<h2><?php echo esc_html( $section['title'] ); ?></h2>
								<?php if ( ! empty( $section['description'] ) ) : ?>
									<p class="eco-admin__desc"><?php echo esc_html( $section['description'] ); ?></p>
								<?php endif; ?>
								<div class="eco-admin__grid">
									<?php if ( 'eco_fashion_design' === $section_id ) : ?>
										<?php
										$logo_id = (int) get_theme_mod( 'custom_logo' );
										eco_fashion_admin_media_field( 'custom_logo', __( 'Logo image', 'eco-fashion' ), $logo_id ? $logo_id : '', $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '', 'id' );
										eco_fashion_admin_media_field( 'eco_icon', __( 'Icon / favicon image', 'eco-fashion' ), get_theme_mod( 'eco_icon', '' ), get_theme_mod( 'eco_icon', '' ) );
										?>
									<?php endif; ?>
									<?php if ( 'eco_fashion_hero' === $section_id ) : ?>
										<?php eco_fashion_admin_media_field( 'eco_hero_image', __( 'Hero image (1600×900)', 'eco-fashion' ), get_theme_mod( 'eco_hero_image', '' ), get_theme_mod( 'eco_hero_image', '' ) ); ?>
									<?php endif; ?>
									<?php foreach ( isset( $by_section[ $section_id ] ) ? $by_section[ $section_id ] : array() as $field ) : ?>
										<?php eco_fashion_admin_field( $field, $schema['choices'] ); ?>
									<?php endforeach; ?>
								</div>
							</div>
						</section>
					<?php endforeach; ?>
					<div class="eco-admin__empty"><?php esc_html_e( 'No setting matches your search.', 'eco-fashion' ); ?></div>
				</div>
			</div>
			<div class="eco-admin__savebar">
				<button type="submit" class="eco-admin__btn eco-admin__btn--primary"><?php esc_html_e( 'Save settings', 'eco-fashion' ); ?></button>
				<span class="hint"><?php esc_html_e( 'Changes apply to the store immediately after saving.', 'eco-fashion' ); ?></span>
			</div>
		</form>
	</div>
	<?php
}

/** Save handler: same keys + sanitizers as the Customizer. */
function eco_fashion_admin_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to change these settings.', 'eco-fashion' ) );
	}
	check_admin_referer( 'eco_fashion_save_settings' );
	$schema = eco_fashion_settings_schema();
	$posted = isset( $_POST['eco_settings'] ) && is_array( $_POST['eco_settings'] ) ? wp_unslash( $_POST['eco_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value sanitized below.
	foreach ( $schema['fields'] as $field ) {
		list( $key, $section, $label, $type, $default ) = $field;
		if ( ! array_key_exists( $key, $posted ) ) {
			continue;
		}
		$sanitize = eco_fashion_setting_sanitizer( $key, $type, $default, $schema['choices'] );
		set_theme_mod( $key, call_user_func( $sanitize, $posted[ $key ] ) );
	}
	foreach ( array( 'eco_hero_image', 'eco_icon' ) as $image_key ) {
		if ( array_key_exists( $image_key, $posted ) ) {
			set_theme_mod( $image_key, esc_url_raw( (string) $posted[ $image_key ] ) );
		}
	}
	if ( array_key_exists( 'custom_logo', $posted ) ) {
		$logo_id = absint( $posted['custom_logo'] );
		if ( $logo_id ) {
			set_theme_mod( 'custom_logo', $logo_id );
		} else {
			remove_theme_mod( 'custom_logo' );
		}
	}
	$tab = isset( $_POST['eco_tab'] ) ? sanitize_key( wp_unslash( $_POST['eco_tab'] ) ) : '';
	$tab = str_replace( 'eco_fashion_', '', $tab );
	wp_safe_redirect( add_query_arg( array( 'page' => 'eco-fashion', 'tab' => $tab, 'updated' => '1' ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_eco_fashion_save_settings', 'eco_fashion_admin_save' );
