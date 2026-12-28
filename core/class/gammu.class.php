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

class gammu extends eqLogic {

  public static function health() {
    $return = array();
    $pid = trim( shell_exec ('ps ax | grep "gammu" | grep -v "grep" | wc -l') );
    if ($pid != '' && $pid != '0') {
      $service = true;
    } else {
      $service = false;
    }
    $return[] = array(
      'test' => __('Gammu', __FILE__),
      'result' => ($service) ? __('OK', __FILE__) : __('NOK', __FILE__),
      'advice' => ($service) ? '' : __('Indique si le service gammu est démarré', __FILE__),
      'state' => $service,
    );
    return $return;
  }

  /**
   * Protège un argument de ligne de commande.
   * escapeshellarg() n'est pas utilisé car, selon la locale du serveur, il supprime les caractères accentués.
   */
  public static function shellArg($_value) {
    return "'" . str_replace(array("\0", "'"), array('', "'\\''"), (string) $_value) . "'";
  }

  /**
   * Envoie un SMS ; le numéro est complété par un + s'il n'en a pas
   * C.UTF-8 existe sur tous les systèmes. Avec une langue non installée, gammu coupe le message au premier accent.
   */
  public static function sendSms($_phone, $_message) {
    $phone = (string) $_phone;
    if (substr($phone, 0, 1) != '+') {
      $phone = '+' . $phone;
    }
    $len = strlen($_message);
    $message = str_replace('/n', PHP_EOL, $_message);
    $cmd = 'sudo env LC_ALL=C.UTF-8 gammu-smsd-inject TEXT ' . self::shellArg($phone) . ' -unicode -len ' . $len . ' -text ' . self::shellArg($message);
    log::add('gammu', 'debug', 'SMS send : ' . $cmd);
    exec($cmd);
  }

  public static function configuration() {
	if (config::byKey('pin', 'gammu') == '' || config::byKey('nodeGateway', 'gammu') == '') {
	    log::add('gammu', 'error', 'Configuration plugin non remplie, impossible de configurer gammu');
	    die();
	} else {
	log::add('gammu', 'debug', 'Configuration gammu');
	}
    $install_path = dirname(__FILE__) . '/../../resources';
    $url = network::getNetworkAccess('internal') . '/plugins/gammu/core/api/jeeGammu.php?apikey=' . jeedom::getApiKey('gammu');

    $usbGateway = jeedom::getUsbMapping(config::byKey('nodeGateway', 'gammu'));
    $cmd = 'sudo /bin/bash ' . self::shellArg($install_path . '/install.sh') . ' ' . self::shellArg($install_path) . ' ' . self::shellArg($usbGateway) . ' ' . self::shellArg(config::byKey('pin', 'gammu')) . ' ' . self::shellArg($url);
    exec($cmd);
    log::add('gammu', 'debug', 'Configuration de gammu sur le port ' . $usbGateway);

    $i = 1;
    foreach (eqLogic::byType('gammu', true) as $gammu) {
      $line = 'number' . $i . ' = ' . $gammu->getConfiguration('phone');
      $cmd = 'echo ' . self::shellArg($line) . ' | sudo tee --append /etc/gammu-smsdrc';
      exec($cmd);
      $i++;
    }

    exec('sudo service gammu-smsd restart');
  }

  public function preUpdate() {
    if ($this->getConfiguration('phone') == '') {
      throw new Exception(__('Le téléphone ne peut être vide',__FILE__));
    }
  }

  public function preSave() {
    $id = str_replace('+','',$this->getConfiguration('phone'));
    $this->setLogicalId($id);
  }

  public function postUpdate() {
    gammu::configuration();
  }

  public function postSave() {
    $text = $this->getCmd(null, 'text');
		if (!is_object($text)) {
			$text = new gammuCmd();
			$text->setLogicalId('text');
			$text->setIsVisible(0);
			$text->setName(__('Message', __FILE__));
		}
		$text->setType('info');
		$text->setSubType('string');
		$text->setEqLogic_id($this->getId());
		$text->save();

		$sender = $this->getCmd(null, 'send');
		if (!is_object($sender)) {
			$sender = new gammuCmd();
			$sender->setLogicalId('send');
			$sender->setIsVisible(1);
			$sender->setName(__('Envoi', __FILE__));
		}
		$sender->setType('action');
		$sender->setSubType('message');
		$sender->setEqLogic_id($this->getId());
		$sender->save();

  }

}

class gammuCmd extends cmd {

  public function preSave() {
		if ($this->getSubtype() == 'message') {
			$this->setDisplay('title_disable', 1);
		}
	}

	public function execute($_options = array()) {
    $eqLogic = $this->getEqLogic();
    $phone = $eqLogic->getConfiguration('phone');
    switch ($this->getType()) {
      case 'info' :
      return $this->getConfiguration('value');
      break;

      case 'action' :
      if (isset($_options['answer'])) {
          $_options['message'] .= ' (' . implode(';', $_options['answer']) . ')';
      }
      gammu::sendSms($phone, $_options['message']);
      break;
    }
	}

}

?>
