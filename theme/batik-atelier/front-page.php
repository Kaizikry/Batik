<?php
// Home page, in the order of mockup 01: hero, statement, men and women, new this month,
// choose by dye, the motif story, pop-up dates.
defined('ABSPATH') || exit;

$dyes = defined('BATIK_DYES') ? BATIK_DYES : [];
$used = []; // Products already shown in a feature picture, so the four feature pictures differ.
$first_picture = function (array $tax = []) use (&$used): ?WC_Product {
    $product = batik_newest_products(1, $tax, $used, true)[0] ?? null;
    if ($product) {
        $used[] = $product->get_id();
    }
    return $product;
};

$hero = $first_picture();
$men = $first_picture(['product_cat' => 'men']);
$women = $first_picture(['product_cat' => 'women']);
$featured_dye = 'indigo';
$dyed = $first_picture(['pa_dye' => $featured_dye]);
$newest = batik_newest_products(5);

$motif = get_page_by_path('bunga-raya', OBJECT, 'batik_motif');
$story = function_exists('batik_story_text') ? batik_story_text('home-motif-story') : '';
$popups = function_exists('batik_upcoming_popups') ? batik_upcoming_popups(current_time('Y-m-d'), 4) : [];

$picture_of = fn (?WC_Product $product): int => $product ? (int) $product->get_image_id() : 0;
$men_url = batik_category_url('men');
$women_url = batik_category_url('women');

