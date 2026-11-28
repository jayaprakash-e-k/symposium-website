# Credits

This project is MIT-licensed (see [LICENSE](LICENSE)). It stands on the shoulders of these
open-source projects. Each is installed through Composer or npm and keeps its own licence.

## PHP (Composer)

| Package | Used for | Licence |
|---|---|---|
| [laravel/framework](https://github.com/laravel/framework) | Application framework | MIT |
| [laravel/fortify](https://github.com/laravel/fortify) | Authentication back end | MIT |
| [filament/filament](https://github.com/filamentphp/filament) + [livewire/livewire](https://github.com/livewire/livewire) | Admin & coordinator panel | MIT |
| [filament/spatie-laravel-settings-plugin](https://github.com/filamentphp/spatie-laravel-settings-plugin) | Settings pages | MIT |
| [spatie/laravel-permission](https://github.com/spatie/laravel-permission) | Roles & permissions | MIT |
| [spatie/laravel-settings](https://github.com/spatie/laravel-settings) | Typed, stored settings | MIT |
| [barryvdh/laravel-dompdf](https://github.com/barryvdh/laravel-dompdf) | PDF integration | MIT |
| [dompdf/dompdf](https://github.com/dompdf/dompdf) | PDF rendering (passes, letters, certificates) | LGPL-2.1 (used as a separately installed library) |
| [endroid/qr-code](https://github.com/endroid/qr-code) | QR codes (posters, passes) | MIT |
| [razorpay/razorpay](https://github.com/razorpay/razorpay-php) | Optional online payments | MIT |
| [symfony/html-sanitizer](https://github.com/symfony/html-sanitizer) | Sanitising admin-edited email templates | MIT |

Development: laravel/boost, laravel/pint, laravel/pail, laravel/tinker, phpunit/phpunit, mockery/mockery,
fakerphp/faker, nunomaduro/collision — all MIT or BSD-3-Clause.

## Front end (npm)

| Package | Used for | Licence |
|---|---|---|
| [tailwindcss](https://github.com/tailwindlabs/tailwindcss) | Styling | MIT |
| [vite](https://github.com/vitejs/vite) + [laravel-vite-plugin](https://github.com/laravel/vite-plugin) | Asset bundling and self-hosted fonts | MIT |

## Fonts (self-hosted at build time)

- [Instrument Sans](https://github.com/Instrument/instrument-sans) — SIL Open Font License 1.1
- [Space Grotesk](https://github.com/floriankarsten/space-grotesk) — SIL Open Font License 1.1
- [JetBrains Mono](https://github.com/JetBrains/JetBrainsMono) — SIL Open Font License 1.1

## Fonts bundled for PDFs (`public/fonts/pdf`)

The three fonts above plus the following, all under the SIL Open Font License 1.1
(details in `public/fonts/pdf/LICENSE.txt`):

- [Playfair Display](https://github.com/clauseggers/Playfair-Display)
- [Cormorant Garamond](https://github.com/CatharsisFonts/Cormorant)
- [Cinzel](https://github.com/NDISCOVER/Cinzel)
- [Great Vibes](https://github.com/googlefonts/great-vibes)

## Demo images

No images are committed. `php artisan db:seed --class=DemoSeeder` downloads demo images when it runs
and writes the attribution for each file to `storage/app/public/demo/CREDITS.md`:

- Photos from [Unsplash](https://unsplash.com) via [Lorem Picsum](https://picsum.photos) — [Unsplash License](https://unsplash.com/license)
- Avatars ("Notionists" by Zoish) and shapes from [DiceBear](https://www.dicebear.com) — CC0 1.0

Replace them with your own photos before going live.
