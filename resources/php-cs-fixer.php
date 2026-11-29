<?php

declare(strict_types=1);

use Phalcon\CodeQuality\PhpCsFixer\ConfigFactory;

$root = dirname(__DIR__);

$config = ConfigFactory::create(
    [
        $root . '/public',
        $root . '/resources/migrations',
        $root . '/resources/seeds',
        $root . '/src',
        $root . '/tests',
    ],
    $root . '/tests/_output/.php-cs-fixer.cache',
);

// Keep @PSR12 first and preserve the Phalcon alignment and other inherited rules.
$rules = array_replace($config->getRules(), [
    'array_indentation' => true,
    'array_syntax' => [
        'syntax' => 'short',
    ],
    'attribute_block_no_spaces' => true,
    'attribute_empty_parentheses' => [
        'use_parentheses' => false,
    ],
    'class_keyword' => true,
    'combine_consecutive_issets' => true,
    'combine_nested_dirname' => true,
    'concat_space' => [
        'spacing' => 'one',
    ],
    'dir_constant' => true,
    'explicit_string_variable' => true,
    'fully_qualified_strict_types' => [
        'import_symbols' => true,
    ],
    'global_namespace_import' => [
        'import_classes' => false,
        'import_functions' => null,
        'import_constants' => null,
    ],
    'list_syntax' => [
        'syntax' => 'short',
    ],
    'logical_operators' => true,
    'long_to_shorthand_operator' => true,
    'method_chaining_indentation' => true,
    'modernize_types_casting' => true,
    'new_expression_parentheses' => [
        'use_parentheses' => false,
    ],
    'no_alias_functions' => true,
    'no_blank_lines_after_phpdoc' => true,
    'no_empty_statement' => true,
    'no_redundant_readonly_property' => true,
    'no_short_bool_cast' => true,
    'no_spaces_around_offset' => true,
    'no_superfluous_elseif' => true,
    'no_trailing_comma_in_singleline' => [
        'elements' => ['arguments', 'array', 'array_destructuring', 'group_import'],
    ],
    'no_unneeded_braces' => true,
    'no_unneeded_final_method' => true,
    'no_unneeded_import_alias' => true,
    'no_useless_concat_operator' => true,
    'no_useless_else' => true,
    'no_useless_return' => true,
    'no_whitespace_before_comma_in_array' => true,
    'no_whitespace_in_empty_array' => true,
    'nullable_type_declaration' => [
        'syntax' => 'question_mark',
    ],
    'numeric_literal_separator' => [
        'strategy' => 'use_separator',
        'override_existing' => true,
    ],
    'operator_linebreak' => [
        'position' => 'beginning',
        'only_booleans' => false,
    ],
    'ordered_class_elements' => [
        'sort_algorithm' => 'alpha',
        'case_sensitive' => false,
        'order' => [
            'use_trait',
            'case',
            'constant_public',
            'constant_protected',
            'constant_private',
            'property_public_static',
            'property_protected_static',
            'property_private_static',
            'property_public',
            'property_protected',
            'property_private',
            'construct',
            'destruct',
            'magic',
            'phpunit',
            'method_public',
            'method_protected',
            'method_private',
        ],
    ],
    'php_unit_attributes' => [
        'keep_annotations' => false,
    ],
    'php_unit_data_provider_name' => [
        'prefix' => 'provide',
        'suffix' => 'Cases',
    ],
    'php_unit_data_provider_return_type' => true,
    'php_unit_mock_short_will_return' => true,
    'phpdoc_indent' => true,
    'phpdoc_line_span' => [
        'class' => 'multi',
        'method' => 'multi',
        'function' => 'multi',
        'property' => 'single',
        'const' => 'single',
        'case' => 'single',
        'other' => 'single',
        'trait_import' => null,
    ],
    'phpdoc_order' => [
        'order' => ['template', 'param', 'return', 'throws'],
    ],
    'phpdoc_order_by_value' => [
        'annotations' => ['throws'],
    ],
    'phpdoc_param_order' => true,
    'phpdoc_scalar' => true,
    'phpdoc_tag_casing' => [
        'tags' => [
            'inheritDoc',
            'template',
            'param',
            'return',
            'throws',
            'var',
            'property',
            'property-read',
            'property-write',
            'method',
            'see',
            'deprecated',
        ],
    ],
    'phpdoc_var_without_name' => true,
    'regular_callable_call' => true,
    'self_accessor' => true,
    'single_import_per_statement' => [
        'group_to_single_imports' => true,
    ],
    'single_line_comment_spacing' => true,
    'single_line_comment_style' => [
        'comment_types' => ['asterisk', 'hash'],
    ],
    'single_quote' => true,
    'trailing_comma_in_multiline' => [
        'after_heredoc' => true,
        'elements' => ['arguments', 'arrays', 'parameters', 'array_destructuring', 'match'],
    ],
    'trim_array_spaces' => true,
    'whitespace_after_comma_in_array' => true,
]);

return $config->setRules($rules);
