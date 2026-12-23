<div class="card mb-3">
    <div class="card-header">
        <label class="mb-0" for="sort">{{ __('ui.sort.title') }}</label>
    </div>
    <div class="card-body">
        <select name="sort" id="sort" class="form-control" autocomplete="off">
            @foreach (ORDER as ['key' => $key])
                <option value="{{ $key }}" @selected($key === $sort)>{{ __("ui.sort.$key") }}</option>
            @endforeach
        </select>
    </div>
</div>
