<?php
/**
 * Demo content for the AccessMate Playground demo.
 *
 * blueprint.json downloads the photos to /tmp/am-demo/<picsum id>.jpg, then
 * runs this file once. It builds a coffee shop site, Ember & Oak Coffee, with
 * deliberate accessibility problems on Home, Menu and Visit Us for AccessMate
 * to find, and clean About and Journal pages to compare against.
 */
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
wp_set_current_user( 1 ); // act as admin, so theme-linked records (styles, footer) are saved correctly
kses_remove_filters(); // keep the demo markup (forms, inline styles) exactly as written

// Pretty permalinks (/menu/, /journal/), with the rewrite rules rebuilt
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules();

// ── Clean slate ──────────────────────────────────────────────────────────────
foreach ( get_posts( [ 'post_type' => [ 'post', 'page' ], 'numberposts' => -1, 'post_status' => 'any' ] ) as $p ) {
    wp_delete_post( $p->ID, true );
}
wp_delete_comment( 1, true );

// ── Brand colours: Ollie "Orange", darkened to pass WCAG AA ─────────────────
$variation = json_decode( file_get_contents( get_stylesheet_directory() . '/styles/colors/orange.json' ), true );
foreach ( $variation['settings']['color']['palette'] as &$c ) {
    if ( 'primary' === $c['slug'] ) { $c['color'] = '#A63F17'; }
}
unset( $c );
$gs = WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme(), true );
wp_update_post( [
    'ID'           => $gs['ID'],
    'post_content' => wp_slash( wp_json_encode( [
        'version'                     => 3,
        'isGlobalStylesUserThemeJSON' => true,
        'settings'                    => $variation['settings'],
        'styles'                      => new stdClass(),
    ] ) ),
] );

// ── Media library ────────────────────────────────────────────────────────────
add_filter( 'intermediate_image_sizes_advanced', fn( $s ) => array_intersect_key( $s, array_flip( [ 'medium', 'medium_large' ] ) ) );
$img = [];
foreach ( json_decode( '{"42": ["Cafe interior", "Long wooden table in a sunlit cafe with a cup of coffee"], "431": ["Latte art", "Cappuccino with a leaf pattern in the foam on a wooden table"], "425": ["Coffee beans", "Roasted coffee beans scattered on a light surface"], "30": ["Mug", "Red vintage mug on a wooden table in warm light"], "63": ["Coffee on red", ""], "225": ["Tea press", "Glass tea press beside a vase of yellow flowers"], "312": ["Honey", "Honey dripping from a wooden dipper into a cup"], "429": ["Raspberries", ""], "437": ["Street cafe", "Red-brick corner building with a busy street cafe"], "7": ["Workshop", "People sharing notes over coffee at a wooden table"], "192": ["Window seats", "Silhouettes of guests at the big cafe windows"], "292": ["Kitchen", "Fresh herbs, onion and peppercorns on a chopping board"], "365": ["Tea cup", "Steaming cup of tea on a saucer"], "163": ["Terrace", "Leafy cafe terrace with tables and potted plants"]}', true ) as $id => [ $title, $alt ] ) {
    $up  = wp_upload_bits( "ember-oak-$id.jpg", null, file_get_contents( "/tmp/am-demo/$id.jpg" ) );
    $att = wp_insert_attachment( [ 'post_mime_type' => 'image/jpeg', 'post_title' => $title, 'post_status' => 'inherit' ], $up['file'] );
    $meta = wp_generate_attachment_metadata( $att, $up['file'] );
    if ( empty( $meta['width'] ) ) { // no image library: record the known size
        $meta = [ 'width' => 1200, 'height' => 800, 'file' => _wp_relative_upload_path( $up['file'] ), 'sizes' => [] ];
    }
    wp_update_attachment_metadata( $att, $meta );
    if ( $alt ) { update_post_meta( $att, '_wp_attachment_image_alt', $alt ); }
    $img[ $id ] = [ 'id' => $att, 'url' => wp_get_attachment_url( $att ), 'alt' => $alt ];
}
$u = fn( $k ) => $img[ $k ]['url'];
$figure = fn( $k, $alt = null ) => sprintf(
    '<!-- wp:image {"id":%1$d,"sizeSlug":"large","style":{"border":{"radius":"12px"}}} --><figure class="wp-block-image size-large has-custom-border"><img src="%2$s" alt="%3$s" class="wp-image-%1$d" style="border-radius:12px"/></figure><!-- /wp:image -->',
    $img[ $k ]['id'], $img[ $k ]['url'], esc_attr( $alt ?? $img[ $k ]['alt'] )
);

