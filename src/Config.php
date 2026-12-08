<?php
/**
 * What a plugin tells the generator about itself.
 *
 * @package     SugarCommerce\Schema
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema;

use SugarCommerce\Schema\Traits\Config\Paths;
use SugarCommerce\Schema\Traits\Config\Reading;
use SugarCommerce\Schema\Traits\Config\Resolving;
use SugarCommerce\Schema\Traits\Config\Rules;

/**
 * The generator's settings, resolved.
 *
 * Read from three places, each over the one before: `extra.schema` in the
 * plugin's composer.json, a `"$config"` object at the top of the schema file,
 * and a file passed with `--config`. Lists replace lists; objects merge key
 * by key.
 *
 * Everything that names the plugin is here and nowhere in the templates: the
 * namespace and prefixes, the classes the generated ones extend, where the
 * files go, what the column kinds are and which function cleans each.
 *
 * @since 1.0.0
 */
final class Config {

	use Paths;
	use Reading;
	use Resolving;
	use Rules;

	/**
	 * The integer column types.
	 *
	 * @since 1.0.0
	 */
	public const array INTEGERS = [ 'tinyint', 'smallint', 'mediumint', 'int', 'bigint' ];

	/**
	 * The text column types: no default in CREATE TABLE, no length passed on.
	 *
	 * @since 1.0.0
	 */
	public const array TEXTS = [ 'tinytext', 'text', 'mediumtext', 'longtext' ];

	/**
	 * Column keys that say how a value is shaped, not how the table is built.
	 *
	 * Left out of a table's fingerprint: MySQL never hears of them, so saying
	 * a column is a "key" must not raise a version and send BerlinDB looking
	 * for an upgrade there is none of.
	 *
	 * @since 1.0.0
	 */
	public const array NOT_DDL = [ 'kind', 'sanitize', 'default_function', 'transition' ];

	/**
	 * Every setting, with its default.
	 *
	 * @var array<string, mixed>
	 * @since 1.0.0
	 */
	private const array DEFAULTS = [
		'schema'            => 'bin/schema.json',
		'lock'              => '',
		'namespace'         => '',
		'package'           => '',
		'prefix'            => '',
		'function_prefix'   => '',
		'hook_prefix'       => '',
		'register_function' => '',
		'register_action'   => '',
		'default_number'    => '100',
		'kern'              => 'BerlinDB\\Database\\Kern',
		'bases'             => [
			'schema' => '',
			'table'  => '',
			'row'    => '',
			'query'  => '',
		],
		'paths'             => [
			'classes'   => 'src/Database',
			'functions' => 'functions',
			'concerns'  => '',
		],
		'components'        => [
			'class'   => 'Core',
			'summary' => 'The components this plugin ships with.',
		],
		'header'            => [
			'copyright' => '',
			'license'   => 'GPL-2.0-or-later',
			'since'     => '1.0.0',
		],
		'initial_version'   => '1',
		'command'           => 'vendor/bin/schema generate',
		'texts'             => self::TEXTS,
		'shapes'            => 'methods',
		'kinds'             => [],
		'rules'             => null,
	];

	/**
	 * The project root every path is relative to.
	 *
	 * @since 1.0.0
	 */
	public readonly string $root;

	/**
	 * The resolved settings.
	 *
	 * @var array<string, mixed>
	 * @since 1.0.0
	 */
	private array $values;

	/**
	 * Settings for one project: the given values over the defaults, with
	 * the kinds checked.
	 *
	 * @param string               $root   The project root.
	 * @param array<string, mixed> $values Settings, over the defaults.
	 *
	 * @throws GeneratorException When a required setting is missing or a kind is malformed.
	 * @since 1.0.0
	 */
	public function __construct( string $root, array $values ) {
		$this->root   = rtrim( $root, '/' );
		$this->values = self::resolve( self::merge( self::DEFAULTS, $values ) );
	}

	/**
	 * Read the settings for a project.
	 *
	 * @param string      $root The project root.
	 * @param string|null $file A settings file over the rest, from `--config`.
	 *
	 * @return self
	 * @throws GeneratorException When a file cannot be read or a setting is missing.
	 * @since 1.0.0
	 */
	public static function load( string $root, ?string $file = null ): self {
		$values   = [];
		$composer = rtrim( $root, '/' ) . '/composer.json';

		if ( is_file( $composer ) ) {
			$extra  = self::read_json( $composer )['extra']['schema'] ?? [];
			$values = is_array( $extra ) ? $extra : [];
		}

		$schema = rtrim( $root, '/' ) . '/' . ( $values['schema'] ?? self::DEFAULTS['schema'] );

		if ( is_file( $schema ) ) {
			$inline = self::read_json( $schema )['$config'] ?? [];
			$values = self::merge( $values, is_array( $inline ) ? $inline : [] );
		}

		if ( null !== $file ) {
			$values = self::merge( $values, self::read_json( $file ) );
		}

		return new self( $root, $values );
	}

	/**
	 * One setting.
	 *
	 * @param string $key The setting.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public function get( string $key ): mixed {
		return $this->values[ $key ] ?? null;
	}

	/**
	 * The function and whether it wants the column's length, for a kind.
	 *
	 * @param string $kind The kind.
	 *
	 * @return array{0: string, 1: bool}|null
	 * @since 1.0.0
	 */
	public function kind( string $kind ): ?array {
		return $this->values['kinds'][ $kind ] ?? null;
	}

	/**
	 * Every configured kind's name.
	 *
	 * @return array<int, string>
	 * @since 1.0.0
	 */
	public function kind_names(): array {
		return array_keys( $this->values['kinds'] );
	}

	/**
	 * A class's short name, as it is written after `extends`.
	 *
	 * @param string $class A fully qualified class name.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function short( string $class ): string {
		$parts = explode( '\\', trim( $class, '\\' ) );

		return (string) end( $parts );
	}
}
