# Events Listing App with Laravel and Supabase (Storage)

This is a event listing web application built with **Laravel** as the backend and **Supabase Storage** as the database. 
The app allows users to create, view, update, and delete event records while leveraging Supabase capabilities.

## 🔥 Features

- Create new events with:
  - Name
  - Start Date
  - End Date
  - Description
  - Image upload (stored via Firebase Storage or URL)
- View a list of all events
- View details of a single event
- Edit or delete existing events
- Status badge for each event:
  - 🟡 Pending
  - 🟢 Active
  - 🔴 Past

## 🛠 Tech Stack

- **Laravel 12** (PHP Framework)
- **Supabase Storage** (Database)
- **GuzzleHTTP** (for making REST API calls to Firestore)
- **Bootstrap** (for simple UI styling)

## 📁 Project Structure

- `routes/web.php` – All route definitions.
- `app/Http/Controllers/EventController.php` – Contains all CRUD operations interacting with Firestore.
- `resources/views/` – Blade templates for all frontend pages.
- `.env` – Contains your Firebase project credentials.

## 🔧 Setup Instructions

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/your-repo-name.git
   cd your-repo-name

2. **Install Dependencies**
	composer install

3. **Copy .env file and set up config**
	cp .env.example .env
	php artisan key:generate

4. **Run project**
	php artisan serve

**Firebase Firestore setup**
    Go to Firebase Console

    Create a new project or use an existing one

    Enable Firestore Database (in test mode for dev)

    Go to Project Settings > General > Web API Key and copy it

## License
This project is licensed under the MIT License. See the LICENSE file for details.

