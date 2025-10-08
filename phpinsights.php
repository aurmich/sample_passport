<?php

declare(strict_types=1);

use NunoMaduro\PhpInsights\Domain\Insights\ForbiddenNormalClasses;
use NunoMaduro\PhpInsights\Domain\Metrics\Code\Code;
use NunoMaduro\PhpInsights\Domain\Sniffs\ForbiddenSetterSniff;
use ObjectCalisthenics\Sniffs\Classes\ForbiddenPublicPropertySniff;
use PHP_CodeSniffer\Standards\Generic\Sniffs\CodeAnalysis\AssignmentInConditionSniff;
use PHP_CodeSniffer\Standards\PSR12\Sniffs\Classes\ClassInstantiationSniff;
use PhpCsFixer\Fixer\ClassNotation\SingleClassElementPerStatementFixer;
use SlevomatCodingStandard\Sniffs\Classes\SuperfluousAbstractClassNamingSniff;
use SlevomatCodingStandard\Sniffs\Classes\SuperfluousInterfaceNamingSniff;
use SlevomatCodingStandard\Sniffs\ControlStructures\DisallowEmptySniff;
use SlevomatCodingStandard\Sniffs\Functions\FunctionLengthSniff;
use SlevomatCodingStandard\Sniffs\TypeHints\DisallowMixedTypeHintSniff;

return [
    'preset' => 'laravel',

    'exclude' => [
        'bootstrap',
        'storage',
        'vendor',
        'node_modules',
    ],

    'add' => [
        // Custom insights
    ],

    'remove' => [
        // Allow normal classes (we use final classes)
        ForbiddenNormalClasses::class,
        // Allow assignment in conditions (intentional ternary patterns)
        AssignmentInConditionSniff::class,
        // Allow empty control structures (intentional design)
        DisallowEmptySniff::class,
        // Allow mixed type hints (Laravel's dynamic patterns)
        DisallowMixedTypeHintSniff::class,
        // Remove public property check for Spatie compatibility
        ForbiddenPublicPropertySniff::class,
        // Laravel style: Allow inline braces for empty methods/classes
        SingleClassElementPerStatementFixer::class,
        // Allow abstract/interface naming without prefix/suffix
        SuperfluousAbstractClassNamingSniff::class,
        SuperfluousInterfaceNamingSniff::class,
        // Laravel style: Allow new Class() without parentheses
        ClassInstantiationSniff::class,
        // Allow setters (needed for models)
        ForbiddenSetterSniff::class,
    ],

    'config' => [
        // Allow longer functions (we refactored to ~20 lines each)
        FunctionLengthSniff::class => [
            'maxLinesLength' => 25, // Allow up to 25 lines per function
        ],

        Code::class => [
            'line_length' => 120, // Laravel standard
        ],
    ],

    'requirements' => [
        'min-quality' => 90,
        'min-complexity' => 90,
        'min-architecture' => 85,
        'min-style' => 90,
    ],
];
