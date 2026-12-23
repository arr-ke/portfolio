<!-- ポートフォリオ作成画面（デフォルト） -->

@extends('layout.portapp')

@section('content')

<!-- ↓セッションがあるのかを真偽判定しています。 -->
@if (session('portcrateerror'))
    <div id="msg" style="display:none;">
        {{ session('portcrateerror') }}
    </div>
@endif

<h1 class="top">ポートフォリオ作成</h1>

<h3>
    <div class="header2">
        @for ($count = 0; $count <= 9; $count++)
            <a href="#itemname[{{ $count }}]">
                項目{{ $count + 1 }}
            </a>
            　
        @endfor
        
        ※複数の項目を登録するとフリーズする場合があります。
    </div>
</h3>

<br>
<br>

<header id="header">
    <div class="hamburger">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav class="nav">
        <ul>
            <h3 class="text1">{{ Auth::user()->name }}</h3>

            <!-- ↓ログアウト処理 -->
            <form action="{{ route('ports.logout') }}" class="form2" onsubmit="return confirm('ログアウトしますか')" method="get">
                <button type="submit" class="submit2">ログアウト</button>
            </form>

            <!-- ポートフォリオ作成画面 -->
            <form action="{{ route('ports.create') }}" class="form3" method="get">
                <button type="submit" class="submit2">白紙作成</button>
            </form>

            <!-- ↓ポートフォリオ一覧画面 -->
            <form action="{{ route('ports.index') }}" class="form4" method="get">
                <button type="submit" class="submit2">一覧</button>
            </form>

            <br>

            <div class="form7">
                <button type="submit" form="form-data" name="create" value="NULL" class="submit2">作成</button>
            </div>
            
            <div class="form8">
                <button type="submit" form="form-data" name="create" value="save" class="submit2">途中保存</button>
            </div>
        </ul>
    </nav>
</header>

@php
    $itemname = ["プロフィール", "障害説明", "学歴・職歴", "スキル", "制作物1", "制作物2"];

    $contentname = ["私の名前は、田中です。", "私の障害は、ASD（自閉スペクトラム症）です。",
                    "私の学歴\n20XX年〇〇高校 卒業\n20XX年〇〇大学 入学\n20XX年〇〇大学 卒業",
                    "私は、Javaでのアプリ開発をすることができます。", 
                    "ECアプリを作りました。", "Webアプリを作りました。"];
@endphp

