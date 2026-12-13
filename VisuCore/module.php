<?php

declare(strict_types=1);

/** General functions */
require_once __DIR__ . '/../libs/_traits.php';

/** Namespaced traits */
use Wilkware\VisuToolkit\DebugHelper;
use Wilkware\VisuToolkit\FormatHelper;
use Wilkware\VisuToolkit\FormHelper;

/**
 * Class VisuCore
 *
 * Central instance of the Visu Toolkit: delivers wwx.js and wwx.css to the module tiles and keeps them up to date.
 */
class VisuCore extends IPSModuleStrict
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

    /** Data flow GUID for data sent to the tiles (children) */
    private const DATAFLOW_CHILDREN = '{57F771BD-2A00-AF55-4489-BFF80A15636C}';

    /** Prefix of the web hook address below /hook/, followed by the instance ID (e.g. /hook/visutoolkit12345/) */
    private const HOOK_PREFIX = 'visutoolkit';

    /** Delivered files and their content type */
    private const ASSETS = [
        'wwx.js'  => 'text/javascript; charset=utf-8',
        'wwx.css' => 'text/css; charset=utf-8',
    ];

    /** Manifest of the bundled files (as attached to the WwxTileVisu release) */
    private const MANIFEST = 'wwx.json';

    /** Interface version (wwx.api) this module works with; newer major versions need a Visu Toolkit update */
    private const API_VERSION = 1;

    /** Manifest of the latest WwxTileVisu release */
    private const UPDATE_MANIFEST_URL = 'https://github.com/Wilkware/WwxTileVisu/releases/latest/download/wwx.json';

    /** Download address of the release files, %s = tag, %s = file name */
    private const UPDATE_FILE_URL = 'https://github.com/Wilkware/WwxTileVisu/releases/download/%s/%s';

    /** Upper limit for a downloaded file in bytes */
    private const UPDATE_MAX_SIZE = 1048576;

    /** Update mode: check and update only on request (default) */
    private const UPDATE_MANUAL = 0;

    /** Update mode: check periodically and install newer versions with the same interface version */
    private const UPDATE_AUTOMATIC = 1;

    /** Update mode: always deliver the bundled files */
    private const UPDATE_BUNDLED = 2;

    /** Source of the delivered files: bundled with the module */
    private const SOURCE_BUNDLED = 'bundled';

    /** Source of the delivered files: downloaded from GitHub */
    private const SOURCE_GITHUB = 'GitHub';

    /** Palette colors of wwx.css: property holding the user's nuance and the default of wwx.css (-1 = default as well) */
    private const PALETTE = [
        'green'  => ['ColorGreen', 0x58A906],
        'blue'   => ['ColorBlue', 0x11A0F3],
        'yellow' => ['ColorYellow', 0xFFC107],
        'orange' => ['ColorOrange', 0xFF9800],
        'red'    => ['ColorRed', 0xF35A2C],
        'violet' => ['ColorViolet', 0x8619E6],
        'gray'   => ['ColorGray', 0x999A9C],
    ];

    /** Roles of wwx.css and their default palette color */
    private const ROLES = [
        'all'     => 'violet',
        'error'   => 'red',
        'event'   => 'orange',
        'warning' => 'yellow',
        'info'    => 'blue',
        'ok'      => 'green',
        'neutral' => 'gray',
    ];

    /** Default contrast threshold of wwx.css in percent (--wwx-contrast-l .72) */
    private const CONTRAST_DEFAULT = 72;

    /** Allowed range of the contrast threshold in percent */
    private const CONTRAST_MIN = 50;
    private const CONTRAST_MAX = 90;

    /** Retry after a failed update check (GitHub not reachable, damaged file) in seconds */
    private const UPDATE_RETRY = 86400;

    /** Cache header for requests with the current version (?v=<hash>) */
    private const CACHE_IMMUTABLE = 'public, max-age=31536000, immutable';

    /** Cache header for all other requests: always revalidate via ETag */
    private const CACHE_REVALIDATE = 'no-cache';

    /** Instance status: the web hook address is already in use */
    private const STATUS_HOOK_IN_USE = 202;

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

        // Colors
        foreach (self::PALETTE as [$property, $default]) {
            $this->RegisterPropertyInteger($property, $default);
        }
        $this->RegisterPropertyString('RoleColors', (string) json_encode($this->GetDefaultRoles()));
        $this->RegisterPropertyBoolean('DesignErrorColor', false);
        $this->RegisterPropertyInteger('ContrastThreshold', self::CONTRAST_DEFAULT);

        // Update
        $this->RegisterPropertyInteger('UpdateMode', self::UPDATE_MANUAL);
        $this->RegisterPropertyInteger('CheckInterval', 7);

        // Hash of the files last announced to the tiles
        $this->RegisterAttributeString('AssetHash', '');
        // Files downloaded from GitHub (JSON: Version, Tag, Files as base64)
        $this->RegisterAttributeString('Download', '');
        // Last update check and result of the last update action (JSON: CheckTime, AttemptTime, Time, Text, Args)
        $this->RegisterAttributeString('LastCheck', '');

        // Timer for automatic update checks
        $this->RegisterTimer('UpdateCheck', 0, 'IPS_RequestAction($_IPS[\'TARGET\'], \'TimerCheck\', \'\');');
    }

    /**
     * Migrates the stored configuration: shows the palette defaults instead of "transparent"
     * and adds the usage column to the role list.
     *
     * @param string $JSONData Stored configuration and attributes
     *
     * @return string Changed persistence or empty string if nothing changed
     */
    public function Migrate(string $JSONData): string
    {
        //Never delete this line!
        parent::Migrate($JSONData);

        $data = json_decode($JSONData, true);
        if (!is_array($data) || !isset($data['configuration']) || !is_array($data['configuration'])) {
            return '';
        }
        $changed = false;
        foreach (self::PALETTE as [$property, $default]) {
            if (($data['configuration'][$property] ?? null) === -1) {
                $data['configuration'][$property] = $default;
                $changed = true;
            }
        }
        $rows = json_decode((string) ($data['configuration']['RoleColors'] ?? ''), true);
        if (is_array($rows)) {
            foreach ($rows as &$row) {
                if (is_array($row) && isset($row['Role']) && (($row['Usage'] ?? null) !== $row['Role'])) {
                    $row['Usage'] = $row['Role'];
                    $changed = true;
                }
            }
            unset($row);
            $data['configuration']['RoleColors'] = (string) json_encode($rows);
        }
        return $changed ? (string) json_encode($data) : '';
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

        // Delivery and update information (value column of the label tables)
        foreach ($this->GetStatusInfo() as $name => $value) {
            $caption = function (array &$element) use ($value): void
            {
                $element['caption'] = $value;
            };
            if (!$this->ModifyFormElement($form['elements'], $name, $caption)) {
                $this->ModifyFormElement($form['actions'], $name, $caption);
            }
        }

        // Update
        $mode = $this->ReadPropertyInteger('UpdateMode');
        // The console translates captions only, so translate suffix and confirmation here
        $suffix = $this->Translate('days');
        $this->ModifyFormElement($form['elements'], 'CheckInterval', function (array &$element) use ($mode, $suffix): void
        {
            $element['enabled'] = ($mode === self::UPDATE_AUTOMATIC);
            $element['suffix'] = $suffix;
        });
        $confirm = $this->GetResetConfirm($mode);
        $this->ModifyFormElement($form['actions'], 'ResetButton', function (array &$element) use ($confirm): void
        {
            $element['confirm'] = $confirm;
        });
        foreach ($this->GetButtonStates($mode) as $button => $enabled) {
            $this->ModifyFormElement($form['actions'], $button, function (array &$element) use ($enabled): void
            {
                $element['enabled'] = $enabled;
            });
        }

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

        // Other instances are not accessible before the kernel has started -> wait for it
        if (IPS_GetKernelRunlevel() !== KR_READY) {
            $this->RegisterMessage(0, IPS_KERNELSTARTED);
            return;
        }

        // Each central instance has its own web hook; it is volatile, so register it on every start
        if (!$this->RegisterHook($this->GetHookName())) {
            $this->LogMessage(sprintf('Web hook %s is already in use!', $this->GetHookPath()), KL_ERROR);
            $this->SetStatus(self::STATUS_HOOK_IN_USE);
            return;
        }

        // Only accept requests of the tiles
        $this->SetForwardDataFilter('.*"Request":"GetAssets".*');

        // Set status
        $this->SetStatus(102);

        // Settings outside the form limits (e.g. set by a script) are reported and replaced by the default
        $this->CheckSettings();

        // A downloaded version that is not newer than the bundled one (e.g. after a module update) is obsolete
        $this->DiscardObsoleteDownload();

        // Automatic update checks
        $this->ScheduleUpdateCheck();

        // Tell the tiles about new files (e.g. after a module update or a change of the update mode)
        $this->CheckAssetsChanged();
    }

    /**
     * Processes requests of the tiles (children).
     *
     * Request 'GetAssets' returns version, hash and URL of wwx.js, or an error if this instance does not deliver.
     *
     * @param string $json Data package in JSON format
     *
     * @return string JSON encoded answer
     */
    public function ForwardData(string $json): string
    {
        $data = json_decode($json, true);
        $request = is_array($data) && is_string($data['Request'] ?? null) ? $data['Request'] : '';
        $this->LogDebug(__FUNCTION__, 'Request: ' . $request);
        switch ($request) {
            case 'GetAssets':
                if ($this->GetStatus() !== 102) {
                    return (string) json_encode(['Error' => 'Central instance is not active']);
                }
                return (string) json_encode($this->GetAssetInfo());
            default:
                $this->LogDebug(__FUNCTION__, 'Unknown request: ' . $request);
                return (string) json_encode(['Error' => 'Unknown request']);
        }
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
            case 'UpdateMode':
                $mode = (int) $value;
                $this->UpdateFormField('CheckInterval', 'enabled', $mode === self::UPDATE_AUTOMATIC);
                foreach ($this->GetButtonStates($mode) as $button => $enabled) {
                    $this->UpdateFormField($button, 'enabled', $enabled);
                }
                $this->UpdateFormField('ResetButton', 'confirm', $this->GetResetConfirm($mode));
                return;
            case 'ResetPalette':
                // Only the form fields: the user applies or discards the change himself
                foreach (self::PALETTE as [$property, $default]) {
                    $this->UpdateFormField($property, 'value', $default);
                }
                return;
            case 'ResetRoles':
                $this->UpdateFormField('RoleColors', 'values', (string) json_encode($this->GetDefaultRoles()));
                return;
            case 'CheckUpdate':
                $message = $this->RunUpdate(false);
                break;
            case 'InstallUpdate':
                $message = $this->RunUpdate(true);
                break;
            case 'ResetUpdate':
                $this->WriteAttributeString('Download', '');
                $this->CheckAssetsChanged();
                $message = $this->SaveResult('Version %s (bundled) is active again.', [$this->GetBundledVersion()], null, KL_MESSAGE);
                break;
            case 'TimerCheck':
                if ($this->IsUpdateCheckDue()) {
                    $this->RunUpdate(true);
                }
                $this->ScheduleUpdateCheck();
                return;
            default:
                throw new Exception('Invalid ident: ' . $ident);
        }
        foreach ($this->GetStatusInfo() as $name => $value) {
            $this->UpdateFormField($name, 'caption', $value);
        }
        foreach ($this->GetButtonStates($this->ReadPropertyInteger('UpdateMode')) as $button => $enabled) {
            $this->UpdateFormField($button, 'enabled', $enabled);
        }
        $this->EchoMessage($message);
    }

    /**
     * Delivers wwx.js and wwx.css via /hook/visutoolkit<InstanceID>/<file>.
     *
     * Requests with the current version (?v=<hash>) may be cached for a year, all others are revalidated via ETag.
     * The body is sent gzip-compressed if the browser accepts it.
     *
     * @return void
     */
    protected function ProcessHookData(): void
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $this->LogDebug(__FUNCTION__, $method . ' ' . $uri);

        $prefix = $this->GetHookPath();
        $path = (string) parse_url($uri, PHP_URL_PATH);
        $name = str_starts_with($path, $prefix) ? substr($path, strlen($prefix)) : '';
        if (!isset(self::ASSETS[$name])) {
            $this->SendError(404, 'Not Found');
            return;
        }
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            header('Allow: GET, HEAD');
            $this->SendError(405, 'Method Not Allowed');
            return;
        }
        $active = $this->GetActiveAssets();
        $content = $active['Files'][$name];
        if ($content === null) {
            $this->SendError(500, 'Internal Server Error');
            return;
        }

        // Compress if possible, the ETag names the encoding so that caches keep both variants apart
        $encoding = '';
        if (str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '')), 'gzip')) {
            $compressed = gzencode($content, 9);
            if ($compressed !== false) {
                $content = $compressed;
                $encoding = 'gzip';
            }
        }
        $etag = '"' . substr(hash('sha256', $content), 0, 16) . ($encoding !== '' ? '-gz' : '') . '"';

        // The hook gets REQUEST_URI without the query string, so read the version from $_GET
        $requested = is_string($_GET['v'] ?? null) ? $_GET['v'] : '';
        $immutable = ($requested !== '') && ($requested === $this->HashAssets($active['Files']));

        header('Content-Type: ' . self::ASSETS[$name]);
        header('Cache-Control: ' . ($immutable ? self::CACHE_IMMUTABLE : self::CACHE_REVALIDATE));
        header('ETag: ' . $etag);
        header('Vary: Accept-Encoding');
        header('X-Content-Type-Options: nosniff');

        if ($this->MatchesETag($etag)) {
            $this->LogDebug(__FUNCTION__, $name . ' not modified');
            http_response_code(304);
            return;
        }
        if ($encoding !== '') {
            header('Content-Encoding: ' . $encoding);
        }
        header('Content-Length: ' . strlen($content));
        $this->LogDebug(__FUNCTION__, sprintf('%s %s (%s): %d bytes, %s, %s', $name, $active['Version'], $active['Source'], strlen($content), $encoding ?: 'identity', $immutable ? 'immutable' : 'revalidate'));
        if ($method === 'GET') {
            echo $content;
        }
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
     * Returns the confirmation of the reset button; in automatic mode it explains that the newer version comes back.
     *
     * @param int $mode Update mode
     *
     * @return string Translated confirmation
     */
    private function GetResetConfirm(int $mode): string
    {
        $confirm = $this->Translate('Really deliver the bundled version again?');
        if ($mode === self::UPDATE_AUTOMATIC) {
            $confirm .= ' ' . $this->Translate('In automatic mode the newer version is installed again with the next check. To keep the bundled version, choose the mode "Bundled version only".');
        }
        return $confirm;
    }

    /**
     * Returns which update buttons can be used: none with the bundled version only, reset only if a newer version has been downloaded.
     *
     * @param int $mode Update mode
     *
     * @return array<string,bool> Enabled state by button name
     */
    private function GetButtonStates(int $mode): array
    {
        $updates = ($mode !== self::UPDATE_BUNDLED);
        return [
            'CheckButton'  => $updates,
            'UpdateButton' => $updates,
            'ResetButton'  => $updates && $this->HasNewerDownload(),
        ];
    }

    /**
     * Reports settings outside the limits of the form in the log; the color style and the timer use the defaults then.
     *
     * @return void
     */
    private function CheckSettings(): void
    {
        $contrast = $this->ReadPropertyInteger('ContrastThreshold');
        if (($contrast < self::CONTRAST_MIN) || ($contrast > self::CONTRAST_MAX)) {
            $this->LogMessage(sprintf('ContrastThreshold %d is outside %d-%d, the default %d is used.', $contrast, self::CONTRAST_MIN, self::CONTRAST_MAX, self::CONTRAST_DEFAULT), KL_WARNING);
        }
        $interval = $this->ReadPropertyInteger('CheckInterval');
        if ($interval < 1) {
            $this->LogMessage(sprintf('CheckInterval %d is less than 1 day, 1 day is used.', $interval), KL_WARNING);
        }
        foreach (self::PALETTE as [$property]) {
            $color = $this->ReadPropertyInteger($property);
            if (($color < -1) || ($color > 0xFFFFFF)) {
                $this->LogMessage(sprintf('%s %d is not a color (-1 = default, 0-16777215), the default is used.', $property, $color), KL_WARNING);
            }
        }
        $rows = json_decode($this->ReadPropertyString('RoleColors'), true);
        foreach (is_array($rows) ? $rows : [] as $row) {
            $role = (string) ($row['Role'] ?? '');
            $color = (string) ($row['Color'] ?? '');
            if (!isset(self::ROLES[$role])) {
                $this->LogMessage(sprintf('RoleColors: unknown role "%s" is ignored (allowed: %s).', $role, implode(', ', array_keys(self::ROLES))), KL_WARNING);
            } elseif (!isset(self::PALETTE[$color])) {
                $this->LogMessage(sprintf('RoleColors: unknown palette color "%s" for role %s, the default is used (allowed: %s).', $color, $role, implode(', ', array_keys(self::PALETTE))), KL_WARNING);
            }
        }
    }

    /**
     * Returns the name of the web hook of this instance, as passed to RegisterHook.
     *
     * @return string Hook name, e.g. visutoolkit12345
     */
    private function GetHookName(): string
    {
        return self::HOOK_PREFIX . $this->InstanceID;
    }

    /**
     * Returns the path of the web hook of this instance with a trailing slash.
     *
     * @return string Hook path, e.g. /hook/visutoolkit12345/
     */
    private function GetHookPath(): string
    {
        return '/hook/' . $this->GetHookName() . '/';
    }

    /**
     * Reads a bundled file from the assets folder.
     *
     * @param string $name File name
     *
     * @return string|null Content, or null if the file is missing or unreadable
     */
    private function ReadAsset(string $name): ?string
    {
        $file = __DIR__ . '/assets/' . $name;
        $content = is_readable($file) ? file_get_contents($file) : false;
        if ($content === false) {
            $this->LogMessage('Bundled file is missing or unreadable: ' . $name, KL_ERROR);
            return null;
        }
        return $content;
    }

    /**
     * Returns the version of the bundled files from the manifest.
     *
     * @return string Version, or '?' if the manifest cannot be read
     */
    private function GetBundledVersion(): string
    {
        $manifest = json_decode((string) $this->ReadAsset(self::MANIFEST), true);
        return is_array($manifest) && is_string($manifest['version'] ?? null) ? $manifest['version'] : '?';
    }

    /**
     * Returns the files to deliver: the newer of the bundled and the downloaded version.
     *
     * @return array{Source:string,Version:string,Files:array<string,?string>} Active files
     */
    private function GetActiveAssets(): array
    {
        $files = [];
        foreach (array_keys(self::ASSETS) as $name) {
            $files[$name] = $this->ReadAsset($name);
        }
        $bundled = ['Source' => self::SOURCE_BUNDLED, 'Version' => $this->GetBundledVersion(), 'Files' => $files];
        if ($this->ReadPropertyInteger('UpdateMode') === self::UPDATE_BUNDLED) {
            return $bundled;
        }
        $download = $this->ReadDownload();
        if ($this->HasNewerDownload()) {
            return ['Source' => self::SOURCE_GITHUB, 'Version' => $download['Version'], 'Files' => $download['Files']];
        }
        return $bundled;
    }

    /**
     * Reads the files downloaded from GitHub from the attribute.
     *
     * @return array{Version:string,Tag:string,Files:array<string,string>}|null Download, or null if there is none or it is damaged
     */
    private function ReadDownload(): ?array
    {
        $data = json_decode($this->ReadAttributeString('Download'), true);
        if (!is_array($data) || !is_string($data['Version'] ?? null) || !is_string($data['Tag'] ?? null) || !is_array($data['Files'] ?? null)) {
            return null;
        }
        $files = [];
        foreach (array_keys(self::ASSETS) as $name) {
            $content = is_string($data['Files'][$name] ?? null) ? base64_decode($data['Files'][$name], true) : false;
            if ($content === false) {
                return null;
            }
            $files[$name] = $content;
        }
        return ['Version' => $data['Version'], 'Tag' => $data['Tag'], 'Files' => $files];
    }

    /**
     * Returns version, hash and URL of the delivered files and the color settings, as passed to the tiles.
     *
     * @return array{Version:string,Hash:string,Url:string,Style:string} Asset information
     */
    private function GetAssetInfo(): array
    {
        $active = $this->GetActiveAssets();
        $hash = $this->HashAssets($active['Files']);
        return [
            'Version' => $active['Version'],
            'Hash'    => $hash,
            'Url'     => $this->GetHookPath() . 'wwx.js?v=' . $hash,
            'Style'   => $this->BuildColorStyle(),
        ];
    }

    /**
     * Checks whether a downloaded version exists that is newer than the bundled one.
     *
     * @return bool True if the downloaded version would be delivered (unless the mode is bundled only)
     */
    private function HasNewerDownload(): bool
    {
        $download = $this->ReadDownload();
        return ($download !== null) && version_compare($download['Version'], $this->GetBundledVersion(), '>');
    }

    /**
     * Discards the downloaded files if the bundled version is the same or newer.
     *
     * @return void
     */
    private function DiscardObsoleteDownload(): void
    {
        $download = $this->ReadDownload();
        if (($download === null) || $this->HasNewerDownload()) {
            $this->NoteBundledVersion();
            return;
        }
        $this->WriteAttributeString('Download', '');
        $this->SendDebug(__FUNCTION__, sprintf('Downloaded version %s discarded, bundled version %s is the same or newer.', $download['Version'], $this->GetBundledVersion()), 0);
        // The last result (e.g. "New version ... has been installed") no longer describes the active files
        $this->SaveResult('Version %s is now bundled with the module, the downloaded version has been removed.', [$this->GetBundledVersion()], null);
    }

    /**
     * Replaces the last result if the bundled version has changed since it was saved (module update),
     * otherwise it would still report e.g. "Version 1.16 is up to date" next to the new bundled version.
     * Results saved before the bundled version was stored count as changed.
     *
     * @return void
     */
    private function NoteBundledVersion(): void
    {
        $check = json_decode($this->ReadAttributeString('LastCheck'), true);
        if (!is_array($check) || !is_int($check['Time'] ?? null)) {
            return;
        }
        $bundled = $this->GetBundledVersion();
        if (($check['Bundled'] ?? null) === $bundled) {
            return;
        }
        $this->SaveResult('Version %s is now bundled with the module.', [$bundled], null);
    }

    /**
     * Informs the tiles if the delivered files or the colors have changed since the last announcement
     * and shows the active version as summary of the instance.
     *
     * @return void
     */
    private function CheckAssetsChanged(): void
    {
        $assets = $this->GetAssetInfo();
        $state = $assets['Hash'] . '-' . substr(md5($assets['Style']), 0, 8);
        if ($state !== $this->ReadAttributeString('AssetHash')) {
            $this->WriteAttributeString('AssetHash', $state);
            $this->NotifyTiles($assets);
        }
        $active = $this->GetActiveAssets();
        $this->SetSummary($active['Version'] . ' (' . $this->Translate($active['Source']) . ')');
    }

    /**
     * Returns the default rows of the role list: palette color of wwx.css, no own color.
     *
     * @return array<int, array{Role: string, Color: string, Custom: int, Usage: string}>
     */
    private function GetDefaultRoles(): array
    {
        $roles = [];
        foreach (self::ROLES as $role => $color) {
            $roles[] = ['Role' => $role, 'Color' => $color, 'Custom' => -1, 'Usage' => $role];
        }
        return $roles;
    }

    /**
     * Builds the CSS for the color settings: palette nuances, role mapping, error color of the design and contrast
     * threshold, only what differs from wwx.css.
     *
     * The tile appends the rule to its head after wwx.css, so it wins over wwx.css and loses against :root rules of
     * the content (same specificity, later in the document).
     *
     * @return string CSS rule, or '' if everything is default
     */
    private function BuildColorStyle(): string
    {
        $vars = [];
        foreach (self::PALETTE as $name => [$property, $default]) {
            $color = $this->ReadPropertyInteger($property);
            if (($color >= 0) && ($color <= 0xFFFFFF) && ($color !== $default)) {
                $vars[] = '--wwx-' . $name . ':' . $this->GetColorFormatted($color);
            }
        }
        $roles = [];
        $rows = json_decode($this->ReadPropertyString('RoleColors'), true);
        foreach (is_array($rows) ? $rows : [] as $row) {
            $role = (string) ($row['Role'] ?? '');
            $color = (string) ($row['Color'] ?? '');
            if (!isset(self::ROLES[$role])) {
                continue;
            }
            // A custom color overrides the selected palette color
            $custom = (int) ($row['Custom'] ?? -1);
            if ($custom >= 0) {
                $roles[$role] = $this->GetColorFormatted($custom);
            } elseif (isset(self::PALETTE[$color]) && ($color !== self::ROLES[$role])) {
                $roles[$role] = 'var(--wwx-' . $color . ')';
            }
        }
        // Error color of the design (--error-color), the mapping of the role error is the fallback
        if ($this->ReadPropertyBoolean('DesignErrorColor')) {
            $roles['error'] = 'var(--error-color,' . ($roles['error'] ?? 'var(--wwx-red)') . ')';
        }
        foreach ($roles as $role => $value) {
            $vars[] = '--wwx-' . $role . ':' . $value;
        }
        $contrast = $this->ReadPropertyInteger('ContrastThreshold');
        if (($contrast !== self::CONTRAST_DEFAULT) && ($contrast >= self::CONTRAST_MIN) && ($contrast <= self::CONTRAST_MAX)) {
            $vars[] = '--wwx-contrast-l:' . sprintf('%.2F', $contrast / 100);
        }
        return ($vars === []) ? '' : ':root{' . implode(';', $vars) . '}';
    }

    /**
     * Sends the new asset information to all tiles.
     *
     * @param array{Version:string,Hash:string,Url:string,Style:string} $assets Asset information
     *
     * @return void
     */
    private function NotifyTiles(array $assets): void
    {
        $this->LogDebug(__FUNCTION__, $assets);
        $this->SendDataToChildren((string) json_encode(['DataID' => self::DATAFLOW_CHILDREN, 'Event' => 'AssetsChanged'] + $assets));
    }

    /**
     * Returns a short hash over the given files; it changes with every new version and is used as ?v=<hash>.
     *
     * @param array<string,?string> $files File contents by name
     *
     * @return string Hash (12 hex digits)
     */
    private function HashAssets(array $files): string
    {
        return substr(hash('sha256', implode('', array_map('strval', $files))), 0, 12);
    }

    /**
     * Checks GitHub for a newer version of wwx.js/wwx.css and installs it if requested.
     *
     * Only versions with the same interface version (wwx.api) are installed; a new major version is only reported.
     * Size and SHA-256 of each file must match the manifest, otherwise nothing is changed.
     *
     * @param bool $install Install a newer version (true) or only report it (false)
     *
     * @return string Translated result for the user
     */
    private function RunUpdate(bool $install): string
    {
        if ($this->ReadPropertyInteger('UpdateMode') === self::UPDATE_BUNDLED) {
            return $this->Translate('Updates are switched off, only the bundled version is delivered.');
        }

        $json = $this->DownloadFile(self::UPDATE_MANIFEST_URL);
        $manifest = ($json !== null) ? $this->ParseManifest($json) : null;
        if ($manifest === null) {
            return $this->SaveResult('The release information could not be loaded from GitHub.', [], false, KL_WARNING);
        }
        if ($manifest['api'] !== self::API_VERSION) {
            return $this->SaveResult('New version %s is available, but requires a newer Visu Toolkit (interface %d).', [$manifest['version'], $manifest['api']], true, KL_WARNING);
        }
        $active = $this->GetActiveAssets();
        if (version_compare($manifest['version'], $active['Version'], '<=')) {
            return $this->SaveResult('Version %s is up to date.', [$active['Version']], true);
        }
        if (!$install) {
            return $this->SaveResult('New version %s is available.', [$manifest['version']], true);
        }

        $files = [];
        foreach ($manifest['files'] as $name => $info) {
            $content = $this->DownloadFile(sprintf(self::UPDATE_FILE_URL, rawurlencode($manifest['tag']), $name));
            if (($content === null) || (strlen($content) !== $info['size']) || !hash_equals($info['sha256'], hash('sha256', $content))) {
                return $this->SaveResult('New version %s could not be installed: %s is missing or damaged.', [$manifest['version'], $name], false, KL_WARNING);
            }
            $files[$name] = base64_encode($content);
        }
        $this->WriteAttributeString('Download', (string) json_encode(['Version' => $manifest['version'], 'Tag' => $manifest['tag'], 'Files' => $files]));
        $this->CheckAssetsChanged();
        return $this->SaveResult('New version %s has been installed.', [$manifest['version']], true, KL_MESSAGE);
    }

    /**
     * Validates a release manifest (wwx.json).
     *
     * @param string $json Content of the manifest
     *
     * @return array{version:string,api:int,tag:string,files:array<string,array{size:int,sha256:string}>}|null Manifest, or null if it is invalid
     */
    private function ParseManifest(string $json): ?array
    {
        $data = json_decode($json, true);
        if (!is_array($data) || !is_string($data['version'] ?? null) || !is_int($data['api'] ?? null) || !is_string($data['tag'] ?? null)) {
            $this->LogDebug(__FUNCTION__, 'Invalid manifest: ' . $json);
            return null;
        }
        if (!preg_match('/^[0-9]+(\.[0-9]+)*$/', $data['version']) || !preg_match('/^[A-Za-z0-9._-]+$/', $data['tag'])) {
            $this->LogDebug(__FUNCTION__, 'Invalid version or tag: ' . $data['version'] . ' / ' . $data['tag']);
            return null;
        }
        $files = [];
        foreach (array_keys(self::ASSETS) as $name) {
            $size = $data['files'][$name]['size'] ?? null;
            $sha256 = $data['files'][$name]['sha256'] ?? null;
            if (!is_int($size) || ($size <= 0) || ($size > self::UPDATE_MAX_SIZE) || !is_string($sha256) || !preg_match('/^[0-9a-f]{64}$/', $sha256)) {
                $this->LogDebug(__FUNCTION__, 'Invalid file entry: ' . $name);
                return null;
            }
            $files[$name] = ['size' => $size, 'sha256' => $sha256];
        }
        return ['version' => $data['version'], 'api' => $data['api'], 'tag' => $data['tag'], 'files' => $files];
    }

    /**
     * Downloads a file via HTTPS, following redirects (GitHub release files are served from another host).
     *
     * @param string $url Address of the file
     *
     * @return string|null Content, or null on error
     */
    private function DownloadFile(string $url): ?string
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_MAXFILESIZE    => self::UPDATE_MAX_SIZE,
            CURLOPT_USERAGENT      => 'VisuToolkit',
        ]);
        $content = curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        if (!is_string($content) || ($code !== 200) || (strlen($content) > self::UPDATE_MAX_SIZE)) {
            $this->LogDebug(__FUNCTION__, sprintf('%s failed: HTTP %d %s', $url, $code, $error));
            return null;
        }
        $this->LogDebug(__FUNCTION__, sprintf('%s: HTTP %d, %d bytes', $url, $code, strlen($content)));
        return $content;
    }

    /**
     * Stores the result of an update action for the form and logs it.
     *
     * @param string       $format  Result text (English, sprintf format)
     * @param list<scalar> $args    Arguments for the format
     * @param bool|null    $success True: GitHub was asked successfully (next check after the interval), false: GitHub
     *                              was asked, but failed (retry after a day), null: GitHub was not asked
     * @param int          $level   Log level, or 0 for debug output only
     *
     * @return string Translated result
     */
    private function SaveResult(string $format, array $args, ?bool $success, int $level = 0): string
    {
        $time = time();
        $check = $this->ReadLastCheck();
        $this->WriteAttributeString('LastCheck', (string) json_encode([
            'CheckTime'   => ($success === true) ? $time : $check['CheckTime'],
            'AttemptTime' => ($success !== null) ? $time : $check['AttemptTime'],
            'Time'        => $time,
            'Text'        => $format,
            'Args'        => $args,
            'Bundled'     => $this->GetBundledVersion(),
        ]));
        $text = vsprintf($format, $args);
        $this->LogDebug(__FUNCTION__, $text);
        if ($level !== 0) {
            $this->LogMessage($text, $level);
        }
        return vsprintf($this->Translate($format), $args);
    }

    /**
     * Returns whether the next automatic update check is due.
     *
     * @return bool True if the check interval has elapsed since the last check
     */
    private function IsUpdateCheckDue(): bool
    {
        return time() >= $this->GetNextCheckTime();
    }

    /**
     * Returns the time of the next automatic update check.
     *
     * @return int Unix timestamp
     */
    private function GetNextCheckTime(): int
    {
        $check = $this->ReadLastCheck();
        return max($check['CheckTime'] + max(1, $this->ReadPropertyInteger('CheckInterval')) * 86400, $check['AttemptTime'] + self::UPDATE_RETRY);
    }

    /**
     * Returns the times of the last successful check and of the last attempt at GitHub.
     *
     * @return array{CheckTime:int,AttemptTime:int} Unix timestamps, 0 if there was none
     */
    private function ReadLastCheck(): array
    {
        $check = json_decode($this->ReadAttributeString('LastCheck'), true);
        $checkTime = is_array($check) && is_int($check['CheckTime'] ?? null) ? $check['CheckTime'] : 0;
        $attemptTime = is_array($check) && is_int($check['AttemptTime'] ?? null) ? $check['AttemptTime'] : $checkTime;
        return ['CheckTime' => $checkTime, 'AttemptTime' => $attemptTime];
    }

    /**
     * Sets the update timer: off unless the mode is automatic, otherwise up to the next check (at most one day).
     *
     * @return void
     */
    private function ScheduleUpdateCheck(): void
    {
        if ($this->ReadPropertyInteger('UpdateMode') !== self::UPDATE_AUTOMATIC) {
            $this->SetTimerInterval('UpdateCheck', 0);
            return;
        }
        $wait = min(86400, max(60, $this->GetNextCheckTime() - time()));
        $this->SetTimerInterval('UpdateCheck', $wait * 1000);
    }

    /**
     * Returns the values for the information tables in the form (delivery and update).
     *
     * @return array<string,string> Translated values by name of the form label
     */
    private function GetStatusInfo(): array
    {
        $active = $this->GetActiveAssets();
        $result = '-';
        $check = json_decode($this->ReadAttributeString('LastCheck'), true);
        if (is_array($check) && is_int($check['Time'] ?? null) && is_string($check['Text'] ?? null) && is_array($check['Args'] ?? null)) {
            $result = date('d.m.Y H:i', $check['Time']) . ' – ' . vsprintf($this->Translate($check['Text']), $check['Args']);
        }
        return [
            'InfoActive'     => $active['Version'] . ' (' . $this->Translate($active['Source']) . ')',
            'InfoBundled'    => $this->GetBundledVersion(),
            'InfoAddress'    => $this->GetHookPath(),
            'InfoUrl'        => $this->GetHookPath() . 'wwx.js?v=' . $this->HashAssets($active['Files']),
            'InfoLastResult' => $result,
        ];
    }

    /**
     * Checks whether the browser already has the given ETag (If-None-Match).
     *
     * @param string $etag ETag of the response
     *
     * @return bool True if the cached copy is still valid
     */
    private function MatchesETag(string $etag): bool
    {
        $header = (string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '');
        if ($header === '') {
            return false;
        }
        foreach (explode(',', $header) as $tag) {
            $tag = trim($tag);
            if ($tag === '*' || $tag === $etag || $tag === 'W/' . $etag) {
                return true;
            }
        }
        return false;
    }

    /**
     * Sends an HTTP error with a short plain text body.
     *
     * @param int    $code HTTP status code
     * @param string $text Status text
     *
     * @return void
     */
    private function SendError(int $code, string $text): void
    {
        http_response_code($code);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        echo $code . ' ' . $text;
    }
}
