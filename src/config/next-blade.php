<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Frontend Source Path
    |--------------------------------------------------------------------------
    |
    | The path to your Next.js project relative to the Laravel root.
    | This is where `next build` outputs the static export.
    |
    */
    'frontend_path' => base_path('frontend'),

    /*
    |--------------------------------------------------------------------------
    | Static Export Directory
    |--------------------------------------------------------------------------
    |
    | The Next.js static export output directory. By default Next.js
    | exports to `out/` when `output: 'export'` is set in next.config.
    |
    */
    'out_dir' => base_path('frontend/out'),

    /*
    |--------------------------------------------------------------------------
    | Laravel Views Subdirectory
    |--------------------------------------------------------------------------
    |
    | The subdirectory inside `resources/views/` where compiled Blade
    | templates will be placed. The final path will be:
    | resources/views/{views_subdir}/
    |
    */
    'views_subdir' => 'frontend',

    /*
    |--------------------------------------------------------------------------
    | Public Asset Directories
    |--------------------------------------------------------------------------
    |
    | Directories from the Next.js export that should be copied directly
    | to Laravel's `public/` directory (e.g. _next for JS/CSS chunks).
    |
    */
    'public_asset_dirs' => ['_next'],

    /*
    |--------------------------------------------------------------------------
    | Protected Public Files
    |--------------------------------------------------------------------------
    |
    | Files in `public/` that should never be overwritten or deleted
    | during the sync process.
    |
    */
    'protected_files' => ['index.php', '.htaccess', 'robots.txt', 'sitemap.xml'],

    /*
    |--------------------------------------------------------------------------
    | Escape Non-Blade @ Symbols
    |--------------------------------------------------------------------------
    |
    | When true, any `@` symbol that is NOT a recognized Blade directive
    | (like @context, @type in JSON-LD) will be escaped to `@@` to
    | prevent Blade compilation errors.
    |
    */
    'escape_at_symbols' => true,

    /*
    |--------------------------------------------------------------------------
    | Decode HTML Entities in Blade Expressions
    |--------------------------------------------------------------------------
    |
    | Next.js encodes quotes as HTML entities (&#x27;, &quot;) inside
    | exported HTML. When true, these are decoded inside {{ }} and {!! !!}
    | blocks to prevent PHP syntax errors.
    |
    */
    'decode_html_entities' => true,

    /*
    |--------------------------------------------------------------------------
    | Register .html Extension as Blade
    |--------------------------------------------------------------------------
    |
    | When true, the service provider will register `.html` files with
    | Laravel's Blade compiler engine so they can use Blade syntax.
    |
    */
    'register_html_extension' => true,

];
