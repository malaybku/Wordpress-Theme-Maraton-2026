<?php /* Template Name: Gallery */ get_header();
$items = bmw_gallery_items(); $cats = array_values( array_unique( array_filter( wp_list_pluck( $items, 'cat' ) ) ) );
?>
<section class="section"><div class="wrap"><h1><?php the_title(); ?></h1>
<div class="content"><?php while ( have_posts() ) { the_post(); the_content(); } ?></div>
<?php if ( ! $items ) : ?><p>Photos will be added soon.</p><?php else : ?>
<?php if ( $cats ) : ?><div class="g-filter"><button type="button" data-cat="" aria-pressed="true">All</button><?php foreach ( $cats as $c ) echo '<button type="button" data-cat="' . esc_attr( $c ) . '" aria-pressed="false">' . esc_html( $c ) . '</button>'; ?></div><?php endif; ?>
<div id="bmw-grid" class="masonry">
<?php foreach ( $items as $it ) {
	$alt = get_post_meta( $it['id'], '_wp_attachment_image_alt', true ) ?: $it['caption'];
	echo '<a href="' . esc_url( wp_get_attachment_image_url( $it['id'], 'large' ) ) . '" data-cat="' . esc_attr( $it['cat'] ) . '" data-cap="' . esc_attr( $it['caption'] ) . '" data-alt="' . esc_attr( $alt ) . '">'
		. wp_get_attachment_image( $it['id'], 'medium_large', false, [ 'loading' => 'lazy', 'alt' => $alt ] ) . '</a>';
} ?>
</div><?php endif; ?>
</div></section>
<?php get_footer();
