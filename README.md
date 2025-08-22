# Laravel Link Preview

![Laravel Link Preview](https://github.com/user-attachments/assets/c8960294-e74a-4649-aae1-8a9d0a2e547d)

A powerful and flexible Laravel package for extracting rich link previews with customizable parsers, intelligent caching, and support for Twitter/X, YouTube, and more. - [Some use cases](docs/use-cases.md)

[![Latest Version on Packagist](https://img.shields.io/packagist/v/teners/laravel-link-preview.svg?style=flat-square)](https://packagist.org/packages/teners/laravel-link-preview)
[![Issues](https://img.shields.io/github/issues/Teners-net/laravel-link-preview?style=flat-square)](https://github.com/Teners-net/laravel-link-preview/issues)
[![Stars](https://img.shields.io/github/stars/Teners-net/laravel-link-preview?style=flat-square)](https://github.com/Teners-net/laravel-link-preview/stargazers)
[![License](https://img.shields.io/github/license/Teners-net/laravel-link-preview?style=flat-square)](https://github.com/Teners-net/laravel-link-preview/blob/main/LICENSE.md)
[![Total Downloads](https://img.shields.io/packagist/dt/teners/laravel-link-preview.svg?style=flat-square)](https://packagist.org/packages/teners/laravel-link-preview)

## Features
- **Smart Platform Detection** - Automatically detects and handles Twitter/X, YouTube, Vimeo, and generic HTML
- **Flexible Caching** - Database or Laravel cache system with configurable expiration
- **Highly Configurable** - Extensive configuration options for timeouts, redirects, SSL verification
- **Mobile-Optimized** - Smart user agent handling for better compatibility
- **Extensible Architecture** - Easy to add custom parsers for new platforms
- **Rich Metadata** - Extracts titles, descriptions, images, videos, authors, and more
- **Auto-Pruning** - Automatic cleanup of expired cached entries

The package automatically detects different platforms and uses specialized parsers:
- **Twitter/X** - Enhanced metadata extraction with fallback mechanisms
- **Generic HTML** - Open Graph, Twitter Cards, and standard HTML meta tags
- **YouTube/Vimeo** - Video-specific metadata (coming soon)

## Installation
To install Laravel Link Preview via composer, run the following command in your terminal:

```bash
composer require teners/laravel-link-preview
```

Publish the package configuration file
```bash
php artisan vendor:publish --provider="Teners\LaravelLinkPreview\LaravelLinkPreviewServiceProvider" --tag="link-preview-config"
```

Run migrations to create the cache table (if using model-based caching):

```bash
php artisan migrate
```


## Usage

```php
use Teners\LaravelLinkPreview\LinkPreview;

// Get link preview for any URL
$preview = LinkPreview::getPreview('https://example.com');

// Returns an array with extracted metadata
/*
[
    'title' => 'Example Website',
    'description' => 'This is an example website description',
    'cover' => 'https://example.com/image.jpg',
    'author' => 'John Doe',
    'keywords' => 'example, website, demo',
    'icon' => 'https://example.com/favicon.ico',
    'video' => 'https://example.com/video.mp4',
    'video_type' => 'video/mp4'
]
*/
```

#### Using the Built-in Route

The package includes a convenient route for AJAX requests:

```javascript
// GET request to /link-preview?url=https://example.com
fetch('/link-preview?url=' + encodeURIComponent(url))
    .then(response => response.json())
    .then(data => {
        console.log(data); // Link preview data
    });
```

### Configuration

The package provides extensive configuration options in `config/link-preview.php`:

```php
// Enable/disable caching
'enable_caching' => env('LINK_PREVIEW_ENABLE_CACHING', true),

// Cache duration in seconds (default: 1 week)
'cache_duration' => env('LINK_PREVIEW_CACHE_DURATION', 604800),

// Cache type: 'model' (database) or 'app' (Laravel cache)
'cache_type' => env('LINK_PREVIEW_CACHE_TYPE', 'model'),

// Request timeout
'timeout' => env('LINK_PREVIEW_TIMEOUT', 15),

// Connection timeout
'connect_timeout' => env('LINK_PREVIEW_CONNECT_TIMEOUT', 10),

// Maximum redirects
'max_redirects' => env('LINK_PREVIEW_MAX_REDIRECTS', 5),

// User agent
'user_agent' => env('LINK_PREVIEW_USER_AGENT', 'Teners/LinkPreview v2.0.0 (Compatible Bot)'),

// SSL verification
'verify_ssl' => env('LINK_PREVIEW_VERIFY_SSL', true),
```

## Contributions
Contributions are **welcome** via Pull Requests on [Github](https://github.com/Teners-net/laravel-link-preview).
- Please document any change you made as neccesary in the README.md.
- Follow PSR-12 coding standards
- Write tests for new features
- Update documentation for any changes
- Make one pull request per feature/fix
- Ensure all tests pass

### Roadmap Items (Help Wanted!)
- Add Other Parsers to extrack videos
    - YouTube parser
    - Vimeo parser implementation
- JavaScript/Puppeteer reader for dynamic content
- Image size validation and quality checks
- Global CDN cache option
- Instagram parser
- LinkedIn parser


## Issues
Please report any issue you encounter in using the package through the [Github Issues](https://github.com/Teners-net/laravel-link-preview/issues) tab.

When reporting issues, please include:
- Laravel version
- PHP version
- Package version
- Code example
- Error messages


## Testing

``` bash
composer test
```

## Credits

- [Emmanuel Adesina](https://github.com/ThePlatinum)

Contributors list will be added here

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

<div align="center" style="margin-top: 50px">
<p>Made with ❤️ by <a href="https://teners.net">Teners</a>  - if this package helped you ⭐ <a href="https://github.com/Teners-net/laravel-link-preview">Star us on GitHub</a></p>
</div>