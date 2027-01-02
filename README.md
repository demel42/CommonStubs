# CommonStubs

Gemeinsame Funktionen für IP-Symcon-Module, als `trait StubsCommonLib`.

Aufgeführt sind die Funktionen, die ein Modul nutzen kann; rein interne Hilfsfunktionen der Bibliothek fehlen.
Alle Funktionen sind `private` (Ausnahmen: `SetValue()`, `GetValue()`, `GetValueFormatted()` sind `protected`, `__get()`, `__set()`, `Translate()`, `GetConfigurationForm()` sind `public`).

## Einbindung

- `libs/common.php` des Moduls bindet `libs/CommonStubs/common.php` per `eval()` in einen eigenen Namespace ein (vermeidet Konflikte, wenn mehrere Module unterschiedliche Stände nutzen); in der Modul-Klasse dann `use <Namespace>\StubsCommonLib;`.
- `__construct()` ruft `$this->CommonConstruct(__DIR__)` auf, `__destruct()` ruft `$this->CommonDestruct()` auf.
- `Create()` registriert die Attribute `UpdateInfo` (Update-Prüfung) und `ModuleStats` (Ressourcen-Statistik), jeweils mit `json_encode([])`, bei Bedarf `DataCache`.
- Das Modul implementiert `GetFormElements()`, `GetFormActions()` und `GetFormStatus()` (letzteres i. d. R. in `libs/local.php` auf Basis von `GetCommonFormStatus()`); daraus baut `GetConfigurationForm()` das Formular.
- `RequestAction()` beginnt mit `if ($this->CommonRequestAction($ident, $value)) { return; }`.
- Basisklasse: `IPSModuleStrict` (ab Symcon 8.1, Mindestversion für unsere Module 8.2); `IPSModule` wird nicht mehr unterstützt (ältere, nicht mehr gepflegte Module bleiben auf ihrem CommonStubs-Stand). Überschrieben werden `SetValue(string $ident, mixed $value): bool`, `GetValue(string $ident): mixed`, `Translate(string $text): string` und `GetConfigurationForm(): string`. Hooks und OAuth laufen über `CommonRegisterHook()`/`CommonRegisterOAuth()` usw. (native Funktionen); `ProcessHookData()`/`ProcessOAuthData()` im Modul mit `: void`.
- Übersetzungen: `translation.json` aus `libs/CommonStubs/`, `libs/` und dem Modulverzeichnis werden in dieser Reihenfolge überlagert.

## Statusvariablen und Variablenprofile

