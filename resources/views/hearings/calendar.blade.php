@extends('layouts.public-feedback')

@section('title', 'Hearing Calendar')

@section('content')
@include('hearings.partials.scheduling-styles')

<style>
    .cal-page { max-width: 1200px; margin: 0 auto; }
    .cal-legend { display: flex; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .cal-legend-item { display: flex; align-items: center; gap: 7px; font-size: 12px; font-weight: 700; color: #738196; }
    .cal-legend-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
    #hearingCalendar { background: #fff; border: 1px solid #e3e8ef; border-radius: 14px; padding: 20px; box-shadow: 0 8px 22px rgba(10,31,61,.045); }
    .fc .fc-toolbar-title { font-size: 18px; color: #0a1f3d; font-weight: 800; }
    .fc .fc-button { background: #0a1f3d; border-color: #0a1f3d; font-size: 12px; font-weight: 700; border-radius: 8px; }
    .fc .fc-button:hover { background: #163166; border-color: #163166; }
    .fc .fc-button-primary:not(:disabled).fc-button-active { background: #c9a227; border-color: #c9a227; }
    .fc-event { border-radius: 6px !important; font-size: 11px !important; font-weight: 700 !important; padding: 2px 5px !important; cursor: pointer; }
    .fc-event:hover { opacity: .85; }
    .fc .fc-day-today { background: rgba(201,162,39,.07) !important; }
</style>

<div class="cal-page">
    <section class="pf-page-heading">
        <div>
            <a href="{{ route('hearings.index') }}" class="pf-back-link">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Hearing Scheduling</span>
            </a>
            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 01 / CALENDAR</span>
            <h1>Hearing Calendar</h1>
            <p>Visual monthly and weekly overview of all scheduled hearings. Click a hearing to view details.</p>
        </div>
        <div class="pf-heading-meta">
            <span class="pf-heading-meta-label">TODAY</span>
            <strong>{{ now()->format('M d, Y') }}</strong>
        </div>
    </section>

    <div class="cal-legend">
        <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#48688f"></div> Scheduled</div>
        <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#2e6b4e"></div> Ongoing</div>
        <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#8a6d1e"></div> Postponed</div>
        <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#5a5a5a"></div> Completed</div>
        <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#b94040"></div> Cancelled</div>
    </div>

    <div id="hearingCalendar"></div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const events = @json($hearings->values());

    const calendar = new FullCalendar.Calendar(document.getElementById('hearingCalendar'), {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
        },
        buttonText: {
            today: 'Today',
            month: 'Month',
            week: 'Week',
            day: 'Day',
            list: 'List'
        },
        events: events,
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            if (info.event.url) {
                window.location.href = info.event.url;
            }
        },
        eventDidMount: function(info) {
            const props = info.event.extendedProps;
            info.el.title = `${info.event.title}\nStatus: ${props.status}\nVenue: ${props.venue || 'N/A'}`;
        },
        height: 'auto',
        firstDay: 0,
        nowIndicator: true,
    });

    calendar.render();
});
</script>
@endpush

