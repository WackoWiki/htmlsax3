<?php

declare(strict_types=1);

/**
 * Coding standard for HTMLSax3.
 *
 * The house style is deliberately not PSR-12:
 *
 *  - indentation uses tabs, not spaces;
 *  - braces are always placed on their own line (Allman);
 *  - functions, methods, properties and variables are snake_case,
 *    classes are CamelCase;
 *  - the legacy `@package` / `@access` doc block tags are kept.
 *
 * The rules below encode that style instead of replacing it.
 */

$finder = PhpCsFixer\Finder::create()
	->in([__DIR__ . '/src', __DIR__ . '/tests'])
	->name('*.php');

return (new PhpCsFixer\Config())
	->setFinder($finder)
	->setIndent("\t")
	->setUnsupportedPhpVersionAllowed(true)
	->setRiskyAllowed(true)
	->setRules([
		'array_syntax'                 => ['syntax' => 'short'],
		'binary_operator_spaces'       => ['default' => 'align_single_space'],
		'braces_position'              => [
			'classes_opening_brace'           => 'next_line_unless_newline_at_signature_end',
			'control_structures_opening_brace' => 'next_line_unless_newline_at_signature_end',
			'functions_opening_brace'         => 'next_line_unless_newline_at_signature_end',
			'anonymous_classes_opening_brace' => 'next_line_unless_newline_at_signature_end',
			'allow_single_line_empty_anonymous_classes' => true,
		],
		'cast_spaces'                  => ['space' => 'single'],
		'concat_space'                 => ['spacing' => 'one'],
		'declare_strict_types'         => true,
		'encoding'                     => true,
		'full_opening_tag'             => true,
		'function_typehint_space'      => true,
		'heredoc_to_nowdoc'            => true,
		'include'                      => true,
		'indentation_type'             => true,
		'line_ending'                  => true,
		'lowercase_cast'               => true,
		'lowercase_static_reference'   => true,
		'magic_method_casing'          => true,
		'method_argument_space'        => ['on_multiline' => 'ensure_fully_multiline'],
		'no_alias_functions'           => true,
		'no_blank_lines_after_class_opening' => true,
		'no_closing_tag'               => true,
		'no_empty_phpdoc'              => true,
		'no_empty_statement'           => true,
		'no_extra_blank_lines'         => ['tokens' => ['extra', 'throw', 'use', 'use_trait']],
		'no_leading_import_slash'      => true,
		'no_leading_namespace_whitespace' => true,
		'no_mixed_echo_print'          => true,
		'no_multiline_whitespace_around_double_arrow' => true,
		'no_short_bool_cast'           => true,
		'no_singleline_whitespace_before_semicolons' => true,
		'no_spaces_around_offset'      => ['positions' => ['inside', 'outside']],
		'no_superfluous_phpdoc_tags'   => false,
		'no_trailing_comma_in_singleline' => true,
		'no_trailing_whitespace'       => true,
		'no_trailing_whitespace_in_comment' => true,
		'no_unneeded_control_parentheses' => true,
		'no_unused_imports'            => true,
		'no_whitespace_in_blank_line'  => true,
		'not_operator_with_successor_space' => true,
		'nullable_type_declaration_for_default_null_value' => false,
		'object_operator_without_whitespace' => true,
		'ordered_imports'              => ['sort_algorithm' => 'alpha'],
		'phpdoc_indent'                => true,
		'phpdoc_inline_tag_normalizer' => true,
		'phpdoc_no_access'             => false,
		'phpdoc_no_package'            => false,
		'phpdoc_no_useless_inheritdoc' => true,
		'phpdoc_scalar'                => true,
		'phpdoc_summary'               => false,
		'phpdoc_to_comment'            => false,
		'phpdoc_trim'                  => true,
		'phpdoc_types'                 => true,
		'psr_autoloading'              => true,
		'php_unit_method_casing'       => ['case' => 'snake_case'],
		'self_accessor'                => true,
		'short_scalar_cast'            => true,
		'simplified_null_return'       => false,
		'single_blank_line_at_eof'     => true,
		'single_blank_line_before_namespace' => true,
		'single_class_element_per_statement' => true,
		'single_import_per_statement'  => true,
		'single_line_after_imports'    => true,
		'single_quote'                 => true,
		'space_after_semicolon'        => true,
		'standardize_not_equals'       => true,
		'statement_indentation'        => true,
		'switch_case_semicolon_to_colon' => true,
		'switch_case_space'            => true,
		'ternary_operator_spaces'      => true,
		'trim_array_spaces'            => true,
		'types_spaces'                 => true,
		'unary_operator_spaces'        => true,
		'visibility_required'          => ['elements' => ['property', 'method', 'const']],
		'whitespace_after_comma_in_array' => true,
	]);
