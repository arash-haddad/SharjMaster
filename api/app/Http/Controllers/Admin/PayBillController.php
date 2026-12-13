<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Voyager\VoyagerBaseController;
use App\Models\PayBill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use TCG\Voyager\Facades\Voyager;

class PayBillController extends VoyagerBaseController
{
    protected $model = PayBill::class;

    public function index(Request $request)
    {
        $user = Auth::user();
        $config = [
            'title' => __('shm.page.pay-bill'),
            'headers' => $this->model::getTranslatables(),
        ];

        $header = [];//$this->getHeader();
        $list = [];
        $slug = $this->getSlug($request);
        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();
        $isServerSide = isset($dataType->server_side) && $dataType->server_side;
        $showCheckboxColumn = false;

        return view('admin.pay-bill.main', compact(
            'user',
            'config',
            'list',
            'header',
            'slug',
            'dataType',
            'isServerSide',
            'showCheckboxColumn'
        ));
    }
}