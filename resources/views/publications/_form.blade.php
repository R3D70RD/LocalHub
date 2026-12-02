@php
    use App\Models\Category;

    $inputClass = 'lh-input';
    $labelClass = 'mb-1 block text-sm font-medium text-slate-700';
    $errorClass = 'mt-1 text-sm text-rose-600';

    $categories = Category::query()->where('actif', true)->orderBy('nom')->get();
    $currentCategorie = old('id_categorie', $publication?->id_categorie);
@endphp

<div class="space-y-5">
    <div>
        <label for="titre" class="{{ $labelClass }}">{{ __('interface.title') }}</label>
        <input id="titre" name="titre" value="{{ old('titre', $publication?->titre) }}" class="{{ $inputClass }}">
        @error('titre') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="description" class="{{ $labelClass }}">{{ __('interface.content') }}</label>
        <textarea id="description" name="description" rows="6" class="{{ $inputClass }}">{{ old('description', $publication?->description) }}</textarea>
        @error('description') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="prix" class="{{ $labelClass }}">{{ __('interface.price') }}</label>
            <input id="prix" name="prix" type="number" step="0.01" value="{{ old('prix', $publication?->prix) }}" class="{{ $inputClass }}">
            @error('prix') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="id_categorie" class="{{ $labelClass }}">{{ __('interface.category') }}</label>
            <select id="id_categorie" name="id_categorie" class="{{ $inputClass }}">
                <option value="">{{ __('interface.no_category') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id_categorie }}" @selected((int) $currentCategorie === $category->id_categorie)>
                        {{ $category->nom }}
                    </option>
                @endforeach
            </select>
            @error('id_categorie') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="portee" class="{{ $labelClass }}">{{ __('interface.scope_label') }}</label>
            <select id="portee" name="portee" class="{{ $inputClass }}">
                <option value="quartier" @selected(old('portee', $publication?->portee?->value ?? 'quartier') === 'quartier')>{{ __('interface.scope_quartier') }}</option>
                <option value="ville" @selected(old('portee', $publication?->portee?->value ?? 'quartier') === 'ville')>{{ __('interface.scope_ville') }}</option>
                <option value="pays" @selected(old('portee', $publication?->portee?->value ?? 'quartier') === 'pays')>{{ __('interface.scope_pays') }}</option>
            </select>
            @error('portee') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>

        <div class="min-w-0">
            <label for="date_heure" class="{{ $labelClass }}">{{ __('interface.date_time_optional') }}</label>
            <div class="lh-datetime">
                <span class="lh-datetime-icon" aria-hidden="true">📅</span>
                <input id="date_heure" name="date_heure" type="datetime-local"
                       value="{{ old('date_heure', $publication?->date_heure?->format('Y-m-d\TH:i')) }}">
            </div>
            @error('date_heure') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="images" class="{{ $labelClass }}">{{ __('interface.images') }}</label>
            <input id="images" name="images[]" type="file" multiple
                   accept="image/jpeg,image/png,image/webp"
                   class="lh-file block">
            @error('images') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            @error('images.*') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex items-center gap-3 pt-2">
        <button type="submit"
                class="lh-btn">
            {{ __('interface.save') }}
        </button>
        <a href="{{ route('publications.index') }}"
           class="text-sm lh-muted hover:text-slate-900">
            {{ __('interface.cancel') }}
        </a>
    </div>
</div>
