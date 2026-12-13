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
 * Tests the templates of the content script (VisuTile::TEMPLATES).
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
