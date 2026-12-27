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

/*
* Permet la réorganisation des commandes dans l'équipement
*/
$("#table_cmd").sortable({axis: "y", cursor: "move", items: ".cmd", placeholder: "ui-state-highlight", tolerance: "intersect", forcePlaceholderSize: true});

/*
* Fonction Spécifique Plugin
*/
$('#div_pageContainer').off('click','.listCmdActionOther').on('click','.listCmdActionOther', function () {
	var el = $(this);
	jeedom.cmd.getSelectModal({cmd: {type: 'info',subType : 'numeric'}}, function (result) {
	  el.closest('.input-group').find('input').value(result.human);
	  roseeShowValues();
	});
});

// Direction du vent : info numérique (degrés) ou texte (N, NE...)
$('#div_pageContainer').off('click','.listCmdInfoAny').on('click','.listCmdInfoAny', function () {
	var el = $(this);
	jeedom.cmd.getSelectModal({cmd: {type: 'info'}}, function (result) {
	  el.closest('.input-group').find('input').value(result.human);
	  roseeShowValues();
	});
});

/*
* Valeur actuelle des commandes choisies (température, humidité, pression, vent), affichée après chaque champ
*/
function roseeShowValues() {
	var values = {};
	document.querySelectorAll('.roseeValue').forEach(function (span) {
		var input = document.querySelector('.eqLogicAttr[data-l1key=configuration][data-l2key=' + span.getAttribute('data-key') + ']');
		var value = input ? input.value.trim() : '';
		span.textContent = '';
		span.className = 'roseeValue';
		var hist = span.parentNode.querySelector('.roseeHist');
		if (hist) hist.remove();
		if (value !== '') values[span.getAttribute('data-key')] = value;
	});
	if (Object.keys(values).length === 0) return;
	$.ajax({
		type: 'POST',
		url: 'plugins/rosee/core/ajax/rosee.ajax.php',
		data: {action: 'getValues', values: JSON.stringify(values)},
		dataType: 'json',
		global: false,
		success: function (data) {
			if (data.state != 'ok') return;
			Object.keys(data.result).forEach(function (key) {
				var span = document.querySelector('.roseeValue[data-key=' + key + ']');
				if (!span) return;
				var result = data.result[key];
				if (result === null) {
					span.textContent = '{{Commande introuvable}}';
					span.className = 'roseeValue label label-danger';
				} else {
					span.textContent = (result.value === '' ? '-' : result.value) + (result.unit ? ' ' + result.unit : '');
					span.className = 'roseeValue label label-info';
					// Historique de la pression (nécessaire au calcul de la tendance) : coche verte si activé, croix rouge sinon
					// (icône précédente retirée : plusieurs demandes peuvent arriver pour le même champ)
					var oldHist = span.parentNode.querySelector('.roseeHist');
					if (oldHist) oldHist.remove();
					if (key == 'pression' && $('.eqLogicAttr[data-l1key=configuration][data-l2key=type_calcul]').value() == 'tendance') {
						var icon = document.createElement('i');
						icon.className = 'roseeHist fas ' + (result.hist == 1 ? 'fa-check-circle' : 'fa-times-circle');
						icon.style.color = (result.hist == 1) ? '#5cb85c' : '#d9534f';
						icon.style.marginLeft = '6px';
						icon.title = (result.hist == 1) ? '{{Historique de la commande activé}}' : '{{Historique de la commande non activé : nécessaire au calcul de la tendance}}';
						span.parentNode.appendChild(icon);
					}
				}
			});
		}
	});
}

// Saisie à la main d'une commande dans un champ
$('#div_pageContainer').off('change', '.eqLogicAttr[data-l1key=configuration][data-l2key=temperature], .eqLogicAttr[data-l1key=configuration][data-l2key=humidite], .eqLogicAttr[data-l1key=configuration][data-l2key=pression], .eqLogicAttr[data-l1key=configuration][data-l2key=wind], .eqLogicAttr[data-l1key=configuration][data-l2key=wind_dir]').on('change', '.eqLogicAttr[data-l1key=configuration][data-l2key=temperature], .eqLogicAttr[data-l1key=configuration][data-l2key=humidite], .eqLogicAttr[data-l1key=configuration][data-l2key=pression], .eqLogicAttr[data-l1key=configuration][data-l2key=wind], .eqLogicAttr[data-l1key=configuration][data-l2key=wind_dir]', roseeShowValues);

