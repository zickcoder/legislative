<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Hearing;
use App\Models\HearingRegistration;
use App\Models\Stakeholder;
use App\Services\QrAttendanceCheckOutService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;

class AttendanceController extends Controller
{
    /**
     * Public participant attendance page + authenticated Module 03 admin landing.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $publicRegistrationId = session('public_registration_hearing_registration_id');
        $registration = null;

        // Public participant mode remains intact for existing participant attendance flow.
        if ($publicRegistrationId) {
            $registration = HearingRegistration::with(['hearing', 'attendance'])
                ->find($publicRegistrationId);

            if ($registration && $registration->registration_status === 'approved' && is_null($registration->stakeholder_id)) {
                return $this->publicAttendanceView($registration);
            }

            session()->forget('public_registration_hearing_registration_id');
        }

        if (!$user) {
            return view('attendance.index', [
                'registration' => null,
                'attendance' => null,
                'hearing' => null,
                'mode' => 'public',
                'message' => 'Your approved attendance registration could not be found.',
            ]);
        }

        $search = trim((string) $request->input('search', ''));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $applyHearingFilters = function ($query) use ($search, $dateFrom, $dateTo) {
            return $query
                ->when($search !== '', function ($query) use ($search) {
                    $needle = '%' . addcslashes($search, '%_') . '%';
                    $query->where(function ($q) use ($needle) {
                        $q->where('title', 'like', $needle)
                            ->orWhere('legislative_matter', 'like', $needle)
                            ->orWhere('venue', 'like', $needle);
                    });
                })
                ->when($dateFrom, fn ($query) => $query->whereDate('hearing_date', '>=', $dateFrom))
                ->when($dateTo, fn ($query) => $query->whereDate('hearing_date', '<=', $dateTo));
        };

        $baseQuery = fn () => Hearing::query()
            ->withCount([
                'registrations as approved_registrations_count' => fn ($query) => $query->where('registration_status', 'approved'),
            ]);

        $hearings = $applyHearingFilters($baseQuery())
            ->where('status', 'scheduled')
            ->orderBy('hearing_date')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (Hearing $hearing) => in_array($hearing->effective_status, ['scheduled', 'ongoing'], true))
            ->values();

        $completedHearings = $applyHearingFilters($baseQuery())
            ->where(function ($query) {
                $query->where('status', 'completed')
                    ->orWhere(function ($query) {
                        $nowStr = now()->format('Y-m-d H:i:s');
                        $query->where('status', 'scheduled');

                        if (DB::getDriverName() === 'mysql') {
                            $query->whereRaw('TIMESTAMP(hearing_date, end_time) <= ?', [$nowStr]);
                        } else {
                            $query->whereRaw("(hearing_date || ' ' || end_time) <= ?", [$nowStr]);
                        }
                    });
            })
            ->orderByDesc('hearing_date')
            ->orderByDesc('start_time')
            ->get()
            ->filter(fn (Hearing $hearing) => $hearing->effective_status === 'completed')
            ->values();

        return view('attendance.index', [
            'registration' => null,
            'attendance' => null,
            'hearing' => null,
            'mode' => 'internal',
            'hearings' => $hearings,
            'completedHearings' => $completedHearings,
            'filters' => [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    /**
     * View attendance monitoring for one hearing.
     */
    public function showHearing(Hearing $hearing)
    {
        $registrations = HearingRegistration::query()
            ->with(['attendance', 'stakeholder'])
            ->where('hearing_id', $hearing->id)
            ->where('registration_status', 'approved')
            ->orderBy('participant_name')
            ->get();

        $counts = [
            'approved' => $registrations->count(),
            'checked_in' => $registrations->filter(fn ($registration) => $registration->attendance?->check_in_at !== null)->count(),
            'checked_out' => $registrations->filter(fn ($registration) => $registration->attendance?->check_out_at !== null)->count(),
            'missing_checkout' => $registrations->filter(fn ($registration) => $registration->attendance?->checkout_state === 'missing')->count(),
            'no_show' => $registrations->filter(fn ($registration) =>
                $registration->attendance?->check_in_at === null
                && $registration->attendance !== null
                && in_array($registration->attendance->status, ['absent'], true)
            )->count(),
        ];

        return view('attendance.hearing', [
            'hearing' => $hearing,
            'registrations' => $registrations,
            'counts' => $counts,
            'canExport' => $hearing->effective_status === 'completed' || $hearing->status === 'completed',
        ]);
    }

