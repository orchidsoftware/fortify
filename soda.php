<?php

declare(strict_types=1);

use Cosmira\Soda\Config\RuleCatalog;
use Cosmira\Soda\Config\Soda;
use Cosmira\Soda\Contracts\Check;
use Cosmira\Soda\Rules\Architecture\NoDependencyCycles;
use Cosmira\Soda\Rules\Complexity\MaxReturnStatements;
use Cosmira\Soda\Rules\Complexity\NoRedundantRethrow;
use Cosmira\Soda\Rules\Documentation\MultilineConstantPhpDoc;
use Cosmira\Soda\Rules\Naming\VariableNameLength;
use Cosmira\Soda\Rules\Structure\MaxLineLength;

$rules = collect(RuleCatalog::standard())->keyBy(fn (Check $rule) => $rule::class);

return Soda::configure()
    ->withPaths([__DIR__.'/src'])
    ->with([
        ...$rules->all(),
        NoDependencyCycles::class => new NoDependencyCycles(modules: ['Orchid']),
        MaxLineLength::class      => new MaxLineLength(110),
        // Screen action parameter names match Fortify's injected actions.
        VariableNameLength::class => new VariableNameLength(max: 32),
        new MaxReturnStatements(4),
        new NoRedundantRethrow(),
        new MultilineConstantPhpDoc(['public', 'protected', 'private']),
    ]);
