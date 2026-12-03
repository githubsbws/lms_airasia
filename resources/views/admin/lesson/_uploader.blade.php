{{--
    ช่องอัปโหลด + รายการไฟล์เดิมของไฟล์ 1 ชนิด
    ตัวแปร: $kind (video|audio|pdf|scorm|doc), $files (ไฟล์เดิม), $kinds, $lesson
--}}
@php
    $extensions = $kinds[$kind]['extensions'];
    $maxKb = (int) config("lesson.max_upload_kb.{$kind}");
    $maxLabel = $maxKb >= 1024 * 1024 ? round($maxKb / 1024 / 1024, 1).' GB' : round($maxKb / 1024).' MB';
    $single = $kind === 'scorm';
    $oldTokens = array_filter((array) old("uploads.{$kind}", []), fn ($t) => is_string($t) && preg_match('/^[A-Za-z0-9]{40}$/', $t));
    $fileService = app(\App\Services\LessonFileService::class);
@endphp

<section class="lesson-uploader mb-4" data-kind="{{ $kind }}"
         data-upload-url="{{ route('admin.lessons.uploads.store', $kind) }}"
         data-extensions='@json($extensions)'
         data-max-kb="{{ $maxKb }}"
         data-multiple="{{ $single ? 0 : 1 }}">
    <label for="upload-{{ $kind }}" class="form-label fw-semibold">{{ __('admin/lesson.upload.'.$kind) }}</label>
    <input type="file" id="upload-{{ $kind }}" class="form-control uploader-input"
           accept="{{ collect($extensions)->map(fn ($e) => '.'.$e)->implode(',') }}" @unless ($single) multiple @endunless>
    <div class="form-text">
        {{ $single ? __('admin/lesson.upload.hint_scorm') : __('admin/lesson.upload.hint_multiple') }}
        · {{ __('admin/lesson.upload.max_size', ['size' => $maxLabel]) }}
    </div>
    @error("uploads.{$kind}")<div class="text-danger small">{{ $message }}</div>@enderror
    @error("uploads.{$kind}.*")<div class="text-danger small">{{ $message }}</div>@enderror

    <ul class="list-group uploader-queue mt-2">@foreach ($oldTokens as $token)<li class="list-group-item" data-token="{{ $token }}">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark"></i>
                <span class="text-truncate flex-grow-1">{{ old("upload_names.{$token}", $token) }}</span>
                <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2" title="{{ __('admin/lesson.upload.remove') }}"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="small mt-1 status text-success">{{ __('admin/lesson.upload.done') }}</div>
        </li>@endforeach</ul>
    <div class="uploader-tokens">
        @foreach ($oldTokens as $token)
            <input type="hidden" name="uploads[{{ $kind }}][]" value="{{ $token }}" data-token="{{ $token }}">
            <input type="hidden" name="upload_names[{{ $token }}]" value="{{ old("upload_names.{$token}") }}" data-token="{{ $token }}">
        @endforeach
    </div>

    @if ($lesson->exists)
        <div class="mt-3">
            <div class="small fw-semibold mb-1">{{ __('admin/lesson.upload.existing') }}</div>
            <div class="border rounded existing-files" data-kind="{{ $kind }}">
                <div class="p-2 small text-body-secondary no-files @if ($files->isNotEmpty()) d-none @endif">{{ __('admin/lesson.upload.none') }}</div>
                @foreach ($files as $file)
                    <div class="file-row p-2" data-file-row data-file-id="{{ $file->id }}"
                         data-delete-url="{{ route('admin.lessons.files.destroy', [$kind, $file->id]) }}"
                         @if ($kind !== 'scorm') data-rename-url="{{ route('admin.lessons.files.rename', [$kind, $file->id]) }}" @endif
                         @if ($kind === 'pdf') data-slides-url="{{ route('admin.lessons.files.slides', $file->id) }}" @endif>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <i class="bi {{ ['video' => 'bi-film', 'audio' => 'bi-music-note-beamed', 'pdf' => 'bi-file-earmark-pdf', 'scorm' => 'bi-file-earmark-zip', 'doc' => 'bi-file-earmark-text'][$kind] }}"></i>
                            <strong class="file-name">{{ $file->displayName() }}</strong>
                            @if ($kind !== 'scorm')
                                <input type="text" class="form-control form-control-sm rename-input d-none" style="max-width: 320px;" maxlength="255" aria-label="{{ __('admin/lesson.upload.rename') }}">
                                @if (blank($file->file_name))
                                    <span class="not-renamed small text-danger">{{ __('admin/lesson.upload.not_renamed') }}</span>
                                @endif
                            @endif

                            @if ($kind === 'pdf')
                                <span class="badge text-bg-light slide-count">
                                    {{ $file->slides_count ? __('admin/lesson.upload.slides', ['count' => $file->slides_count]) : __('admin/lesson.upload.no_slides') }}
                                </span>
                            @elseif ($kind === 'scorm')
                                <span class="small text-body-secondary">{{ __('admin/lesson.upload.scorm_entry', ['file' => $file->file_name]) }}</span>
                            @endif

                            <span class="ms-auto d-flex gap-1">
                                @if ($kind !== 'scorm')
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-action="rename" title="{{ __('admin/lesson.upload.rename') }}"><i class="bi bi-pencil"></i></button>
                                    <a href="{{ route('admin.lessons.files.download', [$kind, $file->id]) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('admin/lesson.upload.download') }}"><i class="bi bi-download"></i></a>
                                @else
                                    <a href="{{ $fileService->url($kind, $file) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="{{ __('admin/lesson.upload.open') }}"><i class="bi bi-box-arrow-up-right"></i></a>
                                @endif
                                @if ($kind === 'pdf')
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-action="slides">{{ __('admin/lesson.upload.reconvert') }}</button>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete" title="{{ __('admin/lesson.buttons.delete') }}"><i class="bi bi-trash"></i></button>
                            </span>
                        </div>

                        @if ($kind === 'video')
                            <video class="mt-2 d-block" controls preload="metadata" src="{{ $fileService->url($kind, $file) }}"></video>
                        @elseif ($kind === 'audio')
                            <audio class="mt-2 d-block" controls preload="none" src="{{ $fileService->url($kind, $file) }}"></audio>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
