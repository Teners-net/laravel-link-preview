<?php

namespace Teners\LaravelLinkPreview\Readers;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class HttpReader
{
    private static function getClient()
    {
        return new Client(self::getConfig());
    }

    /**
     * Get HTTP client configuration
     */
    private static function getConfig(): array
    {
        return [
            'timeout' => config('link-preview.timeout'),
            'connect_timeout' => config('link-preview.connect_timeout'),
            'allow_redirects' => [
                'max' => config('link-preview.max_redirects', 5),
                'strict' => true,
                'referer' => true,
                'protocols' => ['http', 'https']
            ],
            'headers' => [
                'User-Agent' => config('link-preview.user_agent', 'Teners/LinkPreview v2.0.0 (Compatible Bot)'),
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                'DNT' => '1',
                'Connection' => 'keep-alive',
            ],
            'verify' => config('link-preview.verify_ssl', true),
        ];
    }

    /**
     * Read URL content with enhanced error handling
     */
    public static function readUrl(string $url): object
    {
        try {
            $response = self::getClient()->get($url);

            $contentType = $response->getHeaderLine('Content-Type');
            $body = $response->getBody()->getContents();

            $encoding = self::detectEncoding($body, $contentType);
            if ($encoding && $encoding !== 'UTF-8') {
                $body = mb_convert_encoding($body, 'UTF-8', $encoding);
            }

            return (object) [
                'body' => $body,
                'content_type' => $contentType,
                'encoding' => $encoding,
                'headers' => self::getRelevantHeaders($response)
            ];
        } catch (Exception $e) {
            return (object) [
                'body' => $e->getMessage(),
                'headers' => $e instanceof RequestException ? self::getRelevantHeaders($e->getResponse()) : []
            ];
        }
    }

    /**
     * Detect content encoding
     */
    private static function detectEncoding(string $content, string $contentType): ?string
    {
        // Check Content-Type header for charset
        if (preg_match('/charset=([^;\s]+)/i', $contentType, $matches)) {
            return trim($matches[1], '"\'');
        }

        // Check HTML meta tag for charset
        if (preg_match('/<meta[^>]+charset[^>]*content=["\']?([^"\'>\s]+)/i', $content, $matches)) {
            return $matches[1];
        }

        if (preg_match('/<meta[^>]+content=["\'][^"\']*charset=([^"\'>\s]+)/i', $content, $matches)) {
            return $matches[1];
        }

        // Try to detect encoding
        $detected = mb_detect_encoding($content, ['UTF-8', 'ISO-8859-1', 'Windows-1252', 'UTF-16'], true);

        return $detected ?: null;
    }

    /**
     * Extract relevant headers for debugging/logging
     */
    private static function getRelevantHeaders($response): array
    {
        $relevantHeaders = [
            'Content-Type',
            'Content-Length',
            'Last-Modified',
            'ETag',
            'Cache-Control',
            'Server'
        ];

        $headers = [];
        foreach ($relevantHeaders as $header) {
            if ($response?->hasHeader($header)) {
                $headers[$header] = $response->getHeaderLine($header);
            }
        }

        return $headers;
    }
}
