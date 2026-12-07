<?php

//
// +----------------------------------------------------------------------+
// | This source file is subject to the BSD 3-Clause "New" or "Revised"  |
// | License that is bundled with this package in the file LICENSE.       |
// +----------------------------------------------------------------------+
// | Authors: Alexander Zhukov <alex@veresk.ru> Original port from Python |
// | Authors: Harry Fuecks <hfuecks@phppatterns.com> Port to PEAR + more  |
// | Authors: Many @ Sitepointforums Advanced PHP Forums                  |
// +----------------------------------------------------------------------+

declare(strict_types=1);

namespace HTMLSax3;

use HTMLSax3\States\StateParser;
use InvalidArgumentException;

/**
 * Main parser components
 * @package HTMLSax3
 */
/**
 * Required classes
 */

/**
 * User interface class. All user calls should only be made to this class
 * @package HTMLSax3
 * @access public
 */
class HTMLSax3
{
	/**
	 * Instance of concrete subclass of StateParser
	 * @var StateParser
	 * @access private
	 */
	public StateParser $state_parser;

	/**
	 * Constructs HTMLSax3 selecting concrete StateParser subclass
	 * depending on PHP version being used as well as setting the default
	 * NullHandler for all callbacks<br />
	 * <b>Example:</b>
	 * <pre>
	 * $my_handler = new MyHandler();
	 * $parser = new HTMLSax3();
	 * $parser->set_object($my_handler);
	 * $parser->set_option('XML_OPTION_CASE_FOLDING');
	 * $parser->set_element_handler('my_open_handler', 'my_close_handler');
	 * $parser->set_data_handler('my_data_handler');
	 * $parser->parse($xml);
	 * </pre>
	 * @access public
	 */
	public function __construct()
	{
		$this->state_parser = new \HTMLSax3\States\StateParser($this);

		$nullhandler = new NullHandler();
		$this->set_object($nullhandler);
		$this->set_element_handler('DoNothing', 'DoNothing');
		$this->set_data_handler('DoNothing');
		$this->set_pi_handler('DoNothing');
		$this->set_jasp_handler('DoNothing');
		$this->set_escape_handler('DoNothing');
	}

	/**
	 * Sets the user defined handler object. Throws an InvalidArgumentException
	 * if supplied argument is not an object.
	 *
	 * The handler object is attached to every callback channel that has not
	 * been replaced by a decorator, so it may be set before or after the
	 * individual set_*_handler() calls.
	 *
	 * @param object $object handler object containing SAX callback methods
	 * @access public
	 * @return true
	 */
	public function set_object(object $object): true
	{
		$this->state_parser->set_handler_object($object);

		return true;
	}

	/**
	 * Sets a parser option. By default, all options are switched off.
	 * Throws an InvalidArgumentException if option is invalid.<br />
	 * <b>Available options:</b>
	 * <ul>
	 * <li>XML_OPTION_TRIM_DATA_NODES: trim whitespace off the beginning
	 * and end of data passed to the data handler</li>
	 * <li>XML_OPTION_LINEFEED_BREAK: linefeeds result in additional data
	 * handler calls</li>
	 * <li>XML_OPTION_TAB_BREAK: tabs result in additional data handler
	 * calls</li>
	 * <li>XML_OPTION_ENTITIES_UNPARSED: XML entities are returned as
	 * seperate data handler calls in unparsed form</li>
	 * <li>XML_OPTION_ENTITIES_PARSED: (PHP 4.3.0+ only) XML entities are
	 * returned as seperate data handler calls and are parsed with
	 * PHP's html_entity_decode() function</li>
	 * <li>XML_OPTION_STRIP_ESCAPES: strips out the -- -- comment markers
	 * or CDATA markup inside an XML escape, if found.</li>
	 * </ul>
	 * To get HTMLSax to behave in the same way as the native PHP SAX parser,
	 * using it's default state, you need to switch on XML_OPTION_LINEFEED_BREAK,
	 * XML_OPTION_ENTITIES_PARSED and XML_OPTION_CASE_FOLDING
	 * @param string $name name of parser option
	 * @param int $value (optional) 1 to switch on, 0 for off
	 * @access public
	 * @return true
	 */
	public function set_option(string $name, int $value = 1): true
	{
		if (array_key_exists($name, $this->state_parser->parser_options))
		{
			$this->state_parser->parser_options[$name] = $value;

			return true;
		}

		throw new InvalidArgumentException(
			'HTMLSax3::set_option(' . $name . ') illegal',
		);
	}

