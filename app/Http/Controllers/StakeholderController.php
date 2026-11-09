<?php

namespace App\Http\Controllers;

use App\Models\Hearing;
use App\Models\Stakeholder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class StakeholderController extends Controller
{
    /**
     * Display all registered stakeholders and the hearings currently eligible for invitation.
     */
    public function index()
    {
        $stakeholders = Stakeholder::orderBy('name')->get();

        $eligibleHearings = Hearing::query()
            ->orderBy('hearing_date')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (Hearing $hearing) => in_array(
                $hearing->effective_status,
                ['scheduled', 'ongoing', 'postponed'],
                true
            ))
            ->values();

        return view('stakeholders.index', compact('stakeholders', 'eligibleHearings'));
    }

    /**
     * Show the form for creating a new stakeholder.
     */
    public function create()
    {
        return view('stakeholders.create');
    }

    /**
     * Store a newly created stakeholder in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'stakeholder_type' => ['required', 'string', 'max:100'],
            'organization' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return Redirect::back()
                ->withErrors($validator)
                ->withInput();
        }

        $stakeholder = Stakeholder::create($validator->validated());

        return Redirect::route('stakeholders.show', $stakeholder)
            ->with('success', 'Stakeholder created successfully.');
    }

    /**
     * Display the specified stakeholder.
     */
    public function show($id)
    {
        $stakeholder = Stakeholder::with('invitations.hearing')->findOrFail($id);

        return view('stakeholders.show', compact('stakeholder'));
    }

    /**
     * Show the form for editing the specified stakeholder.
     */
    public function edit($id)
    {
        $stakeholder = Stakeholder::findOrFail($id);

        return view('stakeholders.edit', compact('stakeholder'));
    }

    /**
     * Update the specified stakeholder in storage.
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'stakeholder_type' => ['required', 'string', 'max:100'],
            'organization' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return Redirect::back()
                ->withErrors($validator)
                ->withInput();
        }

        $stakeholder = Stakeholder::findOrFail($id);
        $stakeholder->update($validator->validated());

        return Redirect::route('stakeholders.show', $stakeholder)
            ->with('success', 'Stakeholder updated successfully.');
    }
}
