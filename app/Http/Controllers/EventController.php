<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use App\Services\SupabaseService;

class EventController extends Controller
{
	public function index(SupabaseService $supabase)
	{
		$events = $supabase->getAllEvents();

		return view('bitpages.index', compact('events'));
	}

	public function create()
	{
		return view('bitpages.create');
	}

	public function store(Request $request, SupabaseService $supabase)
	{
		$request->validate([
			'event_name' => 'required',
			'event_start_date' => 'required|date',
			'event_end_date' => 'required|date',
			'event_description' => 'required',
			'event_image' => 'required|image|max:2048',
		]);

		// Upload image
		$file = $request->file('event_image');
		$fileName = time() . '_' . $file->getClientOriginalName();
		$supabase->uploadImage($file->getPathname(), $fileName);

		// Generate public URL for the uploaded image
		$publicUrl = $supabase->getPublicUrl($fileName);

		// Save event in Supabase DB
		$supabase->createEvent([
			'event_name' => $request->event_name,
			'event_start_date' => $request->event_start_date,
			'event_end_date' => $request->event_end_date,
			'event_image' => $publicUrl,
			'event_description' => $request->event_description,
		]);

		return redirect()->route('event.index')->with('success', 'Event created successfully!');
	}

	public function dashboard(SupabaseService $supabase)
	{
		$unstruct_events = $supabase->getAllEvents();

		$events = collect($unstruct_events);

		$totalEvents = $events->count();

		$activeEvents = $events->filter(function ($event) {
			$start = Carbon::parse($event['event_start_date']);
			$end = Carbon::parse($event['event_end_date']);
			return Carbon::now()->between($start, $end) || $start->isToday();
		})->count();

		$pendingEvents = $events->filter(function ($event) {
			return Carbon::parse($event['event_start_date'])->isFuture();
		})->count();

		$pastEvents = $events->filter(function ($event) {
			return Carbon::parse($event['event_end_date'])->isPast();
		})->count();

		return view('bitpages.home', compact(
			'events',
			'totalEvents',
			'activeEvents',
			'pendingEvents',
			'pastEvents'
		));
	}

	public function show($id, SupabaseService $supabase)
	{
		$event = $supabase->getEventById($id);

		if ($event) {
			return view('bitpages.show', compact('event'));
		}

		abort(404, 'Event not found');
	}

	public function edit($id, SupabaseService $supabase)
	{
		$event = $supabase->getEventById($id);

		if ($event) {
			return view('bitpages.edit', compact('event'));
		}

		abort(404, 'Event not found');
	}

	public function update(Request $request, $id, SupabaseService $supabase)
	{
		$request->validate([
			'event_name' => 'required',
			'event_start_date' => 'required|date',
			'event_end_date' => 'required|date',
			'event_description' => 'required',
			'event_image' => 'required|image|max:2048', 
		]);

		$existingEvent = $supabase->getEventById($id);

		// Prepare the data for updating
		$eventData = [
			'event_name' => $request->event_name,
			'event_start_date' => $request->event_start_date,
			'event_end_date' => $request->event_end_date,
			'event_description' => $request->event_description,
		];

		// Checking if a new image is uploaded
		if ($request->hasFile('event_image')) {
			$file = $request->file('event_image');
			$fileName = time() . '_' . $file->getClientOriginalName();
			$supabase->uploadImage($file->getPathname(), $fileName);

			$publicUrl = $supabase->getPublicUrl($fileName);
			$eventData['event_image'] = $publicUrl;
		} else {
			$eventData['event_image'] = $existingEvent['event_image'];
		}

		// Updating the event in Supabase DB
		$supabase->updateEvent($id, $eventData);

		return redirect()->route('event.index')->with('success', 'Event updated successfully!');
	}

	public function destroy($id, SupabaseService $supabase)
	{
		$event = $supabase->getEventById($id);
		
		if ($event) {
			// Deleting the event from Supabase
			$supabase->deleteEvent($id);
			return redirect()->route('event.index')->with('success', 'Event deleted successfully.');
		}
		
		abort(404, 'Event not found');
	}
}
