
/**
 * One {sing}.
 *
 * Properties are declared rather than left dynamic: PHP 8.2 deprecates
 * dynamic properties, and an undeclared column would be a notice on every
 * read rather than anything obvious.
 *
 * @since 1.0.0
 */
class {single} extends {base} {
{concern}
{props}
	/**
	 * Finish a row made from what the database returned: its id an
	 * integer. In init(), not a constructor, so a query can make the row
	 * without configuring it (sugarcommerce/custom-tables's Hydrate).
	 *
	 * @return void
	 * @since 1.0.0
	 */
	protected function init(): void {
		parent::init();

		$this->id = (int) $this->id;
	}
}
