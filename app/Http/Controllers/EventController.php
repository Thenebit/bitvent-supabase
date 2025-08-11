<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;

class EventController extends Controller
{
	public function index()
	{
		$firebaseUrl = "https://firestore.googleapis.com/v1/projects/project_id/databases/(default)/documents/events";

		$response = Http::get($firebaseUrl);

		$events = [];

		if ($response->successful()) {
			$documents = $response->json('documents');

			if ($documents) {
				foreach ($documents as $doc) {
					$fields = $doc['fields'];
					$events[] = [
						'id' => basename($doc['name']),

						'event_name' => $fields['event_name']['stringValue'] ?? '',

						'event_start_date' => $fields['event_start_date']['stringValue'] ?? '',

						'event_end_date' => $fields['event_end_date']['stringValue'] ?? '',

						'image_url' => $fields['image_url']['stringValue'] ?? '',

						'event_description' => $fields['event_description']['stringValue'] ?? '',
					];
				}

				return view('bitpages.index', compact('events'));
			}
		}
	}

	public function create()
	{
		return view('bitpages.create');
	}

	public function store(Request $request)
	{
		// validate all inputs
		$validator = Validator::make($request->all(), [
			'event_name' => 'required|string|max:255',
			'event_start_date' => 'required|date|after_or_equal:today',
			'event_end_date' => 'required|date|after:event_start_date',
			'image_url' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
			'event_description' => 'required|string',
		]);

		// upload image to public folder
		$imagePath = $request->file('image_url')->store('events', 'public');
		$imageUrl = asset("storage/{$imagePath}");

		$firebaseUrl = "https://firestore.googleapis.com/v1/projects/project_id/databases/(default)/documents/events";

		// create event
		$eventData = [
			'fields' => [
				'event_name' => ['stringValue' => $request->event_name],
				'event_start_date' => ['stringValue' => $request->event_start_date],
				'event_end_date' => ['stringValue' => $request->event_end_date],
				'image_url' => ['stringValue' => $imageUrl],
				'event_description' => ['stringValue' => $request->event_description],
			]
		];

		// send to firebase
		$response = Http::post($firebaseUrl, $eventData);

		if ($response->successful()) {
			return redirect()->route('event.index')->with('success', 'Event created successfully!');

		} else {

			logger()->error('Firestore Error: ' . $response->body());

			logger()->info('Status: ' . $response->status());


			return redirect()->back()->with('error', 'Failed to create event.');
		}

	}

	public function dashboard()
	{
		$url = "https://firestore.googleapis.com/v1/projects/project_id/databases/(default)/documents/events";

		$response = Http::get($url);

		$events = collect();

		if ($response->successful()) {
			$documents = $response->json('documents');

			if ($documents) {
				foreach ($documents as $doc) {
					$fields = $doc['fields'];

					$event = (object) [
						'event_name' => $fields['event_name']['stringValue'] ?? '',
						'event_start_date' => $fields['event_start_date']['stringValue'] ?? null,
						'event_end_date' => $fields['event_end_date']['stringValue'] ?? null,
						'event_description' => $fields['event_description']['stringValue'] ?? '',
					];

					$events->push($event);
				}
			}
		}

		$totalEvents = $events->count();

		$activeEvents = $events->filter(function ($event) {
			$start = Carbon::parse($event->event_start_date);
			$end = Carbon::parse($event->event_end_date);
			return Carbon::now()->between($start, $end) || $start->isToday();
		})->count();

		$pendingEvents = $events->filter(function ($event) {
			return Carbon::parse($event->event_start_date)->isFuture();
		})->count();

		$pastEvents = $events->filter(function ($event) {
			return Carbon::parse($event->event_end_date)->isPast();
		})->count();

		return view('bitpages.home', compact(
			'events',
			'totalEvents',
			'activeEvents',
			'pendingEvents',
			'pastEvents'
		));
	}

	public function show($id)
	{
		$firebaseUrl = "https://firestore.googleapis.com/v1/projects/project_id/databases/(default)/documents/events/{$id}";

		$response = Http::get($firebaseUrl);

		if ($response->successful()) {
			$document = $response->json();

			$event = [
				'id' => $id,
				'event_name' => $document['fields']['event_name']['stringValue'] ?? '',

				'event_start_date' => $document['fields']['event_start_date']['stringValue'] ?? '',

				'event_end_date' => $document['fields']['event_end_date']['stringValue'] ?? '',

				'image_url' => $document['fields']['image_url']['stringValue'] ?? '',

				'event_description' => $document['fields']['event_description']['stringValue'] ?? '',
			];

			return view('bitpages.show', compact('event'));
		}

		abort(404, 'Event not found');
	}

	public function edit($id)
	{
		$firebaseUrl = "https://firestore.googleapis.com/v1/projects/project_id/databases/(default)/documents/events/{$id}";

		$response = Http::get($firebaseUrl);

		if ($response->successful()) {
			$document = $response->json();

			$event = [
				'id' => $id,
				'event_name' => $document['fields']['event_name']['stringValue'] ?? '',

				'event_start_date' => $document['fields']['event_start_date']['stringValue'] ?? '',

				'event_end_date' => $document['fields']['event_end_date']['stringValue'] ?? '',

				'image_url' => $document['fields']['image_url']['stringValue'] ?? '',

				'event_description' => $document['fields']['event_description']['stringValue'] ?? '',
			];

			return view('bitpages.edit', compact('event'));
		}

		abort(404, 'Event not found');
	}

	public function update(Request $request, $id)
	{
		// validate all inputs
		// validate all inputs
		$validator = Validator::make($request->all(), [
			'event_name' => 'required|string|max:255',
			'event_start_date' => 'required|date|after_or_equal:today',
			'event_end_date' => 'required|date|after:event_start_date',
			'image_url' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
			'event_description' => 'required|string',
		]);

		// upload image to public folder
		if ($request->hasFile('image_url')) {
			$imagePath = $request->file('image_url')->store('events', 'public');
			$imageUrl = asset("storage/{$imagePath}");
		}

		$firebaseUrl = "https://firestore.googleapis.com/v1/projects/project_id/databases/(default)/documents/events/{$id}?updateMask.fieldPaths=event_name&updateMask.fieldPaths=event_start_date&updateMask.fieldPaths=event_end_date&updateMask.fieldPaths=event_description&updateMask.fieldPaths=image_url";

		// prepare event data
		$eventData = [
			'fields' => [
				'event_name' => ['stringValue' => $request->event_name],
				'event_start_date' => ['stringValue' => $request->event_start_date],
				'event_end_date' => ['stringValue' => $request->event_end_date],
				'image_url' => ['stringValue' => $imageUrl],
				'event_description' => ['stringValue' => $request->event_description],
			]
		];

		// send to firebase
		$response = Http::patch($firebaseUrl, $eventData);

		if ($response->successful()) {
			return redirect()->route('event.index')->with('success', 'Event updated successfully!');

		} else {
			return redirect()->back()->with('error', 'Failed to update event.');
		}
	}

	public function destroy($id)
	{
		$firebaseUrl = "https://firestore.googleapis.com/v1/projects/project_id/databases/(default)/documents/events/{$id}";

		$response = Http::delete($firebaseUrl);

		if ($response->successful()) {
			return redirect()->route('event.index')->with('success', 'Event deleted successfully.');
		}

		return redirect()->route('event.index')->with('error', 'Failed to delete event.');
	}
}
