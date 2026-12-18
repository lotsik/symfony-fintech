<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude('var')
    ->notPath([
        'config/bundles.php',
        'config/reference.php',
    ])
;

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony' => true,
        '@Symfony:risky' => true,
        'declare_strict_types' => true,
        'yoda_style' => false,
        'fopen_flags' => false,
        'general_phpdoc_annotation_remove' => [
            'annotations' => [
                '@author',
            ],
        ],
        'global_namespace_import' => true,
        'native_constant_invocation' => ['fix_built_in' => false],
        'native_function_invocation' => ['include' => []],
        'no_unreachable_default_argument_value' => true,
        'self_accessor' => false,
    ])
    ->setFinder($finder)
;
