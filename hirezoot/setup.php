<?php
/**
 * Demo content for the HireZoot (WP Job Openings) Playground demo.
 *
 * blueprint.json downloads the photos to /tmp/demo-images/<picsum id>.jpg,
 * then runs this file once. It builds a careers site for a fictional
 * company, Brightline Studio: jobs, applications with résumés, pages,
 * blog posts and the theme's colours.
 */

require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

wp_set_current_user( 1 ); // act as admin, so theme-linked records (styles, footer) are saved correctly
kses_remove_filters();

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );

// ── Clean slate ──────────────────────────────────────────────────────────────
foreach ( get_posts( [ 'post_type' => [ 'post', 'page' ], 'numberposts' => -1, 'post_status' => 'any' ] ) as $p ) {
	wp_delete_post( $p->ID, true );
}
wp_delete_comment( 1, true );

// ── Theme colours: Ollie "Green" (its brand colour passes WCAG AA on white) ──
$variation = json_decode( file_get_contents( get_stylesheet_directory() . '/styles/colors/green.json' ), true );
$gs        = WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme(), true );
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
$images = [
	192 => [ 'Studio floor', 'Silhouettes of the team working by tall studio windows' ],
	3   => [ 'Pairing', 'Two people pairing at a laptop, one holding a phone' ],
	60  => [ 'Workspace', 'Tidy desk with a keyboard, tablet, notebook and phone' ],
	7   => [ 'Planning', 'Colleagues taking notes over coffee at a wooden table' ],
	1   => [ 'Focus time', 'Person working on a laptop at a wooden desk' ],
	201 => [ 'Desk', 'Laptop and glasses on a sunlit wooden desk' ],
	445 => [ 'Home office', 'Laptop on a desk by a bright window' ],
	180 => [ 'Notebook', 'Open laptop and a notebook with a pen' ],
];
add_filter( 'intermediate_image_sizes_advanced', fn( $s ) => array_intersect_key( $s, array_flip( [ 'medium', 'medium_large' ] ) ) );
$img = [];
foreach ( $images as $id => [ $title, $alt ] ) {
	$up   = wp_upload_bits( "brightline-$id.jpg", null, file_get_contents( "/tmp/demo-images/$id.jpg" ) );
	$att  = wp_insert_attachment( [ 'post_mime_type' => 'image/jpeg', 'post_title' => $title, 'post_status' => 'inherit' ], $up['file'] );
	$meta = wp_generate_attachment_metadata( $att, $up['file'] );
	if ( empty( $meta['width'] ) ) { // no image library: record the known size
		$meta = [ 'width' => 1200, 'height' => 800, 'file' => _wp_relative_upload_path( $up['file'] ), 'sizes' => [] ];
	}
	wp_update_attachment_metadata( $att, $meta );
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	$img[ $id ] = [ 'id' => $att, 'url' => wp_get_attachment_url( $att ), 'alt' => $alt ];
}
$figure = fn( $k ) => sprintf(
	'<!-- wp:image {"id":%1$d,"sizeSlug":"large","style":{"border":{"radius":"12px"}}} --><figure class="wp-block-image size-large has-custom-border"><img src="%2$s" alt="%3$s" class="wp-image-%1$d" style="border-radius:12px"/></figure><!-- /wp:image -->',
	$img[ $k ]['id'], $img[ $k ]['url'], esc_attr( $img[ $k ]['alt'] )
);

// ── Block helpers ────────────────────────────────────────────────────────────
$p    = fn( $t ) => "<!-- wp:paragraph --><p>$t</p><!-- /wp:paragraph -->";
$h    = fn( $t, $l = 2 ) => '<!-- wp:heading' . ( 2 === $l ? '' : " {\"level\":$l}" ) . " --><h$l class=\"wp-block-heading\">$t</h$l><!-- /wp:heading -->";
$list = fn( array $items ) => '<!-- wp:list --><ul class="wp-block-list">'
	. implode( '', array_map( fn( $i ) => "<!-- wp:list-item --><li>$i</li><!-- /wp:list-item -->", $items ) )
	. '</ul><!-- /wp:list -->';