// ── Categories ───────────────────────────────────────────────────────────────
$cat = [];
foreach ( [ 'Brewing Guides', 'Cafe News', 'Recipes' ] as $name ) {
    $cat[ $name ] = wp_insert_term( $name, 'category' )['term_id'];
}

// ── Posts ────────────────────────────────────────────────────────────────────
$p = fn( $t ) => "<!-- wp:paragraph --><p>$t</p><!-- /wp:paragraph -->";
$h = fn( $t, $l = 2 ) => "<!-- wp:heading" . ( 2 === $l ? '' : " {\"level\":$l}" ) . " --><h$l class=\"wp-block-heading\">$t</h$l><!-- /wp:heading -->";
$list = fn( array $items, $ordered = false ) => ( $ordered ? '<!-- wp:list {"ordered":true} --><ol class="wp-block-list">' : '<!-- wp:list --><ul class="wp-block-list">' )
    . implode( '', array_map( fn( $i ) => "<!-- wp:list-item --><li>$i</li><!-- /wp:list-item -->", $items ) )
    . ( $ordered ? '</ol><!-- /wp:list -->' : '</ul><!-- /wp:list -->' );

$posts = [
  [ 'How to brew a better pour-over at home', 'Brewing Guides', 30, 12,
    $p( 'A great pour-over needs only four things: fresh beans, a burr grinder, a gooseneck kettle and a little patience. Here is the recipe our baristas use every morning.' )
    . $h( 'What you need' ) . $list( [ '15 g of medium-fine ground coffee', '250 g of water just off the boil (93 °C)', 'A paper filter, rinsed with hot water', 'A scale and a timer' ] )
    . $h( 'The method' ) . $list( [ 'Bloom: pour 40 g of water and wait 40 seconds.', 'Pour slowly in circles up to 150 g.', 'Top up to 250 g by the 1:45 mark.', 'Let it drain. Aim for a total time of about 3 minutes.' ], true )
    . $p( 'Too bitter? Grind a little coarser. Too sour? Go finer. Change one thing at a time.' ) ],
  [ 'Our new autumn menu is here', 'Cafe News', 63, 10,
    $p( 'Spiced pear, toasted pecan and a maple cortado that already has a fan club. The autumn menu lands in all our cafes this week.' )
    . "<!-- wp:html --><img src=\"{$u(429)}\" width=\"800\"><!-- /wp:html -->"
    . $p( 'Our raspberry scones are back too, alongside a new dairy-free hot chocolate. <a href="#">Read more</a>' ) ],
  [ 'Latte art for beginners: five patterns to try', 'Brewing Guides', 431, 9,
    $p( 'Latte art is mostly milk texture. Get silky, glossy microfoam and the patterns come much more easily.' )
    . $h( 'Start with the heart' ) . $p( 'Pour from high to mix, then drop the jug close to the surface and push forward. Finish by lifting and cutting through.' )
    . $h( 'Then try the tulip and the rosetta' ) . $p( 'Stack two or three small hearts for a tulip. For a rosetta, wiggle the jug gently as you pull back.' ) ],
  [ 'Why we roast in small batches', 'Cafe News', 425, 7,
    $p( 'Every bean we serve is roasted in our own 12 kg roaster, never more than a week before it reaches your cup.' )
    . $figure( 7 )
    . $p( 'Small batches let us roast each origin to its own profile: lighter for our floral Ethiopian, darker for the chocolatey Brazilian in our house blend.' ) ],
  [ 'A beginner’s guide to loose-leaf tea', 'Brewing Guides', 225, 6,
    $p( 'Not a coffee person? Our tea shelf has grown to 24 loose-leaf teas. Here is how to get the best from them.' )
    . $h( 'Water temperature matters', 3 ) . $list( [ 'Green tea: 80 °C for 2 minutes', 'Black tea: 95 °C for 3–4 minutes', 'Herbal: just off the boil for 5 minutes' ] ) ],
  [ 'Recipe: honey cardamom latte', 'Recipes', 312, 5,
    $p( 'Our most requested drink, ready to make at home.' )
    . $list( [ 'Warm 1 tsp honey with a pinch of ground cardamom.', 'Add a double shot of espresso and stir.', 'Top with 180 ml of steamed milk.' ], true ) ],
  [ 'Recipe: raspberry and white chocolate scones', 'Recipes', 429, 4,
    $p( 'Crumbly, buttery and best eaten warm. Makes eight.' )
    . $list( [ '350 g self-raising flour', '85 g cold butter, cubed', '3 tbsp caster sugar', '175 ml milk', '100 g raspberries and 50 g white chocolate chips' ] )
    . $p( 'Bake at 220 °C for 12 minutes, until risen and golden.' ) ],
  [ 'Find us at the Saturday street market', 'Cafe News', 437, 3,
    $p( 'From this weekend our coffee cart is at the Old Town street market every Saturday, 8am to 1pm.' )
    . "<!-- wp:html --><p>Map and directions <a href=\"#\">here</a>.</p><!-- /wp:html -->" ],
  [ 'Free coffee workshops, first Sunday of the month', 'Cafe News', 7, 1,
    $p( 'Learn to dial in espresso, steam milk and taste coffee like a pro. Sessions are free, but places are limited to eight people.' )
    . $p( 'Ask at the counter to book your place.' ) ],
];
foreach ( $posts as [ $title, $c, $thumb, $days, $content ] ) {
    $id = wp_insert_post( [
        'post_title'    => $title,
        'post_content'  => $content,
        'post_status'   => 'publish',
        'post_category' => [ $cat[ $c ] ],
        'post_date'     => gmdate( 'Y-m-d H:i:s', strtotime( "-$days days" ) ),
    ] );
    set_post_thumbnail( $id, $img[ $thumb ]['id'] );
}

