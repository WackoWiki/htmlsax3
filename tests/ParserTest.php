<?php

declare(strict_types=1);

namespace HTMLSax3\Tests;

use HTMLSax3\HTMLSax3;
use HTMLSax3\NullHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the HTMLSax3 parser covering:
 *  - basic open/close/data callbacks
 *  - attributes parsing (quoted, unquoted, single quotes)
 *  - self-closing tags
 *  - comments, CDATA, doctype escapes
 *  - processing instructions
 *  - JASP/ASP markup
 *  - all parser options (decorators)
 *  - edge cases (empty input, malformed tags, unicode)
 */
#[CoversClass(HTMLSax3::class)]
#[CoversClass(NullHandler::class)]
final class ParserTest extends TestCase
{
	// -----------------------------------------------------------------------
	// Basic parsing
	// -----------------------------------------------------------------------

	public function test_parses_empty_document(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '');

		self::assertSame([], $handler->events);
	}

	public function test_parses_plain_text_without_tags(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, 'hello world');

		self::assertCount(1, $handler->events);
		self::assert_event('data', 'hello world', $handler->events[0]);
	}

	public function test_parses_simple_element(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<p>hello</p>');

		self::assertSame([
			['type' => 'open',  'tag' => 'p', 'attrs' => [], 'empty' => false],
			['type' => 'data',  'data' => 'hello'],
			['type' => 'close', 'tag' => 'p', 'empty' => false],
		], $handler->events);
	}

	public function test_parses_nested_elements(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<div><span><em>x</em></span></div>');

		self::assertSame([
			['type' => 'open',  'tag' => 'div',  'attrs' => [], 'empty' => false],
			['type' => 'open',  'tag' => 'span', 'attrs' => [], 'empty' => false],
			['type' => 'open',  'tag' => 'em',   'attrs' => [], 'empty' => false],
			['type' => 'data',  'data' => 'x'],
			['type' => 'close', 'tag' => 'em',   'empty' => false],
			['type' => 'close', 'tag' => 'span', 'empty' => false],
			['type' => 'close', 'tag' => 'div',  'empty' => false],
		], $handler->events);
	}

	public function test_parses_sibling_elements(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<p>a</p><p>b</p>');

		self::assertCount(6, $handler->events);
		self::assert_event('open', 'p', $handler->events[0]);
		self::assert_event('data', 'a', $handler->events[1]);
		self::assert_event('close', 'p', $handler->events[2]);
		self::assert_event('open', 'p', $handler->events[3]);
		self::assert_event('data', 'b', $handler->events[4]);
		self::assert_event('close', 'p', $handler->events[5]);
	}

	// -----------------------------------------------------------------------
	// Attributes
	// -----------------------------------------------------------------------

	public function test_parses_double_quoted_attributes(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<a href="https://example.com" title="click">link</a>');

		self::assertCount(3, $handler->events);
		self::assertSame(
			['href' => 'https://example.com', 'title' => 'click'],
			$handler->events[0]['attrs'],
		);
	}

	public function test_parses_single_quoted_attributes(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, "<a href='https://example.com'>link</a>");

		self::assertSame(['href' => 'https://example.com'], $handler->events[0]['attrs']);
	}

	public function test_parses_unquoted_attributes(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<a href=https://example.com title=click>link</a>');

		self::assertSame(
			['href' => 'https://example.com', 'title' => 'click'],
			$handler->events[0]['attrs'],
		);
	}

	public function test_parses_valueless_attributes(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<input disabled>');

		self::assertCount(1, $handler->events);
		self::assertSame(['disabled' => null], $handler->events[0]['attrs']);
	}

	public function test_parses_mixed_attributes(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<img src="/a.png" alt="image" width=100 loading="lazy">');

		self::assertSame(
			[
				'src'     => '/a.png',
				'alt'     => 'image',
				'width'   => '100',
				'loading' => 'lazy',
			],
			$handler->events[0]['attrs'],
		);
	}

	public function test_parses_attribute_with_spaces_in_value(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<div class="foo bar baz">x</div>');

		self::assertSame(['class' => 'foo bar baz'], $handler->events[0]['attrs']);
	}

	// -----------------------------------------------------------------------
	// Self-closing tags
	// -----------------------------------------------------------------------

	public function test_self_closing_tag_fires_open_and_close(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<br/>');

		self::assertSame([
			['type' => 'open',  'tag' => 'br', 'attrs' => [], 'empty' => true],
			['type' => 'close', 'tag' => 'br', 'empty' => true],
		], $handler->events);
	}

	public function test_self_closing_tag_with_space_before_slash(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<br />');

		self::assertCount(2, $handler->events);
		self::assertSame('br', $handler->events[0]['tag']);
		self::assertTrue($handler->events[0]['empty']);
	}

	public function test_self_closing_tag_with_attributes(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<img src="/x.png" alt="x"/>');

		self::assertSame(
			['src' => '/x.png', 'alt' => 'x'],
			$handler->events[0]['attrs'],
		);
		self::assertTrue($handler->events[0]['empty']);
		self::assertTrue($handler->events[1]['empty']);
	}

	// -----------------------------------------------------------------------
	// Whitespace
	// -----------------------------------------------------------------------

	public function test_preserves_leading_whitespace(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, "\n<p>x</p>");

		self::assertCount(4, $handler->events);
		self::assert_event('data', "\n", $handler->events[0]);
		self::assert_event('open', 'p', $handler->events[1]);
		self::assert_event('close', 'p', $handler->events[3]);
	}

	public function test_preserves_whitespace_between_tags(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, "<p>a</p>\n\n<p>b</p>");

		self::assertCount(7, $handler->events);
		self::assert_event('data', "\n\n", $handler->events[3]);
	}

	// -----------------------------------------------------------------------
	// Escapes (comments, CDATA, doctype)
	// -----------------------------------------------------------------------

	public function test_parses_html_comment(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<p>x</p><!-- a comment --><p>y</p>');

		$events = $handler->events;
		self::assert_event('close', 'p', $events[2]);
		self::assert_event('escape', '-- a comment --', $events[3]);
		self::assert_event('open', 'p', $events[4]);
	}

	public function test_parses_empty_comment(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, 'before<!--->after');

		$escape_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'escape',
		));
		self::assertCount(1, $escape_events);
	}

	public function test_parses_cdata_section(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<p><![CDATA[some <raw> content]]></p>');

		$escape_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'escape',
		));
		self::assertCount(1, $escape_events);
		self::assertStringContainsString('some <raw> content', $escape_events[0]['data']);
	}

	public function test_parses_doctype(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<!DOCTYPE html><html><body>x</body></html>');

		$escape_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'escape',
		));
		self::assertCount(1, $escape_events);
		self::assertStringContainsString('DOCTYPE', $escape_events[0]['data']);
	}

	// -----------------------------------------------------------------------
	// Processing instructions
	// -----------------------------------------------------------------------

	public function test_parses_xml_processing_instruction(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<?xml version="1.0"?><root/>');

		$pi_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'pi',
		));
		self::assertCount(1, $pi_events);
		self::assertSame('xml', $pi_events[0]['target']);
		self::assertStringContainsString('version="1.0"', $pi_events[0]['data']);
	}

	public function test_parses_php_processing_instruction(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, 'before<?php echo "x"; ?>after');

		$pi_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'pi',
		));
		self::assertCount(1, $pi_events);
		self::assertSame('php', $pi_events[0]['target']);
		self::assertStringContainsString('echo "x";', $pi_events[0]['data']);
	}

	// -----------------------------------------------------------------------
	// JASP / ASP markup
	// -----------------------------------------------------------------------

	public function test_parses_asp_tag(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, 'before<% asp code %>after');

		$jasp_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'jasp',
		));
		self::assertCount(1, $jasp_events);
		self::assertSame(' asp code ', $jasp_events[0]['data']);
	}

	// -----------------------------------------------------------------------
	// Unicode / multibyte
	// -----------------------------------------------------------------------

	public function test_parses_unicode_content(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<p>café ☕ 🦀</p>');

		self::assert_event('data', 'café ☕ 🦀', $handler->events[1]);
	}

	public function test_parses_unicode_attribute_value(): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, '<p title="日本語">x</p>');

		self::assertSame(['title' => '日本語'], $handler->events[0]['attrs']);
	}

	public function test_parses_utf8_bom(): void
	{
		$handler = $this->create_collecting_handler();
		$bom     = "\xEF\xBB\xBF";
		$this->parse_with($handler, $bom . '<p>x</p>');

		self::assert_event('open', 'p', $handler->events[1]);
	}

	// -----------------------------------------------------------------------
	// Parser options — Trim
	// -----------------------------------------------------------------------

	public function test_trim_option_trims_whitespace(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_option('XML_OPTION_TRIM_DATA_NODES');
		$parser->parse('<p>   hello   </p>');

		// The whitespace-only data between <p> and "hello" should be skipped,
		// and the trailing whitespace before </p> should be trimmed too.
		$data_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'data',
		));
		self::assertCount(1, $data_events);
		self::assertSame('hello', $data_events[0]['data']);
	}

	// -----------------------------------------------------------------------
	// Parser options — Case folding
	// -----------------------------------------------------------------------

	public function test_case_folding_converts_tags_to_upper(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_option('XML_OPTION_CASE_FOLDING');
		$parser->parse('<p>x</p>');

		self::assert_event('open', 'P', $handler->events[0]);
		self::assert_event('close', 'P', $handler->events[2]);
	}

	public function test_case_folding_leaves_attributes_alone(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_option('XML_OPTION_CASE_FOLDING');
		$parser->parse('<a href="x">link</a>');

		self::assertSame('A', $handler->events[0]['tag']);
		self::assertSame(['href' => 'x'], $handler->events[0]['attrs']);
	}

	// -----------------------------------------------------------------------
	// Parser options — Linefeed break
	// -----------------------------------------------------------------------

	public function test_linefeed_break_splits_data_on_newlines(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_option('XML_OPTION_LINEFEED_BREAK');
		$parser->parse("line1\nline2\nline3");

		$data_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'data',
		));
		self::assertSame(['line1', 'line2', 'line3'], array_column($data_events, 'data'));
	}

	// -----------------------------------------------------------------------
	// Parser options — Tab break
	// -----------------------------------------------------------------------

	public function test_tab_break_splits_data_on_tabs(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_option('XML_OPTION_TAB_BREAK');
		$parser->parse("col1\tcol2\tcol3");

		$data_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'data',
		));
		self::assertSame(['col1', 'col2', 'col3'], array_column($data_events, 'data'));
	}

	// -----------------------------------------------------------------------
	// Parser options — Entities unparsed
	// -----------------------------------------------------------------------

	public function test_entities_unparsed_splits_on_entity_syntax(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_option('XML_OPTION_ENTITIES_UNPARSED');
		$parser->parse('hello &amp; world &lt;tag&gt;');

		$data_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'data',
		));

		self::assertGreaterThanOrEqual(3, count($data_events));
		self::assertContains('&amp;', array_column($data_events, 'data'));
		self::assertContains('&lt;', array_column($data_events, 'data'));
		self::assertContains('&gt;', array_column($data_events, 'data'));
	}

	// -----------------------------------------------------------------------
	// Parser options — Entities parsed
	// -----------------------------------------------------------------------

	public function test_entities_parsed_decodes_entities(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_option('XML_OPTION_ENTITIES_PARSED');
		$parser->parse('hello &amp; world &lt;tag&gt;');

		$data_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'data',
		));
		$reconstructed = implode('', array_column($data_events, 'data'));

		self::assertSame('hello & world <tag>', $reconstructed);
	}

	// -----------------------------------------------------------------------
	// Parser options — Strip escapes
	// -----------------------------------------------------------------------

	public function test_strip_escapes_removes_comment_markers(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_escape_handler('escape_handler');
		$parser->set_option('XML_OPTION_STRIP_ESCAPES');
		$parser->parse('<!-- stripped comment -->');

		$escape_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'escape',
		));
		self::assertCount(1, $escape_events);
		self::assertSame(' stripped comment ', $escape_events[0]['data']);
		self::assertStringNotContainsString('--', $escape_events[0]['data']);
	}

	public function test_strip_escapes_removes_cdata_markers(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_escape_handler('escape_handler');
		$parser->set_option('XML_OPTION_STRIP_ESCAPES');
		$parser->parse('<![CDATA[ raw content ]]>');

		$escape_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'escape',
		));
		self::assertCount(1, $escape_events);
		self::assertStringNotContainsString('CDATA', $escape_events[0]['data']);
		self::assertStringNotContainsString('[', $escape_events[0]['data']);
		self::assertStringNotContainsString(']', $escape_events[0]['data']);
	}

	// -----------------------------------------------------------------------
	// Combined options
	// -----------------------------------------------------------------------

	public function test_linefeed_and_trim_together(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_option('XML_OPTION_LINEFEED_BREAK');
		$parser->set_option('XML_OPTION_TRIM_DATA_NODES');
		$parser->parse("  line1  \n  line2  \n  line3  ");

		$data_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'data',
		));
		self::assertSame(['line1', 'line2', 'line3'], array_column($data_events, 'data'));
	}

	public function test_all_options_combined(): void
	{
		$handler = $this->create_collecting_handler();
		$parser  = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_escape_handler('escape_handler');
		$parser->set_pi_handler('pi_handler');
		$parser->set_jasp_handler('jasp_handler');
		$parser->set_option('XML_OPTION_TRIM_DATA_NODES');
		$parser->set_option('XML_OPTION_CASE_FOLDING');
		$parser->set_option('XML_OPTION_LINEFEED_BREAK');
		$parser->set_option('XML_OPTION_TAB_BREAK');
		$parser->set_option('XML_OPTION_ENTITIES_PARSED');
		$parser->set_option('XML_OPTION_STRIP_ESCAPES');
		$parser->parse("<P>x\t&amp;\n<!-- comment --></P>");

		// Should not throw, should produce events.
		self::assertNotEmpty($handler->events);
	}

	// -----------------------------------------------------------------------
	// Cursor position tracking
	// -----------------------------------------------------------------------

	public function test_get_current_position_advances_during_parsing(): void
	{
		$handler = new class extends NullHandler
		{
			public ?int $position_at_data = null;

			public function data_handler(HTMLSax3 $parser, string $data): bool
			{
				$this->position_at_data = $parser->get_current_position();

				return true;
			}
		};

		$parser = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_data_handler('data_handler');
		$parser->parse('hello world');

		self::assertNotNull($handler->position_at_data);
		self::assertSame(11, $handler->position_at_data);
	}

	public function test_get_length_returns_document_length(): void
	{
		$handler = new class extends NullHandler
		{
			public ?int $length = null;

			public function data_handler(HTMLSax3 $parser, string $data): bool
			{
				$this->length = $parser->get_length();

				return true;
			}
		};

		$parser = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_data_handler('data_handler');
		$parser->parse('1234567890');

		self::assertSame(10, $handler->length);
	}

	// -----------------------------------------------------------------------
	// Invalid option
	// -----------------------------------------------------------------------

	public function test_setting_unknown_option_throws(): void
	{
		$parser = new HTMLSax3();

		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('HTMLSax3::set_option(BOGUS_OPTION) illegal');

		$parser->set_option('BOGUS_OPTION');
	}

	// -----------------------------------------------------------------------
	// set_object validation
	// -----------------------------------------------------------------------

	public function test_set_object_with_non_object_throws(): void
	{
		$parser = new HTMLSax3();

		$this->expectException(\TypeError::class);

		/** @phpstan-ignore-next-line — intentional type violation for testing */
		$parser->set_object('not an object');
	}

	// -----------------------------------------------------------------------
	// Data providers
	// -----------------------------------------------------------------------

	/**
	 * @return iterable<string, array{0: string, 1: string}>
	 */
	public static function html_fragment_provider(): iterable
	{
		yield 'paragraph'         => ['<p>x</p>',                'p'];
		yield 'span'              => ['<span>x</span>',          'span'];
		yield 'div with class'    => ['<div class="a">x</div>',  'div'];
		yield 'image'             => ['<img src="x.png"/>',      'img'];
		yield 'line break'        => ['<br/>',                   'br'];
		yield 'horizontal rule'   => ['<hr/>',                   'hr'];
		yield 'unordered list'    => ['<ul><li>x</li></ul>',     'ul'];
		yield 'ordered list'      => ['<ol><li>x</li></ol>',     'ol'];
		yield 'table'             => ['<table><tr><td>x</td></tr></table>', 'table'];
		yield 'heading'           => ['<h1>x</h1>',              'h1'];
		yield 'link'              => ['<a href="x">link</a>',    'a'];
		yield 'bold'              => ['<b>x</b>',                'b'];
		yield 'italic'            => ['<i>x</i>',                'i'];
		yield 'code'              => ['<code>x</code>',          'code'];
	}

	#[DataProvider('html_fragment_provider')]
	public function test_parses_common_html_fragments(string $fragment, string $expected_tag): void
	{
		$handler = $this->create_collecting_handler();
		$this->parse_with($handler, $fragment);

		$open_events = array_values(array_filter(
			$handler->events,
			static fn(array $e): bool => $e['type'] === 'open',
		));
		self::assertNotEmpty($open_events);
		self::assertSame($expected_tag, $open_events[0]['tag']);
	}

	// -----------------------------------------------------------------------
	// Helpers
	// -----------------------------------------------------------------------

	/**
	 * Attaches the handler to a new parser with all standard channels wired up,
	 * then parses $input.
	 */
	private function parse_with(object $handler, string $input): void
	{
		$parser = new HTMLSax3();
		$parser->set_object($handler);
		$parser->set_element_handler('open_handler', 'close_handler');
		$parser->set_data_handler('data_handler');
		$parser->set_escape_handler('escape_handler');
		$parser->set_pi_handler('pi_handler');
		$parser->set_jasp_handler('jasp_handler');
		$parser->parse($input);
	}

	/**
	 * Builds a fresh handler that records every callback into an $events array
	 * for later assertions.
	 */
	private function create_collecting_handler(): CollectingHandler
	{
		return new CollectingHandler();
	}

	/**
	 * @param array<string,mixed> $event
	 */
	private static function assert_event(string $type, string $value, array $event): void
	{
		self::assertSame($type, $event['type'] ?? null);

		$key = match ($type)
		{
			'data'   => 'data',
			'escape' => 'data',
			'pi'     => 'target',
			default  => 'tag',
		};

		self::assertSame($value, $event[$key] ?? null);
	}
}
