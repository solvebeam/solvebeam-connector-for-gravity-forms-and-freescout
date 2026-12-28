<?php
/**
 * Add-On
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsFreeScout
 */

declare(strict_types=1);

namespace SolveBeam\GravityFormsFreeScout;

/**
 * Add-On
 *
 * @link https://docs.gravityforms.com/gffeedaddon/
 * @link https://github.com/gravityforms/simplefeedaddon
 */
final class AddOn extends \GFFeedAddOn {
	/**
	 * Version.
	 *
	 * @var string
	 */
	protected $_version = '1.0.0';

	/**
	 * Minimal Gravity Forms version.
	 *
	 * @var string
	 */
	protected $_min_gravityforms_version = '2.5';

	/**
	 * Slug, maximum length is 50 characters, so shorter than the plugin slug.
	 *
	 * @var string
	 */
	protected $_slug = 'solvebeam-freescout';

	/**
	 * Path.
	 *
	 * @var string
	 */
	protected $_path = 'solvebeam-connector-for-gravity-forms-and-freescout/solvebeam-connector-for-gravity-forms-and-freescout.php';

	/**
	 * Full path.
	 *
	 * @var string
	 */
	protected $_full_path = __DIR__ . '/../solvebeam-connector-for-gravity-forms-and-freescout.php';

	/**
	 * Title.
	 *
	 * @var string
	 */
	protected $_title = 'SolveBeam Connector for Gravity Forms and FreeScout';

