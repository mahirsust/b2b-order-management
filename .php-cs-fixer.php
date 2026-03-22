<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->in(__DIR__ . '/backend/app')
    ->in(__DIR__ . '/backend/tests')
    ->name('*.php');

return (new Config())
    ->setRules([
        '@PSR12'                    => true,
        'array_syntax'              => ['syntax' => 'short'],
        'ordered_imports'           => ['sort_algorithm' => 'alpha'],
        'no_unused_imports'         => true,
        'not_operator_with_successor_space' => true,
        'trailing_comma_in_multiline' => true,
        'phpdoc_scalar'             => true,
        'unary_operator_spaces'     => true,
        'binary_operator_spaces'    => true,
        'blank_line_before_statement' => ['statements' => ['break', 'continue', 'declare', 'return', 'throw', 'try']],
        'no_extra_blank_lines'      => true,
        'single_quote'              => true,
        'no_whitespace_in_blank_line' => true,
    ])
    ->setFinder($finder);
