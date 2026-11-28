<?php
/**
 * Contains the Frontend class.
 *
 * @package skautis-integration
 */

declare( strict_types=1 );

namespace Skautis_Integration\Modules\Visibility\Frontend;

use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\ExcessiveClassComplexity;
use Skautis_Integration\Rules\Rules_Manager;
use Skautis_Integration\Auth\Skautis_Login;
use Skautis_Integration\Auth\WP_Login_Logout;
use Skautis_Integration\Utils\Helpers;

/**
 * Handles the frontend part of the visibility rules - hides posts or their contents, shows notices and a login form.
 */
#[SuppressWarnings( ExcessiveClassComplexity::class )]
final class Frontend {

	/**
	 * A list of post types to activate the Visibility module for.
	 *
	 * @var array<string>
	 */
	private $post_types;

	/**
	 * A link to the Rules_Manager service instance.
	 *
	 * @var Rules_Manager
	 */
	private $rules_manager;

	/**
	 * A link to the Skautis_Login service instance.
	 *
	 * @var Skautis_Login
	 */
	private $skautis_login;

	/**
	 * A link to the WP_Login_Logout service instance.
	 *
	 * @var WP_Login_Logout
	 */
	private $wp_login_logout;

	/**
	 * A per-request cache of the restriction applied to each post, see get_post_restriction().
	 *
	 * @var array<int, string>
	 */
	private $post_restrictions = array();

	/**
	 * Constructs the service and saves all dependencies.
	 *
	 * @param array<string>   $post_types A list of post types to activate the Visibility module for.
	 * @param Rules_Manager   $rules_manager An injected Rules_Manager service instance.
	 * @param Skautis_Login   $skautis_login An injected Skautis_Login service instance.
	 * @param WP_Login_Logout $wp_login_logout An injected WP_Login_Logout service instance.
	 */
	public function __construct( array $post_types, Rules_Manager $rules_manager, Skautis_Login $skautis_login, WP_Login_Logout $wp_login_logout ) {
		$this->post_types      = $post_types;
		$this->rules_manager   = $rules_manager;
		$this->skautis_login   = $skautis_login;
		$this->wp_login_logout = $wp_login_logout;
	}

	/**
	 * Intializes all hooks used by the object.
	 *
	 * @return void
	 */
	public function init_hooks() {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue_styles' ) );
		add_action( 'posts_results', array( $this, 'filter_posts' ), 10, 2 );
		add_filter( 'the_comments', array( $this, 'filter_comments' ) );
		add_action( 'wp', array( $this, 'filter_comment_feed' ) );
		add_filter( 'rest_prepare_comment', array( $this, 'filter_rest_comment_response' ), 10, 2 );
		foreach ( $this->post_types as $post_type ) {
			add_filter( 'rest_prepare_' . $post_type, array( $this, 'filter_rest_response' ), 10, 2 );
		}
	}

	/**
	 * Returns HTML code for the frontend SkautIS login button.
	 *
	 * @param bool $force_logout_from_skautis Whether to log the user out of SkautIS before attempting to log them in.
	 */
	private function get_login_form( bool $force_logout_from_skautis = false ): string {
		$login_url_args = add_query_arg( 'noWpLogin', true, Helpers::get_current_url() );
		if ( $force_logout_from_skautis ) {
			$login_url_args = add_query_arg( 'logoutFromSkautis', true, $login_url_args );
		}

		return '
		<div class="wp-core-ui">
			<p style="margin-bottom: 0.3em;">
				<a class="button button-primary button-hero button-skautis"
				   href="' . $this->wp_login_logout->get_login_url( $login_url_args ) . '">' . __( 'Log in with skautIS', 'skautis-integration' ) . '</a>
			</p>
		</div>
		<br/>
		';
	}

	/**
	 * Returns HTML code for the frontend message telling the user they need to log in to SkautIS to view the content.
	 */
	private static function get_login_required_message(): string {
		return '<p>' . __( 'To view this content you must be logged in skautIS', 'skautis-integration' ) . '</p>';
	}

	/**
	 * Returns HTML code for the frontend message telling the user they didn't pass the visibility rules.
	 */
	private static function get_unauthorized_message(): string {
		return '<p>' . __( 'You do not have permission to access this content', 'skautis-integration' ) . '</p>';
	}