// Récupérer les infos météo : une liste de sources par mesure affichée (champ et bloc parent visibles, selon le type de calcul), avec l'équipement choisi (ou la première sonde Netatmo) présélectionné
$('#div_pageContainer').off('change', '.meteoSourceSelect').on('change', '.meteoSourceSelect', function () {
	var div = $('.meteoSondes').empty().hide();
	var eq = $(this).val();
	if (!eq) return;
	var sondes = JSON.parse(div.attr('data-sondes') || '{}');
	var rows = [];
	var widgetRows = [];
	Object.keys(sondes).forEach(function (key) {
		var input = $('.eqLogicAttr[data-l1key=configuration][data-l2key=' + key + ']');
		if (input.length == 0 || input.parentsUntil('fieldset').filter(function () { return $(this).css('display') == 'none'; }).length > 0) return;
		// Libellé du champ de la configuration (sans l'icône d'aide)
		var label = input.closest('.form-group').find('.control-label').first().clone().children().remove().end().text().trim();
		var select = $('<select class="form-control meteoSonde">').attr('data-key', key);
		select.append($('<option value="">').text('{{Ne pas remplir}}'));
		var groups = {};
		var selected = false;
		sondes[key].forEach(function (sonde) {
			if (!groups[sonde.group]) {
				groups[sonde.group] = $('<optgroup>').attr('label', sonde.group);
				select.append(groups[sonde.group]);
			}
			var option = $('<option>').val(sonde.cmd).text(sonde.name);
			if (!selected && sonde.eq == eq) {
				option.prop('selected', true);
				selected = true;
			}
			groups[sonde.group].append(option);
		});
		var row = $('<div class="form-group">').append($('<label class="col-sm-4 control-label">').text(label)).append($('<div class="col-sm-7">').append(select));
		// Champs de la rubrique "Paramètres supplémentaires pour le widget" : affichés à part, après les champs des calculs
		(input.closest('.widgetParams').length > 0 ? widgetRows : rows).push(row);
	});
	div.append(rows);
	if (widgetRows.length > 0) {
		div.append($('<div class="form-group">').append($('<div class="col-sm-offset-4 col-sm-7">').css({'border-top': '1px solid rgba(128,128,128,0.4)', 'padding-top': '8px'}).html('<i class="fas fa-desktop"></i> {{Paramètres supplémentaires pour le widget}}')));
		div.append(widgetRows);
	}
	div.append($('<div class="form-group">').append($('<div class="col-sm-offset-4 col-sm-7">').append('<a class="btn btn-success bt_meteoSourceFill" title="{{Remplir les champs avec les sources choisies}}"><i class="fas fa-check"></i> {{Valider}}</a>')));
	div.show();
});

// Récupérer les infos météo : remplit les champs avec les sources choisies pour chaque mesure
$('#div_pageContainer').off('click', '.bt_meteoSourceFill').on('click', '.bt_meteoSourceFill', function () {
	var option = $('.meteoSourceSelect option:selected');
	if (option.val() == '' || option.val() == undefined) {
		jeedomUtils.showAlert({message: '{{Choisir un équipement}}', level: 'warning'});
		return;
	}
	var count = 0;
	$('.meteoSonde').each(function () {
		if ($(this).val() == '') return;
		$('.eqLogicAttr[data-l1key=configuration][data-l2key=' + $(this).attr('data-key') + ']').value($(this).val());
		count++;
	});
	roseeShowValues();
	var message = '{{Champs remplis}} : ' + count;
	if (option.attr('data-skip')) {
		message += '. {{La pression de cet équipement est en Pa : non reprise, choisir une commande en hPa}}';
	}
	jeedomUtils.showAlert({message: message, level: option.attr('data-skip') ? 'warning' : 'success'});
});

// Chargement de l'équipement (appelé par le core une fois les champs remplis)
function printEqLogic(_eqLogic) {
	$('.meteoSourceSelect').val('').trigger('change');
	roseeShowValues();
}

$('.eqLogicAttr[data-l1key=configuration][data-l2key=type_calcul]').on('change', function () {
	if ($(this).value() == 'tendance' || $(this).value() == 'temperature') {
		$('#img_device').attr("src", 'plugins/rosee/core/config/img/' + $(this).value() + '.png');
	} else {
		$('#img_device').attr("src", 'plugins/rosee/plugin_info/rosee_icon.png');
	}
	// Coche de l'historique de la pression : seulement pour le calcul Tendance
	roseeShowValues();
});

$('#bt_autoDEL_eq').on('click', function () {
	// Confirmation (jeeDialog du core) puis suppression des commandes de l'équipement
	jeeDialog.confirm('{{Etes-vous sûr de vouloir récréer toutes les commandes ? Cela va supprimer les commandes existantes}}', function (result) {
		if (!result) return;
		$.ajax({
			type: "POST",
			url: "plugins/rosee/core/ajax/rosee.ajax.php",
			data: {
				action: "autoDEL_eq",
				id: $('.eqLogicAttr[data-l1key=id]').value(),
			},
			dataType: 'json',
			error: function (request, status, error) {
				handleAjaxError(request, status, error);
			},
			success: function (data) {
				if (data.state != 'ok') {
					jeedomUtils.showAlert({
						message: data.result,
						level: 'danger'
					});
					return;
				}
				$('.eqLogicDisplayCard[data-eqLogic_id=' + $('.eqLogicAttr[data-l1key=id]').value() + ']').click();
				jeedomUtils.showAlert({
					message: '{{Opération réalisée avec succès}}',
					level: 'success'
				});
			}
		});
	});
});

