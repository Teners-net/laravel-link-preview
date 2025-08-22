<?php

namespace Teners\LaravelLinkPreview\Parsers;

use Exception;
use GuzzleHttp\Client;
use Illuminate\Support\Str;
use Symfony\Component\DomCrawler\Crawler;
use Teners\LaravelLinkPreview\Contracts\ParserContract;

class TwitterParser implements ParserContract
{
    /**
     * Parse Twitter/X content with special handling for API restrictions
     */
    public static function parse($content): array
    {
        try {
            $url = is_object($content) ? $content->url : '';
            $html = is_object($content) ? $content->body : $content;

            $tweetId = self::extractTweetId($url);

            if (!$tweetId) {
                return HtmlParser::parse($content);
            }

            $tweetData = self::getTweetDataFromHtml($html) ?:
                        self::getTweetDataFromOpenGraph($html) ?:
                        self::getFallbackTweetData($url, $tweetId);

            return $tweetData ?: HtmlParser::parse($content);

        } catch (Exception $e) {
            return HtmlParser::parse($content);
        }
    }

    /**
     * Extract tweet ID from Twitter/X URL
     */
    private static function extractTweetId(string $url): ?string
    {
        $patterns = [
            '/(?:twitter\.com|x\.com)\/\w+\/status\/(\d+)/i',
            '/(?:twitter\.com|x\.com)\/\w+\/statuses\/(\d+)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * Extract tweet data from HTML content
     */
    private static function getTweetDataFromHtml(string $html): ?array
    {
        try {
            if (preg_match('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches)) {
                $jsonData = json_decode($matches[1], true);
                if ($jsonData && isset($jsonData['@type']) && $jsonData['@type'] === 'SocialMediaPosting') {
                    return self::formatTweetData($jsonData);
                }
            }

            if (preg_match('/window\.__INITIAL_STATE__\s*=\s*({.*?});/s', $html, $matches)) {
                $initialState = json_decode($matches[1], true);
                if ($initialState && isset($initialState['entities']['tweets'])) {
                    $tweets = $initialState['entities']['tweets'];
                    $tweet = reset($tweets); // Get first tweet
                    return self::formatTweetDataFromAPI($tweet);
                }
            }

            return null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Extract tweet data from Open Graph meta tags
     */
    private static function getTweetDataFromOpenGraph(string $html): ?array
    {
        try {
            $crawler = new Crawler($html);

            $data = [];

            // Extract Open Graph data
            $ogTitle = $crawler->filter('meta[property="og:title"]')->first();
            if ($ogTitle->count()) {
                $data['title'] = $ogTitle->attr('content');
            }

            $ogDescription = $crawler->filter('meta[property="og:description"]')->first();
            if ($ogDescription->count()) {
                $data['description'] = $ogDescription->attr('content');
            }

            $ogImage = $crawler->filter('meta[property="og:image"]')->first();
            if ($ogImage->count()) {
                $data['image'] = $ogImage->attr('content');
            }

            $ogUrl = $crawler->filter('meta[property="og:url"]')->first();
            if ($ogUrl->count()) {
                $data['url'] = $ogUrl->attr('content');
            }

            $twitterCard = $crawler->filter('meta[name="twitter:card"]')->first();
            if ($twitterCard->count()) {
                $data['type'] = $twitterCard->attr('content');
            }

            $twitterSite = $crawler->filter('meta[name="twitter:site"]')->first();
            if ($twitterSite->count()) {
                $data['site_name'] = $twitterSite->attr('content');
            }

            $twitterCreator = $crawler->filter('meta[name="twitter:creator"]')->first();
            if ($twitterCreator->count()) {
                $data['author'] = $twitterCreator->attr('content');
            }

            if (isset($data['title'])) {
                if (preg_match('/^(.+?) on (?:Twitter|X): "(.+)"/', $data['title'], $matches)) {
                    $data['author'] = $data['author'] ?? $matches[1];
                    $data['description'] = $matches[2];
                    $data['title'] = 'Tweet by ' . $matches[1];
                }
            }

            return !empty($data) ? $data : null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Get fallback tweet data when other methods fail
     */
    private static function getFallbackTweetData(string $url, string $tweetId): ?array
    {
        try {
            $urlParts = parse_url($url);
            $pathParts = explode('/', trim($urlParts['path'], '/'));

            $username = $pathParts[0] ?? 'Unknown';

            return [
                'title' => "Tweet by @{$username}",
                'description' => 'View this tweet on ' . ($urlParts['host'] === 'x.com' ? 'X' : 'Twitter'),
                'url' => $url,
                'type' => 'article',
                'site_name' => $urlParts['host'] === 'x.com' ? 'X (formerly Twitter)' : 'Twitter',
                'author' => "@{$username}",
                'platform' => 'twitter'
            ];
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Format tweet data from JSON-LD
     */
    private static function formatTweetData(array $jsonData): array
    {
        $data = [
            'type' => 'article',
            'platform' => 'twitter'
        ];

        if (isset($jsonData['headline'])) {
            $data['title'] = $jsonData['headline'];
        }

        if (isset($jsonData['text'])) {
            $data['description'] = $jsonData['text'];
        }

        if (isset($jsonData['author']['name'])) {
            $data['author'] = $jsonData['author']['name'];
        }

        if (isset($jsonData['url'])) {
            $data['url'] = $jsonData['url'];
        }

        if (isset($jsonData['image'])) {
            $data['image'] = is_array($jsonData['image']) ? $jsonData['image']['url'] : $jsonData['image'];
        }

        if (isset($jsonData['datePublished'])) {
            $data['published_date'] = $jsonData['datePublished'];
        }

        return $data;
    }

    /**
     * Format tweet data from API response
     */
    private static function formatTweetDataFromAPI(array $tweet): array
    {
        $data = [
            'type' => 'article',
            'platform' => 'twitter'
        ];

        if (isset($tweet['full_text'])) {
            $data['description'] = $tweet['full_text'];
            $data['title'] = 'Tweet: ' . Str::limit($tweet['full_text'], 50);
        } elseif (isset($tweet['text'])) {
            $data['description'] = $tweet['text'];
            $data['title'] = 'Tweet: ' . Str::limit($tweet['text'], 50);
        }

        if (isset($tweet['user']['name'])) {
            $data['author'] = $tweet['user']['name'];
        }

        if (isset($tweet['user']['screen_name'])) {
            $data['title'] = 'Tweet by @' . $tweet['user']['screen_name'];
        }

        if (isset($tweet['entities']['media'])) {
            foreach ($tweet['entities']['media'] as $media) {
                if ($media['type'] === 'photo' && isset($media['media_url_https'])) {
                    $data['image'] = $media['media_url_https'];
                    break;
                }
            }
        }

        if (isset($tweet['created_at'])) {
            $data['published_date'] = $tweet['created_at'];
        }

        return $data;
    }

    /**
     * Use alternative method with mobile user agent
     */
    public static function parseWithMobileAgent(string $url): ?array
    {
        try {
            $client = new Client();
            $response = $client->get($url, [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_7_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.1.2 Mobile/15E148 Safari/604.1',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.5',
                ],
                'timeout' => 10,
                'allow_redirects' => true
            ]);

            if ($response->getStatusCode() === 200) {
                $html = $response->getBody()->getContents();
                return self::getTweetDataFromHtml($html) ?:
                       self::getTweetDataFromOpenGraph($html);
            }

            return null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Parse Twitter list or profile URLs
     */
    public static function parseTwitterProfile(string $url): ?array
    {
        try {
            if (preg_match('/(?:twitter\.com|x\.com)\/(\w+)(?:\/lists\/(\w+))?/i', $url, $matches)) {
                $username = $matches[1];
                $listName = $matches[2] ?? null;

                if ($listName) {
                    return [
                        'title' => "Twitter List: {$listName} by @{$username}",
                        'description' => "View this Twitter list curated by @{$username}",
                        'url' => $url,
                        'type' => 'profile',
                        'author' => "@{$username}",
                        'site_name' => 'Twitter',
                        'platform' => 'twitter'
                    ];
                } else {
                    return [
                        'title' => "@{$username} on Twitter",
                        'description' => "View @{$username}'s profile on Twitter",
                        'url' => $url,
                        'type' => 'profile',
                        'author' => "@{$username}",
                        'site_name' => 'Twitter',
                        'platform' => 'twitter'
                    ];
                }
            }

            return null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Clean tweet text by removing Twitter-specific formatting
     */
    private static function cleanTweetText(string $text): string
    {
        // Remove pic.twitter.com links
        $text = preg_replace('/\s*https:\/\/t\.co\/\w+\s*/', ' ', $text);

        // Clean up extra whitespace
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    /**
     * Extract hashtags from tweet text
     */
    private static function extractHashtags(string $text): array
    {
        preg_match_all('/#(\w+)/', $text, $matches);
        return $matches[1] ?? [];
    }

    /**
     * Extract mentions from tweet text
     */
    private static function extractMentions(string $text): array
    {
        preg_match_all('/@(\w+)/', $text, $matches);
        return $matches[1] ?? [];
    }

    /**
     * Get tweet engagement data if available
     */
    private static function getEngagementData(array $tweet): array
    {
        $engagement = [];

        if (isset($tweet['favorite_count'])) {
            $engagement['likes'] = $tweet['favorite_count'];
        }

        if (isset($tweet['retweet_count'])) {
            $engagement['retweets'] = $tweet['retweet_count'];
        }

        if (isset($tweet['reply_count'])) {
            $engagement['replies'] = $tweet['reply_count'];
        }

        return $engagement;
    }
}