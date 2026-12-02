{{-- 確認ポップアップと写真プレビューの動き。JavaScriptが使えない場合も、フォームはそのまま送信できる --}}
<script>
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-open-dialog]');
        if (trigger) {
            event.preventDefault();
            document.getElementById(trigger.dataset.openDialog)?.showModal();
            return;
        }

        if (event.target.closest('[data-close-dialog]')) {
            event.target.closest('dialog').close();
            return;
        }

        const field = event.target.closest('[data-photo-field]');
        if (!field) {
            return;
        }
        const input = field.querySelector('[data-photo-input]');
        const dialog = field.querySelector('[data-photo-dialog]');

        if (event.target.closest('[data-photo-confirm]')) {
            field.querySelector('[data-photo-name]').textContent = input.files[0]?.name ?? '';
            field.querySelector('[data-photo-clear]').hidden = false;
            dialog.close();
        } else if (event.target.closest('[data-photo-reselect]')) {
            input.click();
        } else if (event.target.closest('[data-photo-cancel]')) {
            clearPhoto(field);
            dialog.close();
        } else if (event.target.closest('[data-photo-clear]')) {
            clearPhoto(field);
        }
    });

    document.addEventListener('change', (event) => {
        const input = event.target.closest('[data-photo-input]');
        if (!input) {
            return;
        }
        const field = input.closest('[data-photo-field]');
        if (!input.files.length) {
            clearPhoto(field);
            return;
        }
        field.querySelector('[data-photo-preview]').src = URL.createObjectURL(input.files[0]);
        field.querySelector('[data-photo-dialog]').showModal();
    });

    function clearPhoto(field) {
        field.querySelector('[data-photo-input]').value = '';
        field.querySelector('[data-photo-name]').textContent = '';
        field.querySelector('[data-photo-clear]').hidden = true;
        field.querySelector('[data-photo-preview]').removeAttribute('src');
    }
</script>
