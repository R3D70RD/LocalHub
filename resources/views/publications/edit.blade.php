@extends('layouts.app')

@section('title', __('interface.edit'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="lh-page-title mb-6">{{ __('interface.edit') }}</h1>

        @if ($publication->medias->isNotEmpty())
            <section class="lh-card mb-6">
                <h2 class="lh-section-title text-sm">{{ __('interface.existing_images') }}</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    @foreach ($publication->medias as $media)
                        <div class="relative">
                            <img src="{{ $media->url() }}" alt="{{ $publication->titre }}"
                                 class="h-32 w-full rounded-lg object-cover">
                            <form method="post" action="{{ route('medias.destroy', $media) }}"
                                  class="absolute right-2 top-2"
                                  onsubmit="return confirm('{{ __('interface.delete_image') }} ?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="lh-btn lh-btn-secondary lh-btn-sm shadow">
                                    {{ __('interface.delete_image') }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <form method="post" action="{{ route('publications.update', $publication) }}" enctype="multipart/form-data"
              class="lh-card">
            @csrf
            @method('PUT')
            @include('publications._form', ['publication' => $publication])
        </form>
    </div>
@endsection
