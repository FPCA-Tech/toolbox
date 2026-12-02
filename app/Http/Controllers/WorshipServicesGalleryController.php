<?php

namespace App\Http\Controllers;

use App\Models\YoutubeWorshipService;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class WorshipServicesGalleryController extends Controller
{
    public function index(): View
    {
        $videos = [];
        $loadError = false;

        try {
            $videos = YoutubeWorshipService::query()
                ->displayable()
                ->get()
                ->map(static fn (YoutubeWorshipService $service): array => $service->toGalleryArray())
                ->values()
                ->all();
        } catch (Throwable $e) {
            Log::error('Worship Services Gallery Error', ['error' => $e->getMessage()]);
            $loadError = true;
        }

        return view('embed.worship-services-gallery', [
            'videos' => $videos,
            'loadError' => $loadError,
        ]);
    }
}
