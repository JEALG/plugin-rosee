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
    //jeedom::getApiKey('rosee');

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
    // Clef API
    //jeedom::getApiKey('rosee');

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

    $plugin = plugin::byId('rosee');
    $eqLogics = eqLogic::byType($plugin->getId());
    log::add('rosee', 'debug', '│ :fg-warning:' . (__('Étape', __FILE__)) . ' 1/3 :/fg:───▶︎ ' . (__('Mise en place des nouveautés', __FILE__)));
    foreach ($eqLogics as $eqLogic) {
        updateLogicalId($eqLogic, 'humidityabs', null, '2');
        updateLogicalId($eqLogic, 'rosee', null, '2');
        updateLogicalId($eqLogic, 'givrage', 'frost_point', '2'); // Modification du 06/07/2024 -> changement de logicalId de givrage à frost_point
        updateLogicalId($eqLogic, 'humidityabs', 'humidityabs_m3', null); // Modification du 06/07/2024 -> changement de logicalId de humidityabs à humidityabs_m3
        updateLogicalId($eqLogic, 'td', null, null, 'Message'); // Modification du 7/12/2020
        updateLogicalId($eqLogic, 'td_num', null, null, 'Message numérique'); // Modification du 7/12/2020
        updateLogicalId($eqLogic, 'windchill', null, null, 'Température ressentie'); // Modification du 7/12/2020
        updateLogicalId($eqLogic, 'heat_index', 'humidex', 0, 'Indice de Chaleur (Humidex)', 'DELETE'); // Modification du 7/12/2020
        updateLogicalId($eqLogic, 'humidityabs_m3', null, 0, null, 'g/m³'); // Modification du 4/05/2025
        updateLogicalId($eqLogic, 'mixing_ratio', null, 2, null, 'g/kg', 'DELETE'); // Modification du 4/05/2025
    }

    log::add('rosee', 'debug', '│ :fg-warning:' . (__('Étape', __FILE__)) . ' 2/3 :/fg:───▶︎ ' . (__('Sauvegarde des équipements', __FILE__)));
    //resave eqLogics for new cmd:
    try {
        $eqs = eqLogic::byType('rosee');
        foreach ($eqs as $eq) {
            $eq->save(true);
        }
    } catch (Exception $e) {
        $e = print_r($e, 1);
        log::add('rosee', 'error', '[ALERT] rosee update ERROR : ' . $e);
    }

    log::add('rosee', 'debug', '│ :fg-warning:' . (__('Étape', __FILE__)) . ' 3/3 :/fg:───▶︎ ' . (__('Mise à jour des équipements', __FILE__)));
    //message::add('Plugin Rosée - Givre - Tendance', 'Merci pour la mise à jour de ce plugin, consultez le changelog.');
    foreach (eqLogic::byType('rosee') as $rosee) {
        $rosee->getInformations();
    }
    //log::add('rosee', 'debug', '[INFO] Mise à jour Plugin');
    // Suppression de la clé API du plugin
    $apiKey = config::byKey('api', 'rosee', '', true);

    if (!empty($apiKey)) {
        $result = config::remove('api', 'rosee');

        // Vérification réelle après suppression (lecture sans cache)
        $verification = config::byKey('api', 'rosee', '', true);

        if ($result && empty($verification)) {
            log::add('rosee', 'info', '[UPDATE] Clé API supprimée avec succès');
        } else {
            log::add('rosee', 'error', '[UPDATE] Échec suppression clé API - remove=' . ($result ? 'true' : 'false') . ' - clé encore présente=' . (!empty($verification) ? 'oui' : 'non'));
        }
    } else {
        log::add('rosee', 'debug', '[UPDATE] Aucune clé API présente');
    }
}

function updateLogicalId($eqLogic, $from, $to, $_historizeRound = null, $name = null, $unite = null, $_calculValueOffset = null)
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

function rosee_remove()
{
    $cron = cron::byClassAndFunction('rosee', 'pull');
    if (is_object($cron)) {
        $cron->remove();
    }
}
