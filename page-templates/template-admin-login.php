<?php /* Template Name: Admin Login */ get_header(); ?>
<section class="section"><div class="wrap narrow"><h1><?php the_title(); ?></h1>
<div class="content"><?php while ( have_posts() ) { the_post(); the_content(); } ?></div>
<?php if ( is_user_logged_in() ) { echo "<p><a class=\"btn btn-red\" href=\"" . esc_url( admin_url( "admin.php?page=bmw-dashboard" ) ) . "\">Open BMW dashboard</a></p>"; } else { wp_login_form( [ "redirect" => admin_url( "admin.php?page=bmw-dashboard" ) ] ); } ?>
</div></section>
<?php get_footer();
