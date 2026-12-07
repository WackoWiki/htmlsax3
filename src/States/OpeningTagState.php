<?php

declare(strict_types=1);

namespace HTMLSax3\States;

/**
 * Dealing with opening XML tags
 * @package HTMLSax3
 * @access protected
 */
class OpeningTagState implements State
{
	/**
	 * Handles attributes
	 * @param StateParser $context parser state
	 * @return array<string,string|null>
	 * @access protected
	 */
	public function parse_attributes(StateParser $context): array
	{
		$attributes = [];

		$context->ignore_whitespace();
		$attribute_name = $context->scan_until_characters("=/> \n\r\t");

		while ($attribute_name !== '')
		{
			$attribute_value = null;
			$context->ignore_whitespace();
			$char = $context->scan_character();

			if ($char === '=')
			{
				$context->ignore_whitespace();
				$char = $context->scan_character();

				if ($char === '"')
				{
					$attribute_value = $context->scan_until_string('"');
					$context->ignore_character();
				}
				else if ($char === "'")
				{
					$attribute_value = $context->scan_until_string("'");
					$context->ignore_character();
				}
				else
				{
					$context->unscan_character();
					$attribute_value =
					$context->scan_until_characters("> \n\r\t");
				}
			}
			else if ($char !== null)
			{
				$attribute_value = null;
				$context->unscan_character();
			}

			$attributes[$attribute_name] = $attribute_value;

			$context->ignore_whitespace();
			$attribute_name = $context->scan_until_characters("=/> \n\r\t");
		}

		return $attributes;
	}

	/**
	 * @param StateParser $context subclass
	 * @return int STATE_START
	 * @access protected
	 */
	public function parse(StateParser $context): int
	{
		$tag = $context->scan_until_characters("/> \n\r\t");

		if ($tag !== '')
		{
			$attributes = $this->parse_attributes($context);
			$char       = $context->scan_character();

			if ($char === '/')
			{
				$char = $context->scan_character();

				if ($char !== '>')
				{
					$context->unscan_character();
				}

				$context->handler_object_element->
				{$context->handler_method_opening}(
					$context->htmlsax,
					$tag,
					$attributes,
					true
				);
				$context->handler_object_element->
				{$context->handler_method_closing}(
					$context->htmlsax,
					$tag,
					true
				);
			}
			else
			{
				$context->handler_object_element->
				{$context->handler_method_opening}(
					$context->htmlsax,
					$tag,
					$attributes,
					false
				);
			}
		}

		return STATE_START;
	}
}
