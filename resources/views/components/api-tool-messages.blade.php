<script type="application/json" data-api-messages>{!! json_encode(collect([
    'Working on your file…', 'Your file is ready', 'Choose an image first.',
    'Choose up to eight images.', 'Image uploads must total 50 MB or less.',
    'Images must be at most 16 million pixels and 12,000 pixels per side.',
    'Preview unavailable. You can still submit the file and enter coordinates manually.',
    'Select a region inside the image.', 'The request failed. Check the options and try again.',
    'Unable to reach the service. Check your connection and try again.',
    'The service returned an unexpected file.', 'PNG', 'JPG', 'WebP',
    'The end date cannot be before the start date.', 'Use up to 20 custom clauses.',
    'Contract text must total 24,000 characters or less.',
    'Each custom clause must be 2,000 characters or less.', 'Provide both amount and currency.',
    'Generating your contract…', 'Selection preview',
])->mapWithKeys(fn ($message) => [$message => __($message)])->all(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
