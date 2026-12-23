<div class="card mt-3">
    <div class="card-header">
      {{ __('ui.sort.title') }}
    </div>
    <div class="card-body">
        <div class="pb-2">
            <label class="control-label" for="sort">{{ __('ui.sort.year') }}</label>
            <select style="width: 100%" name="sort" id="sort" class="form-control form-control-chosen form-control-filter" autocomplete="off">
                <option value="">Tap to sort</option>
                @foreach (['year_new', 'year_old'] as $yearSort)
                <option value="{{ $yearSort }}" @selected($yearSort === $sort)>{{ __("ui.sort.$yearSort") }}</option>
                @endforeach
            </select>
            @unless (in_array($sort, ['added_new', 'year_new', 'year_old']))
            <input type="hidden" name="sort" id="linked-sort" value="{{ $sort }}">
            @endunless
        </div>
    </div>
</div>
