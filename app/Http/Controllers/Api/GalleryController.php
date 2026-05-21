<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        $items = Image::latest()->paginate(12);
        return response()->json($items);
    }

    public function upload(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:jpg,jpeg,png,webp|max:10240']);

        $file = $request->file('file');
        $path = $file->store('gallery', 'public');
        $url = Storage::disk('public')->url($path);

        $image = Image::create([
            'user_id' => $request->user()?->id,
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'url' => $url,
            'storage_path' => $path,
        ]);

        return response()->json($image, 201);
    }
}
