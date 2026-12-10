<?php

declare(strict_types=1);

/** General functions */
require_once __DIR__ . '/../libs/_traits.php';

/** Namespaced traits */
use Wilkware\VisuToolkit\DebugHelper;
use Wilkware\VisuToolkit\FormatHelper;
use Wilkware\VisuToolkit\FormHelper;

/**
 * Class VisuTile
 *
 * Shows an HTML variable as a flicker-free tile in the tile visualization and passes clicks on to its script.
 */
class VisuTile extends IPSModuleStrict
{
    // -------------------------------------------------------------------------
    // Traits
    // -------------------------------------------------------------------------

    use DebugHelper;
    use FormatHelper;
    use FormHelper;

    // -------------------------------------------------------------------------
    // Constants
    // -------------------------------------------------------------------------

    /** Data flow GUID for data sent to the parent */
    private const DATAFLOW_PARENT = '{EDF8738B-3B4D-FB43-5E14-9F6A69E0D789}';

    /** Module ID of the central instance (Visu Core) */
    private const CORE_MODULE_ID = '{C0B877FD-7401-CC8A-068A-14DD88B619F5}';

    /** Content source: a script sends the content via IPS_RequestAction($tile, 'Content', $html) */
    private const SOURCE_SCRIPT = 0;

    /** Content source: an existing HTML variable */
    private const SOURCE_VARIABLE = 1;

    /** Ident of the action for the content (source script) */
    private const CONTENT_IDENT = 'Content';

    /** Ident of the action for clicks from the tile (wwx.send) */
    private const CLICK_IDENT = 'Click';

    /** Ident of the content script created from the template below the instance */
    private const SCRIPT_IDENT = 'Content';

    /** Instance status: no existing variable selected */
    private const STATUS_NO_VARIABLE = 104;

    /** Instance status: the selected variable does not exist or is not a string */
    private const STATUS_INVALID_VARIABLE = 201;

    /** Instance status: no active central instance */
    private const STATUS_NO_CORE = 202;

    // -------------------------------------------------------------------------
    // Methods
    // -------------------------------------------------------------------------

    /**
     * In contrast to Construct, this function is called only once when creating the instance and starting Symcon.
     * Therefore, status variables and module properties which the module requires permanently should be created here.
     *
     * @return void
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        // Content
        $this->RegisterPropertyInteger('Source', self::SOURCE_SCRIPT);
        $this->RegisterPropertyInteger('SourceVariable', 1);

        // Clicks
        $this->RegisterPropertyInteger('TargetScript', 1);
        $this->RegisterPropertyString('Keys', '[]');
        $this->RegisterPropertyInteger('LockTime', 30);

        // Last content sent by the script (source script), kept across restarts
        $this->RegisterAttributeString('Content', '');

        // HTML in the tile, also in full screen (2 = since Symcon 9.1; with 1 the maximized tile stays empty)
        $this->SetVisualizationType(2);
    }

    /**
     * This function is called when deleting the instance during operation and when updating via "Module Control".
     * The function is not called when exiting Symcon.
     *
     * @return void
     */
    public function Destroy(): void
    {
        //Never delete this line!
        parent::Destroy();
    }

    /**
     * The function returns a JSON-encoded object that describes compatible parent instances.
     * The management console uses this information to suggest suitable parent instances
     * when creating or customising the instance.
     *
     * @return string JSON-encoded object
     */
    public function GetCompatibleParents(): string
    {
        return (string) json_encode(['type' => 'connect', 'moduleIDs' => [self::CORE_MODULE_ID]]);
    }

    /**
     * The content can be overwritten in order to transfer a self-created configuration page.
     * This way, content can be generated dynamically.
     * In this case, the "form.json" on the file system is completely ignored.
     *
     * @return string Content of the configuration page.
     */
    public function GetConfigurationForm(): string
    {
        // Get Form
        $form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);

