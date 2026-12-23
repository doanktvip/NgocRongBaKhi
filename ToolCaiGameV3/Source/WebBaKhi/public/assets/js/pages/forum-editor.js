(function () {
    const editorEl = document.getElementById('quill-editor');
    const hiddenInput = document.getElementById('post-content-input');
    const form = document.getElementById('forum-create-form');
    if (!editorEl || !hiddenInput || !form || typeof Quill === 'undefined') {
        return;
    }

    const uploadUrl = editorEl.dataset.uploadUrl || '';
    const csrfToken = editorEl.dataset.csrfToken || '';
    const contentMin = parseInt(editorEl.dataset.contentMin || '10', 10);
    const contentMax = parseInt(editorEl.dataset.contentMax || '5000', 10);

    const quill = new Quill(editorEl, {
        theme: 'snow',
        placeholder: 'Viết nội dung bài viết của bạn...',
        modules: {
            toolbar: {
                container: [
                    [{ header: [2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ color: [] }],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['blockquote', 'code-block'],
                    ['link', 'image'],
                    ['clean']
                ],
                handlers: {
                    image: function () {
                        const input = document.createElement('input');
                        input.setAttribute('type', 'file');
                        input.setAttribute('accept', 'image/jpeg,image/png,image/webp,image/gif');
                        input.click();

                        input.onchange = async function () {
                            const file = input.files && input.files[0];
                            if (!file) return;

                            const formData = new FormData();
                            formData.append('image', file);

                            try {
                                const res = await fetch(uploadUrl, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': csrfToken
                                    },
                                    body: formData,
                                    credentials: 'same-origin'
                                });
                                const data = await res.json();
                                if (!res.ok || !data.url) {
                                    alert(data.error || 'Không thể tải ảnh lên.');
                                    return;
                                }
                                const range = quill.getSelection(true);
                                quill.insertEmbed(range.index, 'image', data.url);
                                quill.setSelection(range.index + 1);
                            } catch (err) {
                                alert('Lỗi kết nối khi tải ảnh lên.');
                            }
                        };
                    }
                }
            }
        }
    });

    const initialEl = document.getElementById('quill-initial-html');
    if (initialEl && initialEl.textContent) {
        try {
            const initialHtml = JSON.parse(initialEl.textContent);
            if (typeof initialHtml === 'string' && initialHtml !== '') {
                quill.clipboard.dangerouslyPasteHTML(initialHtml);
            }
        } catch (err) {
            console.error('Không thể nạp nội dung khởi tạo cho trình soạn thảo:', err);
        }
    }

    form.addEventListener('submit', function (e) {
        const plainLen = quill.getText().trim().length;
        if (plainLen < contentMin || plainLen > contentMax) {
            e.preventDefault();
            alert('Nội dung bài viết phải từ ' + contentMin + ' đến ' + contentMax + ' ký tự.');
            return;
        }
        hiddenInput.value = quill.root.innerHTML;
    });
})();
