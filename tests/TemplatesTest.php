<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

include_once getenv('IPS_STUBS_PATH') . '/autoload.php';
include_once __DIR__ . '/../VisuTile/module.php';

// Module function of the tile, collects the content sent by a template
if (!function_exists('WWXVT_SetContent')) {
    function WWXVT_SetContent(int $InstanceID, string $Content): void
    {
        $GLOBALS['WwxTemplateContent'][$InstanceID] = $Content;
    }
}

/**
 * Tests the templates of the tile script (VisuTile::TEMPLATES).
 */
class TemplatesTest extends TestCase
{
    /**
     * Resets the kernel of the stubs, the run test creates objects.
     *
     * @return void
     */
    protected function setUp(): void
    {
        IPS\Kernel::reset();
        parent::setUp();
    }

    /**
     * Every template has its file, valid PHP, a German caption and the common structure.
     *
     * @param string                                                     $name     Name of the template
     * @param array{Caption:string,Keys:array<string,array<string,string>>} $template Entry of TEMPLATES
     *
     * @return void
     */
    #[DataProvider('templateProvider')]
    public function testStructure(string $name, array $template): void
    {
        $locale = json_decode((string) file_get_contents(__DIR__ . '/../VisuTile/locale.json'), true);
        $code = $this->ReadTemplate($name);
        $this->assertStringStartsWith('<?php', $code, 'Long PHP tag');
        $this->assertNotFalse(@token_get_all($code, TOKEN_PARSE), 'Valid PHP');
        $this->assertArrayHasKey($template['Caption'], $locale['translations']['de'], 'Translation of the caption');

        // Every key is used in the HTML, every parameter as data-args or data-name
        $names = [];
        foreach ($template['Keys'] as $key => $parameters) {
            $this->assertStringContainsString('data-refresh="' . $key . '"', $code, 'Key ' . $key . ' used');
            foreach (array_keys($parameters) as $parameter) {
                $this->assertMatchesRegularExpression('~data-args="' . preg_quote($parameter, '~') . '=|data-name="' . preg_quote($parameter, '~') . '"~', $code, 'Parameter ' . $parameter . ' used');
            }
            $names[] = ($parameters === []) ? $key : $key . ' (' . implode(', ', array_keys($parameters)) . ')';
        }

        // Common structure: header with the keys, numbered sections in order, links at the end
        $this->assertStringContainsString('// Visu Tile - template "', $code, 'Header');
        $keys = ($names === []) ? 'none' : implode(', ', $names);
        $this->assertMatchesRegularExpression('~^// Keys of this template: ' . preg_quote($keys, '~') . '\R~m', $code, 'Keys in the header');
        $position = 0;
        foreach (['1. Clicks', '2. Read values', '3. Build the content', '4. Send it to the tile', 'Next steps'] as $section) {
            $found = strpos($code, '// ---------- ' . $section . ' ----------', $position);
            $this->assertNotFalse($found, 'Section "' . $section . '" in order');
            $position = (int) $found;
        }
        $this->assertStringContainsString('WWXVT_SetContent($tile, $html);', $code, 'SetContent');
    }

    /**
     * Every template runs without errors, without and with a click of each of its parameters, and sends content.
     *
     * @param string                                                     $name     Name of the template
     * @param array{Caption:string,Keys:array<string,array<string,string>>} $template Entry of TEMPLATES
     *
     * @return void
     */
    #[DataProvider('templateProvider')]
    public function testRun(string $name, array $template): void
    {
        $tile = IPS_CreateCategory();
        $script = IPS_CreateScript(0);
        IPS_SetParent($script, $tile);
        $file = __DIR__ . '/../VisuTile/templates/' . $name . '.tpl';

        $runs = [[]];
        foreach ($template['Keys'] as $key => $parameters) {
            $runs[] = ['KEY' => $key, 'ARGS' => '[]'];
            foreach ($parameters as $parameter => $values) {
                $value = trim(explode(',', explode('-', ltrim($values, '-'))[0])[0]);
                $runs[] = ['KEY' => $key, 'ARGS' => (string) json_encode([$parameter => $value])];
            }
        }
        foreach ($runs as $click) {
            unset($GLOBALS['WwxTemplateContent'][$tile]);
            (static function (string $file, array $_IPS): void
            {
                include $file;
            })($file, ['SELF' => $script] + $click);
            $content = $GLOBALS['WwxTemplateContent'][$tile] ?? '';
            $this->assertNotSame('', $content, 'Content sent for ' . json_encode($click));
            $this->assertStringNotContainsString('<script', $content, 'No script in the content');
        }
    }