// ── HireZoot settings (what its Setup screen would save) ─────────────────────
update_option( 'awsm_job_company_name', 'Brightline Studio' );
foreach ( [ 'awsm_hr_email_address', 'awsm_jobs_hr_notification', 'awsm_jobs_admin_to_notification' ] as $opt ) {
	update_option( $opt, 'careers@example.com' );
}
update_option( 'awsm_jobs_plugin_version', AWSM_JOBS_PLUGIN_VERSION );
delete_transient( '_awsm_activation_redirect' ); // skip the setup wizard

// ── Jobs ─────────────────────────────────────────────────────────────────────
$about_us = $p( 'Brightline Studio is a 60-person product studio. We design and build web and mobile products for healthcare, education and climate organisations, and we care as much about how we work as what we ship.' );
$benefits = $h( 'What we offer' ) . $list( [
	'Flexible hours and a remote-friendly team across four time zones',
	'25 days of paid leave, plus your birthday off',
	'A yearly learning budget for courses, books and conferences',
	'Private health cover for you and your family',
	'A new laptop and a home-office allowance',
] );
$job = fn( $intro, array $do, array $need ) => $h( 'About the role' ) . $p( $intro )
	. $h( 'What you will do' ) . $list( $do )
	. $h( 'What we are looking for' ) . $list( $need )
	. $benefits . $h( 'About Brightline' ) . $about_us;