`bool SetValue(string $ident, mixed $value)` – setzt den Wert einer Statusvariable; fehlt die Variable oder passt der Wert nicht, nur ein Hinweis im Debug und `false`<br>
`void SaveValue(string $ident, mixed $value, bool &$isChanged)` – wie `SetValue()`, setzt `$isChanged` auf `true`, wenn sich der Wert geändert hat<br>
`mixed GetValue(string $ident)` – Wert einer Statusvariable (`false`, wenn sie fehlt)<br>
`mixed GetValueFormatted(string $ident)` – formatierter Wert einer Statusvariable (`false`, wenn sie fehlt)<br>
`bool AdjustAction(string $ident, bool $mode)` – Standardaktion einer Variable ein-/ausschalten; `true`, wenn sich etwas geändert hat. Bei `UsePresentation()` wird die Darstellung einer per `CommonMaintainVariable()` gepflegten Variable passend zur Aktion neu bestimmt (z. B. _Aufzählung_ ↔ _Wertanzeige_ mit Intervallen; eine _Aufzählung_ ohne Aktion zeigt in der Kachel nur die Zahl)<br>
`bool SetVariableLogging(string $ident, int $aggregationType)` – Archivierung einer Variable einschalten (bei Änderung mit Reaggregation)<br>
`bool UnsetVariableLogging(string $ident)` – Archivierung einer Variable ausschalten<br>
<br>
`void CreateVarProfile(string $ident, int $varType, string $suffix, float $min, float $max, float $stepSize, int $digits, string $icon, ?array $associations = null, ?bool $doReinstall = false)` – Variablenprofil anlegen (nur wenn es fehlt bzw. bei `$doReinstall`); Assoziationen als Liste von `['Wert' => …, 'Name' => …, 'Icon' => …, 'Farbe' => …]`<br>
`string|false CheckVarProfile4Value(string $ident, mixed $value)` – Name der Assoziation des Profils `$ident` zu `$value`; ist das Profil nicht angelegt (z. B. bei Darstellungen), aus der Definition `ModuleVarProfile($ident)` des Moduls, sofern vorhanden<br>
`array GetInstallVarProfilesFormItem()` – Schaltfläche „Variablenprofile erneut einrichten“ (ruft `InstallVarProfiles(true)` des Moduls); bei gewählten Darstellungen (`use_presentation`) statt dessen „Nicht mehr benutzte Variablenprofile löschen“ (mit Rückfrage, ruft `DeleteVarProfiles()`)<br>
`void DeleteVarProfiles()` – löscht die Variablenprofile des Moduls (optionale Funktion `ModuleVarProfileNames()`, die Liste aus `InstallVarProfiles()`) und der Instanz (optional `InstanceVarProfileNames()`), soweit keine Variable sie mehr verwendet (eigenes Profil, Legacy-Profil einer Darstellung oder Profil ohne Darstellung; Prüfung über alle Variablen); Ergebnis als Popup, gelöschte Profile im Log. Verwendung in Skripten o. ä. wird nicht geprüft. Hat das Modul keine der beiden Funktionen, ist die Schaltfläche ausgeblendet<br>
`bool HasPresentationProperty()` – Instanz hat die Eigenschaft `use_presentation`<br>
<br>
Darstellungen (ab Symcon 9.0) statt Variablenprofilen, wählbar pro Instanz (Eigenschaft `use_presentation`):<br>
`void RegisterPresentationProperty()` – Eigenschaft `use_presentation` registrieren (in `Create()`); Default `true` ab Symcon 9.0, sonst `false`; bestehende Instanzen bleiben nach einem Update über `MigratePresentationProperty()` im `Migrate()` des Moduls bei den Variablenprofilen (jedes Modul mit dieser Eigenschaft braucht daher ein `Migrate()`)<br>
`bool MigratePresentationProperty(array &$data)` – im `Migrate()` des Moduls: fehlt `use_presentation` in der gespeicherten Konfiguration (bestehende Instanz nach dem Update), wird es auf `false` gesetzt (Variablenprofile wie bisher); `true`, wenn `$data` geändert wurde. Neue Instanzen sind nicht betroffen (`Migrate()` läuft beim Anlegen nicht)<br>
`bool PresentationSupported()` – `true` ab Symcon 9.0<br>
`bool UsePresentation()` – Darstellungen verwenden (unterstützt und Eigenschaft gesetzt)<br>
`array GetPresentationFormItem()` – CheckBox „Darstellungen statt Variablenprofilen verwenden“ (unter Symcon 9.0 nicht sichtbar)<br>
`bool MaintainVariableChecked(string $ident, string $name, int $varType, mixed $presentation, int $position, bool $keep, ?string &$errmsg = null)` – `MaintainVariable()` mit Erfolgsmeldung: `true` bei Erfolg, `false` bei Fehler (erkannt an der Warnung, Text in `$errmsg`); `MaintainVariable()` liefert selbst nur, ob die Variable neu angelegt wurde<br>
`bool CommonMaintainVariable(string $ident, string $name, int $varType, string $profile, int $position, bool $keep, bool $withAction = false)` – wie `MaintainVariable()`, Ergebnis wie `MaintainVariableChecked()`; `$withAction`: die Variable hat (ggf.) eine Aktion. Bei `UsePresentation()` liefert die optionale Funktion des Moduls `ModuleMaintainVariable(string $ident, string $profile, bool $withAction)` die Darstellung (`array`), ein anderes Profil (`string`) oder `null`; bei `null` greift die Zuordnung der Standardprofile (`StandardProfile2Presentation()`), sonst bleibt es beim Profil (in der Darstellung „Legacy-Profil“). Lehnt Symcon die Darstellung ab: Warnung im Log, Variable erhält das Profil; fehlt es (bei Darstellungen legt das Modul keine Profile an), wird es per `InstallVarProfiles(false)` bzw. `InstallInstanceVarProfiles()` des Moduls (falls vorhanden) nachgelegt, sonst ohne Profil. Das Profil wird je Ident gemerkt (Buffer `MaintainedVariableProfiles`, s. `AdjustAction()`)<br>
`array GetMaintainedVariableProfiles()` – die gemerkten Profile (Ident → Profil)<br>
`array|string|null Profile2Presentation(string $ident, string $profile, int $varType, bool $withAction)` – die Darstellung wie in `CommonMaintainVariable()`: zuerst `ModuleMaintainVariable()` des Moduls, dann `StandardProfile2Presentation()`<br>
`array|null StandardProfile2Presentation(string $profile, int $varType, bool $withAction)` – Darstellung zu einem Standardprofil, sonst `null` (Profil bleibt); eine abweichende Darstellung für einzelne Variablen liefert das Modul in `ModuleMaintainVariable()`:<br>
&nbsp;&nbsp;– `~UnixTimestamp`, `~UnixTimestampDate`, `~UnixTimestampTime`: _Datum/Uhrzeit_ wie das Profil in der Visualisierung (Datum als Zahl, Uhrzeit ohne Sekunden)<br>
&nbsp;&nbsp;– `~HTMLBox`: _Webinhalt_ (HTML); `~HexColor`: _Farbe_ (RGB)<br>
&nbsp;&nbsp;– `~Switch`: mit Aktion _Schalter_, ohne Aktion _Wertanzeige_ mit den Texten/Farben des Profils<br>
&nbsp;&nbsp;– `~Alert`, `~Alert.Reversed`: aus dem Profil über `VarProfile2Presentation()` (ohne Aktion _Wertanzeige_, mit Aktion _Aufzählung_)<br>
&nbsp;&nbsp;– `~Intensity.1`: _Wertanzeige_ bzw. mit Aktion _Schieberegler_ in Prozent<br>
&nbsp;&nbsp;– das Symbol des Profils wird übernommen, soweit die Darstellung eines kennt (nicht bei Datum/Uhrzeit, Webinhalt, Farbe, Schalter)<br>
`array|null VarProfile2Presentation(array $def, bool $withAction)` – Darstellung zu einer Profildefinition mit Assoziationen (`varType`, `suffix`, `min`, `max`, `stepSize`, `digits`, `icon`, `associations` wie bei `CreateVarProfile()`); ohne Assoziationen weiter an `VarProfile2SimplePresentation()`; `null`, wenn nicht abbildbar (dann Legacy-Profil):<br>
&nbsp;&nbsp;– mit Aktion: _Aufzählung_ (Texte mit dem Profil-Suffix, wie im Profil); enthalten die Namen Platzhalter (`%d`, `%.1f kWh` …): _Schieberegler_ mit Intervallen und Bereich/Schrittweite aus dem Profil (ohne Bereich `null`)<br>
&nbsp;&nbsp;– ohne Aktion: _Wertanzeige_ – Integer/Float mit Intervallen, Boolean/String mit Optionen (mit Platzhaltern `null`); Farben als Hintergrundfarbe wie im Profil<br>
&nbsp;&nbsp;– Intervalle wie im Profil: Zuordnung gilt ab ihrem Wert bis vor die nächste, die letzte nach oben offen, unterhalb der ersten (ab Profil-Minimum) leer; Text als fester Text, Platzhalter als Wert mit Präfix/Suffix aus dem Namen und Nachkommastellen aus dem Format; der Profil-Suffix wird angehängt<br>
`array VarProfile2Intervals(array $def, bool $forSlider = false)` – die Intervalle dazu, mit allen Feldern (fehlen Felder, zeigt der Schieberegler keinen Wert); `$forSlider`: ohne Farbfelder<br>
`array|null VarProfile2SimplePresentation(array $def, bool $withAction)` – Darstellung zu einer Profildefinition **ohne** Zuordnungen (von `VarProfile2Presentation()` aufgerufen): ohne Aktion _Wertanzeige_ mit Suffix/Nachkommastellen/Symbol (Integer/Float: negative Werte in roter Schrift, abschaltbar mit `'negativeColor' => false` in der Profildefinition; bei Suffix `dBm` – Werte immer negativ – ohne Angabe aus), mit Aktion _Schieberegler_ (Integer/Float mit Bereich) bzw. _Werteingabe_ (String); sonst `null`<br>
`array|false ParseProfilePlaceholder(string $name)` – Platzhalter im Namen einer Zuordnung zerlegen: `['prefix' => …, 'suffix' => …, 'digits' => int|null]`, `false` ohne Platzhalter<br>
`array ScaledValuePresentation(string $unit, int $base = 0, int $step = 1000, array $prefixes = ['', 'k', 'M', 'G'], array $digits = [0, 2], bool $negativeColor = true)` – _Wertanzeige_ mit Abstufung der Einheit (z. B. W/kW/MW/GW, Wh/kWh/MWh/GWh; Bytes mit `$step` 1024): `$base` = Stufe, in der der Wert vorliegt (z. B. 1 für eine Variable in kW), `$digits` = Nachkommastellen je Stufe (fehlende wie die letzte); auch negative Werte (in roter Schrift, abschaltbar)<br>
`array|null DataRatePresentation(string $unit = 'MBit/s', string $icon = '')` – _Wertanzeige_ für eine Datenrate mit Abstufung Bit/s, kBit/s, MBit/s, GBit/s (Faktor 1000, wie bei Netzwerk-Datenraten üblich; über `ScaledValuePresentation()`): `$unit` = Einheit, in der der Wert vorliegt; Bit/s und kBit/s ohne, MBit/s mit einer, GBit/s mit zwei Nachkommastellen (z. B. MBit/s: 850 kBit/s, 245,7 MBit/s, 1,03 GBit/s); nur Intervalle ab 0 (eine Datenrate ist nie negativ). Ungültige Einheit → `null`<br>
`array|null DurationPresentation(string $unit = 's', string $maxUnit = 'h', string $icon = '')` – _Wertanzeige_ für eine Dauer mit Abstufung der Zeiteinheit (s, min, h, d): `$unit` = Einheit, in der der Wert vorliegt, `$maxUnit` = größte Einheit; s und min ohne, h und d mit einer Nachkommastelle (z. B. Sekunden: 45 s, 34 min, 1,5 h). Ungültige Einheit → `null`. Gedacht für `ModuleMaintainVariable()`; ob ein Wert so gewandelt wird, entscheidet das Modul<br>
`array NegativeValueInterval(int $digits)` – Intervall einer _Wertanzeige_ für negative Werte (rote Schrift, Farbe `$NEGATIVE_VALUE_COLOR`; Suffix/Nachkommastellen wie die Darstellung); ab unterhalb der halben letzten Stelle, damit „-0“ nicht rot erscheint<br>
`array|false GetVarProfileDef(string $ident)` – Definition eines bestehenden Variablenprofils im Format von `CreateVarProfile()`/`VarProfile2Presentation()` (z. B. eines zur Laufzeit gepflegten Profils)<br>
`bool UpdateVariablePresentation(string $ident, array|string $presentation)` – Darstellung bzw. Profil einer bestehenden Variable setzen (z. B. zur Laufzeit); Name und Position bleiben, geschrieben wird nur bei einer Änderung<br>
`bool RefreshVariablePresentation(string $ident, string $profile)` – Darstellung neu bestimmen wie in `CommonMaintainVariable()`, mit der gerade gesetzten Aktion (nach Änderung eines zur Laufzeit gepflegten Profils oder nach `MaintainAction()`); ohne `UsePresentation()` nichts<br>

