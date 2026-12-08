<?php
/**
 * The docblock every generated file opens with.
 *
 * @package     SugarCommerce\Schema
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Render;

use SugarCommerce\Schema\Config;

/**
 * File headers, from the plugin's settings.
 *
 * @since 1.0.0
 */
final class Header {

	/**
	 * The tag every generated file's header carries, and nothing written by
	 * hand does: what lets a run delete a copy it made before, and only that.
	 *
	 * @since 1.0.0
	 */
	public const string MARKER = '@generated';

	/**
	 * `<?php` and the file docblock.
	 *
	 * The copyright and licence lines are left out when they are set to
	 * nothing. The last line is the generated marker, naming the command
	 * that writes the file.
	 *
	 * @param Config $config  The settings.
	 * @param string $desc    What the file is.
	 * @param string $package Its @package.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function file( Config $config, string $desc, string $package ): string {
		$header = $config->get( 'header' );
		$lines  = [ " * @package     {$package}" ];

		if ( '' !== (string) $header['copyright'] ) {
			$lines[] = ' * @copyright   ' . $header['copyright'];
		}

		if ( '' !== (string) $header['license'] ) {
			$lines[] = ' * @license     ' . $header['license'];
		}

		$lines[] = ' * @since       ' . $header['since'];
		$lines[] = ' * ' . self::MARKER . '   ' . $config->get( 'command' );

		return "<?php\n/**\n * {$desc}\n *\n" . implode( "\n", $lines ) . "\n */\n";
	}

	/**
	 * The configured version in every `@since` of a template.
	 *
	 * @param Config $config The settings.
	 * @param string $text   The file.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function since( Config $config, string $text ): string {
		$since = (string) $config->get( 'header' )['since'];

		return '1.0.0' === $since ? $text : str_replace( '@since 1.0.0', '@since ' . $since, $text );
	}

	/**
	 * Whether a file is one this tool wrote: its opening docblock carries
	 * the marker.
	 *
	 * Only the header is read, so a hand-written file that mentions the tag
	 * further down -- in a comment, a string -- is not mistaken for one.
	 *
	 * @param string $text The file.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function generated( string $text ): bool {
		if ( 1 !== preg_match( '#\A<\?php\s*/\*\*(.*?)\*/#s', $text, $head ) ) {
			return false;
		}

		return 1 === preg_match( '/^\s*\* ' . preg_quote( self::MARKER, '/' ) . '\s/m', $head[1] );
	}
}
