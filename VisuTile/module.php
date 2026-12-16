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

    /** Content source: a script sends the content via WWXVT_SetContent($tile, $html) */
    private const SOURCE_SCRIPT = 0;

    /** Content source: an existing HTML variable */
    private const SOURCE_VARIABLE = 1;

    /** Ident of the action for clicks from the tile (wwx.send) */
    private const CLICK_IDENT = 'Click';

    /** Ident of the tile script created from the template below the instance */
    private const SCRIPT_IDENT = 'Content';

    /**
     * Templates for the tile script: file templates/<name>.tpl, caption in the form (translated) and the keys
     * the template uses as key => [parameter => allowed values], which are added to the key list (a key without
     * parameters gets one row with the key only). A new template only needs its file and an entry here.
     * All templates share one structure (checked by tests/TemplatesTest.php): header 'Visu Tile - template "…"'
     * with the line 'Keys of this template: …', the sections 1. Clicks, 2. Read values, 3. Build the content,
     * 4. Send it to the tile and Next steps with the links.
     */
    private const TEMPLATES = [
        'system'   => ['Caption' => 'System info (with refresh button)', 'Keys' => ['refresh' => []]],
        'list'     => ['Caption' => 'List (filter, search, counter, footer)', 'Keys' => ['refresh' => []]],
        'controls' => ['Caption' => 'Controls (buttons, switch, stepper, slider)', 'Keys' => ['control' => ['mode' => '0, 1, 2', 'power' => '0, 1', 'pre' => '-1, 0, 5, 10, 15, 30', 'level' => '0-100']]],
        'figures'  => ['Caption' => 'Key figures (values, target ranges, curve)', 'Keys' => ['refresh' => []]],
        'device'   => ['Caption' => 'Device (picture, state, control, progress)', 'Keys' => ['device' => ['cmd' => '0, 1, 2, 3', 'pv' => '0, 1']]],
        'empty'    => ['Caption' => 'Empty (structure only)', 'Keys' => []],
    ];

    /** Buffer: run the tile script once after the next apply (created from a template that needs new keys) */
    private const BUFFER_RUN_AFTER_APPLY = 'RunAfterApply';

    /** Buffer: token of the form button that replaces the tile script, so the visualization cannot trigger it */
    private const BUFFER_REPLACE_TOKEN = 'ReplaceToken';

    /** Buffer: time of the last accepted click without arguments per key (JSON), for the lock time */
    private const BUFFER_LAST_CLICKS = 'LastClicks';

    /** Buffer: template chosen for replacing the tile script, waits for the confirmation in the form */
    private const BUFFER_REPLACE_TEMPLATE = 'ReplaceTemplate';

    /** Full screen shows the HTML content */
    private const FULLSCREEN_HTML = 0;

    /** Full screen shows the list of the visible child objects (as for an instance without HTML-SDK) */
    private const FULLSCREEN_LIST = 1;

    /** Instance status: no existing variable selected */
    private const STATUS_NO_VARIABLE = 104;

    /** Instance status: the selected variable does not exist or is not a string */
    private const STATUS_INVALID_VARIABLE = 201;

    /** Instance status: no active central instance */
    private const STATUS_NO_CORE = 202;

    /** Instance status: the selected target script does not exist */
    private const STATUS_NO_SCRIPT = 203;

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

        // Open objects: key (data-open) => object ID, passed to the tile as wwx.objects
        $this->RegisterPropertyString('Objects', '[]');

        // Full screen: HTML content or list of the child objects
        $this->RegisterPropertyInteger('Fullscreen', self::FULLSCREEN_HTML);

        // Last content sent by the script (source script), kept across restarts
        $this->RegisterAttributeString('Content', '');
        // Time of the last call of SetContent, shown in the form
        $this->RegisterAttributeInteger('LastCall', 0);

        // HTML in the tile, also in full screen (2 = since Symcon 9.1)
        $this->SetVisualizationType(INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN);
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
        foreach (['SourceVariable' => self::SOURCE_VARIABLE, 'HintVariable' => self::SOURCE_VARIABLE, 'HintScript' => self::SOURCE_SCRIPT, 'LastCall' => self::SOURCE_SCRIPT] as $name => $visible) {
            $this->ModifyFormElement($form['elements'], $name, function (array &$element) use ($source, $visible): void
            {
                $element['visible'] = ($source === $visible);
            });
        }
        $lastCall = $this->ReadAttributeInteger('LastCall');
        $caption = sprintf($this->Translate('Last call: %s'), ($lastCall > 0) ? date('d.m.Y H:i:s', $lastCall) : $this->Translate('none yet'));
        $this->ModifyFormElement($form['elements'], 'LastCall', function (array &$element) use ($caption): void
        {
            $element['caption'] = $caption;
        });

        // Templates of the tile script; warning if a script already fills the tile (both would overwrite each other)
        $options = [];
        foreach (self::TEMPLATES as $name => $template) {
            $options[] = ['caption' => $this->Translate($template['Caption']), 'value' => $name];
        }
        $existing = ($this->GetTileScript() !== 0);
        $warning = !$existing && (($lastCall > 0) || ($this->ReadAttributeString('Content') !== ''))
            ? sprintf($this->Translate('This tile is already filled by a script (last call: %s). Both scripts would overwrite each other – create anyway?'), ($lastCall > 0) ? date('d.m.Y H:i:s', $lastCall) : $this->Translate('unknown'))
            : '';
        $this->ModifyFormElement($form['actions'], 'TemplateButton', function (array &$element) use ($source, $options, $warning, $existing): void
        {
            $element['visible'] = ($source === self::SOURCE_SCRIPT);
            // An existing tile script is replaced instead, after a confirmation (see AskReplace)
            if ($existing) {
                $element['popup']['buttons'][0]['caption'] = 'Replace';
            }
            $this->ModifyFormElement($element['popup']['items'], 'Template', function (array &$select) use ($options): void
            {
                $select['options'] = $options;
            });
            $this->ModifyFormElement($element['popup']['items'], 'TemplateWarning', function (array &$label) use ($warning): void
            {
                $label['caption'] = $warning;
                $label['visible'] = ($warning !== '');
            });
        });

        // Confirmation before replacing: only its button knows the token
        $token = $this->GetReplaceToken();
        $this->ModifyFormElement($form['actions'], 'ReplacePopup', function (array &$element) use ($token): void
        {
            $element['popup']['buttons'][0]['onClick'] = "IPS_RequestAction(\$id, 'ReplaceScript', '" . $token . "');";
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

        // Full screen: HTML (type 2) or the list of the visible child objects (type 1, HTML only in the tile)
        $this->SetVisualizationType(($this->ReadPropertyInteger('Fullscreen') === self::FULLSCREEN_LIST) ? INSTANCE_VISUALIZATION_TYPE_HTML : INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN);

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
            $this->RegisterMessage($variable, OM_UNREGISTER);
            $this->RegisterReference($variable);
        }

        // Target script for clicks
        $script = $this->ReadPropertyInteger('TargetScript');
        if (($script > 1) && IPS_ScriptExists($script)) {
            $this->RegisterMessage($script, OM_UNREGISTER);
            $this->RegisterReference($script);
        }
        $this->CheckKeys();

        // Objects opened from the tile
        foreach ($this->GetObjects() as $object) {
            $this->RegisterReference($object);
        }

        // Set status
        if (!$this->HasActiveParent()) {
            $this->SetStatus(self::STATUS_NO_CORE);
        } elseif (($script > 1) && !IPS_ScriptExists($script)) {
            $this->LogMessage(sprintf('Target script #%d does not exist.', $script), KL_WARNING);
            $this->SetStatus(self::STATUS_NO_SCRIPT);
        } else {
            $this->SetStatus(102);
        }

        // Open tiles load the new configuration
        $this->ReloadTiles();

        // Tile script from the template: build the content once the keys are applied (flag set by CreateScript),
        // otherwise only if the tile has no content yet
        $force = ($this->GetBuffer(self::BUFFER_RUN_AFTER_APPLY) === '1');
        $this->SetBuffer(self::BUFFER_RUN_AFTER_APPLY, '');
        $this->RunContentScript(!$force);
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
            case OM_UNREGISTER:
                $this->LogDebug(__FUNCTION__, sprintf('Object #%d deleted -> apply changes!', $sender));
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
        $this->LogDebug(__FUNCTION__, $ident . ' => ' . $this->Stringify($value));
        switch ($ident) {
            case self::CLICK_IDENT:
                $this->ProcessClick((string) $value);
                return;
            case 'Source':
                $this->UpdateFormField('SourceVariable', 'visible', (int) $value === self::SOURCE_VARIABLE);
                $this->UpdateFormField('HintVariable', 'visible', (int) $value === self::SOURCE_VARIABLE);
                $this->UpdateFormField('HintScript', 'visible', (int) $value === self::SOURCE_SCRIPT);
                $this->UpdateFormField('LastCall', 'visible', (int) $value === self::SOURCE_SCRIPT);
                $this->UpdateFormField('TemplateButton', 'visible', (int) $value === self::SOURCE_SCRIPT);
                return;
            case 'CreateScript':
                if ($this->GetTileScript() !== 0) {
                    $this->AskReplace((string) $value);
                } else {
                    $this->EchoMessage($this->CreateScript((string) $value));
                }
                return;
            case 'ReplaceScript':
                // Only with the token from the form: the visualization can call RequestAction of the tile as well
                if (!hash_equals($this->GetReplaceToken(), (string) $value)) {
                    throw new Exception('Invalid token for ReplaceScript');
                }
                $this->EchoMessage($this->CreateScript($this->GetBuffer(self::BUFFER_REPLACE_TEMPLATE)));
                return;
            case 'QueryCore':
                $assets = $this->RequestAssets();
                $this->EchoMessage(($assets === null)
                    ? $this->Translate('No active central instance (Visu Core) connected.')
                    : sprintf($this->Translate('Central instance #%d delivers wwx.js version %s: %s'), IPS_GetInstance($this->InstanceID)['ConnectionID'], $assets['Version'], $assets['Url']));
                return;
            default:
                throw new Exception('Invalid ident: ' . $ident);
        }
    }

    /**
     * Sets the content of the tile (source script) and passes it on to the open tiles.
     *
     * A module function instead of an action: the visualization can call RequestAction of the tile, but not this
     * function, so only scripts can change the content.
     *
     * WWXVT_SetContent(int $InstanceID, string $Content);
     *
     * @param string $Content Content (plain body content or a complete document)
     *
     * @return void
     */
    public function SetContent(string $Content): void
    {
        $this->LogDebug(__FUNCTION__, strlen($Content) . ' bytes');
        if ($this->ReadPropertyInteger('Source') !== self::SOURCE_SCRIPT) {
            $this->LogMessage('Content ignored, the tile shows an existing variable.', KL_WARNING);
            return;
        }
        // Time of the last call for the form (the calling script is not visible in the module context),
        // also when the content did not change: so a script that still runs can be told from one that stopped
        $this->WriteAttributeInteger('LastCall', time());
        if ($Content === $this->ReadAttributeString('Content')) {
            return;
        }
        $this->WriteAttributeString('Content', $Content);
        $this->SendContent($Content);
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
        $content = $this->GetSourceContent();
        [$head, $body] = $this->SplitDocument($content);
        $lang = $this->GetLanguage($content);

        $assets = $this->RequestAssets();
        if ($assets === null) {
            $wwx = '';
            $body = '<p style="padding:1em;text-align:center;opacity:.7">' . htmlspecialchars($this->Translate('No active central instance (Visu Core).')) . '</p>';
        } else {
            $wwx = '<script src="' . htmlspecialchars($assets['Url']) . '"></script>';
            // Color settings of the central instance: appended to the head right after wwx.js has appended wwx.css,
            // so they win over wwx.css, while styles of the content (later in the document) win over them
            if ($assets['Style'] !== '') {
                $wwx .= '<script>(function(){var s=document.createElement("style");s.textContent=' . json_encode($assets['Style'], JSON_HEX_TAG | JSON_HEX_AMP) . ';document.head.appendChild(s);})();</script>';
            }
            // Mapping for data-open, read by wwx.js when the document is loaded
            $objects = $this->GetObjects();
            if ($objects !== []) {
                $wwx .= '<script>if(window.wwx){wwx.objects=' . json_encode($objects, JSON_FORCE_OBJECT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';}</script>';
            }
        }

        $config = (string) json_encode(['head' => md5($head)]);
        // Language for wwx.js (texts, numbers, slider values), otherwise it would follow the browser
        return '<!doctype html><html lang="' . htmlspecialchars($lang) . '"><head><meta charset="utf-8">'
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
     * A parameter that is not in the list or a value that is not allowed rejects the click.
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
        $args = $this->CheckArguments($query, $keys[$key]);
        if (is_string($args)) {
            return ['ok' => false, 'skipped' => false, 'message' => $this->Translate($args)];
        }
        $lock = $this->ReadPropertyInteger('LockTime');
        if (($args === []) && ($lock > 0) && ((time() - $this->GetLastUpdate($key)) < $lock)) {
            return ['ok' => true, 'skipped' => true, 'message' => $this->Translate('Just updated')];
        }
        if ($args === []) {
            $this->SetLastClick($key, time());
        }
        $output = (string) IPS_RunScriptWaitEx($script, ['KEY' => $key, 'ARGS' => (string) json_encode($args)]);
        $error = $this->GetScriptError($output);
        if ($error !== null) {
            $this->LogDebug(__FUNCTION__, 'Output of the target script: ' . $output);
            $this->LogMessage(sprintf('Target script #%d failed: %s', $script, $error), KL_WARNING);
            // Nothing was updated, so the next click may try again at once
            if ($args === []) {
                $this->SetLastClick($key, 0);
            }
            return ['ok' => false, 'skipped' => false, 'message' => $error];
        }
        return ['ok' => true, 'skipped' => false, 'message' => $this->Translate('Updated')];
    }

    /**
     * Returns when this tile was last updated: by new content or by a click without arguments on the same key.
     *
     * The last run of the target script does not count, because several tiles can share one script.
     *
     * @param string $key Key (data-refresh)
     *
     * @return int Timestamp, or 0 if unknown
     */
    private function GetLastUpdate(string $key): int
    {
        if ($this->ReadPropertyInteger('Source') === self::SOURCE_SCRIPT) {
            $content = $this->ReadAttributeInteger('LastCall');
        } else {
            $variable = $this->GetSourceVariable();
            $content = ($variable > 0) ? IPS_GetVariable($variable)['VariableUpdated'] : 0;
        }
        $clicks = json_decode($this->GetBuffer(self::BUFFER_LAST_CLICKS), true);
        return max($content, (int) ($clicks[$key] ?? 0));
    }

    /**
     * Remembers the time of a click without arguments.
     *
     * @param string $key  Key (data-refresh)
     * @param int    $time Timestamp, 0 = forget the click
     *
     * @return void
     */
    private function SetLastClick(string $key, int $time): void
    {
        $clicks = json_decode($this->GetBuffer(self::BUFFER_LAST_CLICKS), true);
        $clicks = is_array($clicks) ? $clicks : [];
        $clicks[$key] = $time;
        $this->SetBuffer(self::BUFFER_LAST_CLICKS, (string) json_encode($clicks));
    }

    /**
     * Checks the output of the target script for a fatal error.
     *
     * An uncaught exception (e.g. throw new Exception('Device offline')) passes its message on to the tile,
     * every other fatal or parse error gives a general message. Output and warnings count as success.
     *
     * @param string $output Output of the script
     *
     * @return string|null Message for the tile, or null if the script ran without a fatal error
     */
    private function GetScriptError(string $output): ?string
    {
        $text = html_entity_decode(strip_tags($output), ENT_QUOTES);
        if (!preg_match('/\b(Fatal error|Parse error)\b/i', $text)) {
            return null;
        }
        if (preg_match('/Uncaught\s+[\w\\\\]+:\s*(.+?)\s+in\s+\S+:\d+/s', $text, $match) && (trim($match[1]) !== '')) {
            return mb_substr(trim($match[1]), 0, 200);
        }
        return $this->Translate('Script error');
    }

    /**
     * Returns the script started by clicks: the selected target script, without a selection the tile script below the instance.
     *
     * @return int Script ID, or 0 if there is none
     */
    private function GetTargetScript(): int
    {
        $script = $this->ReadPropertyInteger('TargetScript');
        if ($script > 1) {
            // A selected but deleted target script does not fall back to the tile script (status 203)
            return IPS_ScriptExists($script) ? $script : 0;
        }
        return $this->GetTileScript();
    }

    /**
     * Returns the tile script created from a template below the instance.
     *
     * @return int Script ID, or 0 if there is none
     */
    private function GetTileScript(): int
    {
        $script = @IPS_GetObjectIDByIdent(self::SCRIPT_IDENT, $this->InstanceID);
        return (is_int($script) && IPS_ScriptExists($script)) ? $script : 0;
    }

    /**
     * Returns the token for replacing the tile script, it is only handed out in the configuration form.
     *
     * @return string Token
     */
    private function GetReplaceToken(): string
    {
        $token = $this->GetBuffer(self::BUFFER_REPLACE_TOKEN);
        if ($token === '') {
            $token = bin2hex(random_bytes(16));
            $this->SetBuffer(self::BUFFER_REPLACE_TOKEN, $token);
        }
        return $token;
    }

    /**
     * Asks in the form whether the code of the existing tile script may be replaced by a template.
     *
     * @param string $name Name of the template (key of TEMPLATES)
     *
     * @return void
     */
    private function AskReplace(string $name): void
    {
        if (!isset(self::TEMPLATES[$name])) {
            $this->EchoMessage($this->Translate('Unknown template.'));
            return;
        }
        $script = $this->GetTileScript();
        $this->SetBuffer(self::BUFFER_REPLACE_TEMPLATE, $name);
        $question = $this->Translate('Really replace the code of the tile script "%s" (#%d) with the template "%s"? Your own changes and the variable IDs entered there are lost. The script itself and its events are kept.');
        $this->UpdateFormField('ReplaceQuestion', 'caption', sprintf($question, IPS_GetName($script), $script, $this->Translate(self::TEMPLATES[$name]['Caption'])));
        $this->UpdateFormField('ReplacePopup', 'visible', true);
    }

    /**
     * Creates the tile script from a template below the instance (on request of the user) and runs it once.
     *
     * The new script is entered as target script and the keys of the template are added to the key list, both in
     * the form only: the user applies them (no IPS_SetProperty), then ApplyChanges builds the first content.
     *
     * The code of an existing tile script is overwritten (the caller asks first, see AskReplace); its ID, name, visibility
     * and events stay as they are.
     *
     * @param string $name Name of the template (key of TEMPLATES)
     *
     * @return string Translated result for the user
     */
    private function CreateScript(string $name): string
    {
        if ($this->ReadPropertyInteger('Source') !== self::SOURCE_SCRIPT) {
            return $this->Translate('The template is only for the source script.');
        }
        if (!isset(self::TEMPLATES[$name])) {
            return $this->Translate('Unknown template.');
        }
        $template = @file_get_contents(__DIR__ . '/templates/' . $name . '.tpl');
        if ($template === false) {
            $this->LogMessage(sprintf('Template %s of the tile script is missing.', $name), KL_ERROR);
            return $this->Translate('The template could not be read.');
        }
        $script = $this->GetTileScript();
        if ($script !== 0) {
            $message = [$this->Translate('The code of the tile script has been replaced.')];
        } else {
            $script = IPS_CreateScript(0);
            IPS_SetParent($script, $this->InstanceID);
            IPS_SetIdent($script, self::SCRIPT_IDENT);
            IPS_SetName($script, $this->Translate('Tile script'));
            // Visible children would appear in the list of the full screen tile
            IPS_SetHidden($script, true);
            $message = [$this->Translate('The tile script has been created below the instance.')];
        }
        IPS_SetScriptContent($script, $template);

        // Enter the new script as target script, unless the user already chose another one that still exists
        $current = $this->ReadPropertyInteger('TargetScript');
        $target = ($current !== $script) && (($current <= 1) || !IPS_ScriptExists($current));
        if ($target) {
            $this->UpdateFormField('TargetScript', 'value', $script);
            $message[] = $this->Translate('It has been entered as target script.');
        }
        // Keys of the template must be applied before the script runs, otherwise its buttons fail at first
        $added = $this->GetMissingKeyRows(self::TEMPLATES[$name]['Keys'], $this->GetKeys());
        $missing = array_values(array_unique(array_column($added, 'Key')));
        if ($added !== []) {
            $rows = json_decode($this->ReadPropertyString('Keys'), true);
            $rows = array_merge(is_array($rows) ? $rows : [], $added);
            $this->UpdateFormField('Keys', 'values', (string) json_encode($rows));
            // Run the new script once after the next apply, also if the tile still shows content of another script
            $this->SetBuffer(self::BUFFER_RUN_AFTER_APPLY, '1');
            $message[] = sprintf($this->Translate('The keys %s have been added to the list.'), implode(', ', $missing));
            $message[] = $this->Translate('Apply the changes to build the content.');
        } else {
            $this->RunContentScript(false);
            $message[] = $this->Translate('It builds the content now.');
            if ($target) {
                $message[] = $this->Translate('Apply the changes to keep the target script.');
            }
        }
        return implode(' ', $message);
    }

    /**
     * Returns the rows of the key list a template needs that are not in the list yet.
     *
     * A key without parameters needs one row with the key only, a key with parameters one row per parameter
     * with its allowed values; rows that exist already (same key and parameter) are left out.
     *
     * @param array<string,array<string,string>>  $needed Keys of the template: key => [parameter => allowed values]
     * @param array<string,array<string,list<string>>> $keys   Current key list (see GetKeys)
     *
     * @return list<array{Key:string,Parameter:string,Values:string}> Rows to add
     */
    private function GetMissingKeyRows(array $needed, array $keys): array
    {
        $rows = [];
        foreach ($needed as $key => $parameters) {
            if ($parameters === []) {
                if (!isset($keys[$key])) {
                    $rows[] = ['Key' => $key, 'Parameter' => '', 'Values' => ''];
                }
                continue;
            }
            foreach ($parameters as $parameter => $values) {
                if (!isset($keys[$key][$parameter])) {
                    $rows[] = ['Key' => $key, 'Parameter' => $parameter, 'Values' => $values];
                }
            }
        }
        return $rows;
    }

    /**
     * Runs the tile script below the instance (source script).
     *
     * @param bool $first Only if the tile has no content yet (first content after creating the script)
     *
     * @return void
     */
    private function RunContentScript(bool $first): void
    {
        if (($this->ReadPropertyInteger('Source') !== self::SOURCE_SCRIPT) || ($first && ($this->ReadAttributeString('Content') !== ''))) {
            return;
        }
        $script = $this->GetTileScript();
        if ($script !== 0) {
            $this->LogDebug(__FUNCTION__, 'Run tile script #' . $script);
            IPS_RunScript($script);
        }
    }

    /**
     * Checks the arguments of a click against the parameters allowed for its key.
     *
     * Every parameter of the click must be in the list (a typo like filtr=1 is rejected instead of being dropped),
     * parameters of the list that the click does not send are left out.
     *
     * @param string                     $query      Arguments as query string
     * @param array<string,list<string>> $parameters Allowed parameters of the key with their allowed values
     *
     * @return array<string,string>|string Checked arguments, or the reason for the rejection (not translated)
     */
    private function CheckArguments(string $query, array $parameters): array|string
    {
        parse_str($query, $values);
        $args = [];
        foreach ($values as $name => $value) {
            $name = (string) $name;
            if (!isset($parameters[$name])) {
                return 'Unknown parameter';
            }
            if (!is_string($value) || !$this->IsAllowedValue($value, $parameters[$name])) {
                return 'Invalid value';
            }
            $args[$name] = $value;
        }
        return $args;
    }

    /**
     * Checks whether a value is allowed: an entry of the list, a number in a range like 1-99, or anything with '*'.
     *
     * @param string       $value   Value of the click
     * @param list<string> $allowed Allowed values of the key list
     *
     * @return bool True if the value is allowed
     */
    private function IsAllowedValue(string $value, array $allowed): bool
    {
        foreach ($allowed as $entry) {
            if (($entry === '*') || ($entry === $value)) {
                return true;
            }
            if (preg_match('/^(-?\d+)\s*-\s*(-?\d+)$/', $entry, $range) && preg_match('/^-?\d+$/', $value)
                && ((int) $value >= (int) $range[1]) && ((int) $value <= (int) $range[2])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Reports rows of the key list and the object list that are ignored or reject every value.
     *
     * @return void
     */
    private function CheckKeys(): void
    {
        $rows = json_decode($this->ReadPropertyString('Keys'), true);
        $seen = [];
        foreach (is_array($rows) ? $rows : [] as $index => $row) {
            $key = trim((string) ($row['Key'] ?? ''));
            $parameter = trim((string) ($row['Parameter'] ?? ''));
            $values = trim((string) ($row['Values'] ?? ''));
            $line = (int) $index + 1;
            if ($key === '') {
                $this->LogMessage(sprintf('Keys, row %d: no key, the row is ignored.', $line), KL_WARNING);
                continue;
            }
            if (isset($seen[$key . '|' . $parameter])) {
                $this->LogMessage(sprintf('Keys, row %d: %s %s is listed twice, the last row applies.', $line, $key, $parameter), KL_WARNING);
            }
            $seen[$key . '|' . $parameter] = true;
            if (($parameter === '') && ($values !== '')) {
                $this->LogMessage(sprintf('Keys, row %d: values without parameter are ignored (key %s).', $line, $key), KL_WARNING);
            } elseif (($parameter !== '') && ($values === '')) {
                $this->LogMessage(sprintf('Keys, row %d: parameter %s of key %s has no allowed values, every value is rejected (use * for any value).', $line, $parameter, $key), KL_WARNING);
            }
            foreach (array_map('trim', explode(',', $values)) as $entry) {
                if (preg_match('/^(-?\d+)\s*-\s*(-?\d+)$/', $entry, $range) && ((int) $range[1] > (int) $range[2])) {
                    $this->LogMessage(sprintf('Keys, row %d: range %s is empty (start greater than end).', $line, $entry), KL_WARNING);
                }
            }
        }
        $objects = json_decode($this->ReadPropertyString('Objects'), true);
        foreach (is_array($objects) ? $objects : [] as $index => $row) {
            $object = (int) ($row['Object'] ?? 0);
            if ((trim((string) ($row['Key'] ?? '')) === '') || ($object <= 1) || !IPS_ObjectExists($object)) {
                $this->LogMessage(sprintf('Objects, row %d: key or object missing, the row is ignored.', (int) $index + 1), KL_WARNING);
            }
        }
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
     * Returns the object list of the form as key => object ID, for data-open in the tile.
     *
     * Rows without key or with a missing object are skipped; for a key used twice the last row wins.
     *
     * @return array<string,int> Objects by key
     */
    private function GetObjects(): array
    {
        $rows = json_decode($this->ReadPropertyString('Objects'), true);
        $objects = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $key = trim((string) ($row['Key'] ?? ''));
            $object = (int) ($row['Object'] ?? 0);
            if (($key !== '') && ($object > 1) && IPS_ObjectExists($object)) {
                $objects[$key] = $object;
            }
        }
        return $objects;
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
     * Language of the tile document for wwx.js: the lang attribute of the content's own <html> tag,
     * otherwise the system language of Symcon (de_DE -> de-DE).
     *
     * @param string $html Content of the source
     *
     * @return string Language tag, e.g. de-DE
     */
    private function GetLanguage(string $html): string
    {
        if (preg_match('~<html\b[^>]*\blang\s*=\s*["\']?([A-Za-z]{2,3}(?:-[A-Za-z0-9]{1,8})*)(?=["\'\s>])~i', $html, $match)) {
            return $match[1];
        }
        $system = str_replace('_', '-', (string) IPS_GetSystemLanguage());
        return preg_match('/^[A-Za-z]{2,3}(-[A-Za-z0-9]{1,8})*$/', $system) ? $system : 'de-DE';
    }

    /**
     * Splits the content into head and body.
     *
     * A complete document (as for the HTML box) keeps only scripts, stylesheets and styles of its head. Content with
     * <body> but without <head> (e.g. "<style>…</style><body>…</body>") keeps the scripts, stylesheets and styles in
     * front of <body> in the body: it is exchanged without reload, a change in the head would reload the tile.
     * Plain content is the body. Own includes of wwx.js and wwx.css are removed everywhere (often they are part of the
     * content): the tile always uses the version of the central instance, a second wwx.js would also reset wwx.send.
     *
     * @param string $html Content of the source
     *
     * @return array{0:string,1:string} Head and body
     */
    private function SplitDocument(string $html): array
    {
        $tagPattern = '~<script\b.*?</script>|<link\b[^>]*\bstylesheet\b[^>]*>|<style\b.*?</style>~is';
        $head = '';
        if (preg_match('~<head\b[^>]*>(.*?)</head>~is', $html, $match)) {
            preg_match_all($tagPattern, $match[1], $tags);
            $head = implode('', $tags[0]);
        }
        $body = $html;
        if (preg_match('~<body\b[^>]*>(.*)</body>~is', $html, $match)) {
            $body = $match[1];
            if (!preg_match('~<head\b~i', $html)) {
                preg_match_all($tagPattern, substr($html, 0, (int) stripos($html, '<body')), $tags);
                $body = implode('', $tags[0]) . $body;
            }
        }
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
