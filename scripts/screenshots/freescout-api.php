<?php
/**
 * Fictitious FreeScout API for the screenshots.
 *
 * Answers the requests of the add-on to `https://freescout.example.com/api/`
 * with fictitious mailboxes and users, and with IDs for new conversations
 * and threads. `seed.php` loads this file as must-use plugin while the
 * screenshots are taken, so no real FreeScout or API key is needed.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsFreeScout
 */

declare(strict_types=1);

namespace SolveBeam\GravityFormsFreeScout\Screenshots;

/**
 * Response in the format of the WordPress HTTP API.
 *
 * @param int                   $status  Status.
 * @param array<string, mixed>  $body    Body.
 * @param array<string, string> $headers Headers.
 * @return array<string, mixed>
 */
function response( int $status, array $body = [], array $headers = [] ): array {
	return [
		'headers'  => $headers,
		'body'     => [] === $body ? '' : (string) \wp_json_encode( $body ),
		'response' => [
			'code'    => $status,
			'message' => \get_status_header_desc( $status ),
		],
		'cookies'  => [],
		'filename' => null,
	];
}

/**
 * Next ID of a created resource.
 *
 * @param string $type  Type, `conversation` or `thread`.
 * @param int    $start First ID.
 * @return int
 */
function next_id( string $type, int $start ): int {
	$name = 'solvebeam_freescout_screenshots_' . $type . '_id';

	$id = (int) \get_option( $name, $start - 1 ) + 1;

	\update_option( $name, $id, false );

	return $id;
}

\add_filter(
	'pre_http_request',
	function ( $preempt, $args, $url ) {
		if ( 'freescout.example.com' !== \wp_parse_url( $url, \PHP_URL_HOST ) ) {
			return $preempt;
		}

		$path   = (string) \wp_parse_url( $url, \PHP_URL_PATH );
		$method = $args['method'] ?? 'GET';

		if ( 'GET' === $method && '/api/mailboxes' === $path ) {
			return response(
				200,
				[
					'_embedded' => [
						'mailboxes' => [
							[
								'id'    => 1,
								'name'  => 'Support',
								'email' => 'support@example.com',
							],
							[
								'id'    => 2,
								'name'  => 'Sales',
								'email' => 'sales@example.com',
							],
						],
					],
				]
			);
		}

		if ( 'GET' === $method && '/api/users' === $path ) {
			return response(
				200,
				[
					'_embedded' => [
						'users' => [
							[
								'id'        => 1,
								'firstName' => 'Anna',
								'lastName'  => 'Meijer',
								'email'     => 'anna@example.com',
							],
							[
								'id'        => 2,
								'firstName' => 'Tom',
								'lastName'  => 'de Boer',
								'email'     => 'tom@example.com',
							],
						],
					],
				]
			);
		}

		if ( 'POST' === $method && '/api/conversations' === $path ) {
			return response( 201, [], [ 'resource-id' => (string) next_id( 'conversation', 1284 ) ] );
		}

		if ( 'POST' === $method && 1 === \preg_match( '#^/api/conversations/\d+/threads$#', $path ) ) {
			return response( 201, [], [ 'resource-id' => (string) next_id( 'thread', 5120 ) ] );
		}

		if ( 'PUT' === $method && 1 === \preg_match( '#^/api/conversations/\d+/tags$#', $path ) ) {
			return response( 204 );
		}

		return response( 404, [ 'message' => 'Not found' ] );
	},
	10,
	3
);
