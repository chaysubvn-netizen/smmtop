<!-- TinyMCE Editor -->
<script src="{{ asset('tinymce_8.3.0/tinymce/js/tinymce/tinymce.min.js') }}"></script>
<script>
    var $ = jQuery;

    // TinyMCE instances
    let alertEditor, modalEditor, termsEditor;

    // Initialize TinyMCE function
    function initTinyMCE() {
        // Common TinyMCE configuration
        const commonConfig = {
            height: 400,
            menubar: false,
            // Chỉ sử dụng các plugin miễn phí có sẵn trong Community Edition
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic underline | forecolor backcolor | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'removeformat | link | code | fullscreen',
            content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; font-size: 14px; }',
            branding: false,
            promotion: false,
            // Tắt yêu cầu license key cho Community Edition
            license_key: 'gpl',
            setup: function (editor) {
                // Auto-update preview on content change
                editor.on('input', function () {
                    updatePreview(editor.id);
                });
                editor.on('change', function () {
                    updatePreview(editor.id);
                });
            }
        };

        // Update preview function
        function updatePreview(editorId) {
            const editor = tinymce.get(editorId);
            if (!editor) return;

            const content = editor.getContent() || 'Nhập nội dung để xem trước...';

            if (editorId === 'alert_notification') {
                $('#alert-preview').html(content);
            } else if (editorId === 'modal_notification') {
                $('#modal-preview').html(content);
            } else if (editorId === 'terms_of_service') {
                $('#terms-preview').html(content);
            }
        }

        // Initialize Alert Notification Editor
        if (document.getElementById('alert_notification') && !tinymce.get('alert_notification')) {
            tinymce.init({
                ...commonConfig,
                selector: '#alert_notification',
                height: 400,
                init_instance_callback: function (editor) {
                    alertEditor = editor;
                    // Set initial preview
                    const initialContent = editor.getContent() || 'Nhập nội dung để xem trước...';
                    $('#alert-preview').html(initialContent);
                }
            });
        } else if (tinymce.get('alert_notification')) {
            // Update preview if editor already exists
            alertEditor = tinymce.get('alert_notification');
            const initialContent = alertEditor.getContent() || 'Nhập nội dung để xem trước...';
            $('#alert-preview').html(initialContent);
        }

        // Initialize Modal Notification Editor
        if (document.getElementById('modal_notification') && !tinymce.get('modal_notification')) {
            tinymce.init({
                ...commonConfig,
                selector: '#modal_notification',
                height: 450,
                init_instance_callback: function (editor) {
                    modalEditor = editor;
                    // Set initial preview
                    const initialContent = editor.getContent() || 'Nhập nội dung để xem trước...';
                    $('#modal-preview').html(initialContent);
                }
            });
        } else if (tinymce.get('modal_notification')) {
            // Update preview if editor already exists
            modalEditor = tinymce.get('modal_notification');
            const initialContent = modalEditor.getContent() || 'Nhập nội dung để xem trước...';
            $('#modal-preview').html(initialContent);
        }

        // Initialize Terms of Service Editor
        if (document.getElementById('terms_of_service') && !tinymce.get('terms_of_service')) {
            tinymce.init({
                ...commonConfig,
                selector: '#terms_of_service',
                height: 600,
                init_instance_callback: function (editor) {
                    termsEditor = editor;
                    // Set initial preview
                    const initialContent = editor.getContent() || 'Nhập nội dung để xem trước...';
                    $('#terms-preview').html(initialContent);
                }
            });
        } else if (tinymce.get('terms_of_service')) {
            // Update preview if editor already exists
            termsEditor = tinymce.get('terms_of_service');
            const initialContent = termsEditor.getContent() || 'Nhập nội dung để xem trước...';
            $('#terms-preview').html(initialContent);
        }
    }

    $(document).ready(function () {

        // Initialize TinyMCE
        if (typeof tinymce !== 'undefined') {
            setTimeout(function () {
                initTinyMCE();
            }, 300);
        } else {
            // Wait for TinyMCE to load
            let attempts = 0;
            const checkTinyMCE = setInterval(function () {
                attempts++;
                if (typeof tinymce !== 'undefined') {
                    clearInterval(checkTinyMCE);
                    setTimeout(function () {
                        initTinyMCE();
                    }, 300);
                } else if (attempts > 50) {
                    clearInterval(checkTinyMCE);
                    console.error('TinyMCE failed to load');
                }
            }, 200);
        }

        // Handle form submission with loading state
        $('#systemSettingsForm').on('submit', function (e) {
            e.preventDefault();

            // Save all TinyMCE editors to their textareas before submit
            if (typeof tinymce !== 'undefined') {
                // Get all active editors and save them
                const editorIds = ['alert_notification', 'modal_notification', 'terms_of_service'];

                editorIds.forEach(function (editorId) {
                    const editor = tinymce.get(editorId);
                    if (editor) {
                        try {
                            editor.save(); // Save content to textarea
                        } catch (e) {
                            console.warn('Failed to save editor:', editorId, e);
                        }
                    }
                });

                // Also trigger save for any other TinyMCE editors that might exist
                try {
                    tinymce.triggerSave();
                } catch (e) {
                    console.warn('Failed to trigger save for all editors:', e);
                }
            }

            var form = $(this);
            var formData = new FormData(form[0]);
            var submitBtn = form.find('button[type="submit"]');
            var originalBtnHtml = submitBtn.html();

            // Fix boolean fields - explicitly set checkbox values
            formData.set('recaptcha_enabled', $('#recaptcha_enabled').is(':checked') ? '1' : '0');
            formData.set('smtp_enabled', $('#smtp_enabled').is(':checked') ? '1' : '0');
            formData.set('google_login_enabled', $('#google_login_enabled').is(':checked') ? '1' : '0');
            formData.set('telegram_enabled', $('#telegram_enabled').is(':checked') ? '1' : '0');
            formData.set('zalo_enabled', $('#zalo_enabled').is(':checked') ? '1' : '0');
            formData.set('support_popup_enabled', $('#support_popup_enabled').is(':checked') ? '1' :
                '0');
            formData.set('alert_notification_enabled', $('#alert_notification_enabled').is(':checked') ?
                '1' : '0');
            formData.set('modal_notification_enabled', $('#modal_notification_enabled').is(':checked') ?
                '1' : '0');
            formData.set('enable_landing_page', $('#enable_landing_page').is(':checked') ? '1' : '0');

            $.ajax({
                url: form.attr('action'),
                type: form.attr('method'),
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                beforeSend: function () {
                    submitBtn.html(
                        '<span class="spinner-border spinner-border-sm me-2"></span>Đang lưu...'
                    );
                    submitBtn.prop('disabled', true);
                },
                success: function (response) {
                    submitBtn.html(originalBtnHtml);
                    submitBtn.prop('disabled', false);

                    quyetcoder2k3Toast.show('success', 'Thành công', 'Cập nhật cài đặt thành công!');
                    setTimeout(() => location.reload(), 1500);
                },
                error: function (xhr) {
                    submitBtn.html(originalBtnHtml);
                    submitBtn.prop('disabled', false);

                    var message = 'Đã có lỗi xảy ra';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        var errors = xhr.responseJSON.errors;
                        message = Object.values(errors).flat().join('<br>');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }

                    quyetcoder2k3Toast.show('error', 'Thất bại', message);
                }
            });
        });

        // Preview image before upload
        $('input[type="file"][accept="image/*"]').on('change', function () {
            var input = this;
            var file = input.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    var preview = $(input).closest('.mb-4, .mb-3').find('.border.rounded');
                    if (preview.length) {
                        preview.html('<img src="' + e.target.result +
                            '" alt="Preview" style="max-width: 100%; max-height: 150px;" class="img-thumbnail">'
                        );
                    }
                };
                reader.readAsDataURL(file);
            }
        });

        // Update switch label dynamically
        window.updateSwitchLabel = function (checkbox, labelId) {
            const label = document.getElementById(labelId);
            if (!label) return;

            const statusSpan = label.querySelector('.switch-status');
            const descSpan = label.querySelector('.switch-desc');

            if (checkbox.checked) {
                if (labelId === 'admin_single_ip_label') {
                    if (statusSpan) statusSpan.textContent = 'Bật';
                    if (descSpan) descSpan.textContent = 'Chỉ cho phép 1 IP';
                } else if (labelId === 'admin_single_device_label') {
                    if (statusSpan) statusSpan.textContent = 'Bật';
                    if (descSpan) descSpan.textContent = 'Chỉ cho phép 1 thiết bị';
                } else if (labelId === 'client_single_device_label') {
                    if (statusSpan) statusSpan.textContent = 'Bật';
                    if (descSpan) descSpan.textContent = 'Chỉ cho phép 1 thiết bị';
                } else if (labelId === 'enable_landing_page_label') {
                    if (statusSpan) statusSpan.textContent = 'Bật';
                    if (descSpan) descSpan.textContent = 'Đang hiển thị landing page';
                }
            } else {
                if (labelId === 'admin_single_ip_label') {
                    if (statusSpan) statusSpan.textContent = 'Tắt';
                    if (descSpan) descSpan.textContent = 'Cho phép nhiều IP';
                } else if (labelId === 'admin_single_device_label') {
                    if (statusSpan) statusSpan.textContent = 'Tắt';
                    if (descSpan) descSpan.textContent = 'Cho phép nhiều thiết bị';
                } else if (labelId === 'client_single_device_label') {
                    if (statusSpan) statusSpan.textContent = 'Tắt';
                    if (descSpan) descSpan.textContent = 'Cho phép nhiều thiết bị';
                } else if (labelId === 'enable_landing_page_label') {
                    if (statusSpan) statusSpan.textContent = 'Tắt';
                    if (descSpan) descSpan.textContent = 'Đang bỏ qua landing page';
                }
            }
        };

        // Calculate USD examples
        function updateUsdExamples() {
            var rate = parseFloat($('#usd_exchange_rate').val()) || 25000;
            if (rate > 0) {
                $('#usd-example-1').text((100000 / rate).toFixed(5));
                $('#usd-example-2').text((1000000 / rate).toFixed(5));
            }
        }

        // Format USD exchange rate input (remove decimals if whole number)
        $('#usd_exchange_rate').on('blur', function () {
            var value = parseFloat($(this).val());
            if (!isNaN(value) && value > 0) {
                // If it's a whole number, remove decimals
                if (value % 1 === 0) {
                    $(this).val(Math.round(value));
                } else {
                    // Keep up to 4 decimal places
                    $(this).val(value.toFixed(4).replace(/\.?0+$/, ''));
                }
            }
        });

        // Update examples on input change
        $('#usd_exchange_rate').on('input', function () {
            updateUsdExamples();
        });

        // Initial calculation
        updateUsdExamples();

        // Copy URL to clipboard
        window.copyUrl = function (inputId) {
            var url = $('#' + inputId).val();
            if (url) {
                navigator.clipboard.writeText(url).then(function () {
                    quyetcoder2k3Toast.show('success', 'Đã sao chép!', 'URL đã được sao chép vào clipboard');
                }).catch(function () {
                    var textArea = document.createElement("textarea");
                    textArea.value = url;
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                    quyetcoder2k3Toast.show('success', 'Đã sao chép!', 'URL đã được sao chép vào clipboard');
                });
            }
        };



        // Copy code block function
        function copyCodeBlock(codeId) {
            const codeElement = document.getElementById(codeId);
            if (!codeElement) return;

            const codeText = codeElement.textContent || codeElement.innerText;
            const $copyBtn = $(`.code-copy-btn[data-code-id="${codeId}"]`);
            const $copyText = $copyBtn.find('.copy-text');

            navigator.clipboard.writeText(codeText).then(function () {
                // Update button state
                $copyBtn.addClass('copied');
                $copyText.text('Copied!');

                setTimeout(function () {
                    $copyBtn.removeClass('copied');
                    $copyText.text('Copy');
                }, 2000);
            }).catch(function () {
                // Fallback for older browsers
                const textArea = document.createElement("textarea");
                textArea.value = codeText;
                textArea.style.position = "fixed";
                textArea.style.opacity = "0";
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);

                $copyBtn.addClass('copied');
                $copyText.text('Copied!');

                setTimeout(function () {
                    $copyBtn.removeClass('copied');
                    $copyText.text('Copy');
                }, 2000);
            });
        }

        // Make copyCodeBlock available globally
        window.copyCodeBlock = copyCodeBlock;

        // Helper function to escape HTML
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, function (m) { return map[m]; });
        }

        // Update telegram template enabled checkboxes
        $('input[name^="telegram_template_enabled_check"]').on('change', function () {
            const type = $(this).attr('id').replace('telegram_template_enabled_', '');
            $('input[name="telegram_template_enabled[' + type + ']"]').val($(this).is(':checked') ?
                '1' : '0');
        });

        // Initialize editors when tab is shown
        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            const targetId = $(e.target).data('bs-target');
            if (targetId === '#notifications-group' || targetId === '#terms') {
                setTimeout(function () {
                    if (typeof tinymce !== 'undefined') {
                        initTinyMCE();
                    }
                }, 100);
            }
        });
    });

    // Preview Template
    function loadAuthPreview(type) {
        const iframe = $('#auth-preview-iframe');
        const loading = $('#preview-loading');
        let selectedTemplate = '';
        let previewUrl = '';

        if (type === 'landing') {
            selectedTemplate = $('#custom_landing_template').val();
            previewUrl = '{{ route('admin.system-settings.preview-auth') }}?type=landing&template=' +
                selectedTemplate;
        } else {
            selectedTemplate = $('#custom_auth_template').val();
            previewUrl = '{{ route('admin.system-settings.preview-auth') }}?type=' + type + '&template=' +
                selectedTemplate;
        }

        // Function to hide loading and show iframe
        function showPreview() {
            loading.css({
                'display': 'none',
                'z-index': '-1',
                'opacity': '0'
            });
            iframe.css('display', 'block');
        }

        // Show loading and hide iframe
        loading.css({
            'display': 'flex',
            'z-index': '10',
            'opacity': '1'
        });
        iframe.css('display', 'none');

        // Fallback timeout - always hide loading after 2 seconds
        var fallbackTimeout = setTimeout(function () {
            showPreview();
        }, 2000);

        // Reset iframe src to trigger reload
        iframe.attr('src', 'about:blank');

        // Small delay to ensure iframe is ready
        setTimeout(function () {
            iframe.attr('src', previewUrl);

            // Handle iframe load
            iframe.off('load').on('load', function () {
                clearTimeout(fallbackTimeout);

                // Hide loading and show iframe immediately
                showPreview();

                // Try to adjust iframe content if needed
                setTimeout(function () {
                    try {
                        var iframeDoc = iframe[0].contentDocument || iframe[0].contentWindow
                            .document;
                        if (iframeDoc && iframeDoc.body) {
                            // Ensure body doesn't have fixed positioning issues
                            iframeDoc.body.style.overflow = 'hidden';
                        }
                    } catch (e) {
                        // Cross-origin or other error, ignore
                    }
                }, 100);
            });

            // Also check iframe readyState as backup
            var checkInterval = setInterval(function () {
                try {
                    var iframeDoc = iframe[0].contentDocument || iframe[0].contentWindow.document;
                    if (iframeDoc && iframeDoc.readyState === 'complete') {
                        clearInterval(checkInterval);
                        clearTimeout(fallbackTimeout);
                        showPreview();
                    }
                } catch (e) {
                    // Cross-origin, stop checking
                    clearInterval(checkInterval);
                }
            }, 100);

            // Stop checking after 3 seconds
            setTimeout(function () {
                clearInterval(checkInterval);
            }, 3000);
        }, 100);
    }

    // Handle template change
    $('#custom_auth_template').on('change', function () {
        const activeBtn = $('.btn-group button.active[data-preview-type]');
        const previewType = activeBtn.data('preview-type') || 'login';
        if (previewType !== 'landing') {
            loadAuthPreview(previewType);
        }
    });

    $('#custom_landing_template').on('change', function () {
        const activeBtn = $('.btn-group button.active[data-preview-type]');
        const previewType = activeBtn.data('preview-type');
        if (previewType === 'landing') {
            loadAuthPreview('landing');
        }
    });

    // Handle preview type buttons
    $('.btn-group button[data-preview-type]').on('click', function () {
        const previewType = $(this).data('preview-type');

        // Update active state - only within the same button group
        $(this).closest('.btn-group').find('button').removeClass('active');
        $(this).addClass('active');

        // Load preview
        loadAuthPreview(previewType);
    });

    // Load initial preview when tab is shown
    $('#custom-theme-tab').on('shown.bs.tab', function () {
        setTimeout(function () {
            loadAuthPreview('login');
        }, 300);
    });

    // Load preview on page load if tab is active
    if ($('#custom-theme-tab').hasClass('active')) {
        setTimeout(function () {
            loadAuthPreview('login');
        }, 500);
    }

    // Zalo Bot functions
    // Set webhook button
    $('#set-zalo-webhook-btn').on('click', function () {
        const botToken = $('input[name="zalo_bot_token"]').val();
        const webhookUrl = $('#zalo_webhook_url_input').val();
        const secretToken = $('input[name="zalo_webhook_secret_token"]').val();

        if (!botToken || !webhookUrl || !secretToken) {
            quyetcoder2k3Toast.show('warning', 'Thiếu thông tin', 'Vui lòng nhập đầy đủ Bot Token, Webhook URL và Secret Token.');
            return;
        }

        const btn = $(this);
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Đang thiết lập...');

        $.ajax({
            url: '{{ route("admin.system-settings.update") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                zalo_bot_token: botToken,
                zalo_webhook_url: webhookUrl,
                zalo_webhook_secret_token: secretToken,
                zalo_enabled: $('#zalo_enabled').is(':checked') ? '1' : '0',
            },
            success: function (response) {
                btn.prop('disabled', false).html(originalHtml);
                quyetcoder2k3Toast.show('success', 'Thành công', 'Webhook đã được thiết lập thành công!');
            },
            error: function (xhr) {
                btn.prop('disabled', false).html(originalHtml);
                quyetcoder2k3Toast.show('error', 'Thất bại', xhr.responseJSON?.message || 'Không thể thiết lập webhook. Vui lòng thử lại.');
            }
        });
    });

    // Test Zalo Bot button
    $('#test-zalo-bot-btn').on('click', function () {
        const botToken = $('input[name="zalo_bot_token"]').val();

        if (!botToken) {
            quyetcoder2k3Toast.show('warning', 'Thiếu thông tin', 'Vui lòng nhập Bot Token trước.');
            return;
        }

        const btn = $(this);
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Đang kiểm tra...');

        $.ajax({
            url: '{{ route("admin.system-settings.update") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                zalo_bot_token: botToken,
                test_bot: true,
            },
            success: function (response) {
                btn.prop('disabled', false).html(originalHtml);
                quyetcoder2k3Toast.show('success', 'Thành công', 'Bot Token hợp lệ! Nhắn tin vào bot để tự động lấy Chat ID.');
            },
            error: function (xhr) {
                btn.prop('disabled', false).html(originalHtml);
                quyetcoder2k3Toast.show('error', 'Thất bại', xhr.responseJSON?.message || 'Bot Token không hợp lệ hoặc có lỗi xảy ra.');
            }
        });
    });

    // Generate Cron Job Secret
    function generateCronSecret() {
        // Generate a random 16-character secret
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        let secret = '';
        for (let i = 0; i < 16; i++) {
            secret += chars.charAt(Math.floor(Math.random() * chars.length));
        }

        $('#cron_job_secret').val(secret);
        $('#cron_secret_example').text(secret);

        quyetcoder2k3Toast.show('success', 'Đã tạo mã mới', 'Mã bí mật Cron Job mới đã được tạo!');
    }

    // Copy Cron Job Secret
    function copyCronSecret() {
        const secret = $('#cron_job_secret').val();
        if (!secret) {
            quyetcoder2k3Toast.show('warning', 'Cảnh báo', 'Vui lòng nhập hoặc tạo mã bí mật trước.');
            return;
        }

        navigator.clipboard.writeText(secret).then(() => {
            quyetcoder2k3Toast.show('success', 'Đã sao chép!', 'Đã sao chép mã bí mật vào clipboard');
        }).catch(() => {
            quyetcoder2k3Toast.show('error', 'Lỗi', 'Không thể sao chép. Vui lòng thử lại.');
        });
    }

    // Update cron secret example when input changes
    $('#cron_job_secret').on('input', function () {
        $('#cron_secret_example').text($(this).val() || 'mlXQYO3b9r6j2fjY');
    });

    // ==========================================
    // Cập nhật hệ thống auto
    // ==========================================

    // Kiểm tra cập nhật hệ thống
    $('#check-update-btn').on('click', function () {
        const btn = $(this);
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Đang kiểm tra...');

        $.ajax({
            url: '{{ route("admin.system-settings.check-update") }}',
            method: 'GET',
            success: function (response) {
                btn.prop('disabled', false).html(originalHtml);
                if (response.status === 'success') {
                    $('#current-version-text').text(response.current_version);
                    $('#init-check-section').addClass('d-none'); // Ẩn hướng dẫn ban đầu

                    if (response.has_update) {
                        $('#new-version-text').text(response.data.version);
                        $('#update-message-text').html(response.data.message);
                        $('#update-available-section').removeClass('d-none');
                        $('#no-update-section').addClass('d-none');
                        $('#run-update-btn').data('url', response.data.url).data('version', response.data.version);
                    } else {
                        $('#update-available-section').addClass('d-none');
                        $('#no-update-section').removeClass('d-none');
                    }
                } else {
                    quyetcoder2k3Toast.show('error', 'Lỗi', response.message);
                }
            },
            error: function (xhr) {
                btn.prop('disabled', false).html(originalHtml);
                quyetcoder2k3Toast.show('error', 'Thất bại', 'Không thể kiểm tra cập nhật. Vui lòng thử lại.');
            }
        });
    });

    // Chạy cập nhật
    $('#run-update-btn').on('click', function () {
        const btn = $(this);
        const url = btn.data('url');
        const version = btn.data('version');

        if (!url || !version) {
            quyetcoder2k3Toast.show('warning', 'Lỗi', 'Thông tin cập nhật thiếu.');
            return;
        }

        if (!confirm('Bạn có chắc chắn muốn cập nhật hệ thống lên phiên bản ' + version + '? Quá trình này sẽ tải code và chạy file migration/seeder.')) {
            return;
        }

        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Đang cập nhật...');

        $.ajax({
            url: '{{ route("admin.system-settings.run-update") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                url: url,
                version: version
            },
            success: function (response) {
                btn.prop('disabled', false).html(originalHtml);
                if (response.status === 'success') {
                    quyetcoder2k3Toast.show('success', 'Thành công', 'Cập nhật hệ thống thành công lên phiên bản ' + version);
                    setTimeout(() => location.reload(), 2000);
                } else {
                    quyetcoder2k3Toast.show('error', 'Lỗi', response.message);
                }
            },
            error: function (xhr) {
                btn.prop('disabled', false).html(originalHtml);
                quyetcoder2k3Toast.show('error', 'Thất bại', 'Quá trình cập nhật bị lỗi.');
            }
        });
    });

    // Tự động kiểm tra cập nhật ngay khi tải trang
    $('#check-update-btn').trigger('click');
</script>