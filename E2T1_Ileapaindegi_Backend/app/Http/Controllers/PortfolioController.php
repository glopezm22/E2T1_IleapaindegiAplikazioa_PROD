<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePortfolioRequest;
use App\Models\PortfolioEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortfolioController extends Controller
{
    public function index(Request $request)
    {
        $query = PortfolioEntry::with(['photos', 'student']);

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        return response()->json($query->latest()->get());
    }

    public function store(StorePortfolioRequest $request)
    {
        $entry = PortfolioEntry::create(
            $request->safe()->except(['before_photos', 'after_photos'])
        );

        $this->savePhotos($request, $entry, 'before');
        $this->savePhotos($request, $entry, 'after');

        return response()->json($entry->load('photos'), 201);
    }

    public function show(PortfolioEntry $portfolio)
    {
        return response()->json($portfolio->load(['photos', 'student']));
    }

    public function destroy(PortfolioEntry $portfolio)
    {
        foreach ($portfolio->photos as $photo) {
            Storage::disk('public')->delete($photo->path);
        }

        $portfolio->delete();

        return response()->noContent();
    }

    private function savePhotos(StorePortfolioRequest $request, PortfolioEntry $entry, string $type): void
    {
        $files = $request->file("{$type}_photos", []);
        foreach ($files as $file) {
            $path = $file->store('portfolio', 'public');
            $entry->photos()->create([
                'photo_type' => $type,
                'path'       => $path,
            ]);
        }
    }
}
