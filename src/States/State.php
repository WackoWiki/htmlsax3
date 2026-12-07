<?php

declare(strict_types=1);

namespace HTMLSax3\States;

/**
 * Contract implemented by every parser state.
 *
 * States are pure state-machine steps: they consume the document at the
 * current cursor position and return the identifier of the next state.
 *
 * @package HTMLSax3
 * @access protected
 */
interface State
{
	/**
	 * Processes the document at the current cursor position.
	 *
	 * @param StateParser $context parser state holding the cursor and handlers
	 * @return int identifier of the next state
	 * @access protected
	 */
	public function parse(StateParser $context): int;
}
