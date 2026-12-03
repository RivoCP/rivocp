<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

/******************************************
* Begin Form configuration
******************************************/

$list_def_file = "list/spamfilter_policy.list.php";

/******************************************
* End Form configuration
******************************************/

//* Check permissions for module
$app->auth->check_module_permissions('mail');

$app->uses('listform_actions');

class list_action extends listform_actions {

	function onShow() {
		global $app;

		$app->tpl->setVar("content_filter", 'rspamd');

		parent::onShow();
	}

}

$list = new list_action;
//$list->SQLExtWhere = "wb = 'W'";
$list->onLoad();
?>