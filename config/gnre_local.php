<?php

return [
    'rules_path' => env('GNRE_LOCAL_RULES_PATH', ''),
    'max_guides_per_batch' => (int) env('GNRE_MAX_GUIDES_PER_BATCH', 50),
    'audit_disk' => env('GNRE_AUDIT_DISK', 'private'),
];
