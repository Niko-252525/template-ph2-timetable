<?php

namespace App\Http\Controllers;

use App\Models\TimetableEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TimetableEntryController extends Controller
{
    public function index()
    {
        $entries = TimetableEntry::orderBy('day')
            ->orderBy('period')
            ->get();

        return view('entries.index', ['entries' => $entries]);
    }

    public function create()
    {
        return view('entries.create');
    }

    public function store(Request $request)
    {
        // ① 形式のチェック（空・整数でない・範囲外）
        $validator = Validator::make($request->all(), [
            'title'  => ['required'],
            'day'    => ['required', 'integer', 'between:1,5'],
            'period' => ['required', 'integer', 'between:1,6'],
        ], [
            'title.required'  => '授業名を入力してください',
            'day.required'    => '曜日は1〜5で入力してください',
            'day.integer'     => '曜日は1〜5で入力してください',
            'day.between'     => '曜日は1〜5で入力してください',
            'period.required' => '時限は1〜6で入力してください',
            'period.integer'  => '時限は1〜6で入力してください',
            'period.between'  => '時限は1〜6で入力してください',
        ]);

        // ② 形式がOKなら、同じ曜日・時限の授業がないかチェック
        $validator->after(function ($validator) use ($request) {
            if ($validator->errors()->has('day') || $validator->errors()->has('period')) {
                return;
            }

            $exists = TimetableEntry::where('day', $request->input('day'))
                ->where('period', $request->input('period'))
                ->exists();

            if ($exists) {
                $validator->errors()->add('day', 'その曜日・時限にはすでに授業が登録されています');
            }
        });

        // ③ だめなら登録フォームへ戻す
        if ($validator->fails()) {
            return redirect('/entries/create')
                ->withErrors($validator)
                ->withInput();
        }

        // ④ 問題なければ保存して一覧へ
        TimetableEntry::create($request->only(['day', 'period', 'title', 'room']));

        return redirect('/entries');
    }

    public function edit($id)
    {
        $entry = TimetableEntry::findOrFail($id);

        return view('entries.edit', ['entry' => $entry]);
    }

    public function update(Request $request, $id)
    {
        $entry = TimetableEntry::findOrFail($id);

        // 編集画面では曜日・時限は変更できないので、授業名だけチェックする
        $validator = Validator::make($request->all(), [
            'title' => ['required'],
        ], [
            'title.required' => '授業名を入力してください',
        ]);

        if ($validator->fails()) {
            return redirect('/entries/' . $entry->id . '/edit')
                ->withErrors($validator)
                ->withInput();
        }

        $entry->update($request->only(['title', 'room']));

        return redirect('/entries');
    }

    public function destroy($id)
    {
        $entry = TimetableEntry::findOrFail($id);
        $entry->delete();

        return redirect('/entries');
    }
}