// ── Pages ────────────────────────────────────────────────────────────────────
$home = <<<HTML
<!-- wp:cover {"url":"{$u(42)}","id":{$img[42]['id']},"dimRatio":60,"overlayColor":"main","minHeight":620,"align":"full"} -->
<div class="wp-block-cover alignfull" style="min-height:620px"><span aria-hidden="true" class="wp-block-cover__background has-main-background-color has-background-dim-60 has-background-dim"></span><img class="wp-block-cover__image-background wp-image-{$img[42]['id']}" alt="" src="{$u(42)}" data-object-fit="cover"/><div class="wp-block-cover__inner-container">
<!-- wp:heading {"level":1,"textAlign":"center","textColor":"base","fontSize":"xx-large"} --><h1 class="wp-block-heading has-text-align-center has-base-color has-text-color has-xx-large-font-size">Small-batch coffee, roasted down the road</h1><!-- /wp:heading -->
<!-- wp:paragraph {"align":"center","textColor":"base"} --><p class="has-text-align-center has-base-color has-text-color">Ember &amp; Oak has been pouring honest coffee in the Old Town since 2014.</p><!-- /wp:paragraph -->
<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/menu/">See the menu</a></div><!-- /wp:button --></div><!-- /wp:buttons -->
</div></div>
<!-- /wp:cover -->

