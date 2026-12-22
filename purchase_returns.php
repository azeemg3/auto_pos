<?php
// Purchase returns list: everything sent back, with totals. Body shared with the other returns list.
require_once 'inc.func.php';
$cm->get_header("");
$RET_KIND = 'purchase';
require 'modals/return_list.php';
