<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Voyager\VoyagerBaseController;
//use App\Http\Controllers\Controller;
use App\Models\Chart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use TCG\Voyager\Facades\Voyager;

class ChartController extends VoyagerBaseController
{
    // use Crypt;
    protected $model = Chart::class;
    
    public function index(Request $request)
    {
        $user = Auth::user();
        // block if user has not permission
        if (empty($user->building->show_charts)) {
            abort(403, 'You do not have permission to view this page');
        }

        $config = [
            'title' => __('shm.page.charts'),
            'headers' => $this->model::getTranslatables(),
            'script' => "admin.chart.script",
        ];

        $slug = $this->getSlug($request);
        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();
        $isServerSide = isset($dataType->server_side) && $dataType->server_side;

        $subTitle = $user->building->locale_report_start_date ?
            __('shm.title.from_date', ['date' => $user->building->locale_report_start_date]) : '';
        // Expense Chart by Expense Category
        $data['pie']['expense']['byCategory']['title'] = __('shm.title.chart_expense_by_category');
        $data['pie']['expense']['byCategory']['sub-title'] = $subTitle;
        $data['pie']['expense']['byCategory']['data'] = Chart::getExpensePieByCategory($user->building_id);
        // Expense Chart by Income Category
        $data['pie']['expense']['byIncome']['title'] = __('shm.title.chart_expense_by_income');
        $data['pie']['expense']['byIncome']['sub-title'] = $subTitle;
        $data['pie']['expense']['byIncome']['data'] = Chart::getExpensePieByIncome($user->building_id);

        return view('admin.chart.index', compact(
            'user',
            'config',
            'data',
            'slug',
            'dataType',
            'isServerSide',
        ));
    }
}
