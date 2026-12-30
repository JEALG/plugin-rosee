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

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

function rosee_install()
{
    // Config CRON
    config::save('functionality::cron5::enable', 0, 'rosee');
    config::save('functionality::cron10::enable', 0, 'rosee');
    config::save('functionality::cron15::enable', 0, 'rosee');
    config::save('functionality::cron30::enable', 1, 'rosee');
    config::save('functionality::cronHourly::enable', 0, 'rosee');

    $cron = cron::byClassAndFunction('rosee', 'pull');
    if (is_object($cron)) {
        $cron->remove();
    }

    //message::add('Plugin Rosée - Givre - Tendance', 'Merci pour l\'installation du plugin.');
}

function rosee_update()
{
    // Pas de clé API (aucune API plugin exposée) : purge d'une éventuelle clé héritée
    rosee_removeApiKey();

    $cron = cron::byClassAndFunction('rosee', 'pull');
    if (is_object($cron)) {
        $cron->remove();
    }

    if (config::byKey('functionality::cron5::enable', 'rosee', -1) == -1) {
        config::save('functionality::cron5::enable', 0, 'rosee');
    }

    if (config::byKey('functionality::cron10::enable', 'rosee', -1) == -1) {
        config::save('functionality::cron10::enable', 0, 'rosee');
    }

    if (config::byKey('functionality::cron15::enable', 'rosee', -1) == -1) {
        config::save('functionality::cron15::enable', 0, 'rosee');
    }

    if (config::byKey('functionality::cron30::enable', 'rosee', -1) == -1) {
        config::save('functionality::cron30::enable', 1, 'rosee');
    }

    if (config::byKey('functionality::cronHourly::enable', 'rosee', -1) == -1) {
        config::save('functionality::cronHourly::enable', 0, 'rosee');
    }

    rosee_removeOldFiles();

    $plugin = plugin::byId('rosee');
    $eqLogics = eqLogic::byType($plugin->getId());
    log::add('rosee', 'debug', '│ :fg-warning:' . (__('Étape', __FILE__)) . ' 1/2 :/fg:───▶︎ ' . (__('Mise en place des nouveautés', __FILE__)));
    foreach ($eqLogics as $eqLogic) {
        rosee_updateLogicalId($eqLogic, 'humidityabs', null, '2');
        rosee_updateLogicalId($eqLogic, 'rosee', null, '2');
        rosee_updateLogicalId($eqLogic, 'givrage', 'frost_point', '2'); // Modification du 06/07/2024 -> changement de logicalId de givrage à frost_point
        rosee_updateLogicalId($eqLogic, 'humidityabs', 'humidityabs_m3', null); // Modification du 06/07/2024 -> changement de logicalId de humidityabs à humidityabs_m3
        rosee_updateLogicalId($eqLogic, 'td', null, null, 'Message'); // Modification du 7/12/2020
        rosee_updateLogicalId($eqLogic, 'td_num', null, null, 'Message numérique'); // Modification du 7/12/2020
        rosee_updateLogicalId($eqLogic, 'windchill', null, null, 'Température ressentie'); // Modification du 7/12/2020
        rosee_updateLogicalId($eqLogic, 'heat_index', 'humidex', 0, 'Indice de Chaleur (Humidex)', 'DELETE'); // Modification du 7/12/2020
        rosee_updateLogicalId($eqLogic, 'humidityabs_m3', null, 0, null, 'g/m³'); // Modification du 4/05/2025
        rosee_updateLogicalId($eqLogic, 'mixing_ratio', null, 2, null, 'g/kg', 'DELETE'); // Modification du 4/05/2025
        // Recopie des mesures (case "Recopier les mesures") : conservée pour les équipements qui ont déjà ces commandes, désactivée pour les autres
        if ($eqLogic->getConfiguration('copySourceCmd', '') === '') {
            $copy = 0;
            foreach (array('temperature', 'humidityrel', 'pressure', 'wind') as $logicalId) {
                if (is_object($eqLogic->getCmd('info', $logicalId))) {
                    $copy = 1;
                    break;
                }
            }
            $eqLogic->setConfiguration('copySourceCmd', $copy);
            $eqLogic->save(true);
            log::add('rosee', 'debug', '│ ───▶︎ ' . $eqLogic->getHumanName() . ' : ' . __('Recopie des mesures', __FILE__) . ' = ' . $copy);
        }
        // Type générique "default" (inexistant) des anciennes versions retiré
        foreach (array('pressure_vapor', 'mixing_ratio') as $logicalId) {
            $command = $eqLogic->getCmd(null, $logicalId);
            if (is_object($command) && $command->getGeneric_type() == 'default') {
                $command->setGeneric_type('');
                $command->save(true);
            }
        }
    }

    log::add('rosee', 'debug', '│ :fg-warning:' . (__('Étape', __FILE__)) . ' 2/2 :/fg:───▶︎ ' . (__('Sauvegarde des équipements', __FILE__)));
    // Sauvegarde complète (postSave) : nouvelles commandes créées puis valeurs mises à jour pour les équipements actifs
    // Erreur d'un équipement (configuration incomplète) déjà ajoutée au log par le plugin : la mise à jour continue avec les suivants
    rosee_removeConstantCalcul();
    rosee_fixCmdNames();
    foreach (eqLogic::byType('rosee') as $eq) {
        try {
            $eq->save();
        } catch (Throwable $e) {
        }
    }

    // Sécurité : si une clé API subsiste malgré la purge, la désactiver et la restreindre
    rosee_disableApiKey();
}

