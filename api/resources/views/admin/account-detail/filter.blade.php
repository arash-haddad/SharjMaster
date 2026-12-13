<div id="search-input">
    <div class="input-group col-md-12">
        <label class="col-2">
            {{ __('shm.filter.from') }}:
        </label>
        <div class="bordered">
            <input type="text" class="form-control" name="startDate" value="{{ Request::get('startDate') }}">
        </div>
        <label class="col-2">
            {{ __('shm.filter.to') }}:
        </label>
        <div class="">
            <input type="text" class="form-control" name="endDate" value="{{ Request::get('endDate') }}">
        </div>

        <button class="btn btn-info btn-lg" type="submit">
            <i class="voyager-search"></i>
        </button>
    </div>
</div>