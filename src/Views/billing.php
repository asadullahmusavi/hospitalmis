<?php
$metrics = [
    ['billing','Total billed',money($stats['billed'])],
    ['wallet','Total collected',money($stats['paid'])],
    ['clock','Outstanding',money($stats['billed']-$stats['paid'])]
];
require __DIR__.'/partials/metrics.php';
