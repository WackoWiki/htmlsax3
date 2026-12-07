<?php

declare(strict_types=1);

namespace HTMLSax3\States;

/**
 * Deals with JASP/ASP markup
 * @package HTMLSax3
 * @access protected
 */
class JaspState implements State
{
	/**
	 * @param StateParser $context subclass
	 * @return int STATE_START
	 * @access protected
	 */
	public function parse(StateParser $context): int
	{
		$text = $context->scan_until_string('%>');

		if ($text !== '')
		{
			$context->handler_object_jasp->
			{$context->handler_method_jasp}($context->htmlsax, $text);
		}

		$context->ignore_character();
		$context->ignore_character();

		return STATE_START;
	}
}
