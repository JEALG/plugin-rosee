<?php

/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/

/* * ***************************Includes********************************* */
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
require_once dirname(__FILE__) . '/../../core/php/rosee.inc.php';

class rosee extends eqLogic
{
    /*     * *************************Attributs****************************** */
    public static $_widgetPossibility = array('custom' => true);

    /*     * ***********************Propre au plugin (seule partie différente dans les plugins rosee, baro et temperature)*************************** */
    // Commandes mises à jour pour chaque type de calcul (logicalId)
    const CALCUL_FIELDS = array(
        'humidityabs' => array('humidityabs_m3', 'humidityrel', 'pressure', 'temperature', 'pressure_vapor', 'mixing_ratio'),
        'givre' => array('alert_2', 'frost_point', 'humidityabs_m3', 'humidityrel', 'pressure', 'temperature', 'td', 'td_num', 'pressure_vapor', 'mixing_ratio'),
        'rosee' => array('alert_1', 'pressure', 'rosee', 'temperature'),
        'rosee_givre' => array('alert_1', 'alert_2', 'frost_point', 'humidityabs_m3', 'humidityrel', 'pressure', 'rosee', 'temperature', 'td', 'td_num', 'pressure_vapor', 'mixing_ratio'),
        'tendance' => array('dPdT', 'pressure', 'td', 'td_num'),
        'temperature' => array('alert_1', 'alert_2', 'humidex', 'humidityrel', 'temperature', 'td', 'td_num', 'wind', 'windchill')
    );

    // Commandes qui recopient les mesures de la configuration (créées et mises à jour seulement si la case de recopie est cochée)
    const SOURCE_CMDS = array('temperature', 'humidityrel', 'pressure', 'wind');

    // Commandes de la saison (créées et mises à jour seulement si l'option "Créer les commandes de la saison" est cochée)
    const SEASON_CMDS = array('saison', 'saison_num', 'saison_depuis', 'saison_prochaine', 'saison_prochaine_jours');

    // Réglages de l'équipement (configuration) et leur nom lisible
    private static function configLabels()
    {
        return array(
            'temperature' => __('Température', __FILE__),
            'OffsetT' => __('Offset Température', __FILE__),
            'humidite' => __('Humidité Relative', __FILE__),
            'pression' => __('Pression Atmosphérique', __FILE__),
            'wind' => __('Vitesse du Vent', __FILE__),
            'wind_dir' => __('Direction du Vent', __FILE__),
            'DPR' => __('Seuil de l\'Alerte Rosée', __FILE__),
            'SHA' => __('Seuil d\'Humidité Absolue', __FILE__),
            'PRE_SEUIL' => __('Seuil Préalerte Humidex', __FILE__),
            'SEUIL' => __('Seuil Alerte Haute Humidex', __FILE__)
        );
    }

    // Types de calcul (configuration type_calcul) et leur nom lisible
    private static function calculLabels()
    {
        return array(
            'humidityabs' => __('Humidité absolue', __FILE__),
            'givre' => __('Point de Givre', __FILE__),
            'rosee' => __('Point de Rosée', __FILE__),
            'rosee_givre' => __('Point de Rosée et Point de Givre', __FILE__),
            'tendance' => __('Tendance Météo', __FILE__),
            'temperature' => __('Température ressentie', __FILE__)
        );
    }

    // Type de calcul de l'équipement (configuration type_calcul, choisi par l'utilisateur)
    private function calculType()
    {
        return (string) $this->getConfiguration('type_calcul');
    }

    // Template des commandes
    public static function templateWidget()
    {
        return rosee_Template::getTemplate();
    }

    // Image de l'équipement : image du type de calcul
    public function getImage()
    {
        if ($this->getConfiguration('type_calcul') != '') {
            $filename = 'plugins/' . __CLASS__ . '/core/config/img/' . $this->getConfiguration('type_calcul') . '.png';
            if (file_exists(__DIR__ . '/../../../../' . $filename)) {
                return $filename;
            }
        }
        return 'plugins/' . __CLASS__ . '/plugin_info/' . __CLASS__ . '_icon.png';
    }

    /*     * ***********************Logs (fonctions identiques dans les plugins rosee, baro et temperature)*************************** */
    // Ligne ajoutée au log du plugin (log nommé comme la classe) si le niveau de log du plugin l'accepte
    public static function logAdd($_level, $_message)
    {
        $levels = array('debug' => 100, 'info' => 200, 'notice' => 250, 'warning' => 300, 'error' => 400, 'alert' => 500);
        if (($levels[strtolower((string) $_level)] ?? 400) < log::getLogLevel(__CLASS__)) {
            return;
        }
        log::add(__CLASS__, $_level, (string) $_message);
    }

    // Début d'un bloc du log : ┌── Titre : nom ── (couleur : success, info, warning, danger)
    public static function logStart($_title, $_name = '', $_color = 'success')
    {
        self::logAdd('debug', '┌── :fg-' . $_color . ':' . $_title . ' ::/fg: ' . $_name . ' ──');
    }

    // Ligne d'un bloc du log : | ───▶︎ texte
    public static function logLine($_message)
    {
        self::logAdd('debug', '| ───▶︎ ' . $_message);
    }

    // Fin d'un bloc du log : └──
    public static function logEnd()
    {
        self::logAdd('debug', '└──');
    }

    /*     * ***********************Methode static (fonctions identiques dans les plugins rosee, baro et temperature)*************************** */
    // Commandes choisies dans les réglages d'un équipement (#id#) mais supprimées depuis
    public static function deadCmd()
    {
        $return = array();
        $labels = self::configLabels();
        foreach (eqLogic::byType(__CLASS__) as $eqLogic) {
            foreach (array_keys($labels) as $key) {
                preg_match_all('/#(\d+)#/', (string) $eqLogic->getConfiguration($key), $matches);
                foreach ($matches[1] as $cmd_id) {
                    if (!is_object(cmd::byId($cmd_id))) {
                        $return[] = array('detail' => $eqLogic->getHumanName(), 'help' => $labels[$key], 'who' => '#' . $cmd_id . '#');
                    }
                }
            }
        }
        return $return;
    }

    //Fonctions exécutées automatiquement
    public static function cron5()
    {
        self::cronUpdate('5');
    }

    public static function cron10()
    {
        self::cronUpdate('10');
    }

    public static function cron15()
    {
        self::cronUpdate('15');
    }

    public static function cron30()
    {
        self::cronUpdate('30');
    }

    public static function cronHourly()
    {
        // Pas de cron30 et cronHourly actifs en même temps
        if (config::byKey('functionality::cron30::enable', __CLASS__, 0) == 1) {
            config::save('functionality::cronHourly::enable', 0, __CLASS__);
            return;
        }
        self::cronUpdate('Hourly');
    }

    // Mise à jour des équipements actifs : l'erreur d'un équipement (déjà ajoutée au log) n'empêche pas la mise à jour des suivants
    private static function cronUpdate($_cron)
    {
        foreach (eqLogic::byType(__CLASS__, true) as $eqLogic) {
            self::logAdd('debug', '================= CRON ' . $_cron . ' =================');
            try {
                $eqLogic->getInformations();
            } catch (Throwable $e) {
            }
        }
    }

    // Informations ajoutées aux demandes d'aide sur le forum (Community) : équipements, réglages et niveau de log du plugin
    public static function getConfigForCommunity()
    {
        // Détails des équipements (comme Metar) : nom, type de calcul, puis réglages renseignés (commandes avec leur nom lisible)
        $types = self::calculLabels();
        $infos = '<br>```<br>' . __('Détails des équipements', __FILE__) . ' :<br>';
        foreach (eqLogic::byType(__CLASS__) as $eqLogic) {
            $type = $eqLogic->calculType();
            $infos .= $eqLogic->getName() . ($eqLogic->getIsEnable() ? '' : ' (' . __('désactivé', __FILE__) . ')') . ' - ' . __('Type', __FILE__) . ' : ' . ($types[$type] ?? ($type === '' ? __('Aucun', __FILE__) : $type));
            foreach (self::configLabels() as $key => $label) {
                $value = trim((string) $eqLogic->getConfiguration($key));
                if ($value !== '') {
                    $infos .= ' ; ' . $label . ' [' . jeedom::toHumanReadable($value) . ']';
                }
            }
            $infos .= '<br>';
        }
        // Niveau de log du plugin, "défaut" si le plugin suit le niveau général de Jeedom
        $logConfig = config::byKey('log::level::' . __CLASS__);
        $logDefault = is_array($logConfig) && !empty($logConfig['default']);
        $infos .= '<br>' . __('Niveau log', __FILE__) . ' [' . log::convertLogLevel(log::getLogLevel(__CLASS__)) . ($logDefault ? ' - ' . __('défaut', __FILE__) : '') . ']<br>```';
        return $infos;
    }

