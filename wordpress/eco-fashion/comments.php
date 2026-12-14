<?php
/** Comments. @package Eco_Fashion */
defined( 'ABSPATH' ) || exit;
if ( post_password_required() ) { return; }
?>
<section class="eco-comments">
<?php if ( have_comments() ) : ?><ol><?php wp_list_comments(); ?></ol><?php the_comments_pagination(); endif; comment_form(); ?>
</section>
