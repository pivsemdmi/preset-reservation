<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preset reservation</title>
    <link rel="stylesheet" href="/assets/bootstrap.min.css">
    <style>
        [v-cloak] { display: none; }
        #preset-preview { width: 32rem; }
        #preset-preview::backdrop { background-color: rgb(0 0 0 / 50%); }
    </style>
</head>
<body>
<header>
    <nav class="navbar bg-body-tertiary border-bottom" aria-label="Main navigation">
        <div class="container">
            <strong class="navbar-brand">Preset reservation</strong>
            <ul class="navbar-nav flex-row gap-3">
                <li class="nav-item"><a class="nav-link" href="/">Presets</a></li>
                <li class="nav-item"><a class="nav-link" href="/products">Products</a></li>
            </ul>
        </div>
    </nav>
</header>
{{ content() }}
</body>
</html>
