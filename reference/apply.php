<?php
/** Apply the reference solution to the initial workspace. */
declare(strict_types=1);
$root = dirname(__DIR__);
copy($root . '/reference/AssignmentService.php', $root . '/workspace/app/Services/AssignmentService.php');
copy($root . '/reference/AssignmentBoard.vue', $root . '/workspace/resources/js/components/AssignmentBoard.vue');
echo "reference applied\n";
