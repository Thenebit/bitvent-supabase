<?php

namespace App\Services;

use GuzzleHttp\Client;

class SupabaseService
{
	protected $client;
	protected $url;
	protected $serviceKey;
	protected $bucket;

	public function __construct()
	{
		$this->client = new Client();
		$this->url = "https://xszdnqlritwdtczttnkz.supabase.co";

		$this->serviceKey = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InhzemRucWxyaXR3ZHRjenR0bmt6Iiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc1NTE3MTc2MCwiZXhwIjoyMDcwNzQ3NzYwfQ.gmRmpIJSb_Jfno0vhFOU7ahYwpZlJ-pREa9Mhi_Z1TU";

		$this->bucket = "events-images";
	}

	// Upload image to Supabase Storage
	public function uploadImage($filePath, $fileName)
	{
		$url = rtrim($this->url, '/');
		$bucket = trim($this->bucket, '/');

		$response = $this->client->request('POST', "{$url}/storage/v1/object/{$bucket}/{$fileName}", [
			'headers' => [
				'Authorization' => "Bearer {$this->serviceKey}",
				'apikey' => $this->serviceKey,
				'Content-Type' => 'application/octet-stream',
			],
			'body' => file_get_contents($filePath),
		]);

		return json_decode($response->getBody(), true);
	}

	// Insert event metadata into Supabase table
	public function createEvent(array $data)
	{
		$response = $this->client->request('POST', "{$this->url}/rest/v1/events", [
			'headers' => [
				'Authorization' => "Bearer {$this->serviceKey}",
				'apikey' => $this->serviceKey,
				'Content-Type' => 'application/json',
				'Prefer' => 'return=minimal',
			],
			'body' => json_encode($data),
		]);

		return $response->getStatusCode() === 201;
	}

	// Get public URL for an uploaded image
	public function getPublicUrl($fileName)
	{
		$url = rtrim($this->url, '/');
		$bucket = trim($this->bucket, '/');
		return "{$url}/storage/v1/object/public/{$bucket}/{$fileName}";
	}

	// Fetch events from Supabase
	public function getAllEvents()
	{
		$response = $this->client->request('GET', "{$this->url}/rest/v1/events", [
			'headers' => [
				'Authorization' => "Bearer {$this->serviceKey}",
				'apikey' => $this->serviceKey,
				'Content-Type' => 'application/json',
			],
		]);

		if ($response->getStatusCode() === 200) {
			$data = json_decode($response->getBody()->getContents(), true);
			return $data; // Return the events data
		}
	}

	// Fetch a single event by ID
	public function getEventById($id)
	{
		$response = $this->client->request('GET', "{$this->url}/rest/v1/events?id=eq.{$id}", [
			'headers' => [
				'Authorization' => "Bearer {$this->serviceKey}",
				'apikey' => $this->serviceKey,
				'Content-Type' => 'application/json',
			],
		]);

		if ($response->getStatusCode() === 200) {
			$data = json_decode($response->getBody()->getContents(), true);
			return $data ? $data[0] : null;
		}
	}

	// Update an existing event
	public function updateEvent($id, array $data)
	{
		$response = $this->client->request('PATCH', "{$this->url}/rest/v1/events?id=eq.{$id}", [
			'headers' => [
				'Authorization' => "Bearer {$this->serviceKey}",
				'apikey' => $this->serviceKey,
				'Content-Type' => 'application/json',
				'Prefer' => 'return=minimal',
			],
			'body' => json_encode($data),
		]);

		return $response->getStatusCode() === 204;
	}

	// Delete an event
	public function deleteEvent($id)
	{
		$response = $this->client->request('DELETE', "{$this->url}/rest/v1/events?id=eq.{$id}", [
			'headers' => [
				'Authorization' => "Bearer {$this->serviceKey}",
				'apikey' => $this->serviceKey,
				'Content-Type' => 'application/json',
			],
		]);

		return $response->getStatusCode() === 204;
	}
}