$jobs = [
	[ 'Senior Frontend Engineer', 'Engineering', 'Full Time', 'Remote', 2, 412, $job(
		'Lead the frontend of our client products, from design system to production. You will work closely with designers and set the bar for performance and accessibility.',
		[ 'Build fast, accessible interfaces in React and TypeScript', 'Own and grow our shared design system', 'Review code and mentor two mid-level engineers' ],
		[ '5+ years building production web apps', 'Deep knowledge of HTML, CSS and accessibility (WCAG 2.2)', 'Experience with testing tools such as Playwright or Cypress' ]
	) ],
	[ 'Backend Engineer (PHP)', 'Engineering', 'Full Time', 'Bengaluru', 4, 287, $job(
		'Design and run the APIs behind our products. Most of our backend is modern PHP and WordPress, with some Node services.',
		[ 'Build and maintain REST APIs and background jobs', 'Improve database performance and reliability', 'Work with frontend engineers on new features end to end' ],
		[ '3+ years of professional PHP experience', 'Comfortable with MySQL, caching and queues', 'WordPress plugin development is a plus' ]
	) ],
	[ 'Product Designer', 'Design', 'Full Time', 'London', 6, 356, $job(
		'Shape products from first sketch to shipped feature. You will run workshops with clients and turn messy problems into clear, simple flows.',
		[ 'Design end-to-end flows for web and mobile', 'Prototype and test ideas with real users', 'Contribute to our design system in Figma' ],
		[ 'A portfolio that shows your process, not just final screens', '3+ years of product design experience', 'Confidence presenting work to clients' ]
	) ],
	[ 'UX Researcher (Contract)', 'Design', 'Freelance', 'Remote', 8, 198, $job(
		'A three-month contract to lead discovery research for a new patient-booking product.',
		[ 'Plan and run interviews and usability tests', 'Turn findings into clear, actionable insights', 'Share research with designers and the client team' ],
		[ 'Experience researching with people who use assistive technology', 'Strong writing and synthesis skills', 'Available to start within four weeks' ]
	) ],
	[ 'Content Marketing Manager', 'Marketing', 'Full Time', 'Berlin', 9, 231, $job(
		'Tell the story of our work. You will own our blog, case studies and newsletter, and help the team share what we learn.',
		[ 'Plan and write case studies with project teams', 'Run our monthly newsletter and blog', 'Measure what works and improve it' ],
		[ '4+ years in content or B2B marketing', 'A clear, friendly writing style', 'Basic SEO and analytics knowledge' ]
	) ],
	[ 'Social Media Coordinator', 'Marketing', 'Part Time', 'Remote', 11, 143, $job(
		'Twenty hours a week sharing our work and culture on LinkedIn, Instagram and Mastodon.',
		[ 'Plan and schedule posts each week', 'Create simple graphics and short videos', 'Reply to comments and messages' ],
		[ '1+ year managing brand social accounts', 'An eye for design and a good sense of humour', 'Comfortable with Canva or Figma' ]
	) ],
	[ 'Customer Success Specialist', 'Customer Success', 'Full Time', 'New York', 13, 176, $job(
		'Be the friendly expert our clients call. You will help them launch, train their teams and keep projects on track.',
		[ 'Onboard new clients and run training sessions', 'Answer questions and solve problems quickly', 'Share client feedback with product teams' ],
		[ '2+ years in customer success or account management', 'Calm, clear communication', 'Experience with a help desk tool such as Zendesk' ]
	) ],
	[ 'QA Engineer', 'Engineering', 'Full Time', 'Bengaluru', 15, 164, $job(
		'Help us ship with confidence. You will build our automated tests and make quality part of every sprint.',
		[ 'Write and maintain end-to-end and API tests', 'Test new features, including with screen readers', 'Improve our CI pipeline' ],
		[ '2+ years in QA or test automation', 'Experience with Playwright, Cypress or Selenium', 'A sharp eye for detail' ]
	) ],
	[ 'People Operations Lead', 'Operations', 'Full Time', 'London', 18, 121, $job(
		'Look after the people who make Brightline work, from hiring and onboarding to growth and wellbeing.',
		[ 'Run hiring and onboarding across all teams', 'Own HR policies, payroll and benefits', 'Plan our twice-yearly team retreats' ],
		[ '5+ years in HR or people operations', 'Experience with remote and international teams', 'Knowledge of UK employment law' ]
	) ],
	[ 'Engineering Intern', 'Engineering', 'Internship', 'Remote', 21, 389, $job(
		'A paid, six-month internship for students or career changers. You will pair with a senior engineer and ship real features.',
		[ 'Work on real client projects with a mentor', 'Learn our tools, testing and code review', 'Present a project to the whole studio at the end' ],
		[ 'Some experience with HTML, CSS and JavaScript', 'Curiosity and a willingness to ask questions', 'Available for six months, 4 or 5 days a week' ]
	) ],
];
$job_ids = [];
foreach ( $jobs as [ $title, $category, $type, $location, $days, $views, $content ] ) {
	$id = wp_insert_post( [
		'post_type'    => 'awsm_job_openings',
		'post_title'   => $title,
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_date'    => gmdate( 'Y-m-d H:i:s', strtotime( "-$days days" ) ),
	] );
	wp_set_object_terms( $id, $category, 'job-category' );
	wp_set_object_terms( $id, $type, 'job-type' );
	wp_set_object_terms( $id, $location, 'job-location' );
	update_post_meta( $id, 'awsm_views_count', $views );
	$job_ids[] = $id;
}

// ── Applications, each with a one-page PDF résumé ────────────────────────────
function brightline_demo_pdf( string $name, string $role ): string {
	[ $name, $role ] = str_replace( [ '\\', '(', ')' ], [ '\\\\', '\\(', '\\)' ], [ $name, $role ] ); // PDF string escaping
	$text   ="BT /F1 22 Tf 72 720 Td ($name) Tj /F1 12 Tf 0 -28 Td (Applying for: $role) Tj 0 -20 Td (Demo resume generated for the HireZoot live demo.) Tj ET";
	$objs   = [
		'<< /Type /Catalog /Pages 2 0 R >>',
		'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
		'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
		'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
		'<< /Length ' . strlen( $text ) . " >>\nstream\n$text\nendstream",
	];
	$pdf     = "%PDF-1.4\n";
	$offsets = [];
	foreach ( $objs as $i => $obj ) {
		$offsets[] = strlen( $pdf );
		$pdf      .= ( $i + 1 ) . " 0 obj\n$obj\nendobj\n";
	}
	$xref = strlen( $pdf );
	$pdf .= "xref\n0 " . ( count( $objs ) + 1 ) . "\n0000000000 65535 f \n";
	foreach ( $offsets as $o ) {
		$pdf .= sprintf( "%010d 00000 n \n", $o );
	}
	return $pdf . 'trailer << /Size ' . ( count( $objs ) + 1 ) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
}

