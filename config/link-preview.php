<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    */

    /**
     * Determines whether link previews should be cached for improved performance.
     * If true, the package will handle caching based on the configured cache type.
     */
    'enable_caching' => env('LINK_PREVIEW_ENABLE_CACHING', true),

    /**
     * Duration in seconds for which link previews should be cached.
     * Default is 1 week (7 days * 24 hours * 60 minutes * 60 seconds).
     */
    'cache_duration' => env('LINK_PREVIEW_CACHE_DURATION', 604800),

    /**
     * Cache type to use for storing link previews.
     *
     * Options:
     * 'model': Package will use its LinkPreview model to manage caching.
     * 'app': Package will use the default cache system configured in the Laravel project.
     *
     * COMING SOON:
     * 'global': a redix server maintained cache with CDN
     */
    'cache_type' => env('LINK_PREVIEW_CACHE_TYPE', 'model'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Client Configuration
    |--------------------------------------------------------------------------
    */

    /**
     * Request timeout in seconds.
     */
    'timeout' => env('LINK_PREVIEW_TIMEOUT', 15),

    /**
     * Connection timeout in seconds.
     */
    'connect_timeout' => env('LINK_PREVIEW_CONNECT_TIMEOUT', 10),

    /**
     * Maximum number of redirects to follow.
     */
    'max_redirects' => env('LINK_PREVIEW_MAX_REDIRECTS', 5),

    /**
     * User agent string for HTTP requests.
     */
    'user_agent' => env('LINK_PREVIEW_USER_AGENT', 'Teners/LinkPreview v2.0.0 (Compatible Bot)'),

    /**
     * Verify SSL certificates.
     */
    'verify_ssl' => env('LINK_PREVIEW_VERIFY_SSL', true),

    /**
     * Enable or disable specific parsers for link preview generation.
     *
     * Aside the default HTML parser you can specify
     * other parsers you want to enable.
     *
     * COMING_SOON
     */
    /** @todo */
    'enabled_parsers' => [
        // 'youtube' => env('LINK_PREVIEW_PARSER_YOUTUBE', false),
        // 'vimeo' => env('LINK_PREVIEW_PARSER_VIMEO', false),
        // 'twitter' => env('LINK_PREVIEW_PARSER_TWITTER', false),
    ]
];