    // Unité de la vitesse du vent utilisée par le plugin : km/h si la commande est en m/s (valeur convertie) ou sans unité
    private static function windUnit($_unit)
    {
        return ($_unit == '' || $_unit == 'm/s') ? 'km/h' : $_unit;
    }

    /*     * *********************Methode d'instance (fonctions identiques dans les plugins rosee, baro et temperature)************************* */
    public function preInsert() {}

    public function postInsert() {}

    public function preSave() {}

    public function postSave()
    {
        $calcul = $this->calculType();
        if ($calcul !== '') {
            $values = array();
            if ($calcul == 'temperature') {
                $wind = cmd::byId(str_replace('#', '', (string) $this->getConfiguration('wind')));
                $values['wind_unit'] = self::windUnit(is_object($wind) ? $wind->getUnite() : '');
            }
            $this->createCommands($calcul, $values, $this->getSkippedCmds());
        }
        if ($this->getIsEnable()) {
            $this->getInformations();
        }
    }

    // Commandes à ne pas créer ni mettre à jour : mesures recopiées, sauf si la case de recopie (configuration copySourceCmd) est cochée
    private function getSkippedCmds()
    {
        $skip = ($this->getConfiguration('copySourceCmd', 0) == 1) ? array() : self::SOURCE_CMDS;
        // Commandes de la saison : créées et mises à jour seulement si l'option est cochée
        if ($this->getConfiguration('createSeason', 0) != 1) {
            $skip = array_merge($skip, self::SEASON_CMDS);
        }
        return $skip;
    }

    public function preUpdate()
    {
        if (!$this->getIsEnable()) return;
        if (!isset(self::CALCUL_FIELDS[$this->calculType()])) {
            $message = __('Le champ TYPE DE CALCUL ne peut être vide pour l\'équipement : ', __FILE__) . $this->getName();
            self::logAdd('error', $message);
            throw new Exception($message);
        }
    }

    public function postUpdate() {}

    public function preRemove() {}

    public function postRemove() {}

