
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>店舗情報登録</title>

    <style>
        .modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.4);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal[hidden] {
            display: none;
        }

        .modal-content {
            position: relative;
            width: 320px;
            max-height: 80vh;
            overflow-y: auto;
            padding: 20px;
            background: white;
            border: 1px solid #999;
            text-align: center;
        }

        .close-button {
            position: absolute;
            top: 8px;
            right: 10px;
            border: none;
            background: none;
            font-size: 24px;
            cursor: pointer;
        }

        .preview-area {
            width: 200px;
            height: 130px;
            margin: 20px auto;
            border: 2px solid #555;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .preview-area img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .food-preview-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin: 20px 0;
        }

        .food-preview-item {
            display: flex;
            align-items: center;
            gap: 10px;
            text-align: left;
        }

        .food-preview-item img {
            width: 65px;
            height: 55px;
            object-fit: cover;
        }

        .food-preview-item span {
            overflow-wrap: anywhere;
        }

        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 20px;
        }

        .selected-file-row {
            display: flex;
            align-items: center;
            gap: 5px;
            margin: 5px 0;
        }

        .selected-file-row input {
            width: 220px;
        }

        .remove-file {
            border: none;
            background: none;
            color: red;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
        }
        .genre-select-button {
            padding: 8px 16px;
            border: 1px solid #888;
            background: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .genre-list {
            display: none;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 10px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .genre-list.open {
            display: flex;
        }

        .genre-option {
            padding: 6px 12px;
            border: 1px solid #aaa;
            background: white;
            border-radius: 15px;
            cursor: pointer;
        }

        .genre-option.selected {
            background: #d6eaff;
            border-color: #4285c5;
            color: #17558c;
        }

        .selected-genres {
            margin-top: 10px;
        }
        /* 店休日ボタン */
        .closed-days-list {
            display: flex;
            gap: 5px;
            margin-top: 8px;
        }

        .closed-day-button {
            width: 40px;
            height: 40px;
            border: 1px solid #aaa;
            border-radius: 5px;
            background: white;
            cursor: pointer;
            font-size: 14px;
        }

        .closed-day-button.selected {
            background: #d6eaff;
            border-color: #4285c5;
            color: #17558c;
        }
    </style>
</head>

<body>
    <h1>店舗情報登録</h1>

    <form
        method="POST"
        action="{{ route('restaurants.store') }}"
        enctype="multipart/form-data"
    >
        @csrf

        <!-- 店舗名 -->
        <div>
            <label for="name">店舗名 <span>必須</span></label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name') }}"
                maxlength="150"
                required
            >
            @error('name')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <!-- 住所 -->
        <div>
            <label for="address">住所 <span>必須</span></label>
            <input
                type="text"
                id="address"
                name="address"
                value="{{ old('address') }}"
                maxlength="255"
                required
            >
            @error('address')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <!-- 電話番号 -->
        <div>
            <label for="phone_number">電話番号</label>
            <input
                type="tel"
                id="phone_number"
                name="phone_number"
                value="{{ old('phone_number') }}"
                maxlength="20"
            >
            @error('phone_number')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <!-- 店休日 -->
        <div>
            <label>店休日</label>

            <div class="closed-days-list">
                @foreach (['月', '火', '水', '木', '金', '土', '日'] as $day)
                    <button
                        type="button"
                        class="closed-day-button"
                        data-day="{{ $day }}"
                        onclick="toggleClosedDay(this)"
                    >
                        {{ $day }}
                    </button>
                @endforeach
            </div>

            <!-- Laravelに送信する値 -->
            <input
                type="hidden"
                id="closed_days"
                name="closed_days"
                value="{{ old('closed_days') }}"
            >

            @error('closed_days')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <!-- 価格帯 -->
        <div>
            <label>価格帯</label>

            <div>
                <label for="price_min">￥</label>
                <input
                    type="number"
                    id="price_min"
                    name="price_min"
                    value="{{ old('price_min', 0) }}"
                    min="0"
                >

                <span>～</span>

                <label for="price_max"></label>
                <input
                    type="number"
                    id="price_max"
                    name="price_max"
                    value="{{ old('price_max' , 100) }}"
                    min="100"
                >
            </div>

            @error('price_min')
                <p>{{ $message }}</p>
            @enderror

            @error('price_max')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <!-- ジャンル -->
        <div>
            <label>ジャンル <span>必須</span></label>

            <!-- ジャンル選択ボタン -->
            <div>
                <button
                    type="button"
                    class="genre-select-button"
                    onclick="toggleGenreList()"
                >
                    ジャンルを選択
                </button>
            </div>
            <!-- ジャンル一覧 -->
            <div id="genreList" class="genre-list">
                @foreach ($genres as $genre)
                    <button
                        type="button"
                        class="genre-option"
                        data-id="{{ $genre->id }}"
                        data-name="{{ $genre->name }}"
                        onclick="toggleGenre(this)"
                    >
                        {{ $genre->name }}
                    </button>
                @endforeach
            </div>

            <!-- Laravelに送信する値 -->
            @for ($i = 1; $i <= 5; $i++)
                <input
                    type="hidden"
                    id="genre_id_{{ $i }}"
                    name="genre_id_{{ $i }}"
                    value="{{ old('genre_id_' . $i) }}"
                >

                @error('genre_id_' . $i)
                    <p>{{ $message }}</p>
                @enderror
            @endfor

            <p id="genreError" style="color: red;"></p>
        </div>

        <!-- 店舗写真 -->
        <div>
            <label>店舗写真</label>

            <div id="storeFileList"></div>

            <button
                type="button"
                onclick="openPhotoDialog('store')"
            >
                ファイルを選択
            </button>

            <!-- 実際に送信する入力欄 -->
            <input
                type="file"
                id="store_image"
                name="store_image"
                accept="image/*"
                hidden
            >

            <!-- 写真選択用 -->
            <input
                type="file"
                id="store_picker"
                accept="image/*"
                hidden
            >

            @error('store_image')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <!-- 料理写真 -->
        <div>
            <label>料理写真（最大5枚）</label>

            <div id="foodFileList"></div>

            <button
                type="button"
                onclick="openPhotoDialog('food')"
            >
                ファイルを選択
            </button>

            <!-- 実際に送信する入力欄 -->
            <input
                type="file"
                id="food_images"
                name="food_images[]"
                accept="image/*"
                multiple
                hidden
            >

            <!-- 写真選択用 -->
            <input
                type="file"
                id="food_picker"
                accept="image/*"
                hidden
            >

            @error('food_images')
                <p>{{ $message }}</p>
            @enderror

            @error('food_images.*')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <!-- 登録・キャンセルボタン -->
        <div>
            <button type="submit">登録</button>

            <a href="{{ route('home') }}">キャンセル</a>
        </div>

        <!-- 写真確認ポップアップ -->
        <div id="photoModal" class="modal" hidden>
            <div class="modal-content">

                <button
                    type="button"
                    class="close-button"
                    onclick="closePhotoDialog()"
                >
                    ×
                </button>

                <h3 id="modalTitle">写真</h3>

                <!-- 写真プレビュー -->
                <div class="preview-area">
                    <img
                        id="previewImage"
                        src=""
                        alt="選択した写真"
                    >
                </div>

                <div class="modal-buttons">
                    <button
                        type="button"
                        onclick="reselectPhoto()"
                    >
                        再選択
                    </button>

                    <button
                        type="button"
                        onclick="confirmPhoto()"
                    >
                        登録
                    </button>
                </div>

            </div>
        </div>

    </form>

    <script>
        const storeInput = document.getElementById('store_image');
        const foodInput = document.getElementById('food_images');

        const storePicker = document.getElementById('store_picker');
        const foodPicker = document.getElementById('food_picker');

        // 確定済みの写真
        let storeFile = null;
        let foodFiles = [];

        // ポップアップ内で選択中の写真
        let pendingStore = null;
        let pendingFood = [];

        let currentType = null;
        let previewUrls = [];

        // 写真選択画面を開く
        function openPhotoDialog(type) {
            currentType = type;

            // 料理写真が5枚登録済みなら追加できない
            if (type === 'food' && foodFiles.length >= 5) {
                alert('料理写真は最大5枚までです。');
                return;
            }

            document.getElementById('modalTitle').textContent =
                type === 'store' ? '店舗写真' : '料理写真';

            // 選択中の写真を初期化
            if (type === 'store') {
                pendingStore = storeFile;
            } else {
                pendingFood = null;
            }

            // 写真選択画面を開く
            reselectPhoto();
        }

        // ファイルを選択する
        function reselectPhoto() {
            const picker = currentType === 'store'
                ? storePicker
                : foodPicker;

            // 同じファイルを再選択できるようにする
            picker.value = '';

            picker.onchange = function () {
                if (this.files.length === 0) {
                    return;
                }

                const selected = this.files[0];

                if (currentType === 'store') {
                    pendingStore = selected;
                } else {
                    pendingFood = selected;
                }

                showPreview();
            };

            picker.click();
        }

        // 写真プレビューを表示
        function showPreview() {
            clearPreviewUrls();

            const previewImage = document.getElementById('previewImage');

            const file = currentType === 'store'
                ? pendingStore
                : pendingFood;

            if (!file) {
                return;
            }

            const url = URL.createObjectURL(file);
            previewUrls.push(url);

            previewImage.src = url;

            document.getElementById('photoModal').hidden = false;
        }

        // 写真を確定
        function confirmPhoto() {
            if (currentType === 'store') {
                if (!pendingStore) {
                    return;
                }

                storeFile = pendingStore;

                syncStoreInput();
                renderStoreFile();

            } else {
                if (!pendingFood) {
                    return;
                }

                // 最大5枚まで追加
                if (foodFiles.length >= 5) {
                    alert('料理写真は最大5枚までです。');
                    return;
                }

                foodFiles.push(pendingFood);

                syncFoodInput();
                renderFoodFiles();
            }

            closeModal();
        }

        // 店舗写真を送信用入力欄に反映
        function syncStoreInput() {
            const data = new DataTransfer();

            if (storeFile) {
                data.items.add(storeFile);
            }

            storeInput.files = data.files;
        }

        // 料理写真を送信用入力欄に反映
        function syncFoodInput() {
            const data = new DataTransfer();

            foodFiles.forEach(file => {
                data.items.add(file);
            });

            foodInput.files = data.files;
        }

        // 店舗写真の表示
        function renderStoreFile() {
            const area = document.getElementById('storeFileList');
            area.innerHTML = '';

            if (!storeFile) return;

            const item = createFileItem(storeFile.name, () => {
                storeFile = null;

                syncStoreInput();
                renderStoreFile();
            });

            area.appendChild(item);
        }

        // 料理写真の表示
        function renderFoodFiles() {
            const area = document.getElementById('foodFileList');
            area.innerHTML = '';

            foodFiles.forEach((file, index) => {
                const item = createFileItem(file.name, () => {
                    foodFiles.splice(index, 1);

                    syncFoodInput();
                    renderFoodFiles();
                });

                area.appendChild(item);
            });
        }

        // ファイル名と削除ボタンを作成
        function createFileItem(fileName, removeFunction) {
            const item = document.createElement('div');
            item.className = 'selected-file-row';

            const name = document.createElement('input');
            name.type = 'text';
            name.value = fileName;
            name.readOnly = true;

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'remove-file';
            remove.textContent = '×';
            remove.title = '写真を削除';

            remove.addEventListener('click', removeFunction);

            item.appendChild(name);
            item.appendChild(remove);

            return item;
        }

        // ポップアップを閉じる（未確定の変更は破棄）
        function closePhotoDialog() {
            closeModal();
        }

        // ポップアップを閉じる共通処理
        function closeModal() {
            document.getElementById('photoModal').hidden = true;

            clearPreviewUrls();

            document.getElementById('previewImage').src = '';
            document.getElementById('foodPreview').innerHTML = '';

            pendingStore = null;
            pendingFood = [];
            currentType = null;
        }

        // プレビュー画像のURLを解放
        function clearPreviewUrls() {
            previewUrls.forEach(url => {
                URL.revokeObjectURL(url);
            });

            previewUrls = [];
        }

        // 最初の表示
        renderStoreFile();
        renderFoodFiles();

        // 選択中のジャンル
        let selectedGenreIds = [];

        // ジャンル一覧の開閉
        function toggleGenreList() {
            document.getElementById('genreList')
                .classList.toggle('open');
        }

        // ジャンルの選択・解除
        function toggleGenre(button) {
            const id = button.dataset.id;

            if (selectedGenreIds.includes(id)) {
                // 選択解除
                selectedGenreIds = selectedGenreIds.filter(
                    genreId => genreId !== id
                );

                button.classList.remove('selected');

            } else {
                // 最大5つまで
                if (selectedGenreIds.length >= 5) {
                    alert('ジャンルは最大5つまで選択できます。');
                    return;
                }

                selectedGenreIds.push(id);
                button.classList.add('selected');
            }

            updateSelectedGenres();
        }

        // 選択内容を送信欄に反映
        function updateSelectedGenres() {

            // Laravelに送信する値
            for (let i = 1; i <= 5; i++) {
                document.getElementById(
                    `genre_id_${i}`
                ).value = selectedGenreIds[i - 1] || '';
            }

            document.getElementById('genreError').textContent = '';
        }

        // 前回入力したジャンルを復元
        function initializeGenres() {
            for (let i = 1; i <= 5; i++) {
                const id = document.getElementById(`genre_id_${i}`).value;

                if (id && !selectedGenreIds.includes(id)) {
                    selectedGenreIds.push(id);

                    const button = document.querySelector(
                        `.genre-option[data-id="${id}"]`
                    );

                    if (button) {
                        button.classList.add('selected');
                    }
                }
            }

            updateSelectedGenres();
        }

        // ジャンル未選択での送信を防ぐ
        document.querySelector('form').addEventListener('submit', function(event) {
            if (selectedGenreIds.length === 0) {
                event.preventDefault();
                document.getElementById('genreError').textContent =
                    'ジャンルを1つ以上選択してください。';
            }
        });

        // 選択中の店休日
        let selectedClosedDays = [];

        // 店休日の選択・解除
        function toggleClosedDay(button) {
            const day = button.dataset.day;

            if (selectedClosedDays.includes(day)) {
                // 選択解除
                selectedClosedDays = selectedClosedDays.filter(
                    selectedDay => selectedDay !== day
                );

                button.classList.remove('selected');

            } else {
                // 選択
                selectedClosedDays.push(day);
                button.classList.add('selected');
            }

            updateClosedDays();
        }

        // 選択内容を送信欄に反映
        function updateClosedDays() {
            document.getElementById('closed_days').value =
                selectedClosedDays.join('、');
        }

        // 前回入力した店休日を復元
        function initializeClosedDays() {
            const oldValue = document.getElementById('closed_days').value;

            if (oldValue) {
                selectedClosedDays = oldValue.split('、');
            }

            document.querySelectorAll('.closed-day-button').forEach(button => {
                if (selectedClosedDays.includes(button.dataset.day)) {
                    button.classList.add('selected');
                }
            });
        }

        initializeClosedDays();
        initializeGenres();
    </script>

</body>
</html>
