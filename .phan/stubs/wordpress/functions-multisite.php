<?php
/**
 * Contains stubs of the WordPress functions used by the multisite support for phan and PHPStan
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

function is_multisite(): bool {
}

/**
 * @param array{fields: 'ids'} $args
 *
 * @return array<int>
 */
function get_sites( $args = array() ): array {
}

/**
 * @param int  $new_blog_id
 * @param null $deprecated
 *
 * @return true
 */
function switch_to_blog( $new_blog_id, $deprecated = null ): bool {
}

function restore_current_blog(): bool {
}

/**
 * @param string $option
 * @param mixed  $default_value
 *
 * @return mixed
 */
function get_site_option( $option, $default_value = false ) {
}