<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|xx-large","bottom":"var:preset|spacing|x-large"}}}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--xx-large);padding-bottom:var(--wp--preset--spacing--x-large)">
<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">What we do best</h2><!-- /wp:heading -->
<!-- wp:html -->
<p style="color:#c9bcb6;text-align:center">Three things we would happily talk about all day.</p>
<!-- /wp:html -->
<!-- wp:columns {"align":"wide"} --><div class="wp-block-columns alignwide">
<!-- wp:column --><div class="wp-block-column">
<!-- wp:html --><img src="{$u(425)}" style="width:100%;border-radius:12px;aspect-ratio:3/2;object-fit:cover"><!-- /wp:html -->
<!-- wp:heading {"level":4} --><h4 class="wp-block-heading">Our roastery</h4><!-- /wp:heading -->
<!-- wp:paragraph --><p>Single origins and our house blend, roasted every Tuesday and Friday. <a href="/journal/">Read more</a></p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
<!-- wp:column --><div class="wp-block-column">
{$figure(225)}
<!-- wp:heading {"level":4} --><h4 class="wp-block-heading">Loose-leaf tea</h4><!-- /wp:heading -->
<!-- wp:paragraph --><p>Twenty-four teas, from smoky lapsang to a bright Japanese sencha. <a href="/journal/">Read more</a></p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
<!-- wp:column --><div class="wp-block-column">
{$figure(7)}
<!-- wp:heading {"level":4} --><h4 class="wp-block-heading">Free workshops</h4><!-- /wp:heading -->
<!-- wp:paragraph --><p>Espresso, milk and tasting classes on the first Sunday of each month. <a href="/journal/">Read more</a></p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
</div><!-- /wp:columns -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","backgroundColor":"tertiary","style":{"spacing":{"padding":{"top":"var:preset|spacing|x-large","bottom":"var:preset|spacing|x-large"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-tertiary-background-color has-background" style="padding-top:var(--wp--preset--spacing--x-large);padding-bottom:var(--wp--preset--spacing--x-large)">
<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">From the journal</h2><!-- /wp:heading -->
<!-- wp:latest-posts {"postsToShow":3,"displayPostDate":true,"postLayout":"grid","columns":3,"displayFeaturedImage":true,"featuredImageSizeSlug":"medium_large","align":"wide"} /-->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|x-large","bottom":"var:preset|spacing|x-large"}}}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--x-large);padding-bottom:var(--wp--preset--spacing--x-large)">
<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">Get the weekly brew</h2><!-- /wp:heading -->
<!-- wp:html -->
<form style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
  <input type="email" placeholder="you@example.com" style="padding:12px 16px;border:1px solid #e7deda;border-radius:8px;min-width:280px">
  <button type="submit" style="padding:12px 20px;border:0;border-radius:8px;background:#A63F17;color:#fff"><span class="dashicons dashicons-arrow-right-alt"></span></button>
</form>
<!-- /wp:html -->
</div>
<!-- /wp:group -->
HTML;

$menu = <<<HTML
<!-- wp:paragraph {"fontSize":"medium"} --><p class="has-medium-font-size">Everything is made to order with our house blend, or swap in the guest single origin for 50p.</p><!-- /wp:paragraph -->
{$figure(365)}
<!-- wp:heading --><h2 class="wp-block-heading">Coffee</h2><!-- /wp:heading -->
<!-- wp:html -->
<table style="width:100%;border-collapse:collapse">
  <tr><td>Espresso</td><td style="color:#c9bcb6">£2.40</td></tr>
  <tr><td>Flat white</td><td style="color:#c9bcb6">£3.40</td></tr>
  <tr><td>Honey cardamom latte</td><td style="color:#c9bcb6">£3.90</td></tr>
  <tr><td>Maple cortado</td><td style="color:#c9bcb6">£3.60</td></tr>
</table>
<!-- /wp:html -->
<!-- wp:heading --><h2 class="wp-block-heading">Tea</h2><!-- /wp:heading -->
<!-- wp:table --><figure class="wp-block-table"><table><thead><tr><th>Tea</th><th>Price</th></tr></thead><tbody><tr><td>English breakfast</td><td>£2.60</td></tr><tr><td>Jasmine green</td><td>£2.80</td></tr><tr><td>Fresh mint</td><td>£2.80</td></tr></tbody></table></figure><!-- /wp:table -->
<!-- wp:heading --><h2 class="wp-block-heading">Bakes</h2><!-- /wp:heading -->
<!-- wp:html --><figure class="wp-block-image"><img src="{$u(429)}" style="border-radius:12px"></figure><!-- /wp:html -->
{$list( [ 'Raspberry and white chocolate scone, £3.20', 'Cinnamon bun, £3.40', 'Banana bread (vegan), £3.00' ] )}
HTML;

