<?php
/**
 * Demo data for the screenshots.
 *
 * Creates a support form with a FreeScout feed and a few fictitious entries,
 * and points the add-on to the fictitious FreeScout API of
 * `freescout-api.php`, so the screenshots show a realistic site without a
 * real FreeScout. Nothing here sends email or talks to another server.
 *
 * Usage, through `wp-env`:
 *
 *     wp eval-file scripts/screenshots/seed.php seed
 *     wp eval-file scripts/screenshots/seed.php clean
 *     wp eval-file scripts/screenshots/seed.php state
 *
 * The IDs and the previous option values are remembered in the
 * `solvebeam_freescout_screenshots` option, `clean` removes and restores it
 * all.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsFreeScout
 */

namespace SolveBeam\GravityFormsFreeScout\Screenshots;

use WP_CLI;

/**
 * Seed state: the IDs the screenshots need and the previous option values.
 *
 * @return array<string, mixed>
 */
function get_state(): array {
	$state = \get_option( 'solvebeam_freescout_screenshots', [] );

	return \is_array( $state ) ? $state : [];
}

/**
 * Update the seed state.
 *
 * @param array<string, mixed> $data Data.
 * @return void
 */
function update_state( array $data ): void {
	\update_option( 'solvebeam_freescout_screenshots', \array_merge( get_state(), $data ), false );
}

/**
 * Set an option and remember the previous value, once.
 *
 * @param string $name  Option name.
 * @param mixed  $value Value.
 * @return void
 */
function set_option( string $name, mixed $value ): void {
	$state = get_state();

	$previous = $state['options'] ?? [];

	if ( ! \array_key_exists( $name, $previous ) ) {
		$previous[ $name ] = \get_option( $name, null );

		update_state( [ 'options' => $previous ] );
	}

	\update_option( $name, $value );
}

/**
 * Path of the must-use plugin that loads the fictitious FreeScout API.
 *
 * @return string
 */
function mu_plugin_file(): string {
	return \WPMU_PLUGIN_DIR . '/solvebeam-freescout-screenshots.php';
}

/**
 * No email and no requests to other servers while seeding.
 *
 * @return void
 */
function prevent_side_effects(): void {
	\add_filter( 'pre_wp_mail', '__return_false' );

	\add_filter(
		'pre_http_request',
		function ( $preempt ) {
			if ( false !== $preempt ) {
				return $preempt;
			}

			return new \WP_Error( 'solvebeam_freescout_screenshots', 'HTTP requests are disabled while seeding.' );
		},
		20
	);
}

/**
 * Seed the settings, form, feed and entries.
 *
 * @return void
 */
