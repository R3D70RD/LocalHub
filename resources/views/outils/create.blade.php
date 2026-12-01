@extends('layouts.app')

@section('title', __('interface.new_tool'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="lh-page-title mb-6">{{ __('interface.new_tool') }}</h1>

        <form method="post" action="{{ route('outils.store') }}" enctype="multipart/form-data"
              class="lh-card">
            @csrf
            @include('outils._form', ['outil' => null])
        </form>
    </div>
@endsection
