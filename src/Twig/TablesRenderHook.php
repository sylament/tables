<?php

declare(strict_types=1);

namespace Sylament\Tables\Twig;

class TablesRenderHook
{
    public const string CONTENT_AFTER = 'tables::content.after';

    public const string CONTENT_BEFORE = 'tables::content.before';

    public const string SELECTION_INDICATOR_ACTIONS_AFTER = 'tables::selection.indicator.actions.after';

    public const string SELECTION_INDICATOR_ACTIONS_BEFORE = 'tables::selection.indicator.actions.before';

    public const string HEADER_AFTER = 'tables::header.after';

    public const string HEADER_BEFORE = 'tables::header.before';

    public const string TOOLBAR_AFTER = 'tables::toolbar.after';

    public const string TOOLBAR_BEFORE = 'tables::toolbar.before';

    public const string TOOLBAR_COLUMN_MANAGER_TRIGGER_AFTER = 'tables::toolbar.toggle-column-trigger.after';

    public const string TOOLBAR_COLUMN_MANAGER_TRIGGER_BEFORE = 'tables::toolbar.toggle-column-trigger.before';

    public const string TOOLBAR_END = 'tables::toolbar.end';

    public const string TOOLBAR_GROUPING_SELECTOR_AFTER = 'tables::toolbar.grouping-selector.after';

    public const string TOOLBAR_GROUPING_SELECTOR_BEFORE = 'tables::toolbar.grouping-selector.before';

    public const string TOOLBAR_REORDER_TRIGGER_AFTER = 'tables::toolbar.reorder-trigger.after';

    public const string TOOLBAR_REORDER_TRIGGER_BEFORE = 'tables::toolbar.reorder-trigger.before';

    public const string TOOLBAR_SEARCH_AFTER = 'tables::toolbar.search.after';

    public const string TOOLBAR_SEARCH_BEFORE = 'tables::toolbar.search.before';

    public const string TOOLBAR_START = 'tables::toolbar.start';

    public const string HEADER_CELL = 'tables::header.cell';
}
