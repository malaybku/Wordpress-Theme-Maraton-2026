<?php /* Template Name: About Marathon */ get_header(); ?>
<section class="section"><div class="wrap narrow"><h1><?php the_title(); ?></h1>
<div class="content"><?php while ( have_posts() ) { the_post(); the_content(); } ?></div>
<p lang="bn" class="about-bn"><?php echo esc_html( bmw_get( "about_bn" ) ); ?></p>
</div></section>
<?php get_footer();
