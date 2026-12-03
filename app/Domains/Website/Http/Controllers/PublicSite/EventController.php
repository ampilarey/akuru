<?php

namespace App\Domains\Website\Http\Controllers\PublicSite;

use App\Domains\Website\Actions\ListPublicEventsAction;
use App\Domains\Website\Actions\RegisterForEventAction;
use App\Domains\Website\Models\Event;
use App\Domains\Website\Models\EventRegistration;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function index(Request $request)
    {

        return view('public.events.index', app(ListPublicEventsAction::class)->execute($request->all()));
    }

    public function show(Event $event)
    {
        // Ensure event is published and public
        if ($event->status !== 'published' || ! $event->is_public) {
            abort(404);
        }

        // Load related data
        $event->load('registrations');

        // Get related events
        $relatedEvents = Event::published()
            ->public()
            ->where('id', '!=', $event->id)
            ->where('type', $event->type)
            ->upcoming()
            ->take(3)
            ->get();

        // Get featured events for sidebar
        $featuredEvents = Event::published()
            ->public()
            ->featured()
            ->where('id', '!=', $event->id)
            ->upcoming()
            ->take(3)
            ->get();

        // Get registration stats
        $registrationStats = $event->getRegistrationStats();

        return view('public.events.show', compact('event', 'relatedEvents', 'featuredEvents', 'registrationStats'));
    }

    public function register(Request $request, Event $event)
    {
        // Validate event can accept registrations
        if ($event->status !== 'published' || ! $event->is_public) {
            return back()->with('error', __('public.Registration is not available for this event.'));
        }

        // Validate registration data
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'organization' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'dietary_requirements' => 'boolean',
            'dietary_notes' => 'nullable|string|max:500',
            'transportation_needed' => 'boolean',
            'transportation_notes' => 'nullable|string|max:500',
            'accommodation_needed' => 'boolean',
            'accommodation_notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            app(RegisterForEventAction::class)->execute([
                ...$validator->validated(),
                'event_id' => $event->id,
                'registration_source' => 'website',
                'dietary_requirements' => $request->boolean('dietary_requirements'),
                'transportation_needed' => $request->boolean('transportation_needed'),
                'accommodation_needed' => $request->boolean('accommodation_needed'),
            ]);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('public.events.show', $event)
            ->with('success', __('public.Registration submitted successfully!'));
    }

    public function registrationSuccess(EventRegistration $registration)
    {
        return view('public.events.registration-success', compact('registration'));
    }

    public function qrCode($qrCode)
    {
        $registration = EventRegistration::where('qr_code', $qrCode)->firstOrFail();

        return view('public.events.qr-code', compact('registration'));
    }

    public function downloadCalendar(Event $event)
    {
        if ($event->status !== 'published' || ! $event->is_public) {
            abort(404);
        }

        $start = \Carbon\Carbon::parse($event->start_date);
        $end = $event->end_date ? \Carbon\Carbon::parse($event->end_date) : $start->copy()->addHours(2);

        $summary = addcslashes(strip_tags($event->title), ',;\\');
        $description = addcslashes(strip_tags($event->short_description ?? $event->description ?? ''), ',;\\');
        $location = addcslashes($event->location ?? '', ',;\\');
        $uid = 'event-'.$event->id.'@akuru.edu.mv';
        $url = route('public.events.show', $event->slug);

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Akuru Institute//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$uid,
            'DTSTAMP:'.now()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis'),
            'DTEND:'.$end->format('Ymd\THis'),
            'SUMMARY:'.$summary,
            'DESCRIPTION:'.$description,
            'LOCATION:'.$location,
            'URL:'.$url,
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        $filename = \Str::slug($event->title).'.ics';

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function calendar()
    {
        $events = Event::published()
            ->public()
            ->upcoming()
            ->orderBy('start_date')
            ->get();

        return view('public.events.calendar', compact('events'));
    }
}