// Nom préfixé par l'id du plugin : pas de conflit avec la même fonction d'un autre plugin chargée dans le même processus PHP
function rosee_updateLogicalId($eqLogic, $from, $to, $_historizeRound = null, $name = null, $unite = null, $_calculValueOffset = null)
{
    $command = $eqLogic->getCmd(null, $from);
    if (is_object($command)) {
        if ($to != null) {
            $command->setLogicalId($to);
        }
        if ($_historizeRound != null) {
            log::add('rosee', 'debug', '[INFO] ' . __('Correction de l\'Arrondi (Nombre de décimale) pour', __FILE__) . ' : ' . $from . ' ->  ' . __('Par la valeur', __FILE__) . ' : ' . $_historizeRound);
            $command->setConfiguration('historizeRound', $_historizeRound);
        }
        if ($_calculValueOffset != null) {
            log::add('rosee', 'debug', '[INFO] ' . __('Correction de la formule de calcul', __FILE__) . ' : ' . $from . ' ->  ' . __('Par la formule', __FILE__) . ' : ' . $_calculValueOffset);
            if ($_calculValueOffset  == 'DELETE') {
                $command->setConfiguration('calculValueOffset', null);
            } else {
                $command->setConfiguration('calculValueOffset', $_calculValueOffset);
            }
        }
        if ($name != null) {
            //$command->setName($name);
        }
        if ($unite != null) {
            if ($unite == 'DELETE') {
                $unite = null;
            } else {
                $command->setUnite($unite);
            }
        }
        $command->save(true);
    }
}

// Fichiers des anciennes versions supprimés à la mise à jour (la mise à jour du plugin ne retire pas les fichiers absents de la nouvelle version)
function rosee_removeOldFiles()
{
    $oldFiles = array(
        // Fichier de présentation du dépôt GitHub, inutile dans Jeedom
        'README.md',
        // Anciennes icônes de la tendance (remplacées par tendance_N_light.svg et tendance_N_dark.svg)
        'core/template/img/tendance_0.png',
        'core/template/img/tendance_1.png',
        'core/template/img/tendance_2.png',
        'core/template/img/tendance_3.png',
        'core/template/img/tendance_4.png',
        'core/template/img/tendance_5.png',
    );
    $root = dirname(__FILE__) . '/../';
    foreach ($oldFiles as $oldFile) {
        if (!file_exists($root . $oldFile)) {
            continue;
        }
        unlink($root . $oldFile);
        log::add('rosee', 'debug', '| :fg-info:───▶︎ ' . __('Suppression du fichier', __FILE__) . ' ::/fg: ' . $oldFile);
    }
}

function rosee_remove()
{
    $cron = cron::byClassAndFunction('rosee', 'pull');
    if (is_object($cron)) {
        $cron->remove();
    }
    // Suppression Clef API
    rosee_removeApiKey();
}

// Correction du 27/12/2026 : formule de calcul réduite à un nombre (ex. "360", reste d'anciennes versions de la création des commandes) : la commande valait toujours ce nombre ; formule supprimée
// Seul un nombre seul est supprimé : une formule de l'utilisateur (avec #value#, une autre commande ou une fonction) est conservée
function rosee_removeConstantCalcul()
{
    foreach (eqLogic::byType('rosee') as $eqLogic) {
        foreach ($eqLogic->getCmd('info') as $cmd) {
            $calcul = trim((string) $cmd->getConfiguration('calculValueOffset', ''));
            if ($calcul !== '' && is_numeric($calcul)) {
                $cmd->setConfiguration('calculValueOffset', '');
                $cmd->save(true);
                log::add('rosee', 'debug', '│ ───▶︎ ' . $eqLogic->getHumanName() . ' : ' . $cmd->getName() . ' : ' . __('formule de calcul incorrecte supprimée', __FILE__) . ' (' . $calcul . ')');
            }
        }
    }
}

// Noms de commandes corrigés (fautes d'orthographe) : la commande garde son id, ses scénarios et son historique
// Commande renommée seulement si elle porte encore l'ancien nom : un nom choisi par l'utilisateur est conservé
function rosee_fixCmdNames()
{
    $names = array(
        'Pré Alerte Humidex' => 'Préalerte Humidex',
    );
    foreach (eqLogic::byType('rosee') as $eqLogic) {
        foreach ($eqLogic->getCmd() as $cmd) {
            if (!isset($names[$cmd->getName()])) continue;
            $old = $cmd->getName();
            $new = $names[$old];
            if (is_object(cmd::byEqLogicIdCmdName($eqLogic->getId(), $new))) continue;
            try {
                $cmd->setName($new);
                $cmd->save(true);
                log::add('rosee', 'debug', '│ ───▶︎ ' . $eqLogic->getHumanName() . ' : ' . __('Nom de commande corrigé', __FILE__) . ' : ' . $old . ' ───▶︎ ' . $new);
            } catch (Exception $e) {
                log::add('rosee', 'debug', '│ ───▶︎ ' . $eqLogic->getHumanName() . ' : ' . __('Nom de commande non corrigé', __FILE__) . ' : ' . $old . ' (' . $e->getMessage() . ')');
            }
        }
    }
}

// Purge d'une éventuelle clé API héritée (aucune API plugin exposée) : appelée au début de update et dans remove
function rosee_removeApiKey()
{
    $pluginId = basename(realpath(__DIR__ . '/..'));
    config::remove('api', $pluginId);
    config::remove("api::{$pluginId}::mode");
    config::remove("api::{$pluginId}::restricted");
}

// Sécurité : si une clé API subsiste malgré la purge, la désactiver et la restreindre
function rosee_disableApiKey()
{
    $pluginId = basename(realpath(__DIR__ . '/..'));
    if (config::byKey('api', $pluginId) !== '') {
        config::save("api::{$pluginId}::mode", 'disable');
        config::save("api::{$pluginId}::restricted", 1);
    }
}
