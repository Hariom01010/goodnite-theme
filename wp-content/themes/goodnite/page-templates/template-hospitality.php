<?php
/**
 * Template Name: Hospitality
 * Template Post Type: page
 *
 * Dedicated B2B Hospitality page template matching Goodnite reference prototype
 * with full ACF/SCF configurability and static fallbacks.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$post_id    = get_queried_object_id();
$has_acf    = function_exists( 'get_field' );
$page_title = ( $post_id && is_page() ) ? get_the_title( $post_id ) : __( 'Hospitality', 'goodnite' );
if ( '' === trim( (string) $page_title ) ) {
	$page_title = __( 'Hospitality', 'goodnite' );
}

// 1. Hero Section.
$hero_title       = $has_acf ? trim( (string) get_field( 'hosp_hero_title', $post_id ) ) : '';
$hero_title       = '' !== $hero_title ? $hero_title : 'Exceptional Sleep for Exceptional Stays';
$hero_desc        = $has_acf ? trim( (string) get_field( 'hosp_hero_description', $post_id ) ) : '';
$hero_desc        = '' !== $hero_desc ? $hero_desc : 'For hotels, resorts and hospitality destinations, Goodnite brings decades of international mattress expertise to every guest room.';
$hero_desktop_raw = $has_acf ? get_field( 'hosp_hero_desktop_image', $post_id ) : null;
$hero_mobile_raw  = $has_acf ? get_field( 'hosp_hero_mobile_image', $post_id ) : null;
$hero_desktop_url = goodnite_resolve_image_url( $hero_desktop_raw, 'images/goodnite-hospitality-desktop.webp' );
$hero_mobile_url  = goodnite_resolve_image_url( $hero_mobile_raw, 'images/goodnite-hospitality-mobile.webp' );
$hero_alt         = $has_acf ? trim( (string) get_field( 'hosp_hero_image_alt', $post_id ) ) : '';
if ( '' === $hero_alt && is_array( $hero_desktop_raw ) && ! empty( $hero_desktop_raw['alt'] ) ) {
	$hero_alt = (string) $hero_desktop_raw['alt'];
}
$hero_alt         = '' !== $hero_alt ? $hero_alt : 'A luxury hotel suite at dusk with a Goodnite bed dressed in white linen and a view over the city';
$hero_pri_label   = $has_acf ? trim( (string) get_field( 'hosp_hero_primary_label', $post_id ) ) : '';
$hero_pri_label   = '' !== $hero_pri_label ? $hero_pri_label : 'Explore our Range';
$hero_pri_url     = $has_acf ? trim( (string) get_field( 'hosp_hero_primary_url', $post_id ) ) : '';
$hero_pri_url     = '' !== $hero_pri_url ? $hero_pri_url : '#range';
$hero_sec_label   = $has_acf ? trim( (string) get_field( 'hosp_hero_secondary_label', $post_id ) ) : '';
$hero_sec_label   = '' !== $hero_sec_label ? $hero_sec_label : 'Enquire now';
$hero_sec_url     = $has_acf ? trim( (string) get_field( 'hosp_hero_secondary_url', $post_id ) ) : '';
$hero_sec_url     = '' !== $hero_sec_url ? $hero_sec_url : '#enquiry';

// 2. Client Portfolio.
$clients_heading = $has_acf ? trim( (string) get_field( 'hosp_clients_heading', $post_id ) ) : '';
$clients_heading = '' !== $clients_heading ? $clients_heading : 'The Hotels and Resorts That Sleep on Goodnite';
$client_logos    = array();
$acf_logos       = $has_acf ? get_field( 'hosp_client_logos', $post_id ) : null;
if ( ! empty( $acf_logos ) && is_array( $acf_logos ) ) {
	foreach ( $acf_logos as $item ) {
		$logo_url = goodnite_resolve_image_url( $item['logo'] ?? null );
		if ( '' !== $logo_url ) {
			$client_logos[] = array(
				'url'  => $logo_url,
				'name' => trim( (string) ( $item['name'] ?? '' ) ),
			);
		}
	}
}
if ( empty( $client_logos ) ) {
	$default_logos = array(
		array( 'file' => '01-Marriott-Putrajaya.png', 'name' => 'Marriott Putrajaya' ),
		array( 'file' => '02-Hyatt.png', 'name' => 'Hyatt' ),
		array( 'file' => '03-The-Ritz-Carlton-Langkawi.png', 'name' => 'The Ritz-Carlton Langkawi' ),
		array( 'file' => '04-Le-Meridien-Putrajaya.png', 'name' => 'Le Méridien Putrajaya' ),
		array( 'file' => '05-Sofitel.png', 'name' => 'Sofitel' ),
		array( 'file' => '06-Wyndham.png', 'name' => 'Wyndham' ),
		array( 'file' => '07-Ramada-Kuala-Lumpur.png', 'name' => 'Ramada Kuala Lumpur' ),
		array( 'file' => '08-Banyan-Tree-Kuala-Lumpur.png', 'name' => 'Banyan Tree Kuala Lumpur' ),
		array( 'file' => '09-Mercure.png', 'name' => 'Mercure' ),
		array( 'file' => '10-ibis.png', 'name' => 'ibis' ),
		array( 'file' => '11-Genting.png', 'name' => 'Genting' ),
		array( 'file' => '12-ibis-Styles.png', 'name' => 'ibis Styles' ),
		array( 'file' => '13-Berjaya.png', 'name' => 'Berjaya' ),
		array( 'file' => '14-Amari-SPICE-Penang.png', 'name' => 'Amari SPICE Penang' ),
		array( 'file' => '15-Sunway.png', 'name' => 'Sunway' ),
		array( 'file' => '16-Fraser-Place-Puteri-Harbour.png', 'name' => 'Fraser Place Puteri Harbour' ),
		array( 'file' => '17-Star-Cruises.png', 'name' => 'Star Cruises' ),
		array( 'file' => '18-OZO-Medini.png', 'name' => 'OZO Medini' ),
		array( 'file' => '19-Royale-Chulan-Penang.png', 'name' => 'Royale Chulan Penang' ),
		array( 'file' => '20-Cititel-Express.png', 'name' => 'Cititel Express' ),
	);
	foreach ( $default_logos as $logo ) {
		$client_logos[] = array(
			'url'  => goodnite_asset_url( 'Hotel Logos/' . $logo['file'] ),
			'name' => $logo['name'],
		);
	}
}

// 3. Scale & Proof Points.
$scale_heading   = $has_acf ? trim( (string) get_field( 'hosp_scale_heading', $post_id ) ) : '';
$scale_heading   = '' !== $scale_heading ? $scale_heading : 'Scale You Can Plan a Project Around';
$scale_body      = $has_acf ? trim( (string) get_field( 'hosp_scale_body', $post_id ) ) : '';
$scale_body      = '' !== $scale_body ? $scale_body : 'Built for scale: decades of sleep expertise, backed by integrated facilities that keep quality consistent from the first room to the last.';
$scale_img_raw   = $has_acf ? get_field( 'hosp_scale_image', $post_id ) : null;
$scale_img_url   = goodnite_resolve_image_url( $scale_img_raw, 'images/goodnite-factory.png' );
$scale_img_alt   = $has_acf ? trim( (string) get_field( 'hosp_scale_image_alt', $post_id ) ) : '';
if ( '' === $scale_img_alt && is_array( $scale_img_raw ) && ! empty( $scale_img_raw['alt'] ) ) {
	$scale_img_alt = (string) $scale_img_raw['alt'];
}
$scale_img_alt   = '' !== $scale_img_alt ? $scale_img_alt : 'Mattress manufacturing team working on a production line in a modern factory';
$scale_stats     = array();
$acf_scale_stats = $has_acf ? get_field( 'hosp_scale_stats', $post_id ) : null;
if ( ! empty( $acf_scale_stats ) && is_array( $acf_scale_stats ) ) {
	foreach ( $acf_scale_stats as $stat ) {
		if ( ! empty( $stat['value'] ) || ! empty( $stat['label'] ) ) {
			$scale_stats[] = array(
				'value'     => (string) ( $stat['value'] ?? '' ),
				'label'     => (string) ( $stat['label'] ?? '' ),
				'is_static' => ! empty( $stat['is_static'] ),
			);
		}
	}
}
if ( empty( $scale_stats ) ) {
	$scale_stats = array(
		array( 'value' => '37 Years', 'label' => 'Sleep expertise', 'is_static' => false ),
		array( 'value' => '5 Million+', 'label' => 'Mattresses sold', 'is_static' => false ),
		array( 'value' => '1,800+', 'label' => 'Projects completed', 'is_static' => false ),
		array( 'value' => '15+', 'label' => 'International markets', 'is_static' => false ),
	);
}

// 4. Property Solutions.
$solutions_heading = $has_acf ? trim( (string) get_field( 'hosp_solutions_heading', $post_id ) ) : '';
$solutions_heading = '' !== $solutions_heading ? $solutions_heading : 'Comfort, Matched to the Kind of Stay You Offer';
$solutions_desc    = $has_acf ? trim( (string) get_field( 'hosp_solutions_description', $post_id ) ) : '';
$solutions_desc    = '' !== $solutions_desc ? $solutions_desc : 'Every property sleeps differently. We help you choose from the Goodnite range for the guest experience you want to create.';
$solutions_cards   = array();
$acf_solutions     = $has_acf ? get_field( 'hosp_solutions_cards', $post_id ) : null;
if ( ! empty( $acf_solutions ) && is_array( $acf_solutions ) ) {
	foreach ( $acf_solutions as $card ) {
		if ( ! empty( $card['title'] ) ) {
			$solutions_cards[] = array(
				'title'       => (string) $card['title'],
				'description' => (string) ( $card['description'] ?? '' ),
				'image_url'   => goodnite_resolve_image_url( $card['image'] ?? null, 'images/hospitality-suite.webp' ),
				'alt'         => trim( (string) ( $card['alt'] ?? '' ) ) ?: (string) $card['title'],
				'width'       => 1086,
				'height'      => 1448,
			);
		}
	}
}
if ( empty( $solutions_cards ) ) {
	$solutions_cards = array(
		array(
			'title'       => 'Hotels & Guest Rooms',
			'description' => 'Consistent, comfortable sleep across every room type, from business stays to premium suites.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-suite.webp' ),
			'alt'         => 'A hotel guest room with white bedding and a taupe throw',
			'width'       => 1086,
			'height'      => 1448,
		),
		array(
			'title'       => 'Resorts & Villas',
			'description' => 'Elevated comfort for destinations where the stay itself is the reason to travel.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-villa.webp' ),
			'alt'         => 'A resort villa bedroom opening onto a private pool garden at twilight',
			'width'       => 1086,
			'height'      => 1448,
		),
		array(
			'title'       => 'Residences & Institutions',
			'description' => 'Dependable, durable comfort for serviced apartments, hospitality-led residences and institutional projects.',
			'image_url'   => goodnite_asset_url( 'images/goodnite-residences-institutions.png' ),
			'alt'         => 'A calm serviced-residence bedroom with a Goodnite mattress, warm timber storage and natural daylight',
			'width'       => 1152,
			'height'      => 1536,
		),
	);
}

// 5. Made for Hospitality Range.
$range_heading = $has_acf ? trim( (string) get_field( 'hosp_range_heading', $post_id ) ) : '';
$range_heading = '' !== $range_heading ? $range_heading : 'Made for Hospitality';
$range_desc    = $has_acf ? trim( (string) get_field( 'hosp_range_description', $post_id ) ) : '';
$range_desc    = '' !== $range_desc ? $range_desc : 'Explore mattresses developed for the demands of guest rooms, from dependable everyday comfort to more layered luxury.';
$range_items   = array();
$acf_range     = $has_acf ? get_field( 'hosp_range_items', $post_id ) : null;
if ( ! empty( $acf_range ) && is_array( $acf_range ) ) {
	foreach ( $acf_range as $item ) {
		if ( ! empty( $item['title'] ) ) {
			$range_items[] = array(
				'title'       => (string) $item['title'],
				'description' => (string) ( $item['description'] ?? '' ),
				'image_url'   => goodnite_resolve_image_url( $item['image'] ?? null, 'images/hospitality-royal-kingdom.jpg' ),
				'alt'         => trim( (string) ( $item['alt'] ?? '' ) ) ?: (string) $item['title'],
				'url'         => trim( (string) ( $item['url'] ?? '' ) ) ?: '#enquiry',
				'cta_label'   => trim( (string) ( $item['cta_label'] ?? '' ) ) ?: 'Learn more',
				'width'       => 1008,
				'height'      => 1345,
			);
		}
	}
}
if ( empty( $range_items ) ) {
	$range_items = array(
		array(
			'title'       => 'Royal Kingdom',
			'description' => 'Layered memory foam, micro coils and pocket spring support for a refined sleep experience.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-royal-kingdom.jpg' ),
			'alt'         => 'Royal Kingdom mattress in a sunlit bedroom',
			'url'         => '/mattresses/royal-kingdom',
			'cta_label'   => 'Learn more',
			'width'       => 1009,
			'height'      => 1345,
		),
		array(
			'title'       => 'Crown Jewel',
			'description' => 'High-resilience comfort layers and a pocket spring system with reinforced edge support.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-crown-jewel.jpg' ),
			'alt'         => 'Crown Jewel mattress in a bedroom',
			'url'         => '/mattresses/crown-jewel',
			'cta_label'   => 'Learn more',
			'width'       => 1008,
			'height'      => 1345,
		),
		array(
			'title'       => 'Signature ET',
			'description' => 'A cushioned Euro top with pocket spring support, designed for plush comfort and pressure relief.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-signature-et.jpg' ),
			'alt'         => 'Signature ET mattress in a bedroom',
			'url'         => '/mattresses/signature-et',
			'cta_label'   => 'Learn more',
			'width'       => 1008,
			'height'      => 1345,
		),
		array(
			'title'       => 'Dual Comfort',
			'description' => 'Reversible soft and firm comfort gives teams a choice of two feels in one mattress.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-dual-comfort.jpg' ),
			'alt'         => 'Dual Comfort mattress in a bedroom',
			'url'         => '/mattresses/dual-comfort',
			'cta_label'   => 'Learn more',
			'width'       => 1009,
			'height'      => 1345,
		),
		array(
			'title'       => 'Posture Coil',
			'description' => 'Responsive pocket springs and comfort layers provide balanced support for frequent-use rooms.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-posture-coil.jpg' ),
			'alt'         => 'Posture Coil mattress in a bedroom',
			'url'         => '/mattresses/posture-coil',
			'cta_label'   => 'Learn more',
			'width'       => 1009,
			'height'      => 1201,
		),
	);
}

// 6. Patented Technology & Testing.
$patents_heading = $has_acf ? trim( (string) get_field( 'hosp_patents_heading', $post_id ) ) : '';
$patents_heading = '' !== $patents_heading ? $patents_heading : 'Patented Technology';
$patents_desc    = $has_acf ? trim( (string) get_field( 'hosp_patents_description', $post_id ) ) : '';
$patents_desc    = '' !== $patents_desc ? $patents_desc : 'Years of research and development, engineered for superior comfort and durability.';
$patents_items   = array();
$acf_patents     = $has_acf ? get_field( 'hosp_patents_items', $post_id ) : null;
if ( ! empty( $acf_patents ) && is_array( $acf_patents ) ) {
	foreach ( $acf_patents as $item ) {
		if ( ! empty( $item['title'] ) ) {
			$patents_items[] = array(
				'kicker'      => (string) ( $item['kicker'] ?? '' ),
				'title'       => (string) $item['title'],
				'description' => (string) ( $item['description'] ?? '' ),
				'icon_url'    => goodnite_resolve_image_url( $item['icon'] ?? null, 'images/icons/patent-posture.png' ),
			);
		}
	}
}
if ( empty( $patents_items ) ) {
	$patents_items = array(
		array(
			'kicker'      => 'Advanced support system',
			'title'       => 'Posture Pro™',
			'description' => 'The patented Posture Pro spring system gives targeted support for spine and posture alignment, for undisturbed sleep.',
			'icon_url'    => goodnite_asset_url( 'images/icons/patent-posture.png' ),
		),
		array(
			'kicker'      => 'Comfort layers',
			'title'       => 'Pressure-Relief',
			'description' => 'Engineered comfort layers spread body pressure evenly to reduce tension points and help the body relax.',
			'icon_url'    => goodnite_asset_url( 'images/icons/patent-pressure.png' ),
		),
		array(
			'kicker'      => 'Ventilation system',
			'title'       => 'Airflow Max™',
			'description' => 'The patented Airflow Max design keeps air circulating, so the mattress stays fresh, cool and hygienic.',
			'icon_url'    => goodnite_asset_url( 'images/icons/patent-airflow.png' ),
		),
		array(
			'kicker'      => 'Anti-microbial protection',
			'title'       => 'Guard Shield™',
			'description' => 'Built-in protection helps inhibit the growth of bacteria, dust mites and mould for a healthier sleep environment.',
			'icon_url'    => goodnite_asset_url( 'images/icons/patent-shield.png' ),
		),
		array(
			'kicker'      => 'Edge support system',
			'title'       => 'Edge-Lock™',
			'description' => 'Reinforced edge support helps prevent sagging and roll-off, making more of the sleep surface usable.',
			'icon_url'    => goodnite_asset_url( 'images/icons/patent-edge.png' ),
		),
		array(
			'kicker'      => 'Long-lasting durability',
			'title'       => 'Dura-Core™',
			'description' => 'A high-density, resilient core is engineered for lasting performance and consistent comfort over the years.',
			'icon_url'    => goodnite_asset_url( 'images/icons/patent-core.png' ),
		),
	);
}

$tested_heading = $has_acf ? trim( (string) get_field( 'hosp_tested_heading', $post_id ) ) : '';
$tested_heading = '' !== $tested_heading ? $tested_heading : 'Tested for Long-Term Performance';
$tested_desc    = $has_acf ? trim( (string) get_field( 'hosp_tested_description', $post_id ) ) : '';
$tested_desc    = '' !== $tested_desc ? $tested_desc : 'How we check our mattresses and components for long-term performance.';
$tested_items   = array();
$acf_tested     = $has_acf ? get_field( 'hosp_tested_items', $post_id ) : null;
if ( ! empty( $acf_tested ) && is_array( $acf_tested ) ) {
	foreach ( $acf_tested as $item ) {
		if ( ! empty( $item['title'] ) ) {
			$tested_items[] = array(
				'title'       => (string) $item['title'],
				'description' => (string) ( $item['description'] ?? '' ),
			);
		}
	}
}
if ( empty( $tested_items ) ) {
	$tested_items = array(
		array( 'title' => 'Rolling', 'description' => 'Checks durability under continuous load cycles.' ),
		array( 'title' => 'Compression', 'description' => 'Measures firmness, support and material resilience.' ),
		array( 'title' => 'Edge durability', 'description' => 'Assesses edge support and structural strength.' ),
	);
}

// 7. Beyond the Mattress (Room Essentials).
$acc_heading   = $has_acf ? trim( (string) get_field( 'hosp_accessories_heading', $post_id ) ) : '';
$acc_heading   = '' !== $acc_heading ? $acc_heading : 'Beyond the Mattress';
$acc_desc      = $has_acf ? trim( (string) get_field( 'hosp_accessories_description', $post_id ) ) : '';
$acc_desc      = '' !== $acc_desc ? $acc_desc : 'Complete the room with sleep essentials and practical furnishings from the Goodnite hospitality catalogue.';
$acc_cta_label = $has_acf ? trim( (string) get_field( 'hosp_accessories_cta_label', $post_id ) ) : '';
$acc_cta_label = '' !== $acc_cta_label ? $acc_cta_label : 'Discuss a complete room package';
$acc_cta_url   = $has_acf ? trim( (string) get_field( 'hosp_accessories_cta_url', $post_id ) ) : '';
$acc_cta_url   = '' !== $acc_cta_url ? $acc_cta_url : '#enquiry';
$acc_cards     = array();
$acf_acc       = $has_acf ? get_field( 'hosp_accessories_cards', $post_id ) : null;
if ( ! empty( $acf_acc ) && is_array( $acf_acc ) ) {
	foreach ( $acf_acc as $card ) {
		if ( ! empty( $card['title'] ) ) {
			$acc_cards[] = array(
				'title'       => (string) $card['title'],
				'description' => (string) ( $card['description'] ?? '' ),
				'image_url'   => goodnite_resolve_image_url( $card['image'] ?? null, 'images/hospitality-essentials-pillows.webp' ),
				'alt'         => trim( (string) ( $card['alt'] ?? '' ) ) ?: (string) $card['title'],
			);
		}
	}
}
if ( empty( $acc_cards ) ) {
	$acc_cards = array(
		array(
			'title'       => 'Pillows & protection',
			'description' => 'Explore fibre, latex, memory foam and gel pillows, plus mattress protectors and toppers.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-essentials-pillows.webp' ),
			'alt'         => 'Three sizes of white hotel pillows beside a folded quilted mattress protector on a made bed',
		),
		array(
			'title'       => 'Bed & bath essentials',
			'description' => 'Ask about duvets, bedsheets and towels selected for hospitality rooms.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-essentials-bedbath.webp' ),
			'alt'         => 'Folded white duvet, bedsheets and towels on a bench at the foot of a hotel bed',
		),
		array(
			'title'       => 'Room foundations',
			'description' => 'Headboards, bed bases and rollaway beds help complete the room plan.',
			'image_url'   => goodnite_asset_url( 'images/hospitality-essentials-foundations.webp' ),
			'alt'         => 'Beige tufted upholstered headboard with matching bed base and mattress in a hotel room',
		),
	);
}

// 8. Process Steps.
$process_heading = $has_acf ? trim( (string) get_field( 'hosp_process_heading', $post_id ) ) : '';
$process_heading = '' !== $process_heading ? $process_heading : 'From First Conversation to Finished Rooms';
$process_steps   = array();
$acf_process     = $has_acf ? get_field( 'hosp_process_steps', $post_id ) : null;
if ( ! empty( $acf_process ) && is_array( $acf_process ) ) {
	foreach ( $acf_process as $step ) {
		if ( ! empty( $step['title'] ) ) {
			$process_steps[] = array(
				'title'       => (string) $step['title'],
				'description' => (string) ( $step['description'] ?? '' ),
				'icon_url'    => goodnite_resolve_image_url( $step['icon'] ?? null, 'images/icons/step-share.png' ),
			);
		}
	}
}
if ( empty( $process_steps ) ) {
	$process_steps = array(
		array(
			'title'       => 'Share your project',
			'description' => 'Tell us about your property, rooms and timeline. A few details are enough to begin.',
			'icon_url'    => goodnite_asset_url( 'images/icons/step-share.png' ),
		),
		array(
			'title'       => 'Match the range',
			'description' => 'We recommend Goodnite mattresses that fit your guests, brand standard and budget.',
			'icon_url'    => goodnite_asset_url( 'images/icons/step-match.png' ),
		),
		array(
			'title'       => 'Review and refine',
			'description' => 'Our team works through specifications with you and your design or procurement partners.',
			'icon_url'    => goodnite_asset_url( 'images/icons/step-review.png' ),
		),
		array(
			'title'       => 'Plan supply',
			'description' => 'We align on quantities and delivery so your rooms are ready when you are.',
			'icon_url'    => goodnite_asset_url( 'images/icons/step-supply.png' ),
		),
	);
}

// 9. FAQs.
$faq_heading = $has_acf ? trim( (string) get_field( 'hosp_faq_heading', $post_id ) ) : '';
$faq_heading = '' !== $faq_heading ? $faq_heading : 'Questions About Getting Started';
$faqs        = array();
$acf_faqs    = $has_acf ? get_field( 'hosp_faqs', $post_id ) : null;
if ( ! empty( $acf_faqs ) && is_array( $acf_faqs ) ) {
	foreach ( $acf_faqs as $faq ) {
		if ( ! empty( $faq['question'] ) ) {
			$faqs[] = array(
				'question' => (string) $faq['question'],
				'answer'   => (string) ( $faq['answer'] ?? '' ),
			);
		}
	}
}
if ( empty( $faqs ) ) {
	$faqs = array(
		array(
			'question' => 'Is sending an enquiry a commitment?',
			'answer'   => 'No. An enquiry simply starts a conversation so our team can understand your project. There is no obligation to proceed.',
		),
		array(
			'question' => 'What do I need to share?',
			'answer'   => 'Just your name, mobile number, property or company name and city. Our team will collect project details when we speak.',
		),
		array(
			'question' => 'Who will contact me, and how?',
			'answer'   => 'A member of the Goodnite hospitality team will call you on the mobile number you share.',
		),
		array(
			'question' => 'Which mattresses suit hospitality projects?',
			'answer'   => 'Our dedicated hospitality collection includes Royal Kingdom, Crown Jewel, Signature ET, Dual Comfort and Posture Coil. We can help compare their constructions and comfort for your rooms.',
		),
		array(
			'question' => 'Can we compare comfort levels before choosing?',
			'answer'   => 'Yes. Royal Kingdom and Crown Jewel are rated extra plush, while Signature ET, Dual Comfort and Posture Coil are rated plush. Dual Comfort is also reversible, with a soft side and a firm side. Share your room types and preferred feel, and our team can help narrow the options.',
		),
		array(
			'question' => 'Can you help with room specifications and quantities?',
			'answer'   => 'Yes. Send us your details and our hospitality team will discuss room count, bed sizes, specifications and timeline with you.',
		),
		array(
			'question' => 'Can we enquire about other room essentials?',
			'answer'   => 'Yes. The hospitality catalogue also includes pillows, protectors, toppers, bedding, towels, headboards, bed bases and rollaway beds. Tell our team what your project needs when they contact you.',
		),
	);
}

// 10. Project Enquiry.
$enquiry_heading = $has_acf ? trim( (string) get_field( 'hosp_enquiry_heading', $post_id ) ) : '';
$enquiry_heading = '' !== $enquiry_heading ? $enquiry_heading : 'Tell Us About Your Project';
$enquiry_desc    = $has_acf ? trim( (string) get_field( 'hosp_enquiry_description', $post_id ) ) : '';
$enquiry_desc    = '' !== $enquiry_desc ? $enquiry_desc : 'Share the basics and our hospitality team will get in touch to understand your needs. No procurement detail needed at this stage.';
$enquiry_img_raw = $has_acf ? get_field( 'hosp_enquiry_image', $post_id ) : null;
$enquiry_img_url = goodnite_resolve_image_url( $enquiry_img_raw, 'images/hospitality-enquiry.webp' );
$enquiry_img_alt = $has_acf ? trim( (string) get_field( 'hosp_enquiry_image_alt', $post_id ) ) : '';
if ( '' === $enquiry_img_alt && is_array( $enquiry_img_raw ) && ! empty( $enquiry_img_raw['alt'] ) ) {
	$enquiry_img_alt = (string) $enquiry_img_raw['alt'];
}
$enquiry_img_alt = '' !== $enquiry_img_alt ? $enquiry_img_alt : 'Mattress fabric swatches, a cutaway foam sample and a notebook on a marble table beside a hotel window';

$privacy_url = get_privacy_policy_url() ? get_privacy_policy_url() : goodnite_url( '/privacy' );

$has_post_error   = isset( $_GET['enquiry_status'] ) && 'error' === $_GET['enquiry_status'];
$has_post_success = isset( $_GET['enquiry_status'] ) && 'success' === $_GET['enquiry_status'];
?>
<main id="main-content" class="inner-page">
	<section class="hero" aria-labelledby="hospitality-title">
		<div class="hero-media">
			<picture class="goodnite-picture">
				<source media="(max-width: 767px)" srcset="<?php echo esc_url( $hero_mobile_url ); ?>">
				<img src="<?php echo esc_url( $hero_desktop_url ); ?>" alt="<?php echo esc_attr( $hero_alt ); ?>" width="1672" height="941" fetchpriority="high" decoding="async">
			</picture>
		</div>
		<div class="container-shell hero-content">
			<div class="hero-copy">
				<h1 id="hospitality-title"><?php echo esc_html( $hero_title ); ?></h1>
				<p><?php echo esc_html( $hero_desc ); ?></p>
				<div class="hero-actions">
					<a class="button-link primary focus-ring" href="<?php echo esc_url( 0 === strpos( $hero_pri_url, '#' ) ? $hero_pri_url : goodnite_url( $hero_pri_url ) ); ?>"><?php echo esc_html( $hero_pri_label ); ?></a>
					<a class="button-link secondary-light focus-ring" href="<?php echo esc_url( 0 === strpos( $hero_sec_url, '#' ) ? $hero_sec_url : goodnite_url( $hero_sec_url ) ); ?>"><?php echo esc_html( $hero_sec_label ); ?></a>
				</div>
			</div>
		</div>
	</section>

	<nav class="container-shell inner-breadcrumbs" hidden aria-label="<?php esc_attr_e( 'Breadcrumb', 'goodnite' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'goodnite' ); ?></a>
		<span aria-hidden="true">/</span>
		<span><?php echo esc_html( $page_title ); ?></span>
	</nav>

	<section class="section section--white" id="clients" data-section="clients" aria-labelledby="clients-heading">
		<div class="container-shell">
			<div class="reveal inner-intro inner-intro--clients">
				<h2 id="clients-heading"><?php echo esc_html( $clients_heading ); ?></h2>
			</div>
			<ul class="reveal inner-logos" aria-label="<?php esc_attr_e( 'Hospitality client portfolio', 'goodnite' ); ?>">
				<?php foreach ( $client_logos as $logo ) : ?>
					<li><img src="<?php echo esc_url( $logo['url'] ); ?>" alt="<?php echo esc_attr( $logo['name'] ); ?>" loading="lazy" decoding="async"></li>
				<?php endforeach; ?>
			</ul>
			<button class="inner-logos-more" type="button" aria-expanded="false">
				<span data-inner-logos-label><?php esc_html_e( 'View more', 'goodnite' ); ?></span>
				<?php echo goodnite_icon( 'chevron-down', 16, 1.8 ); ?>
			</button>
		</div>
	</section>

	<section class="section section--warm" data-section="scale" aria-labelledby="scale-heading">
		<div class="container-shell legacy-grid inner-split">
			<div class="reveal legacy-image">
				<picture class="goodnite-picture">
					<img src="<?php echo esc_url( $scale_img_url ); ?>" alt="<?php echo esc_attr( $scale_img_alt ); ?>" width="1152" height="1440" loading="lazy" decoding="async">
				</picture>
			</div>
			<div class="reveal legacy-copy" style="--reveal-delay:80ms">
				<h2 id="scale-heading"><?php echo esc_html( $scale_heading ); ?></h2>
				<p><?php echo esc_html( $scale_body ); ?></p>
				<div class="inner-stats">
					<?php foreach ( $scale_stats as $stat ) : ?>
						<div>
							<strong<?php echo ! empty( $stat['is_static'] ) ? ' data-static-stat' : ''; ?>><?php echo esc_html( $stat['value'] ); ?></strong>
							<span><?php echo esc_html( $stat['label'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>

	<section class="gn-home-collections section collections-section section--page" data-section="solutions" aria-labelledby="solutions-heading">
		<div class="container-shell">
			<div class="reveal inner-intro inner-intro--clients">
				<h2 id="solutions-heading"><?php echo esc_html( $solutions_heading ); ?></h2>
				<p><?php echo esc_html( $solutions_desc ); ?></p>
			</div>
			<div class="collection-grid">
				<?php foreach ( $solutions_cards as $index => $card ) : ?>
					<div class="reveal" style="--reveal-delay:<?php echo esc_attr( (string) ( $index * 80 ) ); ?>ms">
						<div class="collection-card">
							<div class="collection-image">
								<img src="<?php echo esc_url( $card['image_url'] ); ?>" alt="<?php echo esc_attr( $card['alt'] ); ?>" width="<?php echo esc_attr( (string) $card['width'] ); ?>" height="<?php echo esc_attr( (string) $card['height'] ); ?>" loading="lazy" decoding="async">
							</div>
							<div class="collection-meta">
								<div>
									<h3><?php echo esc_html( $card['title'] ); ?></h3>
									<p><?php echo esc_html( $card['description'] ); ?></p>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="products-carousel-dots collection-carousel-dots" role="tablist" aria-label="<?php esc_attr_e( 'Choose solution', 'goodnite' ); ?>"></div>
		</div>
	</section>

	<section class="section section--white hospitality-range" id="range" aria-labelledby="hospitality-range-heading">
		<div class="container-shell">
			<div class="reveal inner-intro">
				<h2 id="hospitality-range-heading"><?php echo esc_html( $range_heading ); ?></h2>
				<p><?php echo esc_html( $range_desc ); ?></p>
			</div>
			<div class="hospitality-range__grid">
				<?php foreach ( $range_items as $item ) : ?>
					<article class="reveal hospitality-range__item">
						<div class="hospitality-range__image">
							<img src="<?php echo esc_url( $item['image_url'] ); ?>" alt="<?php echo esc_attr( $item['alt'] ); ?>" width="<?php echo esc_attr( (string) $item['width'] ); ?>" height="<?php echo esc_attr( (string) $item['height'] ); ?>" loading="lazy" decoding="async">
						</div>
						<h3><?php echo esc_html( $item['title'] ); ?></h3>
						<p><?php echo esc_html( $item['description'] ); ?></p>
						<a href="<?php echo esc_url( 0 === strpos( $item['url'], '#' ) ? $item['url'] : goodnite_url( $item['url'] ) ); ?>" class="button-link text" aria-label="<?php echo esc_attr( sprintf( __( 'Learn more about %s', 'goodnite' ), $item['title'] ) ); ?>">
							<?php echo esc_html( $item['cta_label'] ); ?>
							<?php echo goodnite_icon( 'arrow-up-right', 16, 1.8 ); ?>
						</a>
					</article>
				<?php endforeach; ?>
			</div>
			<div class="products-carousel-controls hospitality-range__controls" aria-label="<?php esc_attr_e( 'Made for Hospitality carousel controls', 'goodnite' ); ?>">
				<button class="products-carousel-arrow hospitality-range__prev" type="button" aria-label="<?php esc_attr_e( 'Previous hospitality mattress', 'goodnite' ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
				</button>
				<div class="products-carousel-dots hospitality-range__dots" role="tablist" aria-label="<?php esc_attr_e( 'Choose hospitality mattress', 'goodnite' ); ?>"></div>
				<button class="products-carousel-arrow hospitality-range__next" type="button" aria-label="<?php esc_attr_e( 'Next hospitality mattress', 'goodnite' ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
				</button>
			</div>
		</div>
	</section>

	<section class="section section--warm" data-section="patents" aria-labelledby="patents-heading">
		<div class="container-shell">
			<div class="reveal inner-intro">
				<h2 id="patents-heading"><?php echo esc_html( $patents_heading ); ?></h2>
				<p><?php echo esc_html( $patents_desc ); ?></p>
			</div>
			<ul class="inner-tech">
				<?php foreach ( $patents_items as $patent ) : ?>
					<li class="reveal">
						<img class="inner-icon" src="<?php echo esc_url( $patent['icon_url'] ); ?>" alt="" width="72" height="72" loading="lazy" decoding="async">
						<span class="inner-tech__kicker"><?php echo esc_html( $patent['kicker'] ); ?></span>
						<button class="inner-tech-toggle" type="button" aria-expanded="false">
							<h3><?php echo esc_html( $patent['title'] ); ?></h3>
							<svg class="inner-tech-toggle__icon" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
						</button>
						<p><?php echo esc_html( $patent['description'] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="reveal hospitality-tested">
				<div class="hospitality-tested__lead">
					<h3><?php echo esc_html( $tested_heading ); ?></h3>
					<p><?php echo esc_html( $tested_desc ); ?></p>
				</div>
				<ul class="hospitality-tested__list">
					<?php foreach ( $tested_items as $tested ) : ?>
						<li>
							<h4><?php echo esc_html( $tested['title'] ); ?></h4>
							<p><?php echo esc_html( $tested['description'] ); ?></p>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</section>

	<section class="gn-home-collections section collections-section section--page hospitality-accessories" aria-labelledby="accessories-heading">
		<div class="container-shell">
			<div class="reveal hospitality-head">
				<div class="inner-intro">
					<h2 id="accessories-heading"><?php echo esc_html( $acc_heading ); ?></h2>
					<p><?php echo esc_html( $acc_desc ); ?></p>
				</div>
				<a class="button-link text" href="<?php echo esc_url( 0 === strpos( $acc_cta_url, '#' ) ? $acc_cta_url : goodnite_url( $acc_cta_url ) ); ?>" data-enquiry-product="Accessories and room essentials">
					<?php echo esc_html( $acc_cta_label ); ?>
					<?php echo goodnite_icon( 'arrow-up-right', 16, 1.8 ); ?>
				</a>
			</div>
			<div class="collection-grid hospitality-accessories__grid">
				<?php foreach ( $acc_cards as $index => $card ) : ?>
					<div class="reveal" style="--reveal-delay:<?php echo esc_attr( (string) ( $index * 80 ) ); ?>ms">
						<div class="collection-card">
							<div class="collection-image">
								<img src="<?php echo esc_url( $card['image_url'] ); ?>" alt="<?php echo esc_attr( $card['alt'] ); ?>" width="1086" height="1448" loading="lazy" decoding="async">
							</div>
							<div class="collection-meta">
								<div>
									<h3><?php echo esc_html( $card['title'] ); ?></h3>
									<p><?php echo esc_html( $card['description'] ); ?></p>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="products-carousel-dots collection-carousel-dots" role="tablist" aria-label="<?php esc_attr_e( 'Choose room essential', 'goodnite' ); ?>"></div>
			<div class="inner-cta-row">
				<a class="button-link text" href="<?php echo esc_url( 0 === strpos( $acc_cta_url, '#' ) ? $acc_cta_url : goodnite_url( $acc_cta_url ) ); ?>" data-enquiry-product="Accessories and room essentials">
					<?php echo esc_html( $acc_cta_label ); ?>
					<?php echo goodnite_icon( 'arrow-up-right', 16, 1.8 ); ?>
				</a>
			</div>
		</div>
	</section>

	<section class="section section--dark" data-section="process" aria-labelledby="process-heading">
		<div class="container-shell">
			<div class="reveal inner-intro">
				<h2 id="process-heading"><?php echo esc_html( $process_heading ); ?></h2>
			</div>
			<ol class="inner-steps">
				<?php foreach ( $process_steps as $index => $step ) : ?>
					<li class="reveal"<?php echo $index > 0 ? ' style="--reveal-delay:' . esc_attr( (string) ( $index * 80 ) ) . 'ms"' : ''; ?>>
						<img class="inner-icon inner-icon--light" src="<?php echo esc_url( $step['icon_url'] ); ?>" alt="" width="72" height="72" loading="lazy" decoding="async">
						<h3><?php echo esc_html( $step['title'] ); ?></h3>
						<p><?php echo esc_html( $step['description'] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>

	<section class="section section--white" data-section="faq" aria-labelledby="faq-heading">
		<div class="container-shell inner-faq">
			<div class="reveal inner-intro">
				<h2 id="faq-heading"><?php echo esc_html( $faq_heading ); ?></h2>
			</div>
			<div class="reveal">
				<?php foreach ( $faqs as $faq ) : ?>
					<details>
						<summary><?php echo esc_html( $faq['question'] ); ?></summary>
						<p><?php echo esc_html( $faq['answer'] ); ?></p>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="section section--warm" id="enquiry" data-section="enquiry" aria-labelledby="enquiry-heading">
		<div class="container-shell inner-enquiry">
			<div class="reveal inner-enquiry__image">
				<img src="<?php echo esc_url( $enquiry_img_url ); ?>" alt="<?php echo esc_attr( $enquiry_img_alt ); ?>" width="1200" height="900" loading="lazy" decoding="async">
			</div>
			<div class="inner-enquiry__content">
				<div class="inner-enquiry__copy">
					<h2 id="enquiry-heading"><?php echo esc_html( $enquiry_heading ); ?></h2>
					<p><?php echo esc_html( $enquiry_desc ); ?></p>
				</div>
				<form class="reveal inner-form" data-enquiry-form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate aria-label="<?php esc_attr_e( 'Hospitality project enquiry', 'goodnite' ); ?>" style="--reveal-delay:80ms">
					<input type="hidden" name="action" value="goodnite_submit_hospitality">
					<input type="hidden" name="page_id" value="<?php echo esc_attr( (string) $post_id ); ?>">
					<input type="hidden" name="interest" value="">
					<?php wp_nonce_field( 'goodnite_hospitality_enquiry_action', 'goodnite_hospitality_nonce' ); ?>
					<div style="display:none;" aria-hidden="true">
						<input type="text" name="goodnite_hp" value="" tabindex="-1" autocomplete="off">
					</div>
					<fieldset>
						<div class="inner-form__row">
							<label for="hosp-name">
								<span><?php esc_html_e( 'Name', 'goodnite' ); ?></span>
								<input id="hosp-name" name="name" type="text" autocomplete="name" minlength="2" maxlength="80" pattern="[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ .'-]*" required>
							</label>
							<label for="hosp-phone">
								<span><?php esc_html_e( 'Mobile', 'goodnite' ); ?></span>
								<span class="inner-form__phone">
									<span class="inner-form__phone-prefix" aria-hidden="true">+91</span>
									<input id="hosp-phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" minlength="10" maxlength="10" pattern="[6-9][0-9]{9}" aria-label="<?php esc_attr_e( 'Mobile number without country code', 'goodnite' ); ?>" required>
								</span>
							</label>
						</div>
						<div class="inner-form__row">
							<label for="hosp-company">
								<span><?php esc_html_e( 'Property or company name', 'goodnite' ); ?></span>
								<input id="hosp-company" name="company" type="text" autocomplete="organization" maxlength="120" required>
							</label>
							<label for="hosp-city">
								<span><?php esc_html_e( 'State', 'goodnite' ); ?></span>
								<select id="hosp-city" name="city" autocomplete="address-level1" required>
									<option value=""><?php esc_html_e( 'Select state', 'goodnite' ); ?></option>
									<option value="Andhra Pradesh">Andhra Pradesh</option>
									<option value="Arunachal Pradesh">Arunachal Pradesh</option>
									<option value="Assam">Assam</option>
									<option value="Bihar">Bihar</option>
									<option value="Chhattisgarh">Chhattisgarh</option>
									<option value="Delhi">Delhi</option>
									<option value="Goa">Goa</option>
									<option value="Gujarat">Gujarat</option>
									<option value="Haryana">Haryana</option>
									<option value="Himachal Pradesh">Himachal Pradesh</option>
									<option value="Jammu and Kashmir">Jammu and Kashmir</option>
									<option value="Jharkhand">Jharkhand</option>
									<option value="Karnataka">Karnataka</option>
									<option value="Kerala">Kerala</option>
									<option value="Madhya Pradesh">Madhya Pradesh</option>
									<option value="Maharashtra">Maharashtra</option>
									<option value="Manipur">Manipur</option>
									<option value="Meghalaya">Meghalaya</option>
									<option value="Mizoram">Mizoram</option>
									<option value="Nagaland">Nagaland</option>
									<option value="Odisha">Odisha</option>
									<option value="Punjab">Punjab</option>
									<option value="Rajasthan">Rajasthan</option>
									<option value="Sikkim">Sikkim</option>
									<option value="Tamil Nadu">Tamil Nadu</option>
									<option value="Telangana">Telangana</option>
									<option value="Tripura">Tripura</option>
									<option value="Uttar Pradesh">Uttar Pradesh</option>
									<option value="Uttarakhand">Uttarakhand</option>
									<option value="West Bengal">West Bengal</option>
								</select>
							</label>
						</div>
					</fieldset>
					<label class="inner-form__consent">
						<input type="checkbox" name="consent" required>
						<span>
							<?php
							printf(
								/* translators: %s: Privacy Policy link */
								wp_kses(
									__( 'I agree to be contacted by Goodnite about this enquiry. See our <a href="%s">Privacy Policy</a>.', 'goodnite' ),
									array(
										'a' => array(
											'href' => array(),
										),
									)
								),
								esc_url( $privacy_url )
							);
							?>
						</span>
					</label>
					<p class="inner-form__error" data-enquiry-error role="alert" <?php echo $has_post_error ? '' : 'hidden'; ?>>
						<?php esc_html_e( 'Please check the highlighted fields and try again.', 'goodnite' ); ?>
					</p>
					<p class="inner-form__success" data-enquiry-success role="status" <?php echo $has_post_success ? '' : 'hidden'; ?>>
						<?php esc_html_e( 'Thanks. Our hospitality team will be in touch shortly.', 'goodnite' ); ?>
					</p>
					<button class="button-link primary focus-ring inner-form__submit" type="submit">
						<?php esc_html_e( 'Send Enquiry', 'goodnite' ); ?> <span aria-hidden="true">&rarr;</span>
					</button>
				</form>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();