$applicants = [
	// [ name, job index, days ago, viewed ]
	[ 'Priya Raman', 0, 1, false ], [ 'Daniel Okafor', 0, 1, false ], [ 'Mei Lin', 0, 2, true ],
	[ 'Arjun Nair', 1, 3, true ], [ 'Sofia Rossi', 2, 2, false ], [ 'Tom Becker', 2, 5, true ],
	[ 'Hannah Clarke', 3, 4, true ], [ 'Lukas Weber', 4, 6, true ], [ 'Amara Mensah', 5, 3, false ],
	[ 'Jordan Ellis', 6, 7, true ], [ 'Kavya Menon', 7, 8, true ], [ 'Oliver Grant', 8, 10, true ],
	[ 'Ana Torres', 9, 1, false ], [ 'Ravi Shankar', 9, 2, false ], [ 'Emily Novak', 9, 12, true ],
];
$upload = wp_upload_dir();
$dir    = trailingslashit( $upload['basedir'] ) . AWSM_JOBS_UPLOAD_DIR_NAME;
wp_mkdir_p( $dir );
foreach ( $applicants as $n => [ $name, $j, $days, $viewed ] ) {
	$job_id = $job_ids[ $j ];
	$role   = get_the_title( $job_id );
	$date   = gmdate( 'Y-m-d H:i:s', strtotime( "-$days days -" . ( $n * 37 ) . ' minutes' ) );
	$app_id = wp_insert_post( [
		'post_type'      => 'awsm_job_application',
		'post_title'     => $name,
		'post_status'    => 'publish',
		'post_parent'    => $job_id,
		'comment_status' => 'closed',
		'post_date'      => $date,
	] );
	$slug = sanitize_title( $name );
	$file = "$dir/$slug-" . wp_generate_password( 8, false ) . '.pdf';
	file_put_contents( $file, brightline_demo_pdf( $name, $role ) );
	$att = wp_insert_attachment( [
		'post_title'     => $name,
		'post_status'    => 'publish',
		'post_mime_type' => 'application/pdf',
		'guid'           => trailingslashit( $upload['baseurl'] ) . AWSM_JOBS_UPLOAD_DIR_NAME . '/' . basename( $file ),
	], $file, $app_id );
	update_post_meta( $att, 'awsm_actual_file_name', "$slug-resume.pdf" );

	$first = strtolower( strtok( $name, ' ' ) );
	foreach ( [
		'awsm_job_id'               => $job_id,
		'awsm_apply_for'            => $role,
		'awsm_applicant_ip'         => '203.0.113.' . ( 10 + $n ),
		'awsm_applicant_name'       => $name,
		'awsm_applicant_email'      => "$first@example.com",
		'awsm_applicant_phone'      => '+1 555 01' . str_pad( (string) ( 10 + $n ), 2, '0', STR_PAD_LEFT ),
		'awsm_applicant_letter'     => "Hi Brightline team,\n\nI'm excited to apply for the $role role. I've followed your work for a while and love how much care you put into accessibility and craft. I'd welcome the chance to talk.\n\nBest wishes,\n$name",
		'awsm_attachment_id'        => $att,
		'awsm_agree_privacy_policy' => 'agree',
		'awsm_application_viewed'   => $viewed ? '1' : '0',
	] as $key => $value ) {
		update_post_meta( $app_id, $key, $value );
	}
}

