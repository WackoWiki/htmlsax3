<?php

declare(strict_types=1);

namespace HTMLSax3\States;

use HTMLSax3\HTMLSax3;
use HTMLSax3\NullHandler;

/**
 * Define parser states.
 *
 * Kept as global constants for BC with code that references STATE_START,
 * STATE_TAG, etc. directly.
 */
const STATE_STOP        = 0;
const STATE_START       = 1;
const STATE_TAG         = 2;
const STATE_OPENING_TAG = 3;
const STATE_CLOSING_TAG = 4;
const STATE_ESCAPE      = 6;
const STATE_JASP        = 7;
const STATE_PI          = 8;

/**
 * Base State Parser
 * @package HTMLSax3
 * @access protected
 * @abstract
 */
class StateParser
{
	/**
	 * Instance of user front end class to be passed to callbacks
	 * @var HTMLSax3
	 * @access private
	 */
	public HTMLSax3 $htmlsax;

	/**
	 * User defined object for handling elements
	 * @var object
	 * @access private
	 */
	public object $handler_object_element;

	/**
	 * User defined open tag handler method
	 * @var string
	 * @access private
	 */
	public string $handler_method_opening;

	/**
	 * User defined close tag handler method
	 * @var string
	 * @access private
	 */
	public string $handler_method_closing;

	/**
	 * User defined object for handling data in elements
	 * @var object
	 * @access private
	 */
	public object $handler_object_data;

	/**
	 * User defined data handler method
	 * @var string
	 * @access private
	 */
	public string $handler_method_data;

	/**
	 * User defined object for handling processing instructions
	 * @var object
	 * @access private
	 */
	public object $handler_object_pi;

	/**
	 * User defined processing instruction handler method
	 * @var string
	 * @access private
	 */
	public string $handler_method_pi;

	/**
	 * User defined object for handling JSP/ASP tags
	 * @var object
	 * @access private
	 */
	public object $handler_object_jasp;

	/**
	 * User defined JSP/ASP handler method
	 * @var string
	 * @access private
	 */
	public string $handler_method_jasp;

	/**
	 * User defined object for handling XML escapes
	 * @var object
	 * @access private
	 */
	public object $handler_object_escape;

	/**
	 * User defined XML escape handler method
	 * @var string
	 * @access private
	 */
	public string $handler_method_escape;

	/**
	 * User defined handler object or NullHandler
	 * @var object
	 * @access private
	 */
	public object $handler_default;

	/**
	 * Parser options determining parsing behavior
	 * @var array<string,int>
	 * @access private
	 */
	public array $parser_options = [];

	/**
	 * XML document being parsed
	 * @var string
	 * @access private
	 */
	public string $rawtext = '';

	/**
	 * Position in XML document relative to start (0)
	 * @var int
	 * @access private
	 */
	public int $position = 0;

	/**
	 * Length of the XML document in characters
	 * @var int
	 * @access private
	 */
	public int $length = 0;

	/**
	 * Array of state objects
	 * @var array<int,State>
	 * @access private
	 */
	public array $states = [];

	/**
	 * Constructs StateParser setting up states
	 * @param HTMLSax3 $htmlsax instance of user front end class
	 * @access protected
	 */
	public function __construct(HTMLSax3 $htmlsax)
	{
		$this->htmlsax = $htmlsax;

		$this->states[STATE_START]       = new StartingState();
		$this->states[STATE_CLOSING_TAG] = new ClosingTagState();
		$this->states[STATE_TAG]         = new TagState();
		$this->states[STATE_OPENING_TAG] = new OpeningTagState();
		$this->states[STATE_PI]          = new PiState();
		$this->states[STATE_JASP]        = new JaspState();
		$this->states[STATE_ESCAPE]      = new EscapeState();

		$this->parser_options['XML_OPTION_TRIM_DATA_NODES']   = 0;
		$this->parser_options['XML_OPTION_CASE_FOLDING']      = 0;
		$this->parser_options['XML_OPTION_LINEFEED_BREAK']    = 0;
		$this->parser_options['XML_OPTION_TAB_BREAK']         = 0;
		$this->parser_options['XML_OPTION_ENTITIES_PARSED']   = 0;
		$this->parser_options['XML_OPTION_ENTITIES_UNPARSED'] = 0;
		$this->parser_options['XML_OPTION_STRIP_ESCAPES']     = 0;

		// Every callback channel starts out pointing at the default handler.
		$this->handler_default          = new NullHandler();
		$this->handler_object_element   = $this->handler_default;
		$this->handler_object_data      = $this->handler_default;
		$this->handler_object_pi        = $this->handler_default;
		$this->handler_object_jasp      = $this->handler_default;
		$this->handler_object_escape    = $this->handler_default;
		$this->handler_method_opening   = 'DoNothing';
		$this->handler_method_closing   = 'DoNothing';
		$this->handler_method_data      = 'DoNothing';
		$this->handler_method_pi        = 'DoNothing';
		$this->handler_method_jasp      = 'DoNothing';
		$this->handler_method_escape    = 'DoNothing';
	}

