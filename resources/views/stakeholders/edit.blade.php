@extends('layouts.public-feedback')

@section('title', 'Edit Stakeholder')

@section('content')
    @include('stakeholders.partials.registration-styles')

    <div class="sr-page sr-form-shell">
        <section class="pf-page-heading">
            <div>
                <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 02 / STAKEHOLDER REGISTRATION</span>
                <h1>Edit Stakeholder</h1>
                <p>Update the registered stakeholder information and availability status.</p>
            </div>
        </section>

        @if($errors->any())
            <div class="pf-alert pf-alert-error" role="alert">
                Please review the highlighted fields before saving.
            </div>
        @endif

        <section class="sr-form-card">
            <form action="{{ route('stakeholders.update', $stakeholder) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="sr-form-grid">
                    <div class="sr-field sr-field-full">
                        <label for="name">Name <span class="required">*</span></label>
                        <input id="name" name="name" value="{{ old('name', $stakeholder->name) }}" required maxlength="255">
                        @error('name') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="stakeholder_type">Stakeholder Type <span class="required">*</span></label>
                        <select id="stakeholder_type" name="stakeholder_type" required>
                            <option value="">Select stakeholder type</option>
                            @foreach(['Resident','Community Leader','Business Owner','NGO','Government Agency','Expert','Organization','Other'] as $type)
                                <option value="{{ $type }}" @selected(old('stakeholder_type', $stakeholder->stakeholder_type) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('stakeholder_type') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="organization">Organization</label>
                        <input id="organization" name="organization" value="{{ old('organization', $stakeholder->organization) }}" maxlength="255">
                        @error('organization') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $stakeholder->email) }}" maxlength="255">
                        <div class="sr-help">An email address is required before this stakeholder can receive a hearing invitation.</div>
                        @error('email') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone', $stakeholder->phone) }}" maxlength="50">
                        @error('phone') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field sr-field-full">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3">{{ old('address', $stakeholder->address) }}</textarea>
                        @error('address') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field sr-field-full">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3">{{ old('notes', $stakeholder->notes) }}</textarea>
                        @error('notes') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="status">Status <span class="required">*</span></label>
                        <select id="status" name="status" required>
                            <option value="active" @selected(old('status', $stakeholder->status) === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $stakeholder->status) === 'inactive')>Inactive</option>
                        </select>
                        @error('status') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="sr-form-actions mt-4">
                    <a href="{{ route('stakeholders.show', $stakeholder) }}" class="pf-action">Cancel</a>
                    <button type="submit" class="pf-action pf-action-primary">
                        <i class="fa-solid fa-save"></i>
                        Save Changes
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
