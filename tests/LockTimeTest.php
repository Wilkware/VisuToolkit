<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

include_once getenv('IPS_STUBS_PATH') . '/autoload.php';

/**
 * Tests the lock time of clicks without arguments (VisuTile::RunClick).
 */
class LockTimeTest extends TestCase
{
    /**
     * Loads the library into the kernel of the stubs.
     *
     * @return void
     */
    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        parent::setUp();
    }

    /**
     * A click locks only its own tile and key, also if two tiles share the target script.
     *
     * @return void
     */
    public function testSharedScript(): void
    {
        $script = IPS_CreateScript(0);
        IPS_SetScriptContent($script, '<?php');
        $first = $this->CreateTile($script);
        $second = $this->CreateTile($script);

        $this->assertFalse($this->Click($first, 'a')['skipped'], 'First click runs');
        $this->assertTrue($this->Click($first, 'a')['skipped'], 'Second click is locked');
        $this->assertFalse($this->Click($first, 'b')['skipped'], 'Other key is free');
        $this->assertFalse($this->Click($second, 'a')['skipped'], 'Other tile is free');
    }

    /**
     * New content of the tile locks as well, after an error the next click may try again.
     *
     * @return void
     */
    public function testContentAndError(): void
    {
        $script = IPS_CreateScript(0);
        IPS_SetScriptContent($script, '<?php echo "Fatal error: Uncaught Exception: Offline in x.php:1";');
        $tile = $this->CreateTile($script);
        $this->assertSame('Offline', $this->Click($tile, 'a')['message']);
        $this->assertSame('Offline', $this->Click($tile, 'a')['message'], 'Not locked after an error');

        IPS\InstanceManager::getInstanceInterface($tile)->SetContent('<b>1</b>');
        $this->assertTrue($this->Click($tile, 'a')['skipped'], 'Locked after new content');
    }

    /**
     * Creates a tile with the keys a and b.
     *
     * @param int $script Target script
     *
     * @return int Instance ID
     */
    private function CreateTile(int $script): int
    {
        $module = json_decode((string) file_get_contents(__DIR__ . '/../VisuTile/module.json'), true)['id'];
        $tile = IPS_CreateInstance($module);
        IPS_SetProperty($tile, 'TargetScript', $script);
        IPS_SetProperty($tile, 'Keys', (string) json_encode([['Key' => 'a', 'Parameter' => '', 'Values' => ''], ['Key' => 'b', 'Parameter' => '', 'Values' => '']]));
        IPS_ApplyChanges($tile);
        return $tile;
    }

    /**
     * Clicks without arguments.
     *
     * @param int    $tile Instance ID
     * @param string $key  Key
     *
     * @return array{ok:bool,skipped:bool,message:string} Answer
     */
    private function Click(int $tile, string $key): array
    {
        $interface = IPS\InstanceManager::getInstanceInterface($tile);
        return (new ReflectionMethod($interface, 'RunClick'))->invoke($interface, $key, '');
    }
}
