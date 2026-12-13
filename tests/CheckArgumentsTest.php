<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

include_once getenv('IPS_STUBS_PATH') . '/autoload.php';
include_once __DIR__ . '/../VisuTile/module.php';

/**
 * Tests the check of click arguments against the key list (VisuTile::CheckArguments).
 */
class CheckArgumentsTest extends TestCase
{
    /**
     * Checks accepted and rejected arguments.
     *
     * @param string                      $query    Arguments as query string
     * @param array<string,string>|string $expected Checked arguments or reason for the rejection
     *
     * @return void
     */
    #[DataProvider('argumentsProvider')]
    public function testCheckArguments(string $query, array|string $expected): void
    {
        $parameters = [
            'filter' => ['0', '1', '2'],
            'temp'   => ['18-24'],
            'text'   => ['*'],
        ];
        $tile = (new ReflectionClass(VisuTile::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(VisuTile::class, 'CheckArguments');
        $this->assertSame($expected, $method->invoke($tile, $query, $parameters));
    }

    /**
     * Returns queries with the expected result.
     *
     * @return array<string,array{0:string,1:array<string,string>|string}> Query and result by name
     */
    public static function argumentsProvider(): array
    {
        return [
            'no arguments'                      => ['', []],
            'allowed value'                     => ['filter=1', ['filter' => '1']],
            'value in range'                    => ['temp=21', ['temp' => '21']],
            'any value'                         => ['text=Hallo%20Welt', ['text' => 'Hallo Welt']],
            'several parameters'                => ['filter=2&temp=18', ['filter' => '2', 'temp' => '18']],
            'value not allowed'                 => ['filter=3', 'Invalid value'],
            'value out of range'                => ['temp=25', 'Invalid value'],
            'typo in the parameter name'        => ['filtr=1', 'Unknown parameter'],
            'unknown parameter next to a valid' => ['filter=1&x=1', 'Unknown parameter'],
            'array value'                       => ['filter[]=1', 'Invalid value'],
        ];
    }

    /**
     * A key without parameters rejects every argument.
     *
     * @return void
     */
    public function testKeyWithoutParameters(): void
    {
        $tile = (new ReflectionClass(VisuTile::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(VisuTile::class, 'CheckArguments');
        $this->assertSame([], $method->invoke($tile, '', []));
        $this->assertSame('Unknown parameter', $method->invoke($tile, 'filter=1', []));
    }
}
