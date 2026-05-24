<?php

declare(strict_types=1);

$finder = (new PhpCsFixer\Finder())
    ->in([
        __DIR__ . '/src',
    ])
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setFinder($finder)
    ->setCacheFile(__DIR__ . '/var/.php-cs-fixer.cache')
    ->setRules([
        '@PSR12'                      => true,
        '@Symfony'                    => true,
        'array_syntax'                => ['syntax' => 'short'],
        'declare_strict_types'        => true,
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'arguments', 'parameters']],
        'ordered_imports'             => ['sort_algorithm' => 'alpha'],
        'no_unused_imports'           => true,
        'no_useless_else'             => true,
        'no_useless_return'           => true,
        'single_quote'                => true,
        'binary_operator_spaces'      => [
            'default'   => 'single_space',
            'operators' => ['=>' => null],
        ],
        'concat_space'    => ['spacing' => 'one'],
        'phpdoc_align'    => ['align' => 'left'],
        'no_empty_phpdoc' => true,
        'phpdoc_trim'     => true,
        'yoda_style'      => false,
    ]);