	/**
	 * Returns a list of post ancestors.
	 *
	 * @param int    $post_id The ID of the root post.
	 * @param string $post_type The type of the root post.
	 *
	 * @return array<array{id: int, rules: array<array{skautis-integration_rules?: string}>, includeChildren: string, visibilityMode: string}> The post ancestors.
	 */
	private static function get_posts_hierarchy_tree_with_rules( int $post_id, $post_type ): array {
		$ancestors = get_ancestors( $post_id, $post_type, 'post_type' );
		$ancestors = array_map(
			static function ( $ancestor_post_id ) {
				return array(
					'id'              => $ancestor_post_id,
					'rules'           => (array) get_post_meta( $ancestor_post_id, SKAUTIS_INTEGRATION_NAME . '_rules', true ),
					'includeChildren' => get_post_meta( $ancestor_post_id, SKAUTIS_INTEGRATION_NAME . '_rules_includeChildren', true ),
					'visibilityMode'  => get_post_meta( $ancestor_post_id, SKAUTIS_INTEGRATION_NAME . '_rules_visibilityMode', true ),
				);
			},
			$ancestors
		);

		return array_reverse( $ancestors );
	}

	/**
	 * Returns a list of post ancestors that have rules that should apply to the current post.
	 *
	 * @param int    $child_post_id The ID of the root post.
	 * @param string $post_type The type of the root post.
	 *
	 * @return array<array{id: int, rules: array<array{skautis-integration_rules: string}>, includeChildren: string, visibilityMode: string}> The post ancestors.
	 */
	private static function get_parent_rules_affecting_child( int $child_post_id, $post_type ): array {
		$ancestors = self::get_posts_hierarchy_tree_with_rules( $child_post_id, $post_type );

		$ancestors = array_filter(
			$ancestors,
			static function ( $ancestor ) {
				if ( ! empty( $ancestor['rules'] ) && isset( $ancestor['rules'][0]['skautis-integration_rules'] ) ) {
					if ( '1' === $ancestor['includeChildren'] ) {
						return true;
					}
				}

				return false;
			}
		);

		// @phpstan-ignore-next-line Error about property being optional, however it is ensured to be present by the filter
		return array_values( $ancestors );
	}

	/**
	 * Replaces post excerpt and content.
	 *
	 * The post comments are hidden by filter_comments() and filter_comment_feed().
	 *
	 * @param int    $post_id The ID of the post to modify.
	 * @param string $new_content The replacement post content.
	 * @param string $new_excerpt The replacement post excerpt.
	 *
	 * @return void
	 */
	private static function hide_content_excerpt_comments( int $post_id, string $new_content = '', string $new_excerpt = '' ) {
		add_filter(
			'the_content',
			static function ( string $content = '' ) use ( $post_id, $new_content ) {
				if ( get_the_ID() === $post_id ) {
					return $new_content;
				}

				return $content;
			}
		);

		add_filter(
			'the_excerpt',
			static function ( string $excerpt = '' ) use ( $post_id, $new_excerpt ) {
				if ( get_the_ID() === $post_id ) {
					return $new_excerpt;
				}

				return $excerpt;
			}
		);
	}

	/**
	 * Hides posts if the current user isn't logged in to SkautIS or doesn't pass the visibility rules
	 *
	 * TODO: This function modifies its parameters.
	 *
	 * @param bool                                            $user_is_logged_in_skautis Whether the current user is logged in to SkautIS.
	 * @param array<array{skautis-integration_rules: string}> $rules A list of visibility rules to check.
	 * @param array<\WP_Post>                                 $posts A list of posts to filter. This parameter is modified by the function.
	 * @param int                                             $post_key The ID of the post to hide.
	 * @param \WP_Query                                       $wp_query The WordPress request.
	 * @param bool                                            $posts_were_filtered Whether the posts were already filtered.
	 *
	 * @return void
	 */
	private function process_rules_and_hide_posts( bool $user_is_logged_in_skautis, array $rules, array &$posts, int $post_key, \WP_Query $wp_query, &$posts_were_filtered = false ) {
		if ( ! empty( $rules ) && isset( $rules[0]['skautis-integration_rules'] ) ) {
			if ( ! $user_is_logged_in_skautis ||
				! $this->rules_manager->check_if_user_passed_rules( $rules ) ) {
				unset( $posts[ $post_key ] );
				unset( $wp_query->posts[ $post_key ] );
				if ( $wp_query->found_posts > 0 ) {
					--$wp_query->found_posts;
				}
				$posts_were_filtered = true;
			}
		}
	}