get_header();
?>
<main id="main" class="home" tabindex="-1">

    <section class="home-hero">
        <div class="home-hero__inner">
            <div class="home-hero__text">
                <h1 class="home-hero__title"><?php
                    // A one-letter word stays with the next one, so no line ends on "a".
                    echo preg_replace('/(^|\s)(\S) /u', '$1$2&nbsp;', esc_html__('Batik with a story in every line.', 'batik-atelier')); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
                ?></h1>
                <p class="home-hero__lede"><?php esc_html_e('Men’s and women’s batik, delivered to your door.', 'batik-atelier'); ?></p>
                <p class="home-hero__actions">
                    <a class="btn btn--ink" href="<?php echo esc_url($men_url); ?>"><?php esc_html_e('Shop men', 'batik-atelier'); ?></a>
                    <a class="btn" href="<?php echo esc_url($women_url); ?>"><?php esc_html_e('Shop women', 'batik-atelier'); ?></a>
                </p>
                <p class="home-hero__note pencil"><?php esc_html_e('Draft line. Craft claims to be confirmed by the maker.', 'batik-atelier'); ?></p>
            </div>
            <div class="home-hero__art">
                <div class="home-hero__strips" aria-hidden="true">
                    <?php foreach ($dyes as $slug => $name) : ?>
                        <span class="strip strip--<?php echo esc_attr($slug); ?>"><span class="strip__body"><span class="strip__name"><?php echo esc_html($name); ?></span></span></span>
                    <?php endforeach; ?>
                </div>
                <?php
                echo batik_print($picture_of($hero), [ // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
                    'class' => 'home-hero__print',
                    'eager' => true,
                    'sizes' => '(max-width: 959px) 70vw, 520px',
                    'note' => __('Stand-in cloth study.', 'batik-atelier'),
                ]);
                ?>
                <span class="tape tape--top" aria-hidden="true"></span>
                <span class="tape tape--side" aria-hidden="true"></span>
            </div>
        </div>
        <?php echo batik_wax_line('section'); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG ?>
    </section>

    <section class="home-statement">
        <p class="home-statement__text"><?php esc_html_e('Shirts for men, tops and dresses for women. Sized S to XXL and delivered across Malaysia.', 'batik-atelier'); ?></p>
    </section>

    <section class="home-categories">
        <div class="home-categories__inner">
        <?php
        $tiles = [
            ['men', $men, __('Men', 'batik-atelier'), __('Shirts, short and long sleeve', 'batik-atelier'), __('Shop men', 'batik-atelier'), $men_url],
            ['women', $women, __('Women', 'batik-atelier'), __('Tops and dresses', 'batik-atelier'), __('Shop women', 'batik-atelier'), $women_url],
        ];
        foreach ($tiles as [$key, $product, $name, $detail, $link, $url]) :
            ?>
            <div class="home-category home-category--<?php echo esc_attr($key); ?>">
                <div class="home-category__picture">
                    <?php echo batik_print($picture_of($product), ['sizes' => '(max-width: 959px) 90vw, 640px']); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped ?>
                    <span class="home-category__word" aria-hidden="true"><?php echo esc_html($name); ?></span>
                </div>
                <div class="wall-label">
                    <h2 class="wall-label__name"><?php echo esc_html($name); ?></h2>
                    <p class="wall-label__detail"><?php echo esc_html($detail); ?></p>
                </div>
                <a class="link home-category__link" href="<?php echo esc_url($url); ?>"><?php echo esc_html($link); ?></a>
            </div>
        <?php endforeach; ?>
        </div>
    </section>

    <section class="home-new" aria-labelledby="home-new-title">
        <div class="home-section-head">
            <h2 id="home-new-title"><?php esc_html_e('New this month', 'batik-atelier'); ?></h2>
            <a class="link" href="<?php echo esc_url(batik_shop_url()); ?>"><?php esc_html_e('See all pieces', 'batik-atelier'); ?></a>
        </div>
        <?php if ($newest) : ?>
            <ul class="home-new__list">
                <?php
                foreach ($newest as $product) :
                    $category = get_the_terms($product->get_id(), 'product_cat');
                    $category = is_array($category) ? $category[0]->name : '';
                    $price = batik_price_text($product);
                    $edition = batik_edition_text($product);
                    ?>
                    <li class="piece">
                        <a class="piece__picture" href="<?php echo esc_url($product->get_permalink()); ?>" tabindex="-1" aria-hidden="true">
                            <?php echo batik_print((int) $product->get_image_id(), ['class' => 'print--flat', 'size' => 'medium_large', 'sizes' => '(max-width: 959px) 45vw, 264px']); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped ?>
                        </a>
                        <div class="wall-label">
                            <h3 class="wall-label__name"><a href="<?php echo esc_url($product->get_permalink()); ?>"><?php echo esc_html($product->get_name()); ?></a></h3>
                            <?php if ($category !== '') : ?>
                                <p class="wall-label__detail">
                                    <?php
                                    /* translators: %s: category, such as Men */
                                    echo esc_html(sprintf(__('%s, cotton batik', 'batik-atelier'), $category));
                                    ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($price !== '' || $edition !== '') : ?>
                                <p class="wall-label__meta">
                                    <span class="wall-label__price"><?php echo esc_html($price); ?></span>
                                    <?php if ($edition !== '') : ?>
                                        <span class="wall-label__edition"><?php echo esc_html($edition); ?></span>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else : ?>
            <p class="home-empty"><?php esc_html_e('New pieces are on their way.', 'batik-atelier'); ?></p>
        <?php endif; ?>
    </section>

    <?php if ($dyes) : ?>
        <section class="home-dyes" aria-labelledby="home-dyes-title">
            <div class="home-dyes__inner">
                <div class="home-dyes__choose">
                    <h2 id="home-dyes-title"><?php esc_html_e('Choose by dye', 'batik-atelier'); ?></h2>
                    <p class="home-dyes__lede"><?php esc_html_e('Each colourway is a different bath. Pick one and see the pieces made in it.', 'batik-atelier'); ?></p>
                    <ul class="home-dyes__line">
                        <?php foreach ($dyes as $slug => $name) : ?>
                            <li>
                                <a class="strip strip--<?php echo esc_attr($slug); ?>" href="<?php echo esc_url(add_query_arg('filter_dye', $slug, batik_shop_url())); ?>">
                                    <span class="strip__body"><span class="strip__name"><?php echo esc_html($name); ?></span></span>
                                    <span class="screen-reader-text"><?php esc_html_e('See pieces in this dye', 'batik-atelier'); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php if (isset($dyes[$featured_dye])) : ?>
                    <div class="home-dyes__sample">
                        <?php echo batik_print($picture_of($dyed), ['sizes' => '(max-width: 959px) 90vw, 420px']); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped ?>
                        <div class="wall-label">
                            <p class="wall-label__name"><?php echo esc_html($dyes[$featured_dye]); ?></p>
                            <p class="wall-label__detail"><?php esc_html_e('Shirts and tops made in this dye', 'batik-atelier'); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="home-motif" aria-labelledby="home-motif-title">
        <div class="home-motif__inner">
        <?php
        echo batik_print($motif ? (int) get_post_thumbnail_id($motif) : 0, [ // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
            'class' => 'home-motif__plate',
            'sizes' => '(max-width: 959px) 90vw, 750px',
            'note' => __('The maker’s drawing goes here.', 'batik-atelier'),
        ]);
        ?>
        <div class="home-motif__text">
            <h2 id="home-motif-title"><?php esc_html_e('The hibiscus, line by line', 'batik-atelier'); ?></h2>
            <div class="home-motif__story">
                <?php
                echo $story !== ''
                    ? wpautop(wp_kses_post($story)) // phpcs:ignore WordPress.Security.EscapeOutput -- filtered by wp_kses_post
                    : '<p>' . esc_html__('The story of this motif is on its way. Draft, to confirm with the maker.', 'batik-atelier') . '</p>';
                ?>
            </div>
            <a class="link" href="<?php echo esc_url(batik_page_url('what-is-batik') . '#motif-dictionary'); ?>"><?php esc_html_e('Read the motif dictionary', 'batik-atelier'); ?></a>
        </div>
        </div>
    </section>

    <section class="home-popups" aria-labelledby="home-popups-title">
        <div class="home-popups__inner">
        <div class="home-popups__intro">
            <h2 id="home-popups-title"><?php esc_html_e('Find us at a mall near you', 'batik-atelier'); ?></h2>
            <p class="home-popups__note"><?php esc_html_e('Pop-up dates are set by the maker. Sample data below.', 'batik-atelier'); ?></p>
        </div>
        <div class="home-popups__dates">
            <?php if ($popups) : ?>
                <ul class="popup-list">
                    <?php
                    $marked = false;
                    foreach ($popups as $popup) :
                        $dated = $popup['start'] !== '';
                        $is_next = $dated && !$marked;
                        $marked = $marked || $is_next;
                        $classes = 'popup' . ($is_next ? ' popup--next' : '') . ($dated ? '' : ' popup--undated');
                        ?>
                        <li class="<?php echo esc_attr($classes); ?>">
                            <p class="popup__when">
                                <?php echo esc_html($dated ? batik_date_range($popup['start'], $popup['end']) : __('Dates to come', 'batik-atelier')); ?>
                                <?php if ($is_next) : ?>
                                    <span class="popup__next"><?php esc_html_e('Next', 'batik-atelier'); ?></span>
                                <?php endif; ?>
                            </p>
                            <?php // No space between these two: on phones they share a line as "venue, city". ?>
                            <p class="popup__venue"><?php echo esc_html($popup['title']); ?></p><p class="popup__city"><?php echo esc_html($popup['city']); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else : ?>
                <p class="home-empty"><?php esc_html_e('The next pop-up dates will be posted here soon.', 'batik-atelier'); ?></p>
            <?php endif; ?>
            <a class="link" href="<?php echo esc_url(batik_page_url('find-us')); ?>"><?php esc_html_e('See all pop-up dates', 'batik-atelier'); ?></a>
        </div>
        </div>
    </section>

</main>
<?php
get_footer();