	/**
	 * Short title.
	 *
	 * @var string
	 */
	protected $_short_title = 'FreeScout';

	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Get an instance of this class.
	 *
	 * @return self
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize.
	 *
	 * @return void
	 */
	public function init() {
		parent::init();

		$this->add_delayed_payment_support(
			[
				'option_label' => \__( 'Send to FreeScout only when payment is received.', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
			]
		);

		\add_filter( 'gform_entry_detail_meta_boxes', $this->entry_detail_meta_boxes( ... ), 10, 3 );

		\add_action( 'admin_init', $this->maybe_resend( ... ) );
	}

	/**
	 * Load text domain.
	 *
	 * Translations are loaded just in time by WordPress from the `Text Domain` and `Domain Path` plugin headers.
	 *
	 * @return void
	 */
	public function load_text_domain() {
	}

	/**
	 * Menu icon.
	 *
	 * @return string
	 */
	public function get_menu_icon() {
		return (string) \file_get_contents( __DIR__ . '/../images/menu-icon.svg' );
	}

	/**
	 * Get FreeScout client.
	 *
	 * @return Client|null
	 */
	private function get_client(): ?Client {
		$url     = $this->get_plugin_setting( 'url' );
		$api_key = $this->get_plugin_setting( 'api_key' );

		if ( ! \is_string( $url ) || ! \is_string( $api_key ) ) {
			return null;
		}

		if ( '' === $url || '' === $api_key ) {
			return null;
		}

		return new Client( $url, $api_key );
	}

	/**
	 * Get select choices from a FreeScout list.
	 *
	 * @param callable $callback    Callback that returns the items.
	 * @param callable $label       Callback that returns the label of an item.
	 * @param string   $empty_label Label of the empty choice.
	 * @phpstan-param callable(Client): array<int, array<string, mixed>> $callback
	 * @phpstan-param callable(array<string, mixed>): string $label
	 * @return array<int, array{label: string, value: string}>
	 */
	private function get_choices( callable $callback, callable $label, string $empty_label ): array {
		$choices = [
			[
				'label' => $empty_label,
				'value' => '',
			],
		];

		$client = $this->get_client();

		if ( null === $client ) {
			return $choices;
		}

		try {
			$items = $callback( $client );
		} catch ( \Exception $e ) {
			return $choices;
		}

		foreach ( $items as $item ) {
			$choices[] = [
				'label' => $label( $item ),
				'value' => (string) ( $item['id'] ?? '' ),
			];
		}

		return $choices;
	}

	/**
	 * Get user choices.
	 *
	 * @param string $empty_label Label of the empty choice.
	 * @return array<int, array{label: string, value: string}>
	 */
	private function get_user_choices( string $empty_label ): array {
		return $this->get_choices(
			fn ( Client $client ) => $client->get_users(),
			fn ( array $user ) => \trim( \sprintf( '%s %s (%s)', $user['firstName'] ?? '', $user['lastName'] ?? '', $user['email'] ?? '' ) ),
			$empty_label
		);
	}

	/**
	 * Plugin settings fields.
	 *
	 * @link https://docs.gravityforms.com/gfaddon/#creating-plugin-settings
	 * @return array<int, array<string, mixed>>
	 */
	public function plugin_settings_fields() {
		return [
			[
				'title'       => \__( 'FreeScout', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
				'description' => \__( 'The FreeScout API requires the API & Webhooks module. Create an API key in FreeScout under Manage » API & Webhooks.', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
				'fields'      => [
					[
						'name'        => 'url',
						'label'       => \__( 'FreeScout URL', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'        => 'text',
						'input_type'  => 'url',
						'class'       => 'medium',
						'placeholder' => 'https://freescout.example.com',
						'required'    => true,
					],
					[
						'name'       => 'api_key',
						'label'      => \__( 'API key', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'       => 'text',
						'input_type' => 'password',
						'class'      => 'medium',
						'required'   => true,
					],
					[
						'name'    => 'note_user_id',
						'label'   => \__( 'Note user', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'    => 'select',
						'tooltip' => \__( 'The FreeScout user that adds the internal note with a link to the Gravity Forms entry. Save the URL and API key first to load the users.', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'choices' => $this->get_user_choices( \__( '— No internal note —', 'solvebeam-connector-for-gravity-forms-and-freescout' ) ),
					],
				],
			],
		];
	}

	/**
	 * Feed settings fields.
	 *
	 * @link https://docs.gravityforms.com/gffeedaddon/#feed-settings
	 * @return array<int, array<string, mixed>>
	 */
	public function feed_settings_fields() {
		return [
			[
				'title'  => \__( 'FreeScout', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
				'fields' => [
					[
						'name'     => 'feed_name',
						'label'    => \__( 'Feed name', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'     => 'text',
						'class'    => 'medium',
						'required' => true,
					],
					[
						'name'     => 'mailbox_id',
						'label'    => \__( 'Mailbox', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'     => 'select',
						'required' => true,
						'choices'  => $this->get_choices(
							fn ( Client $client ) => $client->get_mailboxes(),
							fn ( array $mailbox ) => \sprintf( '%s (%s)', $mailbox['name'] ?? '', $mailbox['email'] ?? '' ),
							\__( '— Select mailbox —', 'solvebeam-connector-for-gravity-forms-and-freescout' )
						),
					],
					[
						'name'          => 'conversation_type',
						'label'         => \__( 'Type', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'          => 'select',
						'default_value' => 'email',
						'choices'       => [
							[
								'label' => \__( 'Email', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
								'value' => 'email',
							],
							[
								'label' => \__( 'Phone', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
								'value' => 'phone',
							],
							[
								'label' => \__( 'Chat', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
								'value' => 'chat',
							],
						],
					],
					[
						'name'          => 'status',
						'label'         => \__( 'Status', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'          => 'select',
						'default_value' => 'active',
						'choices'       => [
							[
								'label' => \__( 'Active', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
								'value' => 'active',
							],
							[
								'label' => \__( 'Pending', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
								'value' => 'pending',
							],
							[
								'label' => \__( 'Closed', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
								'value' => 'closed',
							],
						],
					],
					[
						'name'    => 'assign_to',
						'label'   => \__( 'Assign to', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'    => 'select',
						'choices' => $this->get_user_choices( \__( '— Unassigned —', 'solvebeam-connector-for-gravity-forms-and-freescout' ) ),
					],
					[
						'name'    => 'tags',
						'label'   => \__( 'Tags', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'    => 'text',
						'class'   => 'medium merge-tag-support mt-position-right mt-hide_all_fields',
						'tooltip' => \__( 'Comma-separated list of tags. Requires the paid Tags module in FreeScout.', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
					],
					[
						'name'    => 'imported',
						'label'   => \__( 'Notifications', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'    => 'checkbox',
						'choices' => [
							[
								'name'  => 'imported',
								'label' => \__( 'Create the conversation as imported, FreeScout then sends no emails or notifications (no auto reply).', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
							],
						],
					],
					[
						'name'  => 'condition',
						'label' => \__( 'Condition', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'  => 'feed_condition',
					],
				],
			],
			[
				'title'  => \__( 'Customer', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
				'fields' => [
					[
						'name'      => 'field_map_customer',
						'label'     => \__( 'Fields', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'      => 'field_map',
						'field_map' => [
							[
								'name'       => 'email',
								'label'      => \__( 'Email', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
								'required'   => true,
								'field_type' => [ 'email', 'hidden' ],
							],
							[
								'name'  => 'firstName',
								'label' => \__( 'First name', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
							],
							[
								'name'  => 'lastName',
								'label' => \__( 'Last name', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
							],
							[
								'name'  => 'phone',
								'label' => \__( 'Phone', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
							],
						],
					],
				],
			],
			[
				'title'  => \__( 'Message', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
				'fields' => [
					[
						'name'          => 'subject',
						'label'         => \__( 'Subject', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'          => 'text',
						'class'         => 'large merge-tag-support mt-position-right mt-hide_all_fields',
						'default_value' => '{form_title}',
						'required'      => true,
					],
					[
						'name'          => 'message',
						'label'         => \__( 'Message', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
						'type'          => 'textarea',
						'class'         => 'large merge-tag-support mt-position-right',
						'default_value' => '{all_fields}',
						'required'      => true,
					],
				],
			],
		];
	}

	/**
	 * Feed list columns.
	 *
	 * @return array<string, string>
	 */
	public function feed_list_columns() {
		return [
			'feed_name' => \__( 'Name', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
		];
	}

	/**
	 * Can create feed.
	 *
	 * @return bool
	 */
	public function can_create_feed() {
		$client = $this->get_client();

		if ( null === $client ) {
			return false;
		}

		try {
			$client->get_mailboxes();
		} catch ( \Exception $e ) {
			return false;
		}

		return true;
	}

	/**
	 * Entry meta, so the conversation ID can be shown as column in the entry list.
	 *
	 * @param array<string, mixed> $entry_meta Entry meta.
	 * @param int                  $form_id    Form ID.
	 * @return array<string, mixed>
	 */
	public function get_entry_meta( $entry_meta, $form_id ) {
		$entry_meta['solvebeam_freescout_conversation_id'] = [
			'label'             => \__( 'FreeScout conversation', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
			'is_numeric'        => true,
			'is_default_column' => false,
		];

		return $entry_meta;
	}

	/**
	 * Replace merge tags.
	 *
	 * @param string               $text   Text.
	 * @param array<string, mixed> $form   Form.
	 * @param array<string, mixed> $entry  Entry.
	 * @param string               $format Format, `text` or `html`.
	 * @return string
	 */
	private function replace_merge_tags( string $text, array $form, array $entry, string $format ): string {
		return \trim( (string) \GFCommon::replace_variables( $text, $form, $entry, false, false, 'html' === $format, $format ) );
	}

	/**
	 * Get the conversation request data.
	 *
	 * @link https://api-docs.freescout.net/#create-conversation
	 * @param array<string, mixed> $feed  Feed.
	 * @param array<string, mixed> $entry Entry.
	 * @param array<string, mixed> $form  Form.
	 * @return array<string, mixed>
	 * @throws \Exception Throws an exception when required data is missing.
	 */
	private function get_conversation( array $feed, array $entry, array $form ): array {
		$meta = $feed['meta'];

		$customer = [];

		foreach ( self::get_field_map_fields( $feed, 'field_map_customer' ) as $name => $field_id ) {
			if ( '' === (string) $field_id ) {
				continue;
			}

			$value = \trim( (string) $this->get_field_value( $form, $entry, $field_id ) );

			if ( '' !== $value ) {
				$customer[ $name ] = $value;
			}
		}

		if ( ! \array_key_exists( 'email', $customer ) ) {
			throw new \Exception( \esc_html__( 'The entry has no customer email address.', 'solvebeam-connector-for-gravity-forms-and-freescout' ) );
		}

		$subject = $this->replace_merge_tags( (string) ( $meta['subject'] ?? '' ), $form, $entry, 'text' );

		if ( '' === $subject ) {
			$subject = (string) $form['title'];
		}

		$text = $this->replace_merge_tags( (string) ( $meta['message'] ?? '{all_fields}' ), $form, $entry, 'html' );

		$conversation = [
			'type'      => (string) ( $meta['conversation_type'] ?? 'email' ),
			'mailboxId' => (int) ( $meta['mailbox_id'] ?? 0 ),
			'subject'   => $subject,
			'customer'  => $customer,
			'threads'   => [
				[
					'type'     => 'customer',
					'customer' => [
						'email' => $customer['email'],
					],
					'text'     => $text,
				],
			],
			'status'    => (string) ( $meta['status'] ?? 'active' ),
			'imported'  => (bool) ( $meta['imported'] ?? false ),
		];

		$assign_to = (int) ( $meta['assign_to'] ?? 0 );

		if ( $assign_to > 0 ) {
			$conversation['assignTo'] = $assign_to;
		}

		return $conversation;
	}

	/**
	 * Process feed.
	 *
	 * @param array<string, mixed> $feed  Feed.
	 * @param array<string, mixed> $entry Entry.
	 * @param array<string, mixed> $form  Form.
	 * @return array<string, mixed>|null
	 */
	public function process_feed( $feed, $entry, $form ) {
		$client = $this->get_client();

		if ( null === $client ) {
			$this->add_note(
				$entry['id'],
				\__( 'Entry not sent to FreeScout: the FreeScout URL and API key are not configured.', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
				'error'
			);

			return null;
		}

		try {
			$conversation_id = $client->create_conversation( $this->get_conversation( $feed, $entry, $form ) );
		} catch ( \Exception $e ) {
			$this->add_note(
				$entry['id'],
				\sprintf(
					/* translators: %s: Error message. */
					\__( 'Could not create FreeScout conversation: %s', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
					$e->getMessage()
				),
				'error'
			);

			return null;
		}

		$conversation_url = $client->get_conversation_url( $conversation_id );

		\gform_update_meta( $entry['id'], 'solvebeam_freescout_conversation_id', $conversation_id );
		\gform_update_meta( $entry['id'], 'solvebeam_freescout_conversation_url', $conversation_url );

		$this->add_note(
			$entry['id'],
			\sprintf(
				/* translators: 1: Conversation ID, 2: Conversation URL. */
				\__( 'FreeScout conversation #%1$d created: %2$s', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
				$conversation_id,
				$conversation_url
			),
			'success'
		);

		$this->add_freescout_tags( $client, $conversation_id, $feed, $entry, $form );

		$this->add_freescout_note( $client, $conversation_id, $entry, $form );

		return $entry;
	}

	/**
	 * Add the tags of the feed to the FreeScout conversation.
	 *
	 * The FreeScout API ignores tags when creating a conversation, so they need a separate request.
	 *
	 * @link https://api-docs.freescout.net/#update-conversation-tags
	 * @param Client               $client          Client.
	 * @param int                  $conversation_id Conversation ID.
	 * @param array<string, mixed> $feed            Feed.
	 * @param array<string, mixed> $entry           Entry.
	 * @param array<string, mixed> $form            Form.
	 * @return void
	 */
	private function add_freescout_tags( Client $client, int $conversation_id, array $feed, array $entry, array $form ): void {
		$tags = $this->replace_merge_tags( (string) ( $feed['meta']['tags'] ?? '' ), $form, $entry, 'text' );
		$tags = \array_values( \array_filter( \array_map( 'trim', \explode( ',', $tags ) ), static fn ( string $tag ): bool => '' !== $tag ) );

		if ( [] === $tags ) {
			return;
		}

		try {
			$client->update_conversation_tags( $conversation_id, $tags );
		} catch ( \Exception $e ) {
			$this->add_note(
				$entry['id'],
				\sprintf(
					/* translators: %s: Error message. */
					\__( 'Could not add tags to the FreeScout conversation: %s', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
					$e->getMessage()
				),
				'warning'
			);
		}
	}

	/**
	 * Add an internal note to the FreeScout conversation with a link to the Gravity Forms entry.
	 *
	 * @link https://api-docs.freescout.net/#create-thread
	 * @param Client               $client          Client.
	 * @param int                  $conversation_id Conversation ID.
	 * @param array<string, mixed> $entry           Entry.
	 * @param array<string, mixed> $form            Form.
	 * @return void
	 */
	private function add_freescout_note( Client $client, int $conversation_id, array $entry, array $form ): void {
		$user_id = (int) $this->get_plugin_setting( 'note_user_id' );

		if ( $user_id <= 0 ) {
			return;
		}

		$entry_url = \add_query_arg(
			[
				'page' => 'gf_entries',
				'view' => 'entry',
				'id'   => $form['id'],
				'lid'  => $entry['id'],
			],
			\admin_url( 'admin.php' )
		);

		$text = \sprintf(
			/* translators: 1: Entry URL, 2: Form title, 3: Entry ID, 4: Site name. */
			\__( 'Gravity Forms entry: <a href="%1$s">%2$s #%3$d</a> on %4$s', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
			\esc_url( $entry_url ),
			\esc_html( (string) $form['title'] ),
			(int) $entry['id'],
			\esc_html( \get_bloginfo( 'name' ) )
		);

		try {
			$client->create_thread(
				$conversation_id,
				[
					'type' => 'note',
					'user' => $user_id,
					'text' => $text,
				]
			);
		} catch ( \Exception $e ) {
			$this->add_note(
				$entry['id'],
				\sprintf(
					/* translators: %s: Error message. */
					\__( 'Could not add internal note to the FreeScout conversation: %s', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
					$e->getMessage()
				),
				'warning'
			);
		}
	}

	/**
	 * Entry detail meta boxes.
	 *
	 * @param array<string, mixed> $meta_boxes Meta boxes.
	 * @param array<string, mixed> $entry      Entry.
	 * @param array<string, mixed> $form       Form.
	 * @return array<string, mixed>
	 */
	public function entry_detail_meta_boxes( $meta_boxes, $entry, $form ) {
		$feeds = $this->get_feeds( $form['id'] );

		if ( empty( $feeds ) ) {
			return $meta_boxes;
		}

		$meta_boxes['solvebeam_freescout'] = [
			'title'    => \__( 'FreeScout', 'solvebeam-connector-for-gravity-forms-and-freescout' ),
			'callback' => function ( $args ) use ( $feeds ): void {
				$entry = $args['entry'];

				$conversation_id  = (int) \gform_get_meta( $entry['id'], 'solvebeam_freescout_conversation_id' );
				$conversation_url = (string) \gform_get_meta( $entry['id'], 'solvebeam_freescout_conversation_url' );

				include __DIR__ . '/../admin/meta-box-entry-detail.php';
			},
			'context'  => 'side',
		];

		return $meta_boxes;
	}

	/**
	 * Maybe resend the entry to FreeScout from the entry detail meta box.
	 *
	 * @return void
	 */
	public function maybe_resend(): void {
		if ( ! \array_key_exists( 'solvebeam_freescout_resend', $_POST ) ) {
			return;
		}

		\check_admin_referer( 'solvebeam_freescout_resend', 'solvebeam_freescout_resend_nonce' );

		if ( ! \GFCommon::current_user_can_any( 'gravityforms_edit_entries' ) ) {
			return;
		}

		$entry_id = \array_key_exists( 'solvebeam_freescout_entry_id', $_POST ) ? (int) $_POST['solvebeam_freescout_entry_id'] : 0;
		$feed_ids = \array_key_exists( 'solvebeam_freescout_feed_ids', $_POST ) ? \wp_parse_id_list( \wp_unslash( $_POST['solvebeam_freescout_feed_ids'] ) ) : [];

		if ( 0 === $entry_id || [] === $feed_ids ) {
			return;
		}

		$entry = \GFAPI::get_entry( $entry_id );

		if ( \is_wp_error( $entry ) ) {
			return;
		}

		$form = \GFAPI::get_form( $entry['form_id'] );

		if ( false === $form ) {
			return;
		}

		$feeds = \GFAPI::get_feeds( $feed_ids, $form['id'], $this->_slug );

		if ( \is_wp_error( $feeds ) ) {
			return;
		}

		foreach ( $feeds as $feed ) {
			$this->process_feed( $feed, $entry, $form );
		}
	}
}
