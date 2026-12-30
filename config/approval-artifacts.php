<?php

// Explicit process configuration. Disabled until an operator configures a renderer.
// Use local-qa ONLY for synthetic fixtures, production requires an isolated wrapper.
return [
    'mode' => env('SIPANDA_ARTIFACT_MODE', 'disabled'),
    'python' => env('SIPANDA_ARTIFACT_PYTHON'),
    'soffice' => env('SIPANDA_ARTIFACT_SOFFICE'),
    'font' => env('SIPANDA_ARTIFACT_FONT'),
    'sandbox_wrapper' => env('SIPANDA_ARTIFACT_SANDBOX_WRAPPER'),
];
