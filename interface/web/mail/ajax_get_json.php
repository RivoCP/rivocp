<?php

/*
Copyright (c) 2018, Florian Schaal - schaal @it UG
All rights reserved.

Redistribution and use in source and binary forms, with or without modification,
are permitted provided that the following conditions are met:

    * Redistributions of source code must retain the above copyright notice,
      this list of conditions and the following disclaimer.
    * Redistributions in binary form must reproduce the above copyright notice,
      this list of conditions and the following disclaimer in the documentation
      and/or other materials provided with the distribution.
    * Neither the name of ISPConfig nor the names of its contributors
      may be used to endorse or promote products derived from this software without
      specific prior written permission.

THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED.
IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT,
INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING,
BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY
OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING
NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE,
EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
*/

require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

//* Check permissions for module
$app->auth->check_module_permissions('mail');

$app->uses('functions');

$type = $_GET['type'];
$domain_id = $app->functions->idn_encode($_GET['domain_id']);

if($type == 'create_dkim' && $domain_id != ''){
	$dkim_selector = isset($_GET['dkim_selector']) ? trim((string)$_GET['dkim_selector']) : 'default';
	$domain = $domain_id;
	if(is_numeric($domain_id)) {
		$temp = $app->db->queryOneRecord("SELECT domain FROM domain WHERE domain_id = ? AND ".$app->tform->getAuthSQL('r'), $domain_id);
		$domain = isset($temp['domain']) ? $temp['domain'] : '';
	}
	$rec = $app->db->queryOneRecord("SELECT server_id, domain FROM mail_domain WHERE domain = ? AND ".$app->tform->getAuthSQL('r'), $domain);
	$server_id = isset($rec['server_id']) ? intval($rec['server_id']) : 0;
	unset($rec);
	$mail_config = ($server_id > 0) ? $app->getconf->get_server_config($server_id, 'mail') : array();
	$dkim_strength = isset($mail_config['dkim_strength']) ? $app->functions->intval($mail_config['dkim_strength']) : 2048;
	if(!in_array($dkim_strength, array(1024, 2048, 4096), true)) {
		$dkim_strength = 2048;
	}

	$dkim_private = '';
	$dkim_public = '';
	$key_res = openssl_pkey_new(array(
		'private_key_bits' => $dkim_strength,
		'private_key_type' => OPENSSL_KEYTYPE_RSA
	));
	if($key_res !== false && openssl_pkey_export($key_res, $dkim_private)) {
		$details = openssl_pkey_get_details($key_res);
		if(is_array($details) && isset($details['key'])) {
			$dkim_public = $details['key'];
		}
	}

	$dns_record = str_replace(array('-----BEGIN PUBLIC KEY-----', '-----END PUBLIC KEY-----', "\r", "\n"), '', $dkim_public);
	$selector = validate_selector($dkim_selector) ? $dkim_selector : 'default';

	$json = json_encode(array(
		'dkim_private' => $dkim_private,
		'dkim_public' => $dkim_public,
		'dkim_selector' => $selector,
		'dns_record' => $dns_record,
		'domain' => $domain
	));
}
header('Content-type: application/json');
echo $json;

function validate_domain($domain) {
	$regex = '/^[\w\.\-]{1,255}\.[a-zA-Z0-9\-]{2,63}$/';
	if ( preg_match($regex, $domain) === 1 ) return true; else return false;
}

function validate_selector($selector) {
	$regex = '/^[a-z0-9]{0,63}$/';
	if ( preg_match($regex, $selector) === 1 ) return true; else return false;
}

?>