    /**
     * Export one hearing's attendance as CSV.
     */
    public function export(Hearing $hearing)
    {
        $isCompleted = $hearing->effective_status === 'completed' || $hearing->status === 'completed';

        if (!$isCompleted) {
            return Redirect::route('attendance.hearing', $hearing)
                ->with('error', 'Attendance results can only be exported after the hearing is completed.');
        }

        $registrations = HearingRegistration::query()
            ->with(['attendance', 'stakeholder'])
            ->where('hearing_id', $hearing->id)
            ->where('registration_status', 'approved')
            ->orderBy('participant_name')
            ->get();

        $filename = 'attendance-' . str($hearing->title)
            ->slug('-') . '-' . $hearing->hearing_date->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($registrations, $hearing) {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Hearing',
                'Legislative Matter',
                'Date',
                'Start Time',
                'End Time',
                'Venue',
            ]);
            fputcsv($output, [
                $hearing->title,
                $hearing->legislative_matter,
                $hearing->hearing_date->format('Y-m-d'),
                $hearing->start_time,
                $hearing->end_time,
                $hearing->venue,
            ]);
            fputcsv($output, []);

            fputcsv($output, [
                'Registration ID',
                'Participant Name',
                'Participant Type',
                'Organization',
                'Email',
                'Check-In',
                'Check-In Type',
                'Attendance Timing',
                'Check-Out',
                'Check-Out Type',
                'Checkout State',
                'Attendance Status',
            ]);