	/**
	 * Hides posts' content if the current user isn't logged in to SkautIS or doesn't pass the visibility rules
	 *
	 * TODO: Deduplicate with the previous function.
	 *
	 * @param bool                                            $user_is_logged_in_skautis Whether the current user is logged in to SkautIS.
	 * @param array<array{skautis-integration_rules: string}> $rules A list of visibility rules to check.
	 * @param int                                             $post_id The ID of the post to show or hide.
	 *
	 * @return void
	 */
	private function process_rules_and_hide_content( bool $user_is_logged_in_skautis, array $rules, int $post_id ) {
		if ( ! empty( $rules ) && isset( $rules[0]['skautis-integration_rules'] ) ) {
			if ( ! $user_is_logged_in_skautis ) {
				self::hide_content_excerpt_comments( $post_id, self::get_login_required_message() . $this->get_login_form(), self::get_login_required_message() );
			} elseif ( ! $this->rules_manager->check_if_user_passed_rules( $rules ) ) {
				self::hide_content_excerpt_comments( $post_id, self::get_unauthorized_message() . $this->get_login_form( true ), self::get_unauthorized_message() );
			}
		}
	}

	/**
	 * Enqueues styles for the frontend part of the Visibility module.
	 *
	 * @return void
	 */
	public static function enqueue_styles() {
		wp_enqueue_style( 'buttons' );
		wp_enqueue_style( SKAUTIS_INTEGRATION_NAME, SKAUTIS_INTEGRATION_URL . 'src/frontend/public/css/skautis-frontend.css', array(), SKAUTIS_INTEGRATION_VERSION, 'all' );
	}

	/**
	 * Returns a list of post ancestors that have rules that should apply to the current post with said rules.
	 *
	 * TODO: How is this different from get_parent_rules_affecting_child?
	 *
	 * @param int    $child_post_id The ID of the root post.
	 * @param string $child_post_type The type of the root post.
	 *
	 * @return array<int, array{parentPostTitle: string, rules: array<int, string>}> The post ancestors.
	 *
	 * @suppress PhanPluginPossiblyStaticPublicMethod
	 */
	public function get_parent_posts_with_rules( int $child_post_id, string $child_post_type ): array {
		$result = array();

		$parent_posts_with_rules = self::get_parent_rules_affecting_child( $child_post_id, $child_post_type );

		foreach ( $parent_posts_with_rules as $parent_post_with_rules ) {
			$result[ $parent_post_with_rules['id'] ] = array(
				'parentPostTitle' => get_the_title( $parent_post_with_rules['id'] ),
				'rules'           => array(),
			);

			foreach ( $parent_post_with_rules['rules'] as $rule ) {
				$result[ $parent_post_with_rules['id'] ]['rules'][ intval( $rule['skautis-integration_rules'] ) ] = get_the_title( intval( $rule['skautis-integration_rules'] ) );
			}
		}

		return $result;
	}

	/**
	 * Filters posts based on their visibility.
	 *
	 * Filters which posts are visible for the current user based on wheher they pass the visibility rules and whether whole posts should be hidden or just their contents
	 *
	 * @param array<\WP_Post> $posts A list of posts to show.
	 * @param \WP_Query       $wp_query The WordPress request.
	 *
	 * @return array<\WP_Post> The filtered post list.
	 */
	public function filter_posts( array $posts, \WP_Query $wp_query ): array {
		if ( empty( $posts ) ) {
			return $posts;
		}

		$user_is_logged_in_skautis = $this->skautis_login->is_user_logged_in_skautis();

		$posts_were_filtered = false;

		foreach ( $wp_query->posts as $key => $post ) {
			if ( $post instanceof \WP_Post ) {
				$wp_post = $post;
			} else {
				$wp_post = get_post( $post );
				if ( ! ( $wp_post instanceof \WP_Post ) ) {
					continue;
				}
			}

			if ( in_array( $wp_post->post_type, $this->post_types, true ) ) {
				if ( ! current_user_can( 'edit_' . $wp_post->post_type . 's' ) ) {
					$rules_groups = self::get_rules_groups( $wp_post );

					foreach ( $rules_groups as $rules_group ) {
						if ( 'content' === $rules_group['visibilityMode'] ) {
							$this->process_rules_and_hide_content( $user_is_logged_in_skautis, $rules_group['rules'], $wp_post->ID );
						} else {
							$this->process_rules_and_hide_posts( $user_is_logged_in_skautis, $rules_group['rules'], $posts, $key, $wp_query, $posts_were_filtered );
						}
					}
				}
			}
		}

		if ( $posts_were_filtered ) {
			$wp_query->posts = array_values( $wp_query->posts );
			$posts           = array_values( $posts );
		}

		return $posts;
	}

