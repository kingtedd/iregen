<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>iRegen V3</title>
    <meta name="app-url" content="{{ url('/') }}">
    <meta name="api-base-url" content="{{ url('/v1/api') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 antialiased">
    <div id="app"></div>
</body>
</html>
