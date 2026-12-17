<?php
/**
 * Goodnite Catalog Import / Export module loader.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/catalog-sync/xlsx.php';
require_once __DIR__ . '/catalog-sync/schema.php';
require_once __DIR__ . '/catalog-sync/importer.php';
require_once __DIR__ . '/catalog-sync/exporter.php';

if ( is_admin() ) {
	require_once __DIR__ . '/catalog-sync/admin.php';
}
