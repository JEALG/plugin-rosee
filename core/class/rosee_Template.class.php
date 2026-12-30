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
require_once __DIR__  . '/../../../../core/php/core.inc.php';

class rosee_Template
{
	public static function getTemplate()
	{
		$return = array('info' => array('numeric' => array()));
		$return['info']['numeric']['tendance'] = array(
			'template' => 'tmplmultistate',
			'replace' => array('#_desktop_width_#' => '40'),
			'test' => self::tendanceStates()
		);

		$return['info']['numeric']['tendance 80x80'] = array(
			'template' => 'tmplmultistate',
			'replace' => array('#_desktop_width_#' => '80'),
			'test' => self::tendanceStates()
		);
		return $return;
	}

	// États 0 à 5 de la tendance : icône pour le thème clair (state_light) et pour le thème sombre (state_dark)
	private static function tendanceStates()
	{
		$states = array();
		for ($i = 0; $i <= 5; $i++) {
			$img = 'plugins/rosee/core/template/img/tendance_' . $i;
			$states[] = array(
				'operation' => '#value# == ' . $i,
				'state_light' => '<img src="' . $img . '_light.svg">',
				'state_dark' => '<img src="' . $img . '_dark.svg">'
			);
		}
		return $states;
	}
}
