<?php

declare(strict_types=1);

namespace HTMLSax3\Tests;

use HTMLSax3\HTMLSax3;
use HTMLSax3\NullHandler;

/**
 * Handler that records every SAX callback into an $events array so that the
 * parser output can be asserted on.
 *
 * @package HTMLSax3
 */
final class CollectingHandler extends NullHandler
{
	/**
	 * Recorded callbacks in the order they were fired
	 * @var list<array<string,mixed>>
	 */
	public array $events = [];

	/**
	 * Records an opening tag
	 * @param HTMLSax3 $parser
	 * @param string $tag tag name
	 * @param array<string,string|null> $attrs tag attributes
	 * @param bool $empty whether the tag was self closing
	 * @return bool
	 */
	public function open_handler(HTMLSax3 $parser, string $tag, array $attrs = [], bool $empty = false): bool
	{
		$this->events[] = [
			'type'  => 'open',
			'tag'   => $tag,
			'attrs' => $attrs,
			'empty' => $empty,
		];

		return true;
	}

	/**
	 * Records a closing tag
	 * @param HTMLSax3 $parser
	 * @param string $tag tag name
	 * @param bool $empty whether the tag was self closing
	 * @return bool
	 */
	public function close_handler(HTMLSax3 $parser, string $tag, bool $empty = false): bool
	{
		$this->events[] = [
			'type'  => 'close',
			'tag'   => $tag,
			'empty' => $empty,
		];

		return true;
	}

	/**
	 * Records character data
	 * @param HTMLSax3 $parser
	 * @param string $data element data
	 * @return bool
	 */
	public function data_handler(HTMLSax3 $parser, string $data): bool
	{
		$this->events[] = [
			'type' => 'data',
			'data' => $data,
		];

		return true;
	}

	/**
	 * Records an XML escape (comment, CDATA or doctype)
	 * @param HTMLSax3 $parser
	 * @param string $data escaped section
	 * @return bool
	 */
	public function escape_handler(HTMLSax3 $parser, string $data): bool
	{
		$this->events[] = [
			'type' => 'escape',
			'data' => $data,
		];

		return true;
	}

	/**
	 * Records a processing instruction
	 * @param HTMLSax3 $parser
	 * @param string $target PI target
	 * @param string $data PI body
	 * @return bool
	 */
	public function pi_handler(HTMLSax3 $parser, string $target, string $data): bool
	{
		$this->events[] = [
			'type'   => 'pi',
			'target' => $target,
			'data'   => $data,
		];

		return true;
	}

	/**
	 * Records a JSP/ASP section
	 * @param HTMLSax3 $parser
	 * @param string $data JASP body
	 * @return bool
	 */
	public function jasp_handler(HTMLSax3 $parser, string $data): bool
	{
		$this->events[] = [
			'type' => 'jasp',
			'data' => $data,
		];

		return true;
	}
}
