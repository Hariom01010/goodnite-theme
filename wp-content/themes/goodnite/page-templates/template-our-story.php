<?php
/**
 * Template Name: Our Story
 * Template Post Type: page
 *
 * Dedicated Our Story / Heritage page template matching Goodnite reference prototype
 * with full ACF/SCF configurability and static fallbacks.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$post_id = get_queried_object_id();
$has_acf = function_exists( 'get_field' );

// 1. Hero Section.
$hero_title     = $has_acf ? trim( (string) get_field( 'story_hero_title', $post_id ) ) : '';
$hero_title     = '' !== $hero_title ? $hero_title : 'A Legacy of Better Sleep';
$hero_desc      = $has_acf ? trim( (string) get_field( 'story_hero_description', $post_id ) ) : '';
$hero_desc      = '' !== $hero_desc ? $hero_desc : 'Goodnite began making mattresses in Malaysia in 1989. Today, we bring decades of sleep expertise to homes and hotels in India.';
$hero_img_raw   = $has_acf ? get_field( 'story_hero_image', $post_id ) : null;
$hero_img_url   = goodnite_resolve_image_url( $hero_img_raw, 'images/story-hero-human.png' );
$hero_img_alt   = $has_acf ? trim( (string) get_field( 'story_hero_image_alt', $post_id ) ) : '';
if ( '' === $hero_img_alt && is_array( $hero_img_raw ) && ! empty( $hero_img_raw['alt'] ) ) {
	$hero_img_alt = (string) $hero_img_raw['alt'];
}
$hero_img_alt   = '' !== $hero_img_alt ? $hero_img_alt : 'A person sleeping peacefully in a warm, sunlit bedroom with cream linen bedding';
$hero_cta_label = $has_acf ? trim( (string) get_field( 'story_hero_cta_label', $post_id ) ) : '';
$hero_cta_label = '' !== $hero_cta_label ? $hero_cta_label : 'Explore Our Story';
$hero_cta_url   = $has_acf ? trim( (string) get_field( 'story_hero_cta_url', $post_id ) ) : '';
$hero_cta_url   = '' !== $hero_cta_url ? $hero_cta_url : '#our-beginnings';

// 2. From Malaysia to India (Beginnings).
$beg_heading = $has_acf ? trim( (string) get_field( 'story_beginning_heading', $post_id ) ) : '';
$beg_heading = '' !== $beg_heading ? $beg_heading : 'From Malaysia to India';
$beg_body    = $has_acf ? trim( (string) get_field( 'story_beginning_body', $post_id ) ) : '';
if ( '' === $beg_body ) {
	$beg_body = "Goodnite started by making mattresses for Malaysian homes and commercial projects. As demand grew, we opened dedicated facilities for bedframes, foam and latex so we could develop more of the materials that shape how a mattress feels.\n\nThat experience now informs the Goodnite range in India, from mattresses for the home to bedding for hospitality projects.";
}
$beg_paragraphs = array_values( array_filter( array_map( 'trim', preg_split( '/\R{2,}/', $beg_body ) ?: array() ) ) );
$beg_img_raw    = $has_acf ? get_field( 'story_beginning_image', $post_id ) : null;
$beg_img_url    = goodnite_resolve_image_url( $beg_img_raw, 'images/story-legacy.webp' );
$beg_img_alt    = $has_acf ? trim( (string) get_field( 'story_beginning_image_alt', $post_id ) ) : '';
if ( '' === $beg_img_alt && is_array( $beg_img_raw ) && ! empty( $beg_img_raw['alt'] ) ) {
	$beg_img_alt = (string) $beg_img_raw['alt'];
}
$beg_img_alt    = '' !== $beg_img_alt ? $beg_img_alt : 'Cream bedding overlooking a city skyline at sunrise';

$beg_stats     = array();
$acf_beg_stats = $has_acf ? get_field( 'story_beginning_stats', $post_id ) : null;
if ( ! empty( $acf_beg_stats ) && is_array( $acf_beg_stats ) ) {
	foreach ( $acf_beg_stats as $stat ) {
		if ( ! empty( $stat['value'] ) || ! empty( $stat['label'] ) ) {
			$beg_stats[] = array(
				'value'     => (string) ( $stat['value'] ?? '' ),
				'label'     => (string) ( $stat['label'] ?? '' ),
				'is_static' => ! empty( $stat['is_static'] ),
			);
		}
	}
}
if ( empty( $beg_stats ) ) {
	$beg_stats = array(
		array( 'value' => '1989', 'label' => 'Founded in Malaysia', 'is_static' => true ),
		array( 'value' => '15', 'label' => 'Export markets reported by Goodnite Group', 'is_static' => false ),
	);
}

// 3. Awards and Recognition.
$awards_heading = $has_acf ? trim( (string) get_field( 'story_awards_heading', $post_id ) ) : '';
$awards_heading = '' !== $awards_heading ? $awards_heading : 'Awards and Recognition';
$awards_items   = array();
$acf_awards     = $has_acf ? get_field( 'story_awards_items', $post_id ) : null;
if ( ! empty( $acf_awards ) && is_array( $acf_awards ) ) {
	foreach ( $acf_awards as $award ) {
		if ( ! empty( $award['title'] ) ) {
			$img_url = goodnite_resolve_image_url( $award['image'] ?? null );
			$awards_items[] = array(
				'year'        => trim( (string) ( $award['year'] ?? '' ) ),
				'title'       => (string) $award['title'],
				'description' => trim( (string) ( $award['description'] ?? '' ) ),
				'image_url'   => '' !== $img_url ? $img_url : goodnite_asset_url( 'images/icons/award-trophy.png' ),
				'alt'         => trim( (string) ( $award['alt'] ?? '' ) ),
				'use_fallback' => '' === $img_url,
			);
		}
	}
}
if ( empty( $awards_items ) ) {
	$awards_items = array(
		array(
			'year'        => '2003',
			'title'       => '28th International Award for the Best Trade Name',
			'description' => 'Goodnite says it was the first Malaysian mattress manufacturer to receive the award, presented in Rome.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_01.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2004',
			'title'       => 'Golden Europe Award for Quality and Commercial Prestige',
			'description' => 'Presented in Paris.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_02.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2006',
			'title'       => 'Superbrands Malaysia',
			'description' => '',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_03.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2008',
			'title'       => 'Golden Bull Award',
			'description' => 'Recognised at the sixth Malaysia 100 Outstanding SME awards.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_05.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2008',
			'title'       => 'Product Excellence Award',
			'description' => 'Awarded by The Super Excellent Brand.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_04.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2010',
			'title'       => 'SME Brand Excellent Award',
			'description' => '',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_06.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2011',
			'title'       => 'National Mark of Malaysian Brand',
			'description' => '',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_07.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2012',
			'title'       => 'Enterprise 50 Awards',
			'description' => 'Placed in the top three.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_08.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2013–2015',
			'title'       => 'Sin Chew Business Excellence Awards',
			'description' => 'Recognised for product and service quality.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_10.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2014',
			'title'       => 'Golden Eagle Award',
			'description' => 'Recognised among Malaysia’s 100 Excellent Enterprises.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_09.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2015',
			'title'       => 'Malaysia Good Design Mark',
			'description' => 'Awarded by the Malaysia Design Council.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_12-1.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2015',
			'title'       => 'Global Best Brands',
			'description' => 'Recognised for innovation in bed manufacturing in the multinational company category.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_11.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2018',
			'title'       => 'Malaysia Health & Wellness Brand Awards',
			'description' => '',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_14.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2018',
			'title'       => 'International Trophy for Quality',
			'description' => 'Presented by the Global Trade Leaders’ Club in Paris.',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_15.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2020',
			'title'       => 'Consumer’s Choice Award',
			'description' => '',
			'image_url'   => 'https://goodnite.com.my/wp-content/uploads/2021/10/AW_13.png',
			'alt'         => '',
			'use_fallback' => true,
		),
		array(
			'year'        => '2023',
			'title'       => 'Malaysia Book of Records: The Largest Mattress Manufacturer',
			'description' => 'Established in 1989, with over 5 million mattresses sold and more than 1,500 dealers and outlets.',
			'image_url'   => goodnite_asset_url( 'images/award-malaysia-book-records.png' ),
			'alt'         => 'Malaysia Book of Records recognition for the largest mattress manufacturer',
			'use_fallback' => false,
		),
	);
}

// 4. Goodnite Through the Years (Milestones).
$milestones_heading = $has_acf ? trim( (string) get_field( 'story_milestones_heading', $post_id ) ) : '';
$milestones_heading = '' !== $milestones_heading ? $milestones_heading : 'Goodnite Through the Years';
$milestones         = array();
$acf_milestones     = $has_acf ? get_field( 'story_milestones', $post_id ) : null;
if ( ! empty( $acf_milestones ) && is_array( $acf_milestones ) ) {
	foreach ( $acf_milestones as $ms ) {
		if ( ! empty( $ms['year'] ) || ! empty( $ms['title'] ) ) {
			$raw_details = $ms['details'] ?? '';
			$details     = is_array( $raw_details )
				? array_values( array_filter( array_map( 'trim', $raw_details ) ) )
				: array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) $raw_details ) ?: array() ) ) );
			$milestones[] = array(
				'year'    => trim( (string) ( $ms['year'] ?? '' ) ),
				'title'   => (string) ( $ms['title'] ?? '' ),
				'details' => $details,
			);
		}
	}
}
if ( empty( $milestones ) ) {
	$milestones = array(
		array( 'year' => '1989', 'title' => 'Goodnite starts in Malaysia', 'details' => array() ),
		array( 'year' => '2002', 'title' => 'Goodnite patents the Double Posture Coil spring', 'details' => array() ),
		array( 'year' => '2005', 'title' => 'Goodnite pioneers foam-block production in Malaysia', 'details' => array() ),
		array( 'year' => '2006', 'title' => 'Goodnite achieves ISO certification', 'details' => array() ),
		array( 'year' => '2007', 'title' => 'The Goodnite bedframe factory opens', 'details' => array() ),
		array( 'year' => '2008', 'title' => 'Goodnite becomes Malaysia’s largest mattress manufacturer', 'details' => array() ),
		array( 'year' => '2009', 'title' => 'The Goodnite foam factory opens', 'details' => array() ),
		array( 'year' => '2013', 'title' => 'Goodnite develops StatFree® anti-static fabric with a Belgian partner', 'details' => array() ),
		array(
			'year'    => '2018',
			'title'   => 'Goodnite Group is formed',
			'details' => array(
				'Goodnite Living joins the group.',
				'Goodnite Outlet begins retail operations.',
				'Goodnite develops IceSleep cooling knit fabric.',
			),
		),
		array(
			'year'    => '2019',
			'title'   => 'Goodnite expands manufacturing and retail services',
			'details' => array(
				'The latex and sofa factories open.',
				'Goodnite introduces its Eazy instalment plan.',
				'DuoCare combines StatFree and IceSleep in one fabric.',
			),
		),
		array( 'year' => '2020', 'title' => 'Goodnite reports a worldwide milestone of over five million sleep experiences', 'details' => array() ),
		array( 'year' => '2021', 'title' => 'Goodnite Signature begins retail operations', 'details' => array() ),
		array( 'year' => '2022', 'title' => 'Goodnite Creative is established', 'details' => array() ),
		array( 'year' => '2023', 'title' => 'Malaysia Book of Records recognises Goodnite’s manufacturing scale', 'details' => array() ),
		array(
			'year'    => '2024',
			'title'   => 'Goodnite launches its curtain business',
			'details' => array(
				'Goodnite Creative introduces made-to-order cabinetry.',
			),
		),
	);
}

// 5. How Goodnite Makes a Mattress (Manufacturing).
$mfg_heading     = $has_acf ? trim( (string) get_field( 'story_manufacturing_heading', $post_id ) ) : '';
$mfg_heading     = '' !== $mfg_heading ? $mfg_heading : 'How Goodnite Makes a Mattress';
$mfg_video_url   = $has_acf ? trim( (string) get_field( 'story_manufacturing_video_url', $post_id ) ) : '';
$mfg_video_url   = '' !== $mfg_video_url ? $mfg_video_url : 'https://www.youtube.com/embed/dRoaRcWhbZ8?autoplay=1&mute=1&playsinline=1&enablejsapi=1';
$mfg_video_title = $has_acf ? trim( (string) get_field( 'story_manufacturing_video_title', $post_id ) ) : '';
$mfg_video_title = '' !== $mfg_video_title ? $mfg_video_title : 'How Goodnite Makes a Mattress on YouTube';

$process_steps = array();
$acf_steps     = $has_acf ? get_field( 'story_process_steps', $post_id ) : null;
if ( ! empty( $acf_steps ) && is_array( $acf_steps ) ) {
	foreach ( $acf_steps as $step ) {
		if ( ! empty( $step['title'] ) ) {
			$process_steps[] = array(
				'title'       => (string) $step['title'],
				'description' => (string) ( $step['description'] ?? '' ),
				'icon_url'    => goodnite_resolve_image_url( $step['icon'] ?? null, 'images/icons/process-comfort-layers.svg' ),
			);
		}
	}
}
if ( empty( $process_steps ) ) {
	$process_steps = array(
		array(
			'title'       => 'Comfort layers',
			'description' => 'Foam and latex give different mattress designs their cushioning and feel.',
			'icon_url'    => goodnite_asset_url( 'images/icons/process-comfort-layers.svg' ),
		),
		array(
			'title'       => 'Spring support',
			'description' => 'The spring system supports the sleeper beneath those layers.',
			'icon_url'    => goodnite_asset_url( 'images/icons/process-spring-support.svg' ),
		),
		array(
			'title'       => 'Assembly and finishing',
			'description' => 'The comfort layers, support core and cover come together in the finished mattress.',
			'icon_url'    => goodnite_asset_url( 'images/icons/process-assembly.svg' ),
		),
	);
}

$facilities     = array();
$acf_facilities = $has_acf ? get_field( 'story_facilities', $post_id ) : null;
if ( ! empty( $acf_facilities ) && is_array( $acf_facilities ) ) {
	foreach ( $acf_facilities as $fac ) {
		if ( ! empty( $fac['value'] ) || ! empty( $fac['label'] ) ) {
			$facilities[] = array(
				'value'    => (string) ( $fac['value'] ?? '' ),
				'label'    => (string) ( $fac['label'] ?? '' ),
				'icon_url' => goodnite_resolve_image_url( $fac['icon'] ?? null, 'images/icons/fac-mattress.png' ),
			);
		}
	}
}
if ( empty( $facilities ) ) {
	$facilities = array(
		array(
			'value'    => '217,800',
			'label'    => 'sq ft mattress facility in Malaysia, with capacity for 45,000 mattresses a month',
			'icon_url' => goodnite_asset_url( 'images/icons/fac-mattress.png' ),
		),
		array(
			'value'    => '122,600',
			'label'    => 'sq ft foam facility in Malaysia',
			'icon_url' => goodnite_asset_url( 'images/icons/fac-foam.png' ),
		),
		array(
			'value'    => '99,403',
			'label'    => 'sq ft latex facility in Malaysia',
			'icon_url' => goodnite_asset_url( 'images/icons/tech-rftec.png' ),
		),
		array(
			'value'    => '30,000',
			'label'    => 'sq ft bedframe facility in Malaysia',
			'icon_url' => goodnite_asset_url( 'images/icons/fac-bedframe.png' ),
		),
	);
}

// 6. The Technology Behind the Feel.
$tech_heading = $has_acf ? trim( (string) get_field( 'story_tech_heading', $post_id ) ) : '';
$tech_heading = '' !== $tech_heading ? $tech_heading : 'The Technology Behind the Feel';
$tech_desc    = $has_acf ? trim( (string) get_field( 'story_tech_description', $post_id ) ) : '';
$tech_desc    = '' !== $tech_desc ? $tech_desc : 'Spring systems shape support, comfort layers shape cushioning and fabrics influence how the sleep surface feels.';
$tech_items   = array();
$acf_tech     = $has_acf ? get_field( 'story_tech_items', $post_id ) : null;
if ( ! empty( $acf_tech ) && is_array( $acf_tech ) ) {
	foreach ( $acf_tech as $tech ) {
		if ( ! empty( $tech['title'] ) ) {
			$tech_items[] = array(
				'kicker'      => (string) ( $tech['kicker'] ?? '' ),
				'title'       => (string) $tech['title'],
				'description' => (string) ( $tech['description'] ?? '' ),
				'icon_url'    => goodnite_resolve_image_url( $tech['icon'] ?? null, 'images/icons/tech-dpc.png' ),
			);
		}
	}
}
if ( empty( $tech_items ) ) {
	$tech_items = array(
		array(
			'kicker'      => 'Double Posture Coil spring system',
			'title'       => 'DPC®',
			'description' => 'Goodnite’s patented Double Posture Coil uses a double-cone spring design to distribute weight across the mattress.',
			'icon_url'    => goodnite_asset_url( 'images/icons/tech-dpc.png' ),
		),
		array(
			'kicker'      => 'Pocketed coil system',
			'title'       => 'Dual Layer',
			'description' => 'Two layers of pocket springs respond to body contours and help reduce movement felt by a partner.',
			'icon_url'    => goodnite_asset_url( 'images/icons/tech-duallayer.png' ),
		),
		array(
			'kicker'      => 'Anti-static fabric technology',
			'title'       => 'StatFree®',
			'description' => 'A fabric developed with a Belgian partner to help dissipate static charge.',
			'icon_url'    => goodnite_asset_url( 'images/icons/tech-statfree.png' ),
		),
		array(
			'kicker'      => 'Cooling fabric technology',
			'title'       => 'IceSleep™ with IcyYarn™',
			'description' => 'A cooling knit designed to give the mattress surface a cooler feel.',
			'icon_url'    => goodnite_asset_url( 'images/icons/tech-icesleep.png' ),
		),
		array(
			'kicker'      => 'The power of two',
			'title'       => 'DuoCare™',
			'description' => 'Combines the cooling feel of IceSleep with the anti-static properties of StatFree.',
			'icon_url'    => goodnite_asset_url( 'images/icons/tech-duocare.png' ),
		),
		array(
			'kicker'      => 'Advanced latex technology',
			'title'       => 'RF-Tec™',
			'description' => 'Uses radio-frequency heating during latex production to help create a more uniform comfort layer.',
			'icon_url'    => goodnite_asset_url( 'images/icons/tech-rftec.png' ),
		),
	);
}

// 7. A Global Legacy, Made for Indian Sleepers.
$india_heading   = $has_acf ? trim( (string) get_field( 'story_india_heading', $post_id ) ) : '';
$india_heading   = '' !== $india_heading ? $india_heading : 'A Global Legacy, Made for Indian Sleepers';
$india_body      = $has_acf ? trim( (string) get_field( 'story_india_body', $post_id ) ) : '';
$india_body      = '' !== $india_body ? $india_body : 'Some sleepers want firmer support. Others prefer softer cushioning or a cooler-feeling surface. Goodnite India offers a range of mattress feels so families can choose what works for them.';
$india_img_raw   = $has_acf ? get_field( 'story_india_image', $post_id ) : null;
$india_img_url   = goodnite_resolve_image_url( $india_img_raw, 'images/story-india-family.png' );
$india_img_alt   = $has_acf ? trim( (string) get_field( 'story_india_image_alt', $post_id ) ) : '';
if ( '' === $india_img_alt && is_array( $india_img_raw ) && ! empty( $india_img_raw['alt'] ) ) {
	$india_img_alt = (string) $india_img_raw['alt'];
}
$india_img_alt   = '' !== $india_img_alt ? $india_img_alt : 'An Indian family sharing a warm bedtime moment together in a comfortable bedroom';
$india_pri_label = $has_acf ? trim( (string) get_field( 'story_india_primary_label', $post_id ) ) : '';
$india_pri_label = '' !== $india_pri_label ? $india_pri_label : 'Shop Mattresses';
$india_pri_url   = $has_acf ? trim( (string) get_field( 'story_india_primary_url', $post_id ) ) : '';
$india_pri_url   = '' !== $india_pri_url ? $india_pri_url : '/mattresses';
$india_sec_label = $has_acf ? trim( (string) get_field( 'story_india_secondary_label', $post_id ) ) : '';
$india_sec_label = '' !== $india_sec_label ? $india_sec_label : 'Enquire for Hospitality';
$india_sec_url   = $has_acf ? trim( (string) get_field( 'story_india_secondary_url', $post_id ) ) : '';
if ( '' === $india_sec_url ) {
	$hosp_base     = function_exists( 'goodnite_get_page_url_by_template' )
		? goodnite_get_page_url_by_template( 'page-templates/template-hospitality.php', '/hospitality' )
		: goodnite_url( '/hospitality' );
	$india_sec_url = untrailingslashit( $hosp_base ) . '/#enquiry';
} else {
	$india_sec_url = 0 === strpos( $india_sec_url, '#' ) ? $india_sec_url : goodnite_url( $india_sec_url );
}
?>
<main id="main-content" class="inner-page">
	<section class="hero story-hero" aria-labelledby="story-title">
		<div class="hero-media">
			<picture class="goodnite-picture">
				<img src="<?php echo esc_url( $hero_img_url ); ?>" alt="<?php echo esc_attr( $hero_img_alt ); ?>" width="1672" height="941" fetchpriority="high" decoding="async">
			</picture>
		</div>
		<div class="container-shell hero-content">
			<div class="hero-copy">
				<h1 id="story-title"><?php echo esc_html( $hero_title ); ?></h1>
				<p><?php echo esc_html( $hero_desc ); ?></p>
				<div class="hero-actions">
					<a class="button-link primary focus-ring" href="<?php echo esc_url( 0 === strpos( $hero_cta_url, '#' ) ? $hero_cta_url : goodnite_url( $hero_cta_url ) ); ?>"><?php echo esc_html( $hero_cta_label ); ?></a>
				</div>
			</div>
		</div>
	</section>

	<section class="section section--white" id="our-beginnings" data-section="beginning" aria-labelledby="beginning-heading">
		<div class="container-shell">
			<div class="legacy-grid inner-split">
				<div class="reveal legacy-image">
					<picture class="goodnite-picture">
						<img src="<?php echo esc_url( $beg_img_url ); ?>" alt="<?php echo esc_attr( $beg_img_alt ); ?>" width="1122" height="1402" loading="lazy" decoding="async">
					</picture>
				</div>
				<div class="reveal legacy-copy">
					<h2 id="beginning-heading"><?php echo esc_html( $beg_heading ); ?></h2>
					<?php foreach ( $beg_paragraphs as $para ) : ?>
						<p><?php echo esc_html( $para ); ?></p>
					<?php endforeach; ?>
					<div class="inner-stats">
						<?php foreach ( $beg_stats as $stat ) : ?>
							<div>
								<strong<?php echo ! empty( $stat['is_static'] ) ? ' data-static-stat' : ''; ?>><?php echo esc_html( $stat['value'] ); ?></strong>
								<span><?php echo esc_html( $stat['label'] ); ?></span>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
	</section>

	<section class="section section--warm" data-section="awards" aria-labelledby="awards-heading">
		<div class="container-shell">
			<div class="story-awards__header">
				<h2 id="awards-heading"><?php echo esc_html( $awards_heading ); ?></h2>
			</div>
			<div class="story-awards__viewport">
				<ol class="story-awards" id="story-awards-track" role="list" tabindex="0" aria-label="<?php esc_attr_e( 'Awards in chronological order', 'goodnite' ); ?>">
					<?php foreach ( $awards_items as $award ) : ?>
						<li class="story-awards__entry">
							<div class="story-awards__art">
								<img src="<?php echo esc_url( $award['image_url'] ); ?>" alt="<?php echo esc_attr( $award['alt'] ); ?>" width="120" height="96" loading="lazy" decoding="async"<?php echo ! empty( $award['use_fallback'] ) ? ' data-story-award-image' : ''; ?>>
							</div>
							<div class="story-awards__copy">
								<?php if ( '' !== $award['year'] ) : ?>
									<?php if ( preg_match( '/^\d{4}$/', $award['year'] ) ) : ?>
										<time class="story-awards__year" datetime="<?php echo esc_attr( $award['year'] ); ?>"><?php echo esc_html( $award['year'] ); ?></time>
									<?php else : ?>
										<span class="story-awards__year"><?php echo esc_html( $award['year'] ); ?></span>
									<?php endif; ?>
								<?php endif; ?>
								<h3><?php echo esc_html( $award['title'] ); ?></h3>
								<?php if ( '' !== $award['description'] ) : ?>
									<p><?php echo esc_html( $award['description'] ); ?></p>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
			<div class="products-carousel-controls story-awards__controls" hidden aria-label="<?php esc_attr_e( 'Awards carousel controls', 'goodnite' ); ?>">
				<button class="products-carousel-arrow story-awards__prev" type="button" data-award-direction="-1" aria-label="<?php esc_attr_e( 'Previous awards', 'goodnite' ); ?>" aria-controls="story-awards-track">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
				</button>
				<div class="products-carousel-dots story-awards__dots" role="tablist" aria-label="<?php esc_attr_e( 'Choose award', 'goodnite' ); ?>"></div>
				<button class="products-carousel-arrow story-awards__next" type="button" data-award-direction="1" aria-label="<?php esc_attr_e( 'Next awards', 'goodnite' ); ?>" aria-controls="story-awards-track">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
				</button>
			</div>
		</div>
	</section>

	<section class="section section--warm" data-section="milestones" aria-labelledby="milestones-heading">
		<div class="container-shell story-journey">
			<div class="story-journey__chapter">
				<h2 id="milestones-heading"><?php echo esc_html( $milestones_heading ); ?></h2>
				<span class="story-journey__year" data-story-year aria-hidden="true" hidden></span>
			</div>
			<div class="story-journey__track">
				<div class="story-journey__progress" aria-hidden="true"></div>
				<ol class="story-milestones" role="list">
					<?php foreach ( $milestones as $ms ) : ?>
						<li>
							<span class="story-milestones__marker" aria-hidden="true"></span>
							<time datetime="<?php echo esc_attr( $ms['year'] ); ?>"><?php echo esc_html( $ms['year'] ); ?></time>
							<h3><?php echo esc_html( $ms['title'] ); ?></h3>
							<?php if ( ! empty( $ms['details'] ) ) : ?>
								<ul class="story-milestones__details">
									<?php foreach ( $ms['details'] as $detail ) : ?>
										<li><?php echo esc_html( $detail ); ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</div>
	</section>

	<section class="section section--dark" data-section="manufacturing" aria-labelledby="manufacturing-heading">
		<div class="container-shell">
			<div class="reveal inner-intro">
				<h2 id="manufacturing-heading"><?php echo esc_html( $mfg_heading ); ?></h2>
			</div>
			<div class="story-manufacturing__intro">
				<div class="story-manufacturing__video reveal">
					<iframe id="manufacturing-player" width="560" height="315"
						src="<?php echo esc_url( $mfg_video_url ); ?>"
						title="<?php echo esc_attr( $mfg_video_title ); ?>"
						loading="lazy"
						allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
						referrerpolicy="strict-origin-when-cross-origin"
						allowfullscreen></iframe>
					<p class="story-manufacturing__video-status" data-manufacturing-video-status role="status" hidden></p>
				</div>
				<div class="story-manufacturing__copy reveal">
					<ol class="story-process" role="list">
						<?php foreach ( $process_steps as $step ) : ?>
							<li>
								<img class="story-process__icon" src="<?php echo esc_url( $step['icon_url'] ); ?>" alt="" width="48" height="48" loading="lazy" decoding="async">
								<div>
									<h3><?php echo esc_html( $step['title'] ); ?></h3>
									<p><?php echo esc_html( $step['description'] ); ?></p>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>
			</div>
			<div class="reveal inner-stats inner-stats--4 story-facilities" role="group" aria-label="<?php esc_attr_e( 'Goodnite Group manufacturing facilities in Malaysia', 'goodnite' ); ?>">
				<?php foreach ( $facilities as $fac ) : ?>
					<div>
						<img class="inner-icon inner-icon--light" src="<?php echo esc_url( $fac['icon_url'] ); ?>" alt="" width="72" height="72" loading="lazy" decoding="async">
						<strong><?php echo esc_html( $fac['value'] ); ?></strong>
						<span><?php echo esc_html( $fac['label'] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="section section--page" data-section="technologies" aria-labelledby="technologies-heading">
		<div class="container-shell">
			<div class="reveal inner-intro">
				<h2 id="technologies-heading"><?php echo esc_html( $tech_heading ); ?></h2>
				<p><?php echo esc_html( $tech_desc ); ?></p>
			</div>
			<ul class="inner-tech">
				<?php foreach ( $tech_items as $tech ) : ?>
					<li class="reveal">
						<img class="inner-icon" src="<?php echo esc_url( $tech['icon_url'] ); ?>" alt="" width="72" height="72" loading="lazy" decoding="async">
						<div class="inner-tech__content">
							<span class="inner-tech__kicker"><?php echo esc_html( $tech['kicker'] ); ?></span>
							<button class="inner-tech-toggle" type="button" aria-expanded="false">
								<h3><?php echo esc_html( $tech['title'] ); ?></h3>
								<svg class="inner-tech-toggle__icon" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
							</button>
							<p><?php echo esc_html( $tech['description'] ); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<section class="section section--white" data-section="india" aria-labelledby="india-heading">
		<div class="container-shell legacy-grid inner-split">
			<div class="reveal legacy-image">
				<picture class="goodnite-picture">
					<img src="<?php echo esc_url( $india_img_url ); ?>" alt="<?php echo esc_attr( $india_img_alt ); ?>" width="1122" height="1402" loading="lazy" decoding="async">
				</picture>
			</div>
			<div class="reveal story-india__copy">
				<h2 id="india-heading"><?php echo esc_html( $india_heading ); ?></h2>
				<p><?php echo esc_html( $india_body ); ?></p>
				<div class="hero-actions story-india__actions">
					<a class="button-link primary focus-ring" href="<?php echo esc_url( goodnite_url( $india_pri_url ) ); ?>"><?php echo esc_html( $india_pri_label ); ?></a>
					<a class="button-link outline focus-ring" href="<?php echo esc_url( $india_sec_url ); ?>"><?php echo esc_html( $india_sec_label ); ?></a>
				</div>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();