## Buffer

`mixed __get(string $ident)`, `void __set(string $ident, string $value)` – Buffer als Eigenschaft (`$this->Name`), Inhalt serialisiert; Namen mit Präfix `Multi_` werden auf mehrere Buffer verteilt (inspired by Nall-chan, https://github.com/Nall-chan/IPSSqueezeBox/blob/6bbdccc23a0de51bb3fbc114cefc3acf23c27a14/libs/SqueezeBoxTraits.php)<br>
`void SetMultiBuffer(string $ident, string $value)`, `string GetMultiBuffer(string $ident)` – Buffer für große Inhalte (aufgeteilt in Teile zu 8000 Byte)<br>

## Medienobjekte

`void MaintainMedia(string $ident, string $name, int $mediatyp, string $extension, bool $cached, int $position, bool $keep)` – Medienobjekt unterhalb der Instanz anlegen bzw. (`$keep = false`) löschen; Datei `media/<InstanzID>-<ident><extension>`<br>
`void SetMediaContent(string $ident, string $content)` – Inhalt eines Medienobjekts setzen (Rohdaten, Base64-Kodierung erfolgt intern)<br>
`string|false GetMediaContent(string $ident)` – Inhalt eines Medienobjekts (Rohdaten)<br>

## WebHook und OAuth

`bool HookIsUsed(string $ident)` – `true`, wenn der Hook `$ident` (z. B. `/hook/xyz`) einem anderen Objekt zugeordnet ist (über `HookOwner()`: Eintrag der WebHook Control oder nativer Hook); nicht feststellbar gilt als frei<br>
`int HookOwner(string $ident)` – ID des Objekts, dem der Hook `$ident` zugeordnet ist: Eintrag der WebHook Control (Script bzw. Instanz; hat Vorrang), sonst nativer Hook (aus der Liste „Hooks (Internal)“ im Formular der WebHook Control – nicht dokumentiert, vorhanden ab Symcon 9.1); `0` = nicht registriert, `-1` = nicht feststellbar<br>
`string HookOwnerHint(string $ident)` – Hinweistext für das Formular, wenn der Hook fehlt oder einem anderen Objekt zugeordnet ist (sonst `''`, auch wenn nicht feststellbar); nur aufrufen, wenn der Hook registriert sein soll (Instanz aktiv, Hook eingeschaltet). Anzeige fett direkt unter der Titelzeile, z. B. `$hint = $this->HookOwnerHint($hook); if ($hint != '') { $formElements[] = ['type' => 'Label', 'bold' => true, 'caption' => $hint]; }`<br>
`bool CommonRegisterHook(string $ident)` – Hook für diese Instanz nativ registrieren (flüchtig, `/hook/` wird abgeschnitten); vorher wird ein Eintrag dieser Instanz in der WebHook Control entfernt (Altlast aus der Zeit vor `IPSModuleStrict`, hätte Vorrang)<br>
`bool CommonUnregisterHook(string $ident)` – Hook dieser Instanz entfernen (nativ und ggf. in der WebHook Control)<br>
`void CommonCleanupHook()` – alle Einträge dieser Instanz in der WebHook Control entfernen (in `Destroy()`, nur beim endgültigen Löschen; native Hooks entfernt Symcon selbst)<br>
`bool CommonMaintainHook(string $ident)` – Hook der Instanz pflegen (in `ApplyChanges()` bzw. bei `KR_READY` statt `CommonRegisterHook()`): `$ident` registrieren, mit `''` abmelden; ein zuvor hierüber registrierter, inzwischen geänderter Hook wird abgemeldet, sofern er noch dieser Instanz gehört (laut Symcon-Doku zu `UnregisterHook` nötig, wenn sich der Hook zur Laufzeit ändert). Merkt sich die Adresse im Buffer `RegisteredHook` (flüchtig wie der native Hook)<br>
<br>
`bool CommonRegisterOAuth(string $ident)` – OAuth-ClientID (Symcon-OAuth) für diese Instanz nativ registrieren (flüchtig); vorher wird ein Eintrag dieser Instanz in der WebOAuth Control entfernt<br>
`bool CommonUnregisterOAuth(string $ident)` – OAuth-ClientID dieser Instanz entfernen (nativ und ggf. in der WebOAuth Control)<br>
`void CommonCleanupOAuth()` – alle Einträge dieser Instanz in der WebOAuth Control entfernen (in `Destroy()`, nur beim endgültigen Löschen; native Handler entfernt Symcon selbst)<br>
`string GetOAuthState(int $lifetime = 3600)` – `state` für den Login-Link eines eigenen OAuth-Callbacks; ein noch gültiger, unbenutzter `state` wird wiederverwendet<br>
`bool CheckOAuthState(string $state, int $lifetime = 3600)` – `state` des Callbacks prüfen (vor dem Abruf des Tokens; verbraucht ihn nicht)<br>
`void ClearOAuthState()` – `state` nach erfolgreichem Abruf des Tokens verbrauchen<br>
<br>
`string GetConnectUrl()` – Symcon-Connect-Adresse<br>
`int GetConnectStatus()` – Status der Connect-Instanz<br>
`string GetConnectStatusText()` – Status von Symcon Connect als Text (für das Formular)<br>
<br>
`string GetMimeType(string $extension)` – MIME-Typ zu einer Dateiendung (Default `text/plain`)<br>
`string GetUserDir(bool $absolute_path)` – Verzeichnis `user/` (bis IPS 7: `webfront/user/`)<br>
`string GetSkinsDir(bool $absolute_path)` – Verzeichnis `skins/` (bis IPS 7: `webfront/skins/`)<br>

## Datenfluss

Die Felder `Buffer` und `Payload` eines Datenpakets sowie der Rückgabewert von `ForwardData()` sind immer HEX-kodiert – auch zwischen eigenen Modulen (IO ↔ Splitter ↔ Gerät). Symcon-I/Os (Server/Client Socket, UDP, Serial, MQTT …) erwarten das ohnehin; durchgängig angewandt kann die Kodierung nicht vergessen werden.

`string|false CommonSendDataToParent(array $data)` – Datenpaket kodieren, an den Parent senden und den dekodierten Rückgabewert von `ForwardData()` liefern (`false` bei Fehler)<br>
`CommonSendDataToChildren(array $data)` – Datenpaket kodieren und an die Kinder senden<br>
`array|false DataFlowDecode(string $data)` – empfangenes Datenpaket in `ReceiveData()`/`ForwardData()` lesen und dekodieren; `false` bei ungültigem JSON oder HEX (der Aufrufer bricht dann ab); im Debug erscheinen nur die ersten 256 Zeichen des Pakets<br>
`string DataFlowEncodeResult(string $result)` – Rückgabewert von `ForwardData()` kodieren (`return $this->DataFlowEncodeResult($ret);`)<br>
`string DataFlowEncode(array $data)` / `string|false DataFlowDecodeResult(string|false $result)` – die Kodierung einzeln (für eigene Aufrufe von `SendDataTo*()`)<br>
<br>

## Hilfsfunktionen

`mixed GetArrayElem(mixed $data, string $var, mixed $dflt, ?bool &$fnd = null)` – Element über einen Punkt-Pfad (z. B. `'body.homes'`), sonst `$dflt`; `$data` darf auch kein Array sein; `$fnd` zeigt, ob es gefunden wurde<br>
`string LimitOutput(mixed $str, ?int $maxLength = null)` – Text für Debug/Ausgaben kürzen (Default: ein Zehntel von `ScriptOutputBufferLimit`); ein Array wird mit `print_r()` umgewandelt<br>
`string MaskSecrets(mixed $str, array $secrets = [], array $fields = [])` – Geheimnisse (Token, Keys, Passwörter …) in Debug-Ausgaben durch `***` ersetzen: bekannte Werte aus `$secrets` sowie Felder mit typischen Namen (token, secret, pass, auth, cookie …) bzw. aus `$fields`; erkennt JSON, urlencoded/Query, Header, `print_r()` und XML (Details im Kommentar in `common.php`)<br>
`void SetUnmaskSecrets(int $hours)` – `MaskSecrets()` für `$hours` Stunden abschalten (`0`: wieder maskieren); nur im Buffer, ein Neustart setzt zurück; Schalter im Formular über `GetLoggingDebugFormElements(true)` (bzw. `GetInformationFormAction(true)`): Zustand, Hinweis und jeweils nur die passende Schaltfläche<br>
`int GetUnmaskSecretsUntil()` – Zeitpunkt, bis zu dem nicht maskiert wird (`0`: maskiert)<br>
<br>
`string bool2str(bool $bval)` – `'true'`/`'false'`<br>
`string format_float(float $number, int $dec_points = -1)` – Zahl mit höchstens `$dec_points` Nachkommastellen, Punkt als Dezimaltrenner (`-1`: so viele wie nötig)<br>
`string seconds2duration(float $sec)` – Dauer in Sekunden als Text (z. B. `26h3m4s`, `''` bei 0)<br>
`string msec2str(int $msec)` – Dauer in Millisekunden als Text<br>
`string size2str(int $size)` – Größe in Byte als Text (z. B. `1.5M`)<br>
`string bitmap2str(int $val, int $num)` – die unteren `$num` Bits als Binärtext<br>
`int bit_set(int $val, int $bit)`, `int bit_clear(int $val, int $bit)`, `int bit_test(int $val, int $bit)` – Bit setzen, löschen, prüfen<br>
`string HttpCode2Text(int $code)` – Text zu einem HTTP-Statuscode<br>
`string|false RegexpPattern(string $type, bool $add_empty)` – regulärer Ausdruck für Formular-Validierung (`empty`, `hook`, `ip`, `mail`, `telno`); `$add_empty` erlaubt zusätzlich einen leeren Wert<br>
`bool IsValidID(int $id)` – `true` für eine reale Objekt-ID (10000 … 59999)<br>
Konstanten `OBJECTID_MIN` (10000), `OBJECTID_MAX` (59999) – Bereich gültiger Objekt-IDs; `OBJECTID_INVALID` (1) – „kein Objekt“ in Objekt-Auswahlfeldern (Vorgabe von Symcon für `SelectObject` usw., eine eigene Konstante bietet Symcon nicht), z. B. als `add` einer Listen-Spalte oder Vorgabe einer Property; nicht `0` (Wurzel) und nicht `-1` (Anzeige „Objekt #-1 existiert nicht“)<br>
<br>
`array GetSystemLocation()` – Standort aus der Location-Instanz (`['latitude' => …, 'longitude' => …]`, sonst 0/0)<br>
`array GetConfiguratorLocation(int $catID)` – Pfad der Kategorie als Liste von Namen (für `location` in Konfiguratoren)<br>
`int GetConnectionID()` – ID der übergeordneten Instanz<br>
`array|false MigrateDecode(string $JSONData)`, `string MigrateEncode(array $data)` – für `Migrate()`: Persistenz der Instanz (`attributes`, `configuration`) als Array bzw. wieder als JSON (beide Teile immer als Objekt, sonst lehnt Symcon die Migration ab)<br>
`string MigrateGetVersion(array $data)` – für `Migrate()`: Stand, bis zu dem die gespeicherte Konfiguration schon umgestellt ist – Vermerk `Migrated` in `UpdateInfo`, sonst die Version des letzten abgeschlossenen Updates; `''` wenn unbekannt<br>
`void MigrateSetVersion(array &$data)` – für `Migrate()`: am Ende die aktuelle Modul-Version als `Migrated` in `UpdateInfo` vermerken (`Version` bleibt unverändert, damit `CheckModuleUpdate()` ausstehende Schritte mit Zustimmung weiter sieht). Ohne den Vermerk liefe eine Umstellung bei jedem Laden erneut, solange ein solcher Schritt aussteht. Symcon speichert in `Migrate()` geänderte Attribute nicht selbst; `CheckUpdate()` schreibt `UpdateInfo` in `ApplyChanges()` mit dem Vermerk zurück<br>
Muster:
```php
public function Migrate($JSONData)
{
    parent::Migrate($JSONData);
    $data = $this->MigrateDecode($JSONData);
    if ($data == false) {
        return '';
    }
    $changed = $this->MigratePresentationProperty($data);
    if ($this->version2num($this->MigrateGetVersion($data)) < $this->version2num('2.1')) {
        // stille Umstellung der Konfiguration für 2.1 (ohne Bedeutungsänderung)
        $changed = true;
    }
    if ($changed) {
        $this->MigrateSetVersion($data);
        return $this->MigrateEncode($data);
    }
    return '';
}
```
Umstellungen in `Migrate()` nach Möglichkeit setzend schreiben (Ziel aus der Quelle berechnen), nicht ergänzend. Alles, was das Verhalten oder Objekte außerhalb der Konfiguration ändert, gehört in `CheckModuleUpdate()`/`CompleteModuleUpdate()` (mit Zustimmung des Benutzers).
`string GetModulePrefix()` – Präfix des Moduls (aus `module.json`)<br>
`string GetModuleDir()` – Verzeichnis des Moduls (aus `CommonConstruct()`)<br>
`string ScriptType2Name(int $scriptType)`, `string EventType2Name(int $eventType)`, `string ObjectType2Name(int $objectType)` – übersetzte Bezeichnung des Typs<br>

## Übersetzung

`string Translate(string $text)` – Übersetzung über die zusammengeführten `translation.json` (siehe Einbindung)<br>
`string TranslateFormat(string $text, ?array $vars = null)` – wie `Translate()`, danach werden Platzhalter ersetzt (`['{$name}' => $wert]`)<br>
`array GetTranslations()` – alle zusammengeführten Übersetzungen<br>
`string GetTranslationInfo()` – genutzte Sprache als Text (für die Instanz-Information)<br>

## Status

`void MaintainStatus(int $status)` – Instanz-Status setzen, nur wenn er sich ändert (mit Debug-Ausgabe)<br>
`string|false GetStatusText()` – Text des aktuellen Status (aus `GetFormStatus()`)<br>
`array GetCommonFormStatus()` – Standard-Statuseinträge für `GetFormStatus()` (inkl. der eigenen Statuscodes unten)<br>
<br>
Eigene Statuscodes (statische Eigenschaften, Zugriff z. B. als `self::$IS_INVALIDCONFIG`):
```
IS_INVALIDPREREQUISITES   Systemvoraussetzungen fehlen
IS_UPDATEUNCOMPLETED      Update nicht abgeschlossen
IS_INVALIDCONFIG          Konfiguration fehlerhaft
IS_NOSYMCONCONNECT        Symcon Connect nicht aktiv
```

## Prüfungen in ApplyChanges()

`string CheckPrerequisites()` – fehlende Systemvoraussetzungen als Text (`''`: alles in Ordnung)<br>
dazu bei Bedarf in module.php: `array CheckModulePrerequisites()` – Liste der fehlenden Voraussetzungen<br>
`string CheckConfiguration()` – Fehler der Konfiguration als Text (`''`: alles in Ordnung)<br>
dazu bei Bedarf in module.php: `array CheckModuleConfiguration()` – Liste der Fehler<br>
<br>
`string|false CheckUpdate()` – ausstehende Arbeiten nach einem Modul-Update als Text (`''` bzw. `false`: nichts zu tun); ein Vermerk `Migrated` aus `MigrateSetVersion()` bleibt in `UpdateInfo` erhalten<br>
dazu bei Bedarf in module.php: `array CheckModuleUpdate(array $oldInfo, array $newInfo)` – Liste der nötigen Arbeiten<br>
`bool CompleteUpdate()` – Update abschließen (Schaltfläche „Update abschließen“)<br>
dazu bei Bedarf in module.php: `string|false CompleteModuleUpdate(array $oldInfo, array $newInfo)` – Arbeiten ausführen; Fehlertext oder `false`<br>
`int version2num(mixed $version)` – Version (Text oder `['Version' => …]`) als vergleichbare Zahl<br>
`string version2str(array $info)` – Version, Build und Datum als Text<br>
`string GetModuleVersion()` – Version, mit der die Instanz zuletzt lief<br>

## Konfigurationsformular

`string GetConfigurationForm()` – Formular aus `GetFormElements()`, `GetFormActions()`, `GetFormStatus()` und den Übersetzungen<br>
`array GetCommonFormElements(string $title)` – Elemente am Anfang des Formulars: Popup für `PopupMessage()`, ggf. Logo (`GetBrandImage()` des Moduls), Titel und rechts daneben die Version (`GetModuleVersionText()`; rechtsbündig ab Symcon 9.1), Hinweise zu Update, fehlender übergeordneter Instanz, Konfiguration und Voraussetzungen<br>
`void PopupMessage(string $text)` – Text als Popup im offenen Formular anzeigen<br>
`bool CommonRequestAction(string $ident, mixed $params)` – Aktionen der gemeinsamen Formular-Elemente; `true`, wenn `$ident` behandelt wurde<br>
<br>
`array GetCompleteUpdateFormAction()` – Schaltfläche „Update abschließen“<br>
`array GetLoggingDebugFormElements(bool $withUnmaskSecrets = false)` – für den Elemente-Bereich: Panel „Protokollierung und Debug“ mit den Properties `log_no_parent` („Meldung erzeugen, wenn der Gateway inaktiv ist“) und `collectApiCallStats` („Daten von API-Aufrufen sammeln“, dazu die Schaltflächen aus `GetApiCallStatsFormItem()`, sichtbar wenn aktiv) sowie `collectObservations` („Auftretende Werte sammeln“, dazu die Schaltflächen aus `GetObservationsFormItem()`), soweit die Instanz sie hat; `$withUnmaskSecrets` fügt die Schalter für `MaskSecrets()` hinzu; am Ende immer die Schaltflächen aus `GetInformationFormItem()` (im Elemente-Bereich auch bei ungespeicherten Änderungen nutzbar); liefert `[Panel]` – Einbindung: `$formElements = array_merge($formElements, $this->GetLoggingDebugFormElements(true));`<br>
`array GetInformationFormItem()` – Schaltflächen „Modul-Informationen“ und „Ressourcenverbrauch“, jeweils als Dialog; beim Öffnen werden die Modul-Informationen auch ins Debug geschrieben. Normalerweise über `GetLoggingDebugFormElements()` eingebunden; selbst aufrufen nur in den Aktionen bei nicht abgeschlossenem Update oder in Modulen ohne das Panel „Protokollierung und Debug“. Wurde das Panel schon erzeugt, liefert der Aufruf ein unsichtbares Element (bisherige Aufrufe im Experten-Bereich ergeben so keine doppelten Schaltflächen; beim nächsten Anfassen des Moduls entfernen)<br>
`array GetInformationFormAction(bool $withUnmaskSecrets = false)` – (bisheriges) Panel „Information“ im Aktionsbereich (Modul, Version, Ressourcenverbrauch); `$withUnmaskSecrets` blendet den Schalter für `MaskSecrets()` ein; ersetzt durch `GetLoggingDebugFormElements()` und `GetInformationFormItem()`<br>
`array GetReferencesFormAction()` – Panel „Referenzen“ (verwendete und verwendende Objekte, Statusvariablen, Timer)<br>
`array GetModuleActivityFormAction()` – Panel „Modul-Aktivitäten“, als letzte Aktion<br>
`int FormRowCount(array $values, int $min = 5, int $max = 20)` – Höhe einer Liste beim Füllen per `UpdateFormField(…, 'rowCount', …)`: Anzahl der Einträge, mindestens `$min`, höchstens `$max`; längere Listen scrollen (genutzt für Referenzen, Modul-Aktivitäten, Ressourcenverbrauch)<br>
`array GetRefreshDataCacheFormAction()` – Hinweis und Schaltfläche „Cache aktualisieren“ (für Konfiguratoren)<br>
`array GetApiCallStatsFormItem()` – Schaltflächen „API-Aufrufstatistik anzeigen/löschen“<br>
`array GetSecretFormItem(string $name, string $caption, array $item = [])` – verdecktes Feld für die String-Property `$name` (`PasswordTextBox`) mit Schaltfläche „einblenden“/„ausblenden“: eingeblendet wird an derselben Stelle ein Textfeld `<name>_plain` mit demselben Inhalt; Eingaben werden zwischen beiden Feldern nachgezogen (auch ungespeichert), gespeichert wird nur `$name`; `$item` ergänzt beide Felder (z. B. `width`); Aktionen über `CommonRequestAction()` (Ident `SecretFormItem`)<br>
<br>
`array GetModuleInfo(int $instID)` – Angaben zu Modul und Bibliothek (Version, Build, Datum, Quelle Store/Git)<br>
`string InstanceInfo(int $instID)` – Angaben zu Modul, Bibliothek, Quelle und System (Symcon-Version, Plattform, PHP) als Text (für den Dialog „Modul-Informationen“); schreibt dazu zwei kompakte Zeilen `ModuleInformation` ins Debug<br>
`void DebugModuleInformation()` – die zwei Zeilen `ModuleInformation` ins Debug (nur bei laufendem System); aufgerufen aus `MaintainReferences()`, also bei jedem `ApplyChanges()`<br>
`string GetModuleVersionText()` – kompakte Versionsangabe `<Version> #<Build> @ <Datum>`<br>
`bool HasInstanceProperty(string $name)` – hat die Instanz eine Property dieses Namens<br>
`array ExplodeReferences(int $instID)` – Daten für das Panel „Referenzen“<br>

## Referenzen und Nachrichten

`void MaintainReferences(?array $propertyNames = null)` – alle Referenzen der Instanz neu setzen: die Objekt-IDs aus den genannten Integer-Properties; schreibt dabei die Modul-Informationen ins Debug (`DebugModuleInformation()`)<br>
`void MaintainReferences4Script(string $text)` – zusätzlich Objekt-IDs aus einem Skripttext als Referenzen<br>
`void MaintainReferences4Action(mixed $action)` – zusätzlich Ziel- und Skript-Referenzen einer Aktion (Array oder JSON)<br>
`void UnregisterMessages(array $messagesIds)` – alle Registrierungen dieser Nachrichten-IDs aufheben<br>
`void RegisterObjectMessages(array $objIDs, array $messagesIds)` – Nachrichten für die Objekte registrieren, jeweils nur die zum Objekttyp passenden<br>

## Timer

`array|false GetTimerByName(string $name)` – Timer der Instanz<br>
`string PrintTimer(string $name)` – Timer mit Intervall und nächster Ausführung als Text<br>
`void MaintainTimer(string $name, int $msec)` – Timer-Intervall setzen (negative Werte → 0) mit Debug-Ausgabe<br>

## Aufrufkette

`void PushCallChain(string $func)` – Aufruf am Anfang einer Funktion festhalten (Auslöser und beteiligte Objekte)<br>
`void PopCallChain(string $func)` – Gegenstück am Ende der Funktion<br>
`string PrintCallChain(bool $complete)` – Auslöser und Aufrufkette als Text<br>

## Modul-Aktivität, Statistik, Cache

`void AddModuleActivity(string $log, int $maxLen = 20)` – Eintrag für das Panel „Modul-Aktivitäten“ (nur im Buffer, ≈ 8000 Byte)<br>
<br>
`void ApiCallSetInfo(array $limits, string $notes)` – bekannte Begrenzungen der API und Hinweise für die Statistik<br>
`void ApiCallCollect(string $url, string $err, int $statuscode)` – API-Aufruf zählen (nach Host, Befehl, Fehler, aufrufender Instanz); wechselnde Zahlen im Fehlertext von curl werden vereinheitlicht (Dauer auf Sekunden gerundet, empfangene Bytes nur noch „no“/„partial data“), damit gleiche Fehler zusammen gezählt werden<br>
`void ShowApiCallStats()` – Statistik als Popup<br>
`void ClearApiCallStats()` – Statistik löschen<br>
<br>
Gesammelte Werte – Werte, die ein Modul über längere Zeit beobachten will (z. B. Codes einer API und die Texte dazu); das Modul registriert dafür die Property `collectObservations` (bool), gespeichert wird in der Mediendatei `Observations` (JSON, übersteht Neustarts):<br>
`void MaintainObservations(int $position)` – Mediendatei „Gesammelte Werte“ anlegen bzw. löschen, je nach `collectObservations` (in `ApplyChanges()`)<br>
`void CollectObservation(string $group, array $key, array $data)` – Auftreten festhalten: jede Kombination aus Gruppe und Schlüssel nur einmal, mit den zuletzt gesehenen Daten, Anzahl, erstem und letztem Auftreten; liefert derselbe Schlüssel andere Daten, kommen die bisherigen mit dem Zeitpunkt ihres letzten Auftretens in die Historie (höchstens 5); höchstens 500 Einträge, darüber fallen die am längsten nicht mehr gesehenen weg (wird mitgezählt); ohne `collectObservations` oder Mediendatei ohne Wirkung<br>
`void CollectObservations(array $items)` – dasselbe für mehrere Werte (`[[$group, $key, $data], …]`) mit einem Schreibzugriff<br>
`array GetObservationsFormItem()` – Schaltflächen „Gesammelte Werte anzeigen/löschen“ (normalerweise über `GetLoggingDebugFormElements()`)<br>
`void ShowObservations()` – Übersicht als Popup<br>
`void ClearObservations()` – gesammelte Werte löschen<br>
<br>
`void ClearModuleStats()` – Ressourcen-Statistik (Panel „Information“) löschen<br>
<br>
`void SetupDataCache(int $expires_in)` – Gültigkeit des Daten-Caches (Attribut `DataCache`) in Sekunden<br>
`array ReadDataCache()` – Daten-Cache lesen (abgelaufene Daten sind leer)<br>
`void WriteDataCache(array $dataCache, int $dataTstamp)` – Daten-Cache schreiben, Ablauf ab `$dataTstamp`<br>
`void RefreshDataCache()` – Daten-Cache verwerfen und Formular neu laden<br>

## Konstruktor und Destruktor

`void CommonConstruct(string $dir)` – in `__construct()`: Modulverzeichnis und Startzeit merken<br>
`void CommonDestruct()` – in `__destruct()`: Speicherbedarf und Laufzeit für das Panel „Information“ erfassen (Attribut `ModuleStats`)<br>

## Tests

Unter `tests/` liegen PHPUnit-Tests für die Hilfsfunktionen, die ohne Symcon-Kernel auskommen: `GetArrayElem()`, Formatierungen (`seconds2duration()`, `size2str()`, `msec2str()`, `format_float()` …), `MaskSecrets()`, Datenfluss-Kodierung, `Migrate…()`-Helfer, Umsetzung von Profilen in Darstellungen (`VarProfile2Presentation()`, `VarProfile2Intervals()`, `ParseProfilePlaceholder()`, `ScaledValuePresentation()` …), `RegexpPattern()`, `version2num()`, die Logik von `CommonMaintainHook()` (Registrieren/Abmelden ersetzt durch Aufzeichnungen, `tests/HookTestHost.php`).
Funktionen, die Kernel-Funktionen aufrufen (Variablen, Hooks, Formular, Timer), werden weiter auf einem Test-System geprüft.

Voraussetzungen: PHPUnit 12, PHP 8.3 oder neuer mit den Erweiterungen `dom`, `mbstring`, `xmlwriter`, und die [SymconStubs](https://github.com/symcon/SymconStubs) (Pfad über die Umgebungsvariable `SYMCON_STUBS`, sonst `../SymconStubs` neben CommonStubs oder `~/.local/share/phpstan/SymconStubs`).

```
phpunit -c tests/phpunit.xml
```

Der Trait wird in `tests/TestHost.php` in eine Klasse auf Basis von `IPSModuleStrict` eingebunden; die Instanz entsteht ohne Konstruktor, `SendDebug()` und die Buffer sind durch Arrays ersetzt. Private Funktionen ruft `CommonStubsTestCase::call()` per Reflection auf.