// ── Blog posts ───────────────────────────────────────────────────────────────
wp_update_term( (int) get_option( 'default_category' ), 'category', [ 'name' => 'Life at Brightline', 'slug' => 'life-at-brightline' ] );
$posts = [
	[ 'How we run a four-day hiring process', 1, 4,
		$p( 'Long hiring processes lose great people. Ours takes four working days from first call to offer, and every candidate gets written feedback.' )
		. $h( 'The steps' ) . $list( [ 'Day 1: a 30-minute chat with the hiring manager', 'Day 2: a short, paid take-home task', 'Day 3: a pairing session with two future teammates', 'Day 4: a decision and a call, whatever the outcome' ] ) ],
	[ 'What our engineering interns built this year', 445, 12,
		$p( 'Our six interns shipped 41 pull requests across three client projects, including a screen-reader-friendly booking flow that is now live for 200,000 patients.' )
		. $figure( 180 )
		. $p( 'Applications for next year’s programme are open now.' ) ],
	[ 'Remote, hybrid or studio? How we choose', 201, 20,
		$p( 'Half our team is fully remote, and the rest come into our London or Bengaluru studios when it suits them. Here is how we keep everyone connected.' )
		. $list( [ 'Core hours from 2pm to 5pm UK time', 'Written updates instead of status meetings', 'Two in-person retreats a year, all expenses paid' ] ) ],
];
foreach ( $posts as [ $title, $thumb, $days, $content ] ) {
	$id = wp_insert_post( [ 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish', 'post_date' => gmdate( 'Y-m-d H:i:s', strtotime( "-$days days" ) ) ] );
	set_post_thumbnail( $id, $img[ $thumb ]['id'] );
}

// ── Pages ────────────────────────────────────────────────────────────────────
$open_roles = count( $job_ids );
// HireZoot block in a wide group, so grids and sidebars have room.
$listing = fn( array $attrs ) => '<!-- wp:group {"align":"wide","layout":{"type":"default"}} --><div class="wp-block-group alignwide">'
	. '<!-- wp:wp-job-openings/blocks ' . wp_json_encode( (object) $attrs ) . " -->\n<p class=\"wp-block-wp-job-openings-blocks\"></p>\n<!-- /wp:wp-job-openings/blocks -->"
	. '</div><!-- /wp:group -->';
$home_listing = $listing( [ 'layout' => 'grid', 'number_of_columns' => 3, 'other_options' => [ 'job-category', 'job-location' ], 'hz_button_style' => 'filled', 'hz_button_background_color' => '#00786f', 'hz_button_text_color' => '#ffffff', 'hz_bs_border' => [ 'width' => '1px', 'color' => '#00786f' ] ] );
$home = <<<HTML
<!-- wp:cover {"url":"{$img[192]['url']}","id":{$img[192]['id']},"dimRatio":70,"overlayColor":"main","minHeight":600,"align":"full"} -->
<div class="wp-block-cover alignfull" style="min-height:600px"><span aria-hidden="true" class="wp-block-cover__background has-main-background-color has-background-dim-70 has-background-dim"></span><img class="wp-block-cover__image-background wp-image-{$img[192]['id']}" alt="" src="{$img[192]['url']}" data-object-fit="cover"/><div class="wp-block-cover__inner-container">
<!-- wp:heading {"level":1,"textAlign":"center","textColor":"base","fontSize":"xx-large"} --><h1 class="wp-block-heading has-text-align-center has-base-color has-text-color has-xx-large-font-size">Build products people love to use</h1><!-- /wp:heading -->
<!-- wp:paragraph {"align":"center","textColor":"base"} --><p class="has-text-align-center has-base-color has-text-color">We are a product studio of designers, engineers and researchers. We are hiring for $open_roles roles across five teams.</p><!-- /wp:paragraph -->
<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/careers/">View open roles</a></div><!-- /wp:button --></div><!-- /wp:buttons -->
</div></div>
<!-- /wp:cover -->

<!-- wp:group {"align":"full","backgroundColor":"tertiary","style":{"spacing":{"margin":{"top":"0"},"padding":{"top":"var:preset|spacing|x-large","bottom":"var:preset|spacing|x-large"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-tertiary-background-color has-background" style="margin-top:0;padding-top:var(--wp--preset--spacing--x-large);padding-bottom:var(--wp--preset--spacing--x-large)">
<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">Find your role</h2><!-- /wp:heading -->
<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">Filter by team, job type or location, or search for a role.</p><!-- /wp:paragraph -->
{$home_listing}
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|xx-large","bottom":"var:preset|spacing|x-large"}}}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--xx-large);padding-bottom:var(--wp--preset--spacing--x-large)">
<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">Why people join Brightline</h2><!-- /wp:heading -->
<!-- wp:columns {"align":"wide"} --><div class="wp-block-columns alignwide">
<!-- wp:column --><div class="wp-block-column">{$figure(3)}{$h( 'Work that matters', 3 )}{$p( 'Our clients run hospitals, schools and climate projects. What you build here helps real people every day.' )}</div><!-- /wp:column -->
<!-- wp:column --><div class="wp-block-column">{$figure(60)}{$h( 'Time to do it well', 3 )}{$p( 'No crunch, no hero culture. We plan realistic timelines and protect focus time for everyone.' )}</div><!-- /wp:column -->
<!-- wp:column --><div class="wp-block-column">{$figure(7)}{$h( 'Room to grow', 3 )}{$p( 'A learning budget, mentoring and clear career paths for every role, whether you want to lead or go deep.' )}</div><!-- /wp:column -->
</div><!-- /wp:columns -->
</div>
<!-- /wp:group -->
HTML;

$careers = $p( 'Every role at Brightline is open to remote candidates within two hours of UK time unless it says otherwise. We reply to every application within five working days.' )
	. "<!-- wp:wp-job-openings/blocks -->\n<p class=\"wp-block-wp-job-openings-blocks\"></p>\n<!-- /wp:wp-job-openings/blocks -->";

$about = $p( 'Brightline Studio started in 2016 with three people and one client. Today we are 60 designers, engineers, researchers and strategists working from London, Bengaluru and our homes.' )
	. $figure( 1 )
	. $h( 'How we work' ) . $list( [ 'Small, mixed teams that own a product from discovery to launch', 'Accessibility and performance built in, not bolted on', 'Honest, written feedback, in both directions' ] )
	. $h( 'Join us' ) . $p( 'We are hiring now. <a href="/careers/">See all open roles at Brightline</a>.' );

$ids = [];
foreach ( [
	'home'    => [ 'Home', $home, 'page-no-title' ],
	'careers' => [ 'Careers', $careers, '' ],
	'about'   => [ 'About', $about, '' ],
	'blog'    => [ 'Blog', '', '' ],
] as $slug => [ $title, $content, $tpl ] ) {
	$ids[ $slug ] = wp_insert_post( [
		'post_title' => $title, 'post_name' => $slug, 'post_content' => $content,
		'post_status' => 'publish', 'post_type' => 'page', 'page_template' => $tpl,
	] );
}
// ── Layout showcase: one page per listing layout ─────────────────────────────
$settings_note = fn( $t ) => "<!-- wp:paragraph {\"fontSize\":\"small\"} --><p class=\"has-small-font-size\"><strong>Block settings:</strong> $t</p><!-- /wp:paragraph -->";
$layouts = [
	'list'         => [ 'List', 'A simple list with search and filters on top. This is the default layout.',
		'Layout: List · Filters: Top · Button style: None',
		$listing( [] ) ],
	'grid'         => [ 'Grid', 'Cards in three columns, each showing the team and location, with filled buttons.',
		'Layout: Grid · Columns: 3 · Specs shown: Job Category, Job Location · Button style: Fill',
		$listing( [ 'layout' => 'grid', 'number_of_columns' => 3, 'other_options' => [ 'job-category', 'job-location' ], 'hz_button_style' => 'filled', 'hz_button_background_color' => '#00786f', 'hz_button_text_color' => '#ffffff', 'hz_bs_border' => [ 'width' => '1px', 'color' => '#00786f' ] ] ) ],
	'grid-sidebar' => [ 'Grid with sidebar filters', 'A two-column grid with search and filters in a sidebar.',
		'Layout: Grid · Columns: 2 · Filters: Side · Specs shown: Job Type, Job Location · Button style: Outline',
		$listing( [ 'layout' => 'grid', 'number_of_columns' => 2, 'placement' => 'side', 'other_options' => [ 'job-type', 'job-location' ], 'hz_button_style' => 'outlined', 'hz_button_text_color' => '#00786f', 'hz_bs_border' => [ 'width' => '1px', 'color' => '#00786f' ] ] ) ],
	'list-sidebar' => [ 'List with sidebar and pagination', 'A list with sidebar filters, four jobs per page and numbered pages.',
		'Layout: List · Filters: Side · Jobs per page: 4 · Pagination: Classic · Specs shown: Job Category, Job Type, Job Location',
		$listing( [ 'placement' => 'side', 'listing_per_page' => 4, 'pagination' => 'classic', 'other_options' => [ 'job-category', 'job-type', 'job-location' ] ] ) ],
	'grid-compact' => [ 'Compact grid', 'Four columns with search and filters turned off, for a home page or a short "We are hiring" section.',
		'Layout: Grid · Columns: 4 · Search: Off · Filters: Off · Specs shown: Job Location · Button style: Fill',
		$listing( [ 'layout' => 'grid', 'number_of_columns' => 4, 'search' => false, 'enable_job_filter' => false, 'other_options' => [ 'job-location' ], 'hz_button_style' => 'filled', 'hz_button_background_color' => '#00786f', 'hz_button_text_color' => '#ffffff', 'hz_bs_border' => [ 'width' => '1px', 'color' => '#00786f' ] ] ) ],
];
$ids['layouts'] = wp_insert_post( [ 'post_title' => 'Layouts', 'post_name' => 'layouts', 'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '' ] );
$layout_links   = [];
foreach ( $layouts as $slug => [ $title, $intro, $note, $block ] ) {
	$ids[ "layout-$slug" ] = wp_insert_post( [
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_parent'  => $ids['layouts'],
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => $p( $intro ) . $settings_note( $note ) . $block,
	] );
	$layout_links[] = sprintf( '<a href="%s">%s</a>: %s', get_permalink( $ids[ "layout-$slug" ] ), $title, $intro );
}
wp_update_post( [
	'ID'           => $ids['layouts'],
	'post_content' => $p( 'HireZoot can show your jobs in different ways. Each page below uses the same 10 jobs with different settings of the HireZoot block, so you can compare them.' )
		. $list( $layout_links )
		. $p( 'To change a layout, edit the page and select the HireZoot block. Its settings are in the sidebar.' ),
] );

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );
update_option( 'page_for_posts', $ids['blog'] );
update_option( 'awsm_select_page_listing', $ids['careers'] );
update_option( 'awsm_jobs_default_listing_page_id', $ids['careers'] );

// ── Header navigation ────────────────────────────────────────────────────────
$nav_link = fn( $key, $label ) => sprintf( '<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s","kind":"post-type"} /-->', esc_attr( $label ), $ids[ $key ], get_permalink( $ids[ $key ] ) );
$nav      = $nav_link( 'careers', 'Careers' );
$nav     .= sprintf( '<!-- wp:navigation-submenu {"label":"Layouts","type":"page","id":%d,"url":"%s","kind":"post-type"} -->', $ids['layouts'], get_permalink( $ids['layouts'] ) );
foreach ( $layouts as $slug => [ $title ] ) {
	$nav .= $nav_link( "layout-$slug", $title );
}
$nav .= '<!-- /wp:navigation-submenu -->';
$nav .= $nav_link( 'about', 'About' ) . $nav_link( 'blog', 'Blog' );
wp_insert_post( [ 'post_type' => 'wp_navigation', 'post_title' => 'Header', 'post_status' => 'publish', 'post_content' => $nav ] );

// ── Footer: replace Ollie's placeholder footer ───────────────────────────────
$footer = <<<HTML
<!-- wp:group {"align":"full","backgroundColor":"main","textColor":"base","style":{"spacing":{"padding":{"top":"var:preset|spacing|x-large","bottom":"var:preset|spacing|large","left":"var:preset|spacing|medium","right":"var:preset|spacing|medium"}},"elements":{"link":{"color":{"text":"var:preset|color|base"}}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-base-color has-main-background-color has-text-color has-background has-link-color" style="padding-top:var(--wp--preset--spacing--x-large);padding-right:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--large);padding-left:var(--wp--preset--spacing--medium)">
<!-- wp:columns {"align":"wide"} --><div class="wp-block-columns alignwide">
<!-- wp:column {"width":"40%"} --><div class="wp-block-column" style="flex-basis:40%">
<!-- wp:site-title {"level":0,"fontSize":"medium"} /-->
<!-- wp:paragraph --><p>A product studio for healthcare, education and climate teams. A demo site for the HireZoot job listing plugin.</p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
<!-- wp:column --><div class="wp-block-column">
<!-- wp:heading {"level":2,"fontSize":"base"} --><h2 class="wp-block-heading has-base-font-size">Studios</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>London · Bengaluru · Remote</p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
<!-- wp:column --><div class="wp-block-column">
<!-- wp:heading {"level":2,"fontSize":"base"} --><h2 class="wp-block-heading has-base-font-size">Explore</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p><a href="/careers/">Careers</a><br><a href="/about/">About</a><br><a href="/blog/">Blog</a></p><!-- /wp:paragraph -->
</div><!-- /wp:column -->
</div><!-- /wp:columns -->
<!-- wp:paragraph {"align":"wide","fontSize":"small"} --><p class="alignwide has-small-font-size">© 2026 Brightline Studio (a fictional company)</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
HTML;
$fid = wp_insert_post( [ 'post_type' => 'wp_template_part', 'post_name' => 'footer', 'post_title' => 'Footer', 'post_status' => 'publish', 'post_content' => $footer ] );
wp_set_object_terms( $fid, get_stylesheet(), 'wp_theme' );
wp_set_object_terms( $fid, 'footer', 'wp_template_part_area' );

// ── Job detail pages ─────────────────────────────────────────────────────────
// HireZoot's two-column layout (Settings → Appearance → Job Detail Page), in a
// theme template for jobs that drops the author/date line and related posts
// of Ollie's single-post template, and is wide enough for two columns.
update_option( 'awsm_jobs_details_page_layout', 'two' );
$job_template = <<<HTML
<!-- wp:template-part {"slug":"header","tagName":"header","className":"site-header"} /-->
<!-- wp:group {"tagName":"main","style":{"spacing":{"margin":{"top":"0","bottom":"0"},"padding":{"top":"var:preset|spacing|xx-large","bottom":"var:preset|spacing|xx-large","left":"var:preset|spacing|medium","right":"var:preset|spacing|medium"},"blockGap":"var:preset|spacing|large"}},"layout":{"type":"constrained","contentSize":"1140px"}} -->
<main class="wp-block-group" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--xx-large);padding-right:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--xx-large);padding-left:var(--wp--preset--spacing--medium)">
<!-- wp:post-title {"level":1,"fontFamily":"secondary"} /-->
<!-- wp:post-content {"layout":{"type":"default"}} /-->
</main>
<!-- /wp:group -->
<!-- wp:template-part {"slug":"footer","tagName":"footer","className":"site-footer"} /-->
HTML;
$tid = wp_insert_post( [ 'post_type' => 'wp_template', 'post_name' => 'single-awsm_job_openings', 'post_title' => 'Single Job', 'post_excerpt' => 'Job detail page without post meta or related posts.', 'post_status' => 'publish', 'post_content' => $job_template ] );
wp_set_object_terms( $tid, get_stylesheet(), 'wp_theme' );

flush_rewrite_rules();
