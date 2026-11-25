# preset-reservation

A Phalcon MVC application.

## Run it

If `.env` is missing, run `cp .env.example .env`.

With docker:

    ./crest up
    ./crest install

With rootless docker, set `UID=0` and `GID=0` in `.env` first.

With PHP and composer on the host:

    composer install
    crest serve

Then open http://localhost:8080/.

## Layout

| Path | Contents |
|---|---|
| `public/index.php` | The web entry point |
| `src/AppFront.php` | The front controller: container, providers, application. Add a provider in `providers()` |
| `src/Providers/` | The providers of the services |
| `src/Controllers/` | The controllers. `GET /` is `src/Controllers/IndexController.php` |
| `src/Controllers/Base/` | The base of the controllers. crest writes it; do not edit it |
| `themes/default/` | The views. `GET /` shows the view `index/index` in the layout `index` |
| `crest.php` | The crest configuration |

## Next steps

These commands use the crest in `vendor/`, with the autoloader and the
Phalcon of this project. On the host, a global crest passes them to it. With
the docker runtime in `crest.php` (the default of `crest new`), it runs them
in the `app` container:

    crest make:controller Users

Without a global crest, use `./crest`. It needs docker only, and it runs them
in the `app` container:

    ./crest make:controller Users
