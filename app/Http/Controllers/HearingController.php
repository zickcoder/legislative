<?php

namespace App\Http\Controllers;

use App\Models\DynamicQrSession;
use App\Models\Hearing;
use App\Models\HearingInvitation;
use App\Models\HearingRegistration;
use App\Models\Stakeholder;
use App\Rules\NoSpecialCharacters;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class HearingController extends Controller
{
    public function index()
    {
        $hearings = Hearing::query()
            ->orderByDesc('hearing_date')
            ->orderByDesc('start_time')
            ->get();

        return view('hearings.index', compact('hearings'));
    }

    public function calendar()
    {
        $hearings = Hearing::query()
            ->get()
            ->map(function (Hearing $hearing) {
                $color = match ($hearing->effective_status) {
                    'ongoing'   => '#2e6b4e',
                    'completed' => '#5a5a5a',
                    'cancelled' => '#b94040',
                    'postponed' => '#8a6d1e',
                    default     => '#48688f',
                };
                return [
                    'id'    => $hearing->id,
                    'title' => $hearing->title,
                    'start' => $hearing->hearing_date->format('Y-m-d') . 'T' . $hearing->start_time,
                    'end'   => $hearing->hearing_date->format('Y-m-d') . 'T' . $hearing->end_time,
                    'url'   => route('hearings.show', $hearing->id),
                    'color' => $color,
                    'extendedProps' => [
                        'status' => $hearing->effective_status,
                        'venue'  => $hearing->venue,
                    ],
                ];
            });

        return view('hearings.calendar', compact('hearings'));
    }

    public function create()
    {
        return view('hearings.create');
    }

    public function session($id)
    {
        $hearing = Hearing::findOrFail($id);

        $allInvitations = HearingInvitation::with('stakeholder')
            ->where('hearing_id', $hearing->id)
            ->get();

        $confirmedInvitations = $allInvitations->where('invitation_status', 'accepted');
        $pendingInvitations   = $allInvitations->where('invitation_status', 'pending');

        // Public registrations = non-stakeholder registrations (or those without an invitation link)
        $publicRegistrations = HearingRegistration::with('stakeholder')
            ->where('hearing_id', $hearing->id)
            ->where('participant_type', '!=', 'stakeholder')
            ->orderByDesc('created_at')
            ->get();

        return view('hearings.session', compact(
            'hearing',
            'confirmedInvitations',
            'pendingInvitations',
            'publicRegistrations'
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255', new NoSpecialCharacters],
            'description' => ['required', 'string', new NoSpecialCharacters],
            'legislative_matter' => ['required', 'string', 'max:255', new NoSpecialCharacters],
            'hearing_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required'],
            'venue' => ['required', 'string', 'max:255', new NoSpecialCharacters],
            'room_type' => ['nullable', 'string', 'max:60', 'in:Plenary Hall,Committee Room,Conference Room,Session Hall,Audio-Visual Room (AVR),Online / Virtual,Other'],
            'venue_room' => ['nullable', 'string', 'max:100', new NoSpecialCharacters],
            'venue_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'venue_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geofence_radius' => ['nullable', 'integer', 'min:1'],
            'agenda' => ['required', 'string', new NoSpecialCharacters],
            'notes' => ['nullable', 'string', new NoSpecialCharacters],
        ]);

        $this->addScheduleValidation($validator, $request);
        $this->addCoordinateValidation($validator, $request);

        if ($validator->fails()) {
            return Redirect::back()
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        $validated['status'] = 'scheduled';
        $validated['created_by'] = Auth::id();

        $hearing = Hearing::create($validated);

        AuditLogger::log('hearing.created', 'Hearings', "Scheduled new hearing: {$hearing->title}", $hearing);

        return Redirect::route('hearings.show', $hearing)
            ->with('success', 'Hearing created successfully.');
    }

    public function show($id)
    {
        $hearing = Hearing::findOrFail($id);

        $canManageHearing = Auth::check()
            && in_array(Auth::user()->role?->name, ['super_admin', 'legislative_officer'], true);

        $canManageParticipantRegistrations = Auth::check()
            && in_array(Auth::user()->role?->name, ['super_admin', 'legislative_officer', 'staff_member'], true);

        $registrations = $canManageParticipantRegistrations
            ? HearingRegistration::query()
                ->with('stakeholder')
                ->where('hearing_id', $hearing->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $stakeholders = $canManageHearing
            ? Stakeholder::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get()
            : collect();

        $invitations = $canManageHearing
            ? HearingInvitation::with(['stakeholder', 'createdBy'])
                ->where('hearing_id', $hearing->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $canManageQr = Auth::check()
            && in_array(Auth::user()->role?->name, ['super_admin', 'legislative_officer', 'staff_member'], true);

        $checkInQrSession = $canManageQr
            ? DynamicQrSession::query()
                ->where('hearing_id', $hearing->id)
                ->where('session_type', 'check_in')
                ->first()
            : null;

        $checkOutQrSession = $canManageQr
            ? DynamicQrSession::query()
                ->where('hearing_id', $hearing->id)
                ->where('session_type', 'check_out')
                ->first()
            : null;

        $isCompleted = $hearing->effective_status === 'completed';

        return view('hearings.show', compact(
            'hearing',
            'registrations',
            'stakeholders',
            'invitations',
            'canManageHearing',
            'canManageParticipantRegistrations',
            'canManageQr',
            'checkInQrSession',
            'checkOutQrSession',
            'isCompleted'
        ));
    }

    public function edit($id)
    {
        $hearing = Hearing::findOrFail($id);

        if ($hearing->effective_status === 'completed') {
            return Redirect::route('hearings.show', $hearing)
                ->with('error', 'Completed hearings are locked and can only be viewed.');
        }

        return view('hearings.edit', compact('hearing'));
    }

    public function update(Request $request, $id)
    {
        $hearing = Hearing::findOrFail($id);

        if ($hearing->effective_status === 'completed') {
            return Redirect::route('hearings.show', $hearing)
                ->with('error', 'Completed hearings are locked and cannot be edited.');
        }

        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255', new NoSpecialCharacters],
            'description' => ['required', 'string', new NoSpecialCharacters],
            'legislative_matter' => ['required', 'string', 'max:255', new NoSpecialCharacters],
            'hearing_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required'],
            'venue' => ['required', 'string', 'max:255', new NoSpecialCharacters],
            'room_type' => ['nullable', 'string', 'max:60', 'in:Plenary Hall,Committee Room,Conference Room,Session Hall,Audio-Visual Room (AVR),Online / Virtual,Other'],
            'venue_room' => ['nullable', 'string', 'max:100', new NoSpecialCharacters],
            'venue_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'venue_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geofence_radius' => ['nullable', 'integer', 'min:1'],
            'agenda' => ['required', 'string', new NoSpecialCharacters],
            'status' => ['required', 'string', 'in:scheduled,postponed,cancelled,completed'],
            'notes' => ['nullable', 'string', new NoSpecialCharacters],
        ]);

        $this->addScheduleValidation($validator, $request);
        $this->addCoordinateValidation($validator, $request);

        if ($validator->fails()) {
            return Redirect::back()
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        unset($validated['created_by']);

        $hearing->update($validated);

        AuditLogger::log('hearing.updated', 'Hearings', "Updated hearing details: {$hearing->title}", $hearing);

        return Redirect::route('hearings.show', $hearing)
            ->with('success', 'Hearing updated successfully.');
    }

    public function postponeForm($id)
    {
        $hearing = Hearing::findOrFail($id);

        if (in_array($hearing->effective_status, ['completed', 'cancelled'], true)) {
            return Redirect::route('hearings.show', $hearing)
                ->with('error', 'This hearing cannot be postponed in its current state.');
        }

        return view('hearings.postpone', compact('hearing'));
    }

    public function postpone(Request $request, $id)
    {
        $hearing = Hearing::findOrFail($id);

        if (in_array($hearing->effective_status, ['completed', 'cancelled'], true)) {
            return Redirect::route('hearings.show', $hearing)
                ->with('error', 'This hearing cannot be postponed in its current state.');
        }

        $validator = Validator::make($request->all(), [
            'hearing_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'regex:/^([0-1][0-9]|2[0-3]):([0-5][0-9])(:([0-5][0-9]))?$/'],
            'end_time' => ['required', 'regex:/^([0-1][0-9]|2[0-3]):([0-5][0-9])(:([0-5][0-9]))?$/'],
            'reason' => ['required', 'string', 'max:5000'],
        ]);

        $validator->after(function ($validator) use ($request) {
            $start = $this->parseDateTimeSafely($request->input('hearing_date'), $request->input('start_time'));
            $end = $this->parseDateTimeSafely($request->input('hearing_date'), $request->input('end_time'));

            if (!$start) {
                $validator->errors()->add('start_time', 'The new schedule start time is invalid.');
                return;
            }

            if (!$end) {
                $validator->errors()->add('end_time', 'The new schedule end time is invalid.');
                return;
            }

            if (!$start->isFuture()) {
                $validator->errors()->add('start_time', 'The new hearing date and start time must be in the future.');
            }

            if (!$end->greaterThan($start)) {
                $validator->errors()->add('end_time', 'The end time must be after the start time.');
            }
        });

        if ($validator->fails()) {
            return Redirect::back()
                ->withErrors($validator)
                ->withInput();
        }

        $reason = trim($request->string('reason')->toString());
        $existingNotes = trim((string) $hearing->notes);
        $postponementNote = "Postponement Reason: {$reason}";
        $finalNotes = $existingNotes
            ? $postponementNote . "\n\n" . $existingNotes
            : $postponementNote;

        $hearing->update([
            'hearing_date' => $request->input('hearing_date'),
            'start_time' => $request->input('start_time'),
            'end_time' => $request->input('end_time'),
            'status' => 'postponed',
            'notes' => $finalNotes,
        ]);

        return Redirect::route('hearings.show', $hearing)
            ->with('success', 'Hearing postponed and rescheduled successfully.');
    }

    public function cancel(Request $request, $id)
    {
        $hearing = Hearing::findOrFail($id);

        if (in_array($hearing->effective_status, ['completed', 'cancelled'], true)) {
            return Redirect::route('hearings.show', $hearing)
                ->with('error', 'This hearing cannot be cancelled in its current state.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:5000'],
        ]);

        $existingNotes = trim((string) $hearing->notes);
        $cancellationNote = 'Cancellation Reason: ' . trim($validated['reason']);
        $finalNotes = $existingNotes
            ? $cancellationNote . "\n\n" . $existingNotes
            : $cancellationNote;

        $hearing->update([
            'status' => 'cancelled',
            'notes' => $finalNotes,
        ]);

        AuditLogger::log('hearing.cancelled', 'Hearings', "Cancelled hearing: {$hearing->title}", $hearing, ['reason' => $validated['reason']]);

        return Redirect::route('hearings.show', $hearing)
            ->with('success', 'Hearing cancelled successfully.');
    }

    public function complete(Request $request, $id)
    {
        $hearing = Hearing::findOrFail($id);

        if (in_array($hearing->effective_status, ['completed', 'cancelled'], true)) {
            return Redirect::route('hearings.show', $hearing)
                ->with('error', 'This hearing cannot be completed in its current state.');
        }

        $hearing->update(['status' => 'completed']);

        AuditLogger::log('hearing.completed', 'Hearings', "Marked hearing as completed: {$hearing->title}", $hearing);

        return Redirect::route('hearings.show', $hearing)
            ->with('success', 'Hearing marked as completed and locked.');
    }

    public function destroy($id)
    {
        $hearing = Hearing::findOrFail($id);

        if ($hearing->effective_status === 'completed') {
            return Redirect::route('hearings.show', $hearing)
                ->with('error', 'Completed hearings are locked and cannot be deleted.');
        }

        AuditLogger::log('hearing.deleted', 'Hearings', "Deleted hearing: {$hearing->title}", $hearing);

        $hearing->delete();

        return Redirect::route('hearings.index')
            ->with('success', 'Hearing deleted successfully.');
    }

    protected function addScheduleValidation($validator, Request $request): void
    {
        $validator->after(function ($validator) use ($request) {
            $date = trim((string) $request->input('hearing_date'));
            $startTime = trim((string) $request->input('start_time'));
            $endTime = trim((string) $request->input('end_time'));

            if (!$date || !$startTime || !$endTime) {
                return;
            }

            try {
                $start = Carbon::createFromFormat(
                    'Y-m-d H:i:s',
                    "{$date} {$startTime}:00",
                    config('app.timezone', 'Asia/Manila')
                );
                $end = Carbon::createFromFormat(
                    'Y-m-d H:i:s',
                    "{$date} {$endTime}:00",
                    config('app.timezone', 'Asia/Manila')
                );
            } catch (\Throwable $e) {
                return;
            }

            if ($request->isMethod('post') && !$start->isFuture()) {
                $validator->errors()->add('start_time', 'The hearing date and start time must be in the future.');
            }

            if (!$end->greaterThan($start)) {
                $validator->errors()->add('end_time', 'The end time must be after the start time.');
            }
        });
    }

    protected function addCoordinateValidation($validator, Request $request): void
    {
        $validator->after(function ($validator) use ($request) {
            $lat = $request->input('venue_latitude');
            $lng = $request->input('venue_longitude');
            $radius = $request->input('geofence_radius');

            $hasLat = $lat !== null && $lat !== '';
            $hasLng = $lng !== null && $lng !== '';

            if ($hasLat xor $hasLng) {
                $validator->errors()->add('venue_latitude', 'Latitude and longitude must be set together by the map.');
                return;
            }

            if (($hasLat || $hasLng) && ($radius === null || $radius === '')) {
                $validator->errors()->add('geofence_radius', 'A geofence radius is required when a map location is selected.');
            }
        });
    }

    protected function parseDateTimeSafely(?string $date, ?string $time): ?Carbon
    {
        if (!$date || !$time) {
            return null;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        if (!preg_match('/^([0-1][0-9]|2[0-3]):([0-5][0-9])(:([0-5][0-9]))?$/', $time, $matches)) {
            return null;
        }

        $normalized = isset($matches[4]) ? $time : "{$time}:00";

        try {
            return Carbon::createFromFormat(
                'Y-m-d H:i:s',
                "{$date} {$normalized}",
                config('app.timezone', 'Asia/Manila')
            );
        } catch (\Throwable $e) {
            return null;
        }
    }
}
