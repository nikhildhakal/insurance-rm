<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SurveyorLimitController extends Controller
{
    public function forUser($userId)
    {
        $limits = DB::table('surveyor_limits')
            ->where('user_id', $userId)
            ->join('claim_types', 'claim_types.id', '=', 'surveyor_limits.claim_type_id')
            ->select('surveyor_limits.*', 'claim_types.name', 'claim_types.display_name')
            ->get();

        return response()->json(['success' => true, 'data' => $limits]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'user_id' => 'required|integer',
            'claim_type_id' => 'required|integer',
            'limit_from' => 'required|numeric',
            'limit_to' => 'required|numeric',
        ]);

        $id = DB::table('surveyor_limits')->insertGetId(array_merge($data, ['created_at' => now(), 'updated_at' => now()]));

        $row = DB::table('surveyor_limits')->where('id', $id)->first();
        return response()->json(['success' => true, 'data' => $row], 201);
    }

    public function update(Request $r, $id)
    {
        $data = $r->validate([
            'limit_from' => 'required|numeric',
            'limit_to' => 'required|numeric',
        ]);

        DB::table('surveyor_limits')->where('id', $id)->update(array_merge($data, ['updated_at' => now()]));

        $row = DB::table('surveyor_limits')->where('id', $id)->first();
        return response()->json(['success' => true, 'data' => $row]);
    }

    public function destroy($id)
    {
        DB::table('surveyor_limits')->where('id', $id)->delete();
        return response()->json(['success' => true]);
    }
}
