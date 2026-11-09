@extends('layouts.public-feedback')

@section('title', 'Add Stakeholder')

@section('content')
    @include('stakeholders.partials.registration-styles')

    <div class="sr-page sr-form-shell">
        <section class="pf-page-heading">
            <div>
                <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 02 / STAKEHOLDER REGISTRATION</span>
                <h1>Add Stakeholder</h1>
                <p>Register a stakeholder who may participate in legislative hearings.</p>
            </div>
        </section>

        @if($errors->any())
            <div class="pf-alert pf-alert-error" role="alert">
                Please review the highlighted fields before saving.
            </div>
        @endif

        <section class="sr-form-card">
            <form action="{{ route('stakeholders.store') }}" method="POST">
                @csrf
                <div class="sr-form-grid">
                    <div class="sr-field sr-field-full">
                        <label for="name">Name <span class="required">*</span></label>
                        <input id="name" name="name" value="{{ old('name') }}" required maxlength="255">
                        @error('name') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="stakeholder_type">Stakeholder Type <span class="required">*</span></label>
                        <select id="stakeholder_type" name="stakeholder_type" required>
                            <option value="">Select stakeholder type</option>
                            @foreach(['Resident','Community Leader','Business Owner','NGO','Government Agency','Expert','Organization','Other'] as $type)
                                <option value="{{ $type }}" @selected(old('stakeholder_type') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('stakeholder_type') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="organization">Organization</label>
                        <input id="organization" name="organization" value="{{ old('organization') }}" maxlength="255">
                        @error('organization') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255">
                        <div class="sr-help">An email address is required before this stakeholder can receive a hearing invitation.</div>
                        @error('email') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" maxlength="50">
                        @error('phone') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field sr-field-full">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3">{{ old('address') }}</textarea>
                        @error('address') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field sr-field-full">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                        @error('notes') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="sr-field">
                        <label for="status">Status <span class="required">*</span></label>
                        <select id="status" name="status" required>
                            <option value="">Select status</option>
                            <option value="active" @selected(old('status') === 'active')>Active</option>
                            <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                        </select>
                        @error('status') <div class="sr-error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="sr-form-actions mt-4">
                    <a href="{{ route('stakeholders.index') }}" class="pf-action">Cancel</a>
                    <button type="submit" class="pf-action pf-action-primary">
                        <i class="fa-solid fa-check"></i>
                        Confirm &amp; Save
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
