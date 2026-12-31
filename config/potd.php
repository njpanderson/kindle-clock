<?php

$path = storage_path('images/potd/potd.json');

if (! is_file($path) || ! is_readable($path)) {
    throw new RuntimeException("Picture-of-the-day list is missing or unreadable: {$path}");
}

$json = file_get_contents($path);

if ($json === false) {
    throw new RuntimeException("Unable to read picture-of-the-day list: {$path}");
}

$items = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

if (! is_array($items) || ! array_is_list($items)) {
    throw new RuntimeException('Picture-of-the-day list must be a JSON array.');
}

return $items;