	/**
	 * Assigns the user defined handler object.
	 *
	 * Every callback channel that still points at the previous default
	 * object is updated as well, so that calling set_object() after the
	 * individual set_*_handler() calls still replaces the handler object
	 * for all channels. Channels that have been replaced by a decorator
	 * keep their decorator.
	 *
	 * @param object $object handler object containing SAX callback methods
	 * @access protected
	 * @return void
	 */
	public function set_handler_object(object $object): void
	{
		$previous = $this->handler_default;

		$this->handler_default = $object;

		if ($this->handler_object_element === $previous)
		{
			$this->handler_object_element = $object;
		}

		if ($this->handler_object_data === $previous)
		{
			$this->handler_object_data = $object;
		}

		if ($this->handler_object_pi === $previous)
		{
			$this->handler_object_pi = $object;
		}

		if ($this->handler_object_jasp === $previous)
		{
			$this->handler_object_jasp = $object;
		}

		if ($this->handler_object_escape === $previous)
		{
			$this->handler_object_escape = $object;
		}
	}

	/**
	 * Moves the position back one character
	 * @access protected
	 * @return void
	 */
	public function unscan_character(): void
	{
		--$this->position;
	}

	/**
	 * Moves the position forward one character
	 * @access protected
	 * @return void
	 */
	public function ignore_character(): void
	{
		++$this->position;
	}

	/**
	 * Returns the next character from the XML document or null if at end
	 * @access protected
	 * @return string|null
	 */
	public function scan_character(): ?string
	{
		if ($this->position < $this->length)
		{
			return $this->rawtext[$this->position++];
		}

		return null;
	}

	/**
	 * Returns a string from the current position to the next occurance
	 * of the supplied string
	 * @param string $string to search until
	 * @access protected
	 * @return string
	 */
	public function scan_until_string(string $string): string
	{
		$start = $this->position;
		$pos   = strpos($this->rawtext, $string, $start);

		if ($pos === false)
		{
			$this->position = $this->length;

			return substr($this->rawtext, $start);
		}

		$this->position = $pos;

		return substr($this->rawtext, $start, $pos - $start);
	}

	/**
	 * Returns a string from the current position until the first instance of
	 * one of the characters in the supplied string argument.
	 * @param string $string to search until
	 * @access protected
	 * @return string
	 */
	public function scan_until_characters(string $string): string
	{
		$start  = $this->position;
		$length = strcspn($this->rawtext, $string, $start);
		$this->position += $length;

		return substr($this->rawtext, $start, $length);
	}

	/**
	 * Moves the position forward past any whitespace characters
	 * @access protected
	 * @return void
	 */
	public function ignore_whitespace(): void
	{
		$this->position += strspn($this->rawtext, " \n\r\t", $this->position);
	}

	/**
	 * Begins the parsing operation, setting up any decorators, depending on
	 * parse options invoking _parse() to execute parsing
	 * @param string $data XML document to parse
	 * @access protected
	 * @return void
	 */
	public function parse(string $data): void
	{
		if ($this->parser_options['XML_OPTION_TRIM_DATA_NODES'] === 1)
		{
			$decorator = new \HTMLSax3\Decorators\Trim(
				$this->handler_object_data,
				$this->handler_method_data,
			);
			$this->handler_object_data = $decorator;
			$this->handler_method_data = 'trim_data';
		}

		if ($this->parser_options['XML_OPTION_CASE_FOLDING'] === 1)
		{
			$open_decor = new \HTMLSax3\Decorators\CaseFolding(
				$this->handler_object_element,
				$this->handler_method_opening,
				$this->handler_method_closing,
			);
			$this->handler_object_element = $open_decor;
			$this->handler_method_opening = 'fold_open';
			$this->handler_method_closing = 'fold_close';
		}

		if ($this->parser_options['XML_OPTION_LINEFEED_BREAK'] === 1)
		{
			$decorator = new \HTMLSax3\Decorators\Linefeed(
				$this->handler_object_data,
				$this->handler_method_data,
			);
			$this->handler_object_data = $decorator;
			$this->handler_method_data = 'break_data';
		}

		if ($this->parser_options['XML_OPTION_TAB_BREAK'] === 1)
		{
			$decorator = new \HTMLSax3\Decorators\Tab(
				$this->handler_object_data,
				$this->handler_method_data,
			);
			$this->handler_object_data = $decorator;
			$this->handler_method_data = 'break_data';
		}

		if ($this->parser_options['XML_OPTION_ENTITIES_UNPARSED'] === 1)
		{
			$decorator = new \HTMLSax3\Decorators\Entities_Unparsed(
				$this->handler_object_data,
				$this->handler_method_data,
			);
			$this->handler_object_data = $decorator;
			$this->handler_method_data = 'break_data';
		}

		if ($this->parser_options['XML_OPTION_ENTITIES_PARSED'] === 1)
		{
			$decorator = new \HTMLSax3\Decorators\Entities_Parsed(
				$this->handler_object_data,
				$this->handler_method_data,
			);
			$this->handler_object_data = $decorator;
			$this->handler_method_data = 'break_data';
		}

		// Note switched on by default
		if ($this->parser_options['XML_OPTION_STRIP_ESCAPES'] === 1)
		{
			$decorator = new \HTMLSax3\Decorators\Escape_Stripper(
				$this->handler_object_escape,
				$this->handler_method_escape,
			);
			$this->handler_object_escape = $decorator;
			$this->handler_method_escape = 'strip';
		}

		$this->rawtext  = $data;
		$this->length   = strlen($data);
		$this->position = 0;
		$this->_parse();
	}

	/**
	 * Performs the parsing itself, delegating calls to a specific parser
	 * state
	 * @param int $state object to parse with
	 * @access protected
	 * @return void
	 */
	public function _parse(int $state = STATE_START): void
	{
		do
		{
			$state = $this->states[$state]->parse($this);
		}
		while ($state !== STATE_STOP && $this->position < $this->length);
	}
}
