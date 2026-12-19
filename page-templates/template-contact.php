<?php /* Template Name: Contact */ get_header(); ?>
<section class="section"><div class="wrap narrow"><h1><?php the_title(); ?></h1>
<div class="content"><?php while ( have_posts() ) { the_post(); the_content(); } ?></div>
<p><?php echo esc_html( bmw_get( "contact_address" ) ); ?></p><p><?php echo esc_html( bmw_get( "contact_phone" ) ); ?> <?php echo esc_html( bmw_get( "contact_email" ) ); ?></p>
</div></section>
<?php get_footer();