	/**
	 * Returns all groups of rules that apply to a post, both its own and the ones inherited from its ancestors.
	 *
	 * @param \WP_Post $wp_post The post.
	 *
	 * @return array<array{id: int, rules: array<array{skautis-integration_rules: string}>, includeChildren: string, visibilityMode: string}> The rule groups.
	 */
	private static function get_rules_groups( \WP_Post $wp_post ): array {
		$rules_groups = array();

		if ( $wp_post->post_parent > 0 ) {
			$rules_groups = self::get_parent_rules_affecting_child( $wp_post->ID, $wp_post->post_type );
		}

		$current_post_rules = array();
		foreach ( (array) get_post_meta( $wp_post->ID, SKAUTIS_INTEGRATION_NAME . '_rules', true ) as $rule ) {
			if ( is_array( $rule ) && isset( $rule['skautis-integration_rules'] ) ) {
				$current_post_rules[] = array( 'skautis-integration_rules' => strval( $rule['skautis-integration_rules'] ) );
			}
		}
		if ( ! empty( $current_post_rules ) ) {
			$rules_groups[] = array(
				'id'              => $wp_post->ID,
				'rules'           => $current_post_rules,
				'includeChildren' => strval( get_post_meta( $wp_post->ID, SKAUTIS_INTEGRATION_NAME . '_rules_includeChildren', true ) ),
				'visibilityMode'  => strval( get_post_meta( $wp_post->ID, SKAUTIS_INTEGRATION_NAME . '_rules_visibilityMode', true ) ),
			);
		}

		return $rules_groups;
	}

	/**
	 * Returns how a post is restricted for the current user.
	 *
	 * @param \WP_Post $wp_post The post.
	 *
	 * @return string "post" if the whole post should be hidden, "content" if only its content should be hidden, or an empty string if the post is visible.
	 */
	private function get_post_restriction( \WP_Post $wp_post ): string {
		if ( isset( $this->post_restrictions[ $wp_post->ID ] ) ) {
			return $this->post_restrictions[ $wp_post->ID ];
		}

		$restriction = '';
		if ( in_array( $wp_post->post_type, $this->post_types, true ) && ! current_user_can( 'edit_' . $wp_post->post_type . 's' ) ) {
			$user_is_logged_in_skautis = null;
			foreach ( self::get_rules_groups( $wp_post ) as $rules_group ) {
				$rules = $rules_group['rules'];
				if ( empty( $rules ) || ! isset( $rules[0]['skautis-integration_rules'] ) ) {
					continue;
				}
				if ( is_null( $user_is_logged_in_skautis ) ) {
					$user_is_logged_in_skautis = $this->skautis_login->is_user_logged_in_skautis();
				}
				if ( true === $user_is_logged_in_skautis && $this->rules_manager->check_if_user_passed_rules( $rules ) ) {
					continue;
				}
				if ( 'content' !== $rules_group['visibilityMode'] ) {
					$restriction = 'post';
					break;
				}
				$restriction = 'content';
			}
		}

		$this->post_restrictions[ $wp_post->ID ] = $restriction;
		return $restriction;
	}

	/**
	 * Checks whether the comments of a post should be hidden from the current user.
	 *
	 * @param int $post_id The ID of the post.
	 */
	private function are_post_comments_hidden( int $post_id ): bool {
		$wp_post = get_post( $post_id );
		if ( ! ( $wp_post instanceof \WP_Post ) ) {
			return false;
		}
		return '' !== $this->get_post_restriction( $wp_post );
	}

