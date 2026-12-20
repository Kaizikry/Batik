<?php defined('ABSPATH') || exit; ?>
<?php get_header(); ?>
<main id="main" class="site-main" tabindex="-1">
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class('entry'); ?>>
            <h1 class="entry__title"><?php the_title(); ?></h1>
            <div class="entry__content"><?php the_content(); ?></div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