        // Content
        $source = $this->ReadPropertyInteger('Source');
        $this->ModifyFormElement($form['elements'], 'SourceVariable', function (array &$element) use ($source): void
        {
            $element['visible'] = ($source === self::SOURCE_VARIABLE);
        });
        $this->ModifyFormElement($form['actions'], 'TemplateButton', function (array &$element) use ($source): void
        {
            $element['enabled'] = ($source === self::SOURCE_SCRIPT);
        });

        // Clicks: the console translates captions only, so translate the suffix here
        $suffix = $this->Translate('seconds');
        $this->ModifyFormElement($form['elements'], 'LockTime', function (array &$element) use ($suffix): void
        {
            $element['suffix'] = $suffix;
        });

        // Extract Version
        $instance = IPS_GetInstance($this->InstanceID);
        $module = IPS_GetModule($instance['ModuleInfo']['ModuleID']);
        $library = IPS_GetLibrary($module['LibraryID']);
        $version = sprintf('v%s.%d', $library['Version'], $library['Build']);
        $this->ModifyFormElement($form['actions'], 'Version', function (array &$element) use ($version): void
        {
            $element['caption'] = $version;
        });

        return (string) json_encode($form);
    }

    /**
     * Is executed when "Apply" is pressed on the configuration page and immediately after the instance has been created.
     *
     * @return void
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        // Delete all registrations in order to readd them
        foreach ($this->GetMessageList() as $senderID => $messages) {
            foreach ($messages as $message) {
                $this->UnregisterMessage($senderID, $message);
            }
        }
        foreach ($this->GetReferenceList() as $reference) {
            $this->UnregisterReference($reference);
        }

        // Other instances are not accessible before the kernel has started -> wait for it
        if (IPS_GetKernelRunlevel() !== KR_READY) {
            $this->RegisterMessage(0, IPS_KERNELSTARTED);
            return;
        }

        // Only accept messages of the central instance
        $this->SetReceiveDataFilter('.*"Event":"AssetsChanged".*');

        // Follow the connection to the central instance and its status
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        $parent = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        if ($parent > 0) {
            $this->RegisterMessage($parent, IM_CHANGESTATUS);
        }

        // Content source: an existing variable is watched for changes
        if ($this->ReadPropertyInteger('Source') === self::SOURCE_VARIABLE) {
            $variable = $this->GetSourceVariable();
            if ($variable === 0) {
                $this->SetStatus(($this->ReadPropertyInteger('SourceVariable') > 1) ? self::STATUS_INVALID_VARIABLE : self::STATUS_NO_VARIABLE);
                $this->ReloadTiles();
                return;
            }
            $this->RegisterMessage($variable, VM_UPDATE);
            $this->RegisterReference($variable);
        }

        // Target script for clicks
        $script = $this->ReadPropertyInteger('TargetScript');
        if (($script > 1) && IPS_ScriptExists($script)) {
            $this->RegisterReference($script);
        }

        // Set status
        $this->SetStatus($this->HasActiveParent() ? 102 : self::STATUS_NO_CORE);

        // Open tiles load the new configuration
        $this->ReloadTiles();
    }

    /**
     * The content of the function can be overwritten in order to carry out own reactions to certain messages.
     * The function is only called for registered MessageIDs/SenderIDs combinations.
     *
     * data[0] = new value
     * data[1] = value changed?
     * data[2] = old value
     * data[3] = timestamp.
     *
     * @param int                                $timestamp Continuous counter timestamp
     * @param int                                $sender    Sender ID
     * @param int                                $message   ID of the message
     * @param array{0:mixed,1:bool,2:mixed,3:int} $data      Data of the message
     *
     * @return void
     */
    public function MessageSink(int $timestamp, int $sender, int $message, array $data): void
    {
        switch ($message) {
            case IPS_KERNELSTARTED:
                $this->LogDebug(__FUNCTION__, 'Kernel started -> apply changes!');
                $this->ApplyChanges();
                break;
            case FM_CONNECT:
            case FM_DISCONNECT:
            case IM_CHANGESTATUS:
                $this->LogDebug(__FUNCTION__, 'Central instance changed -> apply changes!');
                $this->ApplyChanges();
                break;
            case VM_UPDATE:
                if ($data[1] && ($sender === $this->GetSourceVariable())) {
                    $this->SendContent((string) $data[0]);
                }
                break;
        }
    }

    /**
     * Is called when, for example, a button is clicked in the visualization.
     *
     * @param string $ident Ident of the variable
     * @param mixed  $value The value to be set
     *
     * @return void
     */
    public function RequestAction(string $ident, mixed $value): void
    {
        $this->LogDebug(__FUNCTION__, $ident . ' => ' . (($ident === self::CONTENT_IDENT) ? strlen((string) $value) . ' bytes' : $this->Stringify($value)));
        switch ($ident) {
            case self::CONTENT_IDENT:
                $this->SetContent((string) $value);
                return;
            case self::CLICK_IDENT:
                $this->ProcessClick((string) $value);
                return;
            case 'Source':
                $this->UpdateFormField('SourceVariable', 'visible', (int) $value === self::SOURCE_VARIABLE);
                $this->UpdateFormField('TemplateButton', 'enabled', (int) $value === self::SOURCE_SCRIPT);
                return;
            case 'CreateScript':
                $this->EchoMessage($this->CreateScript());
                return;
            case 'QueryCore':
                $assets = $this->RequestAssets();
                $this->EchoMessage(($assets === null)
                    ? $this->Translate('No active central instance (Visu Core) connected.')
                    : sprintf($this->Translate('Central instance #%d delivers wwx.js version %s: %s'), IPS_GetInstance($this->InstanceID)['ConnectionID'], $assets['Version'], $assets['Url']));
                return;
            default:
                $this->LogDebug(__FUNCTION__, 'Invalid ident: ' . $ident);
                return;
        }
    }

    /**
     * This function is called by Symcon and processes data sent by the central instance (parent).
     *
     * @param string $json Data package in JSON format
     *
     * @return string Optional response to the parent instance
     */
    public function ReceiveData(string $json): string
    {
        $data = json_decode($json, true);
        $this->LogDebug(__FUNCTION__, is_array($data) ? $data : $json);
        if (is_array($data) && (($data['Event'] ?? '') === 'AssetsChanged')) {
            // New wwx.js/wwx.css or colors: open tiles load them again (with the new ?v=<hash>)
            $this->ReloadTiles();
        }
        return '';
    }

    /**
     * If the HTML-SDK is to be used, this function must be overwritten in order to return the HTML content.
     *
     * The tile gets the head once (base, margins, wwx.js of the central instance, tile.js, head of the document)
     * and afterwards only the new body via UpdateVisualizationValue, so it does not reload (no flicker).
     *
     * @return string Initial display of a representation via HTML SDK
     */
    public function GetVisualizationTile(): string
    {
        [$head, $body] = $this->SplitDocument($this->GetSourceContent());

        $assets = $this->RequestAssets();
        if ($assets === null) {
            $wwx = '';
            $body = '<p style="padding:1em;text-align:center;opacity:.7">' . htmlspecialchars($this->Translate('No active central instance (Visu Core).')) . '</p>';
        } else {
            // Color settings of the central instance before wwx.js (html:root wins over :root of wwx.css)
            $wwx = (($assets['Style'] !== '') ? '<style>' . str_replace('<', '', $assets['Style']) . '</style>' : '')
                . '<script src="' . htmlspecialchars($assets['Url']) . '"></script>';
        }

        $config = (string) json_encode(['head' => md5($head)]);
        return '<!doctype html><html><head><meta charset="utf-8">'
            // The module tile lives below /visu/<ID>: relative paths like ./user/x.png work as in the HTML box
            . '<base href="/">'
            // Margins of the tile: Symcon 9.1 passes them as URL parameters only, newer versions as variables
            . '<script>(function(){var p=new URLSearchParams(location.search),m={margintop:"--margin-top",marginside:"--margin-side",marginbottom:"--margin-bottom"};'
            . 'for(var k in m){var v=p.get(k);if(v){document.documentElement.style.setProperty(m[k],/^\d+(\.\d+)?$/.test(v)?v+"px":v);}}})();</script>'
            . '<style>:root{--wwx-body-margin:var(--margin-top,0) var(--margin-side,0) var(--margin-bottom,0);}</style>'
            . $wwx
            . '<script>window.wwxTile=' . $config . ';' . file_get_contents(__DIR__ . '/tile.js') . '</script>'
            . $head
            . '</head><body>' . $body . '</body></html>';
    }

    /**
     * Show message via popup.
     *
     * @param string $caption Echo message (already translated)
     *
     * @return void
     */
    protected function EchoMessage(string $caption): void
    {
        $this->UpdateFormField('EchoMessage', 'caption', $caption);
        $this->UpdateFormField('EchoPopup', 'visible', true);
    }

    /**
     * Asks the central instance for version, hash and URL of wwx.js.
     *
     * @return array{Version:string,Hash:string,Url:string,Style:string}|null Asset information, or null if there is no active central instance
     */
    private function RequestAssets(): ?array
    {
        if (!$this->HasActiveParent()) {
            $this->LogDebug(__FUNCTION__, 'No active central instance');
            return null;
        }
        $response = $this->SendDataToParent((string) json_encode(['DataID' => self::DATAFLOW_PARENT, 'Request' => 'GetAssets']));
        $assets = json_decode($response, true);
        if (!is_array($assets) || !is_string($assets['Version'] ?? null) || !is_string($assets['Hash'] ?? null) || !is_string($assets['Url'] ?? null)) {
            $this->LogDebug(__FUNCTION__, 'Invalid answer: ' . $response);
            return null;
        }
        $this->LogDebug(__FUNCTION__, $assets);
        $style = is_string($assets['Style'] ?? null) ? $assets['Style'] : '';
        return ['Version' => $assets['Version'], 'Hash' => $assets['Hash'], 'Url' => $assets['Url'], 'Style' => $style];
    }

    /**
     * Processes a click from the tile (wwx.send) and answers it like the web hook of WwxTileVisu.
     *
     * @param string $json Request of the tile: {id, key, args} with args as query string (e.g. "filter=1")
     *
     * @return void
     */
    private function ProcessClick(string $json): void
    {
        $request = json_decode($json, true);
        $id = is_array($request) && is_string($request['id'] ?? null) ? $request['id'] : '';
        $key = is_array($request) && is_string($request['key'] ?? null) ? $request['key'] : '';
        $query = is_array($request) && is_string($request['args'] ?? null) ? $request['args'] : '';
        $answer = $this->RunClick($key, $query);
        $this->LogDebug(__FUNCTION__, $key . ' ' . $query . ' => ' . $this->Stringify($answer));
        if ($id !== '') {
            $this->UpdateVisualizationValue((string) json_encode(['ack' => $id] + $answer));
        }
    }

    /**
     * Checks key and values of a click against the key list, respects the lock time and starts the target script.
     *
     * The target script gets $_IPS['KEY'] and $_IPS['ARGS'] (JSON of the checked arguments), as with the web hook.
     * Parameters that are not in the list are ignored, a value that is not allowed is rejected.
     *
     * @param string $key   Key (data-refresh)
     * @param string $query Arguments as query string
     *
     * @return array{ok:bool,skipped:bool,message:string} Answer for wwx.js
     */
    private function RunClick(string $key, string $query): array
    {
        $script = $this->GetTargetScript();
        if ($script === 0) {
            return ['ok' => false, 'skipped' => false, 'message' => $this->Translate('No target script')];
        }
        $keys = $this->GetKeys();
        if (!isset($keys[$key])) {
            return ['ok' => false, 'skipped' => false, 'message' => $this->Translate('Unknown key')];
        }
        parse_str($query, $values);
        $args = [];
        foreach ($keys[$key] as $name => $allowed) {
            if (!isset($values[$name])) {
                continue;
            }
            if (!is_string($values[$name]) || !in_array($values[$name], $allowed, true)) {
                return ['ok' => false, 'skipped' => false, 'message' => $this->Translate('Invalid value')];
            }
            $args[$name] = $values[$name];
        }
        $lock = $this->ReadPropertyInteger('LockTime');
        if (($args === []) && ($lock > 0) && ((time() - IPS_GetScript($script)['ScriptExecuted']) < $lock)) {
            return ['ok' => true, 'skipped' => true, 'message' => $this->Translate('Just updated')];
        }
        IPS_RunScriptWaitEx($script, ['KEY' => $key, 'ARGS' => (string) json_encode($args)]);
        return ['ok' => true, 'skipped' => false, 'message' => $this->Translate('Updated')];
    }

    /**
     * Returns the script started by clicks: the selected target script, otherwise the content script below the instance.
     *
     * @return int Script ID, or 0 if there is none
     */
    private function GetTargetScript(): int
    {
        $script = $this->ReadPropertyInteger('TargetScript');
        if (($script > 1) && IPS_ScriptExists($script)) {
            return $script;
        }
        $script = @IPS_GetObjectIDByIdent(self::SCRIPT_IDENT, $this->InstanceID);
        return (is_int($script) && IPS_ScriptExists($script)) ? $script : 0;
    }

    /**
     * Creates the content script from the template below the instance (on request of the user) and runs it once.
     *
     * @return string Translated result for the user
     */
    private function CreateScript(): string
    {
        if ($this->ReadPropertyInteger('Source') !== self::SOURCE_SCRIPT) {
            return $this->Translate('The template is only for the source script.');
        }
        $existing = @IPS_GetObjectIDByIdent(self::SCRIPT_IDENT, $this->InstanceID);
        if (is_int($existing)) {
            return $this->Translate('The content script already exists.');
        }
        $template = @file_get_contents(__DIR__ . '/templates/content.tpl');
        if ($template === false) {
            $this->LogMessage('Template of the content script is missing.', KL_ERROR);
            return $this->Translate('The template could not be read.');
        }
        $script = IPS_CreateScript(0);
        IPS_SetParent($script, $this->InstanceID);
        IPS_SetIdent($script, self::SCRIPT_IDENT);
        IPS_SetName($script, $this->Translate('Content'));
        // Visible children would appear as an additional table in the full screen tile
        IPS_SetHidden($script, true);
        IPS_SetScriptContent($script, $template);
        IPS_RunScript($script);

        // Add the key of the refresh button to the list in the form only; the user applies it (no IPS_SetProperty)
        $rows = json_decode($this->ReadPropertyString('Keys'), true);
        $rows = is_array($rows) ? $rows : [];
        if (!in_array('refresh', array_map(fn ($row): string => trim((string) ($row['Key'] ?? '')), $rows), true)) {
            $rows[] = ['Key' => 'refresh', 'Parameter' => '', 'Values' => ''];
            $this->UpdateFormField('Keys', 'values', (string) json_encode($rows));
        }
        return $this->Translate('The content script has been created below the instance. The key "refresh" of the refresh button has been added to the list of keys, please apply the changes.');
    }

    /**
     * Returns the key list of the form as key => [parameter => allowed values].
     *
     * One row per key and parameter; a row without parameter only allows the key.
     *
     * @return array<string,array<string,list<string>>> Allowed keys and arguments
     */
    private function GetKeys(): array
    {
        $rows = json_decode($this->ReadPropertyString('Keys'), true);
        $keys = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $key = trim((string) ($row['Key'] ?? ''));
            if ($key === '') {
                continue;
            }
            $keys[$key] ??= [];
            $parameter = trim((string) ($row['Parameter'] ?? ''));
            if ($parameter !== '') {
                $values = array_map('trim', explode(',', (string) ($row['Values'] ?? '')));
                $keys[$key][$parameter] = array_values(array_filter($values, fn (string $value): bool => $value !== ''));
            }
        }
        return $keys;
    }

    /**
     * Stores the content sent by the script and passes it on to the open tiles.
     *
     * @param string $html Content (plain body content or a complete document)
     *
     * @return void
     */
    private function SetContent(string $html): void
    {
        if ($this->ReadPropertyInteger('Source') !== self::SOURCE_SCRIPT) {
            $this->LogMessage('Content ignored, the tile shows an existing variable.', KL_WARNING);
            return;
        }
        if ($html === $this->ReadAttributeString('Content')) {
            return;
        }
        $this->WriteAttributeString('Content', $html);
        $this->SendContent($html);
    }

    /**
     * Returns the current content of the tile.
     *
     * @return string Content of the source (attribute or variable), '' if there is none
     */
    private function GetSourceContent(): string
    {
        if ($this->ReadPropertyInteger('Source') === self::SOURCE_SCRIPT) {
            return $this->ReadAttributeString('Content');
        }
        $variable = $this->GetSourceVariable();
        return ($variable > 0) ? GetValueString($variable) : '';
    }

    /**
     * Returns the selected existing variable.
     *
     * @return int Variable ID, or 0 if none is selected or it is not a string variable
     */
    private function GetSourceVariable(): int
    {
        $variable = $this->ReadPropertyInteger('SourceVariable');
        if (($variable > 1) && IPS_VariableExists($variable) && (IPS_GetVariable($variable)['VariableType'] === VARIABLETYPE_STRING)) {
            return $variable;
        }
        return 0;
    }

    /**
     * Sends the new body to all open tiles, with the checksum of the head (the tile reloads if the head changed).
     *
     * @param string $html Content of the variable
     *
     * @return void
     */
    private function SendContent(string $html): void
    {
        [$head, $body] = $this->SplitDocument($html);
        $message = (string) json_encode(['body' => $body, 'head' => md5($head)], JSON_INVALID_UTF8_SUBSTITUTE);
        $start = microtime(true);
        $sent = $this->UpdateVisualizationValue($message);
        $this->LogDebug(__FUNCTION__, sprintf('%d bytes (message %d bytes), %s in %.1f ms', strlen($body), strlen($message), $sent ? 'sent' : 'NOT sent', (microtime(true) - $start) * 1000));
        if (!$sent) {
            $this->LogMessage(sprintf('Content (%d bytes) could not be sent to the tile.', strlen($message)), KL_WARNING);
        }
    }

    /**
     * Tells all open tiles to reload completely (new configuration, central instance or wwx.js version).
     *
     * @return void
     */
    private function ReloadTiles(): void
    {
        $this->UpdateVisualizationValue((string) json_encode(['reload' => true]));
    }

    /**
     * Splits the content into head and body.
     *
     * A complete document (as for the HTML box) keeps only scripts, stylesheets and styles of its head. Plain content
     * is the body. Own includes of wwx.js and wwx.css are removed everywhere (often they are part of the content):
     * the tile always uses the version of the central instance, a second wwx.js would also reset wwx.send.
     *
     * @param string $html Content of the source
     *
     * @return array{0:string,1:string} Head and body
     */
    private function SplitDocument(string $html): array
    {
        $head = '';
        if (preg_match('~<head\b[^>]*>(.*?)</head>~is', $html, $match)) {
            preg_match_all('~<script\b.*?</script>|<link\b[^>]*\bstylesheet\b[^>]*>|<style\b.*?</style>~is', $match[1], $tags);
            $head = implode('', $tags[0]);
        }
        $body = preg_match('~<body\b[^>]*>(.*)</body>~is', $html, $match) ? $match[1] : $html;
        return [$this->RemoveWwxIncludes($head), $this->RemoveWwxIncludes($body)];
    }

    /**
     * Removes script tags loading wwx.js and link tags loading wwx.css (any path, with or without ?v=).
     *
     * @param string $html HTML
     *
     * @return string HTML without own includes of wwx.js and wwx.css
     */
    private function RemoveWwxIncludes(string $html): string
    {
        return (string) preg_replace([
            '~<script\b[^>]*\bsrc\s*=\s*["\']?[^"\'\s>]*\bwwx\.js\b[^>]*>\s*</script>~i',
            '~<link\b[^>]*\bhref\s*=\s*["\']?[^"\'\s>]*\bwwx\.css\b[^>]*>~i',
        ], '', $html);
    }
}
