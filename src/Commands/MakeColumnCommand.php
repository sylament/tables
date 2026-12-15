<?php

declare(strict_types=1);

namespace Sylament\Tables\Commands;

use Sylament\Support\Commands\MakeViewComponentCommand;

/**
 * @internal
 */
class MakeColumnCommand extends MakeViewComponentCommand
{
    public static function getCommandName(): string
    {
        return 'make:sylament-column';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a table column class and its template';
    }

    protected function getComponentNamespace(): string
    {
        return 'Sylament\\Tables\\Columns';
    }

    protected function getComponentKind(): string
    {
        return 'table column';
    }

    protected function getNameExample(): string
    {
        return 'StatusSwitcherColumn';
    }

    protected function getClassStubPath(): string
    {
        return dirname(__DIR__, 2) . '/stubs/Column.stub';
    }

    protected function getTemplateStubPath(): string
    {
        return dirname(__DIR__, 2) . '/stubs/ColumnTemplate.stub';
    }

    protected function getNextSteps(string $class, string $template): array
    {
        return [
            "Add {$class}::make('<property>') to a table's columns, then shape its cell in {$template}.",
        ];
    }
}
