<?php

declare(strict_types=1);

if (!defined('SCRIPTTYPE_IPSWORKFLOW')) {
    define('SCRIPTTYPE_IPSWORKFLOW', 2);
}

// Objekt-IDs: gültiger Bereich und Wert für „kein Objekt“ in Objekt-Auswahlfeldern (SelectObject, SelectVariable, …;
//   Vorgabe von Symcon, eine eigene Konstante gibt es nicht) – nicht 0 (Wurzel), nicht -1 („Objekt #-1 existiert nicht“)
if (defined('OBJECTID_INVALID') == false) {
    define('OBJECTID_INVALID', 1);
}
if (defined('OBJECTID_MIN') == false) {
    define('OBJECTID_MIN', 10000);
}
if (defined('OBJECTID_MAX') == false) {
    define('OBJECTID_MAX', 59999);
}

trait StubsCommonLib
{
    protected function SetValue(string $ident, mixed $value): bool
    {
        @$varID = $this->GetIDForIdent($ident);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'missing variable ' . $ident, 0);
            return false;
        }

        @$ret = parent::SetValue($ident, $value);
        if ($ret == false) {
            $this->SendDebug(__FUNCTION__, 'mismatch of value "' . $value . '" for variable ' . $ident, 0);
            return false;
        }
        return true;
    }

    private function SaveValue(string $ident, $value, bool &$IsChanged)
    {
        @$varID = $this->GetIDForIdent($ident);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'missing variable ' . $ident, 0);
            return;
        }

        if (parent::GetValue($ident) != $value) {
            $IsChanged = true;
        }

        @$ret = parent::SetValue($ident, $value);
        if ($ret == false) {
            $this->SendDebug(__FUNCTION__, 'mismatch of value "' . $value . '" for variable ' . $ident, 0);
            return;
        }
    }

    protected function GetValue(string $ident): mixed
    {
        @$varID = $this->GetIDForIdent($ident);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'missing variable ' . $ident, 0);
            return false;
        }

        $ret = parent::GetValue($ident);
        return $ret;
    }

    protected function GetValueFormatted($ident)
    {
        @$varID = $this->GetIDForIdent($ident);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'missing variable ' . $ident, 0);
            return false;
        }

        $ret = GetValueFormatted($varID);
        return $ret;
    }

    private function CreateVarProfile(string $ident, int $varType, string $suffix, float $min, float $max, float $stepSize, int $digits, string $icon, ?array $associations = null, ?bool $doReinstall = false)
    {
        if ($doReinstall && IPS_VariableProfileExists($ident)) {
            IPS_DeleteVariableProfile($ident);
        }
        if (!IPS_VariableProfileExists($ident)) {
            IPS_CreateVariableProfile($ident, $varType);
            IPS_SetVariableProfileText($ident, '', $suffix);
            if (in_array($varType, [VARIABLETYPE_INTEGER, VARIABLETYPE_FLOAT])) {
                IPS_SetVariableProfileValues($ident, $min, $max, $stepSize);
                IPS_SetVariableProfileDigits($ident, $digits);
            }
            IPS_SetVariableProfileIcon($ident, $icon);
            if ($associations != null) {
                foreach ($associations as $a) {
                    $w = isset($a['Wert']) ? $a['Wert'] : '';
                    $n = isset($a['Name']) ? $a['Name'] : '';
                    $i = isset($a['Icon']) ? $a['Icon'] : '';
                    $f = isset($a['Farbe']) ? $a['Farbe'] : 0;
                    IPS_SetVariableProfileAssociation($ident, $w, $n, $i, $f);
                }
            }
        }
    }

    private function CheckVarProfile4Value(string $ident, $value)
    {
        $name = false;
        if (IPS_VariableProfileExists($ident)) {
            $VarProfil = IPS_GetVariableProfile($ident);
            $Associations = $VarProfil['Associations'];
            foreach ($Associations as $Association) {
                if ($value == $Association['Value']) {
                    $name = $Association['Name'];
                    break;
                }
            }
        } elseif (method_exists($this, 'ModuleVarProfile')) {
            // Profil nicht angelegt (z. B. bei Darstellungen): Definition des Moduls verwenden
            $def = $this->ModuleVarProfile($ident);
            if (is_array($def)) {
                foreach ((array) ($def['associations'] ?? []) as $a) {
                    if ($value == ($a['Wert'] ?? null)) {
                        $name = $a['Name'] ?? false;
                        break;
                    }
                }
            }
        }
        return $name;
    }

    // inspired by Nall-chan
    //   https://github.com/Nall-chan/IPSSqueezeBox/blob/6bbdccc23a0de51bb3fbc114cefc3acf23c27a14/libs/SqueezeBoxTraits.php
    public function __get(string $ident)
    {
        $n = strpos($ident, 'Multi_');
        if (strpos($ident, 'Multi_') === 0) {
            $curCount = $this->GetBuffer('BufferCount_' . $ident);
            if ($curCount == false) {
                $curCount = 0;
            }
            $data = '';
            for ($i = 0; $i < $curCount; $i++) {
                $data .= $this->GetBuffer('BufferPart' . $i . '_' . $ident);
            }
        } else {
            $data = $this->GetBuffer($ident);
        }
        return unserialize($data);
    }

    public function __set(string $ident, string $value)
    {
        $data = serialize($value);
        $n = strpos($ident, 'Multi_');
        if (strpos($ident, 'Multi_') === 0) {
            $oldCount = $this->GetBuffer('BufferCount_' . $ident);
            if ($oldCount == false) {
                $oldCount = 0;
            }
            $parts = str_split($data, 8000);
            $newCount = count($parts);
            $this->SetBuffer('BufferCount_' . $ident, $newCount);
            for ($i = 0; $i < $newCount; $i++) {
                $this->SetBuffer('BufferPart' . $i . '_' . $ident, $parts[$i]);
            }
            for ($i = $newCount; $i < $oldCount; $i++) {
                $this->SetBuffer('BufferPart' . $i . '_' . $ident, '');
            }
        } else {
            $this->SetBuffer($ident, $data);
        }
    }

    private function SetMultiBuffer(string $ident, string $value)
    {
        $this->{'Multi_' . $ident} = $value;
    }

    private function GetMultiBuffer(string $ident)
    {
        $value = $this->{'Multi_' . $ident};
        return $value;
    }

    private function MaintainMedia(string $ident, string $name, int $mediatyp, string $extension, bool $cached, int $position, bool $keep)
    {
        @$mediaID = $this->GetIDForIdent($ident);
        if ($keep == false) {
            if ($mediaID != false) {
                if (IPS_DeleteMedia($mediaID, true) == false) {
                    $this->SendDebug(__FUNCTION__, 'unable to delete media object ' . $ident, 0);
                    return;
                }
            }
        } else {
            $filename = 'media' . DIRECTORY_SEPARATOR . $this->InstanceID . '-' . $ident . $extension;
            if ($mediaID == false) {
                @$mediaID = IPS_GetMediaIDByFile($filename);
                if ($mediaID != false) {
                    IPS_SetIdent($mediaID, $ident);
                }
            }
            if ($mediaID == false) {
                $mediaID = IPS_CreateMedia($mediatyp);
                if ($mediaID == false) {
                    $this->SendDebug(__FUNCTION__, 'unable to create media object ' . $ident, 0);
                    return;
                }
                IPS_SetParent($mediaID, $this->InstanceID);
                IPS_SetIdent($mediaID, $ident);
                IPS_SetMediaFile($mediaID, $filename, false);
                IPS_SetName($mediaID, $name);
                IPS_SetPosition($mediaID, $position);
                if (IPS_GetMedia($mediaID)['MediaIsAvailable'] == false) {
                    IPS_SetMediaContent($mediaID, '');
                }
            }
            IPS_SetMediaCached($mediaID, $cached);
        }
    }

    private function SetMediaContent(string $ident, string $content)
    {
        @$mediaID = $this->GetIDForIdent($ident);
        if ($mediaID == false) {
            $this->SendDebug(__FUNCTION__, 'missing media object ' . $ident, 0);
            return;
        }

        $data = $content !== false ? base64_encode($content) : '';
        IPS_SetMediaContent($mediaID, $data);
        IPS_SendMediaEvent($mediaID);
    }

    private function GetMediaContent(string $ident)
    {
        @$mediaID = $this->GetIDForIdent($ident);
        if ($mediaID == false) {
            $this->SendDebug(__FUNCTION__, 'missing media object ' . $ident, 0);
            return false;
        }

        $data = @IPS_GetMediaContent($mediaID);
        $content = $data !== false ? base64_decode($data) : false;
        return $content;
    }

    // true, wenn der Hook $ident einem anderen Objekt zugeordnet ist (Eintrag der WebHook Control oder nativer Hook);
    //   nicht feststellbar (HookOwner() = -1) gilt als frei
    private function HookIsUsed(string $ident)
    {
        $owner = $this->HookOwner($ident);
        $used = $owner > 0 && $owner != $this->InstanceID;
        $this->SendDebug(__FUNCTION__, 'ident=' . $ident . ', used=' . $this->bool2str($used), 0);
        return $used;
    }

    // Objekt, dem der Hook $ident zugeordnet ist: zuerst die Einträge der WebHook Control (haben Vorrang), dann die nativen
    // Hooks (Liste "InternalHooks" im Formular der WebHook Control, nicht dokumentiert, vorhanden ab Symcon 9.1);
    // 0 = nicht registriert, -1 = nicht feststellbar
    private function HookOwner(string $ident): int
    {
        $owner = -1;
        $path = $this->HookPath($ident);
        $ids = (array) IPS_GetInstanceListByModuleID('{015A6EB8-D6E5-4B93-B496-0D3F77AE9FE1}'); // WebHook Control
        if (count($ids) > 0) {
            $hooks = @json_decode((string) IPS_GetProperty($ids[0], 'Hooks'), true);
            if (is_array($hooks)) {
                foreach ($hooks as $hook) {
                    if ($this->HookPath((string) ($hook['Hook'] ?? '')) == $path) {
                        $owner = (int) ($hook['TargetID'] ?? 0);
                        break;
                    }
                }
            }
            if ($owner == -1) {
                $form = @json_decode((string) IPS_GetConfigurationForm($ids[0]), true);
                if ($form != false) {
                    foreach ((array) ($form['actions'] ?? []) as $item) {
                        if (($item['name'] ?? '') == 'InternalHooks' && isset($item['values']) && is_array($item['values'])) {
                            $owner = 0;
                            foreach ($item['values'] as $hook) {
                                if ($this->HookPath((string) ($hook['Hook'] ?? '')) == $path) {
                                    $owner = (int) ($hook['TargetID'] ?? 0);
                                    break;
                                }
                            }
                            break;
                        }
                    }
                }
            }
        }
        $this->SendDebug(__FUNCTION__, 'ident=' . $ident . ', owner=' . $owner, 0);
        return $owner;
    }

    // Hinweis für das Formular, wenn der Hook $ident nicht dieser Instanz zugeordnet ist; '' = in Ordnung oder nicht feststellbar
    private function HookOwnerHint(string $ident): string
    {
        $owner = $this->HookOwner($ident);
        if ($owner == -1 || $owner == $this->InstanceID) {
            return '';
        }
        $hook = '/hook/' . $this->HookPath($ident);
        if ($owner == 0) {
            return $this->TranslateFormat('Webhook {$hook} is not registered', ['{$hook}' => $hook]);
        }
        $object = IPS_ObjectExists($owner) ? IPS_GetName($owner) . ' (' . $owner . ')' : (string) $owner;
        return $this->TranslateFormat('Webhook {$hook} is assigned to {$object}, not to this instance', ['{$hook}' => $hook, '{$object}' => $object]);
    }

    // Einträge der WebHook Control (aus der Zeit vor IPSModuleStrict) aufräumen: ein Eintrag hat Vorrang vor dem
    //   nativen Hook gleicher Adresse und bleibt beim Modul-Update stehen
    private function RemoveWebHookControlEntry(string $ident)
    {
        $this->SendDebug(__FUNCTION__, 'ident=' . $ident, 0);
        $ids = (array) IPS_GetInstanceListByModuleID('{015A6EB8-D6E5-4B93-B496-0D3F77AE9FE1}'); // WebHook Control
        if (count($ids) > 0) {
            $hooks = json_decode(IPS_GetProperty($ids[0], 'Hooks'), true);
            $changed = false;
            foreach ($hooks as $index => $hook) {
                if ($this->HookPath($hook['Hook']) == $this->HookPath($ident)) {
                    if ($hook['TargetID'] != $this->InstanceID) {
                        $this->SendDebug(__FUNCTION__, 'ignore hook with foreign TargetID ' . $hook['TargetID'], 0);
                    } else {
                        $this->SendDebug(__FUNCTION__, 'delete hook with correct TargetID ' . $this->InstanceID, 0);
                        array_splice($hooks, $index, 1);
                        $changed = true;
                        break;
                    }
                }
            }
            if ($changed) {
                IPS_SetProperty($ids[0], 'Hooks', json_encode($hooks));
                IPS_ApplyChanges($ids[0]);
            }
        }
    }

    // aus Destroy(): die Instanz ist dann schon gelöscht, SendDebug() ergäbe "InstanceInterface is not available"
    private function CleanupWebHookControlEntries()
    {
        $ids = (array) IPS_GetInstanceListByModuleID('{015A6EB8-D6E5-4B93-B496-0D3F77AE9FE1}'); // WebHook Control
        if (count($ids) > 0) {
            $hooks = json_decode(IPS_GetProperty($ids[0], 'Hooks'), true);
            $new_hooks = [];
            $changed = false;
            foreach ($hooks as $index => $hook) {
                if ($hook['TargetID'] == $this->InstanceID) {
                    $changed = true;
                } else {
                    $new_hooks[] = $hook;
                }
            }
            if ($changed) {
                IPS_SetProperty($ids[0], 'Hooks', json_encode($new_hooks));
                IPS_ApplyChanges($ids[0]);
            }
        }
    }

    // Hook-Adresse ohne führendes "/hook/" (Form für die nativen Funktionen); auch zum Vergleich von Einträgen der
    //   WebHook Control, die dort je nach Herkunft mit oder ohne "/hook/" stehen
    private function HookPath(string $ident)
    {
        return preg_replace('#^/?hook/#', '', $ident);
    }

    // nativer, flüchtiger Hook (in Create()/ApplyChanges() registrieren); ein Eintrag in der WebHook Control hat Vorrang → vorher entfernen
    private function CommonRegisterHook(string $ident)
    {
        $this->RemoveWebHookControlEntry($ident);
        $path = $this->HookPath($ident);
        $ret = parent::RegisterHook($path);
        $this->SendDebug(__FUNCTION__, 'native hook ' . $path . ' => ' . $this->bool2str($ret), 0);
        return $ret;
    }

    private function CommonUnregisterHook(string $ident)
    {
        $this->RemoveWebHookControlEntry($ident);
        $path = $this->HookPath($ident);
        $ret = parent::UnregisterHook($path);
        $this->SendDebug(__FUNCTION__, 'native hook ' . $path . ' => ' . $this->bool2str($ret), 0);
        return $ret;
    }

    // in Destroy(): native Hooks entfernt Symcon selbst, hier nur noch Einträge der WebHook Control
    private function CommonCleanupHook()
    {
        $this->CleanupWebHookControlEntries();
    }

    // Hook der Instanz pflegen (in ApplyChanges() bzw. bei KR_READY): $ident registrieren bzw. mit $ident = '' abmelden.
    //   Ein zuvor hierüber registrierter, inzwischen anderer Hook wird abgemeldet (laut Symcon-Doku zu UnregisterHook nötig,
    //   wenn sich der Hook zur Laufzeit ändert). Abgemeldet wird nur, was (noch) dieser Instanz gehört.
    //   Die Adresse steht im Buffer "RegisteredHook": flüchtig wie der native Hook (beide sind nach Neustart von Symcon
    //   und nach einem Modul-Reload weg, getestet 01.01.2027).
    private function CommonMaintainHook(string $ident): bool
    {
        $old = $this->GetBuffer('RegisteredHook');
        $path = $ident != '' ? $this->HookPath($ident) : '';
        if ($old != '' && $old != $path) {
            $owner = $this->HookOwner($old);
            if ($owner == $this->InstanceID || $owner == -1) {
                $this->CommonUnregisterHook($old);
            } else {
                $this->SendDebug(__FUNCTION__, 'previous hook ' . $old . ' is not owned by this instance (owner=' . $owner . '), not unregistered', 0);
            }
        }
        $ret = true;
        if ($path != '') {
            $ret = $this->CommonRegisterHook($path);
        }
        $this->SetBuffer('RegisteredHook', $ret ? $path : '');
        return $ret;
    }

    private function GetMimeType(string $extension)
    {
        $lines = file(IPS_GetKernelDirEx() . 'mime.types');
        foreach ($lines as $line) {
            $type = explode("\t", $line, 2);
            if (count($type) == 2) {
                $types = explode(' ', trim($type[1]));
                foreach ($types as $ext) {
                    if ($ext == $extension) {
                        return $type[0];
                    }
                }
            }
        }
        return 'text/plain';
    }

    private function GetUserDir(bool $absolute_path)
    {
        $dir = $absolute_path ? IPS_GetKernelDir() : '';
        if (IPS_GetKernelVersion() < 7.0) {
            $dir .= 'webfront' . DIRECTORY_SEPARATOR;
        }
        $dir .= 'user' . DIRECTORY_SEPARATOR;
        return $dir;
    }

    private function GetSkinsDir(bool $absolute_path)
    {
        $dir = $absolute_path ? IPS_GetKernelDir() : '';
        if (IPS_GetKernelVersion() < 7.0) {
            $dir .= 'webfront' . DIRECTORY_SEPARATOR;
        }
        $dir .= 'skins' . DIRECTORY_SEPARATOR;
        return $dir;
    }

    // Einträge der WebOAuth Control (aus der Zeit vor IPSModuleStrict) aufräumen, wie bei den Hooks
    private function RemoveWebOAuthControlEntry(string $ident)
    {
        $this->SendDebug(__FUNCTION__, 'ident=' . $ident, 0);
        $ids = (array) IPS_GetInstanceListByModuleID('{F99BF07D-CECA-438B-A497-E4B55F139D37}'); // WebOAuth Control
        if (count($ids) > 0) {
            $clientIDs = json_decode(IPS_GetProperty($ids[0], 'ClientIDs'), true);
            $changed = false;
            foreach ($clientIDs as $index => $clientID) {
                if ($clientID['ClientID'] == $ident) {
                    if ($clientID['TargetID'] != $this->InstanceID) {
                        $this->SendDebug(__FUNCTION__, 'ignore clientID with foreign TargetID ' . $clientID['TargetID'], 0);
                    } else {
                        $this->SendDebug(__FUNCTION__, 'delete clientID with correct TargetID ' . $this->InstanceID, 0);
                        array_splice($clientIDs, $index, 1);
                        $changed = true;
                        break;
                    }
                }
            }
            if ($changed) {
                IPS_SetProperty($ids[0], 'ClientIDs', json_encode($clientIDs));
                IPS_ApplyChanges($ids[0]);
            }
        }
    }

    // aus Destroy(): ohne SendDebug() (s. CleanupWebHookControlEntries())
    private function CleanupWebOAuthControlEntries()
    {
        $ids = (array) IPS_GetInstanceListByModuleID('{F99BF07D-CECA-438B-A497-E4B55F139D37}'); // WebOAuth Control
        if (count($ids) > 0) {
            $clientIDs = json_decode(IPS_GetProperty($ids[0], 'ClientIDs'), true);
            $new_clientIDs = [];
            $changed = false;
            foreach ($clientIDs as $index => $clientID) {
                if ($clientID['TargetID'] == $this->InstanceID) {
                    $changed = true;
                } else {
                    $new_clientIDs[] = $clientID;
                }
            }
            if ($changed) {
                IPS_SetProperty($ids[0], 'ClientIDs', json_encode($new_clientIDs));
                IPS_ApplyChanges($ids[0]);
            }
        }
    }

    private function CommonRegisterOAuth(string $ident)
    {
        $this->RemoveWebOAuthControlEntry($ident);
        $ret = parent::RegisterOAuth($ident);
        $this->SendDebug(__FUNCTION__, 'native oauth ' . $ident . ' => ' . $this->bool2str($ret), 0);
        return $ret;
    }

    private function CommonUnregisterOAuth(string $ident)
    {
        $this->RemoveWebOAuthControlEntry($ident);
        $ret = parent::UnregisterOAuth($ident);
        $this->SendDebug(__FUNCTION__, 'native oauth ' . $ident . ' => ' . $this->bool2str($ret), 0);
        return $ret;
    }

    // in Destroy(): native OAuth-Handler entfernt Symcon selbst, hier nur noch Einträge der WebOAuth Control
    private function CommonCleanupOAuth()
    {
        $this->CleanupWebOAuthControlEntries();
    }

    // liefert den OAuth-state für den Login-Link (Parameter "state" der authorize-URL);
    // ein noch gültiger, unbenutzter state wird wiederverwendet, damit ein erneut aufgebautes
    // Formular einen bereits geöffneten Login-Link nicht ungültig macht
    private function GetOAuthState(int $lifetime = 3600)
    {
        $jstate = @json_decode($this->GetBuffer('OAuthState'), true);
        $state = $jstate['state'] ?? '';
        $tstamp = $jstate['tstamp'] ?? 0;
        if ($state == '' || $tstamp < time() - $lifetime) {
            $state = bin2hex(random_bytes(16));
            $tstamp = time();
            $this->SetBuffer('OAuthState', json_encode(['state' => $state, 'tstamp' => $tstamp]));
            $this->SendDebug(__FUNCTION__, 'new state, valid until ' . date('d.m.y H:i:s', $tstamp + $lifetime), 0);
        }
        return $state;
    }

    // prüft den state des OAuth-Callbacks (vor dem Abruf des Tokens). Der state wird hier nicht
    // verbraucht, weil ein Callback mehrfach eintreffen kann (z.B. zusätzlicher Abruf durch eine
    // Link-Vorschau des Browsers); nach erfolgreichem Abruf des Tokens ClearOAuthState() aufrufen,
    // dann wird ein erneut geladener alter Callback abgewiesen, ohne den Instanz-Status zu ändern
    private function CheckOAuthState(string $state, int $lifetime = 3600)
    {
        $jstate = @json_decode($this->GetBuffer('OAuthState'), true);
        $expected = $jstate['state'] ?? '';
        $tstamp = $jstate['tstamp'] ?? 0;
        if ($expected == '' || hash_equals($expected, $state) == false) {
            $this->SendDebug(__FUNCTION__, 'state mismatch (unknown or already used)', 0);
            $this->LogMessage('OAuth callback rejected: state is unknown or has already been used', KL_NOTIFY);
            return false;
        }
        if ($tstamp < time() - $lifetime) {
            $this->SendDebug(__FUNCTION__, 'state expired', 0);
            $this->LogMessage('OAuth callback rejected: state is expired', KL_NOTIFY);
            $this->SetBuffer('OAuthState', '');
            return false;
        }
        return true;
    }

    // verbraucht den OAuth-state nach erfolgreichem Login
    private function ClearOAuthState()
    {
        $this->SetBuffer('OAuthState', '');
    }

    // Datenfluss (SendDataToParent/ForwardData, SendDataToChildren/ReceiveData) unter IPSModuleStrict:
    //   die Felder "Buffer" und "Payload" sowie der Rückgabewert von ForwardData() sind immer HEX-kodiert –
    //   Symcon-I/Os (Socket, UDP, MQTT …) erwarten das, eigene Module halten sich der Einheitlichkeit halber daran.
    private static $DataFlowHexFields = ['Buffer', 'Payload'];

    private function IsHexString(string $s)
    {
        // kein regulärer Ausdruck: bei großen Datenpaketen bricht PCRE ab (JIT stack limit)
        $len = strlen($s);
        return $len % 2 == 0 && strspn($s, '0123456789abcdefABCDEF') == $len;
    }

    // Anfang eines Datenpakets für Debug-Ausgaben (kann groß sein und persönliche Daten enthalten)
    private function DataFlowDebugExcerpt(string $s, int $max = 256)
    {
        $len = strlen($s);
        return $len > $max ? substr($s, 0, $max) . '... (' . $len . ' bytes)' : $s;
    }

    // Datenpaket (Array) für SendDataToParent()/SendDataToChildren() kodieren
    private function DataFlowEncode(array $data)
    {
        foreach (self::$DataFlowHexFields as $fld) {
            if (isset($data[$fld]) && is_string($data[$fld])) {
                $data[$fld] = bin2hex($data[$fld]);
            }
        }
        return (string) json_encode($data);
    }

    // empfangenes Datenpaket (ReceiveData()/ForwardData()) dekodieren; false bei ungültigem JSON oder HEX
    private function DataFlowDecode(string $data)
    {
        $jdata = @json_decode($data, true);
        if (is_array($jdata) == false) {
            $this->SendDebug(__FUNCTION__, 'invalid json, data=' . $this->DataFlowDebugExcerpt($data), 0);
            return false;
        }
        foreach (self::$DataFlowHexFields as $fld) {
            if (isset($jdata[$fld]) && is_string($jdata[$fld])) {
                if ($this->IsHexString($jdata[$fld]) == false) {
                    $this->SendDebug(__FUNCTION__, 'field "' . $fld . '" is not hex-encoded, data=' . $this->DataFlowDebugExcerpt($data), 0);
                    return false;
                }
                $jdata[$fld] = (string) hex2bin($jdata[$fld]);
            }
        }
        return $jdata;
    }

    // Rückgabewert von ForwardData() kodieren
    private function DataFlowEncodeResult(string $result)
    {
        return bin2hex($result);
    }

    // Rückgabewert von SendDataToParent() dekodieren; false bleibt false (Fehler beim Senden), ebenso ungültiges HEX
    private function DataFlowDecodeResult($result)
    {
        if ($result === false || is_string($result) == false) {
            return $result;
        }
        if ($this->IsHexString($result) == false) {
            $this->SendDebug(__FUNCTION__, 'result is not hex-encoded, result=' . $this->DataFlowDebugExcerpt($result), 0);
            return false;
        }
        return (string) hex2bin($result);
    }

    // Datenpaket an den Parent senden; liefert den dekodierten Rückgabewert von ForwardData() bzw. false
    private function CommonSendDataToParent(array $data)
    {
        return $this->DataFlowDecodeResult(parent::SendDataToParent($this->DataFlowEncode($data)));
    }

    // Datenpaket an die Kinder senden
    private function CommonSendDataToChildren(array $data)
    {
        return parent::SendDataToChildren($this->DataFlowEncode($data));
    }

    private function AdjustAction(string $ident, bool $mode)
    {
        @$varID = $this->GetIDForIdent($ident);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'missing variable ' . $ident, 0);
            return false;
        }

        $v = IPS_GetVariable($varID);
        $oldmode = $v['VariableAction'] != 0;

        $this->SendDebug(__FUNCTION__, 'MaintainAction(' . $ident . ', ' . $this->bool2str($mode) . ')', 0);
        $this->MaintainAction($ident, $mode);

        // Darstellung passend zur Aktion (z. B. Aufzählung ↔ Wertanzeige), sofern die Variable per CommonMaintainVariable() gepflegt wird
        if ($this->UsePresentation()) {
            $profiles = $this->GetMaintainedVariableProfiles();
            if (isset($profiles[$ident])) {
                $this->RefreshVariablePresentation($ident, $profiles[$ident]);
            }
        }

        return $oldmode != $mode;
    }

    private function GetArrayElem($data, string $var, $dflt, ?bool &$fnd = null)
    {
        $ret = $data;
        if (is_array($data)) {
            $b = true;
            $vs = explode('.', $var);
            foreach ($vs as $v) {
                if (!isset($ret[$v])) {
                    $ret = $dflt;
                    $b = false;
                    break;
                }
                $ret = $ret[$v];
            }
        } else {
            $ret = $dflt;
            $b = false;
        }
        if (is_null($fnd) == false) {
            $fnd = $b;
        }
        return $ret;
    }

    private function bool2str(bool $bval)
    {
        if (is_bool($bval)) {
            return $bval ? 'true' : 'false';
        }
        return $bval;
    }

    private function seconds2duration(float $val)
    {
        $sec = (int) $val;
        $msec = ($val * 1000) % 1000;

        $duration = '';
        if ($sec >= 3600) {
            $duration .= sprintf('%dh', floor($sec / 3600));
            $sec = $sec % 3600;
        }
        if ($sec >= 60) {
            $duration .= sprintf('%dm', floor($sec / 60));
            $sec = $sec % 60;
        }
        if ($sec > 0) {
            $duration .= sprintf('%ds', (int) $sec);
            $sec = floor($sec);
        }
        if ($msec > 0) {
            $duration .= sprintf('%dms', $msec);
        }
        return $duration;
    }

    private function size2str(int $size)
    {
        if ($size < 0) {
            $s = '';
        } elseif ($size == 0) {
            $s = '0B';
        } else {
            $unit = ['B', 'K', 'M', 'G', 'T', 'P'];
            $s = @round($size / pow(1024, ($i = floor(log($size, 1024)))), 2) . ($i >= 0 && $i < count($unit) ? $unit[$i] : '');
        }

        return $s;
    }

    private function msec2str(int $msec)
    {
        if ($msec < 0) {
            $s = '';
        } elseif ($msec == 0) {
            $s = '0ms';
        } else {
            if ($msec >= 100000) {
                $s = number_format(($msec / 1000), 0) . 's';
            } elseif ($msec >= 10000) {
                $s = number_format(($msec / 1000), 1) . 's';
            } elseif ($msec >= 3000) {
                $s = number_format(($msec / 1000), 2) . 's';
            } elseif ($msec >= 1000) {
                $s = number_format(($msec / 1000), 3) . 's';
            } else {
                $s = sprintf('%dms', $msec);
            }
        }

        return $s;
    }

    private function bitmap2str(int $val, int $num)
    {
        $s = '';
        for ($i = $num - 1; $i >= 0; $i--) {
            $x = 1 << $i;
            $s .= ($val & $x) == $x ? '1' : '0';
        }
        return $s;
    }

    private function bit_set(int $val, int $bit)
    {
        return $val | (1 << $bit);
    }

    private function bit_clear(int $val, int $bit)
    {
        return $val & ~(1 << $bit);
    }

    private function bit_test(int $val, int $bit)
    {
        return ($val & (1 << $bit)) == (1 << $bit);
    }

    private function format_float(float $number, int $dec_points = -1)
    {
        if (is_numeric((float) $number)) {
            $nk = abs($number - floor($number));
            $n = strlen((string) floatval($nk));
            $d = ($n > 1) ? $n - 2 : 0;
            if ($dec_points == -1 || $dec_points > $d) {
                $dec_points = $d;
            }
            $result = number_format($number, $dec_points, '.', '');
        } else {
            $result = false;
        }
        return $result;
    }

    private function LimitOutput($str, ?int $maxLength = null)
    {
        $lim = IPS_GetOption('ScriptOutputBufferLimit');
        if (is_null($maxLength)) {
            $maxLength = intval($lim / 10);
        } elseif ($maxLength == 0) {
            $maxLength = $lim - 1024;
        } elseif ($maxLength < 0) {
            $maxLength = $lim - $maxLength;
        } elseif ($maxLength > $lim) {
            $maxLength = $lim;
        }

        if (is_array($str)) {
            $str = print_r($str, true);
        }

        $len = strlen($str);
        if ($len > $maxLength) {
            $s = '»[cut=' . $maxLength . '/' . $len . ']';
            $cutLen = $maxLength - strlen($s);
            $str = substr($str, 0, $cutLen) . $s;
        }
        return $str;
    }

    // Maskiert Geheimnisse in Texten für Debug-Ausgaben; ein Array wird (wie bei LimitOutput()) vorher mit print_r() umgewandelt.
    // Ist in der Instanz "Geheimnisse im Debug anzeigen" aktiv (SetUnmaskSecrets()), bleibt der Text unverändert.
    // - $secrets: bekannte Werte (z. B. API-Key, Token, Passwort); ersetzt werden auch die url- und json-kodierte Form.
    //   Damit lassen sich auch Werte ohne erkennbaren Feldnamen ausblenden (z. B. Token im URL-Pfad).
    // - unabhängig vom Wert werden Felder ersetzt, deren Name (Groß-/Kleinschreibung egal) einen dieser Teile enthält:
    //   token, secret, pass, pwd, api-key/api_key/apikey, access-key/accesskey, auth, cookie, csrf, appid, signature;
    //   weitere Namen (exakt) über $fields (z. B. "pin", "code").
    //   Erkannt werden:
    //   - JSON: "name": "wert" bzw. "name": 1234, auch JSON als String in JSON (\"name\": \"wert\")
    //   - urlencoded/Query/Freitext: name=wert (bis zu Leerzeichen, "&", "," oder Anführungszeichen)
    //   - Header: "Name: wert", nur bei Namen mit "-" (z. B. X-Api-Key, Set-Cookie), Authorization, Cookie oder aus $fields;
    //     ein Schema wie "Bearer" bleibt stehen
    //   - print_r(): [name] => wert
    //   - XML: <name>wert</name>
    private function MaskSecrets($str, array $secrets = [], array $fields = [])
    {
        $mask = '***';

        if (is_array($str)) {
            $str = print_r($str, true);
        }
        $str = (string) $str;

        if ($this->GetUnmaskSecretsUntil() > 0) {
            return $str;
        }

        foreach ($secrets as $secret) {
            $secret = (string) $secret;
            if (strlen($secret) < 4) {
                continue;
            }
            $variants = [
                $secret,
                rawurlencode($secret),
                urlencode($secret),
                substr((string) json_encode($secret), 1, -1),
                substr((string) json_encode($secret, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 1, -1),
            ];
            $str = str_replace(array_unique($variants), $mask, $str);
        }

        $extra = '';
        foreach ($fields as $field) {
            $extra .= '|' . preg_quote((string) $field, '/');
        }
        $names = '(?:[\w.-]*(?:token|secret|pass|pwd|api[_-]?key|access[_-]?key|auth|cookie|csrf|appid|signature)[\w.-]*' . $extra . ')';
        $header_names = '(?=(?:authorization|cookie|[\w.]*-[\w.-]*' . $extra . ')\s*:)' . $names;

        // JSON: "name": "wert" bzw. "name": 1234
        $str = (string) preg_replace('/("' . $names . '"\s*:\s*)(?:"(?:[^"\\\\]|\\\\.)*"|-?\d[\d.eE+-]*)/i', '${1}"' . $mask . '"', $str);
        // JSON als String in JSON: \"name\": \"wert\"
        $bs = '\\\\'; // ein Backslash im regulären Ausdruck
        $q = $bs . '"';
        $value = '(?:' . $bs . $bs . $q . '|' . $bs . $bs . $bs . $bs . '|' . $bs . '[^"' . $bs . ']|[^"' . $bs . '])*';
        $str = (string) preg_replace('/(' . $q . $names . $q . '\s*:\s*' . $q . ')' . $value . $q . '/i', '${1}' . $mask . '\\\\"', $str);
        // urlencoded, Query bzw. Freitext: name=wert
        $str = (string) preg_replace('/((?:^|[?&;,\s"\'(])' . $names . '=)[^&,\s"\']*/i', '${1}' . $mask, $str);
        // Header: Name: [Schema ]wert
        $str = (string) preg_replace('/((?:^|[\r\n"\'\[,>])\s*' . $header_names . '\s*:\s*(?:(?:Bearer|Basic|Digest|Token)\s+)?)[^\r\n"\']+/im', '${1}' . $mask, $str);
        // print_r(): [name] => wert
        //   nur Leerzeichen/Tab um "=>" (possessiv): sonst fällt die Ausnahme für "Array" durch Zurückgehen weg,
        //   und bei leerem Wert würde die nächste Zeile ersetzt
        $str = (string) preg_replace('/(\[' . $names . '\][ \t]*=>[ \t]*+)(?!Array[ \t]*$)[^\r\n]+/im', '${1}' . $mask, $str);
        // XML: <name>wert</name>
        $str = (string) preg_replace('/(<(' . $names . ')(?:\s[^>]*)?>)[^<]*(<\/\2\s*>)/i', '${1}' . $mask . '${3}', $str);

        return $str;
    }

    // Zeitpunkt, bis zu dem MaskSecrets() nicht maskiert (0 = maskiert); nur im Buffer, ein Neustart setzt es zurück
    private function GetUnmaskSecretsUntil()
    {
        $until = (int) $this->GetBuffer('UnmaskSecretsUntil');
        if ($until > 0 && $until <= time()) {
            $this->SetBuffer('UnmaskSecretsUntil', '');
            $this->SendDebug(__FUNCTION__, '*** secrets in debug are masked again (expired) ***', 0);
            $until = 0;
        }
        return $until;
    }

    // Geheimnisse im Debug für $hours Stunden unmaskiert ausgeben ($hours <= 0: wieder maskieren)
    private function SetUnmaskSecrets(int $hours)
    {
        if ($hours > 0) {
            $until = time() + $hours * 3600;
            $this->SetBuffer('UnmaskSecretsUntil', (string) $until);
            $msg = 'secrets in debug are UNMASKED until ' . date('d.m.Y H:i', $until);
            $this->SendDebug(__FUNCTION__, '*** ' . $msg . ' ***', 0);
            $this->LogMessage($msg, KL_MESSAGE);
        } else {
            $was = (int) $this->GetBuffer('UnmaskSecretsUntil');
            $this->SetBuffer('UnmaskSecretsUntil', '');
            if ($was > 0) {
                $msg = 'secrets in debug are masked again';
                $this->SendDebug(__FUNCTION__, '*** ' . $msg . ' ***', 0);
                $this->LogMessage($msg, KL_MESSAGE);
            }
        }
    }

    private function GetUnmaskSecretsStatusText()
    {
        $until = $this->GetUnmaskSecretsUntil();
        if ($until > 0) {
            return $this->TranslateFormat('Secrets are shown unmasked in debug until {$until}', ['{$until}' => date('d.m.Y H:i', $until)]);
        }
        return $this->Translate('Secrets are masked in debug');
    }

    private function GetUnmaskSecretsHintText()
    {
        if ($this->GetUnmaskSecretsUntil() > 0) {
            return $this->Translate('Attention: the debug may contain information that is private and/or secret.');
        }
        return $this->Translate('Note: typical secrets are replaced by placeholders in the debug; complete anonymisation cannot be guaranteed.');
    }

    // Formular-Elemente zu MaskSecrets(): Zustand, Hinweis und nur die gerade sinnvolle Schaltfläche
    private function GetUnmaskSecretsFormItems()
    {
        $unmasked = $this->GetUnmaskSecretsUntil() > 0;
        $items = [
            [
                'type'    => 'Label',
                'name'    => 'UnmaskSecrets_status',
                'caption' => $this->GetUnmaskSecretsStatusText(),
            ],
            [
                'type'    => 'Label',
                'name'    => 'UnmaskSecrets_hint',
                'italic'  => true,
                'caption' => $this->GetUnmaskSecretsHintText(),
            ],
            [
                'type'    => 'RowLayout',
                'name'    => 'UnmaskSecrets_show',
                'visible' => $unmasked == false,
                'items'   => [
                    [
                        'type'    => 'NumberSpinner',
                        'name'    => 'UnmaskSecrets_hours',
                        'minimum' => 1,
                        'maximum' => 72,
                        'suffix'  => 'h',
                        'value'   => 1,
                        'width'   => '50px',
                        'caption' => 'Duration',
                    ],
                    [
                        'type'    => 'Button',
                        'caption' => 'Show secrets in debug',
                        'onClick' => 'IPS_RequestAction($id, "UnmaskSecrets", $UnmaskSecrets_hours);',
                    ],
                ],
            ],
            [
                'type'    => 'Button',
                'name'    => 'UnmaskSecrets_mask',
                'visible' => $unmasked,
                'caption' => 'Mask secrets again',
                'onClick' => 'IPS_RequestAction($id, "UnmaskSecrets", 0);',
            ],
        ];
        return $items;
    }

    private function UpdateUnmaskSecretsFormItems()
    {
        $unmasked = $this->GetUnmaskSecretsUntil() > 0;
        $this->UpdateFormField('UnmaskSecrets_status', 'caption', $this->GetUnmaskSecretsStatusText());
        $this->UpdateFormField('UnmaskSecrets_hint', 'caption', $this->GetUnmaskSecretsHintText());
        $this->UpdateFormField('UnmaskSecrets_show', 'visible', $unmasked == false);
        $this->UpdateFormField('UnmaskSecrets_mask', 'visible', $unmasked);
    }

    private function HttpCode2Text(int $code)
    {
        $code2text = [
            // 1xx – information
            100 => 'continue',
            101 => 'switching protocols',
            102 => 'processing',
            103 => 'early hints',
            // 2xx – success
            200 => 'ok',
            201 => 'created',
            202 => 'accepted',
            203 => 'non-authoritative information',
            204 => 'no content',
            205 => 'reset content',
            206 => 'partial content',
            207 => 'multi-status',
            208 => 'already reported',
            226 => 'im used',
            // 3xx – redirection
            300 => 'multiple choices',
            301 => 'moved permanently',
            302 => 'found (moved temporarily)',
            303 => 'see other',
            304 => 'not modified',
            305 => 'use proxy',
            306 => '(reserviert)',
            307 => 'temporary redirect',
            308 => 'permanent redirect',
            // 4xx - client error
            400 => 'bad request',
            401 => 'unauthorized',
            402 => 'payment required',
            403 => 'forbidden',
            404 => 'not found',
            405 => 'method not allowed',
            406 => 'not acceptable',
            407 => 'proxy authentication required',
            408 => 'request timeout',
            409 => 'conflict',
            410 => 'gone',
            411 => 'length required',
            412 => 'precondition failed',
            413 => 'payload too large',
            414 => 'uri too long',
            415 => 'unsupported media type',
            416 => 'range not satisfiable',
            417 => 'expectation failed',
            418 => 'i’m a teapot',
            420 => 'policy not fulfilled',
            421 => 'misdirected request',
            422 => 'unprocessable entity',
            423 => 'locked',
            424 => 'failed dependency',
            425 => 'too early',
            426 => 'upgrade required',
            428 => 'precondition required',
            429 => 'too many requests',
            431 => 'request header fields too large',
            444 => 'no response',
            449 => 'the request should be retried after doing the appropriate action',
            451 => 'unavailable for legal reasons',
            499 => 'client closed request',
            // 5xx - server error
            500 => 'internal server error',
            501 => 'not implemented',
            502 => 'bad gateway',
            503 => 'service unavailable',
            504 => 'gateway timeout',
            505 => 'http version not supported',
            506 => 'variant also negotiates',
            507 => 'insufficient storage',
            508 => 'loop detected',
            509 => 'bandwidth limit exceeded',
            510 => 'not extended',
            511 => 'network authentication required',
            599 => 'network connect timeout error',
        ];

        $result = isset($code2text[$code]) ? $code2text[$code] : 'unknown error';
        return $result;
    }

    private $translationCache = '';

    // GetLoggingDebugFormElements() hat die Schaltflächen „Modul-Informationen“/„Ressourcenverbrauch“ schon geliefert
    private $informationFormItemDone = false;

    private function GetTranslations()
    {
        $translations = $this->translationCache;
        if ($translations == '') {
            $translations = [];
            foreach (['/../libs/CommonStubs/', '/../libs/', '/'] as $subdir) {
                $m = '';
                $filename = $this->ModuleDir . $subdir . 'translation.json';
                if (file_exists($filename)) {
                    $s = file_get_contents($filename);
                    if ($s != false) {
                        $j = json_decode($s, true);
                        if (is_array($j)) {
                            if (isset($j['translations'])) {
                                $translations = array_replace_recursive($translations, $j['translations']);
                            } else {
                                $m .= 'invalid format';
                            }
                        } else {
                            $m .= 'unable to decode json';
                        }
                    } else {
                        $m .= 'empty';
                    }
                } else {
                    $m .= 'not found';
                }
                if ($m != '') {
                    $this->SendDebug(__FUNCTION__, 'filename=' . $filename . ' - ' . $m, 0);
                }
            }
            // $this->SendDebug(__FUNCTION__, 'translations=' . print_r($translations, true), 0);
            $this->translationCache = $translations;
        }
        return $translations;
    }

    private function GetTranslationInfo()
    {
        if (IPS_GetKernelVersion() >= 6.1) {
            $lang = IPS_GetSystemLanguage();
        } else {
            $lang = isset($_ENV['LANG']) ? $_ENV['LANG'] : '';
            if (preg_match('/([^\.]*)\..*/', $lang, $r)) {
                $lang = $r[1];
            }
        }
        $code = explode('_', $lang)[0];

        $translations = $this->GetTranslations();
        if ($translations != false) {
            $s = 'missing';
            if (isset($translations[$lang])) {
                $s = $lang;
            } else {
                if (isset($translations[$code])) {
                    $s = $code;
                } elseif ($code == 'en') {
                    $s = 'not required';
                }
            }
        } else {
            $s = 'corrupt';
        }
        return $s . ' (lang=' . $lang . ')';
        return $s;
    }

    public function Translate(string $text): string
    {
        if ($text == '') {
            return $text;
        }

        $b = false;
        $translations = $this->GetTranslations();
        if ($translations != false) {
            if (IPS_GetKernelVersion() >= 6.1) {
                $lang = IPS_GetSystemLanguage();
            } else {
                $lang = isset($_ENV['LANG']) ? $_ENV['LANG'] : '';
                if (preg_match('/([^\.]*)\..*/', $lang, $r)) {
                    $lang = $r[1];
                }
            }
            if (isset($translations[$lang][$text])) {
                $text = $translations[$lang][$text];
                $b = true;
            } else {
                $code = explode('_', $lang)[0];
                if (isset($translations[$code][$text])) {
                    $text = $translations[$code][$text];
                    $b = true;
                } elseif ($code == 'en') {
                    $b = true;
                }
            }
        }
        if ($b == false) {
            $this->SendDebug(__FUNCTION__, 'unable to translate "' . $text . '"', 0);
        }
        return $text;
    }

    private function TranslateFormat(string $text, ?array $vars = null)
    {
        $s = $this->Translate($text);
        if ($vars != null) {
            $s = strtr($s, $vars);
        }
        return $s;
    }

    private function GetSystemLocation()
    {
        $ids = (array) IPS_GetInstanceListByModuleID('{45E97A63-F870-408A-B259-2933F7EABF74}'); // Location Control
        if (count($ids) > 0) {
            if (IPS_GetKernelVersion() < 5.0) {
                $location = [
                    'latitude'  => IPS_GetProperty($ids[0], 'Latitude'),
                    'longitude' => IPS_GetProperty($ids[0], 'Longitude'),
                ];
            } else {
                $location = json_decode(IPS_GetProperty($ids[0], 'Location'), true);
            }
        } else {
            $location = [
                'latitude'  => 0,
                'longitude' => 0,
            ];
        }
        return $location;
    }

    private function GetConfiguratorLocation(int $catID)
    {
        $tree_position = [];
        if ($catID > 0 && IPS_CategoryExists($catID)) {
            $tree_position[] = IPS_GetName($catID);
            $parID = IPS_GetObject($catID)['ParentID'];
            while ($parID > 0) {
                $tree_position[] = IPS_GetName($parID);
                $parID = IPS_GetObject($parID)['ParentID'];
            }
            $tree_position = array_reverse($tree_position);
        }
        return $tree_position;
    }

    public function GetConfigurationForm(): string
    {
        $formElements = $this->GetFormElements();
        $formActions = $this->GetFormActions();
        $formStatus = $this->GetFormStatus();
        $translations = $this->GetTranslations();

        $jform = [
            'elements'     => $formElements,
            'actions'      => $formActions,
            'status'       => $formStatus,
            'translations' => $translations,
        ];
        $form = (string) json_encode($jform);
        if ($form == '') {
            $this->SendDebug(__FUNCTION__, 'json_error=' . json_last_error_msg(), 0);
            $this->SendDebug(__FUNCTION__, '=> elements=' . print_r($formElements, true), 0);
            $this->SendDebug(__FUNCTION__, '=> actions=' . print_r($formActions, true), 0);
            $this->SendDebug(__FUNCTION__, '=> status=' . print_r($formStatus, true), 0);
            $this->SendDebug(__FUNCTION__, '=> translations=' . print_r($translations, true), 0);
        }
        return $form;
    }

    private function GetConnectUrl()
    {
        $ids = (array) IPS_GetInstanceListByModuleID('{9486D575-BE8C-4ED8-B5B5-20930E26DE6F}'); // Connect Control
        if (count($ids) > 0) {
            return CC_GetConnectURL($ids[0]);
        }
        return '';
    }

    private function GetConnectStatus()
    {
        $ids = (array) IPS_GetInstanceListByModuleID('{9486D575-BE8C-4ED8-B5B5-20930E26DE6F}'); // Connect Control
        if (count($ids) > 0) {
            return IPS_GetInstance($ids[0])['InstanceStatus'];
        }
        return IS_EBASE;
    }

    private function GetConnectStatusText()
    {
        if ($this->GetConnectStatus() != IS_ACTIVE) {
            $s = 'Error: Symcon Connect is not active!';
        } else {
            $s = 'Status: Symcon Connect is OK!';
        }
        return $s;
    }

    private function GetConnectionID()
    {
        $inst = IPS_GetInstance($this->InstanceID);
        $cID = $inst['ConnectionID'];

        return $cID;
    }

    private function GetStatusText()
    {
        $txt = false;
        $status = $this->GetStatus();
        $formStatus = $this->GetFormStatus();
        foreach ($formStatus as $item) {
            if ($item['code'] == $status) {
                $txt = $item['caption'];
                break;
            }
        }

        return $txt;
    }

    private function GetModuleInfo(int $instID)
    {
        $obj = IPS_GetObject($instID);
        $inst = IPS_GetInstance($instID);
        $mod = IPS_GetModule($inst['ModuleInfo']['ModuleID']);
        $lib = IPS_GetLibrary($mod['LibraryID']);

        $info = [
            'ModuleName'  => $mod['ModuleName'],
            'ModuleID'    => $mod['ModuleID'],
            'LibraryName' => $lib['Name'],
            'LibraryID'   => $lib['LibraryID'],
            'Version'     => $lib['Version'],
            'Build'       => $lib['Build'],
            'Date'        => $lib['Date'],
        ];

        $scIDs = (array) IPS_GetInstanceListByModuleID('{F45B5D1F-56AE-4C61-9AB2-C87C63149EC3}'); // Store Control
        if (count($scIDs) > 0) {
            $scList = SC_GetModuleInfoList($scIDs[0]);
            foreach ($scList as $sc) {
                if ($sc['LibraryID'] == $lib['LibraryID']) {
                    $info['Source'] = 'ModuleStore';
                    switch ($sc['Channel']) {
                        case 1:
                            $info['Channel'] = 'Beta';
                            break;
                        case 2:
                            $info['Channel'] = 'Testing';
                            break;
                        default:
                            $info['Channel'] = 'Stable';
                            break;
                    }
                    break;
                }
            }
        }
        $mcIDs = (array) IPS_GetInstanceListByModuleID('{B8A5067A-AFC2-3798-FEDC-BCD02A45615E}'); // Module Control
        if (count($mcIDs) > 0) {
            $mcList = MC_GetModuleList($mcIDs[0]);
            foreach ($mcList as $mc) {
                @$g = MC_GetModule($mcIDs[0], $mc);
                if ($g == false) {
                    continue;
                }
                if ($g['LibraryID'] == $lib['LibraryID']) {
                    @$r = MC_GetModuleRepositoryInfo($mcIDs[0], $mc);
                    if ($r == false) {
                        continue;
                    }
                    $info['Source'] = 'Git';
                    $info['Branch'] = $r['ModuleBranch'];
                    break;
                }
            }
        }
        return $info;
    }

    // Angaben zu Modul, Library, Quelle und System: Text für das Formular, dazu zwei kompakte Zeilen im Debug
    private function InstanceInfo(int $instID)
    {
        $inst = IPS_GetInstance($instID);
        $mod = IPS_GetModule($inst['ModuleInfo']['ModuleID']);
        $lib = IPS_GetLibrary($mod['LibraryID']);

        $s = '';
        $m = [];

        $s .= 'Modul "' . $mod['ModuleName'] . '"' . PHP_EOL;
        $s .= '  GUID: ' . $mod['ModuleID'] . PHP_EOL;
        $m[] = 'module=' . $mod['ModuleName'];

        $s .= PHP_EOL;

        $s .= 'Library "' . $lib['Name'] . '"' . PHP_EOL;
        $s .= '  GUID: ' . $lib['LibraryID'] . PHP_EOL;
        $s .= '  Version: ' . $lib['Version'] . PHP_EOL;
        $v = $lib['Version'];
        if ($lib['Build'] > 0) {
            $s .= '  Build: ' . $lib['Build'] . PHP_EOL;
            $v .= ' #' . $lib['Build'];
        }
        $ts = $lib['Date'];
        $d = $ts > 0 ? date('d.m.Y H:i:s', $ts) : '';
        $s .= '  Date: ' . $d . PHP_EOL;
        if ($d != '') {
            $v .= ' @ ' . $d;
        }
        $m[] = 'version=' . $v;

        $src = [];
        $msrc = [];
        $scIDs = (array) IPS_GetInstanceListByModuleID('{F45B5D1F-56AE-4C61-9AB2-C87C63149EC3}'); // Store Control
        if (count($scIDs) > 0) {
            $scList = SC_GetModuleInfoList($scIDs[0]);
            foreach ($scList as $sc) {
                if ($sc['LibraryID'] == $lib['LibraryID']) {
                    switch ($sc['Channel']) {
                        case 1:
                            $c = 'ModuleStore/Beta';
                            break;
                        case 2:
                            $c = 'ModuleStore/Testing';
                            break;
                        default:
                            $c = 'ModuleStore';
                            break;
                    }
                    $src[] = $c;
                    $msrc[] = $c;
                    break;
                }
            }
        }
        $mcIDs = (array) IPS_GetInstanceListByModuleID('{B8A5067A-AFC2-3798-FEDC-BCD02A45615E}'); // Module Control
        if (count($mcIDs) > 0) {
            $mcList = MC_GetModuleList($mcIDs[0]);
            foreach ($mcList as $mc) {
                @$g = MC_GetModule($mcIDs[0], $mc);
                if ($g == false) {
                    continue;
                }
                if ($g['LibraryID'] == $lib['LibraryID']) {
                    @$r = MC_GetModuleRepositoryInfo($mcIDs[0], $mc);
                    if ($r == false) {
                        continue;
                    }
                    $url = $r['ModuleURL'];
                    if (preg_match('/^([^:]*):\/\/[^@]*@(.*)$/', $url, $p)) {
                        $url = $p[1] . '://' . $p[2];
                    }
                    $branch = $r['ModuleBranch'];
                    switch ($branch) {
                        case 'master':
                        case 'main':
                            $src[] = $url;
                            $msrc[] = 'git';
                            break;
                        default:
                            $src[] = $url . ' [' . $branch . ']';
                            $msrc[] = 'git [' . $branch . ']';
                            break;
                    }
                    break;
                }
            }
        }
        $s .= '  Source: ' . implode(' + ', $src) . PHP_EOL;
        $m[] = 'source=' . ($msrc != [] ? implode(' + ', $msrc) : '-');

        @$updateInfo = $this->ReadAttributeString('UpdateInfo');
        if ($updateInfo != false) {
            @$updateInfo = json_decode($updateInfo, true);
            $ts = isset($updateInfo['tstamp']) ? $updateInfo['tstamp'] : 0;
            $u = $ts > 0 ? date('d.m.Y H:i:s', $ts) : '-';
            $s .= PHP_EOL;
            $s .= 'Updated: ' . $u . PHP_EOL;
            $m[] = 'updated=' . $u;
        }

        $m[] = 'translation=' . $this->GetTranslationInfo();

        $kernel = IPS_GetKernelVersion();
        $rev = substr(IPS_GetKernelRevision(), 0, 7);
        $ts = IPS_GetKernelDate();
        $kd = $ts > 0 ? date('d.m.Y H:i', $ts) : '';
        $kernel_info = $kernel . ' (' . $rev . ($kd != '' ? ' @ ' . $kd : '') . ')';
        $platform = IPS_GetKernelPlatform();
        if (function_exists('IPS_GetKernelArchitecture')) {
            $platform .= '/' . IPS_GetKernelArchitecture();
        }
        $s .= PHP_EOL;
        $s .= 'Symcon ' . $kernel_info . PHP_EOL;
        $s .= '  Platform: ' . $platform . PHP_EOL;
        $s .= '  PHP: ' . PHP_VERSION . PHP_EOL;

        $this->SendDebug('ModuleInformation', implode(', ', $m), 0);
        $this->SendDebug('ModuleInformation', 'kernel=' . $kernel_info . ', platform=' . $platform . ', php=' . PHP_VERSION, 0);
        return $s;
    }

    // Modul-Informationen ins Debug (bei laufendem System, z. B. aus ApplyChanges() über MaintainReferences())
    private function DebugModuleInformation()
    {
        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->InstanceInfo($this->InstanceID);
        }
    }

    // $withUnmaskSecrets: Schalter für MaskSecrets() ("Geheimnisse im Debug anzeigen") einblenden
    private function GetInformationFormAction(bool $withUnmaskSecrets = false)
    {
        $formAction = [
            'type'    => 'ExpansionPanel',
            'caption' => 'Information',
            'items'   => [
                [
                    'name'    => 'InstanceInfo',
                    'type'    => 'Label',
                    'caption' => '',
                ],
                $this->GetResourceUsageFormItem('InstanceInfo_Resources'),

                [
                    'type'    => 'Button',
                    'caption' => 'Refresh panel',
                    'onClick' => 'IPS_RequestAction($id, "UpdateFormData", json_encode(["area" => "InstanceInfo_Resources"]));',
                ],
            ],
            'expanded' => false,
            'onClick'  => 'IPS_RequestAction($id, "UpdateFormData", json_encode(["area" => "InstanceInfo"]));',
        ];
        if ($withUnmaskSecrets) {
            foreach ($this->GetUnmaskSecretsFormItems() as $item) {
                $formAction['items'][] = $item;
            }
        }
        return $formAction;
    }

    // Tabelle „Ressourcenverbrauch“; Werte per UpdateFormData (Bereich $name)
    private function GetResourceUsageFormItem(string $name, bool $withCaption = true)
    {
        $item = [
            'type'     => 'List',
            'name'     => $name,
            'columns'  => [
                [
                    'name'     => 'date',
                    'width'    => '90px',
                    'caption'  => 'Date',
                ],
                [
                    'name'     => 'cnt',
                    'width'    => '130px',
                    'align'    => 'right',
                    'caption'  => 'Call count',
                ],
                [
                    'name'     => '',
                    'width'    => '20px',
                ],
                [
                    'name'     => '',
                    'width'    => '100px',
                    'caption'  => 'Memory:',
                ],
                [
                    'name'     => 'memory_avg',
                    'width'    => '90px',
                    'caption'  => 'Average',
                ],
                [
                    'name'     => 'memory_min',
                    'width'    => '90px',
                    'caption'  => 'Min',
                ],
                [
                    'name'     => 'memory_max',
                    'width'    => '90px',
                    'caption'  => 'Max',
                ],
                [
                    'name'     => '',
                    'width'    => '20px',
                ],
                [
                    'name'     => '',
                    'width'    => '100px',
                    'caption'  => 'Duration:',
                ],
                [
                    'name'     => 'duration_avg',
                    'width'    => '90px',
                    'caption'  => 'Average',
                ],
                [
                    'name'     => 'duration_min',
                    'width'    => '90px',
                    'caption'  => 'Min',
                ],
                [
                    'name'     => 'duration_max',
                    'width'    => '90px',
                    'caption'  => 'Max',
                ],
            ],
            'add'      => false,
            'delete'   => false,
            'rowCount' => 0,
            'values'   => [],
        ];
        if ($withCaption) {
            $item['caption'] = 'Resource usage';
        }
        return $item;
    }

    // Kompakte Versionsangabe der Library: "<Version> #<Build> @ <Datum>"
    private function GetModuleVersionText()
    {
        $inst = IPS_GetInstance($this->InstanceID);
        $mod = IPS_GetModule($inst['ModuleInfo']['ModuleID']);
        $lib = IPS_GetLibrary($mod['LibraryID']);

        $s = $lib['Version'];
        if ($lib['Build'] > 0) {
            $s .= ' #' . $lib['Build'];
        }
        if ($lib['Date'] > 0) {
            $s .= ' @ ' . date('d.m.Y H:i', $lib['Date']);
        }
        return $s;
    }

    // Hat die Instanz eine Eigenschaft (Property) dieses Namens?
    private function HasInstanceProperty(string $name)
    {
        $cfg = @json_decode(IPS_GetConfiguration($this->InstanceID), true);
        return is_array($cfg) && array_key_exists($name, $cfg);
    }

    // Formular-Elemente: Panel „Protokollierung und Debug“ – Properties 'log_no_parent', 'collectApiCallStats' und 'collectObservations'
    // (soweit vorhanden) sowie optional die Schalter zu MaskSecrets(); liefert [] oder [ <Panel> ]
    // Formular: verdecktes Feld (PasswordTextBox) mit Schaltfläche „einblenden“/„ausblenden“ – eingeblendet wird an derselben Stelle
    //   ein Textfeld <name>_plain mit demselben Inhalt; bei jeder Eingabe wird das jeweils andere Feld nachgezogen (auch ungespeichert),
    //   gespeichert wird nur die Property <name>. $item: weitere Parameter für beide Felder (z. B. width)
    //   (Ersatz, bis Symcon so etwas selbst anbietet – dann nur hier umstellen)
    private function GetSecretFormItem(string $name, string $caption, array $item = [])
    {
        // beim Aufbau des Formulars ist der Inhalt verdeckt
        $this->SetBuffer('SecretFormItem_' . $name, '');

        $sync = 'IPS_RequestAction($id, "SecretFormItem", json_encode(["action" => "sync", "field" => "%s", "value" => $%s]));';
        $hidden = array_merge($item, [
            'type'     => 'PasswordTextBox',
            'name'     => $name,
            'caption'  => $caption,
            'onChange' => sprintf($sync, $name . '_plain', $name),
        ]);
        $plain = array_merge($item, [
            'type'     => 'ValidationTextBox',
            'name'     => $name . '_plain',
            'caption'  => $caption,
            'value'    => $this->ReadPropertyString($name),
            'visible'  => false,
            'onChange' => sprintf($sync, $name, $name . '_plain'),
        ]);
        $toggle = [
            'type'    => 'Button',
            'name'    => $name . '_toggle',
            'caption' => 'Show',
            'onClick' => 'IPS_RequestAction($id, "SecretFormItem", json_encode(["action" => "toggle", "name" => "' . $name . '"]));',
        ];
        return [
            'type'  => 'RowLayout',
            'items' => [$hidden, $plain, $toggle],
        ];
    }

    private function SecretFormItemAction(string $params)
    {
        $jparams = @json_decode($params, true);
        if (is_array($jparams) == false) {
            return;
        }
        switch ($jparams['action'] ?? '') {
            case 'toggle':
                $name = (string) ($jparams['name'] ?? '');
                $visible = $this->GetBuffer('SecretFormItem_' . $name) != '1';
                $this->SetBuffer('SecretFormItem_' . $name, $visible ? '1' : '');
                $this->UpdateFormField($name, 'visible', $visible == false);
                $this->UpdateFormField($name . '_plain', 'visible', $visible);
                $this->UpdateFormField($name . '_toggle', 'caption', $this->Translate($visible ? 'Hide' : 'Show'));
                break;
            case 'sync':
                $this->UpdateFormField((string) ($jparams['field'] ?? ''), 'value', (string) ($jparams['value'] ?? ''));
                break;
            default:
                break;
        }
    }

    private function GetLoggingDebugFormElements(bool $withUnmaskSecrets = false)
    {
        $items = [];

        if ($this->HasInstanceProperty('log_no_parent')) {
            $items[] = [
                'type'    => 'CheckBox',
                'name'    => 'log_no_parent',
                'caption' => 'Generate message when the gateway is inactive',
            ];
        }

        if ($this->HasInstanceProperty('collectApiCallStats')) {
            $items[] = [
                'type'    => 'CheckBox',
                'name'    => 'collectApiCallStats',
                'caption' => 'Collect data of API calls',
            ];
            $item = $this->GetApiCallStatsFormItem();
            $item['name'] = 'ApiCallStats_buttons';
            $item['visible'] = $this->ReadPropertyBoolean('collectApiCallStats');
            $items[] = $item;
        }

        if ($this->HasInstanceProperty('collectObservations')) {
            $items[] = [
                'type'    => 'CheckBox',
                'name'    => 'collectObservations',
                'caption' => 'Collect occurring values',
            ];
            $item = $this->GetObservationsFormItem();
            $item['name'] = 'Observations_buttons';
            $item['visible'] = $this->ReadPropertyBoolean('collectObservations');
            $items[] = $item;
        }

        if ($withUnmaskSecrets) {
            if ($items != []) {
                $items[] = [
                    'type'    => 'Label',
                ];
            }
            foreach ($this->GetUnmaskSecretsFormItems() as $item) {
                $items[] = $item;
            }
        }

        // Modul-Informationen und Ressourcenverbrauch (zur Fehlersuche); im Elemente-Bereich auch bei ungespeicherten Änderungen nutzbar
        if ($items != []) {
            $items[] = [
                'type'    => 'Label',
            ];
        }
        $items[] = $this->GetInformationFormItem();
        $this->informationFormItemDone = true;

        return [
            [
                'type'     => 'ExpansionPanel',
                'caption'  => 'Logging and debug',
                'expanded' => false,
                'items'    => $items,
            ],
        ];
    }

    // Formular-Element (z. B. für den Experten-Bereich): Schaltflächen „Modul-Informationen“ und „Ressourcenverbrauch“,
    // jeweils als Dialog; beim Öffnen werden die Informationen auch im Debug ausgegeben
    private function GetInformationFormItem()
    {
        // schon im Panel „Protokollierung und Debug“: nicht ein zweites Mal (gleiche Feldnamen); Modul ruft das hier im Experten-Bereich noch auf
        if ($this->informationFormItemDone) {
            return [
                'type'    => 'Label',
                'visible' => false,
            ];
        }

        $item = [
            'type'  => 'RowLayout',
            'items' => [
                [
                    'type'    => 'PopupButton',
                    'caption' => 'Module information',
                    'onClick' => 'IPS_RequestAction($id, "UpdateFormData", json_encode(["area" => "ModuleInformation"]));',
                    'popup'   => [
                        'caption' => 'Module information',
                        'items'   => [
                            [
                                'type'    => 'Label',
                                'name'    => 'ModuleInformation',
                                'caption' => '',
                            ],
                        ],
                    ],
                ],
                [
                    'type'    => 'PopupButton',
                    'caption' => 'Resource usage',
                    'onClick' => 'IPS_RequestAction($id, "UpdateFormData", json_encode(["area" => "ResourceUsage"]));',
                    'popup'   => [
                        'caption' => 'Resource usage',
                        'width'   => '1100px',
                        'items'   => [
                            $this->GetResourceUsageFormItem('ResourceUsage', false),
                        ],
                    ],
                ],
            ],
        ];
        return $item;
    }

    // Schaltfläche im Experten-Bereich: ohne Darstellungen „Variablenprofile erneut einrichten“,
    //   bei gewählten Darstellungen statt dessen „nicht mehr benutzte Variablenprofile löschen“ (mit Rückfrage)
    private function GetInstallVarProfilesFormItem()
    {
        if ($this->HasPresentationProperty() && $this->UsePresentation()) {
            $visible = method_exists($this, 'ModuleVarProfileNames') || method_exists($this, 'InstanceVarProfileNames');
            $item = [
                'type'    => 'Button',
                'caption' => 'Delete unused variable-profiles',
                'onClick' => 'IPS_RequestAction($id, "DeleteVarProfiles", "");',
                'confirm' => 'Deletes the own variable profiles of the variables of this instance, as far as no variable uses them any more. Variable profiles can also be used elsewhere, e.g. in scripts – only continue if you are sure that they are not used anywhere else. Continue?',
                'visible' => $visible,
            ];
        } else {
            $item = [
                'type'    => 'Button',
                'caption' => 'Re-install variable-profiles',
                'onClick' => 'IPS_RequestAction($id, "InstallVarProfiles", "");',
            ];
        }
        return $item;
    }

    // Instanz hat die Eigenschaft 'use_presentation' (nicht z. B. IO, Konfigurator)
    private function HasPresentationProperty()
    {
        $cfg = @json_decode(IPS_GetConfiguration($this->InstanceID), true);
        return is_array($cfg) && isset($cfg['use_presentation']);
    }

    // Profile, die eine Variable tatsächlich verwendet (eigenes Profil, Legacy-Profil einer Darstellung,
    //   Profil ohne Darstellung)
    private function VarProfilesInUse(array $var)
    {
        $profiles = [];
        $profiles[] = $var['VariableCustomProfile'] ?? '';
        $profiles[] = $var['VariableCustomPresentation']['PROFILE'] ?? '';
        $presentation = $var['VariablePresentation'] ?? [];
        if ($presentation == []) {
            $profiles[] = $var['VariableProfile'] ?? '';
        } else {
            $profiles[] = $presentation['PROFILE'] ?? '';
        }
        return array_values(array_filter(array_unique($profiles), function ($p)
        {
            return $p != '';
        }));
    }

    // die Variablenprofile des Moduls (ModuleVarProfileNames()) und der Instanz (InstanceVarProfileNames()) löschen,
    //   sofern keine Variable sie mehr verwendet
    private function DeleteVarProfiles()
    {
        $names = [];
        if (method_exists($this, 'ModuleVarProfileNames')) {
            $names = array_merge($names, $this->ModuleVarProfileNames());
        }
        if (method_exists($this, 'InstanceVarProfileNames')) {
            $names = array_merge($names, $this->InstanceVarProfileNames());
        }
        $candidates = [];
        foreach ($names as $p) {
            if (substr($p, 0, 1) != '~' && IPS_VariableProfileExists($p)) {
                $candidates[$p] = 0;
            }
        }

        foreach (IPS_GetVariableList() as $varID) {
            $var = IPS_GetVariable($varID);
            foreach ($this->VarProfilesInUse($var) as $p) {
                if (isset($candidates[$p])) {
                    $candidates[$p]++;
                }
            }
        }

        $deleted = [];
        $kept = [];
        ksort($candidates);
        foreach ($candidates as $p => $n) {
            if ($n > 0) {
                $kept[] = $p . ' (' . $n . ')';
                continue;
            }
            if (@IPS_DeleteVariableProfile($p)) {
                $deleted[] = $p;
            } else {
                $kept[] = $p . ' (' . $this->Translate('error') . ')';
            }
        }
        $this->SendDebug(__FUNCTION__, 'deleted=' . implode(', ', $deleted) . ', kept=' . implode(', ', $kept), 0);
        if ($deleted != []) {
            $this->LogMessage('deleted unused variable profiles: ' . implode(', ', $deleted), KL_NOTIFY);
        }

        $msg = $this->Translate('Deleted variable profiles') . ': ' . ($deleted == [] ? '-' : implode(', ', $deleted)) . PHP_EOL
            . $this->Translate('Still in use (number of variables)') . ': ' . ($kept == [] ? '-' : implode(', ', $kept));
        $this->PopupMessage($msg);
    }

    // Darstellungen (PRESENTATION, ab Symcon 9.0) statt Variablenprofilen – wählbar per Instanz-Eigenschaft 'use_presentation'.
    // Vom Modul bereitzustellen:
    //   ModuleMaintainVariable(string $ident, string $profile, bool $withAction) – optional;
    //       null = keine eigene Regel (Legacy-Profil), string = Profil, array = Darstellung
    //   typischerweise ModuleVarProfile(string $ident) – Definition eines eigenen Profils (für CreateVarProfile() und VarProfile2Presentation())

    private static $PRESENTATION_MIN_VERSION = '9.0';

    // Default: ab Symcon 9.0 Darstellungen (gilt für neu angelegte Instanzen); bestehende Instanzen, die die Eigenschaft
    // erst mit einem Update bekommen, setzt MigratePresentationProperty() im Migrate() des Moduls auf Variablenprofile
    private function RegisterPresentationProperty()
    {
        $dflt = $this->PresentationSupported();
        $this->RegisterPropertyBoolean('use_presentation', $dflt);
    }

    // Migrate(): Persistenz der Instanz ({"attributes":{...},"configuration":{...}}) als Array, false bei Fehler
    private function MigrateDecode(string $JSONData)
    {
        $data = @json_decode($JSONData, true);
        if (is_array($data) == false) {
            return false;
        }
        $data['attributes'] = (array) ($data['attributes'] ?? []);
        $data['configuration'] = (array) ($data['configuration'] ?? []);
        return $data;
    }

    // Migrate(): Array wieder als JSON; 'attributes'/'configuration' immer als Objekt (ein leeres Array würde als []
    //   kodiert, Symcon lehnt die Migration dann ab: "Attribute fehlen")
    private function MigrateEncode(array $data)
    {
        $data['attributes'] = (object) ($data['attributes'] ?? []);
        $data['configuration'] = (object) ($data['configuration'] ?? []);
        return (string) json_encode($data);
    }

    // Migrate(): Stand, bis zu dem Migrate() die gespeicherte Konfiguration schon umgestellt hat – 'Migrated' in
    //   UpdateInfo, sonst die Version des letzten abgeschlossenen Updates; '' wenn unbekannt.
    //   Vergleich z. B. per version2num($this->MigrateGetVersion($data)) < version2num('2.1').
    //   'Migrated' ist nötig, weil CheckUpdate() die Version nicht weiterschreibt, solange ein Schritt mit
    //   Zustimmung (CompleteModuleUpdate()) aussteht – Migrate() liefe sonst bei jedem Laden erneut.
    private function MigrateGetVersion(array $data)
    {
        $info = @json_decode((string) ($data['attributes']['UpdateInfo'] ?? ''), true);
        if (is_array($info) == false) {
            return '';
        }
        return (string) ($info['Migrated'] ?? ($info['Version'] ?? ''));
    }

    // Migrate(): am Ende vermerken, dass die Konfiguration auf dem Stand der aktuellen Modul-Version ist. Ein in
    //   Migrate() geschriebenes Attribut wird nicht gespeichert; CheckUpdate() (in ApplyChanges()) schreibt
    //   UpdateInfo deshalb mit 'Migrated' zurück.
    private function MigrateSetVersion(array &$data)
    {
        $info = @json_decode((string) ($data['attributes']['UpdateInfo'] ?? ''), true);
        if (is_array($info) == false) {
            $info = [];
        }
        $inst = IPS_GetInstance($this->InstanceID);
        $mod = IPS_GetModule($inst['ModuleInfo']['ModuleID']);
        $lib = IPS_GetLibrary($mod['LibraryID']);
        $info['Migrated'] = $lib['Version'];
        $data['attributes']['UpdateInfo'] = json_encode($info);
    }

    // Migrate(): bestehende Instanz, in deren gespeicherter Konfiguration 'use_presentation' fehlt (Update auf eine
    //   Version mit Darstellungen), behält die Variablenprofile. Migrate() wird beim Anlegen einer Instanz nicht
    //   aufgerufen, eine neue Instanz bekommt also den Default aus RegisterPresentationProperty().
    //   Liefert true, wenn $data geändert wurde.
    private function MigratePresentationProperty(array &$data)
    {
        if (isset($data['configuration']['use_presentation'])) {
            return false;
        }
        $data['configuration']['use_presentation'] = false;
        $this->SendDebug(__FUNCTION__, 'existing instance without "use_presentation" => false', 0);
        return true;
    }

    private function PresentationSupported()
    {
        return version_compare(IPS_GetKernelVersion(), self::$PRESENTATION_MIN_VERSION, '>=');
    }

    private function UsePresentation()
    {
        return $this->PresentationSupported() && $this->ReadPropertyBoolean('use_presentation');
    }

    private function GetPresentationFormItem()
    {
        return [
            'type'    => 'CheckBox',
            'name'    => 'use_presentation',
            'caption' => 'Use presentations instead of variable profiles',
            'visible' => $this->PresentationSupported(),
        ];
    }

    // wie MaintainVariable(), zusätzlich $withAction: das Modul setzt für diese Variable (eventuell) eine Aktion
    // MaintainVariable() mit Erfolgsmeldung: true, wenn die Variable angelegt/angepasst bzw. gelöscht wurde.
    //   Fehler werden an der Warnung erkannt, denn MaintainVariable() liefert nur, ob die Variable neu angelegt wurde;
    //   Fehlertext in $errmsg
    private function MaintainVariableChecked(string $ident, string $name, int $varType, $presentation, int $position, bool $keep, ?string &$errmsg = null)
    {
        error_clear_last();
        @$this->MaintainVariable($ident, $name, $varType, $presentation, $position, $keep);
        $err = error_get_last();
        $errmsg = (string) ($err['message'] ?? '');
        if ($err !== null) {
            return false;
        }
        return true;
    }

    private function CommonMaintainVariable(string $ident, string $name, int $varType, string $profile, int $position, bool $keep, bool $withAction = false)
    {
        $presentation = null;
        if ($keep && $this->UsePresentation()) {
            $presentation = $this->Profile2Presentation($ident, $profile, $varType, $withAction);
        }
        if ($presentation === null) {
            $presentation = $profile;
        }

        $r = $this->MaintainVariableChecked($ident, $name, $varType, $presentation, $position, $keep, $errmsg);
        if ($r === false && is_array($presentation)) {
            $msg = 'invalid presentation for ' . $ident . ': ' . $errmsg . ', fallback to profile "' . $profile . '"';
            $this->SendDebug(__FUNCTION__, $msg, 0);
            $this->LogMessage($msg, KL_WARNING);
            // bei Darstellungen werden keine Variablenprofile angelegt: fehlendes Profil des Moduls nachlegen
            if ($profile != '' && substr($profile, 0, 1) != '~' && IPS_VariableProfileExists($profile) == false) {
                if (method_exists($this, 'InstallVarProfiles')) {
                    $this->InstallVarProfiles(false);
                }
                if (method_exists($this, 'InstallInstanceVarProfiles')) {
                    $this->InstallInstanceVarProfiles();
                }
                if (IPS_VariableProfileExists($profile) == false) {
                    $this->SendDebug(__FUNCTION__, 'variable profile "' . $profile . '" not found, using none', 0);
                    $profile = '';
                }
            }
            $r = $this->MaintainVariableChecked($ident, $name, $varType, $profile, $position, $keep, $errmsg);
        }

        // Profil merken: AdjustAction() bestimmt damit die Darstellung neu, wenn sich die Aktion ändert
        $profiles = $this->GetMaintainedVariableProfiles();
        $chg = false;
        if ($keep) {
            if (isset($profiles[$ident]) == false || $profiles[$ident] != $profile) {
                $profiles[$ident] = $profile;
                $chg = true;
            }
        } elseif (isset($profiles[$ident])) {
            unset($profiles[$ident]);
            $chg = true;
        }
        if ($chg) {
            $this->SetBuffer('MaintainedVariableProfiles', json_encode($profiles));
        }

        return $r;
    }

    // Profile der per CommonMaintainVariable() gepflegten Variablen (Ident → Profil); Buffer, wird bei jedem ApplyChanges() neu gefüllt
    private function GetMaintainedVariableProfiles()
    {
        $profiles = @json_decode($this->GetBuffer('MaintainedVariableProfiles'), true);
        return is_array($profiles) ? $profiles : [];
    }

    // Darstellung (array), anderes Profil (string) oder null (Profil bleibt) zu einer Variable:
    //   zuerst die Regel des Moduls (ModuleMaintainVariable()), sonst die Zuordnung der Standardprofile
    private function Profile2Presentation(string $ident, string $profile, int $varType, bool $withAction)
    {
        $presentation = null;
        if (method_exists($this, 'ModuleMaintainVariable')) {
            $presentation = $this->ModuleMaintainVariable($ident, $profile, $withAction);
        }
        if ($presentation === null) {
            $presentation = $this->StandardProfile2Presentation($profile, $varType, $withAction);
        }
        return $presentation;
    }

    // Darstellung zu einem Standardprofil (~…); null, wenn keine Zuordnung besteht (Profil bleibt)
    //   Das Symbol des Profils wird übernommen, soweit die Darstellung eines kennt (Wertanzeige, Aufzählung, Schieberegler;
    //   nicht Datum/Uhrzeit, Webinhalt, Farbe, Schalter)
    private function StandardProfile2Presentation(string $profile, int $varType, bool $withAction)
    {
        switch ($profile) {
            case '~UnixTimestamp':
            case '~UnixTimestampDate':
            case '~UnixTimestampTime':
                if ($varType != VARIABLETYPE_INTEGER) {
                    return null;
                }
                // wie das Profil in der Visualisierung: Datum als Zahl (TT.MM.JJJJ), Uhrzeit ohne Sekunden
                return [
                    'PRESENTATION'    => VARIABLE_PRESENTATION_DATE_TIME,
                    'DATE'            => $profile == '~UnixTimestampTime' ? 0 : 1,
                    'MONTH_TEXT'      => false,
                    'DAY_OF_THE_WEEK' => false,
                    'TIME'            => $profile == '~UnixTimestampDate' ? 0 : 1,
                ];
            case '~HTMLBox':
                if ($varType != VARIABLETYPE_STRING) {
                    return null;
                }
                return [
                    'PRESENTATION' => VARIABLE_PRESENTATION_WEB_CONTENT,
                    'HTML_TYPE'    => 0,
                ];
            case '~HexColor':
                if ($varType != VARIABLETYPE_INTEGER) {
                    return null;
                }
                return [
                    'PRESENTATION' => VARIABLE_PRESENTATION_COLOR,
                    'ENCODING'     => 0,
                ];
            case '~Switch':
                if ($varType != VARIABLETYPE_BOOLEAN) {
                    return null;
                }
                if ($withAction) {
                    return [
                        'PRESENTATION' => VARIABLE_PRESENTATION_SWITCH,
                    ];
                }
                // ohne Aktion: Wertanzeige mit den Texten/Farben des Profils
                break;
            case '~Alert':
            case '~Alert.Reversed':
                if ($varType != VARIABLETYPE_BOOLEAN) {
                    return null;
                }
                break;
            case '~Intensity.1':
                if ($varType != VARIABLETYPE_FLOAT) {
                    return null;
                }
                // 0..1 als Prozent
                $presentation = [
                    'PRESENTATION' => $withAction ? VARIABLE_PRESENTATION_SLIDER : VARIABLE_PRESENTATION_VALUE_PRESENTATION,
                    'PERCENTAGE'   => true,
                    'MIN'          => 0,
                    'MAX'          => 1,
                    'DIGITS'       => 0,
                    'SUFFIX'       => ' %',
                    'ICON'         => 'Intensity',
                ];
                if ($withAction) {
                    $presentation['STEP_SIZE'] = 0.05;
                }
                return $presentation;
            default:
                return null;
        }

        // Zuordnungen aus dem Profil übernehmen
        $def = $this->GetVarProfileDef($profile);
        if ($def === false) {
            return null;
        }
        return $this->VarProfile2Presentation($def, $withAction);
    }

    // Darstellung für ein Profil mit Assoziationen (Auswahlliste); null, wenn nicht anwendbar
    //   mit Aktion: Aufzählung; mit Platzhaltern in den Namen (dort nicht ersetzt) Schieberegler mit Intervallen,
    //       wenn das Profil einen Bereich (Max > Min) hat, sonst null (Legacy-Profil)
    //   ohne Aktion: Wertanzeige (Integer/Float mit Intervallen, Bool/String mit Optionen)
    // Wie im Profil gilt eine Zuordnung (Integer/Float) ab ihrem Wert bis vor die nächste; unterhalb der ersten
    // Zuordnung (ab Profil-Minimum) bleibt die Anzeige leer. Ein Platzhalter im Namen ('%d', '%d%%', '%.1f kWh')
    // wird zum Intervall ohne festen Text, Text davor/danach zu Präfix/Suffix, die Genauigkeit zu Nachkommastellen.
    // Der Suffix des Profils wird (wie im Profil) angehängt.
    private function VarProfile2Presentation(array $def, bool $withAction)
    {
        $associations = $def['associations'] ?? [];
        if ($associations == []) {
            return $this->VarProfile2SimplePresentation($def, $withAction);
        }
        $varType = $def['varType'];
        $suffix = (string) ($def['suffix'] ?? '');

        $hasPlaceholder = false;
        foreach ($associations as $a) {
            if (strpos((string) $a['Name'], '%') !== false) {
                $hasPlaceholder = true;
                break;
            }
        }

        $presentation = [];
        if (($def['icon'] ?? '') != '') {
            $presentation['ICON'] = $def['icon'];
        }

        if ($withAction) {
            if ($hasPlaceholder) {
                // Platzhalter mit Aktion: Schieberegler mit Intervallen, sofern das Profil einen Bereich hat
                $profMin = $def['min'] ?? 0;
                $profMax = $def['max'] ?? 0;
                if (in_array($varType, [VARIABLETYPE_INTEGER, VARIABLETYPE_FLOAT]) == false || $profMax <= $profMin) {
                    return null;
                }
                $stepSize = $def['stepSize'] ?? 0;
                if ($stepSize <= 0) {
                    $stepSize = $varType == VARIABLETYPE_INTEGER ? 1 : pow(10, -(int) ($def['digits'] ?? 0));
                }
                $presentation['PRESENTATION'] = VARIABLE_PRESENTATION_SLIDER;
                $presentation['MIN'] = $profMin;
                $presentation['MAX'] = $profMax;
                $presentation['STEP_SIZE'] = $stepSize;
                if ($varType == VARIABLETYPE_FLOAT) {
                    $presentation['DIGITS'] = (int) ($def['digits'] ?? 0);
                }
                $presentation['INTERVALS_ACTIVE'] = true;
                $presentation['INTERVALS'] = json_encode($this->VarProfile2Intervals($def, true));
                return $presentation;
            }
            $options = [];
            foreach ($associations as $a) {
                $o = [
                    'Value'   => $a['Wert'],
                    'Caption' => $a['Name'] . $suffix, // wie im Profil
                ];
                if (($a['Icon'] ?? '') != '') {
                    $o['IconActive'] = true;
                    $o['IconValue'] = $a['Icon'];
                }
                if (($a['Farbe'] ?? -1) != -1) {
                    $o['Color'] = $a['Farbe'];
                }
                $options[] = $o;
            }
            $presentation['PRESENTATION'] = VARIABLE_PRESENTATION_ENUMERATION;
            $presentation['OPTIONS'] = json_encode($options);
            return $presentation;
        }

        $presentation['PRESENTATION'] = VARIABLE_PRESENTATION_VALUE_PRESENTATION;
        if (in_array($varType, [VARIABLETYPE_BOOLEAN, VARIABLETYPE_STRING])) {
            if ($hasPlaceholder) {
                return null;
            }
            $options = [];
            foreach ($associations as $a) {
                $o = [
                    'Value'   => $a['Wert'],
                    'Caption' => $a['Name'] . $suffix,
                ];
                if (($a['Icon'] ?? '') != '') {
                    $o['IconActive'] = true;
                    $o['IconValue'] = $a['Icon'];
                }
                if (($a['Farbe'] ?? -1) != -1) {
                    // Hintergrundfarbe wie im Profil (in Listen als farbiges Feld hinter dem Text, als eigene Kachel die ganze Kachel)
                    $o['ColorActive'] = true;
                    $o['ColorValue'] = $a['Farbe'];
                }
                $options[] = $o;
            }
            $presentation['OPTIONS'] = json_encode($options);
            return $presentation;
        }

        $presentation['INTERVALS_ACTIVE'] = true;
        $presentation['INTERVALS'] = json_encode($this->VarProfile2Intervals($def));
        return $presentation;
    }

    // Darstellung zu einer Profildefinition ohne Zuordnungen (nur Suffix, Nachkommastellen, Bereich, Symbol)
    //   ohne Aktion: Wertanzeige (Integer/Float/String)
    //   mit Aktion: Schieberegler (Integer/Float, sofern das Profil einen Bereich hat), Werteingabe (String)
    //   sonst null (Variablenprofil bleibt)
    private function VarProfile2SimplePresentation(array $def, bool $withAction)
    {
        $varType = $def['varType'];
        $suffix = (string) ($def['suffix'] ?? '');
        $icon = (string) ($def['icon'] ?? '');
        $isNumeric = in_array($varType, [VARIABLETYPE_INTEGER, VARIABLETYPE_FLOAT]);

        $presentation = [];
        if ($withAction) {
            if ($isNumeric) {
                $profMin = $def['min'] ?? 0;
                $profMax = $def['max'] ?? 0;
                if ($profMax <= $profMin) {
                    return null;
                }
                $stepSize = $def['stepSize'] ?? 0;
                if ($stepSize <= 0) {
                    $stepSize = $varType == VARIABLETYPE_INTEGER ? 1 : pow(10, -(int) ($def['digits'] ?? 0));
                }
                $presentation['PRESENTATION'] = VARIABLE_PRESENTATION_SLIDER;
                $presentation['MIN'] = $profMin;
                $presentation['MAX'] = $profMax;
                $presentation['STEP_SIZE'] = $stepSize;
                if ($varType == VARIABLETYPE_FLOAT) {
                    $presentation['DIGITS'] = (int) ($def['digits'] ?? 0);
                }
                if ($icon != '') {
                    $presentation['ICON'] = $icon;
                }
            } elseif ($varType == VARIABLETYPE_STRING) {
                // Werteingabe kennt kein Symbol
                $presentation['PRESENTATION'] = VARIABLE_PRESENTATION_VALUE_INPUT;
            } else {
                return null;
            }
        } else {
            if ($isNumeric == false && $varType != VARIABLETYPE_STRING) {
                return null;
            }
            $presentation['PRESENTATION'] = VARIABLE_PRESENTATION_VALUE_PRESENTATION;
            if ($varType == VARIABLETYPE_FLOAT) {
                $presentation['DIGITS'] = (int) ($def['digits'] ?? 0);
            }
            if ($icon != '') {
                $presentation['ICON'] = $icon;
            }
            // negative Werte in der Regel in roter Schrift; abschaltbar mit 'negativeColor' => false in der Profildefinition
            //   Voreinstellung aus für Einheiten, deren Werte immer negativ sind (dBm)
            $negativeColor = (bool) ($def['negativeColor'] ?? (trim($suffix) != 'dBm'));
            if ($isNumeric && $negativeColor) {
                $digits = $varType == VARIABLETYPE_FLOAT ? (int) ($def['digits'] ?? 0) : 0;
                $presentation['INTERVALS_ACTIVE'] = true;
                $presentation['INTERVALS'] = json_encode([$this->NegativeValueInterval($digits)]);
            }
        }
        if ($suffix != '') {
            $presentation['SUFFIX'] = $suffix;
        }
        return $presentation;
    }

    // Farbe für negative Werte (Schrift) in Darstellungen
    private static $NEGATIVE_VALUE_COLOR = 0xE22400;

    // Intervall einer Wertanzeige für negative Werte: rote Schrift, sonst unverändert (Suffix, Nachkommastellen wie die Darstellung)
    //   beginnt unterhalb der halben letzten Stelle, damit als „-0“ gerundete Werte nicht rot erscheinen
    private function NegativeValueInterval(int $digits)
    {
        return [
            'IntervalMinValue'   => -1e15,
            'IntervalMaxValue'   => -0.5 * pow(10, -$digits),
            'ConstantActive'     => false,
            'ConstantValue'      => '',
            'ConversionFactor'   => 1,
            'PrefixActive'       => false,
            'PrefixValue'        => '',
            'SuffixActive'       => false,
            'SuffixValue'        => '',
            'DigitsActive'       => false,
            'DigitsValue'        => 0,
            'IconActive'         => false,
            'IconValue'          => '',
            'ColorActive'        => false,
            'ColorValue'         => -1,
            'ContentColorActive' => true,
            'ContentColorValue'  => self::$NEGATIVE_VALUE_COLOR,
        ];
    }

    // Wertanzeige mit Abstufung der Einheit (z. B. W/kW/MW/GW, Wh/kWh/MWh/GWh, B/KB/MB/GB)
    //   $unit: Einheit ohne Vorsatz ('W', 'Wh', 'B')
    //   $base: Stufe, in der der Wert der Variable vorliegt (Index in $prefixes, z. B. 1 = kW bei ['', 'k', 'M', 'G'])
    //   $step: Faktor zwischen den Stufen (1000, bei Bytes ggf. 1024)
    //   $digits: Nachkommastellen je Stufe (fehlende: wie die letzte angegebene)
    //   $negativeColor: negative Werte in roter Schrift
    private function ScaledValuePresentation(string $unit, int $base = 0, int $step = 1000, array $prefixes = ['', 'k', 'M', 'G'], array $digits = [0, 2], bool $negativeColor = true)
    {
        $n = count($prefixes);
        $intervals = [];
        for ($i = 0; $i < $n; $i++) {
            $factor = pow($step, $i - $base);
            $lower = $i == 0 ? 0.0 : (float) $factor;
            $upper = $i == $n - 1 ? 1e15 : $factor * $step - 0.000001;
            $d = (int) ($digits[min($i, count($digits) - 1)] ?? 0);
            $ranges = [
                [$lower, $upper, false],
                [-$upper, $i == 0 ? -0.000001 : -$lower, $negativeColor],
            ];
            foreach ($ranges as $range) {
                $intervals[] = [
                    'IntervalMinValue'   => (float) $range[0],
                    'IntervalMaxValue'   => (float) $range[1],
                    'ConstantActive'     => false,
                    'ConstantValue'      => '',
                    'ConversionFactor'   => $factor,
                    'PrefixActive'       => false,
                    'PrefixValue'        => '',
                    'SuffixActive'       => true,
                    'SuffixValue'        => ' ' . $prefixes[$i] . $unit,
                    'DigitsActive'       => true,
                    'DigitsValue'        => $d,
                    'IconActive'         => false,
                    'IconValue'          => '',
                    'ColorActive'        => false,
                    'ColorValue'         => -1,
                    'ContentColorActive' => $range[2],
                    'ContentColorValue'  => $range[2] ? self::$NEGATIVE_VALUE_COLOR : -1,
                ];
            }
        }
        return [
            'PRESENTATION'     => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'SUFFIX'           => ' ' . $prefixes[$base] . $unit,
            'DIGITS'           => (int) ($digits[min($base, count($digits) - 1)] ?? 0),
            'INTERVALS_ACTIVE' => true,
            'INTERVALS'        => json_encode($intervals),
        ];
    }

    // Datenrate: Wertanzeige mit Abstufung Bit/s, kBit/s, MBit/s, GBit/s (Faktor 1000, wie bei Netzwerk-Datenraten üblich);
    //   $unit = Einheit, in der der Wert vorliegt; Nachkommastellen: Bit/s und kBit/s 0, MBit/s 1, GBit/s 2
    private function DataRatePresentation(string $unit = 'MBit/s', string $icon = '')
    {
        $prefixes = ['', 'k', 'M', 'G'];
        $base = array_search(substr($unit, 0, -5), $prefixes, true);
        if (substr($unit, -5) != 'Bit/s' || $base === false) {
            $this->SendDebug(__FUNCTION__, 'invalid unit "' . $unit . '"', 0);
            return null;
        }
        $presentation = $this->ScaledValuePresentation('Bit/s', (int) $base, 1000, $prefixes, [0, 0, 1, 2], false);
        // eine Datenrate ist nie negativ: nur die Intervalle ab 0
        $intervals = [];
        foreach (json_decode($presentation['INTERVALS'], true) as $interval) {
            if ($interval['IntervalMinValue'] >= 0) {
                $intervals[] = $interval;
            }
        }
        $presentation['INTERVALS'] = json_encode($intervals);
        if ($icon != '') {
            $presentation['ICON'] = $icon;
        }
        return $presentation;
    }

    // Dauer: Wertanzeige mit Abstufung der Zeiteinheit (s, min, h, d); $unit = Einheit, in der der Wert vorliegt, $maxUnit = größte Einheit
    private function DurationPresentation(string $unit = 's', string $maxUnit = 'h', string $icon = '')
    {
        $units = [
            's'   => [1, 0],
            'min' => [60, 0],
            'h'   => [3600, 1],
            'd'   => [86400, 1],
        ];
        if (isset($units[$unit]) == false || isset($units[$maxUnit]) == false || $units[$maxUnit][0] < $units[$unit][0]) {
            $this->SendDebug(__FUNCTION__, 'invalid unit "' . $unit . '"/"' . $maxUnit . '"', 0);
            return null;
        }
        $steps = [];
        foreach ($units as $u => $ud) {
            if ($ud[0] >= $units[$unit][0] && $ud[0] <= $units[$maxUnit][0]) {
                $steps[] = [$u, $ud[0] / $units[$unit][0], $ud[1]];
            }
        }
        $intervals = [];
        $n = count($steps);
        for ($i = 0; $i < $n; $i++) {
            $intervals[] = [
                'IntervalMinValue'   => $i == 0 ? 0.0 : (float) $steps[$i][1],
                'IntervalMaxValue'   => $i == $n - 1 ? 1e15 : (float) $steps[$i + 1][1] - 0.000001,
                'ConstantActive'     => false,
                'ConstantValue'      => '',
                'ConversionFactor'   => $steps[$i][1],
                'PrefixActive'       => false,
                'PrefixValue'        => '',
                'SuffixActive'       => true,
                'SuffixValue'        => ' ' . $steps[$i][0],
                'DigitsActive'       => true,
                'DigitsValue'        => $steps[$i][2],
                'IconActive'         => false,
                'IconValue'          => '',
                'ColorActive'        => false,
                'ColorValue'         => -1,
                'ContentColorActive' => false,
                'ContentColorValue'  => -1,
            ];
        }
        $presentation = [
            'PRESENTATION'     => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'SUFFIX'           => ' ' . $unit,
            'INTERVALS_ACTIVE' => true,
            'INTERVALS'        => json_encode($intervals),
        ];
        if ($icon != '') {
            $presentation['ICON'] = $icon;
        }
        return $presentation;
    }

    // Intervalle (Integer/Float) zu einer Profildefinition mit Assoziationen, siehe VarProfile2Presentation()
    //   Die Felder werden immer vollständig gesetzt (wie in der Konsole): fehlen sie, zeigt der Schieberegler keinen Wert.
    //   $forSlider: ohne Farbfelder (die Konsole legt sie dort nicht an)
    private function VarProfile2Intervals(array $def, bool $forSlider = false)
    {
        $associations = $def['associations'] ?? [];
        $varType = $def['varType'];
        $suffix = (string) ($def['suffix'] ?? '');

        $epsilon = $varType == VARIABLETYPE_INTEGER ? 1 : 0.000001;
        $values = array_column($associations, 'Wert');
        sort($values);
        $intervals = [];

        // unterhalb der ersten Zuordnung: leer (wie im Profil)
        $profMin = $def['min'] ?? 0;
        if ($values[0] > $profMin) {
            $intervals[] = [
                'IntervalMinValue' => $profMin,
                'IntervalMaxValue' => $values[0] - $epsilon,
                'ConstantActive'   => true,
                'ConstantValue'    => ltrim($suffix),
            ];
        }

        foreach ($associations as $a) {
            $min = $a['Wert'];
            // letzter Wert: nach oben offen (wie im Profil, unabhängig vom Profil-Maximum)
            $max = $varType == VARIABLETYPE_INTEGER ? 2147483647 : 1e12;
            foreach ($values as $v) {
                if ($v > $min) {
                    $max = $v - $epsilon;
                    break;
                }
            }
            $iv = [
                'IntervalMinValue' => $min,
                'IntervalMaxValue' => $max,
            ];
            $fmt = $this->ParseProfilePlaceholder((string) $a['Name']);
            if ($fmt === false) {
                $iv['ConstantActive'] = true;
                $iv['ConstantValue'] = $a['Name'] . $suffix;
            } else {
                if ($fmt['prefix'] != '') {
                    $iv['PrefixActive'] = true;
                    $iv['PrefixValue'] = $fmt['prefix'];
                }
                if ($fmt['suffix'] . $suffix != '') {
                    $iv['SuffixActive'] = true;
                    $iv['SuffixValue'] = $fmt['suffix'] . $suffix;
                }
                $digits = $fmt['digits'] ?? ($varType == VARIABLETYPE_INTEGER ? 0 : ($def['digits'] ?? 0));
                if ($varType == VARIABLETYPE_FLOAT || $digits > 0) {
                    $iv['DigitsActive'] = true;
                    $iv['DigitsValue'] = $digits;
                }
            }
            if (($a['Icon'] ?? '') != '') {
                $iv['IconActive'] = true;
                $iv['IconValue'] = $a['Icon'];
            }
            if (($a['Farbe'] ?? -1) != -1) {
                // Hintergrundfarbe wie im Profil (in Listen als farbiges Feld hinter dem Text, als eigene Kachel die ganze Kachel)
                $iv['ColorActive'] = true;
                $iv['ColorValue'] = $a['Farbe'];
            }
            $intervals[] = $iv;
        }
        $defaults = [
            'IntervalMinValue' => 0,
            'IntervalMaxValue' => 0,
            'ConstantActive'   => false,
            'ConstantValue'    => '',
            'ConversionFactor' => 1,
            'PrefixActive'     => false,
            'PrefixValue'      => '',
            'SuffixActive'     => false,
            'SuffixValue'      => '',
            'DigitsActive'     => false,
            'DigitsValue'      => 0,
            'IconActive'       => false,
            'IconValue'        => '',
        ];
        if ($forSlider == false) {
            $defaults['ColorActive'] = false;
            $defaults['ColorValue'] = -1;
            $defaults['ContentColorActive'] = false;
            $defaults['ContentColorValue'] = -1;
        }
        foreach ($intervals as $i => $iv) {
            $iv = array_merge($defaults, $iv);
            if ($forSlider) {
                unset($iv['ColorActive'], $iv['ColorValue'], $iv['ContentColorActive'], $iv['ContentColorValue']);
            }
            $intervals[$i] = $iv;
        }
        return $intervals;
    }

    // Definition (wie bei CreateVarProfile()) eines bestehenden Variablenprofils, z. B. eines zur Laufzeit gepflegten; false, wenn es fehlt
    private function GetVarProfileDef(string $ident)
    {
        if (IPS_VariableProfileExists($ident) == false) {
            return false;
        }
        $prof = IPS_GetVariableProfile($ident);
        $associations = [];
        foreach ($prof['Associations'] as $a) {
            $associations[] = [
                'Wert'  => $a['Value'],
                'Name'  => $a['Name'],
                'Icon'  => $a['Icon'],
                'Farbe' => $a['Color'],
            ];
        }
        return [
            'varType'      => $prof['ProfileType'],
            'suffix'       => $prof['Suffix'],
            'min'          => $prof['MinValue'],
            'max'          => $prof['MaxValue'],
            'stepSize'     => $prof['StepSize'],
            'digits'       => $prof['Digits'],
            'icon'         => $prof['Icon'],
            'associations' => $associations,
        ];
    }

    // Darstellung (array) oder Profil (string) einer bestehenden Variable setzen, z. B. zur Laufzeit;
    //   Name und Position bleiben erhalten, geschrieben wird nur bei einer Änderung
    private function UpdateVariablePresentation(string $ident, $presentation)
    {
        if ($this->PresentationSupported() == false) {
            return true;
        }
        $varID = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
        if ($varID == false) {
            return false;
        }
        $var = IPS_GetVariable($varID);
        $cur = (array) ($var['VariablePresentation'] ?? []);
        $new = is_array($presentation) ? $presentation : ['PRESENTATION' => VARIABLE_PRESENTATION_LEGACY, 'PROFILE' => $presentation];
        ksort($cur);
        ksort($new);
        if ($cur == $new) {
            return true;
        }
        $obj = IPS_GetObject($varID);
        $r = $this->MaintainVariableChecked($ident, $obj['ObjectName'], $var['VariableType'], $presentation, $obj['ObjectPosition'], true, $errmsg);
        if ($r === false) {
            $msg = 'unable to set presentation for ' . $ident . ': ' . $errmsg;
            $this->SendDebug(__FUNCTION__, $msg, 0);
            $this->LogMessage($msg, KL_WARNING);
        }
        return $r;
    }

    // Darstellung einer bestehenden Variable neu bestimmen (wie in CommonMaintainVariable(), Aktion wie gerade gesetzt),
    //   z. B. nachdem sich ein zur Laufzeit gepflegtes Profil oder die Aktion geändert hat
    private function RefreshVariablePresentation(string $ident, string $profile)
    {
        if ($this->UsePresentation() == false) {
            return true;
        }
        $varID = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
        if ($varID == false) {
            return false;
        }
        $var = IPS_GetVariable($varID);
        $withAction = $var['VariableAction'] > 0;
        $presentation = $this->Profile2Presentation($ident, $profile, $var['VariableType'], $withAction);
        return $this->UpdateVariablePresentation($ident, $presentation ?? $profile);
    }

    // Platzhalter im Namen einer Profil-Zuordnung zerlegen (z. B. 'ab %.1f kWh');
    //   ['prefix' => …, 'suffix' => …, 'digits' => int|null] oder false ohne Platzhalter
    private function ParseProfilePlaceholder(string $name)
    {
        $marker = "\x01";
        $s = str_replace('%%', $marker, $name);
        if (preg_match('/^([^%]*)%[-+ 0#]*\d*(?:\.(\d+))?[dfFu]([^%]*)$/', $s, $r) !== 1) {
            return false;
        }
        return [
            'prefix' => str_replace($marker, '%', $r[1]),
            'suffix' => str_replace($marker, '%', $r[3]),
            'digits' => ($r[2] ?? '') != '' ? (int) $r[2] : null,
        ];
    }

    private function ScriptType2Name($scriptType)
    {
        $map = [
            SCRIPTTYPE_PHP         => 'PHP script',
            SCRIPTTYPE_FLOW        => 'Flow plan',
            SCRIPTTYPE_IPSWORKFLOW => 'Logic plan',
        ];

        if (isset($map[$scriptType])) {
            return $this->Translate($map[$scriptType]);
        }
        return false;
    }

    private function EventType2Name($eventType)
    {
        $map = [
            EVENTTYPE_TRIGGER  => 'Triggered event',
            EVENTTYPE_CYCLIC   => 'Cyclic event',
            EVENTTYPE_SCHEDULE => 'Scheduled event',
        ];

        if (isset($map[$eventType])) {
            return $this->Translate($map[$eventType]);
        }
        return false;
    }

    private function ObjectType2Name($objectType)
    {
        $map = [
            OBJECTTYPE_CATEGORY => 'Category',
            OBJECTTYPE_INSTANCE => 'Instance',
            OBJECTTYPE_VARIABLE => 'Variable',
            OBJECTTYPE_SCRIPT   => 'Script',
            OBJECTTYPE_EVENT    => 'Event',
            OBJECTTYPE_MEDIA    => 'Medium',
            OBJECTTYPE_LINK     => 'Link',
        ];

        if (isset($map[$objectType])) {
            return $this->Translate($map[$objectType]);
        }
        return false;
    }

    private function cmp_refs($a, $b)
    {
        if (isset($a['VariableIdent']) && isset($b['VariableIdent'])) {
            if (is_string($a['VariableIdent']) == false) {
                $this->SendDebug(__FUNCTION__, 'invalid VariableIdent, a=' . print_r($a, true), 0);
                return ($a['ObjektID'] < $b['ObjektID']) ? -1 : 1;
            }
            if (is_string($b['VariableIdent']) == false) {
                $this->SendDebug(__FUNCTION__, 'invalid VariableIdent, b=' . print_r($b, true), 0);
                return ($a['ObjektID'] < $b['ObjektID']) ? -1 : 1;
            }
            if ($a['VariableIdent'] != $b['VariableIdent']) {
                return (strcmp($a['VariableIdent'], $b['VariableIdent']) < 0) ? -1 : 1;
            }
        }

        if (is_string($a['ObjectArea']) == false) {
            $this->SendDebug(__FUNCTION__, 'invalid ObjectArea, a=' . print_r($a, true), 0);
            return ($a['ObjektID'] < $b['ObjektID']) ? -1 : 1;
        }
        if (is_string($b['ObjectArea']) == false) {
            $this->SendDebug(__FUNCTION__, 'invalid ObjectArea, b=' . print_r($b, true), 0);
            return ($a['ObjektID'] < $b['ObjektID']) ? -1 : 1;
        }
        if ($a['ObjectArea'] != $b['ObjectArea']) {
            return (strcmp($a['ObjectArea'], $b['ObjectArea']) < 0) ? -1 : 1;
        }

        if (is_string($a['ObjectName']) == false) {
            $this->SendDebug(__FUNCTION__, 'invalid ObjectName, a=' . print_r($a, true), 0);
            return ($a['ObjektID'] < $b['ObjektID']) ? -1 : 1;
        }
        if (is_string($b['ObjectName']) == false) {
            $this->SendDebug(__FUNCTION__, 'invalid ObjectName, b=' . print_r($b, true), 0);
            return ($a['ObjektID'] < $b['ObjektID']) ? -1 : 1;
        }
        if ($a['ObjectName'] != $b['ObjectName']) {
            return (strcmp($a['ObjectName'], $b['ObjectName']) < 0) ? -1 : 1;
        }

        return ($a['ObjektID'] < $b['ObjektID']) ? -1 : 1;
    }

    private function cmp_timer($a, $b)
    {
        if (isset($a['Name']) && isset($b['Name'])) {
            if ($a['Name'] != $b['Name']) {
                return (strcmp($a['Name'], $b['Name']) < 0) ? -1 : 1;
            }
        }

        return ($a['TimerID'] < $b['TimerID']) ? -1 : 1;
    }

    private function IsValidID($id)
    {
        return $id >= OBJECTID_MIN && $id <= OBJECTID_MAX;
    }

    // wird in ApplyChanges() aufgerufen: Referenzen neu setzen, dazu Modul-Informationen ins Debug
    private function MaintainReferences(?array $propertyNames = null)
    {
        $this->DebugModuleInformation();

        $refs = $this->GetReferenceList();
        foreach ($refs as $ref) {
            $this->UnregisterReference($ref);
        }
        if (is_array($propertyNames)) {
            foreach ($propertyNames as $name) {
                $oid = $this->ReadPropertyInteger($name);
                if ($this->IsValidID($oid)) {
                    $this->RegisterReference($oid);
                }
            }
        }
    }

    private function MaintainReferences4Script($text)
    {
        if ($text == '') {
            return;
        }
        $lines = explode(PHP_EOL, $text);
        foreach ($lines as $line) {
            $patternV = [
                '/[^!=><]=[\t ]*([0-9]{5})[^0-9]/',
                '/[\t ]*=[\t ]*([0-9]{5})[^0-9]/',
                '/\([\t ]*([0-9]{5})[^0-9]/',
            ];
            foreach ($patternV as $pattern) {
                if (preg_match_all($pattern, $line, $r)) {
                    foreach ($r[1] as $id) {
                        if ($this->IsValidID($id)) {
                            $this->RegisterReference($id);
                        }
                    }
                }
            }
        }
    }

    private function MaintainReferences4Action($action)
    {
        if (is_array($action) == false) {
            @$action = json_decode($action, true);
        }
        if (is_array($action)) {
            if (isset($action['parameters']['TARGET'])) {
                $objID = $action['parameters']['TARGET'];
                if ($this->IsValidID($objID)) {
                    $this->RegisterReference($objID);
                }
            }
            if (isset($action['parameters']['SCRIPT'])) {
                $text = $action['parameters']['SCRIPT'];
                $this->MaintainReferences4Script($text);
            }
        }
    }

    private function UnregisterMessages(array $messagesIds)
    {
        $messageList = $this->GetMessageList();
        foreach ($messageList as $objId => $msgIds) {
            foreach ($msgIds as $msgId) {
                if (in_array($msgId, $messagesIds)) {
                    $this->UnregisterMessage($objId, $msgId);
                }
            }
        }
    }

    private function RegisterObjectMessages(array $objIDs, array $messagesIds)
    {
        $messageBases = [
            OBJECTTYPE_INSTANCE => IPS_INSTANCEMESSAGE,
            OBJECTTYPE_VARIABLE => IPS_VARIABLEMESSAGE,
            OBJECTTYPE_SCRIPT   => IPS_SCRIPTMESSAGE,
            OBJECTTYPE_EVENT    => IPS_EVENTMESSAGE,
            OBJECTTYPE_MEDIA    => IPS_MEDIAMESSAGE,
            OBJECTTYPE_LINK     => IPS_LINKMESSAGE,
        ];

        foreach ($objIDs as $objID) {
            if (IPS_ObjectExists($objID)) {
                $obj = IPS_GetObject($objID);
                $objType = $obj['ObjectType'];

                if (isset($messageBases[$objType])) {
                    $messageBase = $messageBases[$objType];
                    foreach ($messagesIds as $messageId) {
                        if ($messageId > $messageBase && $messageId < ($messageBase + 100)) {
                            $this->RegisterMessage($objID, $messageId);
                        }
                    }
                }
            }
        }
    }

    private function ExplodeReferences($instID)
    {
        $inst = IPS_GetInstance($instID);
        $moduleID = $inst['ModuleInfo']['ModuleID'];
        $cID = $inst['ConnectionID'];

        $actionIDs = [];
        $actions = json_decode(IPS_GetActions(), true);
        foreach ($actions as $action) {
            if (isset($action['restrictions']['moduleID']) && is_array($action['restrictions']['moduleID'])) {
                foreach ($action['restrictions']['moduleID'] as $mID) {
                    if ($mID == $moduleID) {
                        $actionIDs[] = $action['id'];
                    }
                }
            }
        }

        // von Instanz referenzierte Objekte
        $referencing = [];
        $refIDs = (array) IPS_GetReferenceList($instID);
        foreach ($refIDs as $objID) {
            if (IPS_ObjectExists($objID) == false) {
                continue;
            }
            $obj = IPS_GetObject($objID);
            $objectType = $obj['ObjectType'];
            $objectArea = $this->ObjectType2Name($objectType);
            if ($objectArea == false) {
                $objectArea = '';
                $this->SendDebug(__FUNCTION__, 'unknown object type of ' . print_r($obj, true), 0);
            }
            switch ($objectType) {
                case OBJECTTYPE_CATEGORY:
                    $referencing[] = [
                        'ObjektID'   => $objID,
                        'ObjectType' => $objectType,
                        'ObjectArea' => $objectArea,
                        'ObjectName' => IPS_GetName($objID) . ' (' . IPS_GetName(IPS_GetParent($objID)) . ')',
                    ];
                    break;
                case OBJECTTYPE_INSTANCE:
                    $inst = IPS_GetInstance($objID);
                    $moduleType = $inst['ModuleInfo']['ModuleType'];
                    $referencing[] = [
                        'ObjektID'   => $objID,
                        'ObjectType' => $objectType,
                        'ModuleType' => $moduleType,
                        'ObjectArea' => $objectArea,
                        'ObjectName' => IPS_GetName($objID) . ' (' . IPS_GetName(IPS_GetParent($objID)) . ')',
                    ];
                    break;
                case OBJECTTYPE_VARIABLE:
                    $var = IPS_GetVariable($objID);
                    $variableType = $var['VariableType'];
                    $referencing[] = [
                        'ObjektID'     => $objID,
                        'ObjectType'   => $objectType,
                        'VariableType' => $variableType,
                        'ObjectArea'   => $objectArea,
                        'ObjectName'   => IPS_GetName($objID) . ' (' . IPS_GetName(IPS_GetParent($objID)) . ')',
                    ];
                    break;
                case OBJECTTYPE_SCRIPT:
                    $script = IPS_GetScript($objID);
                    $scriptType = $script['ScriptType'];
                    $scriptArea = $this->ScriptType2Name($scriptType);
                    if ($scriptArea == false) {
                        $scriptArea = '';
                        $this->SendDebug(__FUNCTION__, 'unknown script type of ' . print_r($script, true), 0);
                    }
                    $referencing[] = [
                        'ObjektID'   => $objID,
                        'ObjectType' => $objectType,
                        'ScriptType' => $scriptType,
                        'ObjectArea' => $scriptArea,
                        'ObjectName' => IPS_GetName($objID) . ' (' . IPS_GetName(IPS_GetParent($objID)) . ')',
                    ];
                    break;
                case OBJECTTYPE_EVENT:
                    $event = IPS_GetEvent($objID);
                    $eventType = $event['EventType'];
                    $eventArea = $this->EventType2Name($eventType);
                    if ($eventArea == false) {
                        $eventArea = '';
                        $this->SendDebug(__FUNCTION__, 'unknown event type of ' . print_r($event, true), 0);
                    }
                    $referencing[] = [
                        'ObjektID'   => $objID,
                        'ObjectType' => $objectType,
                        'EventType'  => $eventType,
                        'ObjectArea' => $eventArea,
                        'ObjectName' => IPS_GetName($objID),
                    ];
                    break;
                case OBJECTTYPE_MEDIA:
                    $media = IPS_GetMedia($objID);
                    $mediaType = $media['MediaType'];
                    $referencing[] = [
                        'ObjektID'   => $objID,
                        'ObjectType' => $objectType,
                        'MediaType'  => $mediaType,
                        'ObjectArea' => $objectArea,
                        'ObjectName' => IPS_GetName($objID) . ' (' . IPS_GetName(IPS_GetParent($objID)) . ')',
                    ];
                    break;
                case OBJECTTYPE_LINK:
                    $referencing[] = [
                        'ObjektID'   => $objID,
                        'ObjectType' => $objectType,
                        'ObjectArea' => $objectArea,
                        'ObjectName' => IPS_GetName($objID),
                    ];
                    break;
                default:
                    break;
            }
        }

        if (IPS_InstanceExists($cID)) {
            $inst = IPS_GetInstance($cID);
            $moduleType = $inst['ModuleInfo']['ModuleType'];
            $referencing[] = [
                'ObjektID'   => $cID,
                'ObjectType' => 'ParentInstance',
                'ModuleType' => $moduleType,
                'ObjectArea' => $this->Translate('Parent instance'),
                'ObjectName' => IPS_GetName($cID) . ' (' . IPS_GetName(IPS_GetParent($cID)) . ')',
            ];
        }

        usort($referencing, [__CLASS__, 'cmp_refs']);

        $ucIDs = (array) IPS_GetInstanceListByModuleID('{B69010EA-96D5-46DF-B885-24821B8C8DBD}'); // Util Control

        // Instanz referenziert durch
        $referencedBy = [];
        if (count($ucIDs) > 0) {
            @$refs = UC_FindReferences($ucIDs[0], $instID);
            if ($refs == false) {
                $refs = [];
            }
            foreach ($refs as $ref) {
                $objID = $ref['ObjectID'];
                if (IPS_ObjectExists($objID) == false) {
                    continue;
                }
                $obj = IPS_GetObject($objID);
                $objectType = $obj['ObjectType'];
                $objectArea = $this->ObjectType2Name($objectType);
                if ($objectArea == false) {
                    $objectArea = '';
                    $this->SendDebug(__FUNCTION__, 'unknown object type of ' . print_r($obj, true), 0);
                }
                switch ($objectType) {
                    case OBJECTTYPE_INSTANCE:
                        $inst = IPS_GetInstance($objID);
                        $moduleType = $inst['ModuleInfo']['ModuleType'];
                        $cID = $inst['ConnectionID'];
                        if ($cID == $instID) {
                            $objectType = 'ChildInstance';
                            $objectArea = $this->Translate('Child instance');
                        }
                        $referencedBy[] = [
                            'ObjektID'   => $objID,
                            'ObjectType' => $objectType,
                            'ModuleType' => $moduleType,
                            'ObjectArea' => $objectArea,
                            'ObjectName' => IPS_GetName($objID) . ' (' . IPS_GetName(IPS_GetParent($objID)) . ')',
                        ];
                        break;
                    case OBJECTTYPE_SCRIPT:
                        $script = IPS_GetScript($objID);
                        $scriptType = $script['ScriptType'];
                        $scriptArea = $this->ScriptType2Name($scriptType);
                        if ($scriptArea == false) {
                            $scriptArea = '';
                            $this->SendDebug(__FUNCTION__, 'unknown script type of ' . print_r($script, true), 0);
                        }
                        $referencedBy[] = [
                            'ObjektID'   => $objID,
                            'ObjectType' => $objectType,
                            'ScriptType' => $scriptType,
                            'ObjectArea' => $scriptArea,
                            'ObjectName' => IPS_GetName($objID) . ' (' . IPS_GetName(IPS_GetParent($objID)) . '), Zeile ' . $ref['LineNumber'],
                        ];
                        break;
                    case OBJECTTYPE_LINK:
                        // skip
                        break;
                    default:
                        $this->SendDebug(__FUNCTION__, 'unhandled object=' . print_r($obj, true), 0);
                        break;
                }
            }
            $objIDs = IPS_GetChildrenIDs($instID);
            foreach ($objIDs as $objID) {
                if (IPS_ObjectExists($objID) == false) {
                    continue;
                }
                $obj = IPS_GetObject($objID);
                $objectType = $obj['ObjectType'];
                if ($objectType != OBJECTTYPE_EVENT) {
                    continue;
                }
                $event = IPS_GetEvent($objID);
                $eventActionID = $event['EventActionID'];
                if (in_array($eventActionID, $actionIDs) == false) {
                    continue;
                }
                $eventType = $event['EventType'];
                $eventArea = $this->EventType2Name($eventType);
                if ($eventArea == false) {
                    $eventArea = '';
                    $this->SendDebug(__FUNCTION__, 'unknown event type of ' . print_r($event, true), 0);
                }
                $referencedBy[] = [
                    'ObjektID'   => $objID,
                    'ObjectType' => $objectType,
                    'EventType'  => $eventType,
                    'ObjectArea' => $eventArea,
                    'ObjectName' => IPS_GetName($objID),
                ];
            }
            usort($referencedBy, [__CLASS__, 'cmp_refs']);
        }

        // Verwendung der Statusvariablen
        $referencedVars = [];
        if (count($ucIDs) > 0) {
            $objIDs = IPS_GetChildrenIDs($instID);
            foreach ($objIDs as $objID) {
                if (IPS_ObjectExists($objID) == false) {
                    continue;
                }
                $obj = IPS_GetObject($objID);
                $objectType = $obj['ObjectType'];
                if ($objectType != OBJECTTYPE_VARIABLE) {
                    continue;
                }
                if ($obj['ObjectIdent'] == '') {
                    continue;
                }

                $varID = $objID;
                $varIdent = $obj['ObjectIdent'];
                $varName = IPS_GetName($objID);

                @$refs = UC_FindReferences($ucIDs[0], $objID);
                if ($refs == false) {
                    $refs = [];
                }
                foreach ($refs as $ref) {
                    $chldID = $ref['ObjectID'];
                    $chld = IPS_GetObject($chldID);
                    $objectType = $chld['ObjectType'];
                    $objectArea = $this->ObjectType2Name($objectType);
                    if ($objectArea == false) {
                        $objectArea = '';
                        $this->SendDebug(__FUNCTION__, 'unknown object type of ' . print_r($obj, true), 0);
                    }
                    switch ($objectType) {
                        case OBJECTTYPE_CATEGORY:
                            $referencedVars[] = [
                                'VariableID'    => $varID,
                                'VariableIdent' => $varIdent,
                                'VariableName'  => $varName,
                                'ObjektID'      => $chldID,
                                'ObjectType'    => $objectType,
                                'ObjectArea'    => $objectArea,
                                'ObjectName'    => IPS_GetName($chldID) . ' (' . IPS_GetName(IPS_GetParent($chldID)) . ')',
                            ];
                            break;
                        case OBJECTTYPE_INSTANCE:
                            $inst = IPS_GetInstance($chldID);
                            $moduleType = $inst['ModuleInfo']['ModuleType'];
                            $referencedVars[] = [
                                'VariableID'    => $varID,
                                'VariableIdent' => $varIdent,
                                'VariableName'  => $varName,
                                'ObjektID'      => $chldID,
                                'ObjectType'    => $objectType,
                                'ModuleType'    => $moduleType,
                                'ObjectArea'    => $objectArea,
                                'ObjectName'    => IPS_GetName($chldID) . ' (' . IPS_GetName(IPS_GetParent($chldID)) . ')',
                            ];
                            break;
                        case OBJECTTYPE_SCRIPT:
                            $script = IPS_GetScript($chldID);
                            $scriptType = $script['ScriptType'];
                            $scriptArea = $this->ScriptType2Name($scriptType);
                            if ($scriptArea == false) {
                                $scriptArea = '';
                                $this->SendDebug(__FUNCTION__, 'unknown script type of ' . print_r($script, true), 0);
                            }
                            $referencedVars[] = [
                                'VariableID'    => $varID,
                                'VariableIdent' => $varIdent,
                                'VariableName'  => $varName,
                                'ObjektID'      => $chldID,
                                'ObjectType'    => $objectType,
                                'ScriptType'    => $scriptType,
                                'ObjectArea'    => $scriptArea,
                                'ObjectName'    => IPS_GetName($chldID) . ' (' . IPS_GetName(IPS_GetParent($chldID)) . '), Zeile ' . $ref['LineNumber'],
                            ];
                            break;
                        case OBJECTTYPE_EVENT:
                            $event = IPS_GetEvent($chldID);
                            $eventType = $event['EventType'];
                            $eventArea = $this->EventType2Name($eventType);
                            if ($eventArea == false) {
                                $eventArea = '';
                                $this->SendDebug(__FUNCTION__, 'unknown event type of ' . print_r($event, true), 0);
                            }
                            $referencedVars[] = [
                                'VariableID'    => $varID,
                                'VariableIdent' => $varIdent,
                                'VariableName'  => $varName,
                                'ObjektID'      => $chldID,
                                'ObjectType'    => $objectType,
                                'EventType'     => $eventType,
                                'ObjectArea'    => $eventArea,
                                'ObjectName'    => IPS_GetName($chldID),
                            ];
                            break;
                        default:
                            break;
                    }
                }
            }
            usort($referencedVars, [__CLASS__, 'cmp_refs']);
        }

        // Timer der Instanz
        $referencedTimer = [];
        $timerList = IPS_GetTimerList();
        foreach ($timerList as $t) {
            @$timer = IPS_GetTimer($t);
            if ($timer == false) {
                continue;
            }
            if ($timer['InstanceID'] != $this->InstanceID) {
                continue;
            }

            $duration = $this->seconds2duration($timer['Interval'] / 1000);
            if ($duration == '') {
                $duration = '-';
            }
            $ts = $timer['NextRun'];
            $nextRun = $ts > 0 ? date('d.m.Y H:i:s', $ts) : '-';
            $ts = $timer['LastRun'];
            $lastRun = $ts > 0 ? date('d.m.Y H:i:s', $ts) : '-';
            $referencedTimer[] = [
                'TimerID'  => $timer['TimerID'],
                'Name'     => $timer['Name'],
                'interval' => $duration,
                'nextRun'  => $nextRun,
                'lastRun'  => $lastRun,
            ];
        }
        usort($referencedTimer, [__CLASS__, 'cmp_Timer']);

        $r = [
            'Referencing'     => $referencing,
            'ReferencedBy'    => $referencedBy,
            'ReferencedVars'  => $referencedVars,
            'ReferencedTimer' => $referencedTimer,
        ];

        return $r;
    }

    private function PopupMessage(string $text)
    {
        $this->UpdateFormField('MessagePopup_text', 'caption', $text);
        $this->UpdateFormField('MessagePopup', 'visible', true);
    }

    // Tabelle „Ressourcenverbrauch“ (heute und die letzten Tage, aus Attribut ModuleStats)
    // Höhe einer Liste im Formular: so viele Zeilen wie Einträge, mindestens $min, höchstens $max – darüber scrollt die Liste
    private function FormRowCount(array $values, int $min = 5, int $max = 20): int
    {
        return max($min, min(count($values), $max));
    }

    private function GetResourceUsageValues()
    {
        $values = [];

        @$stats = $this->ReadAttributeString('ModuleStats');
        @$stats = json_decode((string) $stats, true);
        if ($stats == false) {
            $stats = [];
        }

        $current = isset($stats['current']) ? $stats['current'] : [];
        $values[] = [
            'date'         => $this->Translate('today'),
            'cnt'          => (int) $this->GetArrayElem($current, 'cnt', 0),
            'memory_avg'   => $this->size2str((int) $this->GetArrayElem($current, 'memory.avg', 0)),
            'memory_min'   => $this->size2str((int) $this->GetArrayElem($current, 'memory.min', 0)),
            'memory_max'   => $this->size2str((int) $this->GetArrayElem($current, 'memory.max', 0)),
            'duration_avg' => $this->msec2str((int) $this->GetArrayElem($current, 'duration.avg', 0)),
            'duration_min' => $this->msec2str((int) $this->GetArrayElem($current, 'duration.min', 0)),
            'duration_max' => $this->msec2str((int) $this->GetArrayElem($current, 'duration.max', 0)),
        ];

        $daily = isset($stats['daily']) ? $stats['daily'] : [];
        foreach (array_reverse($daily) as $day) {
            $values[] = [
                'date'         => date('d.m.Y', $day['date']),
                'cnt'          => (int) $this->GetArrayElem($day, 'cnt', 0),
                'memory_avg'   => $this->size2str((int) $this->GetArrayElem($day, 'memory.avg', 0)),
                'memory_min'   => $this->size2str((int) $this->GetArrayElem($day, 'memory.min', 0)),
                'memory_max'   => $this->size2str((int) $this->GetArrayElem($day, 'memory.max', 0)),
                'duration_avg' => $this->msec2str((int) $this->GetArrayElem($day, 'duration.avg', 0)),
                'duration_min' => $this->msec2str((int) $this->GetArrayElem($day, 'duration.min', 0)),
                'duration_max' => $this->msec2str((int) $this->GetArrayElem($day, 'duration.max', 0)),
            ];
        }

        return $values;
    }

    private function CommonRequestAction(string $ident, $params)
    {
        $r = false;
        switch ($ident) {
            case 'UnmaskSecrets':
                $this->SetUnmaskSecrets((int) $params);
                $this->UpdateUnmaskSecretsFormItems();
                $r = true;
                break;
            case 'SecretFormItem':
                $this->SecretFormItemAction((string) $params);
                $r = true;
                break;
            case 'UpdateFormField':
                $jparams = json_decode($params, true);
                if (isset($jparams['field']) && isset($jparams['param']) && isset($jparams['value'])) {
                    $this->UpdateFormField($jparams['field'], $jparams['param'], $jparams['value']);
                    // Spezialhandling zB für GetReferencesFormAction()
                    if (strncmp($jparams['field'], 'openObject_', strlen('openObject_')) == 0 && $jparams['param'] == 'objectID') {
                        $this->UpdateFormField($jparams['field'], 'visible', $jparams['value'] ? true : false);
                    }
                } else {
                    $this->SendDebug(__FUNCTION__, 'params must include field, param, value', 0);
                }
                $r = true;
                break;
            case 'UpdateFormData':
                $jparams = json_decode($params, true);
                if (isset($jparams['area'])) {
                    switch ($jparams['area']) {
                        case 'References':
                            $v = $this->ExplodeReferences($this->InstanceID);
                            foreach (['ReferencedBy', 'Referencing', 'ReferencedVars', 'ReferencedTimer'] as $ident) {
                                $this->UpdateFormField($ident, 'values', json_encode($v[$ident]));
                                $this->UpdateFormField($ident, 'rowCount', $this->FormRowCount($v[$ident]));
                            }
                            break;
                        case 'ModuleActivity':
                            $logV = $this->ReadModuleActivity();
                            $this->UpdateFormField('ModuleActivity', 'values', json_encode($logV));
                            $this->UpdateFormField('ModuleActivity', 'rowCount', $this->FormRowCount($logV));
                            break;
                        case 'InstanceInfo':
                            $s = $this->InstanceInfo($this->InstanceID);
                            $this->UpdateFormField('InstanceInfo', 'caption', $s);
                            // no break
                        case 'InstanceInfo_Resources':
                            $values = $this->GetResourceUsageValues();
                            $this->UpdateFormField('InstanceInfo_Resources', 'values', json_encode($values));
                            $this->UpdateFormField('InstanceInfo_Resources', 'rowCount', $this->FormRowCount($values));
                            break;
                        case 'ModuleInformation':
                            $s = $this->InstanceInfo($this->InstanceID);
                            $this->UpdateFormField('ModuleInformation', 'caption', $s);
                            break;
                        case 'ResourceUsage':
                            $values = $this->GetResourceUsageValues();
                            $this->UpdateFormField('ResourceUsage', 'values', json_encode($values));
                            $this->UpdateFormField('ResourceUsage', 'rowCount', $this->FormRowCount($values));
                            break;
                        default:
                            $this->SendDebug(__FUNCTION__, 'unsupported area ' . $jparams['area'], 0);
                            break;
                    }
                }
                $r = true;
                break;
            case 'InstallVarProfiles':
                $this->InstallVarProfiles(true);
                $r = true;
                break;
            case 'DeleteVarProfiles':
                $this->DeleteVarProfiles();
                $r = true;
                break;
            case 'ShowApiCallStats':
                $this->ShowApiCallStats();
                $r = true;
                break;
            case 'ClearApiCallStats':
                $this->ClearApiCallStats();
                $r = true;
                break;
            case 'ShowObservations':
                $this->ShowObservations();
                $r = true;
                break;
            case 'ClearObservations':
                $this->ClearObservations();
                $r = true;
                break;
            case 'RefreshDataCache':
                $this->RefreshDataCache();
                $r = true;
                break;
            case 'ClearModuleStats':
                $this->ClearModuleStats();
                $r = true;
                break;
            case 'PopupMessage':
                $this->PopupMessage($params);
                $r = true;
                break;
            case 'CompleteUpdate':
                $this->CompleteUpdate();
                $r = true;
                break;
            default:
                break;
        }
        return $r;
    }

    private function GetModuleDir()
    {
        return $this->ModuleDir;
    }

    private function GetModulePrefix()
    {
        $inst = IPS_GetInstance($this->InstanceID);
        $mod = IPS_GetModule($inst['ModuleInfo']['ModuleID']);
        return $mod['Prefix'];
    }

    private function GetReferencesFormAction()
    {
        $onClick_ReferencedBy = 'IPS_RequestAction($id, "UpdateFormField", json_encode(["field" => "openObject_ReferencedBy", "param" => "objectID", "value" => $ReferencedBy["ObjektID"]]));';
        $onClick_Referencing = 'IPS_RequestAction($id, "UpdateFormField", json_encode(["field" => "openObject_Referencing", "param" => "objectID", "value" => $Referencing["ObjektID"]]));';
        $onClick_ReferencedVars = 'IPS_RequestAction($id, "UpdateFormField", json_encode(["field" => "openObject_ReferencedVars", "param" => "objectID", "value" => $ReferencedVars["ObjektID"]]));';
        $formAction = [
            'type'    => 'ExpansionPanel',
            'caption' => 'References',
            'items'   => [
                [
                    'type'    => 'ColumnLayout',
                    'items'   => [
                        [
                            'type'     => 'List',
                            'name'     => 'ReferencedBy',
                            'columns'  => [
                                [
                                    'name'     => 'ObjektID',
                                    'width'    => '100px',
                                    'caption'  => 'Object',
                                    'onClick'  => $onClick_ReferencedBy,
                                ],
                                [
                                    'name'     => 'ObjectArea',
                                    'width'    => '200px',
                                    'caption'  => 'Area',
                                    'onClick'  => $onClick_ReferencedBy,
                                ],
                                [
                                    'name'     => 'ObjectName',
                                    'width'    => 'auto',
                                    'caption'  => 'Name',
                                    'onClick'  => $onClick_ReferencedBy,
                                ],
                            ],
                            'add'      => false,
                            'delete'   => false,
                            'rowCount' => 1,
                            'values'   => [],
                            'caption'  => 'Objects using the instance',
                        ],
                        [
                            'type'     => 'OpenObjectButton',
                            'objectID' => 0,
                            'visible'  => false,
                            'name'     => 'openObject_ReferencedBy',
                            'caption'  => 'Open object',
                        ],
                    ],
                ],
                [
                    'type'    => 'ColumnLayout',
                    'items'   => [
                        [
                            'type'     => 'List',
                            'name'     => 'Referencing',
                            'columns'  => [
                                [
                                    'name'     => 'ObjektID',
                                    'width'    => '100px',
                                    'caption'  => 'Object',
                                    'onClick'  => $onClick_Referencing,
                                ],
                                [
                                    'name'     => 'ObjectArea',
                                    'width'    => '200px',
                                    'caption'  => 'Area',
                                    'onClick'  => $onClick_Referencing,
                                ],
                                [
                                    'name'     => 'ObjectName',
                                    'width'    => 'auto',
                                    'caption'  => 'Name',
                                    'onClick'  => $onClick_Referencing,
                                ],
                            ],
                            'add'      => false,
                            'delete'   => false,
                            'rowCount' => 1,
                            'values'   => [],
                            'caption'  => 'by instance used objects',
                        ],
                        [
                            'type'     => 'OpenObjectButton',
                            'objectID' => 0,
                            'visible'  => false,
                            'name'     => 'openObject_Referencing',
                            'caption'  => 'Open object',
                        ],
                    ],
                ],

                [
                    'type'    => 'ColumnLayout',
                    'items'   => [
                        [
                            'type'     => 'List',
                            'name'     => 'ReferencedVars',
                            'columns'  => [
                                [
                                    'name'     => 'VariableID',
                                    'width'    => '100px',
                                    'caption'  => 'Variable',
                                    'onClick'  => $onClick_ReferencedVars,
                                ],
                                [
                                    'name'     => 'VariableIdent',
                                    'width'    => '200px',
                                    'caption'  => 'Ident',
                                    'onClick'  => $onClick_ReferencedVars,
                                ],
                                [
                                    'name'     => 'VariableName',
                                    'width'    => '300px',
                                    'caption'  => 'Name',
                                    'onClick'  => $onClick_ReferencedVars,
                                ],
                                [
                                    'name'     => 'ObjektID',
                                    'width'    => '100px',
                                    'caption'  => 'Object',
                                    'onClick'  => $onClick_ReferencedVars,
                                ],
                                [
                                    'name'     => 'ObjectArea',
                                    'width'    => '200px',
                                    'caption'  => 'Area',
                                    'onClick'  => $onClick_ReferencedVars,
                                ],
                                [
                                    'name'     => 'ObjectName',
                                    'width'    => 'auto',
                                    'caption'  => 'Name',
                                    'onClick'  => $onClick_ReferencedVars,
                                ],
                            ],
                            'add'      => false,
                            'delete'   => false,
                            'rowCount' => 1,
                            'values'   => [],
                            'caption'  => 'Referenced statusvariables',
                        ],
                        [
                            'type'     => 'OpenObjectButton',
                            'objectID' => 0,
                            'visible'  => false,
                            'name'     => 'openObject_ReferencedVars',
                            'caption'  => 'Open object',
                        ],
                    ],
                ],

                [
                    'type'    => 'ColumnLayout',
                    'items'   => [
                        [
                            'type'     => 'List',
                            'name'     => 'ReferencedTimer',
                            'columns'  => [
                                [
                                    'name'     => 'TimerID',
                                    'width'    => '100px',
                                    'caption'  => 'Timer',
                                ],
                                [
                                    'name'     => 'Name',
                                    'width'    => '300px',
                                    'caption'  => 'Ident',
                                ],
                                [
                                    'name'     => 'interval',
                                    'width'    => '100px',
                                    'caption'  => 'Interval',
                                ],
                                [
                                    'name'     => 'nextRun',
                                    'width'    => '200px',
                                    'caption'  => 'Next run',
                                ],
                                [
                                    'name'     => 'lastRun',
                                    'width'    => '200px',
                                    'caption'  => 'Last run',
                                ],
                            ],
                            'add'      => false,
                            'delete'   => false,
                            'rowCount' => 1,
                            'values'   => [],
                            'caption'  => 'Timer information',
                        ],
                    ],
                ],

                [
                    'type'    => 'Button',
                    'caption' => 'Refresh panel',
                    'onClick' => 'IPS_RequestAction($id, "UpdateFormData", json_encode(["area" => "References"]));',
                ],
            ],
            'expanded' => false,
            'onClick'  => 'IPS_RequestAction($id, "UpdateFormData", json_encode(["area" => "References"]));',
        ];
        return $formAction;
    }

    private function PushCallChain(string $func)
    {
        if (isset($_IPS['thread']) == false) {
            foreach (IPS_GetScriptThreadList() as $t => $i) {
                $thread = IPS_GetScriptThread($i);
                if ($thread['ThreadID'] == $_IPS['THREAD']) {
                    $_IPS['thread'] = $thread;
                    break;
                }
            }
        }

        $stack = isset($_IPS['stack']) ? (array) $_IPS['stack'] : [];
        $c = count($stack);
        if ($c == 0 || ($stack[$c - 1]['class'] != __CLASS__ || $stack[$c - 1]['func'] != $func)) {
            $stack[] = [
                'class'      => __CLASS__,
                'func'       => $func,
                'InstanceID' => $this->InstanceID,
            ];
        }
        $_IPS['stack'] = $stack;

        $chain = isset($_IPS['chain']) ? $_IPS['chain'] : [];
        if ($chain == []) {
            if (isset($_IPS['VARIABLE'])) {
                array_push($chain, $_IPS['VARIABLE']);
            }
            if (isset($_IPS['EVENT'])) {
                array_push($chain, $_IPS['EVENT']);
            }
            if (isset($_IPS['thread']['ScriptID']) && $_IPS['thread']['ScriptID'] > 0) {
                array_push($chain, $_IPS['thread']['ScriptID']);
            }
        }
        if ($chain == [] || end($chain) != $this->InstanceID) {
            array_push($chain, $this->InstanceID);
        }
        $_IPS['chain'] = $chain;
        // $this->SendDebug(__FUNCTION__, 'func=' . $func . ', _IPS=' . print_r($_IPS, true), 0);
    }

    private function PopCallChain(string $func)
    {
        $stack = isset($_IPS['stack']) ? (array) $_IPS['stack'] : [];
        $c = count($stack);
        if ($c > 0 && $stack[$c - 1]['class'] == __CLASS__ && $stack[$c - 1]['func'] == $func) {
            array_pop($stack);
        }
        $_IPS['stack'] = $stack;

        $chain = isset($_IPS['chain']) ? $_IPS['chain'] : [];
        if (end($chain) == $this->InstanceID) {
            array_pop($chain);
        }
        $_IPS['chain'] = $chain;
        // $this->SendDebug(__FUNCTION__, 'func=' . $func . ', _IPS=' . print_r($_IPS, true), 0);
    }

    private function PrintCallChain(bool $complete)
    {
        $cause = isset($_IPS['ENVIRONMENT']) ? $_IPS['ENVIRONMENT'] : $_IPS['SENDER'];
        if (in_array($cause, ['PHPModule', 'RunScript'])) {
            $stack = isset($_IPS['stack']) ? (array) $_IPS['stack'] : [];
            $c = count($stack);
            if ($c > 0) {
                $cause = $stack[$c - 1]['func'];
            }
        }

        $chain = isset($_IPS['chain']) ? $_IPS['chain'] : [];
        if ($complete == false && end($chain) == $this->InstanceID) {
            array_pop($chain);
        }

        $chainS = [];
        foreach ($chain as $objID) {
            $obj = IPS_GetObject($objID);
            $objectType = $obj['ObjectType'];
            $objectArea = $this->ObjectType2Name($objectType);
            if ($objectArea == false) {
                $objectArea = '';
                $this->SendDebug(__FUNCTION__, 'unknown object type of ' . print_r($obj, true), 0);
            }
            switch ($objectType) {
                case OBJECTTYPE_CATEGORY:
                case OBJECTTYPE_INSTANCE:
                case OBJECTTYPE_VARIABLE:
                case OBJECTTYPE_SCRIPT:
                case OBJECTTYPE_MEDIA:
                    $chainS[] = $objectArea . ' #' . $objID . ' ' . IPS_GetName($objID) . ' (' . IPS_GetName(IPS_GetParent($objID)) . ')';
                    break;
                case OBJECTTYPE_EVENT:
                case OBJECTTYPE_LINK:
                    $chainS[] = $objectArea . ' #' . $objID . ' ' . IPS_GetName($objID);
                    break;
                default:
                    break;
            }
        }
        $this->SendDebug(__FUNCTION__, 'cause=' . $cause . ', chain=' . print_r($chainS, true), 0);

        $s = $cause;
        if ($chain != []) {
            $s .= '[' . implode(',', $chain) . ']';
        }
        return $s;
    }

    private function GetTimerByName(string $name)
    {
        $timerList = IPS_GetTimerList();
        foreach ($timerList as $t) {
            @$timer = IPS_GetTimer($t);
            if ($timer == false) {
                continue;
            }
            if ($timer['InstanceID'] == $this->InstanceID && $timer['Name'] == $name) {
                return $timer;
            }
        }
        return false;
    }

    private function PrintTimer(string $name)
    {
        $s = '';
        $timer = $this->GetTimerByName($name);
        if ($timer != false) {
            $s = 'timer=' . $timer['Name'] . '(' . $timer['TimerID'] . ')';

            $duration = $this->seconds2duration($timer['Interval'] / 1000);
            if ($duration == '') {
                $duration = '-';
            }
            $s .= ', interval=' . $duration;

            $ts = $timer['NextRun'];
            if ($ts) {
                if ($timer['Running']) {
                    $ts = time() + ($timer['Interval'] / 1000);
                }
                if (date('d.m.Y', $ts) == date('d.m.Y')) {
                    $s .= ', next=' . date('H:i:s', $ts);
                } else {
                    $s .= ', next=' . date('d.m.y H:i:s', $ts);
                }
            }
        }
        return $s;
    }

    private function MaintainTimer(string $name, int $msec)
    {
        if ($msec < 0) {
            $this->SendDebug(__FUNCTION__, 'timer ' . $name . ' is to be set ' . $msec . 'ms - this is not permitted', 0);
            $msec = 0;
        }
        $this->SetTimerInterval($name, $msec);
        $this->SendDebug(__FUNCTION__, $this->PrintTimer($name), 0);
    }

    private function MaintainStatus(int $status)
    {
        if ($this->GetStatus() != $status) {
            $this->SetStatus($status);
            $this->SendDebug(__FUNCTION__, 'change status to ' . $this->GetStatus() . '(' . $this->GetStatusText() . ')', 0);
        }
    }

    private function version2num($version)
    {
        if (is_array($version)) {
            $version = isset($version['Version']) ? $version['Version'] : '';
        }
        $r = explode('.', $version);
        $num = 0;
        for ($i = 0; $i < 3; $i++) {
            $num *= 1000;
            $num += isset($r[$i]) ? intval($r[$i]) : 0;
        }
        return $num;
    }

    private function version2str($info)
    {
        $s = '';
        if (is_array($info) && isset($info['Version'])) {
            $s .= $info['Version'];
            if (isset($info['Build']) && $info['Build'] > 0) {
                $s .= '#' . $info['Build'];
            }
            if (isset($info['Date']) && $info['Date'] > 0) {
                $s .= ' (' . date('d.m.Y H:i:s', $info['Date']) . ')';
            }
        }
        return $s;
    }

    private function GetModuleVersion()
    {
        @$updateInfo = $this->ReadAttributeString('UpdateInfo');
        $oldInfo = json_decode($updateInfo != false ? $updateInfo : '', true);
        if ($oldInfo == false) {
            $inst = IPS_GetInstance($this->InstanceID);
            $mod = IPS_GetModule($inst['ModuleInfo']['ModuleID']);
            $lib = IPS_GetLibrary($mod['LibraryID']);
            $oldInfo = [
                'Version' => $lib['Version'],
                'Build'   => $lib['Build'],
                'Date'    => $lib['Date'],
                'tstamp'  => time(),
            ];
        }
        $oldVersion = $this->version2str($oldInfo);
        return $oldVersion;
    }

    private function CheckUpdate()
    {
        $inst = IPS_GetInstance($this->InstanceID);
        $mod = IPS_GetModule($inst['ModuleInfo']['ModuleID']);
        $lib = IPS_GetLibrary($mod['LibraryID']);

        @$updateInfo = $this->ReadAttributeString('UpdateInfo');
        $oldInfo = json_decode($updateInfo != false ? $updateInfo : '', true);
        if ($oldInfo == false || isset($oldInfo['Version']) == false) {
            $this->SendDebug(__FUNCTION__, 'no old version saved, force current', 0);
            $migrated = is_array($oldInfo) ? ($oldInfo['Migrated'] ?? null) : null;
            $oldInfo = [
                'Version' => $lib['Version'],
                'Build'   => $lib['Build'],
                'Date'    => $lib['Date'],
                'tstamp'  => time(),
            ];
            if ($migrated !== null) {
                $oldInfo['Migrated'] = $migrated;
            }
            $this->WriteAttributeString('UpdateInfo', json_encode($oldInfo));
            return false;
        }
        $oldVersion = $this->version2str($oldInfo);

        // 'Migrated' (aus Migrate()) bleibt erhalten; ein dort geschriebenes Attribut wird erst hier gespeichert
        if (isset($oldInfo['Migrated'])) {
            $this->WriteAttributeString('UpdateInfo', json_encode($oldInfo));
        }

        $newInfo = [
            'Version' => $lib['Version'],
            'Build'   => $lib['Build'],
            'Date'    => $lib['Date'],
        ];
        $newVersion = $this->version2str($newInfo);

        $m = 'old=' . $oldVersion . ', new=' . $newVersion;

        $eq = $oldVersion == $newVersion;
        if ($eq == true) {
            $this->SendDebug(__FUNCTION__, 'equal version (' . $m . ')', 0);
            return '';
        }

        if (method_exists($this, 'CheckModuleUpdate')) {
            $r = $this->CheckModuleUpdate($oldInfo, $newInfo);
            if ($r != []) {
                $this->SendDebug(__FUNCTION__, 'different version, something todo (' . $m . ')', 0);
                $s = $this->Translate('Still something to do to complete the update') . PHP_EOL;
                foreach ($r as $p) {
                    $s .= '- ' . $p . PHP_EOL;
                }

                $s .= PHP_EOL;
                $s .= PHP_EOL;

                $s .= $this->Translate('old version') . ': ' . ($oldVersion != '' ? $oldVersion : $this->Translate('unknown')) . PHP_EOL;
                $s .= $this->Translate('new version') . ': ' . $newVersion . PHP_EOL;

                $s .= PHP_EOL;
                $s .= PHP_EOL;

                $s .= $this->Translate('The use of possible affected status variables can be checked in the expansion panel "References"') . PHP_EOL;
                $s .= PHP_EOL;

                $s .= $this->Translate('Press button \'Complete update\' to carry out the required work');
                return $s;
            }
        }

        $this->SendDebug(__FUNCTION__, 'different version, nothing todo (' . $m . ')', 0);

        $newInfo['tstamp'] = time();
        if (isset($oldInfo['Migrated'])) {
            $newInfo['Migrated'] = $oldInfo['Migrated'];
        }
        $this->WriteAttributeString('UpdateInfo', json_encode($newInfo));

        return '';
    }

    private function CompleteUpdate()
    {
        $inst = IPS_GetInstance($this->InstanceID);
        $mod = IPS_GetModule($inst['ModuleInfo']['ModuleID']);
        $lib = IPS_GetLibrary($mod['LibraryID']);

        @$updateInfo = $this->ReadAttributeString('UpdateInfo');
        $oldInfo = json_decode($updateInfo != false ? $updateInfo : '', true);
        if ($oldInfo == false) {
            $oldInfo = [];
        }
        $oldVersion = $this->version2str($oldInfo);

        $newInfo = [
            'Version' => $lib['Version'],
            'Build'   => $lib['Build'],
            'Date'    => $lib['Date'],
        ];
        $newVersion = $this->version2str($newInfo);

        $m = 'old=' . $oldVersion . ', new=' . $newVersion;

        $eq = $oldVersion == $newVersion;

        if ($eq == true) {
            $this->SendDebug(__FUNCTION__, 'equal version, nothing todo (' . $m . ')', 0);
        } else {
            if (method_exists($this, 'CompleteModuleUpdate')) {
                $r = $this->CompleteModuleUpdate($oldInfo, $newInfo);
                if ($r != false) {
                    $this->SendDebug(__FUNCTION__, 'unable to complete the update (' . $m . ') => ' . $r, 0);

                    $s = $this->Translate('Unable to complete the update') . PHP_EOL;
                    $s .= PHP_EOL;
                    $s .= $r . PHP_EOL;
                    $s .= PHP_EOL;
                    $s .= PHP_EOL;
                    $s .= $this->Translate('old version') . ': ' . ($oldVersion != '' ? $oldVersion : $this->Translate('unknown')) . PHP_EOL;
                    $s .= $this->Translate('new version') . ': ' . $newVersion . PHP_EOL;
                    $s .= PHP_EOL;
                    $s .= PHP_EOL;
                    $s .= $this->Translate('please contact the author') . PHP_EOL;
                    $this->RequestAction('PopupMessage', $s);

                    return false;
                }
                $this->SendDebug(__FUNCTION__, 'update completed (' . $m . ')', 0);
            } else {
                $this->SendDebug(__FUNCTION__, 'different version but nothing done (' . $m . ')', 0);
            }
        }

        $newInfo['tstamp'] = time();
        if (isset($oldInfo['Migrated'])) {
            $newInfo['Migrated'] = $oldInfo['Migrated'];
        }
        $this->WriteAttributeString('UpdateInfo', json_encode($newInfo));

        IPS_ApplyChanges($this->InstanceID);

        // Reihenfolgeproblem: im ApplyChanges() wird der Status auf != IS_UPDATEUNCOMPLETED gesetzt, da ist
        // aber die ConfigurationForm mit dem Hinweis auf ein ausstehendes Update schon erstellt
        $this->ReloadForm();

        return true;
    }

    private function GetCompleteUpdateFormAction()
    {
        $formAction = [
            'type'    => 'Button',
            'caption' => 'Complete update',
            'onClick' => 'IPS_RequestAction($id, "CompleteUpdate", "");',
        ];
        return $formAction;
    }

    private function CheckPrerequisites()
    {
        $s = '';
        $r = [];

        if (method_exists($this, 'CheckModulePrerequisites')) {
            $r = $this->CheckModulePrerequisites();
        }

        if ($r != []) {
            $s = $this->Translate('The following system prerequisites are missing') . ': ' . PHP_EOL;
            foreach ($r as $p) {
                $s .= '- ' . $p . PHP_EOL;
            }
        }

        return $s;
    }

    private function CheckConfiguration()
    {
        $s = '';
        $r = [];

        if (method_exists($this, 'CheckModuleConfiguration')) {
            $r = $this->CheckModuleConfiguration();
        }

        if ($r != []) {
            $s = $this->Translate('The following points of the configuration are incorrect') . ':' . PHP_EOL;
            foreach ($r as $p) {
                $s .= '- ' . $p . PHP_EOL;
            }
        }

        return $s;
    }

    private function GetCommonFormElements($title)
    {
        $formElements = [];

        $formElements[] = [
            'type'    => 'PopupAlert',
            'name'    => 'MessagePopup',
            'visible' => false,
            'popup'   => [
                'items'   => [
                    [
                        'type'    => 'Label',
                        'name'    => 'MessagePopup_text',
                        'caption' => '',
                    ],
                ],
            ],
        ];

        if (method_exists($this, 'GetBrandImage')) {
            $formElements[] = [
                'type'  => 'Image',
                'image' => 'data:image/png;base64,' . $this->GetBrandImage()
            ];
        }

        $items = [];
        if ($title != '') {
            $items[] = [
                'type'    => 'Label',
                'caption' => $title,
            ];
        }
        $items[] = [
            'type'    => 'Label',
            'italic'  => true,
            'caption' => $this->GetModuleVersionText(),
        ];
        $formElements[] = [
            'type'   => 'RowLayout',
            'halign' => 'between',
            'items'  => $items,
        ];

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            $s = $this->CheckUpdate();
            if ($s != '') {
                $formElements[] = [
                    'type'    => 'Label',
                    'caption' => $s,
                ];
            }
            return $formElements;
        }

        $inst = IPS_GetInstance($this->InstanceID);
        $mod = IPS_GetModule($inst['ModuleInfo']['ModuleID']);
        if ($mod['ParentRequirements'] != []) {
            if ($this->HasActiveParent() == false) {
                $formElements[] = [
                    'type'    => 'Label',
                    'caption' => 'Instance has no active parent instance',
                ];
            }
        }

        @$s = $this->CheckConfiguration();
        if ($s != '') {
            $formElements[] = [
                'type'    => 'Label',
                'caption' => $s,
            ];
            $formElements[] = [
                'type'    => 'Label',
            ];
        }

        @$s = $this->CheckPrerequisites();
        if ($s != '') {
            $formElements[] = [
                'type'    => 'Label',
                'caption' => $s,
            ];
            $formElements[] = [
                'type'    => 'Label',
            ];
        }

        return $formElements;
    }

    public static $IS_INVALIDPREREQUISITES = IS_EBASE + 1;
    public static $IS_UPDATEUNCOMPLETED = IS_EBASE + 2;
    public static $IS_INVALIDCONFIG = IS_EBASE + 3;
    public static $IS_NOSYMCONCONNECT = IS_EBASE + 4;

    private function GetCommonFormStatus()
    {
        $formStatus = [
            ['code' => IS_CREATING, 'icon' => 'inactive', 'caption' => 'Instance getting created'],
            ['code' => IS_ACTIVE, 'icon' => 'active', 'caption' => 'Instance is active'],
            ['code' => IS_DELETING, 'icon' => 'inactive', 'caption' => 'Instance is deleted'],
            ['code' => IS_INACTIVE, 'icon' => 'inactive', 'caption' => 'Instance is inactive'],
            ['code' => IS_NOTCREATED, 'icon' => 'inactive', 'caption' => 'Instance is not created'],

            ['code' => self::$IS_INVALIDPREREQUISITES, 'icon' => 'error', 'caption' => 'Instance is inactive (invalid preconditions)'],
            ['code' => self::$IS_UPDATEUNCOMPLETED, 'icon' => 'error', 'caption' => 'Instance is inactive (update not completed)'],
            ['code' => self::$IS_INVALIDCONFIG, 'icon' => 'error', 'caption' => 'Instance is inactive (invalid configuration)'],
            ['code' => self::$IS_NOSYMCONCONNECT, 'icon' => 'error', 'caption' => 'Instance is inactive (no Symcon-Connect)']
        ];

        return $formStatus;
    }

    private function ReadModuleActivity()
    {
        $logV = json_decode($this->GetBuffer('moduleActivity'), true);
        if ($logV == false) {
            $logV = [];
        }
        return $logV;
    }

    private function AddModuleActivity(string $log, int $maxLen = 20)
    {
        $oldLogV = $this->ReadModuleActivity();
        $newLogV = [];
        if ($log != '') {
            $newLogV[] = [
                'tstamp' => date('d.m.Y H:i:s', time()),
                'log'    => $log,
            ];
        }
        foreach ($oldLogV as $ent) {
            if (strlen(json_encode($newLogV)) + strlen(json_encode($ent)) > 8000) {
                break;
            }
            $newLogV[] = $ent;
            if (count($newLogV) == $maxLen) {
                break;
            }
        }
        // $this->SendDebug(__FUNCTION__, 'log=' . $log . ', newLogV='. print_r($newLogV, true), 0);
        $this->SetBuffer('moduleActivity', json_encode($newLogV));
    }

    private function GetModuleActivityFormAction()
    {
        $logV = $this->ReadModuleActivity();

        $formAction = [
            'type'    => 'ExpansionPanel',
            'caption' => 'Module activity',
            'items'   => [
                [
                    'type'     => 'List',
                    'name'     => 'ModuleActivity',
                    'columns'  => [
                        [
                            'name'     => 'tstamp',
                            'width'    => '160px',
                            'caption'  => 'Timestamp',
                        ],
                        [
                            'name'     => 'log',
                            'width'    => 'auto',
                            'caption'  => 'Activity',
                        ],
                    ],
                    'add'      => false,
                    'delete'   => false,
                    'rowCount' => count($logV) > 0 ? count($logV) : 1,
                    'values'   => $logV,
                    'caption'  => '',
                ],

                [
                    'type'    => 'Button',
                    'caption' => 'Refresh panel',
                    'onClick' => 'IPS_RequestAction($id, "UpdateFormData", json_encode(["area" => "ModuleActivity"]));',
                ],
            ],
            'onClick' => 'IPS_RequestAction($id, "UpdateFormData", json_encode(["area" => "ModuleActivity"]));',
        ];
        return $formAction;
    }

    private function SetVariableLogging(string $ident, int $aggregationType)
    {
        @$varID = $this->GetIDForIdent($ident);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'missing variable ' . $ident, 0);
            return false;
        }
        $archivIDs = (array) IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}'); // Archive Control
        if (count($archivIDs) == 0) {
            return false;
        }
        $reAggregate = AC_GetLoggingStatus($archivIDs[0], $varID) == false || AC_GetAggregationType($archivIDs[0], $varID) != $aggregationType;
        AC_SetLoggingStatus($archivIDs[0], $varID, true);
        AC_SetAggregationType($archivIDs[0], $varID, $aggregationType);
        if ($reAggregate) {
            AC_ReAggregateVariable($archivIDs[0], $varID);
        }
        return true;
    }

    private function UnsetVariableLogging(string $ident)
    {
        @$varID = $this->GetIDForIdent($ident);
        if ($varID == false) {
            $this->SendDebug(__FUNCTION__, 'missing variable ' . $ident, 0);
            return false;
        }
        $archivIDs = (array) IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}'); // Archive Control
        if (count($archivIDs) == 0) {
            return false;
        }
        AC_SetLoggingStatus($archivIDs[0], $varID, false);
        return true;
    }

    private function ReadApiCallStats()
    {
        $s = $this->GetMediaContent('ApiCallStats');
        if ($s == false) {
            return false;
        }
        @$stats = json_decode($s, true);
        return $stats;
    }

    private function WriteApiCallStats($stats)
    {
        $s = json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->SetMediaContent('ApiCallStats', $s);
    }

    private function ApiCallSetInfo(array $limits, string $notes)
    {
        $stats = $this->ReadApiCallStats();
        if ($stats == false) {
            $stats = [
                'tstamps' => [],
                'entries' => [],
            ];
        }
        $stats['limits'] = $limits;
        $stats['notes'] = $notes;
        $this->WriteApiCallStats($stats);
    }

    // wechselnde Zahlen im Fehlertext von curl vereinheitlichen, damit gleiche Fehler zusammen gezählt werden,
    // z.B. 'Operation timed out after 30002 milliseconds with 0 bytes received' → 'Operation timed out after 30s with no data received'
    private function ApiCallNormalizeError(string $err)
    {
        $err = (string) preg_replace_callback('/after ([0-9]+) (milliseconds|ms)/', function ($m)
        {
            $sec = (int) round((int) $m[1] / 1000);
            return 'after ' . ($sec > 0 ? $sec . 's' : '<1s');
        }, $err);
        $err = (string) preg_replace_callback('/with ([0-9]+) (out of [0-9]+ )?bytes received/', function ($m)
        {
            return 'with ' . ((int) $m[1] == 0 ? 'no' : 'partial') . ' data received';
        }, $err);
        return $err;
    }

    private function ApiCallCollect(string $url, string $err, int $statuscode)
    {
        $err = $this->ApiCallNormalizeError($err);

        $uri = '';
        $host = '';
        $cmd = '';
        if (preg_match('!(^[^:]*://([^@]*@|)([^?]*|.*)|([^@]*@|)([^?]*|.*))!', $url, $r) && count($r)) {
            $uri = $r[count($r) - 1];
            if (preg_match('!(^[^/]*)[/]*(.*)!', $uri, $r) && count($r) >= 2) {
                $host = $r[1];
                $r = explode('/', $r[2]);
                if (count($r) >= 1) {
                    $cmd = $r[count($r) - 1];
                }
            }
        }

        $callerID = isset($_IPS['CallerID']) ? $_IPS['CallerID'] : $this->InstanceID;

        $now = time();

        $stats = $this->ReadApiCallStats();
        if ($stats == false) {
            $stats = [];
        }

        $month_tstamp = (int) $this->GetArrayElem($stats, 'tstamps.month', 0);
        $day_tstamp = (int) $this->GetArrayElem($stats, 'tstamps.day', 0);
        $hour_tstamp = (int) $this->GetArrayElem($stats, 'tstamps.hour', 0);

        $total_ref_tstamp = (int) $this->GetArrayElem($stats, 'tstamps.total', 0);
        if ($total_ref_tstamp == 0) {
            $total_ref_tstamp = time();
        }
        $month_ref_tstamp = strtotime(date('01.m.Y 00:00:00', $now));
        $day_ref_tstamp = strtotime(date('d.m.Y 00:00:00', $now));
        $hour_ref_tstamp = strtotime(date('d.m.Y H:00:00', $now));

        $stats_new = [
            'tstamps' => [
                'total' => $total_ref_tstamp,
                'month' => $month_ref_tstamp,
                'day'   => $day_ref_tstamp,
                'hour'  => $hour_ref_tstamp,
            ],
            'entries' => [],
            'limits'  => (array) $this->GetArrayElem($stats, 'limits', []),
        ];

        $entries = (array) $this->GetArrayElem($stats, 'entries', []);
        $entries_new = [];

        foreach ($entries as $entry) {
            if (isset($entry['uri'])) {
                $entries = [];
            }
        }

        $b = false;
        foreach ($entries as $entry) {
            if ($month_ref_tstamp != $month_tstamp) {
                $entry['last_month'] = (int) $this->GetArrayElem($entry, 'month', 0);
                $entry['month'] = 0;
            }
            if ($day_ref_tstamp != $day_tstamp) {
                $entry['last_day'] = (int) $this->GetArrayElem($entry, 'day', 0);
                $entry['day'] = 0;
            }
            if ($hour_ref_tstamp != $hour_tstamp) {
                $entry['last_hour'] = (int) $this->GetArrayElem($entry, 'hour', 0);
                $entry['hour'] = 0;
            }

            if ($entry['host'] == $host && $entry['cmd'] == $cmd && $entry['err'] == $err && $entry['callerID'] == $callerID) {
                $entry['total'] = $entry['total'] + 1;
                $entry['month'] = $entry['month'] + 1;
                $entry['day'] = $entry['day'] + 1;
                $entry['hour'] = $entry['hour'] + 1;
                $b = true;
            }
            $entries_new[] = $entry;
        }

        if ($b == false) {
            $entry = [
                'callerID'   => $callerID,
                'host'       => $host,
                'cmd'        => $cmd,
                'err'        => $err,
                'total'      => 1,
                'month'      => 1,
                'day'        => 1,
                'hour'       => 1,
                'last_month' => 0,
                'last_day'   => 0,
                'last_hour'  => 0,
            ];
            $entries_new[] = $entry;
        }

        $stats_new['entries'] = $entries_new;

        $this->WriteApiCallStats($stats_new);
    }

    private function GetApiCallStatsFormItem()
    {
        $item = [
            'type'    => 'RowLayout',
            'items'   => [
                [
                    'type'    => 'Button',
                    'caption' => 'Show API call statistics',
                    'onClick' => 'IPS_RequestAction($id, "ShowApiCallStats", "");'
                ],
                [
                    'type'    => 'Button',
                    'caption' => 'Clear API call statistics',
                    'onClick' => 'IPS_RequestAction($id, "ClearApiCallStats", "");'
                ],
            ],
        ];
        return $item;
    }

    private function cmp_caller($a, $b)
    {
        if (IPS_InstanceExists($a) == false) {
            return ($a < $b) ? -1 : 1;
        }
        $inst_a = IPS_GetInstance($a);

        if (IPS_InstanceExists($b) == false) {
            return ($a < $b) ? -1 : 1;
        }
        $inst_b = IPS_GetInstance($b);

        $mod_a = IPS_GetModule($inst_a['ModuleInfo']['ModuleID']);
        $mod_b = IPS_GetModule($inst_b['ModuleInfo']['ModuleID']);
        if ($mod_a['ModuleType'] != $mod_b['ModuleType']) {
            return ($mod_a['ModuleType'] < $mod_b['ModuleType']) ? -1 : 1;
        }

        $name_a = IPS_ObjectExists($a) ? IPS_GetName($a) : $this->Translate('Unknown object #') . $a;
        $name_b = IPS_ObjectExists($b) ? IPS_GetName($b) : $this->Translate('Unknown object #') . $b;
        if ($name_a != $name_b) {
            return (strcmp($name_a, $name_b) < 0) ? -1 : 1;
        }

        return ($a < $b) ? -1 : 1;
    }

    private function ShowApiCallStats()
    {
        $stats = $this->ReadApiCallStats();
        if ($stats == false) {
            $msg = 'no collected data';
            $this->RequestAction('PopupMessage', $msg);
            return;
        }

        $entries = $stats['entries'];

        $callerIDs = [0];
        foreach ($entries as $entry) {
            if (array_search($entry['callerID'], $callerIDs) == false) {
                $callerIDs[] = $entry['callerID'];
            }
        }

        $msg = $this->Translate('Statistics of API calls');
        if (isset($stats['tstamps']['total']) && $stats['tstamps']['total'] > 0) {
            $msg .= ' (' . $this->Translate('since') . ' ' . date('d.m.y H:i:s', $stats['tstamps']['total']) . ')';
        }
        $msg .= PHP_EOL;
        $msg .= PHP_EOL;

        usort($callerIDs, [__CLASS__, 'cmp_caller']);
        foreach ($callerIDs as $callerID) {
            if ($callerID) {
                if (IPS_ObjectExists($callerID)) {
                    $msg .= $callerID . '(' . IPS_GetName($callerID) . ')' . PHP_EOL;
                } else {
                    $msg .= $this->Translate('Unknown object #') . $callerID . PHP_EOL;
                }
            } else {
                $msg .= $this->Translate('all instances') . PHP_EOL;
            }

            $total_ok = $total_err = 0;
            $month_ok = $month_err = $last_month_ok = $last_month_err = 0;
            $day_ok = $day_err = $last_day_ok = $last_day_err = 0;
            $hour_ok = $hour_err = $last_hour_ok = $last_hour_err = 0;

            foreach ($entries as $entry) {
                if ($callerID && $entry['callerID'] != $callerID) {
                    continue;
                }
                if ($entry['err'] == '') {
                    $total_ok += $entry['total'];
                    $month_ok += $entry['month'];
                    $day_ok += $entry['day'];
                    $hour_ok += $entry['hour'];
                    $last_month_ok += $entry['last_month'];
                    $last_day_ok += $entry['last_day'];
                    $last_hour_ok += $entry['last_hour'];
                } else {
                    $total_err += $entry['total'];
                    $month_err += $entry['month'];
                    $day_err += $entry['day'];
                    $hour_err += $entry['hour'];
                    $last_month_err += $entry['last_month'];
                    $last_day_err += $entry['last_day'];
                    $last_hour_err += $entry['last_hour'];
                }
            }

            $msg .= '- ' . $this->Translate('total.........') . ' ' . $total_ok . '/' . $total_err . PHP_EOL;

            $m = [];
            $m[] = $this->Translate('month') . '=' . $month_ok . '/' . $month_err;
            $m[] = $this->Translate('day') . '=' . $day_ok . '/' . $day_err;
            $m[] = $this->Translate('hour') . '=' . $hour_ok . '/' . $hour_err;
            $msg .= '- ' . $this->Translate('current.....') . ' ' . implode(', ', $m) . PHP_EOL;

            $m = [];
            $m[] = $this->Translate('month') . '=' . $last_month_ok . '/' . $last_month_err;
            $m[] = $this->Translate('day') . '=' . $last_day_ok . '/' . $last_day_err;
            $m[] = $this->Translate('hour') . '=' . $last_hour_ok . '/' . $last_hour_err;
            $msg .= '- ' . $this->Translate('previous...') . ' ' . implode(', ', $m) . PHP_EOL;

            $msg .= PHP_EOL;
        }

        $limits = (array) $this->GetArrayElem($stats, 'limits', []);
        if ($limits != []) {
            $msg .= PHP_EOL;
            $msg .= $this->Translate('known limitations') . ':' . PHP_EOL;
            foreach ($limits as $limit) {
                $value = $this->GetArrayElem($limit, 'value', 0);
                $unit = $this->GetArrayElem($limit, 'unit', '');
                if ($value > 0) {
                    $msg .= '- ' . $value . ' ' . $this->Translate('per') . ' ' . $this->Translate($unit) . PHP_EOL;
                }
            }
        }

        $notes = $this->GetArrayElem($stats, 'notes', '');
        if ($notes != '') {
            $msg .= PHP_EOL;
            $msg .= $this->Translate('additional informations') . ':' . PHP_EOL;
            $msg .= $notes . PHP_EOL;
        }

        $this->RequestAction('PopupMessage', $msg);
    }

    private function ClearApiCallStats()
    {
        $stats = $this->ReadApiCallStats();
        if ($stats == false) {
            $stats = [];
        }
        $stats_new = [
            'tstamps' => [
                'total' => 0,
                'month' => 0,
                'day'   => 0,
                'hour'  => 0,
            ],
            'entries' => [],
            'limits'  => (array) $this->GetArrayElem($stats, 'limits', []),
        ];
        $this->WriteApiCallStats($stats_new);
    }
    // Gesammelte Werte: Property 'collectObservations' (Schalter) und Mediendatei 'Observations' (JSON). Jede Kombination aus
    //   Gruppe und Schlüssel steht nur einmal darin, mit den zuletzt gesehenen Daten, Anzahl, erstem und letztem Auftreten.
    //   Liefert derselbe Schlüssel andere Daten, kommen die bisherigen mit dem Zeitpunkt ihres letzten Auftretens nach 'history'
    //   (höchstens 5). Über $maxEntries Einträgen fallen die am längsten nicht mehr gesehenen weg ('dropped' zählt mit).
    //   Aufruf im Modul: in ApplyChanges() MaintainObservations($vpos++), beim Auftreten CollectObservation(…)
    private function MaintainObservations(int $position): void
    {
        $this->MaintainMedia('Observations', $this->Translate('Collected values'), MEDIATYPE_DOCUMENT, '.txt', false, $position, $this->ReadPropertyBoolean('collectObservations'));
    }

    private function CollectObservation(string $group, array $key, array $data): void
    {
        $this->CollectObservations([[$group, $key, $data]]);
    }

    // $items: Liste von [ <Gruppe>, <Schlüssel>, <Daten> ] – mehrere Werte mit einem Schreibzugriff
    private function CollectObservations(array $items): void
    {
        if ($items == [] || $this->ReadPropertyBoolean('collectObservations') == false) {
            return;
        }
        @$mediaID = $this->GetIDForIdent('Observations');
        if ($mediaID == false) {
            return;
        }
        $obs = $this->ObservationsMerge($this->ReadObservations(), $items, time());
        $this->WriteObservations($obs);
    }

    private function ReadObservations(): array
    {
        $obs = [
            'since'   => 0,
            'dropped' => 0,
            'entries' => [],
        ];
        $s = $this->GetMediaContent('Observations');
        if ($s != false) {
            $j = @json_decode((string) $s, true);
            if (is_array($j)) {
                $obs = array_merge($obs, $j);
            }
        }
        return $obs;
    }

    private function WriteObservations(array $obs): void
    {
        $s = json_encode($obs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->SetMediaContent('Observations', (string) $s);
    }

    private function ObservationsMerge(array $obs, array $items, int $now, int $maxEntries = 500): array
    {
        if (($obs['since'] ?? 0) == 0) {
            $obs['since'] = $now;
        }
        $entries = (array) ($obs['entries'] ?? []);
        foreach ($items as $item) {
            $group = (string) ($item[0] ?? '');
            $key = (array) ($item[1] ?? []);
            $data = (array) ($item[2] ?? []);
            ksort($key);
            ksort($data);
            $id = $group . ' ' . json_encode($key, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (isset($entries[$id]) == false) {
                $entries[$id] = [
                    'group'   => $group,
                    'key'     => $key,
                    'data'    => $data,
                    'count'   => 0,
                    'first'   => $now,
                    'last'    => $now,
                    'history' => [],
                ];
            } elseif ($entries[$id]['data'] !== $data) {
                $history = (array) ($entries[$id]['history'] ?? []);
                $history[] = [
                    'data' => $entries[$id]['data'],
                    'last' => $entries[$id]['last'],
                ];
                $entries[$id]['history'] = array_slice($history, -5);
                $entries[$id]['data'] = $data;
            }
            $entries[$id]['count']++;
            $entries[$id]['last'] = $now;
        }
        if (count($entries) > $maxEntries) {
            uasort($entries, function ($a, $b)
            {
                return $a['last'] <=> $b['last'];
            });
            $n = count($entries) - $maxEntries;
            $entries = array_slice($entries, $n, null, true);
            $obs['dropped'] = (int) ($obs['dropped'] ?? 0) + $n;
        }
        $obs['entries'] = $entries;
        return $obs;
    }

    private function ObservationsValues(array $values, bool $quote): string
    {
        $s = [];
        foreach ($values as $k => $v) {
            if (is_string($v) && $quote == false) {
                $s[] = $k . '=' . $v;
            } else {
                $s[] = $k . '=' . json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        return implode(', ', $s);
    }

    // Übersicht als Text (Popup); exakt und vollständig steht alles in der Mediendatei
    private function ObservationsText(array $obs): string
    {
        $entries = (array) ($obs['entries'] ?? []);
        if ($entries == []) {
            return $this->Translate('no collected data');
        }
        uasort($entries, function ($a, $b)
        {
            $r = strcmp($a['group'], $b['group']);
            if ($r == 0) {
                $r = strnatcmp(json_encode($a['key']), json_encode($b['key']));
            }
            return $r;
        });

        $fmt = 'd.m.y H:i';
        $msg = $this->Translate('Collected values');
        if (($obs['since'] ?? 0) > 0) {
            $msg .= ' (' . $this->Translate('since') . ' ' . date($fmt, (int) $obs['since']) . ')';
        }
        $msg .= PHP_EOL;
        if (($obs['dropped'] ?? 0) > 0) {
            $msg .= $this->Translate('discarded because of the upper limit') . ': ' . $obs['dropped'] . PHP_EOL;
        }
        $group = null;
        foreach ($entries as $e) {
            if ($e['group'] !== $group) {
                $group = $e['group'];
                $msg .= PHP_EOL . $group . PHP_EOL;
            }
            $msg .= '- ' . $this->ObservationsValues((array) $e['key'], false) . ': ' . $this->ObservationsValues((array) $e['data'], true);
            $msg .= ' (' . $e['count'] . 'x, ' . date($fmt, (int) $e['first']);
            if ($e['last'] != $e['first']) {
                $msg .= ' … ' . date($fmt, (int) $e['last']);
            }
            $msg .= ')' . PHP_EOL;
            foreach ((array) ($e['history'] ?? []) as $h) {
                $msg .= '  ' . $this->Translate('previously') . ': ' . $this->ObservationsValues((array) $h['data'], true) . ' (' . $this->Translate('last') . ' ' . date($fmt, (int) $h['last']) . ')' . PHP_EOL;
            }
        }
        return $msg;
    }

    private function ShowObservations(): void
    {
        $this->PopupMessage($this->ObservationsText($this->ReadObservations()));
    }

    private function ClearObservations(): void
    {
        $this->WriteObservations([
            'since'   => time(),
            'dropped' => 0,
            'entries' => [],
        ]);
    }

    private function GetObservationsFormItem(): array
    {
        return [
            'type'    => 'RowLayout',
            'items'   => [
                [
                    'type'    => 'Button',
                    'caption' => 'Show collected values',
                    'onClick' => 'IPS_RequestAction($id, "ShowObservations", "");'
                ],
                [
                    'type'    => 'Button',
                    'caption' => 'Clear collected values',
                    'confirm' => 'Really clear the collected values?',
                    'onClick' => 'IPS_RequestAction($id, "ClearObservations", "");'
                ],
            ],
        ];
    }

    private function SetupDataCache(int $expires_in)
    {
        @$dataCache = $this->ReadAttributeString('DataCache');
        if ($dataCache == false) {
            return;
        }
        @$dataCache = json_decode($dataCache, true);
        if ($dataCache == false) {
            $dataCache = [];
        }
        $dataCache['expires_in'] = $expires_in;
        $this->WriteAttributeString('DataCache', json_encode($dataCache));
    }

    private function RefreshDataCache()
    {
        @$dataCache = $this->ReadAttributeString('DataCache');
        if ($dataCache == false) {
            return;
        }
        @$dataCache = json_decode($dataCache, true);
        if ($dataCache == false) {
            $dataCache = [
                'expires_in' => 24 * 60 * 60,
                'tstamp'     => 0,
            ];
        }
        $dataCache['expiration'] = 0;
        $dataCache['data'] = [];
        $this->WriteAttributeString('DataCache', json_encode($dataCache));
        $this->ReloadForm();
    }

    private function ReadDataCache()
    {
        @$dataCache = $this->ReadAttributeString('DataCache');
        if ($dataCache != false) {
            @$dataCache = json_decode($dataCache, true);
        }
        if ($dataCache == false) {
            $dataCache = [
                'expires_in' => 24 * 60 * 60,
                'expiration' => 0,
                'tstamp'     => 0,
                'data'       => [],
            ];
        }
        if (isset($dataCache['expiration']) && $dataCache['expiration'] < time()) {
            $dataCache['expiration'] = 0;
            $dataCache['data'] = [];
        }
        return $dataCache;
    }

    private function WriteDataCache(array $dataCache, int $dataTstamp)
    {
        if ($dataTstamp) {
            $dataCache['tstamp'] = $dataTstamp;
            if (isset($dataCache['expires_in']) == false) {
                $dataCache['expires_in'] = 24 * 60 * 60;
            }
            $dataCache['expiration'] = $dataTstamp + $dataCache['expires_in'];
        }
        @$this->WriteAttributeString('DataCache', json_encode($dataCache));
    }

    private function GetRefreshDataCacheFormAction()
    {
        $dataCache = $this->ReadDataCache();

        $expires_in = isset($dataCache['expires_in']) ? $dataCache['expires_in'] : (24 * 60 * 60);
        if (isset($dataCache['tstamp']) && $dataCache['tstamp'] > 0) {
            $t = date('d.m.y H:i:s', $dataCache['tstamp']);
        } else {
            $t = '-';
        }
        $s = $this->TranslateFormat(
            'To avoid API limitations, configurator data is requested only every ${expires_in} (last: ${tstamp})',
            [
                '${expires_in}' => $this->seconds2duration($expires_in),
                '${tstamp}'     => $t,
            ]
        );

        $formAction = [
            'type'    => 'RowLayout',
            'items'   => [
                [
                    'type'    => 'Label',
                    'caption' => $s,
                ],
                [
                    'type'    => 'Button',
                    'caption' => 'Refresh cache',
                    'onClick' => 'IPS_RequestAction($id, "RefreshDataCache", "");'
                ],
            ],
        ];

        return $formAction;
    }

    private $ModuleDir;
    private $ConstructedTime;

    private function CommonConstruct($dir)
    {
        $this->ModuleDir = $dir;
        $this->ConstructedTime = microtime(true);
    }

    private function CommonDestruct()
    {
        @$stats = $this->ReadAttributeString('ModuleStats');
        if ($stats === false) {
            return;
        }

        $tstamp = time();
        $cur_date = strtotime(date('d.m.Y 00:00:00', $tstamp));

        @$stats = json_decode($stats, true);
        if ($stats == false) {
            $stats = [];
        }

        $current = isset($stats['current']) ? $stats['current'] : [];
        $daily = isset($stats['daily']) ? $stats['daily'] : [];

        $cnt = (int) $this->GetArrayElem($current, 'cnt', 0);
        $memory_sum = (float) $this->GetArrayElem($current, 'memory.sum', 0);
        $memory_avg = (int) $this->GetArrayElem($current, 'memory.avg', 0);
        $memory_min = (int) $this->GetArrayElem($current, 'memory.min', 0);
        $memory_max = (int) $this->GetArrayElem($current, 'memory.max', 0);
        $duration_sum = (float) $this->GetArrayElem($current, 'duration.sum', 0);
        $duration_avg = (int) $this->GetArrayElem($current, 'duration.avg', 0);
        $duration_min = (int) $this->GetArrayElem($current, 'duration.min', 0);
        $duration_max = (int) $this->GetArrayElem($current, 'duration.max', 0);

        if (isset($current['date']) && $current['date'] != $cur_date) {
            $daily[] = [
                'date'   => $current['date'],
                'cnt'    => $cnt,
                'memory' => [
                    'avg' => $memory_avg,
                    'min' => $memory_min,
                    'max' => $memory_max,
                ],
                'duration' => [
                    'avg' => $duration_avg,
                    'min' => $duration_min,
                    'max' => $duration_max,
                ],
            ];

            $s = 'resource info (' . date('d.m.Y', $current['date']) . '): ' .
            'memory Ø ' .
            $this->size2str((int) $memory_avg) .
            ' [' .
            $this->size2str((int) $memory_min) .
            '...' .
            $this->size2str((int) $memory_max) .
            '], ' .
            'duration Ø ' .
            $this->msec2str((int) $duration_avg) .
            ' [' .
            $this->msec2str((int) $duration_min) .
            '...' .
            $this->msec2str((int) $duration_max) .
            '], ' .
            'count=' . $cnt;
            $this->SendDebug(__FUNCTION__, $s, 0);

            if (count($daily) > 31) {
                array_shift($daily);
            }
            $cnt = 0;
            $memory_sum = 0;
            $memory_avg = 0;
            $memory_min = 0;
            $memory_max = 0;
            $duration_sum = 0;
            $duration_avg = 0;
            $duration_min = 0;
            $duration_max = 0;
        }

        $memory = memory_get_peak_usage();
        $duration = (microtime(true) - $this->ConstructedTime) * 1000;

        // handle number overflow
        if ($cnt < 0 || $memory_sum < 0 || $duration_sum < 0) {
            $cnt = 0;
            $memory_sum = 0;
            $duration_sum = 0;
        }

        $cnt++;
        $memory_sum += $memory;
        $memory_avg = $memory_sum > 0 ? ($memory_sum / $cnt) : 0;
        if ($memory_min == 0 || $memory_min > $memory) {
            $memory_min = $memory;
        }
        if ($memory_max == 0 || $memory_max < $memory) {
            $memory_max = $memory;
        }
        $duration_sum += $duration;
        $duration_avg = $duration_sum > 0 ? ($duration_sum / $cnt) : 0;
        if ($duration_min == 0 || $duration_min > $duration) {
            $duration_min = $duration;
        }
        if ($duration_max == 0 || $duration_max < $duration) {
            $duration_max = $duration;
        }

        $stats = [
            'current' => [
                'date'    => $cur_date,
                'cnt'     => $cnt,
                'memory'  => [
                    'sum' => $memory_sum,
                    'avg' => $memory_avg,
                    'min' => $memory_min,
                    'max' => $memory_max,
                ],
                'duration' => [
                    'sum' => $duration_sum,
                    'avg' => $duration_avg,
                    'min' => $duration_min,
                    'max' => $duration_max,
                ],
            ],
            'daily' => $daily,
        ];

        $s = 'resource info (today): ' .
            'memory=' . $this->size2str((int) $memory) .
            ' (' .
            'Ø ' . $this->size2str((int) $memory_avg) .
            ' [' .
            $this->size2str((int) $memory_min) .
            '...' .
            $this->size2str((int) $memory_max) .
            ']), ' .
            'duration=' . $this->msec2str((int) $duration) .
            ' (' .
            'Ø ' . $this->msec2str((int) $duration_avg) .
            ' [' .
            $this->msec2str((int) $duration_min) .
            '...' .
            $this->msec2str((int) $duration_max) .
            ']), ' .
            'count=' . $cnt;
        $this->SendDebug(__FUNCTION__, $s, 0);

        $this->WriteAttributeString('ModuleStats', json_encode($stats));
    }

    private function ClearModuleStats()
    {
        @$stats = $this->ReadAttributeString('ModuleStats');
        if ($stats === false) {
            return;
        }

        $this->WriteAttributeString('ModuleStats', json_encode([]));
    }

    private function RegexpPattern(string $type, bool $add_empty)
    {
        $patternV = [
            'empty' => '^$',
            'hook'  => '^/hook/[-a-zA-Z0-9_]+$',
            'ip'    => '^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$',
            'mail'  => '^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$',
            'telno' => '^((\\+|00)[1-9]\\d{0,3}|0 ?[1-9]|\\(00? ?[1-9][\\d ]*\\))[\\d\\-/ ]*$',
        ];

        $pattern = false;
        if ($type != '') {
            $type = strtolower($type);
            if (isset($patternV[$type])) {
                $pattern = $patternV[$type];
                if ($add_empty) {
                    $pattern .= '|^$';
                }
            } else {
                $this->SendDebug(__FUNCTION__, 'pattern "' . $type . '" not found', 0);
            }
        }
        return $pattern;
    }
}
