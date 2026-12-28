<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\PortRequest;
use App\Models\User;
use App\Models\Port;
use App\Models\Portitem;
use App\Models\Portitemimg;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use setasign\Fpdi\Fpdi;

class PortController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // ポートフォリオ一覧画面処理

        // ↓リンクエラーが起きていないかを真偽判定しています。
        if (!view()->exists('port.index')) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "1");
        }

        try {
            $ports = Port::all();

            // ↓ポートフォリオ一覧画面
            return view("port.index", compact("ports"));
            // 原因不明エラーが起きた時
        } catch (Exception $e) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "2");
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(PortRequest $request)
    {
        // ポートフォリオ作成画面処理

        // ↓リンクエラーが起きていないかを真偽判定しています。
        if (!view()->exists('port.create')) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "1");
        }

        try {

            $id = $request->query('id');
            
            // ↓idがNULLなのかを真偽判定しています。
            if ($id == NULL) {
                $port = NULL;
                $portitems = collect();
                $portitemimgs = collect();
            } else {
                $port = Port::findOrFail($id);
                $portitems = Portitem::all();
                $portitemimgs = Portitemimg::all();
            }

            // ↓ポートフォリオ作成画面
            return view("port.create", compact("port", "portitems", "portitemimgs"));

            
            // 原因不明エラーが起きた時
        } catch (Exception $e) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "2");
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PortRequest $request)
    {
        $id = $request->query('id');

        // 入力項目をのカウント処理
        $itemcount = count($request->input('itemname', []));

        // ↓idがNULLではないのかを真偽判定しています。
        if ($id != NULL) {
            // ↓背景色が入力されていないのと、背景画像に画像がないのかを真偽判定しています。
            if ($request->input("back1") == "#000000" && !$request->hasFile("back2")) {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.create", ['id' => $id])
                ->with('portcrateerror', "背景色または背景画像どちらかを入力してください。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            
            // ↓ 背景色が入力されているのと、背景画像に画像があるのかを真偽判定しています。
            } else if ($request->input("back1") != "#000000" && $request->hasFile("back2")) {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.create", ['id' => $id])
                ->with('portcrateerror', "背景色または背景画像どちらかを入力してください。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            }
        } else {
            // ↓背景色が入力されていないのと、背景画像に画像がないのかを真偽判定しています。
            if ($request->input("back1") == "#000000" && !$request->hasFile("back2")) {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.create")
                ->with('portcrateerror', "背景色または背景画像どちらかを入力してください。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            
            // ↓ 背景色が入力されているのと、背景画像に画像があるのかを真偽判定しています。
            } else if ($request->input("back1") != "#000000" && $request->hasFile("back2")) {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.create")
                ->with('portcrateerror', "背景色または背景画像どちらかを入力してください。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            }
        }

        // ↓idがNULLではないのかを真偽判定しています。
        if ($id != NULL) {
            // ↓createがsaveなのかを真偽判定しています。
            if ($request->input("create") == "save") {
                // 途中保存したものを途中保存処理

                $port = Port::findOrFail($id);

                $port->user_id = Auth::user()->id;
                $port->titlename = $request->input("title");
                $port->titlenamesize = $request->input("titlesize");
                $port->titlenamecolor = $request->input("titlecolor");

                // ↓背景画像ではなく、背景色が選択されているのかを真偽判定しています。
                if ($request->input("back1") != "#000000" && !$request->hasFile("back2")) {
                    $port->backgroundcolor = $request->input("back1");
                // ↓背景色ではなく、背景画像が選択されているのかを真偽判定しています。
                } else if ($request->input("back1") == "#000000" && $request->hasFile("back2")) {
                    
                    $path = $request->file("back2")->store('image', 'public');
                    $port->backgroundcolor = 'storage/' . $path;
                }

                $port->middle = "save";

                $port->created_at = Carbon::now('Asia/Tokyo');
                $port->updated_at = Carbon::now('Asia/Tokyo');

                // ↓ポートフォリオ名テーブルに更新ができたのかを真偽判定しています。
                if ($port->save()) {

                    $itemcount = count($request->input('itemname', []));

                    $portitems = Portitem::where('port_id', $port->id)->get()->values();

                    for($i = 0;  $i < $itemcount; $i++) {
                        // ↓i番目に対応する項目IDがあるのかを真偽判定しています。
                        if (isset($portitems[$i])) {
                            // 項目更新処理
                            $portitem = $portitems[$i];
                        } else {
                            // 項目登録処理
                            $portitem = new Portitem();
                            $portitem->port_id = $port->id;
                            $portitem->created_at = Carbon::now('Asia/Tokyo');
                        }
                        
                        $portitem->itemname = $request->input("itemname.$i");
                        $portitem->itemfontsize = $request->input("itemfontsize.$i");
                        $portitem->itemfontcolor = $request->input("itemfontcolor.$i");
                        $portitem->contentname = $request->input("contentname.$i");
                        $portitem->contentsize = $request->input("contentsize.$i");
                        $portitem->contentcolor = $request->input("contentcolor.$i");

                        $portitem->created_at = Carbon::now('Asia/Tokyo');
                        $portitem->updated_at = Carbon::now('Asia/Tokyo');

                        // ↓ポートフォリオ項目テーブルに更新ができたのかを真偽判定しています。
                        if ($portitem->save()) {

                            $portitemimgs = Portitemimg::where('port_id', $port->id)
                                                        ->where('portitem_id', $portitem->id)
                                                        ->get();

                            foreach ($portitemimgs as $portitemimg) {
                                // ↓画像が削除するが選択されているのかを真偽判定しています。
                                if ($request->input("imageselect.{$portitemimg->id}") === "delete") {
                                    $deletepath = Str::replaceFirst('storage/', '', ltrim($portitemimg->image_name, '/'));
                                    
                                    // ↓画像フォルダーに画像ファイルがあるのかを真偽判定しています。
                                    if (Storage::disk('public')->exists($deletepath)) {
                                        // ↓画像削除
                                        Storage::disk('public')->delete($deletepath);
                                    }

                                    $portitemimg->delete();
                                }
                            }

                            // ↓項目画像に画像があるのかを真偽判定しています。
                            if ($request->hasFile("image.$i")) {
                                $files = $request->file("image.$i");

                                if (!is_array($files)) {
                                    $files = [$files];
                                }

                                foreach ($files as $img) {
                                    $portitemimg = new portitemimg;

                                    $portitemimg->port_id = $portitem->port_id;
                                    $portitemimg->portitem_id = $portitem->id;;

                                    $path = $img->store('image', 'public');
                                    $portitemimg->image_name = 'storage/' . $path;

                                    $portitemimg->created_at = Carbon::now('Asia/Tokyo');
                                    $portitemimg->updated_at = Carbon::now('Asia/Tokyo');

                                    // ↓ポートフォリオ項目画像テーブルに登録ができたのかを真偽判定しています。
                                    if ($portitemimg->save()) {

                                    } else {
                                        // ↓ポートフォリオ作成画面
                                        return redirect()->route("ports.create", ['id' => $port->id])
                                        ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                                        ->with('itemcount', "{$itemcount}")
                                        ->withInput();
                                    }
                                }
                            }
                        } else {
                            // ↓ポートフォリオ作成画面
                            return redirect()->route("ports.create", ['id' => $port->id])
                            ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                            ->with('itemcount', "{$itemcount}")
                            ->withInput();
                        }
 
                    }

                    $portitems = Portitem::where('port_id', $port->id)->get()->values();

                    foreach ($portitems as $index => $portitem) {
                        // ↓項目削除が選択されているのかを真偽判定しています。
                        if ($request->input("itemselect.{$index}") === "delete") {
                            $portitemimgs = Portitemimg::where('port_id', $port->id)
                                                        ->where('portitem_id', $portitem->id)
                                                        ->get();

                            foreach ($portitemimgs as $portitemimg) {
                                
                                $deletepath = Str::replaceFirst('storage/', '', ltrim($portitemimg->image_name, '/'));
                                
                                // ↓画像フォルダーに画像ファイルがあるのかを真偽判定しています。
                                if (Storage::disk('public')->exists($deletepath)) {
                                    // ↓画像削除
                                    Storage::disk('public')->delete($deletepath);
                                }
                                $portitemimg->delete();
                            }
                            $portitem->delete();
                        }
                    }

                } else {
                    // ↓ポートフォリオ作成画面
                    return redirect()->route("ports.create", ['id' => $port->id])
                    ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                    ->with('itemcount', "{$itemcount}")
                    ->withInput();
                }

                $port = Port::findOrFail($id);
                $portitems = Portitem::all();
                $portitemimgs = Portitemimg::all();

                $sotre = session("save");

                // ↓ポートフォリオ作成画面
                return view("port.create", compact("port", "portitems", "portitemimgs"));

            // ↓createがNULLなのかを真偽判定しています。
            } else if ($request->input("create") == "NULL") {
                // 途中保存したものを作成処理

                $port = Port::findOrFail($id);

                $port->user_id = Auth::user()->id;
                $port->titlename = $request->input("title");
                $port->titlenamesize = $request->input("titlesize");
                $port->titlenamecolor = $request->input("titlecolor");

                // ↓背景画像ではなく、背景色が選択されているのかを真偽判定しています。
                if ($request->input("back1") != "#000000" && !$request->hasFile("back2")) {
                    $port->backgroundcolor = $request->input("back1");
                // ↓背景色ではなく、背景画像が選択されているのかを真偽判定しています。
                } else if ($request->input("back1") == "#000000" && $request->hasFile("back2")) {
                    
                    $path = $request->file("back2")->store('image', 'public');
                    $port->backgroundcolor = 'storage/' . $path;
                }

                $port->middle = NULL;

                $port->created_at = Carbon::now('Asia/Tokyo');
                $port->updated_at = Carbon::now('Asia/Tokyo');

                $portitems = Portitem::where('port_id', $port->id)->get()->values();

                $count1 = 0;
                
                foreach ($portitems as $index => $portitem) {
                    $count1++;
                    if ($request->input("itemselect.{$index}") === "delete") {
                        $count1--;
                    }
                }

                if ($count1 <= 0) {
                    // ↓ポートフォリオ作成画面
                    return redirect()->route("ports.create", ['id' => $port->id])
                    ->with('portcrateerror', "項目が一つもなく作成をしようとしています。")
                    ->withInput();
                }


                // ↓ポートフォリオ名テーブルに更新ができたのかを真偽判定しています。
                if ($port->save()) {

                    $itemcount = count($request->input('itemname', []));

                    $portitems = Portitem::where('port_id', $port->id)->get()->values();

                    for($i = 0;  $i < $itemcount; $i++) {
                        // ↓i番目に対応する項目IDがあるのかを真偽判定しています。
                        if (isset($portitems[$i])) {
                            // 項目更新処理
                            $portitem = $portitems[$i];
                        } else {
                            // 項目登録処理
                            $portitem = new Portitem();
                            $portitem->port_id = $port->id;
                            $portitem->created_at = Carbon::now('Asia/Tokyo');
                        }
                        
                        $portitem->itemname = $request->input("itemname.$i");
                        $portitem->itemfontsize = $request->input("itemfontsize.$i");
                        $portitem->itemfontcolor = $request->input("itemfontcolor.$i");
                        $portitem->contentname = $request->input("contentname.$i");
                        $portitem->contentsize = $request->input("contentsize.$i");
                        $portitem->contentcolor = $request->input("contentcolor.$i");

                        $portitem->created_at = Carbon::now('Asia/Tokyo');
                        $portitem->updated_at = Carbon::now('Asia/Tokyo');

                        // ↓ポートフォリオ項目テーブルに更新ができたのかを真偽判定しています。
                        if ($portitem->save()) {

                            $portitemimgs = Portitemimg::where('port_id', $port->id)
                                            ->where('portitem_id', $portitem->id)
                                            ->get();

                            foreach ($portitemimgs as $portitemimg) {
                                // ↓画像が削除するが選択されているのかを真偽判定しています。
                                if ($request->input("imageselect.{$portitemimg->id}") === "delete") {
                                    $deletepath = Str::replaceFirst('storage/', '', ltrim($portitemimg->image_name, '/'));
                                    
                                    // ↓画像フォルダーに画像ファイルがあるのかを真偽判定しています。
                                    if (Storage::disk('public')->exists($deletepath)) {
                                        // ↓画像削除
                                        Storage::disk('public')->delete($deletepath);
                                    }

                                    $portitemimg->delete();
                                }
                            }

                            // ↓項目画像に画像があるのかを真偽判定しています。
                            if ($request->hasFile("image.$i")) {
                                $files = $request->file("image.$i");

                                if (!is_array($files)) {
                                    $files = [$files];
                                }

                                foreach ($files as $img) {
                                    $portitemimg = new portitemimg;

                                    $portitemimg->port_id = $portitem->port_id;
                                    $portitemimg->portitem_id = $portitem->id;;

                                    $path = $img->store('image', 'public');
                                    $portitemimg->image_name = 'storage/' . $path;

                                    $portitemimg->created_at = Carbon::now('Asia/Tokyo');
                                    $portitemimg->updated_at = Carbon::now('Asia/Tokyo');

                                    // ↓ポートフォリオ項目画像テーブルに登録ができたのかを真偽判定しています。
                                    if ($portitemimg->save()) {

                                    } else {
                                        // ↓ポートフォリオ作成画面
                                        return redirect()->route("ports.create", ['id' => $port->id])
                                        ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                                        ->with('itemcount', "{$itemcount}")
                                        ->withInput();
                                    }
                                }
                            }
                        } else {
                            // ↓ポートフォリオ作成画面
                            return redirect()->route("ports.create", ['id' => $port->id])
                            ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                            ->with('itemcount', "{$itemcount}")
                            ->withInput();
                        }
                    }

                    $portitems = Portitem::where('port_id', $port->id)->get()->values();

                    foreach ($portitems as $index => $portitem) {
                        // ↓項目削除が選択されているのかを真偽判定しています。
                        if ($request->input("itemselect.{$index}") === "delete") {
                            $portitemimgs = Portitemimg::where('port_id', $port->id)
                                            ->where('portitem_id', $portitem->id)
                                            ->get()->values();

                            foreach ($portitemimgs as $portitemimg) {
                                
                                $deletepath = Str::replaceFirst('storage/', '', ltrim($portitemimg->image_name, '/'));
                                
                                // ↓画像フォルダーに画像ファイルがあるのかを真偽判定しています。
                                if (Storage::disk('public')->exists($deletepath)) {
                                    // ↓画像削除
                                    Storage::disk('public')->delete($deletepath);
                                }

                                $portitemimg->delete(); 
                            }
                            $portitem->delete();
                        }
                    }

                } else {
                    // ↓ポートフォリオ作成画面
                    return redirect()->route("ports.create", ['id' => $port->id])
                    ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                    ->with('itemcount', "{$itemcount}")
                    ->withInput();
                }

                $ports = Port::all();
                $sotre = session(NULL);

                // ↓ポートフォリオ一覧画面
                return view("port.index", compact("ports"));
            }

        } else {
            // ポートフォリオ作成処理

            $title = $request->input("title");
            $titlesize = $request->input("titlesize");
            $titlecolor = $request->input("titlecolor");
            $back1 = $request->input("back1");
            $create = $request->input("create");

            $port = new port;

            $port->user_id = Auth::user()->id;
            $port->titlename = $title;
            $port->titlenamesize = $titlesize;
            $port->titlenamecolor = $titlecolor;

            // ↓背景画像ではなく、背景色が選択されているのかを真偽判定しています。
            if ($request->input("back1") != "#000000" && !$request->hasFile("back2")) {
                $port->backgroundcolor = $back1;
            // ↓背景色ではなく、背景画像が選択されているのかを真偽判定しています。
            } else if ($request->input("back1") == "#000000" && $request->hasFile("back2")) {
                
                $path = $request->file("back2")->store('image', 'public');
                $port->backgroundcolor = 'storage/' . $path;
            }

            // ↓createがcreateなのかを真偽判定しています。
            if ($create == "NULL") {
                $port->middle = NULL;
            // ↓createがsaveなのかを真偽判定しています。
            } else if ($create == "save") {
                $port->middle = "save";
            }

            $port->created_at = Carbon::now('Asia/Tokyo');
            $port->updated_at = Carbon::now('Asia/Tokyo');

            // ↓ポートフォリオ名テーブルに登録ができたのかを真偽判定しています。
            if ($port->save()) {
                
            } else {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.create")
                ->with('portcrateerror', "ポートフォリオ登録に失敗しました。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            }

            $itemcount = count($request->input('itemname', []));

            for($i = 0; $i < $itemcount; $i++) {

                $portitem = new portitem;
                $portitem->port_id = Port::latest()->value("id");
                $portitem->itemname = $request->input("itemname.$i");
                $portitem->itemfontsize = $request->input("itemfontsize.$i");
                $portitem->itemfontcolor = $request->input("itemfontcolor.$i");
                $portitem->contentname = $request->input("contentname.$i");
                $portitem->contentsize = $request->input("contentsize.$i");
                $portitem->contentcolor = $request->input("contentcolor.$i");

                $portitem->created_at = Carbon::now('Asia/Tokyo');
                $portitem->updated_at = Carbon::now('Asia/Tokyo');

                // ↓ポートフォリオ項目テーブルに登録ができたのかを真偽判定しています。
                if ($portitem->save()) {
                    // ↓項目画像に画像があるのかを真偽判定しています。
                    if ($request->hasFile("image.$i")) {
                        $files = $request->file("image.$i");

                        if (!is_array($files)) {
                            $files = [$files];
                        }

                        foreach ($files as $img) {
                            $portitemimg = new portitemimg;

                            $portitemimg->port_id = $portitem->port_id;
                            $portitemimg->portitem_id = $portitem->id;;

                            $path = $img->store('image', 'public');
                            $portitemimg->image_name = 'storage/' . $path;

                            $portitemimg->created_at = Carbon::now('Asia/Tokyo');
                            $portitemimg->updated_at = Carbon::now('Asia/Tokyo');

                            // ↓ポートフォリオ項目画像テーブルに登録ができたのかを真偽判定しています。
                            if ($portitemimg->save()) {

                            } else {
                                // ↓ポートフォリオ作成画面
                                return redirect()->route("ports.create")
                                ->with('portcrateerror', "ポートフォリオ登録に失敗しました。")
                                ->with('itemcount', "{$itemcount}")
                                ->withInput();
                            }
                        }
                    }

                } else {
                    // ↓ポートフォリオ作成画面
                    return redirect()->route("ports.create")
                    ->with('portcrateerror', "ポートフォリオ登録に失敗しました。")
                    ->with('itemcount', "{$itemcount}")
                    ->withInput();
                }

            }

            $ports = Port::all();

            // ↓ポートフォリオ一覧画面
            return view("port.index", compact("ports"));
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        // ポートフォリオ閲覧画面処理

        // ↓リンクエラーが起きていないかを真偽判定しています。
        if (!view()->exists('port.show')) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "1");
        }

        try {
            $port = Port::findOrFail($id);
            $portitems = Portitem::all();
            $portitemimgs = Portitemimg::all();

            // ↓ポートフォリオ閲覧画面
            return view("port.show", compact("port", "portitems", "portitemimgs"));
            // 原因不明エラーが起きた時
        } catch (Exception $e) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "2");
        }

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // ポートフォリオ削除処理

        $port = Port::findOrFail($id);
        $portitems = Portitem::where('port_id', $port->id)->get();

        foreach ($portitems as $portitem) {
            $portitemimgs = Portitemimg::where('portitem_id', $portitem->id)->get();

            foreach ($portitemimgs as $portitemimg) {
                $deletepath = str_replace('storage', '', $portitemimg->image_name);
        
                // ↓ポートフォリオ項目画像テーブルの削除ができているのかと、
                // ↓ポートフォリオ項目画像ファイルを画像フォルダーから削除できているのかを真偽判定しています。
                if ($portitemimg->delete() && Storage::disk('public')->delete($deletepath)) {

                } else {
                    // ↓ポートフォリオ閲覧画面
                    return redirect()->route("ports.show", $port->id)->with('showdeleteerror', $port->titlename . "削除に失敗しました");
                }
            }
            // ↓ポートフォリオ項目テーブルの削除ができているのかを真偽判定しています。
            if ($portitem->delete()) {

            } else {
                // ↓ポートフォリオ閲覧画面
                return redirect()->route("ports.show", $port->id)->with('showdeleteerror', $port->titlename . "削除に失敗しました");
            }
        }
        // ↓ポートフォリオが削除できているのかを真偽判定しています。
        if ($port->delete()) {
            $ports = Port::all();
            
            // ↓ポートフォリオ一覧画面
            return view("port.index", compact("ports"));
        } else {
            // ↓ポートフォリオ閲覧画面
            return redirect()->route("ports.show", $port->id)->with('showdeleteerror', $port->titlename . "削除に失敗しました");
        }
    }

    public function error(PortRequest $request)
    {
        // エラー画面処理

        // ↓エラー画面
        return view("port.error");
    }

    public function logout(PortRequest $request)
    {
        // ログアウト処理

        try {
            // ログアウト処理

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // ↓ログインしていないのと、リンクエラーがおきていないのかを真偽判定しています。
            if (!Auth::check() || !view()->exists('port.logout')) {
                // ↓ログイン画面
                return redirect()->route("users.index");
            } else {
                // ↓エラー画面
                return redirect()->route("ports.error")->with('value', "1");
            }
        } catch (Exception $e) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "2");
        }
    }

    public function pdfinput(string $id)
    {
        // ポートフォリオPDF出力画面処理

        // ↓リンクエラーが起きていないかを真偽判定しています。
        if (!view()->exists('port.pdfinput')) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "1");
        }

        try {
            $port = Port::findOrFail($id);
            $portitems = Portitem::all();
            $portitemimgs = Portitemimg::all();

            // ↓ポートフォリオ閲覧画面
            return view("port.pdfinput", compact("port", "portitems", "portitemimgs"));
            // 原因不明エラーが起きた時
        } catch (Exception $e) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "2");
        }
    }

    public function pdfoutput(PortRequest $request)
    {
        // ポートフォリオPDF出力処理

        $port = Port::where('id', $request->port_id)
                    ->where('user_id', Auth::id())
                    ->firstOrFail();

        $portitems = Portitem::where('port_id', $port->id)->get();
        $portitemimgs = Portitemimg::where('port_id', $port->id)->get();

        // ↓PDF出力フラグを立てる
        $isPdf = true;

        // ↓PDF化しています。
        $pdf = Pdf::loadView('port.pdfinput', compact('port', 'portitems', 'portitemimgs', 'isPdf'));
        $pdfContent = $pdf->output();

        // ↓PDF化したファイルを読み込んでいます。
        $tempPath = storage_path('app/temp_' . uniqid() . '.pdf');
        file_put_contents($tempPath, $pdfContent);

        $fpdi = new Fpdi();
        $pageCount = $fpdi->setSourceFile($tempPath);

        // ↓総ページが2ページ以上あるのかを真偽判定し、2ページ以上あれば最後の1ページ以外をコピーしています。
        $targetPages = ($pageCount > 1) ? $pageCount - 1: $pageCount;

        for ($pageNo = 1; $pageNo <= $targetPages; $pageNo++) {
            $templateId = $fpdi->importPage($pageNo);
            $size = $fpdi->getTemplateSize($templateId);

            $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $fpdi->useTemplate($templateId);
        }

        // ↓一時ファイルを削除
        unlink($tempPath);

        // ↓編集したPDFをセーブしつつ、最後のページを削除したPDFをダウンロードしています。
        return response($fpdi->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $port->titlename. '.pdf"',
        ]);

    }

    public function createdefault(PortRequest $request)
    {
        // ポートフォリオ作成画面処理

        // ↓リンクエラーが起きていないかを真偽判定しています。
        if (!view()->exists('port.createdefault')) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "1");
        }

        try {

            $id = $request->query('id');
            
            // ↓idがNULLなのかを真偽判定しています。
            if ($id == NULL) {
                $port = NULL;
                $portitems = collect();
                $portitemimgs = collect();
            } else {
                $port = Port::findOrFail($id);
                $portitems = Portitem::all();
                $portitemimgs = Portitemimg::all();
            }

            // ↓ポートフォリオ作成画面
            return view("port.createdefault", compact("port", "portitems", "portitemimgs"));

            
            // 原因不明エラーが起きた時
        } catch (Exception $e) {
            // ↓エラー画面
            return redirect()->route("ports.error")->with('value', "2");
        }
    }

    public function storedefault(PortRequest $request)
    {
        $id = $request->query('id');

        // 入力項目をのカウント処理
        $itemcount = count($request->input('itemname', []));

        // ↓idがNULLではないのかを真偽判定しています。
        if ($id != NULL) {
            // ↓背景色が入力されていないのと、背景画像に画像がないのかを真偽判定しています。
            if ($request->input("back1") == "#000000" && !$request->hasFile("back2")) {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.createdefault", ['id' => $id])
                ->with('portcrateerror', "背景色または背景画像どちらかを入力してください。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            
            // ↓ 背景色が入力されているのと、背景画像に画像があるのかを真偽判定しています。
            } else if ($request->input("back1") != "#000000" && $request->hasFile("back2")) {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.createdefault", ['id' => $id])
                ->with('portcrateerror', "背景色または背景画像どちらかを入力してください。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            }
        } else {
            // ↓背景色が入力されていないのと、背景画像に画像がないのかを真偽判定しています。
            if ($request->input("back1") == "#000000" && !$request->hasFile("back2")) {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.createdefault")
                ->with('portcrateerror', "背景色または背景画像どちらかを入力してください。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            
            // ↓ 背景色が入力されているのと、背景画像に画像があるのかを真偽判定しています。
            } else if ($request->input("back1") != "#000000" && $request->hasFile("back2")) {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.createdefault")
                ->with('portcrateerror', "背景色または背景画像どちらかを入力してください。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            }
        }

        // ↓idがNULLではないのかを真偽判定しています。
        if ($id != NULL) {
            // ↓createがsaveなのかを真偽判定しています。
            if ($request->input("create") == "save") {
                // 途中保存したものを途中保存処理

                $port = Port::findOrFail($id);

                $port->user_id = Auth::user()->id;
                $port->titlename = $request->input("title");
                $port->titlenamesize = $request->input("titlesize");
                $port->titlenamecolor = $request->input("titlecolor");

                // ↓背景画像ではなく、背景色が選択されているのかを真偽判定しています。
                if ($request->input("back1") != "#000000" && !$request->hasFile("back2")) {
                    $port->backgroundcolor = $request->input("back1");
                // ↓背景色ではなく、背景画像が選択されているのかを真偽判定しています。
                } else if ($request->input("back1") == "#000000" && $request->hasFile("back2")) {
                    
                    $path = $request->file("back2")->store('image', 'public');
                    $port->backgroundcolor = 'storage/' . $path;
                }

                $port->middle = "save";

                $port->created_at = Carbon::now('Asia/Tokyo');
                $port->updated_at = Carbon::now('Asia/Tokyo');

                // ↓ポートフォリオ名テーブルに更新ができたのかを真偽判定しています。
                if ($port->save()) {

                    $itemcount = count($request->input('itemname', []));

                    $portitems = Portitem::where('port_id', $port->id)->get()->values();

                    for($i = 0;  $i < $itemcount; $i++) {
                        // ↓i番目に対応する項目IDがあるのかを真偽判定しています。
                        if (isset($portitems[$i])) {
                            // 項目更新処理
                            $portitem = $portitems[$i];
                        } else {
                            // 項目登録処理
                            $portitem = new Portitem();
                            $portitem->port_id = $port->id;
                            $portitem->created_at = Carbon::now('Asia/Tokyo');
                        }
                        
                        $portitem->itemname = $request->input("itemname.$i");
                        $portitem->itemfontsize = $request->input("itemfontsize.$i");
                        $portitem->itemfontcolor = $request->input("itemfontcolor.$i");
                        $portitem->contentname = $request->input("contentname.$i");
                        $portitem->contentsize = $request->input("contentsize.$i");
                        $portitem->contentcolor = $request->input("contentcolor.$i");

                        $portitem->created_at = Carbon::now('Asia/Tokyo');
                        $portitem->updated_at = Carbon::now('Asia/Tokyo');

                        // ↓ポートフォリオ項目テーブルに更新ができたのかを真偽判定しています。
                        if ($portitem->save()) {

                            $portitemimgs = Portitemimg::where('port_id', $port->id)
                                                        ->where('portitem_id', $portitem->id)
                                                        ->get();

                            foreach ($portitemimgs as $portitemimg) {
                                // ↓画像が削除するが選択されているのかを真偽判定しています。
                                if ($request->input("imageselect.{$portitemimg->id}") === "delete") {
                                    $deletepath = Str::replaceFirst('storage/', '', ltrim($portitemimg->image_name, '/'));
                                    
                                    // ↓画像フォルダーに画像ファイルがあるのかを真偽判定しています。
                                    if (Storage::disk('public')->exists($deletepath)) {
                                        // ↓画像削除
                                        Storage::disk('public')->delete($deletepath);
                                    }

                                    $portitemimg->delete();
                                }
                            }

                            // ↓項目画像に画像があるのかを真偽判定しています。
                            if ($request->hasFile("image.$i")) {
                                $files = $request->file("image.$i");

                                if (!is_array($files)) {
                                    $files = [$files];
                                }

                                foreach ($files as $img) {
                                    $portitemimg = new portitemimg;

                                    $portitemimg->port_id = $portitem->port_id;
                                    $portitemimg->portitem_id = $portitem->id;;

                                    $path = $img->store('image', 'public');
                                    $portitemimg->image_name = 'storage/' . $path;

                                    $portitemimg->created_at = Carbon::now('Asia/Tokyo');
                                    $portitemimg->updated_at = Carbon::now('Asia/Tokyo');

                                    // ↓ポートフォリオ項目画像テーブルに登録ができたのかを真偽判定しています。
                                    if ($portitemimg->save()) {

                                    } else {
                                        // ↓ポートフォリオ作成画面
                                        return redirect()->route("ports.createdefault", ['id' => $port->id])
                                        ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                                        ->with('itemcount', "{$itemcount}")
                                        ->withInput();
                                    }
                                }
                            }
                        } else {
                            // ↓ポートフォリオ作成画面
                            return redirect()->route("ports.createdefault", ['id' => $port->id])
                            ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                            ->with('itemcount', "{$itemcount}")
                            ->withInput();
                        }
 
                    }

                    $portitems = Portitem::where('port_id', $port->id)->get()->values();

                    foreach ($portitems as $index => $portitem) {
                        // ↓項目削除が選択されているのかを真偽判定しています。
                        if ($request->input("itemselect.{$index}") === "delete") {
                            $portitemimgs = Portitemimg::where('port_id', $port->id)
                                                        ->where('portitem_id', $portitem->id)
                                                        ->get();

                            foreach ($portitemimgs as $portitemimg) {
                                
                                $deletepath = Str::replaceFirst('storage/', '', ltrim($portitemimg->image_name, '/'));
                                
                                // ↓画像フォルダーに画像ファイルがあるのかを真偽判定しています。
                                if (Storage::disk('public')->exists($deletepath)) {
                                    // ↓画像削除
                                    Storage::disk('public')->delete($deletepath);
                                }
                                $portitemimg->delete();
                            }
                            $portitem->delete();
                        }
                    }

                } else {
                    // ↓ポートフォリオ作成画面
                    return redirect()->route("ports.createdefault", ['id' => $port->id])
                    ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                    ->with('itemcount', "{$itemcount}")
                    ->withInput();
                }

                $port = Port::findOrFail($id);
                $portitems = Portitem::all();
                $portitemimgs = Portitemimg::all();

                // ↓ポートフォリオ作成画面
                return view("port.createdefault", compact("port", "portitems", "portitemimgs"));

            // ↓createがNULLなのかを真偽判定しています。
            } else if ($request->input("create") == "NULL") {
                // 途中保存したものを作成処理

                $port = Port::findOrFail($id);

                $port->user_id = Auth::user()->id;
                $port->titlename = $request->input("title");
                $port->titlenamesize = $request->input("titlesize");
                $port->titlenamecolor = $request->input("titlecolor");

                // ↓背景画像ではなく、背景色が選択されているのかを真偽判定しています。
                if ($request->input("back1") != "#000000" && !$request->hasFile("back2")) {
                    $port->backgroundcolor = $request->input("back1");
                // ↓背景色ではなく、背景画像が選択されているのかを真偽判定しています。
                } else if ($request->input("back1") == "#000000" && $request->hasFile("back2")) {
                    
                    $path = $request->file("back2")->store('image', 'public');
                    $port->backgroundcolor = 'storage/' . $path;
                }

                $port->middle = NULL;

                $port->created_at = Carbon::now('Asia/Tokyo');
                $port->updated_at = Carbon::now('Asia/Tokyo');


                $portitems = Portitem::where('port_id', $port->id)->get()->values();

                $count1 = 0;
                
                foreach ($portitems as $index => $portitem) {
                    $count1++;
                    if ($request->input("itemselect.{$index}") === "delete") {
                        $count1--;
                    }
                }

                if ($count1 <= 0) {
                    // ↓ポートフォリオ作成画面
                    return redirect()->route("ports.createdefault", ['id' => $port->id])
                    ->with('portcrateerror', "項目が一つもなく作成をしようとしています。")
                    ->with('itemcount', "{$itemcount}")
                    ->withInput();
                }


                // ↓ポートフォリオ名テーブルに更新ができたのかを真偽判定しています。
                if ($port->save()) {

                    $itemcount = count($request->input('itemname', []));

                    $portitems = Portitem::where('port_id', $port->id)->get()->values();

                    for($i = 0;  $i < $itemcount; $i++) {
                        // ↓i番目に対応する項目IDがあるのかを真偽判定しています。
                        if (isset($portitems[$i])) {
                            // 項目更新処理
                            $portitem = $portitems[$i];
                        } else {
                            // 項目登録処理
                            $portitem = new Portitem();
                            $portitem->port_id = $port->id;
                            $portitem->created_at = Carbon::now('Asia/Tokyo');
                        }
                        
                        $portitem->itemname = $request->input("itemname.$i");
                        $portitem->itemfontsize = $request->input("itemfontsize.$i");
                        $portitem->itemfontcolor = $request->input("itemfontcolor.$i");
                        $portitem->contentname = $request->input("contentname.$i");
                        $portitem->contentsize = $request->input("contentsize.$i");
                        $portitem->contentcolor = $request->input("contentcolor.$i");

                        $portitem->created_at = Carbon::now('Asia/Tokyo');
                        $portitem->updated_at = Carbon::now('Asia/Tokyo');

                        // ↓ポートフォリオ項目テーブルに更新ができたのかを真偽判定しています。
                        if ($portitem->save()) {

                            $portitemimgs = Portitemimg::where('port_id', $port->id)
                                            ->where('portitem_id', $portitem->id)
                                            ->get();

                            foreach ($portitemimgs as $portitemimg) {
                                // ↓画像が削除するが選択されているのかを真偽判定しています。
                                if ($request->input("imageselect.{$portitemimg->id}") === "delete") {
                                    $deletepath = Str::replaceFirst('storage/', '', ltrim($portitemimg->image_name, '/'));
                                    
                                    // ↓画像フォルダーに画像ファイルがあるのかを真偽判定しています。
                                    if (Storage::disk('public')->exists($deletepath)) {
                                        // ↓画像削除
                                        Storage::disk('public')->delete($deletepath);
                                    }

                                    $portitemimg->delete();
                                }
                            }

                            // ↓項目画像に画像があるのかを真偽判定しています。
                            if ($request->hasFile("image.$i")) {
                                $files = $request->file("image.$i");

                                if (!is_array($files)) {
                                    $files = [$files];
                                }

                                foreach ($files as $img) {
                                    $portitemimg = new portitemimg;

                                    $portitemimg->port_id = $portitem->port_id;
                                    $portitemimg->portitem_id = $portitem->id;;

                                    $path = $img->store('image', 'public');
                                    $portitemimg->image_name = 'storage/' . $path;

                                    $portitemimg->created_at = Carbon::now('Asia/Tokyo');
                                    $portitemimg->updated_at = Carbon::now('Asia/Tokyo');

                                    // ↓ポートフォリオ項目画像テーブルに登録ができたのかを真偽判定しています。
                                    if ($portitemimg->save()) {

                                    } else {
                                        // ↓ポートフォリオ作成画面
                                        return redirect()->route("ports.createdefault", ['id' => $port->id])
                                        ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                                        ->with('itemcount', "{$itemcount}")
                                        ->withInput();
                                    }
                                }
                            }
                        } else {
                            // ↓ポートフォリオ作成画面
                            return redirect()->route("ports.createdefault", ['id' => $port->id])
                            ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                            ->with('itemcount', "{$itemcount}")
                            ->withInput();
                        }
                    }

                    $portitems = Portitem::where('port_id', $port->id)->get()->values();

                    foreach ($portitems as $index => $portitem) {
                        // ↓項目削除が選択されているのかを真偽判定しています。
                        if ($request->input("itemselect.{$index}") === "delete") {
                            $portitemimgs = Portitemimg::where('port_id', $port->id)
                                            ->where('portitem_id', $portitem->id)
                                            ->get()->values();

                            foreach ($portitemimgs as $portitemimg) {
                                
                                $deletepath = Str::replaceFirst('storage/', '', ltrim($portitemimg->image_name, '/'));
                                
                                // ↓画像フォルダーに画像ファイルがあるのかを真偽判定しています。
                                if (Storage::disk('public')->exists($deletepath)) {
                                    // ↓画像削除
                                    Storage::disk('public')->delete($deletepath);
                                }

                                $portitemimg->delete(); 
                            }
                            $portitem->delete();
                        }
                    }

                } else {
                    // ↓ポートフォリオ作成画面
                    return redirect()->route("ports.createdefault", ['id' => $port->id])
                    ->with('portcrateerror', "ポートフォリオ途中保存に失敗しました。")
                    ->with('itemcount', "{$itemcount}")
                    ->withInput();
                }

                $ports = Port::all();

                // ↓ポートフォリオ一覧画面
                return view("port.index", compact("ports"));
            }

        } else {
            // ポートフォリオ作成処理

            $title = $request->input("title");
            $titlesize = $request->input("titlesize");
            $titlecolor = $request->input("titlecolor");
            $back1 = $request->input("back1");
            $create = $request->input("create");

            $port = new port;

            $port->user_id = Auth::user()->id;
            $port->titlename = $title;
            $port->titlenamesize = $titlesize;
            $port->titlenamecolor = $titlecolor;

            // ↓背景画像ではなく、背景色が選択されているのかを真偽判定しています。
            if ($request->input("back1") != "#000000" && !$request->hasFile("back2")) {
                $port->backgroundcolor = $back1;
            // ↓背景色ではなく、背景画像が選択されているのかを真偽判定しています。
            } else if ($request->input("back1") == "#000000" && $request->hasFile("back2")) {
                
                $path = $request->file("back2")->store('image', 'public');
                $port->backgroundcolor = 'storage/' . $path;
            }

            // ↓createがcreateなのかを真偽判定しています。
            if ($create == "NULL") {
                $port->middle = NULL;
            // ↓createがsaveなのかを真偽判定しています。
            } else if ($create == "save") {
                $port->middle = "save";
            }

            $port->created_at = Carbon::now('Asia/Tokyo');
            $port->updated_at = Carbon::now('Asia/Tokyo');

            // ↓ポートフォリオ名テーブルに登録ができたのかを真偽判定しています。
            if ($port->save()) {
                
            } else {
                // ↓ポートフォリオ作成画面
                return redirect()->route("ports.createdefault")
                ->with('portcrateerror', "ポートフォリオ登録に失敗しました。")
                ->with('itemcount', "{$itemcount}")
                ->withInput();
            }

            $itemcount = count($request->input('itemname', []));

            for($i = 0; $i < $itemcount; $i++) {

                $portitem = new portitem;
                $portitem->port_id = Port::latest()->value("id");
                $portitem->itemname = $request->input("itemname.$i");
                $portitem->itemfontsize = $request->input("itemfontsize.$i");
                $portitem->itemfontcolor = $request->input("itemfontcolor.$i");
                $portitem->contentname = $request->input("contentname.$i");
                $portitem->contentsize = $request->input("contentsize.$i");
                $portitem->contentcolor = $request->input("contentcolor.$i");

                $portitem->created_at = Carbon::now('Asia/Tokyo');
                $portitem->updated_at = Carbon::now('Asia/Tokyo');

                // ↓ポートフォリオ項目テーブルに登録ができたのかを真偽判定しています。
                if ($portitem->save()) {
                    // ↓項目画像に画像があるのかを真偽判定しています。
                    if ($request->hasFile("image.$i")) {
                        $files = $request->file("image.$i");

                        if (!is_array($files)) {
                            $files = [$files];
                        }

                        foreach ($files as $img) {
                            $portitemimg = new portitemimg;

                            $portitemimg->port_id = $portitem->port_id;
                            $portitemimg->portitem_id = $portitem->id;;

                            $path = $img->store('image', 'public');
                            $portitemimg->image_name = 'storage/' . $path;

                            $portitemimg->created_at = Carbon::now('Asia/Tokyo');
                            $portitemimg->updated_at = Carbon::now('Asia/Tokyo');

                            // ↓ポートフォリオ項目画像テーブルに登録ができたのかを真偽判定しています。
                            if ($portitemimg->save()) {

                            } else {
                                // ↓ポートフォリオ作成画面
                                return redirect()->route("ports.createdefault")
                                ->with('portcrateerror', "ポートフォリオ登録に失敗しました。")
                                ->with('itemcount', "{$itemcount}")
                                ->withInput();
                            }
                        }
                    }

                } else {
                    // ↓ポートフォリオ作成画面
                    return redirect()->route("ports.createdefault")
                    ->with('portcrateerror', "ポートフォリオ登録に失敗しました。")
                    ->with('itemcount', "{$itemcount}")
                    ->withInput();
                }

            }

            $ports = Port::all();

            // ↓ポートフォリオ一覧画面
            return view("port.index", compact("ports"));
        }
    }
}
