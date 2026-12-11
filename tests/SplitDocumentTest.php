<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

include_once getenv('IPS_STUBS_PATH') . '/autoload.php';
include_once __DIR__ . '/../VisuTile/module.php';

/**
 * Tests the splitting of the tile content into head and body (VisuTile::SplitDocument).
 */
class SplitDocumentTest extends TestCase
{
    /**
     * Checks head and body for different kinds of content.
     *
     * @param string $html Content of the source
     * @param string $head Expected head
     * @param string $body Expected body
     *
     * @return void
     */
    #[DataProvider('contentProvider')]
    public function testSplitDocument(string $html, string $head, string $body): void
    {
        $tile = (new ReflectionClass(VisuTile::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(VisuTile::class, 'SplitDocument');
        $this->assertSame([$head, $body], $method->invoke($tile, $html));
    }

    /**
     * Returns content with the expected head and body.
     *
     * @return array<string,array{0:string,1:string,2:string}> Content, head and body by name
     */
    public static function contentProvider(): array
    {
        return [
            'plain content' => [
                '<div>x</div>',
                '',
                '<div>x</div>',
            ],
            'body without head keeps styles in front of body' => [
                '<style>a{}</style><body><div>x</div></body>',
                '',
                '<style>a{}</style><div>x</div>',
            ],
            'complete document as before' => [
                '<!doctype html><html><head><title>t</title><style>a{}</style></head><body><div>x</div></body></html>',
                '<style>a{}</style>',
                '<div>x</div>',
            ],
            'own wwx.js include is removed, style stays' => [
                '<script src="./tile/wwx.js?v=1"></script><style>a{}</style><body><div>x</div></body>',
                '',
                '<style>a{}</style><div>x</div>',
            ],
        ];
    }
}
