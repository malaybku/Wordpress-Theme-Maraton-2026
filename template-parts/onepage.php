<?php
/** All public sections on one scrolling page. Used by front-page.php and the "One Page" template. */
if ( ! defined( 'ABSPATH' ) ) exit;
$hero  = (int) bmw_get( 'hero_id' ) ? wp_get_attachment_image_url( (int) bmw_get( 'hero_id' ), 'full' ) : '';
$date  = bmw_get( 'event_date' );
$cats  = wp_list_pluck( bmw_categories(), 'name' );
$d     = bmw_route_data();
$video = bmw_hero_video();
$ai    = (int) bmw_get( 'about_image_id' );
$items = bmw_gallery_items(); $gcats = array_values( array_unique( array_filter( wp_list_pluck( $items, 'cat' ) ) ) );
$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
$mob   = isset( $_GET['mob'] ) ? sanitize_text_field( wp_unslash( $_GET['mob'] ) ) : '';
$vr    = $code ? bmw_verify_lookup( $code, $mob ) : null;
?>
<section id="home" class="hero<?php echo $video ? ' hero--video' : ''; ?>" <?php if ( $hero ) echo 'style="--hero:url(' . esc_url( $hero ) . ')"'; ?>>
	<?php if ( $video ) : ?>
	<video class="hero-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true" tabindex="-1"<?php if ( $hero ) echo ' poster="' . esc_url( $hero ) . '"'; ?>><source src="<?php echo esc_url( $video[0] ); ?>" type="<?php echo esc_attr( $video[1] ); ?>"></video>
	<div class="hero-shade"></div>
	<button type="button" class="hero-toggle" id="heroToggle" aria-label="Pause background video">Pause video</button>
	<?php endif; ?>
	<div class="wrap hero-in">
		<p class="hero-org"><?php echo esc_html( bmw_get( 'organizer' ) ); ?></p>
		<h1><?php echo esc_html( bmw_get( 'event_name' ) ); ?></h1>
		<p class="hero-tag"><?php echo esc_html( bmw_get( 'tagline' ) ); ?></p>
		<div class="cta">
			<?php if ( bmw_get( 'reg_open' ) ) : ?><a class="btn btn-red" href="#registration">Register now</a><?php endif; ?>
			<a class="btn btn-ghost" href="#route">Explore route</a>
		</div>
	</div>
</section>

<section class="facts-band" aria-label="Event details"><div class="wrap">
	<dl class="facts">
			<div><dt>Date</dt><dd><?php echo $date ? esc_html( date_i18n( 'j F Y', strtotime( $date ) ) ) : 'To be announced'; ?></dd></div>
			<div><dt>Reporting</dt><dd><?php echo bmw_get( 'reporting_time' ) ? esc_html( bmw_get( 'reporting_time' ) ) : 'To be announced'; ?></dd></div>
			<div><dt>Start</dt><dd><?php echo esc_html( bmw_get( 'start_point' ) ); ?></dd></div>
			<div><dt>Categories</dt><dd><?php echo $cats ? esc_html( implode( ', ', $cats ) ) : 'To be announced'; ?></dd></div>
		</dl>
</div></section>

<?php if ( $date ) : ?>
<section class="countdown" aria-label="Countdown"><div class="wrap">
	<?php foreach ( [ 'd' => 'Days', 'h' => 'Hours', 'm' => 'Minutes', 's' => 'Seconds' ] as $k => $l ) echo '<div><b id="cd-' . $k . '">0</b><span>' . $l . '</span></div>'; ?>
</div></section>
<?php endif; ?>

<section id="about" class="section"><div class="wrap about-grid">
	<div class="about-text">
		<h2>About <?php echo esc_html( bmw_get( 'event_name' ) ); ?></h2>
		<p lang="bn" class="about-bn"><?php echo esc_html( bmw_get( 'about_bn' ) ); ?></p>
	</div>
	<div class="about-media">
		<?php if ( $ai && wp_attachment_is_image( $ai ) ) echo wp_get_attachment_image( $ai, 'large', false, [ 'loading' => 'lazy', 'alt' => get_post_meta( $ai, '_wp_attachment_image_alt', true ) ?: bmw_get( 'event_name' ) ] );
		else echo '<div class="about-fallback">' . '<img src="' . esc_url( bmw_logo_url() ) . '" alt="" width="120" height="120"><span>' . esc_html( bmw_get( 'event_name' ) ) . '</span></div>'; ?>
	</div>
