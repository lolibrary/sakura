<div class="card mt-3">
    <div class="card-header">
        <label class="mb-0" for="sort">{{ __('ui.sort.title') }}</label>
    </div>
    <div class="card-body">
        <div class="pb-2">
            <select style="width: 100%" name="sort" id="sort" class="form-control form-control-filter" autocomplete="off">
                @foreach (ORDER as ['key' => $key])
                <option value="{{ $key }}" @selected($key === $sort)>{{ __("ui.sort.$key") }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