<!-- ↓途中保存からきたのかを真偽判定しています。 -->
@if (isset($port))
    <h3>
        <!-- ↓ポートフォリオ作成処理 -->
        <form action="{{ route('ports.storedefault', ['id' => $port->id]) }}" enctype="multipart/form-data" id="form-data" method="post">
            @csrf
        
            タイトル
            <br>
            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
            @if (old('title'))
                <input type="text" name="title" maxlength="30" value="{{ old('title') }}" placeholder="30文字以内" class="text2" required>
            @else
                <input type="text" name="title" maxlength="30" value="{{ $port->titlename }}" placeholder="30文字以内" class="text2" required>
            @endif

            <br>
            <br>

            タイトル文字サイズ
            <br>
            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
            @if (old('titlesize'))
                <select name="titlesize" class="select">
                    @for ($i = 32; $i <= 40; $i++)
                        <!-- ↓文字サイズとiが一致しているのかを真偽判定しています。 -->
                        @if (old('titlesize') == $i)
                            <option value="{{ old('titlesize') }}" selected>{{ old('titlesize') }}</option>
                        @else
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endif
                    @endfor
                </select>
            @else
                <select name="titlesize" class="select">
                    @for ($i = 32; $i <= 40; $i++)
                        <!-- ↓文字サイズとiが一致しているのかを真偽判定しています。 -->
                        @if ($port->titlenamesize == $i)
                            <option value="{{ $i }}" selected>{{ $i }}</option>
                        @else
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endif
                    @endfor
                </select>
            @endif

            <br>
            <br>

            タイトル文字色
            <br>
            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
            @if (old('titlecolor'))
                <input type="color" name="titlecolor" value="{{ old('titlecolor') }}" class="color" required>
            @else
                <input type="color" name="titlecolor" value="{{ $port->titlenamecolor }}" class="color" required>
            @endif

            <br>
            <br>

            背景
            <br>
            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
            @if (old('back1'))
                <input type="color" name="back1" value="{{ old('back1') }}" class="color">
            @else
                <input type="color" name="back1" value="{{ $port->backgroundcolor }}" class="color">
            @endif

            or
            <input type="file" name="back2" class="input-image0">

            <br>
            <br>

            <!-- ↓背景画像が使用されているのかを真偽判定しています。 -->
            @if (!str_contains($port->backgroundcolor, '#'))
                現在の背景画像
                <br>
                <br>

                <img src="{{ asset($port->backgroundcolor) }}" height="100" width="150">
            @endif

            @php 
                $count = 1;
                $count1 = 1;
                $count3 = 0;
                $count4 = 0;
                $count5 = 0;
            @endphp

            <!-- 項目数の集計 -->
            @foreach ($portitems as $portitem)
                @php    
                    $count3++;
                @endphp

                <!-- ↓ポートIDとポート項目のポートIDが一致しているのかを真偽判定しています。 -->
                @if ($port->id == $portitem->port_id)
                    @php
                        $count4++;
                    @endphp
                @endif
            @endforeach

            <!-- 項目全体を囲む親コンテナ -->
            <div id="items-container">
                @foreach ($portitems as $portitem)
                    <!-- ↓ポートIDとポート項目のポートIDが一致しているのかを真偽判定しています。 -->
                    @if ($port->id == $portitem->port_id)
                        <!-- 1つ目のブロック（初期表示・削除不可） -->
                        <div class="item-block" id="itemselect[]" style="border: 1px; padding: 15px; margin-bottom: 20px;">
                            <select name="itemselect[]" class="select">
                                <!-- ↓作成or途中保存失敗項目削除がnodeleteと一致しているのかを真偽判定しています。 -->
                                @if (old('itemselect.$count1 - 1') == "nodelete")
                                    <option value="nodelete" class="value" selected>項目を削除しない</option>
                                    <option value="delete" class="value">項目を削除する</option>
                                <!-- ↓作成or途中保存失敗項目削除がdeleteと一致しているのかを真偽判定しています。 -->
                                @elseif (old('itemselect.$count1 - 1') == "delete")
                                    <option value="nodelete" class="value">項目を削除しない</option>
                                    <option value="delete" class="value" selected>項目を削除する</option>
                                @else
                                    <option value="nodelete" class="value">項目を削除しない</option>
                                    <option value="delete" class="value">項目を削除する</option>
                                @endif
                            </select>
                            <br>
                            <br>
                        
                            <select name="itemselect[]" class="select">
                                <option value="nodelete" class="value">項目を削除しない</option>
                                <option value="delete" class="value">項目を削除する</option>
                            </select>
                            <br>
                            <br>
                            
                            <span class="label-itemname">項目{{ $count1 }}名</span>
                            <br>
                            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
                            @if (old('itemname.$count1 - 1'))
                                <input type="text" name="itemname[]" maxlength="50" value="{{ old('itemname.$count1 - 1') }}" placeholder="50文字以内" class="text2" required>
                            @else
                                <input type="text" name="itemname[]" maxlength="50" value="{{ $portitem->itemname }}" placeholder="50文字以内" class="text2" required>
                            @endif

                            <br>
                            <br>

                            <span class="label-itemfontsize">項目{{ $count1 }}名文字サイズ</span>
                            <br>

                            <select name="itemfontsize[]" class="select">
                                @for ($i = 24; $i <= 28; $i++)
                                    <!-- ↓作成or途中保存失敗項目名文字サイズとiが一致しているのかを真偽判定しています。 -->
                                    @if (old('itemfontsize.$count1 - 1') == $i)
                                        <option value="{{ old('itemfontsize.$count1 - 1') }}" selected>{{ itemfontsize.$count1 - 1 }}</option>
                                    <!-- ↓項目名文字サイズとiが一致しているのかを真偽判定しています。 -->
                                    @elseif ($portitem->itemfontsize == $i)
                                        <option value="{{ $i }}" selected>{{ $i }}</option>
                                    @else
                                        <option value="{{ $i }}">{{ $i }}</option>
                                    @endif
                                @endfor
                            </select>
                            

                            <br><br>

                            <span class="label-itemfontcolor">項目{{ $count1 }}名文字色</span>
                            <br>

                            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
                            @if (old('itemfontcolor.$count1 - 1'))
                                <input type="color" name="itemfontcolor[]" value="{{ old('itemfontcolor.$count1 - 1', '#000000') }}" class="color" required>
                            @else
                                <input type="color" name="itemfontcolor[]" value="{{ $portitem->itemfontcolor.$count1 - 1 }}" class="color" required>
                            @endif
                            
                            <br>
                            <br>

                            <span class="label-contentname">項目{{ $count1 }}内容</span>
                            <br>
                            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
                            @if (old('contentname.$count1 - 1'))
                                <textarea name="contentname[]" maxlength="1000" rows="25" cols="100" placeholder="1000文字以内" required>{{ old('contentname.$count1 - 1') }}</textarea>
                            @else
                                <textarea name="contentname[]" maxlength="1000" rows="25" cols="100" placeholder="1000文字以内" required>{{ $portitem->contentname }}</textarea>
                            @endif

                            <br>
                            <br>

                            <span class="label-contentsize">項目{{ $count1 }}内容文字サイズ</span>
                            <br>

                            
                            <select name="contentsize[]" class="select">
                                @for ($i = 15; $i <= 23; $i++)
                                    <!-- ↓作成or途中保存失敗項目内容文字サイズとiが一致しているのかを真偽判定しています。 -->
                                    @if (old('contentsize.$count1 - 1') == $i)
                                        <option value="{{ old('contentsize.$count1 - 1') }}" selected>{{ contentsize.$count1 - 1 }}</option>
                                    <!-- ↓項目内容文字サイズとiが一致しているのかを真偽判定しています。 -->
                                    @elseif ($portitem->contentsize == $i)
                                        <option value="{{ $i }}" selected>{{ $i }}</option>
                                    @else
                                        <option value="{{ $i }}">{{ $i }}</option>
                                    @endif
                                @endfor
                            </select>
                        

                            <br>
                            <br>

                            <span class="label-contentcolor">項目{{ $count1 }}内容文字色</span>
                            <br>

                            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
                            @if (old('contentcolor.$count1 - 1'))
                                <input type="color" name="contentcolor[]" value="{{ old(contentcolor.$count1 - 1, '#000000') }}" class="color" required>
                            @else
                                <input type="color" name="contentcolor[]" value="{{ $portitem->contentcolor }}" class="color" required>
                            @endif

                            <br>
                            <br>

                            <span class="label-image">画像{{ $count1 }}</span>
                            <br>
                            
                            @php
                                $count2 = 0;
                            @endphp

                            @if (filled($portitem->itemname))
                                <div class="existing-images">

                                    @foreach ($portitemimgs as $portitemimg)
                                        <!-- ↓ポート項目IDとポート項目画像のポート項目IDが一致しているのかを真偽判定しています。 -->
                                        @if ($portitem->id == $portitemimg->portitem_id)
                                            @php
                                                $count2++;
                                            @endphp

                                            <!-- ↓count2が5なのかを真偽判定しています。 -->
                                            @if ($count2 == 1)
                                                現在の画像
                                                <br>
                                            @endif
                                            
                                            <img src="{{ asset($portitemimg->image_name) }}" height="100" width="150" class="value">
                                                                                        
                                            <select name="imageselect[{{ $portitemimg->id }}]" class="select">
                                                <option value="nodelete" class="value">画像を削除しない</option>
                                                <option value="delete" class="value">画像を削除する</option>
                                            </select>
                                                
                                                                                    
                                            <!-- ↓count2が5なのかを真偽判定しています。 -->
                                            @if ($count2 == 5)
                                                <br>
                                            @endif

                                            
                                        @endif
                                    @endforeach
                                </div>

                                @php
                                    $count5++;
                                @endphp
                            @endif

                            <br>

                            <label for="image-upload">画像を選択（最大10枚まで）</label>
                            <br>
                            <input type="file" name="image[0][]" data-existing-count="{{ $count2 }}" id="image-upload" accept="image/*" class="input-image" multiple>
                        </div>
                    
                    <!-- ↓count3-count4の答えがcount3と一致しているのかを真偽判定しています。 -->
                    @elseif ($count3 - $count4 == $count3)

                        @for ($count5 = 0; $count5 <= 5; $count5++)
                    
                            <!-- 1つ目のブロック（初期表示・削除不可） -->
                            <div class="item-block" id="itemname[{{ $count }}]" style="border: 1px; padding: 15px; margin-bottom: 20px;">
                                <span class="label-itemname">項目1名</span>
                                <br>
                                <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
                                @if (old('itemname.$count1 - 1'))
                                    <input type="text" name="itemname[]" maxlength="50" value="{{ old('itemname.0') }}" placeholder="50文字以内" class="text2" required>
                                @else
                                    <input type="text" name="itemname[]" maxlength="50" value="{{ $itemname[$count5] }}" placeholder="50文字以内" class="text2" required>
                                @endif

                                <br><br>

                                <span class="label-itemfontsize">項目1名文字サイズ</span>
                                <br>
                                <select name="itemfontsize[]" class="select">
                                    @for ($i = 24; $i <= 28; $i++)
                                        <option value="{{ $i }}">{{ $i }}</option>
                                    @endfor
                                </select>

                                <br><br>

                                <span class="label-itemfontcolor">項目1名文字色</span>
                                <br>
                                <input type="color" name="itemfontcolor[]" value="{{ old('itemfontcolor.0', '#000000') }}" class="color" required>

                                <br><br>

                                <span class="label-contentname">項目1内容</span>
                                <br>
                                <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
                                @if (old('contentname.$count1 - 1'))
                                    <textarea name="contentname[]" maxlength="1000" rows="25" cols="100" placeholder="1000文字以内" required>{{ old('contentname.0') }}</textarea>
                                @else
                                    <textarea name="contentname[]" maxlength="1000" rows="25" cols="100" placeholder="1000文字以内" required>{{ $contentname[$count5] }}</textarea>
                                @endif

                                <br><br>

                                <span class="label-contentsize">項目1内容文字サイズ</span>
                                <br>
                                <select name="contentsize[]" class="select">
                                    @for ($i = 15; $i <= 23; $i++)
                                        <option value="{{ $i }}">{{ $i }}</option>
                                    @endfor
                                </select>

                                <br><br>

                                <span class="label-contentcolor">項目1内容文字色</span>
                                <br>
                                <input type="color" name="contentcolor[]" value="{{ old('contentcolor.0', '#000000') }}" class="color" required>

                                <br><br>

                                <span class="label-image">画像1</span>
                                <br>
                                <label for="image-upload">画像を選択（最大10枚まで）</label>
                                <br>
                                <input type="file" name="image[0][]" id="image-upload" accept="image/*" class="input-image" multiple>
                            </div>
                        @endfor

                       @break
                    
                    @endif
                @endforeach

                <!-- ↓セッションがあるのかを真偽判定しています。 -->
                @if (session('itemcount'))
                    @for ($count5 = 1; $count5 < session('itemcount'); $count5++)

                        <!-- 1つ目のブロック（初期表示・削除不可） -->
                        <div class="item-block" id="itemname[{{ $count }}]" style="border: 1px; padding: 15px; margin-bottom: 20px;">
                            <select name="itemselect[]" class="select">
                                <!-- ↓作成or途中保存失敗項目削除がnodeleteと一致しているのかを真偽判定しています。 -->
                                @if (old('itemselect.' . $count5) == "nodelete")
                                    <option value="nodelete" class="value" selected>項目を削除しない</option>
                                    <option value="delete" class="value">項目を削除する</option>
                                <!-- ↓作成or途中保存失敗項目削除がdeleteと一致しているのかを真偽判定しています。 -->
                                @elseif (old('itemselect.' . $count5) == "delete")
                                    <option value="nodelete" class="value">項目を削除しない</option>
                                    <option value="delete" class="value" selected>項目を削除する</option>
                                @else
                                    <option value="nodelete" class="value">項目を削除しない</option>
                                    <option value="delete" class="value">項目を削除する</option>
                                @endif
                            </select>
                            <br>
                            <br>
                        
                            <span class="label-itemname">項目{{ $count5 + 1 }}名</span>
                            <br>
                            <input type="text" name="itemname[]" maxlength="50" value="{{ old('itemname.' . $count5) }}" placeholder="50文字以内" class="text2" required>

                            <br><br>

                            <span class="label-itemfontsize">項目{{ $count5 + 1 }}名文字サイズ</span>
                            <br>
                            <select name="itemfontsize[]" class="select">
                                @for ($i = 24; $i <= 28; $i++)
                                    <!-- ↓文字サイズとiが一致しているのかを真偽判定しています。 -->
                                    @if (old('itemfontsize.' . $count5) == $i)
                                        <option value="{{ $i }}" selected>{{ $i }}</option>
                                    @else
                                        <option value="{{ $i }}">{{ $i }}</option>
                                    @endif
                                @endfor
                            </select>

                            <br><br>

                            <span class="label-itemfontcolor">項目{{ $count5 + 1 }}名文字色</span>
                            <br>
                            <input type="color" name="itemfontcolor[]" value="{{ old('itemfontcolor.' . $count5, '#000000') }}" class="color" required>

                            <br><br>

                            <span class="label-contentname">項目{{ $count5 + 1 }}内容</span>
                            <br>
                            <textarea name="contentname[]" maxlength="1000" rows="25" cols="100" placeholder="1000文字以内" required>{{ old('contentname.' . $count5) }}</textarea>

                            <br><br>

                            <span class="label-contentsize">項目{{ $count5 + 1 }}内容文字サイズ</span>
                            <br>
                            <select name="contentsize[]" class="select">
                                @for ($i = 15; $i <= 23; $i++)
                                    <!-- ↓文字サイズとiが一致しているのかを真偽判定しています。 -->
                                    @if (old('contentsize.' . $count5) == $i)
                                        <option value="{{ $i }}" selected>{{ $i }}</option>
                                    @else
                                        <option value="{{ $i }}">{{ $i }}</option>
                                    @endif
                                @endfor
                            </select>

                            <br><br>

                            <span class="label-contentcolor">項目{{ $count5 + 1 }}内容文字色</span>
                            <br>
                            <input type="color" name="contentcolor[]" value="{{ old('contentcolor.' . $count5, '#000000') }}" class="color" required>

                            <br><br>

                            <span class="label-image">画像{{ $count5 + 1 }}</span>
                            <br>
                            <label for="image-upload">画像を選択（最大10枚まで）</label>
                            <br>
                            <input type="file" name="image[0][]" id="image-upload" accept="image/*" class="input-image" multiple>
                        </div>
                    @endfor
                @endif
                
            </div>

            <!-- 追加・削除ボタン -->
            <div>
                <button type="button" id="add-btn">+</button>
                <button type="button" id="remove-btn" style="display: none;">-</button>
            </div>
        </form>
    </h3>
