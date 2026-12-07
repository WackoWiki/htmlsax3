<?php

declare(strict_types=1);

namespace HTMLSax3\States;

/**
 * Dealing with closing XML tags
 * @package HTMLSax3
 * @access protected
 */
class ClosingTagState implements State
{
	/**
	 * @param StateParser $context subclass
	 * @return int STATE_START
	 * @access protected
	 */
	public function parse(StateParser $context): int
	{
		$tag = $context->scan_until_characters('/>');

		if ($tag !== '')
		{
			$char = $context->scan_character();

			if ($char === '/')
			{
				$char = $context->scan_character();

				if ($char !== '>')
				{
					$context->unscan_character();
				}
			}

			$context->handler_object_element->
			{$context->handler_method_closing}($context->htmlsax, $tag, false);
		}

		return STATE_START;
	}
}
