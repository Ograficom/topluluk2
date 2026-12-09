<?php

return [
    // Diagnostic flag: enable only after a certified CMP is deployed and independently verified.
    // This flag does not install a CMP, certify it or replace TCF consent.
    'google_cmp_configured' => env('OGRAFI_GOOGLE_CMP_CONFIGURED', false),
];
