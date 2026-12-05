<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocImageController extends Controller
{
    public function index(): JsonResponse
    {
        $images = DocImage::query()
            ->latest()
            ->limit(60)
            ->get()
            ->map(fn (DocImage $image): array => $image->toApiArray())
            ->values();

        return response()->json([
            'images' => $images,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $maxKb = max(512, (int) config('toolbox.docs.max_image_size_kb', 8192));
        $allowedMimes = config('toolbox.docs.allowed_image_mimes', ['jpeg', 'jpg', 'png', 'gif', 'webp']);

        $validated = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:'.implode(',', $allowedMimes), 'max:'.$maxKb],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'doc_page_id' => ['nullable', 'integer', 'exists:doc_pages,id'],
        ], [
            'image.image' => 'Please choose a valid image file (PNG, JPG, GIF, or WebP).',
            'image.mimes' => 'Supported image formats are JPG, PNG, GIF, and WebP.',
            'image.max' => 'Images must be smaller than '.round($maxKb / 1024, 1).' MB.',
        ]);

        $file = $request->file('image');
        $originalName = basename((string) ($file->getClientOriginalName() ?: 'image.png'));
        $baseName = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'image';
        $baseName = Str::limit($baseName, 60, '');
        $extension = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png'));
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $subDir = 'docs/'.now()->format('Y/m');
        $fileName = now()->timestamp.'_'.Str::lower(Str::random(6)).'_'.$baseName.'.'.$extension;
        $diskPath = $subDir.'/'.$fileName;

        Storage::disk('uploads')->putFileAs($subDir, $file, $fileName);

        $altText = trim((string) ($validated['alt_text'] ?? ''));
        if ($altText === '') {
            $cleanOriginal = trim(str_replace(['_', '-'], ' ', pathinfo($originalName, PATHINFO_FILENAME)));
            $altText = $cleanOriginal !== '' && strtolower($cleanOriginal) !== 'image'
                ? Str::limit($cleanOriginal, 120, '')
                : 'Documentation image';
        }

        $image = DocImage::create([
            'doc_page_id' => $validated['doc_page_id'] ?? null,
            'original_name' => Str::limit($originalName, 255, ''),
            'disk_path' => $diskPath,
            'mime_type' => (string) ($file->getMimeType() ?: 'image/png'),
            'size_bytes' => (int) ($file->getSize() ?: 0),
            'alt_text' => $altText,
            'uploaded_by' => $request->user()?->id,
        ]);

        return response()->json([
            'image' => $image->toApiArray(),
        ], 201);
    }

    public function destroy(Request $request, DocImage $docImage): JsonResponse|RedirectResponse
    {
        if (Storage::disk('uploads')->exists($docImage->disk_path)) {
            Storage::disk('uploads')->delete($docImage->disk_path);
        }

        $docImage->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()
            ->route('admin.docs.index', ['tab' => 'media'])
            ->with('status', 'Image deleted from library.');
    }
}
