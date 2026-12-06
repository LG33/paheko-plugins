<?php

namespace Paheko;

$tpl->assign('has_java', Exec::shell('which java'));

$tpl->display(PLUGIN_ROOT . '/templates/index.tpl');