$about = <<<HTML
<!-- wp:paragraph {"fontSize":"medium"} --><p class="has-medium-font-size">Ember &amp; Oak started as a coffee cart in 2014. Today we run two cafes, a roastery and a very busy dishwasher.</p><!-- /wp:paragraph -->
{$figure(192)}
<!-- wp:heading --><h2 class="wp-block-heading">What we believe</h2><!-- /wp:heading -->
{$list( [ 'Coffee should be traceable to the farm it came from.', 'Everyone is welcome, and every space should be easy to use.', 'Good food is simple food, cooked from scratch.' ] )}
<!-- wp:heading --><h2 class="wp-block-heading">Our kitchen</h2><!-- /wp:heading -->
<!-- wp:media-text {"mediaId":{$img[292]['id']},"mediaType":"image"} --><div class="wp-block-media-text is-stacked-on-mobile"><figure class="wp-block-media-text__media"><img src="{$u(292)}" alt="{$img[292]['alt']}" class="wp-image-{$img[292]['id']} size-full"/></figure><div class="wp-block-media-text__content">
<!-- wp:paragraph --><p>Our bakers start at 5am. Everything on the counter is made here, from scratch, that morning.</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><a href="/visit-us/">Find opening times and directions to our cafes</a>.</p><!-- /wp:paragraph -->
</div></div><!-- /wp:media-text -->
HTML;

$visit = <<<HTML
{$figure(163)}
<!-- wp:columns --><div class="wp-block-columns">
<!-- wp:column --><div class="wp-block-column">
<!-- wp:heading --><h2 class="wp-block-heading">Opening hours</h2><!-- /wp:heading -->
<!-- wp:html -->
<table><tr><td>Monday to Friday</td><td>7am – 6pm</td></tr><tr><td>Saturday</td><td>8am – 5pm</td></tr><tr><td>Sunday</td><td>9am – 3pm</td></tr></table>
<!-- /wp:html -->
<!-- wp:paragraph --><p>12 Market Street, Old Town</p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
<!-- wp:column --><div class="wp-block-column">
<!-- wp:heading --><h2 class="wp-block-heading">Send us a message</h2><!-- /wp:heading -->
<!-- wp:html -->
<form style="display:grid;gap:12px">
  <input type="text" placeholder="Your name" style="padding:12px;border:1px solid #e7deda;border-radius:8px">
  <input type="email" placeholder="Email address" style="padding:12px;border:1px solid #e7deda;border-radius:8px">
  <select style="padding:12px;border:1px solid #e7deda;border-radius:8px"><option>What is it about?</option><option>Catering</option><option>Workshops</option><option>Something else</option></select>
  <textarea rows="4" style="padding:12px;border:1px solid #e7deda;border-radius:8px"></textarea>
  <div onclick="alert('Thanks!')" style="background:#FFB281;color:#fff;padding:12px;border-radius:8px;text-align:center;cursor:pointer">Send message</div>
</form>
<!-- /wp:html -->
</div><!-- /wp:column -->
</div><!-- /wp:columns -->
<!-- wp:html -->
<iframe src="https://www.openstreetmap.org/export/embed.html?bbox=-0.135%2C51.508%2C-0.120%2C51.515&amp;layer=mapnik" style="width:100%;height:320px;border:0;border-radius:12px"></iframe>
<!-- /wp:html -->
HTML;

