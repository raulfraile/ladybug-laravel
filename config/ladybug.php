<?php

declare(strict_types=1);

return [
    // Disables all the dumps. By default, if APP_DEBUG is not enabled, so that a forgotten ld() shows nothing in production.
    'silenced' => env('LADYBUG_SILENCED', !env('APP_DEBUG', false)),

    // Format of the helpers: html, console, text, json, xml, toon or llm. NULL to choose it automatically. @ld is always HTML.
    'format' => env('LADYBUG_FORMAT'),

    // Shows only the attributes and the loaded relations of models, and the items of collections. With FALSE, everything.
    'summaries' => true,

    // Hides passwords, tokens, API keys and similar values, and also the attributes in $hidden of the models.
    'hide_secrets' => true,

    // Whether HTML blocks are open.
    'expanded' => false,

    // Shows the calls that led to the dump.
    'backtrace' => false,

    // Depth at which the contents of arrays and objects are omitted.
    'array_max_nesting_level' => 9,
    'object_max_nesting_level' => 3,

    // Characters of each string, and items of each array, that are shown. 0 for no limit.
    'max_string_length' => 10_000,
    'max_items' => 1_000,

    // Classes that implement Ladybug\Inspector\Inspector, to choose what to show of your own classes.
    'inspectors' => [],
];