$('#type_calcul').change(function () {
	$('#temperature').show();
	$('#temperature_offset').show();
	$('#humidite').hide();
	$('#DPR').hide();
	$('#SHA').hide();
	$('#step1').hide();
	$('#step2').hide();
	$('#wind').hide();
	$('#wind_dir').hide();
	switch ($("#type_calcul").val()) {
		case 'rosee':
			$('#humidite').show();
			$('#DPR').show();
			$('#pressure').show();
			break;
		case 'humidityabs':
			$('#humidite').show();
			$('#pressure').show();
			break;
		case 'givre':
			$('#humidite').show();
			$('#SHA').show();
			$('#pressure').show();
			break;
		case 'rosee_givre':
			$('#humidite').show();
			$('#DPR').show();
			$('#SHA').show();
			$('#pressure').show();
			break;
		case 'temperature':
			$('#humidite').show();
			$('#pressure').hide();
			$('#wind').show();
			$('#wind_dir').show();
			$('#step1').show();
			$('#step2').show();
				break;
		case 'tendance':
			$('#temperature').hide();
			$('#temperature_offset').hide();
			$('#pressure').show();
			break;
	}
	// Récupérer les infos météo : liste des mesures mise à jour selon les champs affichés
	$('.meteoSourceSelect').trigger('change');
});

/*
* Fonction permettant l'affichage des commandes dans l'équipement
*/
function addCmdToTable(_cmd) {
	if (!isset(_cmd)) {
		var _cmd = {
			configuration: {}
		};
	}
	if (!isset(_cmd.configuration)) {
		_cmd.configuration = {};
	}
	if (init(_cmd.logicalId) == 'refresh') {
		return;
	}
	var tr = '<tr class="cmd" data-cmd_id="' + init(_cmd.id) + '">';
	tr += '<td class="hidden-xs">'
  	tr += '<span class="cmdAttr" data-l1key="id"></span>'
  	tr += '</td>'
  	tr += '<td>'
  	tr += '<div class="input-group">'
  	tr += '<input class="cmdAttr form-control input-sm roundedLeft" data-l1key="name" placeholder="{{Nom de la commande}}">'
  	tr += '<span class="input-group-btn"><a class="cmdAction btn btn-sm btn-default" data-l1key="chooseIcon" title="{{Choisir une icône}}"><i class="fas fa-icons"></i></a></span>'
  	tr += '<span class="cmdAttr input-group-addon roundedRight" data-l1key="display" data-l2key="icon" style="font-size:19px;padding:0 5px 0 0!important;"></span>'
  	tr += '</div>'
  	tr += '<select class="cmdAttr form-control input-sm" data-l1key="value" style="display:none;margin-top:5px;" title="{{Commande information liée}}">'
  	tr += '<option value="">{{Aucune}}</option>'
  	tr += '</select>'
  	tr += '</td>'
  	tr += '<td>'
  	tr += '<span class="type" type="' + init(_cmd.type) + '">' + jeedom.cmd.availableType() + '</span>'
  	tr += '<span class="subType" subType="' + init(_cmd.subType) + '"></span>'
  	tr += '</td>'
  	tr += '<td>'
  	tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked/>{{Afficher}}</label> '
  	tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized" checked/>{{Historiser}}</label> '
  	tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="display" data-l2key="invertBinary"/>{{Inverser}}</label> '
  	tr += '<div style="margin-top:7px;">'
  	tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="minValue" placeholder="{{Min}}" title="{{Min}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
  	tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="maxValue" placeholder="{{Max}}" title="{{Max}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
  	tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="unite" placeholder="{{Unité}}" title="{{Unité}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
	tr += '</div>'
	tr += '</td>'
	tr += '<td>';
	tr += '<span class="cmdAttr" data-l1key="htmlstate"></span>';
	tr += '</td>';
	tr += '<td>'
  	if (is_numeric(_cmd.id)) {
    	tr += '<a class="btn btn-default btn-xs cmdAction" data-action="configure" title="{{Configuration avancée}}"><i class="fas fa-cogs"></i></a> '
    	tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fas fa-rss"></i> {{Tester}}</a>'
  	}
  	tr += '<i class="fas fa-minus-circle pull-right cmdAction cursor" data-action="remove" title="{{Supprimer la commande}}"></i></td>'
	tr += '</tr>'
	
	$('#table_cmd tbody').append(tr)
	var tr = $('#table_cmd tbody tr').last()
	jeedom.eqLogic.buildSelectCmd({
		id: $('.eqLogicAttr[data-l1key=id]').value(),
		filter: { type: 'info' },
		error: function (error) {
			jeedomUtils.showAlert({ message: error.message, level: 'danger' })
		},
		success: function (result) {
			tr.find('.cmdAttr[data-l1key=value]').append(result)
			tr.setValues(_cmd, '.cmdAttr')
			jeedom.cmd.changeType(tr, init(_cmd.subType))
		}
	})
}