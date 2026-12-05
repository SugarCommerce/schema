

	/**
	 * What an upgrade changes to match the schema: it adds what the schema
	 * gained and drops what it lost ("drop": true in {schema_file}).
	 *
	 * @var string[]
	 * @since 1.0.0
	 */
	protected $reconcile = array( 'add', 'drop' );