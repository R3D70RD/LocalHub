@extends('layouts.app')

@section('title', __('interface.new_publication'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="lh-page-title mb-6">{{ __('interface.new_publication') }}</h1>

        <form method="post" action="{{ route('publications.store') }}" enctype="multipart/form-data"
              class="lh-card">
            @csrf
            @include('publications._form', ['publication' => null])
        </form>
    </div>
@endsection
