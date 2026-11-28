<?php

namespace App\Console\Commands;

use App\Services\Poster\PosterGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('poster:generate {--force : Regenerate even if nothing changed}')]
#[Description('Render the symposium poster from Settings to WebP/PNG (needs Chromium or Chrome)')]
class GeneratePoster extends Command
{
    public function handle(PosterGenerator $generator): int
    {
        if ($generator->browser() === null) {
            $this->components->error('No Chromium/Chrome browser found. Install one or set POSTER_BROWSER in .env.');

            return self::FAILURE;
        }

        try {
            $path = $generator->generate((bool) $this->option('force'));
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $path === null
            ? $this->components->info('The poster is already up to date.')
            : $this->components->info("Poster generated: storage/app/public/{$path}");

        return self::SUCCESS;
    }
}
