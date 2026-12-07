<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class CashReceiptController {
    public function show(Request $request, int $id) {
        abort_unless($request->user()->role==='admin',403);
        $name=DB::table('cash_requests')->where('id',$id)->value('receipt_path');
        if(!$name)abort(404);
        if($name!==basename((string)$name) || !preg_match('/^[a-zA-Z0-9_.-]{5,130}$/',$name))abort(404);
        $file=storage_path('app/private/bingo-receipts/'.$name);
        abort_unless(is_file($file),404);
        return response()->download($file,null,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