$ids = [];
foreach ( [
    'home'     => [ 'Home', $home, 'page-no-title' ],
    'menu'     => [ 'Menu', $menu, '' ],
    'about'    => [ 'About', $about, '' ],
    'journal'  => [ 'Journal', '', '' ],
    'visit-us' => [ 'Visit Us', $visit, '' ],
] as $slug => [ $title, $content, $tpl ] ) {
    $ids[ $slug ] = wp_insert_post( [
        'post_title' => $title, 'post_name' => $slug, 'post_content' => $content,
        'post_status' => 'publish', 'post_type' => 'page', 'page_template' => $tpl,
    ] );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );
update_option( 'page_for_posts', $ids['journal'] );

// ── Header navigation ────────────────────────────────────────────────────────
$nav = '';
foreach ( [ 'menu' => 'Menu', 'about' => 'About', 'journal' => 'Journal', 'visit-us' => 'Visit Us' ] as $slug => $label ) {
    $nav .= sprintf( '<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s","kind":"post-type"} /-->', $label, $ids[ $slug ], get_permalink( $ids[ $slug ] ) );
}
wp_insert_post( [ 'post_type' => 'wp_navigation', 'post_title' => 'Header', 'post_status' => 'publish', 'post_content' => $nav ] );

// ── Footer: replace Ollie's placeholder footer ───────────────────────────────
$footer = <<<HTML
<!-- wp:group {"align":"full","backgroundColor":"main","textColor":"base","style":{"spacing":{"padding":{"top":"var:preset|spacing|x-large","bottom":"var:preset|spacing|large","left":"var:preset|spacing|medium","right":"var:preset|spacing|medium"}},"elements":{"link":{"color":{"text":"var:preset|color|base"}}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-base-color has-main-background-color has-text-color has-background has-link-color" style="padding-top:var(--wp--preset--spacing--x-large);padding-right:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--large);padding-left:var(--wp--preset--spacing--medium)">
<!-- wp:columns {"align":"wide"} --><div class="wp-block-columns alignwide">
<!-- wp:column {"width":"40%"} --><div class="wp-block-column" style="flex-basis:40%">
<!-- wp:site-title {"level":0,"fontSize":"medium"} /-->
<!-- wp:paragraph --><p>Small-batch coffee, roasted down the road. A demo site for the AccessMate accessibility plugin.</p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
<!-- wp:column --><div class="wp-block-column">
<!-- wp:heading {"level":2,"fontSize":"base"} --><h2 class="wp-block-heading has-base-font-size">Find us</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>12 Market Street, Old Town<br>Mon–Fri 7am–6pm · Sat 8am–5pm · Sun 9am–3pm</p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
<!-- wp:column --><div class="wp-block-column">
<!-- wp:heading {"level":2,"fontSize":"base"} --><h2 class="wp-block-heading has-base-font-size">Explore</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p><a href="/menu/">Menu</a><br><a href="/journal/">Journal</a><br><a href="/visit-us/">Visit us</a></p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
</div><!-- /wp:columns -->
<!-- wp:paragraph {"align":"wide","fontSize":"small"} --><p class="alignwide has-small-font-size">© 2026 Ember &amp; Oak Coffee (a fictional cafe)</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
HTML;
$fid = wp_insert_post( [ 'post_type' => 'wp_template_part', 'post_name' => 'footer', 'post_title' => 'Footer', 'post_status' => 'publish', 'post_content' => $footer ] );
wp_set_object_terms( $fid, get_stylesheet(), 'wp_theme' );
wp_set_object_terms( $fid, 'footer', 'wp_template_part_area' );

// ── AccessMate: switch on the visitor accessibility widget ───────────────────
// Bottom-left, so the front-end scan panel (which slides in from the right)
// never covers it. Brand colour passes WCAG AA against the white icon.
update_option( 'accessmate_widget_config', [
	'enabled'           => true,
	'color'             => '#A63F17',
	'position'          => 'bottom-left',
	'button_size'       => 'medium',
	'features'          => [ 'font', 'contrast', 'dyslexia', 'grayscale', 'reading-guide', 'animations', 'line-height', 'cursor', 'links', 'screen-mask' ],
	'hide_powered_by'   => false,
	'offset_vertical'   => 20,
	'offset_horizontal' => 20,
] );
