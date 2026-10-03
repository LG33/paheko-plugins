<?php

namespace Paheko\Plugin\Invoice;

use KD2\Form;

use const Paheko\PLUGIN_ROOT;

require __DIR__ . '/_inc.php';

$list = Events::getList(
	Form::getQueryInt('id'),
	Form::getQueryInt('id_received')
);

$tpl->assign(compact('list'));

$tpl->display(PLUGIN_ROOT . '/templates/events.tpl');