function seed(): void {
	if ( ! \class_exists( 'GFAPI' ) ) {
		WP_CLI::error( 'Gravity Forms is not active.' );
	}

	/*
	 * The admin pages load the mailboxes and users from the FreeScout API,
	 * so load the fictitious API in every request through a must-use
	 * plugin, and in this request directly.
	 */
	\wp_mkdir_p( \WPMU_PLUGIN_DIR );

	$mu_plugin = <<<'PHP'
		<?php
		// Fictitious FreeScout API for the screenshots, `seed.php clean` removes this file.
		require WP_PLUGIN_DIR . '/solvebeam-freescout-add-on-for-gravity-forms-dev/scripts/screenshots/freescout-api.php';

		PHP;

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_file_put_contents -- WP-CLI script in `wp-env`.
	\file_put_contents( mu_plugin_file(), $mu_plugin );

	require_once __DIR__ . '/freescout-api.php';

	\delete_option( 'solvebeam_freescout_screenshots_conversation_id' );
	\delete_option( 'solvebeam_freescout_screenshots_thread_id' );

	set_option(
		'gravityformsaddon_solvebeam-freescout-add-on-for-gravity-forms_settings',
		[
			'url'          => 'https://freescout.example.com',
			'api_key'      => 'screenshots',
			'note_user_id' => '1',
		]
	);

	// A site name instead of the `wp-env` directory name in the admin bar.
	set_option( 'blogname', 'Example' );

	// No Gravity Forms onboarding wizard.
	set_option( 'gform_pending_installation', 0 );

	$form_id = \GFAPI::add_form(
		[
			'title'                => 'Contact support',
			'labelPlacement'       => 'top_label',
			'descriptionPlacement' => 'below',
			'button'               => [
				'type' => 'text',
				'text' => 'Send',
			],
			'fields'               => [
				[
					'id'         => 1,
					'type'       => 'name',
					'label'      => 'Name',
					'nameFormat' => 'advanced',
					'isRequired' => true,
					'inputs'     => [
						[
							'id'    => '1.3',
							'label' => 'First',
						],
						[
							'id'    => '1.6',
							'label' => 'Last',
						],
					],
				],
				[
					'id'         => 2,
					'type'       => 'email',
					'label'      => 'Email',
					'isRequired' => true,
				],
				[
					'id'          => 3,
					'type'        => 'phone',
					'label'       => 'Phone',
					'phoneFormat' => 'international',
				],
				[
					'id'         => 4,
					'type'       => 'select',
					'label'      => 'Topic',
					'isRequired' => true,
					'choices'    => [
						[
							'text'  => 'Question',
							'value' => 'Question',
						],
						[
							'text'  => 'Problem',
							'value' => 'Problem',
						],
						[
							'text'  => 'Feature request',
							'value' => 'Feature request',
						],
					],
				],
				[
					'id'         => 5,
					'type'       => 'textarea',
					'label'      => 'Message',
					'isRequired' => true,
				],
			],
		]
	);

	if ( \is_wp_error( $form_id ) ) {
		WP_CLI::error( $form_id );
	}

	update_state( [ 'form_id' => $form_id ] );

	$feed_id = \GFAPI::add_feed(
		$form_id,
		[
			'feed_name'                        => 'Support mailbox',
			'mailbox_id'                       => '1',
			'conversation_type'                => 'email',
			'status'                           => 'active',
			'assign_to'                        => '',
			'tags'                             => 'website, {Topic:4}',
			'imported'                         => '0',
			'feed_condition_conditional_logic' => '0',
			'field_map_customer_email'         => '2',
			'field_map_customer_firstName'     => '1.3',
			'field_map_customer_lastName'      => '1.6',
			'field_map_customer_phone'         => '3',
			'subject'                          => '{Topic:4}: {form_title}',
			'message'                          => '{all_fields}',
		],
		'solvebeam-freescout-add-on-for-gravity-forms'
	);

	if ( \is_wp_error( $feed_id ) ) {
		WP_CLI::error( $feed_id );
	}

	update_state( [ 'feed_id' => $feed_id ] );

	// Columns of the entry list, with the FreeScout conversation.
	\GFFormsModel::update_grid_column_meta( $form_id, [ '1.3', '1.6', '2', '4', 'solvebeam_freescout_conversation_id' ] );

	$entries = [
		[ 'Emma', 'de Vries', 'emma@example.org', '+31 6 12345678', 'Question', 'Can I change the email address of my account? I moved to a new company and would like to receive the invoices at my new address.' ],
		[ 'Lucas', 'Jansen', 'lucas@example.org', '', 'Problem', 'The download link in the order confirmation does not work, it says the link has expired.' ],
		[ 'Sophie', 'Bakker', 'sophie@example.org', '+31 6 23456789', 'Feature request', 'It would be great if the export also included the customer phone numbers.' ],
		[ 'Daan', 'Visser', 'daan@example.org', '', 'Question', 'Do you offer a discount for non-profit organizations?' ],
		[ 'Julia', 'Smit', 'julia@example.org', '+31 6 34567890', 'Problem', 'After the update my license key is no longer accepted. I have attached a screenshot of the error.' ],
	];

	$entry_ids = [];

	foreach ( $entries as $index => $values ) {
		// Gravity Forms caches the submission of a form within a request.
		\GFFormDisplay::$submission = [];

		$_POST = [];

		$result = \GFAPI::submit_form(
			$form_id,
			[
				'input_1_3' => $values[0],
				'input_1_6' => $values[1],
				'input_2'   => $values[2],
				'input_3'   => $values[3],
				'input_4'   => $values[4],
				'input_5'   => $values[5],
			]
		);

		if ( \is_wp_error( $result ) || empty( $result['is_valid'] ) ) {
			WP_CLI::error( \sprintf( 'Entry %d (%s %s) is not valid: %s', $index + 1, $values[0], $values[1], \wp_json_encode( \is_wp_error( $result ) ? $result->get_error_messages() : $result['validation_messages'] ) ) );
		}

		$entry_id = (int) $result['entry_id'];

		// Spread the entries over the last days, the newest first.
		$date = \gmdate( 'Y-m-d H:i:s', \time() - ( \count( $entries ) - 1 - $index ) * 7 * \HOUR_IN_SECONDS - 25 * \MINUTE_IN_SECONDS );

		\GFAPI::update_entry_property( $entry_id, 'date_created', $date );

		// The page with the form, the CLI has no URL.
		\GFAPI::update_entry_property( $entry_id, 'source_url', \home_url( '/support/' ) );

		$entry_ids[] = $entry_id;

		WP_CLI::line( \sprintf( '[%d/%d] Entry %d (%s %s): FreeScout conversation %s', $index + 1, \count( $entries ), $entry_id, $values[0], $values[1], (string) \gform_get_meta( $entry_id, 'solvebeam_freescout_conversation_id' ) ) );
	}

	update_state(
		[
			'entry_ids' => $entry_ids,
			// The newest entry for the entry detail screenshot.
			'entry_id'  => \end( $entry_ids ),
		]
	);

	WP_CLI::success( \sprintf( 'Seeded form %d, feed %d and %d entries.', $form_id, $feed_id, \count( $entry_ids ) ) );
}

/**
 * Remove the demo data and restore the options.
 *
 * @return void
 */
function clean(): void {
	$state = get_state();

	if ( \array_key_exists( 'form_id', $state ) && \class_exists( 'GFAPI' ) ) {
		// Also deletes the feeds and entries of the form.
		\GFAPI::delete_form( (int) $state['form_id'] );
	}

	foreach ( $state['options'] ?? [] as $name => $value ) {
		if ( null === $value ) {
			\delete_option( $name );

			continue;
		}

		\update_option( $name, $value );
	}

	if ( \file_exists( mu_plugin_file() ) ) {
		\wp_delete_file( mu_plugin_file() );
	}

	\delete_option( 'solvebeam_freescout_screenshots_conversation_id' );
	\delete_option( 'solvebeam_freescout_screenshots_thread_id' );
	\delete_option( 'solvebeam_freescout_screenshots' );

	WP_CLI::success( 'Removed the demo data.' );
}

/**
 * Run the command.
 *
 * @param array<int, string> $arguments Arguments.
 * @return void
 */
function run( array $arguments ): void {
	$command = $arguments[0] ?? '';

	switch ( $command ) {
		case 'state':
			// One line of JSON, for `seedState()` in `wp.js`.
			WP_CLI::line( (string) \wp_json_encode( \array_merge( get_state(), [ 'home' => \home_url() ] ) ) );

			return;
		case 'seed':
			prevent_side_effects();

			// Start clean, so seeding twice does not duplicate the data.
			clean();
			seed();

			return;
		case 'clean':
			clean();

			return;
		default:
			WP_CLI::error( 'Usage: wp eval-file seed.php <seed|clean|state>' );
	}
}

run( $args );
