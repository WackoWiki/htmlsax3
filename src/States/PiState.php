<?php

declare(strict_types=1);

namespace HTMLSax3\States;

/**
 * Deals with XML processing instructions
 * @package HTMLSax3
 * @access protected
 */
class PiState implements State
{
	/**
	 * @param StateParser $context subclass
	 * @return int STATE_START
	 * @access protected
	 */
	public function parse(StateParser $context): int
	{
		$target = $context->scan_until_characters(" \n\r\t");
		$data   = $context->scan_until_string('?>');

		if ($data !== '')
		{
			$context->handler_object_pi->
			{$context->handler_method_pi}($context->htmlsax, $target, $data);
		}

		$context->ignore_character();
		$context->ignore_character();

		return STATE_START;
	}
}
