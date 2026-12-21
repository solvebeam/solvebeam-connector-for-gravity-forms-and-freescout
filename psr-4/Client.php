<?php
/**
 * FreeScout API client
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsFreeScout
 */

declare(strict_types=1);

namespace SolveBeam\GravityFormsFreeScout;

/**
 * FreeScout API client
 *
 * @link https://api-docs.freescout.net/
 */
final class Client {
	/**
	 * Construct.
	 *
	 * @param string $url     FreeScout URL, for example `https://freescout.example.com`.
	 * @param string $api_key API key from "Manage » API & Webhooks".
	 */
	public function __construct(
		private readonly string $url,
		private readonly string $api_key
	) {
	}

	/**
	 * Get the web URL of a conversation.
	 *
	 * @param int $conversation_id Conversation ID.
	 * @return string
	 */
	public function get_conversation_url( int $conversation_id ): string {
		return \untrailingslashit( $this->url ) . '/conversation/' . $conversation_id;
	}

	/**
	 * Request.
	 *
	 * @param string                    $method Request method.
	 * @param string                    $path   Path relative to `/api/`, for example `conversations`.
	 * @param array<string, mixed>|null $data   Request data.
	 * @return array{status: int, resource_id: int, body: mixed}
	 * @throws \Exception Throws an exception when the request fails or the response status is not 2xx.
	 */
	private function request( string $method, string $path, ?array $data = null ): array {
		$url = \untrailingslashit( $this->url ) . '/api/' . $path;

		$args = [
			'method'  => $method,
			// phpcs:ignore WordPressVIPMinimum.Performance.RemoteRequestTimeout.timeout_timeout -- Creating a conversation in FreeScout can take a while.
			'timeout' => 30,
			'headers' => [
				'X-FreeScout-API-Key' => $this->api_key,
				'Accept'              => 'application/json',
			],
		];

		if ( null !== $data ) {
			$args['headers']['Content-Type'] = 'application/json; charset=UTF-8';

			$args['body'] = (string) \wp_json_encode( $data );
		}

		$response = \wp_remote_request( $url, $args );

		if ( \is_wp_error( $response ) ) {
			throw new \Exception( \esc_html( $response->get_error_message() ) );
		}

		$status = (int) \wp_remote_retrieve_response_code( $response );
		$body   = \json_decode( \wp_remote_retrieve_body( $response ), true );

		if ( $status < 200 || $status >= 300 ) {
			throw new \Exception( \esc_html( $this->get_error_message( $status, $body ) ), (int) $status );
		}

		/**
		 * FreeScout returns the ID of a created resource in the `Resource-ID` header.
		 *
		 * @link https://api-docs.freescout.net/#create-conversation
		 */
		$resource_id = \wp_remote_retrieve_header( $response, 'resource-id' );

		if ( \is_array( $resource_id ) ) {
			$resource_id = (string) \reset( $resource_id );
		}

		return [
			'status'      => $status,
			'resource_id' => (int) $resource_id,
			'body'        => $body,
		];
	}

	/**
	 * Get error message from a FreeScout error response.
	 *
	 * @link https://api-docs.freescout.net/#errors
	 * @param int   $status Response status.
	 * @param mixed $body   Decoded response body.
	 * @return string
	 */
	private function get_error_message( int $status, mixed $body ): string {
		$message = \sprintf( 'FreeScout API response status %d', $status );

		if ( ! \is_array( $body ) ) {
			return $message;
		}

		if ( \array_key_exists( 'message', $body ) && \is_string( $body['message'] ) ) {
			$message .= ': ' . $body['message'];
		}

		$errors = $body['_embedded']['errors'] ?? [];

		if ( \is_array( $errors ) ) {
			foreach ( $errors as $error ) {
				if ( ! \is_array( $error ) ) {
					continue;
				}

				$message .= \sprintf(
					"\n- %s: %s",
					\is_string( $error['path'] ?? null ) ? $error['path'] : '',
					\is_string( $error['message'] ?? null ) ? $error['message'] : ''
				);
			}
		}

		return $message;
	}

	/**
	 * Get the ID of a created resource.
	 *
	 * @param array{resource_id: int} $response Response.
	 * @return int
	 * @throws \Exception Throws an exception when the response has no `Resource-ID` header.
	 */
	private function get_resource_id( array $response ): int {
		if ( $response['resource_id'] <= 0 ) {
			throw new \Exception( 'FreeScout API response has no Resource-ID header.' );
		}

		return $response['resource_id'];
	}

	/**
	 * Get embedded items from a list response.
	 *
	 * @param string $path Path.
	 * @param string $key  Key in `_embedded`.
	 * @return array<int, array<string, mixed>>
	 */
	private function get_embedded( string $path, string $key ): array {
		$response = $this->request( 'GET', $path );

		$items = $response['body']['_embedded'][ $key ] ?? [];

		if ( ! \is_array( $items ) ) {
			return [];
		}

		return \array_values( \array_filter( $items, \is_array( ... ) ) );
	}

	/**
	 * Get mailboxes.
	 *
	 * @link https://api-docs.freescout.net/#list-mailboxes
	 * @return array<int, array<string, mixed>>
	 */
	public function get_mailboxes(): array {
		return $this->get_embedded( 'mailboxes?pageSize=100', 'mailboxes' );
	}

	/**
	 * Get users.
	 *
	 * @link https://api-docs.freescout.net/#list-users
	 * @return array<int, array<string, mixed>>
	 */
	public function get_users(): array {
		return $this->get_embedded( 'users?pageSize=100', 'users' );
	}

	/**
	 * Create conversation.
	 *
	 * @link https://api-docs.freescout.net/#create-conversation
	 * @param array<string, mixed> $conversation Conversation.
	 * @return int Conversation ID.
	 */
	public function create_conversation( array $conversation ): int {
		$response = $this->request( 'POST', 'conversations', $conversation );

		return $this->get_resource_id( $response );
	}

	/**
	 * Create thread.
	 *
	 * @link https://api-docs.freescout.net/#create-thread
	 * @param int                  $conversation_id Conversation ID.
	 * @param array<string, mixed> $thread          Thread.
	 * @return int Thread ID.
	 */
	public function create_thread( int $conversation_id, array $thread ): int {
		$response = $this->request( 'POST', 'conversations/' . $conversation_id . '/threads', $thread );

		return $this->get_resource_id( $response );
	}

	/**
	 * Update conversation tags, this replaces all tags of the conversation.
	 *
	 * @link https://api-docs.freescout.net/#update-conversation-tags
	 * @param int      $conversation_id Conversation ID.
	 * @param string[] $tags            Tag names.
	 * @return void
	 */
	public function update_conversation_tags( int $conversation_id, array $tags ): void {
		$this->request( 'PUT', 'conversations/' . $conversation_id . '/tags', [ 'tags' => $tags ] );
	}
}
