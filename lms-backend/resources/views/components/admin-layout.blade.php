@props([
    'title' => 'AI Teacher Assistant Admin',
    'header' => 'Admin',
])

@include('admin.layout', [
    'title' => $title,
    'header' => $header,
    'slot' => $slot,
])