<?php

return [
    'origin' => 'Jakarta',
    'courier' => 'JNE',
    'service' => 'REG',
    'send_dimensions' => filter_var(env('SHIPPING_SEND_DIMENSIONS', false), FILTER_VALIDATE_BOOLEAN),
];
