<?php
/**
 * SolveBeam Connector for Gravity Forms and FreeScout
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsFreeScout
 *
 * @wordpress-plugin
 * Plugin Name:       SolveBeam Connector for Gravity Forms and FreeScout
 * Plugin URI:        https://www.solvebeam.com/wordpress/plugins/solvebeam-connector-for-gravity-forms-and-freescout/
 * Description:       Send Gravity Forms entries to FreeScout as conversations, with links back and forth between the entry and the conversation.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.3
 * Requires Plugins:  gravityforms
 * Author:            SolveBeam
 * Author URI:        https://www.solvebeam.com/
 * Text Domain:       solvebeam-connector-for-gravity-forms-and-freescout
 * Domain Path:       /languages/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * GitHub URI:        https://github.com/solvebeam/solvebeam-connector-for-gravity-forms-and-freescout
 */

declare(strict_types=1);

namespace SolveBeam\GravityFormsFreeScout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function (): void {
	$autoload_path = __DIR__ . '/vendor/autoload_packages.php';

	if ( \file_exists( $autoload_path ) ) {
		require_once $autoload_path;
	}

	\add_action(
		'gform_loaded',
		static function (): void {
			\GFForms::include_feed_addon_framework();

			\GFAddOn::register( AddOn::class );
		}
	);
} )();
