<?php

return [
    'disabled' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DISABLED_WIDGETS', ''))
    ))),
];
