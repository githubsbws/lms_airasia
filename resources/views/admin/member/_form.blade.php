{{--
    MB-03 ฟอร์มเพิ่มสมาชิก / MB-10 ฟอร์มแก้ไขสมาชิก
    $member = null (เพิ่ม) หรือแถวจาก MemberQuery::find() (แก้ไข)
    $options[kind] = null → ไม่มีตารางนั้นในฐานข้อมูล ซ่อนช่อง
--}}
@php
    $editing = $member !== null;
    $value = fn (string $field, mixed $default = null) => old($field, $editing ? ($member->{$field} ?? $default) : $default);
    $emailValue = old('email', $editing ? (filled($member->email ?? null) ? $member->email : ($member->username ?? '')) : '');
    $orgFields = ['division' => 'division_id', 'department' => 'department_id', 'station' => 'station_id'];
    $invalid = fn (string $field) => $errors->has($field) ? ' is-invalid' : '';
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>{{ __('admin/member.form.error_summary') }}</strong>
        <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="member-form">
    <fieldset>
        <legend>{{ __('admin/member.form.section_account') }}</legend>
        <div class="row g-3">
            <div class="col-md-8">
                <label for="email" class="form-label">{{ __('admin/member.attributes.email') }} <span class="text-danger">*</span></label>
                <input type="email" id="email" name="email" value="{{ $emailValue }}" maxlength="128" required autocomplete="off"
                       class="form-control{{ $invalid('email') }}" placeholder="{{ __('admin/member.form.email_placeholder') }}">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">
                    {{ $editing ? __('admin/member.form.email_help_edit') : __('admin/member.form.email_help_create') }}
                </div>
            </div>

            @if ($editing)
                <div class="col-md-6">
                    <label for="new_password" class="form-label">{{ __('admin/member.attributes.new_password') }}</label>
                    <input type="password" id="new_password" name="new_password" maxlength="128" autocomplete="new-password"
                           class="form-control{{ $invalid('new_password') }}" placeholder="{{ __('admin/member.form.password_placeholder') }}">
                    @error('new_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">{{ __('admin/member.form.password_help') }}</div>
                </div>
                <div class="col-md-6">
                    <label for="new_password_confirmation" class="form-label">{{ __('admin/member.attributes.new_password_confirmation') }}</label>
                    <input type="password" id="new_password_confirmation" name="new_password_confirmation" maxlength="128" autocomplete="new-password"
                           class="form-control">
                </div>

                <div class="col-md-6">
                    <label for="status" class="form-label">{{ __('admin/member.attributes.status') }}</label>
                    <select id="status" name="status" class="form-select{{ $invalid('status') }}" @disabled($isSelf)>
                        @foreach (\App\Services\Member\MemberOptions::statuses() as $key => $label)
                            <option value="{{ $key }}" @selected((string) $value('status', 1) === (string) $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if ($isSelf)<input type="hidden" name="status" value="{{ (int) $member->status }}">@endif
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">{{ $isSelf ? __('admin/member.form.self_locked') : __('admin/member.form.status_help') }}</div>
                </div>
                <div class="col-md-6">
                    <label for="superuser" class="form-label">{{ __('admin/member.attributes.superuser') }}</label>
                    <select id="superuser" name="superuser" class="form-select{{ $invalid('superuser') }}" @disabled($isSelf)>
                        @foreach (\App\Services\Member\MemberOptions::roles() as $key => $label)
                            <option value="{{ $key }}" @selected((string) $value('superuser', 0) === (string) $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if ($isSelf)<input type="hidden" name="superuser" value="{{ (int) $member->superuser }}">@endif
                    @error('superuser')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @else
                <div class="col-12">
                    <div class="alert alert-info mb-0 py-2">
                        <i class="bi bi-info-circle"></i> {{ __('admin/member.form.initial_password_note') }}
                    </div>
                </div>
            @endif
        </div>
    </fieldset>

    <fieldset>
        <legend>{{ __('admin/member.form.section_personal') }}</legend>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="type_iden" class="form-label">{{ __('admin/member.attributes.type_iden') }} <span class="text-danger">*</span></label>
                <select id="type_iden" name="type_iden" class="form-select{{ $invalid('type_iden') }}" required>
                    @foreach (\App\Services\Member\MemberOptions::idTypes() as $key => $label)
                        <option value="{{ $key }}" @selected((string) $value('type_iden', 1) === (string) $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type_iden')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-8">
                <label for="identification" class="form-label">{{ __('admin/member.attributes.identification') }} <span class="text-danger">*</span></label>
                <input type="text" id="identification" name="identification" value="{{ $value('identification', '') }}" maxlength="50" required autocomplete="off"
                       class="form-control{{ $invalid('identification') }}" placeholder="{{ __('admin/member.form.identification_placeholder') }}">
                @error('identification')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            @if ($options['title'] !== null)
                <div class="col-md-4">
                    <label for="title_id" class="form-label">{{ __('admin/member.attributes.title_id') }}</label>
                    <select id="title_id" name="title_id" class="form-select{{ $invalid('title_id') }}">
                        <option value="">{{ __('admin/member.form.choose_title') }}</option>
                        @foreach ($options['title'] as $key => $label)
                            <option value="{{ $key }}" @selected((string) $value('title_id', '') === (string) $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('title_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endif
            <div class="col-md-4">
                <label for="firstname" class="form-label">{{ __('admin/member.attributes.firstname') }} <span class="text-danger">*</span></label>
                <input type="text" id="firstname" name="firstname" value="{{ $value('firstname', '') }}" maxlength="50" required
                       class="form-control{{ $invalid('firstname') }}">
                @error('firstname')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="lastname" class="form-label">{{ __('admin/member.attributes.lastname') }} <span class="text-danger">*</span></label>
                <input type="text" id="lastname" name="lastname" value="{{ $value('lastname', '') }}" maxlength="50" required
                       class="form-control{{ $invalid('lastname') }}">
                @error('lastname')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="tel" class="form-label">{{ __('admin/member.attributes.tel') }}</label>
                <input type="text" id="tel" name="tel" value="{{ $value('tel', '') }}" maxlength="255"
                       class="form-control{{ $invalid('tel') }}">
                @error('tel')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </fieldset>

    @if (collect($orgFields)->keys()->contains(fn ($kind) => $options[$kind] !== null))
        <fieldset>
            <legend>{{ __('admin/member.form.section_org') }}</legend>
            @if ($ldapEnabled)
                <div class="alert alert-secondary py-2"><i class="bi bi-diagram-3"></i> {{ __('admin/member.form.ldap_note') }}</div>
            @endif
            <div class="row g-3">
                @foreach ($orgFields as $kind => $field)
                    @continue($options[$kind] === null)
                    <div class="col-md-4">
                        <label for="{{ $field }}" class="form-label">{{ __('admin/member.attributes.'.$field) }}</label>
                        <select id="{{ $field }}" name="{{ $field }}" class="form-select{{ $invalid($field) }}"
                                data-searchable data-no-results="{{ __('admin/member.form.no_results') }}">
                            <option value="">{{ __('admin/member.form.choose_'.$kind) }}</option>
                            @foreach ($options[$kind] as $key => $label)
                                <option value="{{ $key }}" @selected((string) $value($field, '') === (string) $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </div>
        </fieldset>
    @endif
</div>
