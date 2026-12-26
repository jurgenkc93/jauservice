<?php

return [
    'per_minute' => (int) env('INTEGRATION_READS_PER_MINUTE', 60),
    'anonymous_per_minute' => (int) env('INTEGRATION_ATTEMPTS_PER_MINUTE', 20),
];
