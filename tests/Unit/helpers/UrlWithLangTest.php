<?php

namespace Quantum\Tests\Unit\helpers;

use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Router\RouteBuilder;
use PHPUnit\Framework\TestCase;
use Quantum\Router\RouteFinder;
use Quantum\Router\RouteToken;

class UrlWithLangTest extends TestCase
{
    private const HOST = 'http://localhost';

    private $baseUrl;

    private $lang;

    public function setUp(): void
    {
        $this->baseUrl = config()->get('app.base_url');
        $this->lang = config()->get('lang');

        config()->set('app.base_url', self::HOST);
        config()->set('lang', ['supported' => ['en', 'es'], 'default' => 'file', 'default_locale' => 'en', 'file' => []]);
    }

    public function tearDown(): void
    {
        config()->set('app.base_url', $this->baseUrl);

        if ($this->lang === null) {
            config()->delete('lang');
        } else {
            config()->set('lang', $this->lang);
        }

        request()->setMatchedRoute(null);
        request()->flush();
    }

    #[DataProvider('pages')]
    public function testUrlWithLangPutsTheLanguageWhereTheRouteDeclaresIt(string $prefix, string $pattern, string $uri, string $lang, string $expected): void
    {
        $this->visit($prefix, $pattern, $uri);

        $this->assertSame(self::HOST . $expected, url_with_lang($lang));
    }

    public static function pages(): array
    {
        return [
            'language in the URL' => ['', '@lang?/posts', '/en/posts', 'es', '/es/posts'],
            'same language' => ['', '@lang?/posts', '/en/posts', 'en', '/en/posts'],
            'no language in the URL' => ['', '@lang?/posts', '/posts', 'es', '/es/posts'],
            'home page' => ['', '@lang?', '/', 'es', '/es'],
            'home page with a language' => ['', '@lang?', '/en', 'es', '/es'],
            'page that contains the language as text' => ['', '@lang?/comments', '/comments', 'es', '/es/comments'],
            'module prefix' => ['blog', '@lang?/posts', '/blog/posts', 'es', '/blog/es/posts'],
            'module prefix with a language' => ['blog', '@lang?/posts', '/blog/en/posts', 'es', '/blog/es/posts'],
            'module prefix that contains the language as text' => ['center', '@lang?/posts', '/center/en/posts', 'es', '/center/es/posts'],
            'module prefix of two segments' => ['admin/blog', '@lang?/posts', '/admin/blog/posts', 'es', '/admin/blog/es/posts'],
            'module prefix on its home page' => ['blog', '@lang?', '/blog', 'es', '/blog/es'],
            'route with a param' => ['', '@lang?/post/[uuid=:any]', '/en/post/en-1', 'es', '/es/post/en-1'],
            'required language' => ['', '@lang/posts', '/en/posts', 'es', '/es/posts'],
            'language after another segment' => ['', 'archive/@lang/posts', '/archive/en/posts', 'es', '/archive/es/posts'],
            'unsupported language' => ['', '@lang?/posts', '/es/posts', 'fr', '/en/posts'],
            'query string' => ['', '@lang?/posts', '/en/posts?page=2', 'es', '/es/posts?page=2'],
            'query string without a language' => ['', '@lang?/posts', '/posts?q=en/a', 'es', '/es/posts?q=en/a'],
            'home page with a query string' => ['', '@lang?', '/?page=2', 'es', '/es?page=2'],
            'route without a language' => ['', 'posts', '/posts', 'es', '/posts'],
        ];
    }

    public function testUrlWithLangKeepsTheUrlWhenNoRouteMatched(): void
    {
        request()->create('GET', self::HOST . '/en/missing');

        $this->assertSame(self::HOST . '/en/missing', url_with_lang('es'));
    }

    public function testUrlWithLangIsTheSameFunctionInTheTestApp(): void
    {
        $root = dirname(__DIR__, 3);

        $this->assertSame(
            $this->sourceOf($root . '/helpers/functions.php'),
            $this->sourceOf($root . '/tests/_root/helpers/functions.php')
        );
    }

    private function visit(string $prefix, string $pattern, string $uri): void
    {
        $routes = (new RouteBuilder(new RouteToken('@lang', ['en', 'es'])))->build(
            ['Web' => function ($route) use ($pattern): void {
                $route->get($pattern, 'PageController', 'page');
            }],
            ['Web' => ['prefix' => $prefix]]
        );

        request()->create('GET', self::HOST . $uri);

        $matchedRoute = (new RouteFinder($routes))->find(request());

        $this->assertNotNull($matchedRoute);

        request()->setMatchedRoute($matchedRoute);
    }

    private function sourceOf(string $file): string
    {
        $found = preg_match('/^function url_with_lang\(.*?^}/ms', str_replace("\r\n", "\n", (string) file_get_contents($file)), $source);

        $this->assertSame(1, $found, $file);

        return $source[0];
    }
}