    /**
     * After a click the clicked value counts even if the variable still has the old one, but not if switching failed.
     *
     * @param string $name     Name of the template
     * @param string $variable Entry of $variables in the template
     * @param string $key      Key of the click
     * @param string $value    Clicked value
     * @param string $expected Part of the content that shows the clicked value
     *
     * @return void
     */
    #[DataProvider('clickProvider')]
    public function testClickedValue(string $name, string $variable, string $key, string $value, string $expected): void
    {
        $tile = IPS_CreateCategory();
        $script = IPS_CreateScript(0);
        IPS_SetParent($script, $tile);
        // The action does not write the variable, like a device that reports its value later
        $action = IPS_CreateScript(0);
        IPS_SetScriptContent($action, '<?php');
        $id = IPS_CreateVariable(1);
        $code = preg_replace("~('" . $variable . "'\\s*=> \\['id' => )0~", '${1}' . $id, $this->ReadTemplate($name), 1, $count);
        $this->assertSame(1, $count, 'ID of the variable entered');
        $click = ['SELF' => $script, 'KEY' => $key, 'ARGS' => (string) json_encode([$variable => $value])];

        IPS_SetVariableCustomAction($id, $action);
        $this->RunCode((string) $code, $click);
        $this->assertStringContainsString($expected, $GLOBALS['WwxTemplateContent'][$tile], 'Clicked value');

        // Symcon returns false if switching failed, the stubs throw instead
        $this->RunCode(str_replace('!RequestAction(', '!(fn (int $id, mixed $value): bool => false)(', (string) $code), $click);
        $this->assertStringNotContainsString($expected, $GLOBALS['WwxTemplateContent'][$tile], 'Not switched');
    }

    /**
     * Returns a click per template with controls.
     *
     * @return array<string,array{0:string,1:string,2:string,3:string,4:string}> Template, variable, key, value and expected content
     */
    public static function clickProvider(): array
    {
        return [
            'controls' => ['controls', 'level', 'control', '70', '<b>70 %</b>'],
            'device'   => ['device', 'cmd', 'device', '2', 'Pausiert'],
        ];
    }

    /**
     * Returns all templates.
     *
     * @return array<string,array{0:string,1:array{Caption:string,Keys:array<string,array<string,string>>}}> Name and entry by name
     */
    public static function templateProvider(): array
    {
        $templates = (new ReflectionClass(VisuTile::class))->getConstant('TEMPLATES');
        $data = [];
        foreach ($templates as $name => $template) {
            $data[$name] = [$name, $template];
        }
        return $data;
    }

    /**
     * Runs the code of a template.
     *
     * @param string              $code PHP code
     * @param array<string,mixed> $ips  Content of $_IPS
     *
     * @return void
     */
    private function RunCode(string $code, array $ips): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'tpl');
        file_put_contents($file, $code);
        try {
            (static function (string $file, array $_IPS): void
            {
                include $file;
            })($file, $ips);
        } finally {
            unlink($file);
        }
    }

    /**
     * Reads the file of a template.
     *
     * @param string $name Name of the template
     *
     * @return string Content of the file
     */
    private function ReadTemplate(string $name): string
    {
        $file = __DIR__ . '/../VisuTile/templates/' . $name . '.tpl';
        $this->assertFileExists($file, 'Template file');
        return (string) file_get_contents($file);
    }
}
