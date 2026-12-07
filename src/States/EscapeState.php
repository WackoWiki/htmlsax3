<?php

declare(strict_types=1);

namespace HTMLSax3\States;

/**
 * Deals with XML escapes handling comments and CDATA correctly
 * @package HTMLSax3
 * @access protected
 */
class EscapeState implements State
{
	/**
	 * @param StateParser $context subclass
	 * @return int STATE_START
	 * @access protected
	 */
	public function parse(StateParser $context): int
	{
		$char = $context->scan_character();

		if ($char === '-')
		{
			$char = $context->scan_character();
			$context->unscan_character();

			if ($char === '-')
			{
				$context->unscan_character();
				$text = $context->scan_until_string('-->');
				$text .= $context->scan_character();
				$text .= $context->scan_character();
			}
			else
			{
				$text = $context->scan_until_string('>');
			}
		}
		else if ($char === '[')
		{
			$context->unscan_character();
			$text = $context->scan_until_string(']>');
			$text .= $context->scan_character();
		}
		else
		{
			$context->unscan_character();
			$text = $context->scan_until_string('>');
		}

		$context->ignore_character();

		if ($text !== '')
		{
			$context->handler_object_escape->
			{$context->handler_method_escape}($context->htmlsax, $text);
		}

		return STATE_START;
	}
}