            foreach ($registrations as $registration) {
                $attendance = $registration->attendance;

                fputcsv($output, [
                    $registration->id,
                    $registration->participant_name,
                    $registration->participant_type,
                    $registration->organization ?? '',
                    $registration->participant_email ?? '',
                    $attendance?->check_in_at?->format('Y-m-d H:i:s') ?? '',
                    $this->displayAttendanceType($attendance?->check_in_type),
                    $attendance?->attendance_timing ?? '',
                    $attendance?->check_out_at?->format('Y-m-d H:i:s') ?? '',
                    $this->displayAttendanceType($attendance?->check_out_type),
                    $attendance?->checkout_state ?? '',
                    $attendance?->status ?? '',
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Authorized staff manual check-in.
     */
    public function manualCheckIn(Hearing $hearing, HearingRegistration $registration)
    {
        $result = DB::transaction(function () use ($hearing, $registration) {
            $lockedHearing = Hearing::query()->whereKey($hearing->id)->lockForUpdate()->first();
            $lockedRegistration = HearingRegistration::query()
                ->whereKey($registration->id)
                ->where('hearing_id', $hearing->id)
                ->where('registration_status', 'approved')
                ->lockForUpdate()
                ->first();

            if (!$lockedHearing || !$lockedRegistration) {
                return 'registration_unavailable';
            }

            $attendance = Attendance::query()
                ->where('hearing_registration_id', $lockedRegistration->id)
                ->where('hearing_id', $lockedHearing->id)
                ->lockForUpdate()
                ->first();

            if ($attendance?->check_in_at !== null) {
                return 'already_checked_in';
            }

            if ($attendance?->check_out_at !== null) {
                return 'already_checked_out';
            }

            $now = now();
            $timing = $this->determineTiming($lockedHearing, $now);

            $attendance ??= new Attendance();
            $attendance->hearing_id = $lockedHearing->id;
            $attendance->hearing_registration_id = $lockedRegistration->id;
            $attendance->status = 'present';
            $attendance->attendance_timing = $timing;
            $attendance->check_in_at = $now;
            $attendance->check_in_type = 'staff';
            $attendance->checkout_state = $attendance->checkout_state ?: 'pending';
            $attendance->notes = $this->appendStaffNote(
                $attendance->notes,
                'Staff check-in by ' . (Auth::user()?->name ?? 'authorized staff') . ' at ' . $now->format('Y-m-d H:i:s')
            );
            $attendance->save();

            return 'checked_in';
        });

        return Redirect::route('attendance.hearing', $hearing)
            ->with($result === 'checked_in' ? 'success' : 'error', match ($result) {
                'checked_in' => 'Participant checked in manually by staff.',
                'already_checked_in' => 'This participant is already checked in.',
                'already_checked_out' => 'This participant already has a completed checkout record.',
                default => 'Approved registration not found for this hearing.',
            });
    }

    /**
     * Authorized staff manual check-out.
     */
    public function manualCheckOut(Hearing $hearing, HearingRegistration $registration)
    {
        $result = DB::transaction(function () use ($hearing, $registration) {
            $lockedHearing = Hearing::query()->whereKey($hearing->id)->lockForUpdate()->first();
            $lockedRegistration = HearingRegistration::query()
                ->whereKey($registration->id)
                ->where('hearing_id', $hearing->id)
                ->where('registration_status', 'approved')
                ->lockForUpdate()
                ->first();

            if (!$lockedHearing || !$lockedRegistration) {
                return 'registration_unavailable';
            }

            $attendance = Attendance::query()
                ->where('hearing_registration_id', $lockedRegistration->id)
                ->where('hearing_id', $lockedHearing->id)
                ->lockForUpdate()
                ->first();

            if (!$attendance || !$attendance->check_in_at) {
                return 'not_checked_in';
            }

            if ($attendance->check_out_at !== null || $attendance->checkout_state === 'checked_out') {
                return 'already_checked_out';
            }

            $now = now();
            $attendance->check_out_at = $now;
            $attendance->check_out_type = 'staff';
            $attendance->checkout_state = 'checked_out';
            $attendance->notes = $this->appendStaffNote(
                $attendance->notes,
                'Staff check-out by ' . (Auth::user()?->name ?? 'authorized staff') . ' at ' . $now->format('Y-m-d H:i:s')
            );
            $attendance->save();

            return 'checked_out';
        });

        return Redirect::route('attendance.hearing', $hearing)
            ->with($result === 'checked_out' ? 'success' : 'error', match ($result) {
                'checked_out' => 'Participant checked out manually by staff.',
                'already_checked_out' => 'This participant is already checked out.',
                'not_checked_in' => 'The participant must be checked in before staff can check them out.',
                default => 'Approved registration not found for this hearing.',
            });
    }

    /**
     * Handle participant self check-in fallback endpoint.
     */
    public function checkin($hearing_registration_id)
    {
        return Redirect::back()
            ->with('error', 'Check-in must be completed with the active hearing QR code and location verification.');
    }

    /**
     * Handle participant self check-out fallback endpoint.
     */
    public function checkout(
        $hearing_registration_id,
        QrAttendanceCheckOutService $checkOuts
    ) {
        $result = DB::transaction(function () use ($hearing_registration_id, $checkOuts) {
            $registration = HearingRegistration::query()
                ->whereKey($hearing_registration_id)
                ->first();

            if (!$registration) {
                return 'registration_unavailable';
            }

            $hearing = Hearing::query()
                ->whereKey($registration->hearing_id)
                ->lockForUpdate()
                ->first();

            if (!$hearing) {
                return 'hearing_unavailable';
            }

            $registration = HearingRegistration::query()
                ->whereKey($registration->id)
                ->where('hearing_id', $hearing->id)
                ->lockForUpdate()
                ->first();

            if (!$registration) {
                return 'registration_unavailable';
            }

            $registration->load('stakeholder');

            $user = Auth::user();
            if ($registration->stakeholder_id === null) {
                if ((int) Session::get('public_registration_hearing_registration_id') !== (int) $registration->id) {
                    return 'unauthorized';
                }
            } elseif (
                !$registration->stakeholder
                || !$user
                || $registration->stakeholder->email !== $user->email
            ) {
                return 'unauthorized';
            }

            $attendance = Attendance::query()
                ->where('hearing_registration_id', $registration->id)
                ->where('hearing_id', $hearing->id)
                ->lockForUpdate()
                ->first();

            if (!$attendance) {
                return 'attendance_unavailable';
            }

            if ($attendance->check_out_at !== null || $attendance->checkout_state === 'checked_out') {
                return 'already_checked_out';
            }

            if ($attendance->check_in_at === null) {
                return 'not_checked_in';
            }

            $now = now();
            $availability = $checkOuts->availability($hearing, $attendance, $now);
            if ($availability === 'checkout_not_open') {
                return 'checkout_not_open';
            }

            if ($availability === 'checkout_missing') {
                $updated = Attendance::query()
                    ->whereKey($attendance->id)
                    ->where('hearing_id', $hearing->id)
                    ->whereNull('check_out_at')
                    ->update([
                        'checkout_state' => 'missing',
                        'updated_at' => $now,
                    ]);

                return $updated === 1 ? 'checkout_missing' : 'already_checked_out';
            }

            $updated = Attendance::query()
                ->whereKey($attendance->id)
                ->where('hearing_id', $hearing->id)
                ->whereNotNull('check_in_at')
                ->whereNull('check_out_at')
                ->update([
                    'check_out_at' => $now,
                    'check_out_type' => 'manual',
                    'checkout_state' => 'checked_out',
                    'updated_at' => $now,
                ]);

            return $updated === 1 ? 'checked_out' : 'already_checked_out';
        });

        $message = match ($result) {
            'checked_out' => ['success', 'Checked out successfully.'],
            'already_checked_out' => ['error', 'Already Checked Out. The existing check-out was not changed.'],
            'not_checked_in' => ['error', 'You have not checked in yet.'],
            'checkout_not_open' => ['error', 'Checkout Not Yet Open. Wait until the scheduled or authorized check-out time.'],
            'checkout_missing' => ['error', 'The checkout period has ended. The checkout state is marked as missing.'],
            'attendance_unavailable' => ['error', 'No attendance record was found for this registration.'],
            'registration_unavailable' => ['error', 'Hearing registration not found.'],
            'unauthorized' => ['error', 'Unauthorized access to this registration.'],
            default => ['error', 'Associated hearing not found.'],
        };

        return Redirect::back()->with($message[0], $message[1]);
    }

    public function authorizeEarlyCheckout($hearing_registration_id)
    {
        $attendance = Attendance::with(['hearingRegistration.hearing', 'hearingRegistration.stakeholder'])
            ->where('hearing_registration_id', $hearing_registration_id)->first();

        if (!$attendance) {
            return Redirect::back()->withInput()->with('error', 'No attendance record found for this registration.');
        }

        $registration = $attendance->hearingRegistration;
        $user = Auth::user();

        if (!$registration->stakeholder_id) {
            $publicRegistrationId = Session::get('public_registration_hearing_registration_id');
            if (!$publicRegistrationId || $publicRegistrationId != $hearing_registration_id) {
                return Redirect::back()->withInput()->with('error', 'Unauthorized access to this registration.');
            }
        } else {
            $stakeholder = $registration->stakeholder;
            if (!$stakeholder || !$user || $stakeholder->email !== $user->email) {
                return Redirect::back()->withInput()->with('error', 'Unauthorized access to this registration.');
            }
        }

        if ($attendance->check_in_at === null) {
            return Redirect::back()->withInput()->with('error', 'You have not checked in yet.');
        }

        if (!$attendance->hearingRegistration || !$attendance->hearingRegistration->hearing) {
            return Redirect::back()->withInput()->with('error', 'Associated hearing not found.');
        }

        $attendance->checkout_authorized_at = Carbon::now();
        $attendance->save();

        return Redirect::back()->with('success', 'Early checkout authorized successfully.');
    }

    public function resolveCheckoutMissing($hearing_registration_id)
    {
        $attendance = Attendance::with(['hearingRegistration.hearing', 'hearingRegistration.stakeholder'])
            ->where('hearing_registration_id', $hearing_registration_id)->first();

        if (!$attendance) {
            return Redirect::back()->withInput()->with('error', 'No attendance record found for this registration.');
        }

        $registration = $attendance->hearingRegistration;
        $user = Auth::user();

        if (!$registration->stakeholder_id) {
            $publicRegistrationId = Session::get('public_registration_hearing_registration_id');
            if (!$publicRegistrationId || $publicRegistrationId != $hearing_registration_id) {
                return Redirect::back()->withInput()->with('error', 'Unauthorized access to this registration.');
            }
        } else {
            $stakeholder = $registration->stakeholder;
            if (!$stakeholder || !$user || $stakeholder->email !== $user->email) {
                return Redirect::back()->withInput()->with('error', 'Unauthorized access to this registration.');
            }
        }

        if ($attendance->check_in_at === null) {
            return Redirect::back()->withInput()->with('error', 'You have not checked in yet.');
        }

        if (!$attendance->hearingRegistration || !$attendance->hearingRegistration->hearing) {
            return Redirect::back()->withInput()->with('error', 'Associated hearing not found.');
        }

        if ($attendance->checkout_state !== 'missing') {
            return Redirect::back()->withInput()->with('error', 'This attendance record is not in a missing checkout state.');
        }

        $attendance->checkout_state = 'manually_resolved';
        $attendance->save();

        return Redirect::back()->with('success', 'Checkout missing record resolved successfully.');
    }

    public function info($hearing_registration_id)
    {
        $user = Auth::user();
        $registration = HearingRegistration::with(['hearing', 'stakeholder'])->find($hearing_registration_id);

        if (!$registration) {
            return response()->json(['success' => false, 'message' => 'Hearing registration not found'], 404);
        }

        if (!$registration->stakeholder_id) {
            $publicRegistrationId = Session::get('public_registration_hearing_registration_id');
            if (!$publicRegistrationId || $publicRegistrationId != $hearing_registration_id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized access to this registration.'], 403);
            }
        } else {
            $stakeholder = $registration->stakeholder;
            if (!$stakeholder || !$user || $stakeholder->email !== $user->email) {
                return response()->json(['success' => false, 'message' => 'Unauthorized access to this registration.'], 403);
            }
        }

        $attendance = Attendance::with(['hearingRegistration.hearing', 'hearingRegistration.stakeholder'])
            ->where('hearing_registration_id', $hearing_registration_id)->first();

        if (!$attendance) {
            return response()->json(['success' => false, 'message' => 'Attendance record not found'], 404);
        }

        return response()->json(['success' => true, 'attendance' => $attendance]);
    }

    private function publicAttendanceView(HearingRegistration $registration)
    {
        $hearing = $registration->hearing;
        $attendance = $registration->attendance;

        return view('attendance.index', compact('registration', 'hearing', 'attendance'))
            ->with('mode', 'public');
    }

    private function determineTiming(Hearing $hearing, Carbon $at): string
    {
        $start = Carbon::parse(
            $hearing->hearing_date->format('Y-m-d') . ' ' . $hearing->start_time,
            config('app.timezone', 'Asia/Manila')
        );

        if ($at->lt($start)) {
            return 'early';
        }

        // Keep timing compatible with the existing attendance vocabulary.
        return $at->greaterThan($start->copy()->addMinutes(15)) ? 'late' : 'on_time';
    }

    private function appendStaffNote(?string $existing, string $note): string
    {
        return trim($existing ? $existing . PHP_EOL . $note : $note);
    }

    private function displayAttendanceType(?string $type): string
    {
        return match ($type) {
            'qr' => 'QR',
            'staff', 'manual' => 'Staff',
            null, '' => '',
            default => str($type)->headline(),
        };
    }
}