@else
    <h3>
        <!-- ↓ポートフォリオ作成処理 -->
        <form action="{{ route('ports.storedefault') }}" enctype="multipart/form-data" id="form-data" method="post">
            @csrf
        
            タイトル
            <br>
            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
            @if (old('title'))
                <input type="text" name="title" maxlength="30" value="{{ old('title') }}" placeholder="30文字以内" class="text2" required>
            @else
                <input type="text" name="title" maxlength="30" value="私のポートフォリオ" placeholder="30文字以内" class="text2" required>
            @endif

            <br>
            <br>

            タイトル文字サイズ
            <br>
            <select name="titlesize" class="select">
                @for ($i = 32; $i <= 40; $i++)
                    <!-- ↓文字サイズとiが一致しているのかを真偽判定しています。 -->
                    @if (old('titlesize') == $i)
                        <option value="{{ old('titlesize') }}" selected>{{ old('titlesize') }}</option>
                    @else
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endif
                @endfor
            </select>

            <br>
            <br>

            タイトル文字色
            <br>
            <input type="color" name="titlecolor" value="{{ old('titlecolor') }}" class="color" required>

            <br>
            <br>

            背景
            <br>
            <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
            @if (old('back1'))
                <input type="color" name="back1" value="{{ old('back1') }}" class="color">
            @else
                <input type="color" name="back1" value="#ffffff" class="color">
            @endif
            or
            <input type="file" name="back2" class="input-image0">

            <br>
            <br>

            @php 
                $count = 1;
            @endphp

            <!-- 項目全体を囲む親コンテナ -->
            <div id="items-container">
                @for ($count5 = 0; $count5 <= 5; $count5++)
                    <!-- 1つ目のブロック（初期表示・削除不可） -->
                    <div class="item-block" id="itemname[{{ $count }}]" style="border: 1px; padding: 15px; margin-bottom: 20px;">
                        <span class="label-itemname">項目1名</span>
                        <br>
                        <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
                        @if (old('itemname.$count1 - 1'))
                            <input type="text" name="itemname[]" maxlength="50" value="{{ old('itemname.0') }}" placeholder="50文字以内" class="text2" required>
                        @else
                            <input type="text" name="itemname[]" maxlength="50" value="{{ $itemname[$count5] }}" placeholder="50文字以内" class="text2" required>
                        @endif

                        <br><br>

                        <span class="label-itemfontsize">項目1名文字サイズ</span>
                        <br>
                        <select name="itemfontsize[]" class="select">
                            @for ($i = 24; $i <= 28; $i++)
                                <!-- ↓文字サイズとiが一致しているのかを真偽判定しています。 -->
                                @if (old('itemfontsize.0') == $i)
                                    <option value="{{ $i }}" selected>{{ $i }}</option>
                                @else
                                    <option value="{{ $i }}">{{ $i }}</option>
                                @endif
                            @endfor
                        </select>

                        <br><br>

                        <span class="label-itemfontcolor">項目1名文字色</span>
                        <br>
                        <input type="color" name="itemfontcolor[]" value="{{ old('itemfontcolor.0', '#000000') }}" class="color" required>

                        <br><br>

                        <span class="label-contentname">項目1内容</span>
                        <br>
                        <!-- ↓作成or途中保存失敗したのかを真偽判定しています。 -->
                        @if (old('contentname.$count1 - 1'))
                            <textarea name="contentname[]" maxlength="1000" rows="25" cols="100" placeholder="1000文字以内" required>{{ old('contentname.0') }}</textarea>
                        @else
                            <textarea name="contentname[]" maxlength="1000" rows="25" cols="100" placeholder="1000文字以内" required>{{ $contentname[$count5] }}</textarea>
                        @endif
                        <br><br>

                        <span class="label-contentsize">項目1内容文字サイズ</span>
                        <br>
                        <select name="contentsize[]" class="select">
                            @for ($i = 15; $i <= 23; $i++)
                                <!-- ↓文字サイズとiが一致しているのかを真偽判定しています。 -->
                                @if (old('contentsize.0') == $i)
                                    <option value="{{ $i }}" selected>{{ $i }}</option>
                                @else
                                    <option value="{{ $i }}">{{ $i }}</option>
                                @endif
                            @endfor
                        </select>

                        <br><br>

                        <span class="label-contentcolor">項目1内容文字色</span>
                        <br>
                        <input type="color" name="contentcolor[]" value="{{ old('contentcolor.0', '#000000') }}" class="color" required>

                        <br><br>

                        <span class="label-image">画像1</span>
                        <br>
                        <label for="image-upload">画像を選択（最大10枚まで）</label>
                        <br>
                        <input type="file" name="image[0][]" id="image-upload" accept="image/*" class="input-image" multiple>
                    </div>
                @endfor

                <!-- ↓セッションがあるのかを真偽判定しています。 -->
                @if (session('itemcount'))

                    @for (; $count5 < session('itemcount'); $count5++)

                        <br>
                        <!-- 1つ目のブロック（初期表示・削除不可） -->
                        <div class="item-block" id="itemname[{{ $count }}]" style="border: 1px; padding: 15px; margin-bottom: 20px;">
                            <span class="label-itemname">項目{{ $count5 + 1 }}名</span>
                            <br>
                            <input type="text" name="itemname[]" maxlength="50" value="{{ old('itemname.' . $count5) }}" placeholder="50文字以内" class="text2" required>

                            <br><br>

                            <span class="label-itemfontsize">項目{{ $count5 + 1 }}名文字サイズ</span>
                            <br>
                            <select name="itemfontsize[]" class="select">
                                @for ($i = 24; $i <= 28; $i++)
                                    <!-- ↓文字サイズとiが一致しているのかを真偽判定しています。 -->
                                    @if (old('itemfontsize.' . $count5) == $i)
                                        <option value="{{ $i }}" selected>{{ $i }}</option>
                                    @else
                                        <option value="{{ $i }}">{{ $i }}</option>
                                    @endif
                                @endfor
                            </select>

                            <br><br>

                            <span class="label-itemfontcolor">項目{{ $count5 + 1 }}名文字色</span>
                            <br>
                            <input type="color" name="itemfontcolor[]" value="{{ old('itemfontcolor.' . $count5, '#000000') }}" class="color" required>

                            <br><br>

                            <span class="label-contentname">項目{{ $count5 + 1 }}内容</span>
                            <br>
                            <textarea name="contentname[]" maxlength="1000" rows="25" cols="100" placeholder="1000文字以内" required>{{ old('contentname.' . $count5) }}</textarea>

                            <br><br>

                            <span class="label-contentsize">項目{{ $count5 + 1 }}内容文字サイズ</span>
                            <br>
                            <select name="contentsize[]" class="select">
                                @for ($i = 15; $i <= 23; $i++)
                                    <!-- ↓文字サイズとiが一致しているのかを真偽判定しています。 -->
                                    @if (old('contentsize.' . $count5) == $i)
                                        <option value="{{ $i }}" selected>{{ $i }}</option>
                                    @else
                                        <option value="{{ $i }}">{{ $i }}</option>
                                    @endif
                                @endfor
                            </select>

                            <br><br>

                            <span class="label-contentcolor">項目{{ $count5 + 1 }}内容文字色</span>
                            <br>
                            <input type="color" name="contentcolor[]" value="{{ old('contentcolor.' . $count5, '#000000') }}" class="color" required>

                            <br><br>

                            <span class="label-image">画像{{ $count5 + 1 }}</span>
                            <br>
                            <label for="image-upload">画像を選択（最大10枚まで）</label>
                            <br>
                            <input type="file" name="image[0][]" id="image-upload" accept="image/*" class="input-image" multiple>
                        </div>
                    @endfor
                @endif
            </div>

            <!-- 追加・削除ボタン -->
            <div>
                <button type="button" id="add-btn">+</button>
                <button type="button" id="remove-btn" style="display: none;">-</button>
            </div>
        </form>

    </h3>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const container = document.getElementById('items-container');
        const addBtn = document.getElementById('add-btn');
        const removeBtn = document.getElementById('remove-btn');

        // ↓項目一覧の最小数
        const minItems = 1;
        
        // ↓項目一覧の最大数
        const maxItems = 10;

        // ボタンの表示・非表示と、番号を振り直す関数
        function updateState() {
            const blocks = container.querySelectorAll('.item-block');
            const count = blocks.length;

            // 1. ボタンの表示制御
            // 項目一覧が10であれば、＋ボタンを非表示
            addBtn.style.display = (count >= maxItems) ? 'none' : 'inline-block';
            // ↓項目一覧が1であれば、マイナスボタンを非表示
            removeBtn.style.display = (count <= minItems) ? 'none' : 'inline-block';

            // 2. 「項目1名」「項目2名」などの番号と、画像のname属性を更新
            blocks.forEach((block, index) => {
                const num = index + 1;

                // ↓別項目へ移動するリンク
                block.id = `itemname[${index}]`;

                block.querySelector('.label-itemname').textContent = `項目${num}名`;
                block.querySelector('.label-itemfontsize').textContent = `項目${num}名文字サイズ`;
                block.querySelector('.label-itemfontcolor').textContent = `項目${num}名文字色`;
                block.querySelector('.label-contentname').textContent = `項目${num}内容`;
                block.querySelector('.label-contentsize').textContent = `項目${num}内容文字サイズ`;
                block.querySelector('.label-contentcolor').textContent = `項目${num}内容文字色`;
                block.querySelector('.label-image').textContent = `画像${num}`;
                
                // 画像のname属性も image[0][], image[1][] のように揃える
                block.querySelector('.input-image').name = `image[${index}][]`;
            });
        }

        const defaultItemNames = @json($itemname);
        const defaultContentnames = @json($contentname);

        // ＋ボタンの処理
        addBtn.addEventListener('click', function () {
            const blocks = container.querySelectorAll('.item-block');
            if (blocks.length >= maxItems) return;

            // 1つ目のブロックを複製
            const clone = blocks[0].cloneNode(true);

            // 複製した項目の値をリセット(1つめのの値をコピーしないための対策)
            clone.querySelector('input[type="text"]').value = '';
            clone.querySelector('textarea').value = '';
            clone.querySelectorAll('select').forEach(select => select.selectedIndex = 0);
            clone.querySelectorAll('input[type="color"]').forEach(color => color.value = '#000000');
            
            const fileInput = clone.querySelector('input[type="file"]');
            fileInput.value = '';
            fileInput.dataset.existingCount = 0;


            // 複製した画像を削除
            const existingImages = clone.querySelector('.existing-images');
            if (existingImages) {
                existingImages.remove();
            }

            // 増やしたブロックでは項目削除の select を表示・有効化する
            const selectWrap = clone.querySelector('.itemselect-wrap');
            if (selectWrap) {
                selectWrap.style.display = '';
                const select = selectWrap.querySelector('select');
                if (select) {
                    select.disabled = false;
                    select.selectedIndex = 0;
                }
            }

            container.appendChild(clone);
            updateState();
        });

        // -ボタンの処理
        removeBtn.addEventListener('click', function () {
            const blocks = container.querySelectorAll('.item-block');
            if (blocks.length <= minItems) return;

            // 一番下のブロックを削除
            blocks[blocks.length - 1].remove();
            updateState();
        });

        // 画像上限処理
        const MAX_FILES = 10;

        container.addEventListener('change', function (event) {
            if (!event.target.classList.contains('input-image')) return;

            const files = event.target.files;
            
            // HTMLのdata-existing-count属性からDB上の既存画像数を取得
            const existingCount = parseInt(event.target.dataset.existingCount || 0, 10);
            
            // 既存枚数 ＋ 新規選択枚数 の合計を計算
            const totalCount = existingCount + files.length;

            // 合計が10枚を超えていないか判定
            if (totalCount > MAX_FILES) {
                const remaining = Math.max(0, MAX_FILES - existingCount);
                alert(`画像は各項目最大${MAX_FILES}枚までです。（現在${existingCount}枚登録済みのため、あと${remaining}枚まで追加できます）`);
                event.target.value = '';
                return;
            }

            console.log(`既存${existingCount}枚 + 新規${files.length}枚 = 合計${totalCount}枚です`);
        });

        updateState();
    });

</script>

@endsection