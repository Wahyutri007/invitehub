<?php

// Generated font metadata is shared by the public renderer and the existing font picker.
$file = __DIR__.'/../resources/catalog/indoinvite/fonts.json';
return is_file($file) ? json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) : [];
