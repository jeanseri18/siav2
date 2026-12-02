{{-- TinyMCE : éditeur type WordPress avec insertion d'images (fichier / drag & drop / collage) --}}
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.0/tinymce.min.js" referrerpolicy="origin"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof tinymce === 'undefined') {
        console.error('TinyMCE non chargé');
        return;
    }

    var uploadUrl = @json(route('guides.upload-image'));
    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function utf8ToBase64(str) {
        return btoa(unescape(encodeURIComponent(str)));
    }

    function uploadBlob(blob, filename, progress) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', uploadUrl);
            xhr.withCredentials = true;
            xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            xhr.upload.onprogress = function (e) {
                if (progress && e.lengthComputable) {
                    progress(e.loaded / e.total * 100);
                }
            };

            xhr.onload = function () {
                if (xhr.status < 200 || xhr.status >= 300) {
                    var msg = 'Erreur upload (' + xhr.status + ')';
                    try {
                        var err = JSON.parse(xhr.responseText);
                        if (err.message) msg = err.message;
                        else if (err.errors && err.errors.file) msg = err.errors.file[0];
                    } catch (e) {}
                    reject(msg);
                    return;
                }
                try {
                    var json = JSON.parse(xhr.responseText);
                    if (!json || !json.location) {
                        reject('Réponse serveur invalide');
                        return;
                    }
                    resolve(json.location);
                } catch (e) {
                    reject('Réponse JSON invalide');
                }
            };

            xhr.onerror = function () {
                reject('Échec réseau lors du téléversement');
            };

            // Nom ASCII sûr (apostrophes / accents → 403 Apache Hostinger)
            var safeName = String(filename || 'image.png')
                .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-zA-Z0-9._-]+/g, '-')
                .replace(/^-+|-+$/g, '') || 'image.png';
            if (!/\.(jpe?g|png|gif|webp)$/i.test(safeName)) {
                safeName += '.png';
            }

            var formData = new FormData();
            formData.append('file', blob, safeName);
            xhr.send(formData);
        });
    }

    function sanitizeCoverInput() {
        var input = document.getElementById('image_couverture');
        if (!input || !input.files || !input.files[0]) return;
        var file = input.files[0];
        var ext = (file.name.split('.').pop() || 'jpg').toLowerCase().replace(/[^a-z0-9]/g, '') || 'jpg';
        var safe = new File([file], 'couverture.' + ext, { type: file.type || 'image/jpeg' });
        var dt = new DataTransfer();
        dt.items.add(safe);
        input.files = dt.files;
    }

    tinymce.init({
        selector: '#guide-contenu',
        license_key: 'gpl',
        height: 560,
        menubar: 'file edit view insert format tools table',
        plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount',
        toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image insertimage | media table | removeformat | code fullscreen',
        toolbar_mode: 'wrap',
        branding: false,
        promotion: false,
        content_style: 'body{font-family:Segoe UI,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.65} img{max-width:100%;height:auto;border-radius:6px}',
        image_title: true,
        image_description: false,
        image_dimensions: true,
        image_caption: true,
        image_advtab: true,
        image_uploadtab: true,
        automatic_uploads: true,
        images_reuse_filename: false,
        images_file_types: 'jpeg,jpg,png,gif,webp',
        file_picker_types: 'image',
        paste_data_images: true,
        relative_urls: false,
        remove_script_host: false,
        convert_urls: false,
        images_upload_handler: function (blobInfo, progress) {
            return uploadBlob(blobInfo.blob(), blobInfo.filename(), progress);
        },
        file_picker_callback: function (callback, value, meta) {
            if (meta.filetype !== 'image') return;

            var input = document.createElement('input');
            input.setAttribute('type', 'file');
            input.setAttribute('accept', 'image/jpeg,image/jpg,image/png,image/gif,image/webp');
            input.onchange = function () {
                var file = this.files[0];
                if (!file) return;

                var reader = new FileReader();
                reader.onload = function () {
                    var id = 'blobid' + (new Date()).getTime();
                    var blobCache = tinymce.activeEditor.editorUpload.blobCache;
                    var base64 = reader.result.split(',')[1];
                    var blobInfo = blobCache.create(id, file, base64);
                    blobCache.add(blobInfo);

                    callback(blobInfo.blobUri(), { title: file.name, alt: 'Image' });

                    uploadBlob(file, file.name).then(function (url) {
                        var editor = tinymce.activeEditor;
                        var imgs = editor.getBody().querySelectorAll('img[src="' + blobInfo.blobUri() + '"]');
                        imgs.forEach(function (img) {
                            img.setAttribute('src', url);
                            img.removeAttribute('data-mce-src');
                        });
                        editor.nodeChanged();
                        editor.save();
                    }).catch(function (err) {
                        tinymce.activeEditor.notificationManager.open({
                            text: 'Upload image échoué : ' + err,
                            type: 'error',
                            timeout: 5000
                        });
                    });
                };
                reader.readAsDataURL(file);
            };
            input.click();
        },
        setup: function (editor) {
            editor.ui.registry.addButton('insertimage', {
                text: 'Image',
                icon: 'image',
                tooltip: 'Insérer une image depuis votre ordinateur',
                onAction: function () {
                    var input = document.createElement('input');
                    input.type = 'file';
                    input.accept = 'image/jpeg,image/jpg,image/png,image/gif,image/webp';
                    input.onchange = function () {
                        var file = this.files[0];
                        if (!file) return;

                        editor.notificationManager.open({
                            text: 'Téléversement de l’image…',
                            type: 'info',
                            timeout: 2000
                        });

                        uploadBlob(file, file.name).then(function (url) {
                            editor.insertContent(
                                '<p><img src="' + url + '" alt="Image" style="max-width:100%;height:auto;" /></p>'
                            );
                            editor.save();
                            editor.notificationManager.open({
                                text: 'Image ajoutée',
                                type: 'success',
                                timeout: 2000
                            });
                        }).catch(function (err) {
                            editor.notificationManager.open({
                                text: 'Erreur : ' + err,
                                type: 'error',
                                timeout: 5000
                            });
                        });
                    };
                    input.click();
                }
            });

            editor.on('change keyup SetContent', function () {
                editor.save();
            });

            editor.on('drop', function (e) {
                var dataTransfer = e.dataTransfer;
                if (!dataTransfer || !dataTransfer.files || !dataTransfer.files.length) return;

                var files = Array.prototype.slice.call(dataTransfer.files).filter(function (f) {
                    return /^image\//.test(f.type);
                });
                if (!files.length) return;

                e.preventDefault();
                files.forEach(function (file) {
                    uploadBlob(file, file.name).then(function (url) {
                        editor.insertContent(
                            '<p><img src="' + url + '" alt="Image" style="max-width:100%;height:auto;" /></p>'
                        );
                        editor.save();
                    }).catch(function (err) {
                        editor.notificationManager.open({
                            text: 'Drop image échoué : ' + err,
                            type: 'error'
                        });
                    });
                });
            });
        }
    });

    var form = document.getElementById('guide-form');
    if (form) {
        form.addEventListener('submit', function (e) {
            var editor = tinymce.get('guide-contenu');
            if (editor) {
                editor.save();
                // Uploader d'éventuelles images blob restantes avant envoi
                e.preventDefault();
                sanitizeCoverInput();

                editor.uploadImages().then(function () {
                    var html = editor.getContent();
                    var b64 = document.getElementById('contenu_b64');
                    if (b64) b64.value = utf8ToBase64(html);
                    HTMLFormElement.prototype.submit.call(form);
                }).catch(function (err) {
                    alert('Impossible de téléverser toutes les images : ' + (err || 'erreur'));
                });
            } else {
                sanitizeCoverInput();
                var ta = document.getElementById('guide-contenu');
                var b64 = document.getElementById('contenu_b64');
                if (ta && b64) b64.value = utf8ToBase64(ta.value || '');
            }
        });
    }
});
</script>
