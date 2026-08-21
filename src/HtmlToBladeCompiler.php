<?php

namespace Tzsmm\NextBlade;

class HtmlToBladeCompiler
{
    protected array $config;

    /**
     * Blade directives that should NOT be escaped when found after @.
     * This list covers all built-in Laravel Blade directives.
     */
    protected array $bladeDirectives = [
        'if', 'else', 'elseif', 'endif',
        'auth', 'elseauth', 'endauth',
        'guest', 'endguest',
        'unless', 'endunless',
        'isset', 'endisset',
        'empty', 'endempty',
        'switch', 'case', 'default', 'endswitch',
        'foreach', 'endforeach',
        'for', 'endfor',
        'forelse', 'endforelse',
        'while', 'endwhile',
        'break', 'continue',
        'include', 'includeIf', 'includeWhen', 'includeFirst',
        'extends', 'section', 'endsection',
        'yield', 'show', 'parent',
        'stack', 'push', 'endpush', 'prepend', 'endprepend',
        'once', 'endonce',
        'php', 'endphp',
        'json', 'js',
        'class', 'style',
        'checked', 'selected', 'disabled', 'readonly', 'required',
        'error', 'enderror',
        'vite', 'env', 'production', 'endproduction',
        'props', 'aware',
        'can', 'cannot', 'endcan', 'endcannot',
        'hasSection', 'sectionMissing',
        'csrf', 'method',
        'dd', 'dump',
        'verbatim', 'endverbatim',
        'component', 'endcomponent', 'slot', 'endslot',
    ];

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Prepare a static HTML string for Laravel's Blade compiler.
     *
     * This does NOT inject any variables. Users write Blade syntax
     * directly in their Next.js components ({{ $title }}, @if($user), etc.)
     * and Laravel's native Blade engine compiles them.
     *
     * This only handles:
     * 1. Escaping non-Blade @ symbols so JSON-LD @context/@type don't crash Blade
     * 2. Decoding HTML entities that Next.js encodes inside Blade expressions
     */
    public function compile(string $html): string
    {
        // 1. Escape non-Blade @ symbols
        if ($this->config['escape_at_symbols'] ?? true) {
            $html = $this->escapeNonBladeAtSymbols($html);
        }

        // 2. Decode HTML entities inside Blade expressions
        if ($this->config['decode_html_entities'] ?? true) {
            $html = $this->decodeEntitiesInBladeExpressions($html);
        }

        return $html;
    }

    /**
     * Escape @ symbols that are NOT recognized Blade directives.
     * Prevents JSON-LD @context, @type, @id from crashing the Blade compiler.
     */
    protected function escapeNonBladeAtSymbols(string $html): string
    {
        $directivesPattern = implode('|', array_map(function ($d) {
            return preg_quote($d, '/');
        }, $this->bladeDirectives));

        // Match @word that is NOT a known directive
        return preg_replace_callback(
            '/(?<=^|[\s()\[\]{}\x27",;:])@([a-zA-Z_]+)/m',
            function ($matches) use ($directivesPattern) {
                if (preg_match('/^(' . $directivesPattern . ')$/i', $matches[1])) {
                    return $matches[0]; // Keep recognized directives
                }
                return '@@' . $matches[1]; // Escape unknown ones
            },
            $html
        );
    }

    /**
     * Decode HTML entities inside {{ }}, {!! !!}, and @directive() blocks.
     * Next.js encodes quotes as &#x27; and &quot; which break PHP syntax.
     */
    protected function decodeEntitiesInBladeExpressions(string $html): string
    {
        // {{ ... }}
        $html = preg_replace_callback('/\{\{\s*(.*?)\s*\}\}/s', function ($m) {
            return '{{ ' . $this->decodeHtmlEntities($m[1]) . ' }}';
        }, $html);

        // {!! ... !!}
        $html = preg_replace_callback('/\{!!\s*(.*?)\s*!!\}/s', function ($m) {
            return '{!! ' . $this->decodeHtmlEntities($m[1]) . ' !!}';
        }, $html);

        // @directive(...)
        $html = preg_replace_callback('/@([a-zA-Z_]+)\s*\((.*?)\)/s', function ($m) {
            return '@' . $m[1] . '(' . $this->decodeHtmlEntities($m[2]) . ')';
        }, $html);

        return $html;
    }

    /**
     * Decode common HTML entities back to their original characters.
     */
    protected function decodeHtmlEntities(string $str): string
    {
        return str_replace(
            ['&amp;', '&lt;', '&gt;', '&quot;', '&#x27;', '&#39;'],
            ['&', '<', '>', '"', "'", "'"],
            $str
        );
    }
}
