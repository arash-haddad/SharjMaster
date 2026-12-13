<script>

    const header = @json($header)

    function expandSummaryRow(data, btn)
    {
        $(btn).find('i.voyager-double-down, i.voyager-double-up').toggleClass('voyager-double-down voyager-double-up');
        var row = $(btn).closest('.data-row');
        var mobile = $(row).prop("tagName").toLowerCase() != 'tr';
        var summary = row.next('.summary');
        // first time click (ajax load)
        if (summary.length == 0) {
            summary = mobile ? 
                $('<div class="summary modal-body"><!-- div class="navbar-header">----</div --><div class="summary-detail">...</div></div>') :
                $('<tr class="summary data-table"><td style2="border-right: 8px solid #999;"></td><td class="summary-detail" colspan="' + (row.find('td').length - 1) + '">...</td></tr>');
            row.after(summary);
            summary.toggle();

            $.ajax({
                url: '{{ route('admin.expenses.expand') }}',
                type: 'GET',
                dataType:  'json',

                data: {
                    locale: @json(App::getLocale()),
                    expense_category_id: data.expense_category_id,
                },

                success: function (response) {
                    var html = mobile ?
                        '<div class="bg-warning col-xs-12">':
                        '<table class="bg-warning col-xs-12 table-bordered table-condensed"><tr class="text-info">';
                    if (!mobile) {
                        // header for table mode
                        $.each(header, function (fld, title) {
                            html += '<th>' + title + '</th>';
                        });
                    }
                    html += mobile ? '</div>' : '</tr>';
                    // show each row
                    $.each(response.data, function (idx, row) {
                        html += mobile ? '<div>' : '<tr>';
                        $.each(header, function (fld, title) {
                            html += mobile ?
                                '<div class="text-small">' + header[fld] + ': ' + row[fld] + '</div>' :
                                '<td>' + row[fld] + '</td>'
                        });
                        html += mobile ? '</div>' : '</tr>';
                    });

                    html += mobile ? '</div>' : '</table>';
                    summary.find('.summary-detail').html(html);
                }
            });
        }

        /*
        */
        summary.toggle(200);
    }

    function expandSummaryModel(data, btn)
    {
        var reload = $('#expandModal').data('id-' + data.id) != 1;
        var ajax = $('#expandModal').data('ajax');
        if (ajax && ajax.abort) {
            ajax.abort();
        }
        $('#expandModal').data('id-' + data.id, 1);
        $('#expandModal').find('.modal-title').text(data.debt_category_name);
        $('#expandModal').find('.modal-body').html('Loading...'); 

        $('#expandModal').off('show.bs.modal').on('show.bs.modal', function (event) {        
            var modal = $(this)
            var ajax = $.ajax({
                url: '{{ route('admin.expenses.expand') }}',
                type: 'GET',
                dataType:  'json',

                data: {
                    locale: @json(App::getLocale()),
                    expense_category_id: data.expense_category_id,
                },

                success: function (response) {
                    if (!response || !response.data) {
                        return;
                    }
                    var html = '';
                    $.each(response.data, function (idx, row) {
                        var debtTitle = row.debt_day == 1 ? "{{ __('shm.field.create_date') }}" : "{{ __('shm.field.debt_day') }}";
                        var debtValue = row.debt_day == 1 ? row.create_date : row.debt_day + " {{ __('shm.label.days') }}";
                        html += `
                            <div class="panel panel-default mb-1 data-row">
                                <div class="panel-heading"></div>
                                <ul class="list-group">                            
                                    <li class="list-group-item">
                                        <div class="row">
                                            <i class="col-xs-6 p-0 m-0 icon voyager-angle-{{ __('shm.css.right') }}">
                                                <span class="inline-white">{{ __('shm.field.expense_category_name') }}:</span>
                                            </i>
                                            <i class="col-xs-6 p-0 m-0">
                                                <span class="">${row.expense_category_name}</span>
                                            </i>
                                        </div>
                                        <div class="row">
                                            <i class="col-xs-6 p-0 m-0 icon voyager-angle-{{ __('shm.css.right') }}">
                                                <span class="inline-white">{{ __('shm.field.expense_fee') }}:</span>
                                            </i>
                                            <i class="col-xs-6 p-0 m-0 text-danger">
                                                <span class="">${row.expense_fee}</span>
                                            </i>
                                        </div>
                                        <div class="row">
                                            <i class="col-xs-6 p-0 m-0 icon voyager-angle-{{ __('shm.css.right') }}">
                                                <span class="inline-white">{{ __('shm.field.fund_fee') }}:</span>
                                            </i>
                                            <i class="col-xs-6 p-0 m-0 text-success">
                                                <span class="">${row.fund_fee}</span>
                                            </i>
                                        </div>
                                        <div class="row">
                                            <i class="col-xs-6 p-0 m-0 icon voyager-angle-{{ __('shm.css.right') }}">
                                                <span class="inline-white">{{ __('shm.field.expense_date') }}:</span>
                                            </i>
                                            <i class="col-xs-6 p-0 m-0">
                                                <span class="">${row.expense_date}</span>
                                            </i>
                                        </div>
                                        <div class="row">
                                            <i class="col-xs-6 p-0 m-0 icon voyager-angle-{{ __('shm.css.right') }}">
                                                <span class="inline-white">{{ __('shm.field.fund_name') }}:</span>
                                            </i>
                                            <i class="col-xs-6 p-0 m-0">
                                                <span class="">${row.fund_name}</span>
                                            </i>
                                        </div>
                                        <div class="row">
                                            <i class="col-xs-6 p-0 m-0 icon voyager-angle-{{ __('shm.css.right') }}">
                                                <span class="inline-white">{{ __('shm.field.related_to') }}:</span>
                                            </i>
                                            <i class="col-xs-6 p-0 m-0">
                                                <span class="">${row.debt_category_name}</span>
                                            </i>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        `;
                    });
                    modal.find('.modal-title').text(response.data[0].expense_category_name);
                    modal.find('.modal-body').html(html); 
                    //modal.modal('handleUpdate');                   
                }
            });
            $('#expandModal').data('ajax', ajax);
        })
    }
</script>