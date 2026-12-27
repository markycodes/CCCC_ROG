<form method="POST" action="{{ route('admin.teachers.store') }}" class="admin-create-form">
    @csrf
    @php($selectedRoles = (array) old('roles', ['teacher']))
    <section class="panel admin-form-section">
        <div class="admin-form-heading"><span class="admin-step">01</span><div><strong>Account details</strong><small>Administrators manage account creation and role assignment.</small></div></div>
        <div class="admin-form-grid">
            <fieldset class="account-role-field">
                <legend>Account roles</legend>
                <div class="account-role-options">
                    @foreach ([
                        'teacher' => 'Teacher',
                        'program_head' => 'Program head',
                        'registrar' => 'Registrar',
                        'dean' => 'Dean',
                        'mis' => 'MIS',
                    ] as $roleValue => $roleLabel)
                        <label class="account-role-option">
                            <input type="checkbox" name="roles[]" value="{{ $roleValue }}" data-account-role @checked(in_array($roleValue, $selectedRoles, true))>
                            <span>{{ $roleLabel }}</span>
                        </label>
                    @endforeach
                </div>
                <small>Select one role, or select both Teacher and Program head for a switchable dual-role account.</small>
            </fieldset>
            <label><span>Full name</span><input class="text-input" name="name" value="{{ old('name') }}" placeholder="e.g. Alex Santos" autocomplete="name" required></label>
            <label><span>Email address</span><input class="text-input" name="email" type="email" value="{{ old('email') }}" placeholder="name@school.edu" autocomplete="email" required></label>
            <label><span>Temporary password</span><input class="text-input" name="password" type="password" minlength="12" autocomplete="new-password" placeholder="At least 12 characters" required></label>
            <label><span>Confirm password</span><input class="text-input" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" placeholder="Enter the password again" required></label>
        </div>
    </section>
    <div class="admin-form-actions"><span>MIS can view teacher records and complete final grade approvals. Deans review change requests.</span><button class="button button-primary" type="submit">Create account <span>→</span></button></div>
</form>
