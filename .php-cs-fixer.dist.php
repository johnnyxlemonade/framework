<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->files()
    ->in([
        __DIR__ . '/src',
    ])
    ->append([
        __DIR__ . '/bin/lemonade',
    ])
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setUnsupportedPhpVersionAllowed(true)
    ->setCacheFile(__DIR__ . '/build/php-cs-fixer/.php-cs-fixer.cache')
    ->setFinder($finder)
    ->setRules([
        '@PER-CS2.0' => true,

        'declare_strict_types' => true,
        'header_comment' => [
            'header' => <<<'HEADER'
This file is part of the Lemonade Framework.

(c) Jan Mudrak <honzamudrak@gmail.com>

This source file is licensed under the Apache License, Version 2.0.
For the full copyright and license information, please view the LICENSE
file that was distributed with this source code.
HEADER,
            'comment_type' => 'comment',
            'location' => 'after_declare_strict',
            'separate' => 'both',
        ],
        'strict_param' => true,

        'array_syntax' => [
            'syntax' => 'short',
        ],

        'single_quote' => true,
        'no_unused_imports' => true,

        'ordered_imports' => [
            'sort_algorithm' => 'alpha',
            'imports_order' => [
                'class',
                'function',
                'const',
            ],
        ],

        'trailing_comma_in_multiline' => [
            'elements' => [
                'arguments',
                'arrays',
                'match',
                'parameters',
            ],
        ],

        'binary_operator_spaces' => [
            'default' => 'single_space',
        ],

        'concat_space' => [
            'spacing' => 'one',
        ],

        'blank_line_after_opening_tag' => true,
        'blank_line_after_namespace' => true,
        'single_blank_line_at_eof' => true,
        'no_extra_blank_lines' => true,
        'single_line_empty_body' => false,

        'no_superfluous_phpdoc_tags' => [
            'allow_mixed' => true,
        ],
    ]);