	/**
	 * Sets the data handler method which deals with the contents of XML
	 * elements.<br />
	 * The handler method must accept two arguments, the first being an
	 * instance of HTMLSax3 and the second being the contents of an
	 * XML element e.g.
	 * <pre>
	 * function my_data_handler(HTMLSax3 $parser, string $data){}
	 * </pre>
	 * @param string $data_method name of method
	 * @access public
	 * @return void
	 * @see set_object
	 */
	public function set_data_handler(string $data_method): void
	{
		$this->state_parser->handler_object_data = $this->state_parser->handler_default;
		$this->state_parser->handler_method_data = $data_method;
	}

	/**
	 * Sets the open and close tag handlers
	 * <br />The open handler method must accept four arguments; the parser,
	 * the tag name, an array of attributes and a flag telling whether the
	 * tag was self closing e.g.
	 * <pre>
	 * function my_open_handler(HTMLSax3 $parser, string $tag, array $attrs, bool $empty){}
	 * </pre>
	 * The close handler method must accept three arguments; the parser,
	 * the tag name and the same self closing flag e.g.
	 * <pre>
	 * function my_close_handler(HTMLSax3 $parser, string $tag, bool $empty){}
	 * </pre>
	 * @param string $opening_method name of open method
	 * @param string $closing_method name of close method
	 * @access public
	 * @return void
	 * @see set_object
	 */
	public function set_element_handler(string $opening_method, string $closing_method): void
	{
		$this->state_parser->handler_object_element = $this->state_parser->handler_default;
		$this->state_parser->handler_method_opening = $opening_method;
		$this->state_parser->handler_method_closing = $closing_method;
	}

	/**
	 * Sets the processing instruction handler method e.g. for PHP open
	 * and close tags<br />
	 * The handler method must accept three arguments; the parser, the
	 * PI target and data inside the PI
	 * <pre>
	 * function my_pi_handler(HTMLSax3 $parser, string $target, string $data){}
	 * </pre>
	 * @param string $pi_method name of method
	 * @access public
	 * @return void
	 * @see set_object
	 */
	public function set_pi_handler(string $pi_method): void
	{
		$this->state_parser->handler_object_pi = $this->state_parser->handler_default;
		$this->state_parser->handler_method_pi = $pi_method;
	}

	/**
	 * Sets the XML escape handler method e.g. for comments and doctype
	 * declarations<br />
	 * The handler method must accept two arguments; the parser and the
	 * contents of the escaped section
	 * <pre>
	 * function my_escape_handler(HTMLSax3 $parser, string $data){}
	 * </pre>
	 * @param string $escape_method name of method
	 * @access public
	 * @return void
	 * @see set_object
	 */
	public function set_escape_handler(string $escape_method): void
	{
		$this->state_parser->handler_object_escape = $this->state_parser->handler_default;
		$this->state_parser->handler_method_escape = $escape_method;
	}

	/**
	 * Sets the JSP/ASP markup handler<br />
	 * The handler method must accept two arguments; the parser and
	 * body of the JASP tag
	 * <pre>
	 * function my_jasp_handler(HTMLSax3 $parser, string $data){}
	 * </pre>
	 * @param string $jasp_method name of method
	 * @access public
	 * @return void
	 * @see set_object
	 */
	public function set_jasp_handler(string $jasp_method): void
	{
		$this->state_parser->handler_object_jasp = $this->state_parser->handler_default;
		$this->state_parser->handler_method_jasp = $jasp_method;
	}

	/**
	 * Returns the current string position of the "cursor" inside the XML
	 * document
	 * <br />Intended for use from within a user defined handler called
	 * via the $parser reference e.g.
	 * <pre>
	 * function my_data_handler(HTMLSax3 $parser, string $data) {
	 *     echo('Current position: ' . $parser->get_current_position());
	 * }
	 * </pre>
	 * @access public
	 * @return int
	 * @see get_length
	 */
	public function get_current_position(): int
	{
		return $this->state_parser->position;
	}

	/**
	 * Returns the string length of the XML document being parsed
	 * @access public
	 * @return int
	 */
	public function get_length(): int
	{
		return $this->state_parser->length;
	}

	/**
	 * Start parsing some XML
	 * @param string $data XML document
	 * @access public
	 * @return void
	 */
	public function parse(string $data): void
	{
		$this->state_parser->parse($data);
	}
}
