<x-layouts.app title="店舗情報詳細">

    <main class="max-w-6xl mx-auto px-6 py-4">

        {{-- 戻るボタン --}}
        <a href="{{ route('home') }}"
            class="inline-block rounded-lg border border-stone-300 px-4 py-2">
            ← 戻る
        </a>

        {{-- 画面タイトル --}}
        <h1 class="text-xl font-bold text-center my-6">
            店舗情報詳細画面
        </h1>

        {{-- 店舗名 --}}
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold">
                {{ $restaurant->name }}
            </h2>
        </div>


        {{-- 店舗写真・料理写真 --}}
        <div class="grid grid-cols-2 gap-6 mb-6">

            {{-- 店舗写真 --}}
            <div class="flex flex-col items-center justify-center">

                @if ($restaurant->store_image)
                <img
                    src="{{ asset('storage/' . $restaurant->store_image) }}"
                    alt="店舗写真"
                    class="w-full h-48 object-contain">
                @else
                <div class="h-48 flex items-center justify-center">
                    <span class="text-stone-400">PHOTO</span>
                </div>
                @endif

                <p>店舗写真</p>

            </div>

            {{-- 料理写真 --}}
            <div class="flex flex-col items-center justify-center">

                @if (count($foodImages) > 0)
                <div class="flex flex-wrap justify-center gap-2">

                    @foreach ($foodImages as $foodImage)
                    <img
                        src="{{ asset('storage/' . $foodImage) }}"
                        alt="料理写真"
                        class="w-32 h-32 object-contain">
                    @endforeach

                </div>
                @else
                <div class="h-48 flex items-center justify-center">
                    <span class="text-stone-400">PHOTO</span>
                </div>
                @endif

                <p>料理写真</p>

            </div>

        </div>


        {{-- 店舗基本情報 --}}
        <div class="space-y-2 mb-6">

            <p>住所：{{ $restaurant->address }}</p>

            <p>店休日：{{ $restaurant->closed_days ?? '未設定' }}</p>

            <p>
                価格帯：
                {{ $restaurant->price_min ?? '未設定' }}
                ～
                {{ $restaurant->price_max ?? '未設定' }} 円
            </p>
            <p>ジャンル：{{ $genres->implode('、') }}</p>

            <p>
                健康ランチ手当対象：
                {{ $restaurant->is_healthy_lunch_eligible ? '有' : '無' }}
            </p>
            {{-- 平均評価 --}}
            <p>
                評価：
                @if ($averageRating !== null)
                @for ($i = 1; $i <= 5; $i++)
                    @if ($i <=round($averageRating))
                    ★
                    @else
                    ☆
                    @endif
                    @endfor
                    @else
                    評価なし
                    @endif
                    </p>

        </div>


        {{-- お気に入り・領収書提出の表示領域 --}}
        <div class="border-y border-stone-200 py-4">

            @if (auth()->user()->role === 'employee')

            <div class="flex items-center justify-between">

                @if ($isFavorite)

                <form method="POST"
                    action="{{ route('restaurants.favorite.destroy', $restaurant) }}">

                    @csrf
                    @method('DELETE')

                    <button type="submit"
                        class="border border-stone-300 rounded-lg px-4 py-2">
                        お気に入り解除
                    </button>

                </form>

                @else

                <form method="POST"
                    action="{{ route('restaurants.favorite.store', $restaurant) }}">

                    @csrf

                    <button type="submit"
                        class="border border-stone-300 rounded-lg px-4 py-2">
                        お気に入り登録
                    </button>

                </form>

                @endif

                <p>登録人数：{{ $favoriteCount }}人</p>

            </div>

            @endif

        </div>



        {{-- 口コミ表示領域 --}}
        <section class="mt-6">

            <h2 class="text-lg font-bold mb-3">
                口コミ
            </h2>

            @forelse ($reviews as $review)

            <div class="border border-stone-200 rounded-lg p-4 mb-3">

                <p>
                    口コミ内容：{{ $review->comment }}
                </p>

            </div>

            @empty

            <p>口コミはありません。</p>

            @endforelse

            {{-- 口コミのページ切替 --}}
            {{ $reviews->links() }}

        </section>



    </main>

</x-layouts.app>