</div></section>

<section id="verify" class="section band-red"><div class="wrap verify-grid">
	<div>
		<h2>Verify a registration</h2>
		<p>Enter the verification code from the QR code on your receipt. If you do not have the code, enter your Registration ID (for example <?php echo esc_html( bmw_get( 'reg_prefix' ) . str_pad( '1', max( 1, (int) bmw_get( 'reg_pad', 5 ) ), '0', STR_PAD_LEFT ) ); ?>) and the last 4 digits of the mobile number you registered with.</p>
	</div>
	<div class="verify-card">
		<form method="get" action="<?php echo esc_url( home_url( '/#verify' ) ); ?>" class="verify-form">
			<label for="code">Verification code or Registration ID</label>
			<input id="code" name="code" value="<?php echo esc_attr( $code ); ?>" required autocomplete="off">
			<label for="mob">Last 4 digits of mobile <small>(only with a Registration ID)</small></label>
			<input id="mob" name="mob" value="<?php echo esc_attr( $mob ); ?>" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" autocomplete="off">
			<button class="btn btn-red" type="submit">Verify</button>
		</form>
		<?php if ( false === $vr ) : ?><p class="note">Too many attempts. Please try again in a few minutes.</p>
		<?php elseif ( 'need_mobile' === $vr ) : ?><p class="note">To look up by Registration ID, also enter the last 4 digits of the registered mobile number.</p>
		<?php elseif ( $code && ! $vr ) : ?><p class="note">No registration matches these details.</p>
		<?php elseif ( $vr ) : ?><div class="verify-ok"><h3>Valid registration</h3><p><strong><?php echo esc_html( $vr->full_name ); ?></strong></p>
		<p>Registration ID: <?php echo esc_html( $vr->registration_id ); ?><br>BIB: <?php echo esc_html( $vr->bib_number ); ?><br>Category: <?php echo esc_html( $vr->race_category ); ?><br>Status: <?php echo esc_html( ucfirst( $vr->registration_status ) ); ?><?php if ( $vr->receipt_number ) echo '<br>Receipt: ' . esc_html( $vr->receipt_number ); ?></p></div><?php endif; ?>
	</div>
</div></section>

<section id="highlights" class="section bg-hero" <?php if ( $hero ) echo 'style="--hero:url(' . esc_url( $hero ) . ')"'; ?>><div class="wrap">
	<h2>Why we run</h2>
	<div class="grid-2">
		<?php foreach ( [ 'Run for health' => 'Regular running builds stamina, discipline and a healthier routine.', 'Unity and community' => 'People of every age and background start from one line.',
			'Bankura\'s sporting spirit' => 'A route through the roads and neighbourhoods we know.', 'Fitness and wellness' => 'A morning that sets the pace for a healthier year.',
			'Participant recognition' => 'Every finisher is counted, numbered and welcomed home.', 'Healthy habits that last' => 'Small steps taken together build routines that go well beyond race day.' ] as $t => $dsc ) : $n = isset( $n ) ? $n + 1 : 1; ?>
			<article class="tile"><span class="num" aria-hidden="true"><?php echo esc_html( str_pad( (string) $n, 2, '0', STR_PAD_LEFT ) ); ?></span><h3><?php echo esc_html( $t ); ?></h3><p><?php echo esc_html( $dsc ); ?></p></article>
		<?php endforeach; ?>
	</div>
</div></section>

<section id="route" class="section"><div class="wrap">
	<h2>Marathon route</h2>
	<div id="bmw-map-wrap" class="map-wrap">
		<div id="bmw-map" class="route-map" role="region" aria-label="Interactive marathon route map"></div>
		<div class="map-bar">
			<button type="button" id="bmw-play" class="btn btn-red">Replay route</button>
			<button type="button" id="bmw-full" class="btn btn-ghost-dark">Fullscreen</button>
			<div class="prog" aria-hidden="true"><i id="bmw-progress"></i></div>
			<span class="dist"><?php
				if ( $d['distanceKm'] ) echo 'Route distance: ' . esc_html( number_format_i18n( $d['distanceKm'], 2 ) ) . ' km' . ( $d['provisional'] ? ' (provisional)' : '' );
				else echo 'Route distance: to be confirmed';
			?></span>
		</div>
	</div>
	<noscript><p class="note">The interactive map needs JavaScript. The full stop list is below.</p></noscript>
	<div class="htl-box">
