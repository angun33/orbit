<?php
/**
 * @var string|null $title The webpage's title
 */
?>

<!doctype html>
<html lang="en" data-theme="light" class="h-dvh flex flex-col scroll-smooth">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover"/>

    <title>{{ $title ?? 'Tempest' }}</title>

    <x-vite-tags/>

    <x-slot name="head"/>
</head>
<body class="flex flex-col h-full antialiased">
<x-slot/>
<x-slot name="scripts"/>
</body>
</html>
