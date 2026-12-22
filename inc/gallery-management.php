<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_gallery_items() {
	$out = [];
	foreach ( (array) get_option( 'bmw_gallery', [] ) as $it )
		if ( ! empty( $it['id'] ) && wp_attachment_is_image( $it['id'] ) ) $out[] = $it;
	return $out;
}

add_action( 'admin_post_bmw_save_gallery', function () {
	check_admin_referer( 'bmw_save_gallery' );
	if ( ! current_user_can( 'bmw_manage_gallery' ) ) wp_die( 'Not allowed.', 403 );
	$items = [];
	foreach ( (array) ( $_POST['g'] ?? [] ) as $g ) {
		$id = absint( $g['id'] ?? 0 );
		if ( ! $id || ! wp_attachment_is_image( $id ) || ! empty( $g['remove'] ) ) continue;
		$items[] = [ 'id' => $id, 'cat' => sanitize_text_field( wp_unslash( $g['cat'] ?? '' ) ), 'caption' => sanitize_text_field( wp_unslash( $g['caption'] ?? '' ) ) ];
	}
	update_option( 'bmw_gallery', $items, false ); // list order = form order
	bmw_audit( 'gallery_saved', 'gallery', 0, count( $items ) . ' images' );
	set_transient( 'bmw_notice_' . get_current_user_id(), [ 'success', 'Gallery saved.' ], 120 );
	wp_safe_redirect( admin_url( 'admin.php?page=bmw-gallery' ) ); exit;
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) { if ( 'bmw-marathon_page_bmw-gallery' === $hook ) wp_enqueue_media(); } );

function bmw_gallery_row( $id, $cat = '', $caption = '' ) {
	$thumb = wp_get_attachment_image_url( $id, 'thumbnail' );
	return '<li class="bmw-g"><input type="hidden" name="g[IDX][id]" value="' . (int) $id . '"><img src="' . esc_url( $thumb ) . '" alt="" width="80" height="80" style="object-fit:cover">'
		. '<input class="form-control" name="g[IDX][cat]" placeholder="Category" value="' . esc_attr( $cat ) . '"> <input class="form-control" name="g[IDX][caption]" placeholder="Caption" value="' . esc_attr( $caption ) . '"> '
		. '<button type="button" class="btn btn-sm btn-outline-secondary up">Up</button> <button type="button" class="btn btn-sm btn-outline-secondary down">Down</button> <label><input type="checkbox" class="form-check-input" name="g[IDX][remove]" value="1"> Remove</label></li>';
}

function bmw_page_gallery() {
	if ( ! current_user_can( 'bmw_manage_gallery' ) ) wp_die( 'Not allowed.', 403 );
	echo '<div class="wrap">'; bmw_notices();
	bmw_admin_header( 'Gallery', 'Curate the public event gallery with categories, captions and ordering.' );
	echo '<p class="text-muted">Add images from the media library, set a category and caption, and reorder with Up and Down. Save to publish.</p>';
	echo '<div class="card bmw-admin-card"><div class="card-body"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bmw_save_gallery">'; wp_nonce_field( 'bmw_save_gallery' );
	echo '<ul id="bmw-gl">';
	foreach ( bmw_gallery_items() as $i => $it ) echo str_replace( 'IDX', (string) $i, bmw_gallery_row( $it['id'], $it['cat'], $it['caption'] ) );
	echo '</ul><p><button type="button" class="btn btn-outline-secondary" id="bmw-gadd">Add images</button> <button class="btn btn-primary">Save gallery</button></p></form></div></div>';
	$tpl = bmw_gallery_row( 0 );
	?>
	<script>
	(function(){
	  var ul=document.getElementById('bmw-gl'),tpl=<?php echo wp_json_encode( $tpl ); ?>;
	  function reindex(){ul.querySelectorAll('li').forEach(function(li,i){li.querySelectorAll('[name]').forEach(function(f){f.name=f.name.replace(/g\[[^\]]*\]/,'g['+i+']');});});}
	  document.getElementById('bmw-gadd').addEventListener('click',function(){
	    var m=wp.media({multiple:true,library:{type:'image'}});
	    m.on('select',function(){m.state().get('selection').each(function(a){var j=a.toJSON(),u=(j.sizes&&j.sizes.thumbnail)?j.sizes.thumbnail.url:j.url;
	      var d=document.createElement('div');d.innerHTML=tpl;var li=d.firstChild;li.querySelector('[name$="[id]"]').value=j.id;li.querySelector('img').src=u;ul.appendChild(li);});reindex();});
	    m.open();});
	  ul.addEventListener('click',function(e){var li=e.target.closest('li');if(!li)return;
	    if(e.target.classList.contains('up')&&li.previousElementSibling)ul.insertBefore(li,li.previousElementSibling);
	    if(e.target.classList.contains('down')&&li.nextElementSibling)ul.insertBefore(li.nextElementSibling,li);reindex();});
	})();
	</script></div>
	<?php
}

add_action( 'wp_enqueue_scripts', function () {
	if ( bmw_is_onepage() ) wp_enqueue_script( 'bmw-gallery', BMW_URI . '/assets/js/gallery.js', [], BMW_VERSION, true );
} );