	/**
	 * Removes comments of restricted posts from the results of a comment query.
	 *
	 * This covers the comments under a post, the comments REST API endpoint and comment widgets.
	 *
	 * @param mixed $comments The comments returned by the query, an array unless another plugin changed it.
	 *
	 * @return mixed The filtered comments.
	 */
	public function filter_comments( $comments ) {
		if ( ! is_array( $comments ) ) {
			return $comments;
		}

		return array_values(
			array_filter(
				$comments,
				function ( $comment ) {
					if ( ! ( $comment instanceof \WP_Comment ) ) {
						return true;
					}
					return ! $this->are_post_comments_hidden( intval( $comment->comment_post_ID ) );
				}
			)
		);
	}

	/**
	 * Removes comments of restricted posts from comment feeds.
	 *
	 * Comment feeds are loaded by WP_Query directly, without passing through the `the_comments` filter. The WordPress stubs do not declare the comment properties of WP_Query, so their uses are suppressed.
	 *
	 * @return void
	 */
	public function filter_comment_feed() {
		global $wp_query;

		if ( ! ( $wp_query instanceof \WP_Query ) || ! is_comment_feed() ) {
			return;
		}

		// @phan-suppress-next-line PhanUndeclaredProperty
		$comments = $wp_query->comments; // @phpstan-ignore property.notFound
		if ( ! is_array( $comments ) || empty( $comments ) ) {
			return;
		}

		$comments = $this->filter_comments( $comments );
		// @phan-suppress-next-line PhanUndeclaredProperty
		$wp_query->comments = $comments; // @phpstan-ignore property.notFound
		// @phan-suppress-next-line PhanUndeclaredProperty
		$wp_query->comment_count = is_array( $comments ) ? count( $comments ) : 0; // @phpstan-ignore property.notFound
	}

	/**
	 * Hides restricted posts and their content in the REST API.
	 *
	 * Single posts are loaded by the REST API with get_post(), which bypasses the `posts_results` filter used by filter_posts().
	 *
	 * @param mixed $response The response object, a WP_REST_Response unless another plugin changed it.
	 * @param mixed $wp_post The post.
	 *
	 * @return mixed The filtered response.
	 */
	public function filter_rest_response( $response, $wp_post ) {
		if ( ! ( $response instanceof \WP_REST_Response ) || ! ( $wp_post instanceof \WP_Post ) ) {
			return $response;
		}

		$restriction = $this->get_post_restriction( $wp_post );
		if ( 'post' === $restriction ) {
			// The same response as for a non-existent post. A WP_Error cannot be returned here, because the REST controller calls methods of WP_REST_Response on the result.
			return new \WP_REST_Response(
				array(
					'code'    => 'rest_post_invalid_id',
					'message' => __( 'Invalid post ID.' ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- Reuses the WordPress core message.
					'data'    => array( 'status' => 404 ),
				),
				404
			);
		}

		if ( 'content' === $restriction ) {
			$data    = $response->get_data();
			$message = $this->skautis_login->is_user_logged_in_skautis() ? self::get_unauthorized_message() : self::get_login_required_message();
			if ( is_array( $data ) ) {
				foreach ( array( 'content', 'excerpt' ) as $field ) {
					if ( isset( $data[ $field ] ) && is_array( $data[ $field ] ) ) {
						$data[ $field ]['rendered'] = $message;
						unset( $data[ $field ]['raw'] );
						$data[ $field ]['protected'] = true;
					}
				}
				$response->set_data( $data );
			}
		}

		return $response;
	}

	/**
	 * Hides comments of restricted posts in the REST API.
	 *
	 * Single comments are loaded by the REST API with get_comment(), which bypasses the `the_comments` filter used by filter_comments().
	 *
	 * @param mixed $response The response object, a WP_REST_Response unless another plugin changed it.
	 * @param mixed $comment The comment.
	 *
	 * @return mixed The filtered response.
	 */
	public function filter_rest_comment_response( $response, $comment ) {
		if ( ! ( $response instanceof \WP_REST_Response ) || ! ( $comment instanceof \WP_Comment ) || ! $this->are_post_comments_hidden( intval( $comment->comment_post_ID ) ) ) {
			return $response;
		}

		// The same response as for a non-existent comment.
		return new \WP_REST_Response(
			array(
				'code'    => 'rest_comment_invalid_id',
				'message' => __( 'Invalid comment ID.' ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- Reuses the WordPress core message.
				'data'    => array( 'status' => 404 ),
			),
			404
		);
	}
}
