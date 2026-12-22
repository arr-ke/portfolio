<!-- ポートフォリオ一覧画面 -->

@extends('layout.portapp')

@section('content')

<!-- 値があるのかを真偽判定しています。 -->
@if (isset($loginsession))
    <div id="msg" style="display:none;">
        {{ $loginsession }}
    </div>
    @php 
        unset($loginsession)
    @endphp
@endif

<!-- ↓セッションがあるのかを真偽判定しています。 -->
@if (session('userloginerror'))
    <div id="msg" style="display:none;">
        {{ session('userloginerror') }}
    </div>
@endif

<h1>ポートフォリオ一覧</h1>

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

            <!-- ↓ポートフォリオ作成画面 -->
            <form action="{{ route('ports.create') }}" class="form3" method="get">
                <button type="submit" class="submit2">白紙作成</button>
            </form>

            <!-- ↓ポートフォリオ作成画面（デフォルト） -->
            <form action="{{ route('ports.createdefault') }}" class="form4" method="get">
                <button type="submit" class="submit2">デフォルト作成</button>
            </form>
        </ul>
    </nav>
</header>

<h3>
    <div class="box1">
        @foreach ($ports as $port)
        <!-- ↓ユーザIDとログインIDが一致しているのかを真偽判定しています。 -->
            @if (Auth::id() == $port->user_id)
                <!-- 初めてポートフォリオを途中保存した場合 -->
                <!-- ↓middleがsaveなのかと作成日と更新日の日付が一致しているのかを真偽判定しています。 -->
                @if ($port->middle == "save" && $port->created_at == $port->updated_at)
                    製作中
                    <!-- ↓ポートフォリオ作成画面 -->
                    <a href="{{ route('ports.create', ['id' => $port->id]) }}"><h3>{{ $port->titlename }}</h3></a>
                    
                <!-- 途中保存したものを途中保存した場合 -->
                <!-- ↓middleがsaveなのかと作成日と更新日の日付が一致していないのかを真偽判定しています。 -->
                @elseif ($port->middle == "save" && $port->created_at != $port->updated_at)
                    製作中
                    <!-- ↓ポートフォリオ作成画面 -->
                    <a href="{{ route('ports.create', ['id' => $port->id]) }}"><h3>{{ $port->titlename }}</h3></a>
                
                <!-- ↓middleがNULLなのかと作成日と更新日の日付が一致していないのかを真偽判定しています。 -->
                @elseif ($port->middle == NULL && $port->created_at != $port->updated_at)


                @else
                    <!-- ↓ポートフォリオ閲覧画面 -->
                    <a href="{{ route('ports.show', $port->id) }}"><h3>{{ $port->titlename }}</h3></a>
                @endif
            @endif
            <br>
        @endforeach
    </div>
</h3>

@endsection