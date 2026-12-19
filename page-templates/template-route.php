<?php /* Template Name: Marathon Route */ get_header();
$d = bmw_route_data();
?>
<section class="section"><div class="wrap"><h1><?php the_title(); ?></h1>
<div class="content"><?php while ( have_posts() ) { the_post(); the_content(); } ?></div>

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

<ol class="timeline" aria-label="Route timeline">
<?php foreach ( $d['stops'] as $s ) {
	echo '<li class="' . esc_attr( $s['type'] ) . '"><strong>' . ( 'start' === $s['type'] ? 'START: ' : ( 'finish' === $s['type'] ? 'FINISH: ' : '' ) ) . esc_html( $s['name'] ) . '</strong>' . ( $s['desc'] ? '<small>' . esc_html( $s['desc'] ) . '</small>' : '' ) . '</li>';
} ?>
</ol>
<?php if ( $d['provisional'] || ! $d['geometry'] ) : ?><p class="note">Provisional route: the stop order is official, but map points<?php echo $d['geometry'] ? '' : ' and the road line'; ?> are still being confirmed by the organizers.</p><?php endif; ?>
</div></section>
<?php get_footer();