<button type="button" class="htl-btn htl-prev" aria-label="Scroll timeline left">&#8249;</button><button type="button" class="htl-btn htl-next" aria-label="Scroll timeline right">&#8250;</button>
<div class="htl-wrap" tabindex="0" role="region" aria-label="Route timeline, scroll sideways">
	<ol class="htl" id="bmw-htl">
	<?php foreach ( $d['stops'] as $i => $s ) echo '<li class="' . esc_attr( $s['type'] ) . ( $i % 2 ? ' dn' : ' up' ) . '"><span class="pill"></span><span class="stem"></span><span class="dot"></span><div class="txt"><small class="no">' . ( 'start' === $s['type'] ? 'START' : ( 'finish' === $s['type'] ? 'FINISH' : 'STOP ' . $i ) ) . '</small><strong>' . esc_html( $s['name'] ) . '</strong>' . ( $s['desc'] ? '<small>' . esc_html( $s['desc'] ) . '</small>' : '' ) . '</div></li>'; ?>
	</ol>
	</div>
	</div>
	<?php if ( $d['provisional'] || ! $d['geometry'] ) : ?><p class="note">Provisional route: the stop order is official, but map points<?php echo $d['geometry'] ? '' : ' and the road line'; ?> are still being confirmed by the organizers.</p><?php endif; ?>
</div></section>

<section id="registration" class="section alt"><div class="wrap">
	<h2>Registration</h2>
	<?php foreach ( [ 'form_docx_id' => 'Download registration form (DOCX)', 'form_pdf_id' => 'Download registration form (PDF)' ] as $k => $l ) {
		$u = (int) bmw_get( $k ) ? wp_get_attachment_url( (int) bmw_get( $k ) ) : '';
		if ( $u ) echo '<a class="btn btn-red" href="' . esc_url( $u ) . '" download>' . esc_html( $l ) . '</a> ';
	} ?>
	<p><a class="btn btn-red" href="<?php echo esc_url( bmw_participant_form_url() ); ?>">Submit your form</a></p>
	<ol class="steps"><li>Download and print the form.</li><li>Fill it in and sign it. Participants under 18 need a guardian signature.</li><li>Submit the completed form to the event organizers.</li><li>The organizers record your registration and issue your Registration ID, BIB number and receipt.</li></ol>
	<?php if ( ! bmw_get( 'reg_open' ) ) echo '<p class="note">Registration is currently closed.</p>'; ?>
</div></section>

<section id="gallery" class="section"><div class="wrap">
	<h2>Event gallery</h2>
	<?php if ( ! $items ) : ?><p>Photos will be added soon.</p><?php else : ?>
	<?php if ( $gcats ) : ?><div class="g-filter"><button type="button" data-cat="" aria-pressed="true">All</button><?php foreach ( $gcats as $c ) echo '<button type="button" data-cat="' . esc_attr( $c ) . '" aria-pressed="false">' . esc_html( $c ) . '</button>'; ?></div><?php endif; ?>
	<div id="bmw-grid" class="masonry">
	<?php foreach ( $items as $it ) {
		$alt = get_post_meta( $it['id'], '_wp_attachment_image_alt', true ) ?: $it['caption'];
		echo '<a href="' . esc_url( wp_get_attachment_image_url( $it['id'], 'large' ) ) . '" data-cat="' . esc_attr( $it['cat'] ) . '" data-cap="' . esc_attr( $it['caption'] ) . '" data-alt="' . esc_attr( $alt ) . '">'
			. wp_get_attachment_image( $it['id'], 'medium_large', false, [ 'loading' => 'lazy', 'alt' => $alt ] ) . '</a>';
	} ?>
	</div><?php endif; ?>
</div></section>

<section class="closing"><div class="wrap">
	<h2><?php echo esc_html( bmw_get( 'tagline' ) ); ?></h2>
	<?php if ( bmw_get( 'reg_open' ) ) : ?><a class="btn btn-red" href="#registration">Register now</a><?php endif; ?>
</div></section>


