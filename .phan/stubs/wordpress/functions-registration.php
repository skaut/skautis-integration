<?php
/**
 * Contains stubs of the WordPress functions used by the user registration for phan and PHPStan
 *
 * The skaut/wordpress-stubs package only contains the parts of WordPress that its plugins use. These stubs add the ones this plugin needs on top of it, with the signatures and types from WordPress.
 *
 * @package skautis-integration
 *
 * phpcs:disable Squiz.Commenting.FunctionComment.InvalidNoReturn
 * phpcs:disable Squiz.Commenting.FunctionComment.Missing
 * phpcs:disable Squiz.Commenting.FunctionComment.MissingParamComment
 * phpcs:disable Generic.Commenting.DocComment.MissingShort
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.PropertyNotSnakeCase
 * phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter.Found
 * phpcs:disable Squiz.Commenting.VariableComment.Missing
 */

declare( strict_types=1 );

/**
 * @param string $username
 * @param bool   $strict
 */
function sanitize_user( $username, $strict = false ): string {
}

/**
 * @param string $username
 */
function validate_username( $username ): bool {
}

/**
 * @param string $username
 *
 * @return int|false
 */
function username_exists( $username ) {
}

/**
 * @param string $email
 * @param bool   $deprecated
 *
 * @return string|false
 */
function is_email( $email, $deprecated = false ) {
}

/**
 * @param string $email
 *
 * @return int|false
 */
function email_exists( $email ) {
}

/**
 * @param string $username
 * @param string $password
 * @param string $email
 *
 * @return int|WP_Error
 */
function wp_create_user( $username, $password, $email = '' ) {
}

/**
 * @param int  $length
 * @param bool $special_chars
 * @param bool $extra_special_chars
 */
function wp_generate_password( $length = 12, $special_chars = true, $extra_special_chars = false ): string {
}

/**
 * @param string $text
 * @param string $locale
 */
function remove_accents( $text, $locale = '' ): string {
}
