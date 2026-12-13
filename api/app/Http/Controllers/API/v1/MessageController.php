<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Traits\DB as DBTrait;
use App\Traits\Crypt;
use App\Traits\Helper;
use Throwable;

class MessageController extends Controller
{
    use Crypt, Helper, DBTrait;

    ### index
    public function index(Request $request)
    {
        $user = authUser();

        $messageList = Message::where('users.building_id', $user->building_id)
            ->select('messages.*', 'name')
            // ->withAttributes()
            ->join('users', 'users.id', 'messages.user_id')
            ->orderBy('messages.created_at', 'desc')
            ->paginate(50);
        
        return response()->json([
            'status' => 'ok',
            'data' => $messageList,
            'message' => '',
        ]);
    }

    ### create
    public function create(Request $request)
    {
        $user = authUser();

        $msg = new Message;
        $msg->id = null;
        $msg->user_id = $user->id;
        $msg->thread_code = rand(0, PHP_INT_MAX);
        $msg->message_title = $request->title;
        $msg->message_body = $request->body;
        $msg->message_priority = $request->priority ?? 'normal';
        $msg->save();

        return response()->json([
            'status' => 'ok',
            'message' => 'اطلاعیه جدید با موفقیت ثبت شد',
        ]);
    }

    ### update
    public function update(Request $request)
    {
        $user = authUser();

        $msg = Message::find($request->id);
        if (empty($msg)) {
            return response()->json([
                'status' => 'error',
                'message' => 'پیام شما پیدا نشد',
            ], 404);
        }
        $edit = [];
        
        if ($msg->message_title != $request->title) {
            $edit['title'] = $msg->message_title;
            $msg->message_title = $request->title;
        }
        if ($msg->message_body != $request->body) {
            $edit['body'] = $msg->message_body;
            $msg->message_body = $request->body;
        }
        if ($request->priority && $msg->message_priority != $request->priority) {
            $edit['priority'] = $msg->message_priority;
            $msg->message_priority = $request->priority;
        }
        if ($edit) {
            $edit['edit_date'] = date('Y-m-d H:i:s');
            $editHistory = $msg->edit_history ?? [];
            array_push($editHistory, $edit);
            $msg->edit_history = $editHistory;
        }

        $msg->save();

        return response()->json([
            'status' => 'ok',
            'message' => '',
        ]);
    }

    ### delete
    public function delete(Request $request)
    {
        $user = authUser();
        $msgId = $request->id;

        try {
            Message::where('id', $request->id)
                ->where('user_id', $user->id)
                ->delete();
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'پیام شما پیدا نشد',
            ], 404);
        }

        return response()->json([
            'status' => 'ok',
            'message' => '',
        ]);
    }
}
