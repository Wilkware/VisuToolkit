<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

include_once getenv('IPS_STUBS_PATH') . '/autoload.php';

/**
 * Tests creating and replacing the tile script from a template (VisuTile::CreateScript).
 */
class ReplaceScriptTest extends TestCase
{
    /** Module ID of the tile */
    private string $module = '';

    /**
     * Loads the library into the kernel of the stubs.
     *
     * @return void
     */
    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        $this->module = json_decode((string) file_get_contents(__DIR__ . '/../VisuTile/module.json'), true)['id'];
        parent::setUp();
    }

    /**
     * Create only asks if the script exists, the confirmation overwrites only its code and needs the token of the form.
     *
     * @return void
     */
    public function testReplace(): void
    {
        $tile = IPS_CreateInstance($this->module);
        $interface = IPS\InstanceManager::getInstanceInterface($tile);
        $this->assertSame('Create', $this->GetPopup($tile, 'TemplateButton')['buttons'][0]['caption']);

        $interface->RequestAction('CreateScript', 'system');
        $script = IPS_GetObjectIDByIdent('Content', $tile);
        $this->assertIsInt($script);
        IPS_SetName($script, 'Own name');
        IPS_SetScriptContent($script, '<?php // own code');

        $this->assertSame('Replace', $this->GetPopup($tile, 'TemplateButton')['buttons'][0]['caption']);
        $interface->RequestAction('CreateScript', 'controls');
        $this->assertSame('<?php // own code', IPS_GetScriptContent($script), 'Only asks, nothing replaced yet');

        try {
            $interface->RequestAction('ReplaceScript', 'wrong');
            $this->fail('Wrong token accepted');
        } catch (Exception $e) {
            $this->assertStringContainsString('token', $e->getMessage());
        }
        $this->assertSame('<?php // own code', IPS_GetScriptContent($script), 'No overwrite without the token');

        // Button of the confirmation
        $onClick = $this->GetPopup($tile, 'ReplacePopup')['buttons'][0]['onClick'];
        $this->assertSame(1, preg_match("~'ReplaceScript', '([0-9a-f]{32})'~", $onClick, $match));
        $interface->RequestAction('ReplaceScript', $match[1]);
        $this->assertSame($script, IPS_GetObjectIDByIdent('Content', $tile), 'Same script');
        $this->assertSame('Own name', IPS_GetName($script), 'Name kept');
        $this->assertStringContainsString('template "Controls"', IPS_GetScriptContent($script));
    }

    /**
     * Returns the popup of a form element in the action area.
     *
     * @param int    $tile Instance ID of the tile
     * @param string $name Name of the element
     *
     * @return array<string,mixed> Popup
     */
    private function GetPopup(int $tile, string $name): array
    {
        $form = json_decode(IPS\InstanceManager::getInstanceInterface($tile)->GetConfigurationForm(), true);
        foreach (array_merge($form['actions'], $form['actions'][0]['items'][0]['items']) as $element) {
            if (($element['name'] ?? '') === $name) {
                return $element['popup'];
            }
        }
        $this->fail('Element ' . $name . ' is missing');
    }
}
