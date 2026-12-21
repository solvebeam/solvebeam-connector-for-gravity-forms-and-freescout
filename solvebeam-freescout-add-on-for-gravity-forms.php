<?php
/**
 * SolveBeam FreeScout Add-On for Gravity Forms
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsFreeScout
 *
 * @wordpress-plugin
 * Plugin Name:       SolveBeam FreeScout Add-On for Gravity Forms
 * Plugin URI:        https://www.solvebeam.com/wordpress/plugins/solvebeam-freescout-add-on-for-gravity-forms/
 * Description:       Send Gravity Forms entries to FreeScout as conversations, with links back and forth between the entry and the conversation.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.3
 * Requires Plugins:  gravityforms
 * Author:            SolveBeam
 * Author URI:        https://www.solvebeam.com/
 * Text Domain:       solvebeam-freescout-add-on-for-gravity-forms
 * Domain Path:       /languages/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * GitHub URI:        https://github.com/solvebeam/solvebeam-freescout-add-on-for-gravity-forms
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
