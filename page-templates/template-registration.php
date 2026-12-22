<?php /* Template Name: Registration */ get_header(); ?>
<section class="section"><div class="wrap narrow"><h1><?php the_title(); ?></h1>
<div class="content"><?php while ( have_posts() ) { the_post(); the_content(); } ?></div>
<?php foreach ( [ "form_docx_id" => "Download registration form (DOCX)", "form_pdf_id" => "Download registration form (PDF)" ] as $k => $l ) { $u = (int) bmw_get( $k ) ? wp_get_attachment_url( (int) bmw_get( $k ) ) : ""; if ( $u ) echo "<a class=\"btn btn-red\" href=\"" . esc_url( $u ) . "\" download>" . esc_html( $l ) . "</a> "; } ?>
<p><a class="btn btn-red" href="<?php echo esc_url( bmw_participant_form_url() ); ?>">Submit your form</a></p>
<ol class="steps"><li>Download and print the form.</li><li>Fill it in and sign it. Participants under 18 need a guardian signature.</li><li>Submit the completed form to the event organizers.</li><li>The organizers record your registration and issue your Registration ID, BIB number and receipt.</li></ol>
<?php if ( ! bmw_get( "reg_open" ) ) echo "<p class=\"note\">Registration is currently closed.</p>"; ?>
</div></section>
<?php get_footer();