    /*  ********************** Widget universel (Dashboard et mobile, fonctions identiques dans les plugins rosee, baro et temperature) *************************** */
    // Widget du plugin si l'option "Template de widget" de l'équipement est active (configuration avancée du core : display widgetTmpl) et que le type de calcul (calculType) est connu
    public function toHtml($_version = 'dashboard')
    {
        $version = jeedom::versionAlias($_version);
        if ($this->getDisplay('widgetTmpl', 1) != 1 || !in_array($version, array('dashboard', 'mobile'), true) || !isset(self::CALCUL_FIELDS[$this->calculType()])) {
            return parent::toHtml($_version);
        }
        $replace = $this->preToHtml($_version);
        if (!is_array($replace)) {
            return $replace;
        }
        // Version du style (date du fichier) : le navigateur charge le nouveau CSS après une mise à jour
        $replace['#meteo_css#'] = 'plugins/' . __CLASS__ . '/desktop/css/meteo_widget.css?v=' . (int) @filemtime(__DIR__ . '/../../desktop/css/meteo_widget.css');
        $replace['#meteo_plugin#'] = __CLASS__;
        $refresh = $this->getCmd('action', 'refresh');
        $replace['#refresh_id#'] = is_object($refresh) ? $refresh->getId() : '';
        // Données du widget en JSON (# remplacé : pas de confusion avec les #clés# des templates)
        $data = str_replace('#', '\\u0023', json_encode($this->widgetData($version), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $replace['#meteo_data#'] = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return $this->postToHtml($_version, template_replace($replace, getTemplate('core', $version, 'eqLogic_meteo', __CLASS__)));
    }

    // Données du widget : en-tête (type de calcul, icône de la tendance), mesures choisies dans la configuration (sauf seuils et offset), résultats visibles
    private function widgetData($_version)
    {
        $calcul = $this->calculType();
        $labels = self::configLabels();
        $calculs = self::calculLabels();
        // Référence d'une info : id, valeur, hist (historisée : clic sur la valeur = fenêtre Historique du core)
        $ref = function ($_cmd) {
            $ref = array('id' => $_cmd->getId(), 'value' => trim((string) $_cmd->execCmd()));
            if ($_cmd->getIsHistorized() == 1) {
                $ref['hist'] = 1;
            }
            return $ref;
        };
        // Ligne : libellé, icône, valeur (binaire : Oui / Non ; numérique : arrondi de l'historique, 2 décimales par défaut)
        $item = function ($_cmd, $_label, $_icon) use ($ref) {
            $item = array('label' => $_label, 'icon' => $_icon, 'ref' => $ref($_cmd), 'unit' => $_cmd->getUnite());
            if ($_cmd->getSubType() == 'binary') {
                $item['binary'] = 1;
            } elseif ($_cmd->getSubType() == 'numeric') {
                $round = $_cmd->getConfiguration('historizeRound', '');
                $item['round'] = is_numeric($round) ? (int) $round : 2;
            }
            return $item;
        };
        // Mesures : commandes choisies dans la configuration (température, humidité, pression, vent) utilisées par le type de calcul
        $sources = array(
            'temperature' => array('fas fa-thermometer-half', $calcul != 'tendance'),
            'humidite' => array('fas fa-tint', $calcul != 'tendance'),
            'pression' => array('fas fa-tachometer-alt', $calcul != 'temperature'),
            'wind' => array('fas fa-wind', $calcul == 'temperature')
        );
        $measures = array();
        foreach ($sources as $key => $source) {
            if (!$source[1]) {
                continue;
            }
            $cmd = cmd::byId(str_replace('#', '', (string) $this->getConfiguration($key)));
            if (is_object($cmd)) {
                $measure = $item($cmd, $labels[$key], $source[0]);
                // Pression : affichée et calculée en hPa. Une valeur en Pa (> 2000) est convertie en hPa (drapeau paToHpa, appliqué dans le widget) ; Netatmo/Météo annoncent Pa mais renvoient déjà des hPa (< 2000) : inchangées.
                if ($key == 'pression') {
                    $measure['unit'] = 'hPa';
                    $measure['paToHpa'] = true;
                }
                // Direction du vent (facultative, uniquement pour le widget) : boussole à la place de l'icône du vent
                $dirCmd = ($key == 'wind') ? cmd::byId(str_replace('#', '', (string) $this->getConfiguration('wind_dir'))) : null;
                if (is_object($dirCmd)) {
                    $measure['dir'] = $ref($dirCmd);
                    $measure['dirLabel'] = $labels['wind_dir'];
                    // Direction du plugin Metar : vent de direction variable (VRB) sans direction, la commande vaut 0 ; vent variable et plage lus pour afficher "Variable"
                    if ($dirCmd->getEqType_name() == 'Metar_infos') {
                        foreach (array('vent_variable' => 'dirVrb', 'vent_variable_min' => 'dirVrbMin', 'vent_variable_max' => 'dirVrbMax') as $logicalId => $refKey) {
                            $vrbCmd = cmd::byEqLogicIdAndLogicalId($dirCmd->getEqLogic_id(), $logicalId);
                            if (is_object($vrbCmd)) {
                                $measure[$refKey] = $ref($vrbCmd);
                            }
                        }
                    }
                }
                $measures[] = $measure;
            } elseif ($key == 'pression' && $calcul != 'tendance') {
                $measures[] = array('label' => $labels[$key], 'icon' => $source[0], 'text' => '1013.25 hPa (' . __('valeur par défaut', __FILE__) . ')');
            }
        }
        // Résultats : infos visibles de l'équipement mises à jour par le type de calcul (sauf mesures recopiées), dans l'ordre des commandes
        $icons = array(
            'alert_1' => 'fas fa-bell', 'alert_2' => 'fas fa-bell', 'rosee' => 'fas fa-tint', 'frost_point' => 'far fa-snowflake',
            'humidityabs_m3' => 'fas fa-water', 'pressure_vapor' => 'fas fa-cloud', 'mixing_ratio' => 'fas fa-flask',
            'windchill' => 'fas fa-temperature-low', 'humidex' => 'fas fa-temperature-high', 'td' => 'fas fa-comment', 'td_num' => 'fas fa-hashtag', 'dPdT' => 'fas fa-chart-line'
        );
        // En-tête météo : grande icône du type de calcul (icône de la tendance pour le calcul Tendance), valeurs principales (affichées même si la commande est masquée) et message
        $heroes = array(
            'rosee' => array('fas fa-tint', array('rosee')),
            'rosee_givre' => array('fas fa-tint', array('rosee')),
            'givre' => array('far fa-snowflake', array('frost_point')),
            'humidityabs' => array('fas fa-water', array('humidityabs_m3')),
            'temperature' => array('fas fa-thermometer-half', array('windchill', 'humidex')),
            'tendance' => array('fas fa-tachometer-alt', array('dPdT'))
        );
        $head = array('label' => $calculs[$calcul] ?? $calcul, 'calcul' => $calcul, 'icon' => $heroes[$calcul][0]);
        // Image animée du type de calcul (core/template/img/animate : <calcul>.svg thème clair, <calcul>_dark.svg thème sombre) ; sinon icône
        if (file_exists(__DIR__ . '/../template/img/animate/' . $calcul . '.svg')) {
            $head['art'] = 'plugins/' . __CLASS__ . '/core/template/img/animate/' . $calcul;
        }
        $alerts = array();
        $tiles = array();
        $cmds = $this->getCmd('info');
        usort($cmds, function ($a, $b) {
            return (int) $a->getOrder() - (int) $b->getOrder();
        });
        $head['mains'] = array();
        foreach ($cmds as $cmd) {
            $logicalId = $cmd->getLogicalId();
            if (in_array($logicalId, self::SOURCE_CMDS, true) || !in_array($logicalId, self::CALCUL_FIELDS[$calcul], true)) {
                continue;
            }
            // Valeurs principales, et échelle de confort (message numérique -7 à 8) de la température ressentie : affichées même si la commande est masquée
            if (in_array($logicalId, $heroes[$calcul][1], true)) {
                $head['mains'][] = $item($cmd, $cmd->getName(), '');
                continue;
            }
            if ($calcul == 'temperature' && $logicalId == 'td_num') {
                $head['scale'] = array('ref' => $ref($cmd), 'min' => -7, 'max' => 8);
                continue;
            }
            if ($cmd->getIsVisible() != 1) {
                continue;
            }
            if ($calcul == 'tendance' && $logicalId == 'td_num') {
                // Tendance numérique : icône de l'en-tête (thème clair ou sombre)
                $head['tendance'] = $ref($cmd);
                $head['img'] = 'plugins/' . __CLASS__ . '/core/template/img/tendance_';
                $head['texts'] = self::tendanceTexts(); // textes 0 à 5
            } elseif ($logicalId == 'td') {
                $head['message'] = $item($cmd, $cmd->getName(), '');
            } elseif ($cmd->getSubType() == 'binary') {
                // Alerte : icône du phénomène, niveau warning (préalerte Humidex, orange) ou danger (rouge)
                $alert = $item($cmd, $cmd->getName(), '');
                if ($calcul == 'temperature') {
                    $alert['icon'] = ($logicalId == 'alert_1') ? 'fas fa-thermometer-three-quarters' : 'fas fa-temperature-high';
                    $alert['level'] = ($logicalId == 'alert_1') ? 'warning' : 'danger';
                } else {
                    $alert['icon'] = ($logicalId == 'alert_1') ? 'fas fa-tint' : 'far fa-snowflake';
                    $alert['level'] = ($logicalId == 'alert_1') ? 'info' : 'frost';
                }
                $alerts[] = $alert;
            } else {
                $tiles[] = $item($cmd, $cmd->getName(), $icons[$logicalId] ?? 'fas fa-info-circle');
            }
        }
        // Saison (option de l'équipement) : nom, numéro (icône du widget), jours écoulés, prochaine saison et jours restants ; affichée si la commande existe et est visible
        $season = null;
        $seasonCmd = $this->getCmd(null, 'saison');
        if (is_object($seasonCmd) && $seasonCmd->getIsVisible() == 1) {
            // Image animée de la saison (core/template/img/season/<saison>.svg thème clair, <saison>_dark.svg thème sombre)
            $season = array('ref' => $ref($seasonCmd), 'art' => 'plugins/' . __CLASS__ . '/core/template/img/season/');
            foreach (array('num' => 'saison_num', 'since' => 'saison_depuis', 'next' => 'saison_prochaine', 'nextDays' => 'saison_prochaine_jours') as $key => $logicalId) {
                $extraCmd = $this->getCmd(null, $logicalId);
                if (is_object($extraCmd)) {
                    $season[$key] = $ref($extraCmd);
                }
            }
        }
        return array(
            'head' => $head,
            // Mesures sur une ligne (icône et valeur), alertes en pastilles, autres résultats en tuiles
            'measures' => $measures,
            'alerts' => $alerts,
            'tiles' => $tiles,
            'season' => $season,
            'txt' => array(
                'yes' => __('Oui', __FILE__),
                'no' => __('Non', __FILE__),
                'alertOn' => __('Alerte en cours', __FILE__),
                'alertOff' => __('Pas d\'alerte', __FILE__),
                'cold' => __('Froid', __FILE__),
                'hot' => __('Chaud', __FILE__),
                'dirs' => __('N,NNE,NE,ENE,E,ESE,SE,SSE,S,SSO,SO,OSO,O,ONO,NO,NNO', __FILE__),
                'variable' => __('Variable', __FILE__),
                'seasonSince' => __('depuis', __FILE__),
                'seasonIn' => __('dans', __FILE__),
                'days' => __('j', __FILE__)
            )
        );
    }

    /*  ********************** Création des commandes (fonctions identiques dans les plugins rosee, baro et temperature) *************************** */
    // Crée les commandes du fichier core/config/json/cmd/<plugin>.json prévues pour le type de calcul $_calcul, dans l'ordre du fichier.
    // $_values : %clé% du fichier remplacé par la valeur ; $_skip : logicalId des commandes à ne pas créer.
    // Création seulement : une commande existante (réglages de l'utilisateur) n'est pas modifiée.
    public function createCommands($_calcul, $_values = array(), $_skip = array())
    {
        $path = dirname(__DIR__) . '/config/json/cmd/' . __CLASS__ . '.json';
        $content = translate::exec((string) @file_get_contents($path), $path);
        foreach ($_values as $key => $value) {
            $content = str_replace('%' . $key . '%', substr(json_encode((string) $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1), $content);
        }
        // Commentaires (lignes //) puis virgules en fin de liste retirés : JSON standard
        $json = json_decode(preg_replace('/,(\s*[}\]])/', '$1', preg_replace('#^\s*//.*$#m', '', $content)), true);
        if (!is_array($json) || !isset($json['commands']) || !is_array($json['commands'])) {
            self::logAdd('error', __('Fichier de description des commandes illisible', __FILE__) . ' : core/config/json/cmd/' . __CLASS__ . '.json');
            return;
        }
        $started = false;
        $order = 0;
        foreach ($json['commands'] as $command) {
            $plugin = (isset($command[__CLASS__]) && is_array($command[__CLASS__])) ? $command[__CLASS__] : array();
            if (!in_array($_calcul, $plugin['calculs'] ?? array(), true)) {
                continue;
            }
            if (isset($plugin['variant_cmd'][$_calcul]) && is_array($plugin['variant_cmd'][$_calcul])) {
                $command = array_replace_recursive($command, $plugin['variant_cmd'][$_calcul]);
            }
            $currentOrder = $order++;
            if (empty($command['logicalId']) || in_array($command['logicalId'], $_skip, true) || is_object($this->getCmd(null, $command['logicalId']))) {
                continue;
            }
            if (!$started) {
                self::logStart(__('Création des commandes', __FILE__), $this->getName(), 'info');
                $started = true;
            }
            $this->createCmd($command, $currentOrder);
        }
        if ($this->createRefreshCmd($started)) {
            $started = true;
        }
        if ($started) {
            self::logEnd();
        }
    }

    // Crée une commande décrite dans le fichier JSON (clés du fichier : voir son en-tête)
    private function createCmd($_command, $_order)
    {
        // Valeur absente ou vide : null (réglage par défaut de Jeedom)
        $get = function ($_src, $_key) {
            return (is_array($_src) && isset($_src[$_key]) && $_src[$_key] !== '') ? $_src[$_key] : null;
        };
        $display = $_command['display'] ?? array();
        $config = $_command['configuration'] ?? array();
        $class = __CLASS__ . 'Cmd';
        $cmd = new $class();
        $cmd->setEqLogic_id($this->getId());
        $cmd->setLogicalId($_command['logicalId']);
        $cmd->setName($get($_command, 'name') ?? $_command['logicalId']);
        $cmd->setType($get($_command, 'type') ?? 'info');
        $cmd->setSubType($get($_command, 'subtype') ?? 'binary');
        $template = $get($_command, 'template');
        if ($template !== null) {
            $cmd->setTemplate('dashboard', $template);
            $cmd->setTemplate('mobile', $template);
        }
        if (in_array($cmd->getSubType(), array('numeric', 'slider'), true)) {
            if ($get($_command, 'unit') !== null) {
                $cmd->setUnite($_command['unit']);
            }
            if ($get($config, 'min') !== null) {
                $cmd->setConfiguration('minValue', $config['min']);
            }
            if ($get($config, 'max') !== null) {
                $cmd->setConfiguration('maxValue', $config['max']);
            }
        }
        $cmd->setIsVisible(($_command['visible'] ?? true) ? 1 : 0);
        $cmd->setIsHistorized(!empty($_command['historized']) ? 1 : 0);
        if ($get($display, 'icon') !== null) {
            $cmd->setDisplay('icon', '<i class="' . $display['icon'] . '"></i>');
        }
        if (!empty($display['lineBefore'])) {
            $cmd->setDisplay('forceReturnLineBefore', 1);
        }
        if (!empty($display['iconName'])) {
            $cmd->setDisplay('showIconAndNamedashboard', 1);
        }
        if (!empty($display['hideName'])) {
            $cmd->setDisplay('showNameOndashboard', 0);
        }
        // Statistiques (case "Afficher les statistiques", Dashboard et mobile) : commande historisée seulement (sinon remises à 0 par le core)
        if (!empty($display['stats']) && $cmd->getIsHistorized() == 1) {
            $cmd->setDisplay('showStatsOndashboard', 1);
            $cmd->setDisplay('showStatsOnmobile', 1);
        }
        if ($get($config, 'calcul') !== null) {
            $cmd->setConfiguration('calculValueOffset', $config['calcul']);
        }
        if ($get($config, 'historizeRound') !== null) {
            $cmd->setConfiguration('historizeRound', $config['historizeRound']);
        }
        if ($get($_command, 'generic_type') !== null) {
            $cmd->setGeneric_type($_command['generic_type']);
        }
        if (!empty($config['repeat']) && $cmd->getType() == 'info') {
            $cmd->setConfiguration('repeatEventManagement', 'never');
        }
        $cmd->setOrder($_order);
        $cmd->save();
        self::logAdd('debug', '| :fg-info:' . __('Création Commande', __FILE__) . ' : :/fg:' . $cmd->getName() . ' ── ' . __('Type / SubType', __FILE__) . ' : ' . $cmd->getType() . '/' . $cmd->getSubType() . ' ── LogicalID : ' . $cmd->getLogicalId() . ' ── Template : ' . $template . ' ── ' . __('Type de générique', __FILE__) . ' : ' . $cmd->getGeneric_type() . ' ── ' . __('Ordre', __FILE__) . ' : ' . $_order);
    }

    // Commande Rafraichir, créée une seule fois (une ancienne commande nommée Rafraichir, sans logicalId, est conservée)
    // Renvoie true si la commande a été créée ; $_started : bloc de log déjà ouvert
    private function createRefreshCmd($_started)
    {
        if (is_object($this->getCmd(null, 'refresh')) || is_object(cmd::byEqLogicIdCmdName($this->getId(), __('Rafraichir', __FILE__)))) {
            return false;
        }
        if (!$_started) {
            self::logStart(__('Création des commandes', __FILE__), $this->getName(), 'info');
        }
        $class = __CLASS__ . 'Cmd';
        $refresh = new $class();
        $refresh->setEqLogic_id($this->getId());
        $refresh->setLogicalId('refresh');
        $refresh->setName(__('Rafraichir', __FILE__));
        $refresh->setType('action');
        $refresh->setSubType('other');
        $refresh->setIsVisible(1);
        $refresh->save();
        self::logAdd('debug', '| :fg-info:' . __('Création Commande', __FILE__) . ' : :/fg:' . $refresh->getName() . ' ── ' . __('Type / SubType', __FILE__) . ' : action/other ── LogicalID : refresh');
        return true;
    }

    /*  ********************** Lecture de la configuration (fonctions identiques dans les plugins rosee, baro et temperature) *************************** */
    // Valeur de la commande source choisie dans le réglage $_key (température, humidité...), en nombre.
    // Aucune commande : exception si le réglage est obligatoire, sinon null. $_cmd reçoit la commande source.
    private function getSourceValue($_key, $_label, $_unit = '', $_required = true, &$_cmd = null)
    {
        $_cmd = cmd::byId(str_replace('#', '', (string) $this->getConfiguration($_key)));
        if (!is_object($_cmd)) {
            if (!$_required) {
                return null;
            }
            throw new Exception(__('Configuration :', __FILE__) . ' ' . __('Le champ', __FILE__) . ' ' . $_label . ' ' . __('ne peut être vide', __FILE__) . ' [' . $this->getName() . ']');
        }
        $value = $_cmd->execCmd();
        if ($value === '' || $value === null) {
            throw new Exception(__('La valeur :', __FILE__) . ' ' . $_label . ' (' . $_cmd->getName() . ') ' . __('pour l\'équipement', __FILE__) . ' [' . $this->getName() . '] ' . __('ne peut être vide', __FILE__));
        }
        if (!is_numeric($value)) {
            throw new Exception(__('La valeur :', __FILE__) . ' ' . $_label . ' (' . $_cmd->getName() . ') ' . __('pour l\'équipement', __FILE__) . ' [' . $this->getName() . '] ' . __('doit être un nombre', __FILE__) . ' : ' . $value);
        }
        // Pression : le calcul attend des hPa. Une valeur en Pa (> 2000 ; aucune pression atmosphérique réaliste ne dépasse ~1100 hPa) est convertie en hPa.
        // Netatmo/Météo annoncent l'unité Pa mais renvoient déjà des hPa (valeur < 2000) : pas de conversion.
        if ($_key == 'pression' && (float) $value > 2000) {
            $value = (float) $value / 100;
        }
        self::logLine($_label . ' (' . $_cmd->getName() . ') : ' . $value . ' ' . ($_unit !== '' ? $_unit : $_cmd->getUnite()));
        $this->checkSourceDate($_key, $_label, $_cmd);
        return (float) $value;
    }

    // Valeur de la commande source non mise à jour depuis plus de 24 h : avertissement dans le log et message à l'utilisateur
    // (centre de messages, un seul message par équipement et par champ), message retiré dès que la valeur est de nouveau à jour
    private function checkSourceDate($_key, $_label, $_cmd)
    {
        $date = (string) $_cmd->getCollectDate();
        if ($date == '') {
            $date = (string) $_cmd->getValueDate();
        }
        $time = strtotime($date);
        $messageId = 'oldValue' . $this->getId() . $_key;
        if ($time !== false && (time() - $time) > 86400) {
            $message = __('La valeur :', __FILE__) . ' ' . $_label . ' (' . $_cmd->getHumanName() . ') ' . __('n\'a pas été mise à jour depuis plus de 24 h', __FILE__) . ' (' . $date . '). ' . __('Vérifier l\'équipement source', __FILE__);
            self::logLine(':fg-warning:' . $message . ':/fg:');
            message::add(__CLASS__, $this->getName() . ' : ' . $message, '', $messageId);
        } elseif (count(message::byPluginLogicalId(__CLASS__, $messageId)) > 0) {
            message::removeByPluginLogicalId(__CLASS__, $messageId);
        }
    }

    // Valeur numérique du réglage $_key (seuil, offset), $_default si le réglage est vide ou n'est pas un nombre
    private function getConfigNumber($_key, $_default, $_label, $_unit = '')
    {
        $value = str_replace(',', '.', trim((string) $this->getConfiguration($_key)));
        if (!is_numeric($value)) {
            self::logLine($_label . ' : ' . $_default . ' ' . $_unit . ' (' . __('valeur par défaut', __FILE__) . ')');
            return $_default;
        }
        self::logLine($_label . ' : ' . $value . ' ' . $_unit);
        return (float) $value;
    }

    /*  **********************Getteur Setteur*************************** */
    // Calcul et mise à jour des commandes de l'équipement ; une erreur est ajoutée au log puis renvoyée (message affiché à l'utilisateur)
    public function getInformations()
    {
        if (!$this->getIsEnable()) return;
        try {
            $this->updateValues();
        } catch (Throwable $e) {
            self::logAdd('error', $e->getMessage());
            throw $e;
        }
    }

    private function updateValues()
    {
        $calcul = $this->calculType();
        self::logStart(__('Mise à jour', __FILE__), $this->getName() . ' (' . $this->getHumanName() . ')');
        if (!isset(self::CALCUL_FIELDS[$calcul])) {
            throw new Exception(__('Le champ TYPE DE CALCUL ne peut être vide pour l\'équipement : ', __FILE__) . $this->getName());
        }
        self::logLine(__('Méthode de calcul', __FILE__) . ' : ' . $calcul);
        $skip = $this->getSkippedCmds();
        if (!empty($skip)) {
            self::logAdd('debug', '| :fg-info:───▶︎ ' . __('Mesures non recopiées dans des commandes', __FILE__) . ':/fg:');
        }

        /*  ********************** Mesures et réglages *************************** */
        $v = array();
        $dpr = 2.0;
        $sha = 2.8;
        $preSeuil = 30;
        $seuil = 40;
        if ($calcul != 'tendance') {
            $v['temperature'] = $this->getSourceValue('temperature', __('Température', __FILE__), '°C');
            $offset = $this->getConfigNumber('OffsetT', 0, __('Offset Température', __FILE__), '°C');
            if ($offset != 0) {
                $v['temperature'] += $offset;
                self::logLine(__('Température avec Offset', __FILE__) . ' : ' . $v['temperature'] . ' °C');
            }
            $v['humidityrel'] = $this->getSourceValue('humidite', __('Humidité Relative', __FILE__), '%');
        }
        $pressureCmd = null;
        if ($calcul != 'temperature') {
            // Pression facultative (1013,25 hPa par défaut), sauf pour la tendance qui utilise son historique
            $required = ($calcul == 'tendance' || trim((string) $this->getConfiguration('pression')) !== '');
            $v['pressure'] = $this->getSourceValue('pression', __('Pression Atmosphérique', __FILE__), 'hPa', $required, $pressureCmd);
            if ($v['pressure'] === null) {
                $v['pressure'] = 1013.25;
                self::logLine(__('Pression atmosphérique aucun équipement sélectionné, valeur par défaut', __FILE__) . ' : 1013.25 hPa');
            }
        }
        if ($calcul == 'temperature') {
            $v['wind'] = $this->getSourceValue('wind', __('Vitesse du Vent', __FILE__), '', true, $windCmd);
            $unit = $windCmd->getUnite();
            if ($unit == 'm/s') {
                $v['wind'] *= 3.6;
                self::logLine(__('La vitesse du vent sélectionnée est en m/s, le plugin va convertir en km/h', __FILE__) . ' : ' . $v['wind'] . ' km/h');
            } elseif ($unit == '') {
                self::logLine(':fg-warning:' . __('Aucune unité pour la vitesse du vent n\'est renseignée, le plugin va faire les calculs en utilisant l\'unité : km/h', __FILE__) . ':/fg:');
            }
            $preSeuil = $this->getConfigNumber('PRE_SEUIL', 30, __('Seuil Préalerte Humidex', __FILE__), '°C');
            $seuil = $this->getConfigNumber('SEUIL', 40, __('Seuil Alerte Humidex', __FILE__), '°C');
        }
        if (in_array($calcul, array('rosee', 'givre', 'rosee_givre'), true)) {
            $dpr = $this->getConfigNumber('DPR', 2.0, __('Seuil DPR', __FILE__), '°C');
        }
        if (in_array($calcul, array('givre', 'rosee_givre'), true)) {
            $sha = $this->getConfigNumber('SHA', 2.8, __('Seuil d\'Humidité Absolue', __FILE__), 'g/m³');
        }
        if ($calcul == 'tendance') {
            // Historique de la pression nécessaire à la tendance
            if ($pressureCmd->getIsHistorized() != 1) {
                $message = __('L\'historique de la commande', __FILE__) . ' ' . $pressureCmd->getName() . ' ' . __('doit être activé', __FILE__);
                self::logLine(':fg-danger:[ALERT] ' . $message . ':/fg:');
                message::add(__CLASS__, $this->getName() . ' : ' . $message, '', 'history' . $this->getId());
            } else {
                self::logLine(':fg-success:' . __('L\'historique de la commande', __FILE__) . ':/fg: ' . $pressureCmd->getName() . ':fg-success: ' . __('est bien activé', __FILE__) . ':/fg:');
            }
        }
        self::logEnd();

        /*  ********************** Calculs *************************** */
        if (in_array($calcul, array('humidityabs', 'givre', 'rosee_givre'), true)) {
            self::logStart(__('Calcul de l\'humidité absolue', __FILE__), $this->getName(), 'warning');
            $v = array_merge($v, self::getHumidity($v['temperature'], $v['humidityrel'], $v['pressure']));
            self::logEnd();
        }
        if (in_array($calcul, array('rosee', 'givre', 'rosee_givre'), true)) {
            self::logStart(__('Calcul du point de rosée', __FILE__), $this->getName(), 'warning');
            $v = array_merge($v, self::getRosee($v['temperature'], $v['humidityrel'], $dpr));
            self::logEnd();
        }
        if (in_array($calcul, array('givre', 'rosee_givre'), true)) {
            self::logStart(__('Calcul du point de givrage', __FILE__), $this->getName(), 'warning');
            $v = array_merge($v, self::getGivre($v['temperature'], $sha, $v['humidityabs_m3'], $v['rosee']));
            if ($v['alert_2'] == 1 && $v['alert_1'] == 1) {
                $v['alert_1'] = 0;
                self::logLine(__('Annulation alerte rosée', __FILE__));
            }
            self::logEnd();
        }
        if ($calcul == 'tendance') {
            self::logStart(__('Calcul de la tendance', __FILE__), $this->getName(), 'warning');
            $tendance = self::getTendance($pressureCmd->getId());
            if ($tendance['valid']) {
                unset($tendance['valid']);
                $v = array_merge($v, $tendance);
            } else {
                // Historique incomplet : tendance non mise à jour
                self::logLine(':fg-warning:' . __('Problème avec l\'historique de la pression atmosphérique', __FILE__) . ' ::/fg: ' . __('Non mise à jour de la tendance et de la tendance numérique', __FILE__));
            }
            self::logEnd();
        }
        if ($calcul == 'temperature') {
            self::logStart(__('Calcul de la température ressentie', __FILE__), $this->getName(), 'warning');
            $v = array_merge($v, self::getTemperature($v['wind'], $v['temperature'], $v['humidityrel'], $preSeuil, $seuil));
            self::logEnd();
        }

        /*  ********************** Mise à jour des commandes *************************** */
        self::logStart(__('Mise à jour des valeurs', __FILE__), $this->getName(), 'info');
        $cmds = array();
        foreach ($this->getCmd('info') as $cmd) {
            $cmds[$cmd->getLogicalId()] = $cmd;
        }
        foreach (self::CALCUL_FIELDS[$calcul] as $logicalId) {
            if (!isset($cmds[$logicalId]) || !array_key_exists($logicalId, $v) || in_array($logicalId, $skip, true)) {
                continue;
            }
            $this->checkAndUpdateCmd($cmds[$logicalId], $v[$logicalId]);
            self::logAdd('debug', '| :fg-info:───▶︎ ' . $cmds[$logicalId]->getName() . ' ::/fg: ' . $v[$logicalId] . ' ' . $cmds[$logicalId]->getUnite());
        }
        self::logEnd();

        // Saison (option "Créer les commandes de la saison") : commandes mises à jour quel que soit le type de calcul
        if ($this->getConfiguration('createSeason', 0) == 1) {
            self::logStart(__('Saison', __FILE__), $this->getName(), 'info');
            foreach (self::seasonInfo() as $logicalId => $value) {
                if (isset($cmds[$logicalId])) {
                    $this->checkAndUpdateCmd($cmds[$logicalId], $value);
                    self::logLine($cmds[$logicalId]->getName() . ' : ' . $value . ' ' . $cmds[$logicalId]->getUnite());
                }
            }
            self::logEnd();
        }
    }

    /*  ********************** Calculs (fonctions identiques dans les plugins rosee, baro et temperature) *************************** */
    // Humidité absolue (g/m³), pression de vapeur réelle (Pa) et rapport de mélange (g/kg)
    // $temperature : °C, $humidity : humidité relative %, $pressure : hPa
    public static function getHumidity($temperature, $humidity, $pressure)
    {
        $pvs = pow(10, 2.7877 + (7.625 * $temperature) / (241.6 + $temperature));
        self::logLine(__('Pression de saturation de la vapeur d\'eau [variable : pvs]', __FILE__) . ' : ' . $pvs . ' Pa');
        $pressure_vapor = $humidity * $pvs / 100;
        $pressure_pa = $pressure * 100;
        if ($pressure_pa <= $pressure_vapor) {
            throw new Exception(__('Pression atmosphérique', __FILE__) . ' ' . __('trop faible pour le calcul', __FILE__) . ' : ' . $pressure . ' hPa');
        }
        // Rapport pression de vapeur / pression de l'air sec, commun à l'humidité absolue et au rapport de mélange
        $ratio = $pressure_vapor / ($pressure_pa - $pressure_vapor);
        $humi_a = 0.622 * $ratio;
        self::logLine(__('Humidité absolue en kg d\'eau par kg d\'air', __FILE__) . ' : ' . $humi_a . ' kg');
        $v = 461.24 * (0.622 + $humi_a) * ($temperature + 273.15) / $pressure_pa;
        self::logLine(__('Volume spécifique [variable : v]', __FILE__) . ' : ' . $v . ' m³/kg');
        $result = array(
            'humidityabs_m3' => 1000 * $humi_a / $v,
            'pressure_vapor' => $pressure_vapor,
            // Masses molaires de l'eau (18,0154) et de l'air (28,965) en kg/kmol, rapport en g/kg
            'mixing_ratio' => 18.0154 / 28.965 * 1000 * $ratio
        );
        self::logLine(__('Humidité Absolue', __FILE__) . ' : ' . $result['humidityabs_m3'] . ' g/m³');
        self::logLine(__('Pression de vapeur réelle', __FILE__) . ' : ' . $result['pressure_vapor'] . ' Pa');
        self::logLine(__('Rapport de mélange', __FILE__) . ' : ' . $result['mixing_ratio'] . ' g/kg');
        return $result;
    }

    // Point de rosée (°C, formule de Magnus) et alerte rosée (écart température / point de rosée inférieur ou égal au seuil $dpr)
    public static function getRosee($temperature, $humidity, $dpr)
    {
        // Paramètres de Magnus pour l'air saturé (entre -45 °C et +60 °C)
        $beta = 17.62;
        $lambda = 243.12;
        if ($humidity <= 0) {
            self::logLine(':fg-warning:' . __('Humidité Relative', __FILE__) . ' ' . __('nulle, calcul avec', __FILE__) . ' 0.1 %:/fg:');
            $humidity = 0.1;
        }
        $gamma = log($humidity / 100) + ($beta * $temperature) / ($lambda + $temperature);
        $rosee = $lambda * $gamma / ($beta - $gamma);
        $gap = $temperature - $rosee;
        $alert = ($gap <= $dpr) ? 1 : 0;
        self::logLine(__('Point de Rosée', __FILE__) . ' : ' . $rosee . ' °C');
        self::logLine(__('Température / point de Rosée', __FILE__) . ' : ' . $gap . ' °C ── ' . __('Seuil DPR', __FILE__) . ' : ' . $dpr . ' °C ── ' . __('État alerte rosée', __FILE__) . ' : ' . $alert);
        return array('rosee' => $rosee, 'alert_1' => $alert);
    }

    // Point de givrage (°C), alerte givre et message (cas 0 à 3), à partir du point de rosée $rosee (°C) et de l'humidité absolue (g/m³)
    public static function getGivre($temperature, $SHA, $humidityabs_m3, $rosee)
    {
        $result = array('td_num' => 0, 'td' => __('Aucun risque de Givre', __FILE__), 'alert_2' => 0, 'frost_point' => 5);
        if ($temperature > 5) {
            self::logLine(__('Température supérieure à 5 °C : pas de calcul de l\'alerte givre, point de givrage fixé à 5 °C', __FILE__) . ' (' . $temperature . ' °C)');
            return $result;
        }
        $temperature_k = $temperature + 273.15;
        $frost = 2671.02 / (2954.61 / $temperature_k + 2.193665 * log($temperature_k) - 13.3448) + ($rosee + 273.15) - $temperature_k - 273.15;
        $result['frost_point'] = $frost;
        if ($temperature <= 1 && $frost <= 0) {
            $result['alert_2'] = 1;
            if ($humidityabs_m3 > $SHA) { // Cas N°3
                $result['td_num'] = 3;
                $result['td'] = __('Givre, Présence de givre', __FILE__);
            } elseif ($humidityabs_m3 < $SHA) { // Cas N°1
                $result['td_num'] = 1;
                $result['td'] = __('Givre peu probable malgré la température', __FILE__);
            }
        } elseif ($temperature <= 4 && $frost <= 0.5) { // Cas N°2
            $result['alert_2'] = 1;
            $result['td_num'] = 2;
            $result['td'] = __('Risque de givre', __FILE__);
        }
        self::logLine(__('Point de Givrage', __FILE__) . ' : ' . $frost . ' °C');
        self::logLine(__('Cas Actuel N°', __FILE__) . ' ' . $result['td_num'] . ' ── ' . __('Alerte givre', __FILE__) . ' : ' . $result['alert_2'] . ' ── ' . __('Message', __FILE__) . ' : ' . $result['td']);
        return $result;
    }

    // Textes de la tendance numérique 0 à 5
    public static function tendanceTexts()
    {
        return array(
            0 => __('Forte dégradation, instable', __FILE__),
            1 => __('Dégradation, mauvais temps durable', __FILE__),
            2 => __('Lente dégradation, temps stable', __FILE__),
            3 => __('Lente amélioration, temps stable', __FILE__),
            4 => __('Amélioration, beau temps durable', __FILE__),
            5 => __('Forte embellie, instable', __FILE__)
        );
    }

    // Tendance météo à partir de l'historique de la pression (commande $pressureID) : dernière mesure, mesures 2 h et 4 h plus tôt
    // sources : http://www.freescale.com/files/sensors/doc/app_note/AN3914.pdf
    // et : https://www.parallax.com/sites/default/files/downloads/29124-Altimeter-Application-Note-501.pdf
    // valid à false si l'historique est incomplet (tendance à ne pas mettre à jour)
    public static function getTendance($pressureID)
    {
        $invalid = array('valid' => false);
        $end = strtotime((string) scenarioExpression::collectDate($pressureID));
        if ($end === false || $end <= 0) {
            self::logLine(':fg-danger:[ALERT] ' . __('L\'historique de la commande', __FILE__) . ' ' . __('Pression atmosphérique', __FILE__) . ' ' . __('est nulle', __FILE__) . ':/fg:');
            return $invalid;
        }
        // Mesure la plus récente sur 15 minutes, à la dernière valeur puis 2 h et 4 h avant
        $h = array();
        foreach (array(0 => '-15min', 2 => '-2h', 4 => '-4h') as $hours => $label) {
            $endDate = date('Y-m-d H:i:s', $end - $hours * 3600);
            $startDate = date('Y-m-d H:i:s', $end - $hours * 3600 - 900);
            $value = scenarioExpression::lastBetween($pressureID, $startDate, $endDate);
            if (!is_numeric($value) || $value == 0) {
                self::logLine(':fg-danger:[ALERT] ' . __('L\'historique de la commande', __FILE__) . ' ' . __('Pression atmosphérique', __FILE__) . ' ' . $label . ' ' . __('est nulle', __FILE__) . ':/fg: (' . $startDate . ' / ' . $endDate . ')');
                return $invalid;
            }
            $h[$hours] = (float) $value;
            self::logLine(':fg-success:Timestamp ' . $label . ' ::/fg: ' . $startDate . ' / ' . $endDate . ' ── ' . __('Pression atmosphérique', __FILE__) . ' : ' . $value . ' hPa');
        }
        $td2h = ($h[0] - $h[2]) / 2;
        $td4h = ($h[0] - $h[4]) / 4;
        $dPdT = round(0.5 * $td2h + 0.5 * $td4h, 3);
        self::logLine(__('Tendance', __FILE__) . ' -2h : ' . $td2h . ' hPa/h ── ' . __('Tendance', __FILE__) . ' -4h : ' . $td4h . ' hPa/h ── ' . __('Tendance Moyenne', __FILE__) . ' (dPdT) : ' . $dPdT . ' hPa/h');
        // Seuils de la tendance moyenne (hPa/h) : tendance strictement supérieure au seuil, sinon 0
        $texts = self::tendanceTexts();
        $result = array('valid' => true, 'dPdT' => $dPdT, 'td_num' => 0, 'td' => $texts[0]);
        foreach (array(5 => 2.5, 4 => 0.5, 3 => 0, 2 => -0.5, 1 => -2.5) as $num => $threshold) {
            if ($dPdT > $threshold) {
                $result['td_num'] = $num;
                $result['td'] = $texts[$num];
                break;
            }
        }
        self::logLine(__('Tendance', __FILE__) . ' : ' . $result['td_num'] . ' ── ' . $result['td']);
        return $result;
    }

    // Température ressentie (windchill, °C), indice de chaleur (humidex), message (-7 à 8) et alertes humidex (seuils $pre_seuil et $seuil)
    // $wind : km/h ; sources : http://www.meteo-mussidan.fr/hum.php et https://fr.m.wikipedia.org/wiki/Refroidissement_éolien#Calcul
    public static function getTemperature($wind, $temperature, $humidity, $pre_seuil, $seuil)
    {
        if ($temperature > 10) {
            $windchill = $temperature;
        } elseif ($wind >= 4.8) {
            $windchill = 13.12 + 0.6215 * $temperature + (0.3965 * $temperature - 11.37) * pow($wind, 0.16);
        } else {
            $windchill = $temperature + 0.2 * (0.1345 * $temperature - 1.59) * $wind;
        }
        self::logLine(__('Température ressentie', __FILE__) . ' (Windchill) : ' . $windchill . ' °C');
        // Pression de vapeur saturante (hPa) puis humidex, jamais inférieur à la température
        $temperature_k = $temperature + 273.15;
        $eTs = pow(10, -2937.4 / $temperature_k - 4.9283 * log10($temperature_k) + 23.5471);
        $humidex = round($temperature + ($eTs * $humidity / 100 - 10) * 5 / 9);
        if ($humidex < $temperature) {
            $humidex = $temperature;
        }
        self::logLine(__('Indice de Chaleur', __FILE__) . ' (Humidex) : ' . $humidex);
        if ($temperature < 10) {
            // Windchill strictement supérieur au seuil (°C), sinon -7
            $levels = array(
                array(0, -1, __('Pas de risque de gelures ni d’hypothermie (pour une exposition normale)', __FILE__)),
                array(-10, -2, __('Faible risque de gelures', __FILE__)),
                array(-28, -3, __('Faible risque de gelures et d’hypothermie', __FILE__)),
                array(-40, -4, __('Risque modéré de gelures en 10 à 30 minutes de la peau exposée et d’hypothermie', __FILE__)),
                array(-48, -5, __('Risque élevé de gelures en 5 à 10 minutes (voir note) de la peau exposée et d’hypothermie', __FILE__)),
                array(-55, -6, __('Risque très élevé de gelures en 2 à 5 minutes (voir note) sans protection intégrale ni activité', __FILE__))
            );
            $td_num = -7;
            $td = __('Danger ! Risque extrêmement élevé de gelures en moins de 2 minutes (voir note) et d\'hypothermie. Rester à l\'abri', __FILE__);
            foreach ($levels as $level) {
                if ($windchill > $level[0]) {
                    list(, $td_num, $td) = $level;
                    break;
                }
            }
        } else {
            // Humidex inférieur ou égal au seuil, sinon 8 (1 : humidex inférieur à 15)
            $levels = array(
                array(19, 2, __('Aucun inconfort', __FILE__)),
                array(29, 3, __('Sensation de bien-être', __FILE__)),
                array(34, 4, __('Sensation d\'inconfort plus ou moins grande', __FILE__)),
                array(39, 5, __('Sensation d\'inconfort assez grande. Prudence. Ralentir certaines activités en plein air.', __FILE__)),
                array(45, 6, __('Sensation d\'inconfort généralisée. Danger. Éviter les efforts.', __FILE__)),
                array(53, 7, __('Danger extrême. Arrêt de travail dans de nombreux domaines.', __FILE__))
            );
            $td_num = 8;
            $td = __('Coup de chaleur imminent (danger de mort).', __FILE__);
            if ($humidex < 15) {
                $td_num = 1;
                $td = __('Sensation de frais ou de froid', __FILE__);
            } else {
                foreach ($levels as $level) {
                    if ($humidex <= $level[0]) {
                        list(, $td_num, $td) = $level;
                        break;
                    }
                }
            }
        }
        $alert_1 = ($humidex >= $pre_seuil) ? 1 : 0;
        $alert_2 = ($humidex >= $seuil) ? 1 : 0;
        self::logLine(__('Message', __FILE__) . ' : ' . $td_num . ' ── ' . $td);
        self::logLine(__('Seuil Préalerte', __FILE__) . ' Humidex : ' . $alert_1 . ' ── ' . __('Seuil Alerte Haute', __FILE__) . ' Humidex : ' . $alert_2);
        return array('windchill' => $windchill, 'humidex' => $humidex, 'td' => $td, 'td_num' => $td_num, 'alert_1' => $alert_1, 'alert_2' => $alert_2);
    }

    /*  ********************** Saison (fonctions identiques dans les plugins rosee, baro et temperature) *************************** */
    // Saison du jour (hémisphère nord), calculée par les dates astronomiques des équinoxes et solstices :
    // nom, numéro (0 = printemps, 1 = été, 2 = automne, 3 = hiver), jours écoulés, prochaine saison et jours avant celle-ci.
    // Algorithme des équinoxes et solstices : Institut de Mécanique Céleste - Bureau des longitudes - Observatoire de Paris
    // (G. Satre, 1999), adapté en PHP par Diving91 ; phase 1 = mars, 2 = juin, 3 = septembre, 4 = décembre.
    public static function seasonInfo()
    {
        $today = date('Y-m-d');
        $year = (int) date('Y');
        $names = array(1 => __('Printemps', __FILE__), 2 => __('Été', __FILE__), 3 => __('Automne', __FILE__), 4 => __('Hiver', __FILE__));
        // Dates des quatre phases de l'année en cours
        $phaseDates = array();
        for ($i = 1; $i <= 4; $i++) {
            $phaseDates[$i] = self::seasonPhaseDate($year, $i);
        }
        // Phase (saison) en cours : avant l'équinoxe de mars ou à partir du solstice de décembre = hiver
        if ($today < $phaseDates[1] || $today >= $phaseDates[4]) {
            $phase = 4;
        } elseif ($today < $phaseDates[2]) {
            $phase = 1;
        } elseif ($today < $phaseDates[3]) {
            $phase = 2;
        } else {
            $phase = 3;
        }
        // Début de la saison en cours (hiver avant l'équinoxe de mars : solstice de décembre de l'année précédente)
        $start = ($phaseDates[$phase] > $today) ? self::seasonPhaseDate($year - 1, 4) : $phaseDates[$phase];
        $daysSince = (int) round((strtotime($today) - strtotime($start)) / 86400);
        // Prochaine saison (après le solstice de décembre : équinoxe de mars de l'année suivante)
        $nextPhase = $phase % 4 + 1;
        $next = self::seasonPhaseDate($year, $nextPhase);
        if ($next < $today) {
            $next = self::seasonPhaseDate($year + 1, 1);
        }
        $daysBefore = (int) round((strtotime($next) - strtotime($today)) / 86400);
        return array(
            'saison' => $names[$phase],
            'saison_num' => $phase - 1,
            'saison_depuis' => $daysSince,
            'saison_prochaine' => $names[$nextPhase],
            'saison_prochaine_jours' => $daysBefore
        );
    }

    // Troncature vers zéro (partie entière signée)
    private static function seasonTrunc($_x)
    {
        return ($_x > 0.0) ? floor($_x) : ceil($_x);
    }

    // Date (Y-m-d) correspondant à un jour julien
    private static function seasonJjToDate($_jj)
    {
        $z = self::seasonTrunc($_jj + 0.5);
        $alpha = self::seasonTrunc(($z - 1867216.25) / 36524.25);
        $a = $z + 1 + $alpha - self::seasonTrunc($alpha / 4);
        $b = $a + 1524;
        $c = self::seasonTrunc(($b - 122.1) / 365.25);
        $d = self::seasonTrunc(365.25 * $c);
        $e = self::seasonTrunc(($b - $d) / 30.6001);
        $day = self::seasonTrunc($b - $d - self::seasonTrunc(30.6001 * $e));
        $month = ($e < 13.5) ? self::seasonTrunc($e - 1) : self::seasonTrunc($e - 13);
        $yr = ($month >= 3) ? self::seasonTrunc($c - 4716) : self::seasonTrunc($c - 4715);
        return sprintf('%04d-%02d-%02d', $yr, $month, $day);
    }

    // Date (Y-m-d) de l'équinoxe ou du solstice de l'année $_year : $_phase 1 = mars, 2 = juin, 3 = septembre, 4 = décembre
    // (c) Institut de Mécanique Céleste - Bureau des longitudes - Observatoire de Paris
    private static function seasonPhaseDate($_year, $_phase)
    {
        $k = $_year - 2000 - 1;
        $dk = $k + 0.25 * (3 + $_phase);
        $t = 0.21451814 + 0.99997862442 * $dk;
        $t += 0.00642125 * sin(1.580244 + 0.0001621008 * $dk) + 0.0031065 * sin(4.143931 + 6.2829005032 * $dk);
        $t += 0.00190024 * sin(5.604775 + 6.2829478479 * $dk) + 0.00178801 * sin(3.987335 + 6.2828291282 * $dk);
        $t += 0.00004981 * sin(1.507976 + 6.283109952 * $dk) + 0.00006264 * sin(5.723365 + 6.283062603 * $dk);
        $t += 0.00006262 * sin(5.702396 + 6.2827383999 * $dk) + 0.00003833 * sin(7.166906 + 6.2827857489 * $dk);
        $t += 0.00003616 * sin(5.58175 + 6.2829912245 * $dk) + 0.00003597 * sin(5.591081 + 6.2826670315 * $dk);
        $t += 0.00003744 * sin(4.3918 + 12.5657883 * $dk) + 0.00001827 * sin(8.3129 + 12.56582984 * $dk);
        $t += 0.00003482 * sin(8.1219 + 12.56572963 * $dk) - 0.00001327 * sin(-2.1076 + 0.33756278 * $dk);
        $t -= 0.00000557 * sin(5.549 + 5.753262 * $dk) + 0.00000537 * sin(1.255 + 0.003393 * $dk);
        $t += 0.00000486 * sin(19.268 + 77.7121103 * $dk) - 0.00000426 * sin(7.675 + 7.8602511 * $dk);
        $t -= 0.00000385 * sin(2.911 + 0.0005412 * $dk) - 0.00000372 * sin(2.266 + 3.9301258 * $dk);
        $t -= 0.0000021 * sin(4.785 + 11.5065238 * $dk) + 0.0000019 * sin(6.158 + 1.5774 * $dk);
        $t += 0.00000204 * sin(0.582 + 0.5296557 * $dk) - 0.00000157 * sin(1.782 + 5.8848012 * $dk);
        $t += 0.00000137 * sin(-4.265 + 0.3980615 * $dk) - 0.00000124 * sin(3.871 + 5.2236573 * $dk);
        $t += 0.00000119 * sin(2.145 + 5.5075293 * $dk) + 0.00000144 * sin(0.476 + 0.0261074 * $dk);
        $t += 0.00000038 * sin(6.45 + 18.848689 * $dk) + 0.00000078 * sin(2.8 + 0.775638 * $dk);
        $t -= 0.00000051 * sin(3.67 + 11.790375 * $dk) + 0.00000045 * sin(-5.79 + 0.796122 * $dk);
        $t += 0.00000024 * sin(5.61 + 0.213214 * $dk) + 0.00000043 * sin(7.39 + 10.976868 * $dk);
        $t -= 0.00000038 * sin(3.1 + 5.486739 * $dk) - 0.00000033 * sin(0.64 + 2.544339 * $dk);
        $t += 0.00000033 * sin(-4.78 + 5.573024 * $dk) - 0.00000032 * sin(5.33 + 6.069644 * $dk);
        $t -= 0.00000021 * sin(2.65 + 0.020781 * $dk) - 0.00000021 * sin(5.61 + 2.9424 * $dk);
        $t += 0.00000019 * sin(-0.93 + 0.000799 * $dk) - 0.00000016 * sin(3.22 + 4.694014 * $dk);
        $t += 0.00000016 * sin(-3.59 + 0.006829 * $dk) - 0.00000016 * sin(1.96 + 2.146279 * $dk);
        $t -= 0.00000016 * sin(5.92 + 15.720504 * $dk) + 0.00000115 * sin(23.671 + 83.9950108 * $dk);
        $t += 0.00000115 * sin(17.845 + 71.4292098 * $dk);
        $jjd = 2451545 + $t * 365.25;
        $d = $_year / 100;
        $tetuj = (32.23 * ($d - 18.3) * ($d - 18.3) - 15) / 86400;
        $jjd = $jjd - $tetuj + 0.0003472222;
        return self::seasonJjToDate($jjd);
    }
}

class roseeCmd extends cmd
{
    /*     * *************************Attributs****************************** */

    /*     * ***********************Methode static*************************** */

    /*     * *********************Methode d'instance************************* */
    public function dontRemoveCmd()
    {
        return $this->getLogicalId() == 'refresh';
    }

    public function execute($_options = null)
    {
        $eqLogic = $this->getEqLogic();
        if (!is_object($eqLogic)) {
            return;
        }
        if ($this->getLogicalId() == 'refresh') {
            $eqLogic::logAdd('debug', ' ─────────▶︎ ' . __('Début de l\'actualisation manuelle', __FILE__));
            $eqLogic->getInformations();
            $eqLogic::logAdd('debug', ' ─────────▶︎ ' . __('Fin de l\'actualisation manuelle', __FILE__));
            return;
        }
        $eqLogic::logAdd('debug', '| [WARNING] ' . __('Pas d\'action pour la commande exécutée', __FILE__) . ' : ' . $this->getLogicalId());
    }
}
