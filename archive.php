<?php get_header(); ?>
<section class="section"><div class="wrap narrow">
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
	<article><h1><?php the_title(); ?></h1><div class="content"><?php the_content(); ?></div></article>
<?php endwhile; else : ?><p>Nothing found.</p><?php endif; ?>
</div></section>
<?php get_footer();
