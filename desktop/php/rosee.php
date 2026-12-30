<?php
if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
// Déclaration des variables obligatoires
$plugin = plugin::byId('rosee');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
?>
<div class="row row-overflow">
    <!-- Page d'accueil du plugin -->
    <div class="col-xs-12 eqLogicThumbnailDisplay">
        <legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
        <!-- Boutons de gestion du plugin -->
        <div class="eqLogicThumbnailContainer">
            <div class="cursor eqLogicAction logoPrimary" data-action="add">
                <i class="fas fa-plus-circle"></i>
                <br />
                <span>{{Ajouter}}</span>
            </div>
            <div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
                <i class="fas fa-wrench"></i>
                <br>
                <span>{{Configuration}}</span>
            </div>
        </div>
        <!-- Champ de recherche -->
        <?php
        if (count($eqLogics) == 0) {
        } else {
            // Champ de recherche
            echo '<div class="input-group" style="margin:5px;">';
            echo '<input class="form-control roundedLeft" placeholder="{{Rechercher}}" id="in_searchEqlogic">';
            echo '<div class="input-group-btn">';
            echo '<a id="bt_resetSearch" class="btn" style="width:30px"><i class="fas fa-times"></i></a>';
            echo '<a class="btn roundedRight hidden" id="bt_pluginDisplayAsTable" data-coreSupport="1" data-state="0"><i class="fas fa-grip-lines"></i></a>';
            echo '</div>';
            echo '</div>';
        }
        ?>
        <!-- Liste des équipements du plugin "Mes équipements : Mes Points de Rosée, de Givre" -->
        <legend><i class="fas fa-umbrella"></i> <i class="icon jeedomapp-weather"></i> {{Mes points de rosée et de Givre}}</legend>
        <div class="eqLogicThumbnailContainer">
            <?php
            $status_r = 0;
            foreach ($eqLogics as $eqLogic) {
                $opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
                if ($eqLogic->getConfiguration('type_calcul') != 'tendance' && $eqLogic->getConfiguration('type_calcul') != 'temperature') {
                    $status_r = 1;
                    echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '" >';
                    if ($eqLogic->getConfiguration('type_calcul') == 'tendance' or $eqLogic->getConfiguration('type_calcul') == 'temperature') {
                        echo '<img src="' . $eqLogic->getImage() . '"/>';
                    } else {
                        echo '<img src="' . $plugin->getPathImgIcon() . '"/>';
                    }
                    echo '<br>';
                    echo '<span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
                    echo '<span class="hiddenAsCard displayTableRight hidden">';
                    echo '<span class="label" title="{{Type de Calcul}}">' . $eqLogic->getConfiguration('type_calcul')  .  '</span>';
                    echo ($eqLogic->getIsVisible() == 1) ? '<i class="fas fa-eye" title="{{Équipement visible}}"></i>' : '<i class="fas fa-eye-slash" title="{{Équipement non visible}}"></i>';
                    echo '</span>';
                    echo '</div>';
                }
            }
            if ($status_r == 1) {
                //echo '</div>';
            } else {
                echo "<br/><br/><br/><center><span style='color:#767676;font-size:1em;font-weight: bold;margin-left: 10px'>{{Aucun équipement de type Points de Rosée ou de Givre n'a été créé.}}</span></center>";
            }
            ?>
        </div>
        <!-- Liste des équipements du plugin "Mes équipements : Mes Tendances -->
        <legend><i class="fas fa-chart-bar"></i> {{Mes Tendances}}</legend>
        <div class="eqLogicThumbnailContainer">
            <?php
            $status = 0;
            foreach ($eqLogics as $eqLogic) {
                $opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
                if ($eqLogic->getConfiguration('type_calcul') == 'tendance') {
                    $status = 1;
                    echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '" >';
                    if ($eqLogic->getConfiguration('type_calcul') == 'tendance' or $eqLogic->getConfiguration('type_calcul') == 'temperature') {
                        echo '<img src="' . $eqLogic->getImage() . '"/>';
                    } else {
                        echo '<img src="' . $plugin->getPathImgIcon() . '"/>';
                    }
                    echo '<br>';
                    echo '<span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
                    echo '<span class="hiddenAsCard displayTableRight hidden">';
                    echo '<span class="label" title="{{Type de Calcul}}">' . $eqLogic->getConfiguration('type_calcul')  .  '</span>';
                    echo ($eqLogic->getIsVisible() == 1) ? '<i class="fas fa-eye" title="{{Équipement visible}}"></i>' : '<i class="fas fa-eye-slash" title="{{Équipement non visible}}"></i>';
                    echo '</span>';
                    echo '</div>';
                }
            }
            if ($status == 1) {
                //echo '</div>';
            } else {
                echo "<br/><br/><br/><center><span style='color:#767676;font-size:1em;font-weight: bold;margin-left: 10px'>{{Aucun équipement de type Tendance n'a été créé.}}</span></center>";
            }
            ?>
        </div>
        <!-- Liste des équipements du plugin "Mes équipements : Mes Températures ressenties -->
        <legend><i class="jeedom-thermo-moyen"></i> {{Mes Températures ressenties}}</legend>
        <div class="eqLogicThumbnailContainer">
            <?php
            $status = 0;
            foreach ($eqLogics as $eqLogic) {
                $opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
                if ($eqLogic->getConfiguration('type_calcul') == 'temperature') {
                    $status = 1;
                    echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '" >';
                    if ($eqLogic->getConfiguration('type_calcul') == 'tendance' or $eqLogic->getConfiguration('type_calcul') == 'temperature') {
                        echo '<img src="' . $eqLogic->getImage() . '"/>';
                    } else {
                        echo '<img src="' . $plugin->getPathImgIcon() . '"/>';
                    }
                    echo '<br>';
                    echo '<span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
                    echo '<span class="hiddenAsCard displayTableRight hidden">';
                    echo '<span class="label" title="{{Type de Calcul}}">' . $eqLogic->getConfiguration('type_calcul')  .  '</span>';
                    echo ($eqLogic->getIsVisible() == 1) ? '<i class="fas fa-eye" title="{{Équipement visible}}"></i>' : '<i class="fas fa-eye-slash" title="{{Équipement non visible}}"></i>';
                    echo '</span>';
                    echo '</div>';
                }
            }
            if ($status == 1) {
                // echo '</div>';
            } else {
                echo "<br/><br/><br/><center><span style='color:#767676;font-size:1em;font-weight: bold;margin-left: 10px'>{{Aucun équipement de type Température n'a été créé.}}</span></center>";
            }
            ?>
        </div>
    </div> <!-- /.eqLogicThumbnailDisplay -->
    <!-- Page de présentation de l'équipement -->
    <div class="col-xs-12 eqLogic" style="display: none;">
        <!-- barre de gestion de l'équipement -->
        <div class="input-group pull-right" style="display:inline-flex">
            <span class="input-group-btn">
                <!-- Les balises <a></a> sont volontairement fermées à la ligne suivante pour éviter les espaces entre les boutons. Ne pas modifier -->
                <a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i><span class="hidden-xs"> {{Configuration avancée}}</span>
                </a><a class="btn btn-warning btn-sm" id="bt_autoDEL_eq" title="{{Recréer les commandes}}"><i class="fas fa-search"></i><span class="hidden-xs"> {{Recréer les commandes}}</span>
                </a><a class="btn btn-sm btn-default eqLogicAction" data-action="copy"><i class="fas fa-copy"></i><span class="hidden-xs"> {{Dupliquer}}</span>
                </a><a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}
                </a><a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}
                </a>
            </span>
        </div>
        <!-- Onglets -->
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation"><a href="#" class="eqLogicAction" aria-controls="home" role="tab" data-toggle="tab" data-action="returnToThumbnailDisplay"><i class="fas fa-arrow-circle-left"></i></a></li>
            <li role="presentation" class="active"><a href="#eqlogictab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Équipement}}</a></li>
            <li role="presentation"><a href="#commandtab" aria-controls="profile" role="tab" data-toggle="tab"><i class="fas fa-list"></i> {{Commandes}}</a></li>
        </ul>
        <div class="tab-content">
            <!-- Onglet de configuration de l'équipement -->
            <div role="tabpanel" class="tab-pane active" id="eqlogictab">
                <!-- Partie gauche de l'onglet "Equipements" -->
                <!-- Paramètres généraux de l'équipement -->
                <form class="form-horizontal">
                    <fieldset>
                        <div class="col-lg-6">
                            <legend><i class="fas fa-wrench"></i> {{Paramètres généraux}}</legend>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Nom de l'équipement}}</label>
                                <div class="col-sm-6">
                                    <input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
                                    <input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Nom de l'équipement}}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Objet parent}}</label>
                                <div class="col-sm-6">
                                    <select id="sel_object" class="eqLogicAttr form-control" data-l1key="object_id">
                                        <option value="">{{Aucun}}</option>
                                        <?php
                                        $options = '';
                                        foreach ((jeeObject::buildTree(null, false)) as $object) {
                                            $options .= '<option value="' . $object->getId() . '">' . str_repeat('&nbsp;&nbsp;', $object->getConfiguration('parentNumber')) . $object->getName() . '</option>';
                                        }
                                        echo $options;
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Catégorie}}</label>
                                <div class="col-sm-6">
                                    <?php
                                    foreach (jeedom::getConfiguration('eqLogic:category') as $key => $value) {
                                        echo '<label class="checkbox-inline">';
                                        echo '<input type="checkbox" class="eqLogicAttr" data-l1key="category" data-l2key="' . $key . '" >' . $value['name'];
                                        echo '</label>';
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Options}}</label>
                                <div class="col-sm-6">
                                    <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked>{{Activer}}</label>
                                    <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked>{{Visible}}</label>
                                </div>
                            </div>

                            <!-- Paramètres spéficique de l'équipement -->
                            <legend><i class="fas fa-cogs"></i> {{Paramètres spécifiques}}</legend>
                            <!-- Champ de saisie du cron d'auto-actualisation + assistant cron -->
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Type de Calcul}}
                                    <sup><i class="fas fa-question-circle" title="{{Il est possible de se limiter à un seul calcul, Point de Rosée et Point de Givre fait tous les calculs}}"></i></sup>
                                </label>
                                <div class="col-sm-6">
                                    <select id="type_calcul" class="form-control eqLogicAttr" data-l1key="configuration" data-l2key="type_calcul">
                                        <option value=''>{{Aucun}}</option>
                                        <optgroup label="{{Les points de rosée et de Givre}}">
                                            <option value='humidityabs'>{{Humidité absolue}}</option>
                                            <option value='givre'>{{Point de Givre}}</option>
                                            <option value='rosee'>{{Point de Rosée}}</option>
                                            <option value='rosee_givre'>{{Point de Rosée et Point de Givre}}</option>
                                        </optgroup>
                                        <optgroup label="{{Les tendances}}">
                                            <option value='tendance'>{{Tendance Météo}}</option>
                                        </optgroup>
                                        <optgroup label="{{Température ressentie}}">
                                            <option value='temperature'>{{Température ressentie}}</option>
                                        </optgroup>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Recopie des mesures}}
                                    <sup><i class="fas fa-question-circle" title="{{Cocher pour recopier les mesures choisies ci-dessous (température, humidité, pression, vitesse du vent) dans des commandes info de l'équipement. Décoché : ces commandes ne sont pas créées, et celles déjà créées ne sont plus mises à jour (elles peuvent être supprimées).}}"></i></sup>
                                </label>
                                <div class="col-sm-6">
                                    <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="copySourceCmd">{{Recopier les données des paramètres dans les commandes}}</label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Saison}}
                                    <sup><i class="fas fa-question-circle" title="{{Cocher pour créer les commandes de la saison (saison en cours, numéro pour l'icône, jours écoulés, prochaine saison et jours restants), calculées par les dates astronomiques des équinoxes et solstices (hémisphère nord). Décoché : ces commandes ne sont pas créées, et celles déjà créées ne sont plus mises à jour (elles peuvent être supprimées).}}"></i></sup>
                                </label>
                                <div class="col-sm-6">
                                    <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="createSeason">{{Créer les commandes de la saison}}</label>
                                </div>
                            </div>
                            <div id="temperature" class="form-group" style="display:none">
                                <label class="col-md-4 control-label">{{Température}}
                                    <sup><i class="fas fa-question-circle" title="{{(°C) Température}}"></i></sup>
                                </label>
                                <div class="col-sm-6">
                                    <div class="input-group">
                                        <input type="text" class="eqLogicAttr form-control roundedLeft" data-l1key="configuration" data-l2key="temperature" placeholder="{{(°C) Température}}">
                                        <span class="input-group-btn">
                                            <a class="btn btn-default listCmdActionOther roundedRight" title="{{Rechercher une commande}}"><i class="fas fa-list-alt"></i></a>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-sm-2"><span class="roseeValue" data-key="temperature"></span></div>
                            </div>
                            <div id="temperature_offset" class="form-group" style="display:none">
                                <label class="col-sm-4 control-label">{{Offset Température}}
                                    <sup><i class="fas fa-question-circle" title="{{À ajuster en fonction des observations locales et de la position de la sonde, 0 par défaut.}}"></i></sup>
                                </label>
                                <div class="col-md-2">
                                    <input type="number" step="0.1" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="OffsetT" placeholder="0">
                                </div>
                            </div>
                            <div id="humidite" class="form-group" style="display:none">
                                <label class="col-sm-4 control-label">{{Humidité Relative}}
                                    <sup><i class="fas fa-question-circle" title="{{(%) Humidité Relative}}"></i></sup>
                                </label>
                                <div class="col-sm-6">
                                    <div class="input-group">
                                        <input type="text" class="eqLogicAttr form-control roundedLeft" data-l1key="configuration" data-l2key="humidite" placeholder="{{(%) Humidité Relative}}">
                                        <span class="input-group-btn">
                                            <a class="btn btn-default listCmdActionOther roundedRight" title="{{Rechercher une commande}}"><i class="fas fa-list-alt"></i></a>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-sm-2"><span class="roseeValue" data-key="humidite"></span></div>
                            </div>
                            <div id="pressure" class="form-group" style="display:none">
                                <label class="col-sm-4 control-label">{{Pression Atmosphérique}}
                                    <sup><i class="fas fa-question-circle" title="{{(hPa) Pression atmosphérique réelle sur le site. 1013,25 hPa par défaut si non renseignée. Ce champ est obligatoire pour le calcul Tendance Météo}}"></i></sup>
                                </label>
                                <div class="col-sm-6">
                                    <div class="input-group">
                                        <input type="text" class="eqLogicAttr form-control roundedLeft" data-l1key="configuration" data-l2key="pression" placeholder="1013.25 hPa">
                                        <span class="input-group-btn">
                                            <a class="btn btn-default listCmdActionOther roundedRight" title="{{Rechercher une commande}}"><i class="fas fa-list-alt"></i></a>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-sm-2"><span class="roseeValue" data-key="pression"></span></div>
                            </div>
                            <div id="wind" class="form-group" style="display:none">
                                <label class="col-sm-4 control-label">{{Vitesse du Vent}}
                                    <sup><i class="fas fa-question-circle" title="{{(km/h) Vitesse du vent}}"></i></sup>
                                </label>
                                <div class="col-sm-6">
                                    <div class="input-group">
                                        <input type="text" class="eqLogicAttr form-control roundedLeft" data-l1key="configuration" data-l2key="wind" placeholder="{{Vitesse du Vent}}">
                                        <span class="input-group-btn">
                                            <a class="btn btn-default listCmdActionOther roundedRight" title="{{Rechercher une commande}}"><i class="fas fa-list-alt"></i></a>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-sm-2"><span class="roseeValue" data-key="wind"></span></div>
                            </div>
                            <div id="DPR" class="form-group" style="display:none">
                                <label class="col-sm-4 control-label">{{Seuil de l'Alerte Rosée}}
                                    <sup><i class="fas fa-question-circle" title="{{(°C) Seuil de déclenchement de l'alerte rosée, 2°C par défaut (dépression du point de rosée T°-Tr°). À ajuster en fonction des observations locales.}}"></i></sup>
                                </label>
                                <div class="col-md-2">
                                    <input type="number" step="0.1" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="DPR" placeholder="2">
                                </div>
                            </div>
                            <div id="SHA" class="form-group" style="display:none">
                                <label class="col-sm-4 control-label">{{Seuil d'Humidité Absolue}}
                                    <sup><i class="fas fa-question-circle" title="{{Seuil d'humidité absolue en dessous duquel il est peu probable qu'il givre, 2.8 par défaut.}}"></i></sup>
                                </label>
                                <div class="col-md-2">
                                    <input type="number" step="0.1" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="SHA" placeholder="2.8">
                                </div>
                            </div>
                            <div id="step1" class="form-group" style="display:none">
                                <label class="col-sm-4 control-label">{{Seuil Préalerte Humidex}}
                                    <sup><i class="fas fa-question-circle" title="{{(°C) Seuil de déclenchement de la préalerte inconfort de l'indice de température, 30°C par défaut}}"></i></sup>
                                </label>
                                <div class="col-md-2">
                                    <input type="number" step="0.1"" class=" eqLogicAttr form-control" data-l1key="configuration" data-l2key="PRE_SEUIL" value="30" placeholder="{{30}}">
                                </div>
                            </div>
                            <div id="step2" class="form-group" style="display:none">
                                <label class="col-sm-4 control-label">{{Seuil Alerte Haute Humidex}}
                                    <sup><i class="fas fa-question-circle" title="{{(°C) Seuil de déclenchement de l'alerte inconfort de l'indice de température, 40°C par défaut (seuil de danger)}}"></i></sup>
                                </label>
                                <div class="col-md-2">
                                    <input type="number" step="0.1" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="SEUIL" value="40" placeholder="{{40}}">
                                </div>
                            </div>
                            <!-- Paramètres utilisés uniquement par le widget (pas par les calculs) -->
                            <div id="wind_dir" class="widgetParams" style="display:none">
                                <legend><i class="fas fa-desktop"></i> {{Paramètres supplémentaires pour le widget}}
                                    <sup><i class="fas fa-question-circle" title="{{Utilisés uniquement par le widget, pas par les calculs}}"></i></sup>
                                </legend>
                                <div class="form-group">
                                    <label class="col-sm-4 control-label">{{Direction du Vent}}
                                        <sup><i class="fas fa-question-circle" title="{{(°) Direction d'où vient le vent (0 à 360° ou N, NE, E...). Facultatif : sert uniquement au widget (boussole), pas aux calculs.}}"></i></sup>
                                    </label>
                                    <div class="col-sm-6">
                                        <div class="input-group">
                                            <input type="text" class="eqLogicAttr form-control roundedLeft" data-l1key="configuration" data-l2key="wind_dir" placeholder="{{Direction du Vent}}">
                                            <span class="input-group-btn">
                                                <a class="btn btn-default listCmdInfoAny roundedRight" title="{{Rechercher une commande}}"><i class="fas fa-list-alt"></i></a>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-sm-2"><span class="roseeValue" data-key="wind_dir"></span></div>
                                </div>
                            </div>
                        </div>


                        <!-- Partie droite de l'onglet "Equipement" -->
                        <!-- Affiche l'icône du plugin par défaut mais vous pouvez y afficher les informations de votre choix -->
                        <div class="col-lg-6">
                            <legend><i class="fas fa-info"></i> {{Informations}}</legend>
                            <div class="form-group">
                                <label class="col-sm-4 control-label"></label>
                                <div class="col-sm-7 text-center">
                                    <img src="core/img/no_image.gif" data-original=".png" id="img_device" style="width:120px;" />
                                </div>
                            </div>
                            <legend><i class="fas fa-cloud-download-alt"></i> {{Récupérer les infos météo}}
                                <sup><i class="fas fa-question-circle" title="{{Choisir un équipement des plugins Metar, Météo, weatherForecast ou Netatmo : une source est alors proposée pour chaque mesure, modifiable (une mesure peut venir d'une autre source, par exemple la vitesse et la direction du vent). Cliquer sur Valider pour remplir les champs de la configuration, qui restent modifiables. Une pression en Pa n'est pas reprise.}}"></i></sup>
                            </legend>
                            <!-- Récupérer les infos météo : une source par mesure parmi les équipements Metar, Météo, weatherForecast et les sondes Netatmo -->
                            <?php
                            $meteoFields = array('temperature', 'humidite', 'pression', 'wind', 'wind_dir');
                            // Netatmo : un équipement par module, sonde proposée en premier : module extérieur (température, humidité), base (pression), anémomètre (vent)
                            $meteoSources = array(
                                'Metar_infos' => array('label' => 'Metar', 'cmds' => array('temperature' => 'temperature', 'humidite' => 'humidite', 'pression' => 'pression', 'wind' => 'wind_speed', 'wind_dir' => 'wind_direction_degre')),
                                'weather' => array('label' => '{{Météo}}', 'cmds' => array('temperature' => 'temperature', 'humidite' => 'humidity', 'pression' => 'pressure', 'wind' => 'wind_speed', 'wind_dir' => 'wind_direction')),
                                'weatherForecast' => array('label' => 'weatherForecast', 'cmds' => array('temperature' => 'temperature', 'humidite' => 'humidity', 'pression' => 'pressure', 'wind' => 'wind_speed', 'wind_dir' => 'wind_direction')),
                                'netatmo' => array('label' => 'Netatmo', 'cmds' => array('temperature' => 'temperature', 'humidite' => 'humidity', 'pression' => 'pressure', 'wind' => 'windstrength', 'wind_dir' => 'windangle'),
                                    'order' => array('temperature' => array('NAModule1', 'NAModule4', 'NAMain'), 'humidite' => array('NAModule1', 'NAModule4', 'NAMain'), 'pression' => array('NAMain'), 'wind' => array('NAModule2'), 'wind_dir' => array('NAModule2'))),
                            );
                            $meteoCandidates = array();
                            $meteoOptions = '';
                            $meteoGroupIndex = 0;
                            $meteoNetatmo = false;
                            foreach ($meteoSources as $meteoType => $meteoSource) {
                                $meteoGroupIndex++;
                                if (!class_exists($meteoType)) continue;
                                $meteoGroup = '';
                                foreach (eqLogic::byType($meteoType) as $meteoEq) {
                                    // Netatmo : modules météo uniquement (pas les thermostats ni les caméras)
                                    if ($meteoType == 'netatmo' && $meteoEq->getConfiguration('type') != 'weather') continue;
                                    $meteoFound = false;
                                    $meteoSkip = false;
                                    foreach ($meteoSource['cmds'] as $meteoKey => $meteoLogicalId) {
                                        if (!in_array($meteoKey, $meteoFields)) continue;
                                        $meteoCmd = cmd::byEqLogicIdAndLogicalId($meteoEq->getId(), $meteoLogicalId);
                                        if (!is_object($meteoCmd) || $meteoCmd->getType() != 'info') continue;
                                        // Pression : contrôle sur la valeur (l'unité affichée par certains plugins est fausse), une valeur en Pa (> 2000) n'est pas reprise
                                        if ($meteoKey == 'pression') {
                                            $meteoValue = $meteoCmd->execCmd();
                                            if (is_numeric($meteoValue) && $meteoValue > 2000) {
                                                $meteoSkip = true;
                                                continue;
                                            }
                                        }
                                        $meteoRank = isset($meteoSource['order']) ? array_search($meteoEq->getConfiguration('device'), $meteoSource['order'][$meteoKey]) : 0;
                                        $meteoCandidates[$meteoKey][] = array('cmd' => '#' . $meteoCmd->getHumanName() . '#', 'name' => $meteoEq->getHumanName(), 'group' => $meteoSource['label'], 'eq' => ($meteoType == 'netatmo') ? 'netatmo' : (string) $meteoEq->getId(), 'sort' => array($meteoGroupIndex, ($meteoRank === false) ? 99 : $meteoRank, $meteoEq->getHumanName()));
                                        $meteoFound = true;
                                        if ($meteoType == 'netatmo') $meteoNetatmo = true;
                                    }
                                    if ($meteoType == 'netatmo' || (!$meteoFound && !$meteoSkip)) continue;
                                    $meteoGroup .= '<option value="' . $meteoEq->getId() . '" data-skip="' . ($meteoSkip ? 'pression' : '') . '">' . htmlspecialchars($meteoEq->getHumanName(), ENT_QUOTES) . '</option>';
                                }
                                if ($meteoType == 'netatmo' && $meteoNetatmo) {
                                    $meteoGroup = '<option value="netatmo" data-skip="">{{Netatmo : choisir les sondes}}</option>';
                                }
                                if ($meteoGroup != '') {
                                    $meteoOptions .= '<optgroup label="' . $meteoSource['label'] . '">' . $meteoGroup . '</optgroup>';
                                }
                            }
                            foreach ($meteoCandidates as &$meteoList) {
                                usort($meteoList, function ($a, $b) {
                                    return $a['sort'] <=> $b['sort'];
                                });
                            }
                            unset($meteoList);
                            ?>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Source}}</label>
                                <div class="col-sm-7">
                                    <select class="form-control meteoSourceSelect"<?php echo ($meteoOptions == '') ? ' disabled' : ''; ?>>
                                        <option value=""><?php echo ($meteoOptions == '') ? '{{Aucun équipement Metar, Météo, weatherForecast ou Netatmo}}' : '{{Choisir un équipement}}'; ?></option>
                                        <?php echo $meteoOptions; ?>
                                    </select>
                                </div>
                            </div>
                            <!-- Une source par mesure et bouton Valider (construits par le JS) -->
                            <div class="meteoSondes" style="display:none" data-sondes="<?php echo htmlspecialchars(json_encode($meteoCandidates, JSON_UNESCAPED_UNICODE), ENT_QUOTES); ?>"></div>
                        </div>
                    </fieldset>
                </form>

            </div> <!-- /.tabpanel #eqlogictab-->
            <!-- Onglet des commandes de l'équipement -->
            <div role="tabpanel" class="tab-pane" id="commandtab">
                <!--  <a class="btn btn-default btn-sm pull-right cmdAction" data-action="add" style="margin-top:5px;"><i class="fas fa-plus-circle"></i> {{Ajouter une commande}}</a> -->
                <br><br>
                <div class="table-responsive">
                    <table id="table_cmd" class="table table-bordered table-condensed">
                        <thead>
                            <tr>
                                <th class="hidden-xs" style="min-width:50px;width:70px;">ID</th>
                                <th style="min-width:200px;width:350px;">{{Nom}}</th>
                                <th>{{Type}}</th>
                                <th style="min-width:260px;">{{Options}}</th>
                                <th>{{Valeur}}</th>
                                <th style="min-width:80px;width:200px;">{{Actions}}</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div><!-- /.tabpanel #commandtab-->

        </div><!-- /.tab-content -->
    </div><!-- /.eqLogic -->
</div><!-- /.row row-overflow -->
<?php
include_file('desktop', 'rosee', 'js', 'rosee');
include_file('core', 'plugin.template', 'js');
?>