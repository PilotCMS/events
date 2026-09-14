<?php

namespace Pilot\Events\Http;

use Illuminate\Http\Request;
use Pilot\Core\Models\Space;
use Pilot\Events\Models\Event;

class PreviewController
{
    public function __invoke(Request $request, Space $space)
    {
        $validated = $request->validate(['search' => 'nullable|string|max:150', 'category' => 'nullable|string|max:255']);
        $query = Event::where('space_id', $space->id)->where('status', 'published')->where('starts_at', '>=', today());
        $categories = (clone $query)->distinct()->orderBy('category')->pluck('category');
        $events = $query
            ->when($validated['search'] ?? '', fn ($query, $search) => $query->where(fn ($query) => $query->where('title', 'like', '%'.$search.'%')->orWhere('city', 'like', '%'.$search.'%')))
            ->when($validated['category'] ?? '', fn ($query, $category) => $query->where('category', $category))
            ->orderByDesc('featured')->orderBy('starts_at')->paginate(12)->withQueryString();

        return view('pilot-events::preview', compact('space', 'events', 'categories'));
    }
}
